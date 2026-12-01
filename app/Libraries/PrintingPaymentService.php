<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;

class PrintingPaymentService
{
    public const METHODS = ['Tunai', 'Transfer', 'QRIS'];
    private const MAX_UINT = 4294967295;

    public function __construct(private BaseConnection $db, private PrintingPaymentProof $proof = new PrintingPaymentProof(), private PrintingAccess $access = new PrintingAccess()) {}

    public static function input(array $input): array
    {
        $date = $input['tgl_bayar'] ?? null;
        if (!is_string($date) || !PrintingNotaService::validDate($date) || $date > date('Y-m-d')) throw new \DomainException('Tanggal transaksi tidak valid.');
        return [
            'nota_id' => PrintingNotaCalculator::integer($input['nota_id'] ?? null, self::MAX_UINT, 'Nota', 1),
            'tgl_bayar' => $date,
            'shift' => PrintingNotaCalculator::integer($input['shift'] ?? null, 2, 'Shift', 1),
            'metode_bayar' => PrintingNotaCalculator::integer($input['metode_bayar'] ?? null, 2, 'Metode pembayaran'),
            'uang_terima' => PrintingNotaCalculator::integer($input['uang_terima'] ?? null, self::MAX_UINT, 'Uang terima', 1),
        ];
    }

    public static function amount(int $method, int $received, int $remaining): array
    {
        if (!isset(self::METHODS[$method]) || $received < 1 || $received > self::MAX_UINT || $remaining < 1 || $remaining > self::MAX_UINT) throw new \DomainException('Nominal pembayaran atau sisa tidak valid.');
        if ($method === 2 && $received > $remaining) throw new \DomainException('QRIS tidak boleh melebihi sisa tagihan.');
        $external = $method === 1 && $received > $remaining;
        $received = $external ? $remaining : $received;
        $change = $method === 0 ? max(0, $received - $remaining) : 0;
        return ['uang_terima' => $received, 'uang_kembali' => $change, 'uang_bayar' => $received - $change, 'selisih_transfer_di_luar' => $external];
    }

    public static function payable(array $nota): bool
    {
        return in_array((int) $nota['status_nota'], [0, 1], true) && (int) $nota['total'] > 0 && (int) $nota['sisa'] > 0;
    }

    public function receive(array $input, User $actor, ?array $proof): array
    {
        if (!$this->access->allows('printing.h08', $actor)) throw new \DomainException('Pembayaran memerlukan H08.');
        $data = self::input($input);
        if (($data['metode_bayar'] !== 0) !== ($proof !== null)) throw new \DomainException('Bukti pembayaran tidak sesuai metode.');
        if (!$this->db->transBegin()) throw new \RuntimeException('Transaksi tidak dapat dimulai.');
        $committed = false; $commitAttempted = false; $key = null;
        try {
            $notaId = $data['nota_id'];
            // Contract for future corrections/refunds: nota -> laporan (tanggal,shift) -> children.
            $nota = $this->sql('SELECT id,total,sisa,status_nota,konsumen_id FROM dp_nota WHERE id=? FOR UPDATE', [$notaId])->getRowArray();
            if (!$nota || !self::payable($nota)) throw new \DomainException('Nota tidak menerima pembayaran.');
            $amount = self::amount($data['metode_bayar'], $data['uang_terima'], (int) $nota['sisa']);
            $now = date('Y-m-d H:i:s');
            $this->sql('INSERT INTO dp_laporan(tanggal,shift,user_buat,user_ubah,created_at,updated_at) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id', [$data['tgl_bayar'], $data['shift'], $actor->id, $actor->id, $now, $now]);
            $report = $this->sql('SELECT id,status,is_legacy FROM dp_laporan WHERE tanggal=? AND shift=? FOR UPDATE', [$data['tgl_bayar'], $data['shift']])->getRowArray();
            if (!$report || (int) $report['status'] !== 0 || (int) $report['is_legacy'] !== 0) throw new \DomainException('Laporan tujuan tidak terbuka atau merupakan laporan legacy.');
            // Establish the consistent read only after owning the report lock; its aggregate trigger also reads this snapshot.
            $name = $this->sql('SELECT nama FROM konsumen WHERE id=?', [$nota['konsumen_id']])->getRow()->nama ?? null;
            if ($name === null) throw new \RuntimeException('Nama konsumen tidak tersedia untuk snapshot.');
            $last = $this->sql('SELECT urutan FROM dp_nota_bayar WHERE nota_id=? AND urutan IS NOT NULL ORDER BY urutan DESC LIMIT 1 FOR UPDATE', [$notaId])->getRow();
            $previousOrder = max((int) ($last->urutan ?? 0), PrintingPaymentCorrection::archivedOrder($this->db, $notaId));
            if ($previousOrder >= self::MAX_UINT) throw new \DomainException('Kapasitas urutan pembayaran habis.');
            $order = $previousOrder + 1;
            if ($proof !== null) $key = $this->proof->save($proof);
            $payment = array_replace($data, array_diff_key($amount, ['selisih_transfer_di_luar' => true]));
            $payment += ['urutan' => $order, 'bukti_bayar' => $key, 'user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now];
            $this->insert('dp_nota_bayar', $payment);
            $id = (int) $this->db->insertID();
            $saldo = $this->sql('SELECT bayar,sisa,kelebihan_bayar FROM dp_nota WHERE id=? FOR UPDATE', [$notaId])->getRowArray();
            $status = (int) $saldo['sisa'] === 0 ? 2 : ((string) $saldo['bayar'] === '0' ? 0 : 1);
            $this->sql('UPDATE dp_nota SET status_nota=?,user_ubah=?,updated_at=? WHERE id=?', [$status, $actor->id, $now, $notaId]);
            $this->insert('dp_laporan_isi', ['laporan_id' => $report['id'], 'nota_id' => $notaId, 'nota_bayar_id' => $id,
                'nama' => $name, 'metode_bayar' => $data['metode_bayar'], 'status_bayar' => $status, 'pemasukan' => $amount['uang_bayar'],
                'keterangan' => 'Bayar ke-' . $order, 'user_buat' => $actor->id, 'user_ubah' => $actor->id, 'created_at' => $now, 'updated_at' => $now]);
            if (!$this->db->transStatus()) throw new \RuntimeException('Transaksi pembayaran gagal sebelum commit.');
            $commitAttempted = true;
            if (!$this->db->transCommit()) throw new \RuntimeException('Hasil commit pembayaran tidak dapat dipastikan.');
            $committed = true;
            $saldo['bayar'] = (string) $saldo['bayar'];
            return ['id' => $id, 'nota_id' => $notaId, 'urutan' => $order, 'status_nota' => $status] + $saldo + $amount;
        } finally {
            if (!$committed) {
                $rolledBack = false;
                try { $rolledBack = $this->db->transRollback(); }
                finally {
                    if ($key !== null) {
                        if (!$commitAttempted && $rolledBack) $this->proof->remove($key);
                        else log_message('error', 'Rekonsiliasi pembayaran diperlukan; bukti privat dipertahankan: {key}', ['key' => $key]);
                    }
                }
            }
        }
    }

    protected function insert(string $table, array $row): void
    {
        if (!$this->db->table($table)->insert($row)) throw new \RuntimeException('Penyimpanan pembayaran atau rincian gagal.');
    }

    private function sql(string $query, array $args): mixed
    {
        $result = $this->db->query($query, $args);
        if ($result === false) throw new \RuntimeException('Operasi pembayaran gagal.');
        return $result;
    }
}