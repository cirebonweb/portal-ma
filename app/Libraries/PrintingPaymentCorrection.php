<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DomainException;
use RuntimeException;

final class PrintingPaymentCorrection
{
    public function __construct(private BaseConnection $db, private PrintingPaymentProof $storage = new PrintingPaymentProof(), private PrintingAccess $access = new PrintingAccess()) {}

    public static function archivedOrder(BaseConnection $db, int $nota): int
    {
        $result = $db->table('dp_laporan_log')->select('catatan')->where('aksi', 'bayar_hapus:' . $nota)->get();
        if (!$result) throw new RuntimeException('Jejak pembayaran tidak dapat dibaca.');
        $max = 0;
        foreach ($result->getResultArray() as $row) {
            $snapshot = json_decode($row['catatan'], true, 8, JSON_THROW_ON_ERROR);
            $max = max($max, PrintingNotaCalculator::integer($snapshot['urutan'] ?? null, 4294967295, 'Urutan arsip', 1));
        }
        return $max;
    }

    public static function revision(array $payment, mixed $lastCorrection = null): string
    {
        ksort($payment);
        return PrintingNotaService::fingerprint([array_map(static fn ($v) => $v === null ? null : (string) $v, $payment), (string) ($lastCorrection ?? '0')]);
    }

    public function currentRevision(array $payment): string
    {
        $row = $this->row('SELECT MAX(id) AS id FROM dp_laporan_log WHERE aksi=?', ['bayar_metode:' . $payment['nota_id']]);
        return self::revision($payment, $row['id']);
    }

    public function correct(int $notaId, int $paymentId, int $reportId, string $action, mixed $revision, mixed $reason, ?int $method, ?array $proof, User $actor): void
    {
        if (!$this->access->allows('printing.h09', $actor)) throw new DomainException('Koreksi memerlukan H09.');
        if (!in_array($action, ['metode', 'hapus'], true) || !is_string($reason) || !mb_check_encoding($reason, 'UTF-8') || trim($reason) === '' || mb_strlen($reason) > 255) {
            throw new DomainException('Aksi dan alasan koreksi wajib valid (maksimal 255 karakter).');
        }
        if (!$this->db->transBegin()) throw new RuntimeException('Transaksi koreksi gagal dimulai.');
        $committed = false; $attempted = false; $key = null;
        try {
            $nota = $this->row('SELECT * FROM dp_nota WHERE id=? FOR UPDATE', [$notaId]);
            if (!$nota || (int) $nota['status_nota'] === 3) throw new DomainException('Nota tidak dapat dikoreksi.');
            $report = $this->row('SELECT * FROM dp_laporan WHERE id=? FOR UPDATE', [$reportId]);
            if (!$report || (int) $report['is_legacy'] || !in_array((int) $report['shift'], [1, 2], true)) throw new DomainException('Laporan modern tidak ditemukan.');
            if ((int) $report['status'] !== 0) throw new DomainException('Laporan harus dibuka kembali secara eksplisit oleh H18.');
            $payment = $this->row('SELECT * FROM dp_nota_bayar WHERE id=? AND nota_id=? FOR UPDATE', [$paymentId, $notaId]);
            $detail = $this->row('SELECT * FROM dp_laporan_isi WHERE nota_bayar_id=? FOR UPDATE', [$paymentId]);
            if (!$payment || !$detail || (int) $payment['is_legacy'] || (int) $detail['is_legacy'] || $payment['urutan'] === null
                || (int) $detail['nota_id'] !== $notaId || (int) $detail['laporan_id'] !== $reportId || $report['tanggal'] !== $payment['tgl_bayar']
                || (int) $report['shift'] !== (int) $payment['shift'] || (string) $payment['uang_bayar'] !== (string) $detail['pemasukan']
                || (string) $detail['metode_bayar'] !== (string) $payment['metode_bayar']) throw new DomainException('Relasi pembayaran dan laporan tidak konsisten.');
            if (!is_string($revision) || !hash_equals($this->currentRevision($payment), $revision)) throw new DomainException('Pembayaran berubah; muat ulang sebelum koreksi.');
            if ($action === 'hapus' && $this->row('SELECT id FROM dp_nota_refund WHERE nota_id=? LIMIT 1 FOR UPDATE', [$notaId])) {
                throw new DomainException('Nota memiliki refund. Rekonsiliasi diperlukan sebelum penghapusan pembayaran.');
            }
            if ($action === 'hapus') {
                $risk = $this->row('SELECT id FROM dp_nota_refund_dasar WHERE nota_id=? AND nominal >
                    GREATEST(0,CAST(bayar_saat_edit AS DECIMAL(21,0))-?-total_sesudah)
                    -GREATEST(0,CAST(bayar_saat_edit AS DECIMAL(21,0))-?-total_sebelum) LIMIT 1',
                    [$notaId, (int) $payment['uang_bayar'], (int) $payment['uang_bayar']]);
                $remaining = (new PrintingRefundService($this->db))->outstanding($notaId);
                if ($remaining > 0 && ($risk || max(0, (int) $nota['kelebihan_bayar'] - (int) $payment['uang_bayar']) < $remaining)) {
                    throw new DomainException('Penghapusan dapat membuat dasar refund tidak sah. Rekonsiliasi diperlukan.');
                }
            }
            $now = date('Y-m-d H:i:s');
            if ($action === 'metode') {
                if ($method === null || !isset(PrintingPaymentService::METHODS[$method]) || $method === (int) $payment['metode_bayar']
                    || ($method !== 0 && ((string) $payment['uang_kembali'] !== '0' || (string) $payment['uang_terima'] !== (string) $payment['uang_bayar']))) {
                    throw new DomainException('Metode tujuan tidak cocok dengan nominal penerimaan/kembalian.');
                }
                if (($method !== 0) !== ($proof !== null)) throw new DomainException('Unggah bukti yang sesuai dengan metode tujuan.');
                if ($proof !== null) $key = $this->storage->save($proof);
            } elseif ($method !== null || $proof !== null) {
                throw new DomainException('Penghapusan tidak mengubah metode atau bukti.');
            }
            // Indexed action is scoped to a nota and survives deleting the payment. Reason has its own full-width row.
            $log = ['laporan_id' => $reportId, 'user_id' => $actor->id, 'status_sebelum' => 0, 'status_sesudah' => 0, 'created_at' => $now];
            $snapshot = ['id' => $paymentId, 'urutan' => (int) $payment['urutan'], 'bayar' => (int) $payment['uang_bayar'],
                'terima' => (int) $payment['uang_terima'], 'kembali' => (int) $payment['uang_kembali'], 'metode' => (int) $payment['metode_bayar'],
                'baru' => $method, 'bukti' => $payment['bukti_bayar']];
            $encoded = json_encode($snapshot, JSON_THROW_ON_ERROR);
            if (strlen($encoded) > 255) throw new RuntimeException('Jejak bukti pembayaran tidak muat pada arsip.');
            $this->write($this->db->table('dp_laporan_log')->insert($log + ['aksi' => 'bayar_' . $action . ':' . $notaId, 'catatan' => $encoded]));
            $archive = $this->db->insertID();
            $this->write($this->db->table('dp_laporan_log')->insert($log + ['aksi' => 'bayar_alasan:' . $archive, 'catatan' => trim($reason)]));
            if ($action === 'hapus') {
                $this->write($this->db->table('dp_laporan_isi')->where('id', $detail['id'])->delete());
                $this->write($this->db->table('dp_nota_bayar')->where('id', $paymentId)->delete());
                $saldo = $this->row('SELECT bayar,sisa FROM dp_nota WHERE id=? FOR UPDATE', [$notaId]);
                $status = (string) $saldo['sisa'] === '0' ? 2 : ((string) $saldo['bayar'] === '0' ? 0 : 1);
                $this->write($this->db->table('dp_nota')->where('id', $notaId)->update(['status_nota' => $status, 'user_ubah' => $actor->id, 'updated_at' => $now]));
            } else {
                $this->write($this->db->table('dp_nota_bayar')->where('id', $paymentId)->update(['metode_bayar' => $method, 'bukti_bayar' => $key, 'updated_at' => $now]));
                $this->write($this->db->table('dp_laporan_isi')->where('id', $detail['id'])->update(['metode_bayar' => $method, 'user_ubah' => $actor->id, 'updated_at' => $now]));
            }
            $this->write($this->db->transStatus());
            $attempted = true;
            $this->write($this->db->transCommit());
            $committed = true;
        } finally {
            if (!$committed) {
                $rolledBack = false;
                try { $rolledBack = $this->db->transRollback(); }
                finally {
                    if ($key !== null) {
                        if (!$attempted && $rolledBack) $this->storage->remove($key);
                        else log_message('error', 'Rekonsiliasi koreksi pembayaran diperlukan; bukti dipertahankan: {key}', ['key' => $key]);
                    }
                }
            }
        }
    }

    private function row(string $sql, array $binds): ?array
    {
        $result = $this->db->query($sql, $binds);
        if (!$result) throw new RuntimeException('Data koreksi tidak dapat dibaca.');
        return $result->getRowArray();
    }

    private function write(bool $ok): void
    {
        if (!$ok) throw new RuntimeException('Penyimpanan atau commit koreksi tidak dikonfirmasi.');
    }
}