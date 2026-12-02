<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DomainException;
use RuntimeException;

final class PrintingRefundService
{
    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public static function additionalExcess(int $before, int $after, int $paid): int
    {
        return max(0, max(0, $paid - $after) - max(0, $paid - $before));
    }

    public static function input(array $input): array
    {
        if (($input['aktual'] ?? null) !== '1') throw new DomainException('Konfirmasi bahwa uang benar-benar telah dikembalikan.');
        $reason = $input['alasan'] ?? '';
        if (!is_string($reason) || !mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) > 255) throw new DomainException('Alasan refund tidak valid.');
        return ['nominal' => PrintingNotaCalculator::integer($input['nominal'] ?? null, 4294967295, 'Refund', 1),
            'metode_refund' => PrintingNotaCalculator::integer($input['metode'] ?? null, 2, 'Metode refund'),
            'laporan_id' => PrintingNotaCalculator::integer($input['laporan_id'] ?? null, 4294967295, 'Laporan refund'),
            'alasan' => trim($reason) === '' ? null : trim($reason)];
    }

    private const BASES = 'SELECT d.*, COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id=d.nota_id AND r.dasar_id=d.id),0) AS refunded FROM dp_nota_refund_dasar d WHERE d.nota_id=?';

    // Caller must own the nota row lock and transaction.
    public function createBasis(array $before, int $after, User $actor, string $now): ?array
    {
        $amount = self::additionalExcess((int) $before['total'], $after, (int) $before['bayar']);
        if ($amount === 0) return null;
        $row = ['nota_id' => $before['id'], 'total_sebelum' => $before['total'], 'total_sesudah' => $after,
            'bayar_saat_edit' => $before['bayar'], 'nominal' => $amount, 'user_id' => $actor->id, 'created_at' => $now];
        $this->write($this->db->table('dp_nota_refund_dasar')->insert($row));
        return $row + ['id' => $this->db->insertID(), 'refunded' => 0];
    }

    public function outstanding(int $nota): int
    {
        $sum = 0;
        foreach ($this->query(self::BASES, [$nota])->getResultArray() as $basis) $sum += max(0, (int) $basis['nominal'] - (int) $basis['refunded']);
        return $sum;
    }

    public function candidates(int $nota): array
    {
        return $this->query('SELECT DISTINCT l.id,l.tanggal,l.shift FROM dp_laporan l JOIN dp_laporan_isi i ON i.laporan_id=l.id
            JOIN dp_nota_bayar b ON b.id=i.nota_bayar_id AND b.nota_id=i.nota_id WHERE i.nota_id=? AND b.is_legacy=0 AND i.is_legacy=0
            AND l.is_legacy=0 AND l.shift IN (1,2) AND l.status=0 AND l.tanggal=? AND l.diterima_at IS NULL
            AND NOT EXISTS (SELECT 1 FROM dp_laporan_log g WHERE g.laporan_id=l.id AND g.aksi=?) ORDER BY l.shift', [$nota, date('Y-m-d'), 'terima'])->getResultArray();
    }

    public function page(int $id): array
    {
        $this->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        return $this->transaction(function () use ($id): array {
            $nota = $this->nota($id, false);
            $bases = $this->query(self::BASES . ' ORDER BY d.id DESC', [$id])->getResultArray();
            foreach ($bases as &$basis) {
                $basis['maximum'] = self::maximum($nota, $basis);
                $basis['revision'] = self::revision($nota, $basis);
            }
            unset($basis);
            return ['nota' => $nota, 'bases' => $bases, 'reports' => $this->candidates($id)];
        });
    }

    public function record(int $id, int $basisId, array $input, mixed $revision, User $actor): void
    {
        $refund = self::input($input);
        $this->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->transaction(function () use ($id, $basisId, $refund, $revision, $actor): void {
            $nota = $this->nota($id, true);
            $basis = $this->query(self::BASES . ' AND d.id=?', [$id, $basisId])->getRowArray();
            if (!$basis) throw new DomainException('Dasar refund tidak sah untuk nota ini.');
            if (!is_string($revision) || !hash_equals(self::revision($nota, $basis), $revision)) throw new DomainException('Saldo atau dasar refund berubah; muat ulang sebelum mencatat.');
            $this->recordLocked($nota, $basis, $refund, $actor, date('Y-m-d H:i:s'));
        });
    }

    public function nota(int $id, bool $lock): array
    {
        return $this->query('SELECT id,no_nota,total,bayar,legacy_bayar,kelebihan_bayar,status_nota FROM dp_nota WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [$id])->getRowArray()
            ?? throw new DomainException('Nota tidak ditemukan.');
    }

    private static function maximum(array $nota, array $basis): int
    {
        return max(0, min((int) $basis['nominal'] - (int) $basis['refunded'], (int) $nota['kelebihan_bayar']));
    }

    private static function revision(array $nota, array $basis): string
    {
        return PrintingNotaService::fingerprint(array_map('strval', [$nota['id'], $nota['total'], $nota['bayar'], $nota['kelebihan_bayar'], $nota['status_nota'],
            $basis['id'], $basis['nominal'], $basis['refunded'], $basis['created_at']]));
    }

    // Shared by edit and standalone record. No nested transaction; lock order nota -> related reports.
    public function recordLocked(array $nota, array $basis, array $refund, User $actor, string $now): void
    {
        if ((int) $nota['status_nota'] === 3 || (int) $basis['nota_id'] !== (int) $nota['id']) throw new DomainException('Dasar refund tidak sah untuk nota ini.');
        if ($refund['nominal'] > self::maximum($nota, $basis)) throw new DomainException('Refund melebihi sisa dasar atau kelebihan bayar aktual.');
        $id = (int) $nota['id'];
        $today = substr($now, 0, 10);
        $receipts = $this->query('SELECT b.id,b.is_legacy,b.tgl_bayar,b.shift,b.metode_bayar,b.uang_bayar,i.laporan_id,i.nota_id,i.is_legacy AS detail_legacy,
            i.metode_bayar AS detail_method,i.pemasukan FROM dp_nota_bayar b LEFT JOIN dp_laporan_isi i ON i.nota_bayar_id=b.id
            WHERE b.nota_id=? ORDER BY b.tgl_bayar,b.shift,i.laporan_id,b.id', [$id])->getResultArray();
        $after = (string) $nota['legacy_bayar'] !== '0' || substr($basis['created_at'], 0, 10) < $today;
        $reports = [];
        foreach ($receipts as $receipt) {
            if ((int) $receipt['is_legacy']) { $after = true; continue; }
            $reportId = (int) $receipt['laporan_id'];
            if (!$reportId || (int) $receipt['nota_id'] !== $id || (int) $receipt['detail_legacy']
                || (string) $receipt['metode_bayar'] !== (string) $receipt['detail_method'] || (string) $receipt['uang_bayar'] !== (string) $receipt['pemasukan']) {
                throw new DomainException('Relasi penerimaan refund perlu direkonsiliasi.');
            }
            if (!isset($reports[$reportId])) {
                $report = $this->query('SELECT * FROM dp_laporan WHERE id=? FOR UPDATE', [$reportId])->getRowArray();
                if (!$report) throw new DomainException('Laporan penerimaan tidak tersedia.');
                $reports[$reportId] = $report;
                if ($report['diterima_at'] !== null || (int) $report['status'] === 2 || $this->query("SELECT id FROM dp_laporan_log WHERE laporan_id=? AND aksi='terima' LIMIT 1", [$reportId])->getRow()) $after = true;
            }
            $report = $reports[$reportId];
            if ($report['tanggal'] !== $receipt['tgl_bayar'] || (int) $report['shift'] !== (int) $receipt['shift'] || $report['tanggal'] > $today) throw new DomainException('Tanggal/shift penerimaan tidak konsisten.');
            if ($report['tanggal'] < $today || (int) $report['is_legacy'] || (int) $report['shift'] === 0) $after = true;
        }
        $target = $refund['laporan_id'];
        if ($after) {
            if ($target !== 0 || !$this->access->allows('printing.h11', $actor)) throw new DomainException('Penerimaan pernah disetor atau berbeda hari; refund seluruhnya melalui H11 tanpa laporan CS.');
        } else {
            $report = $reports[$target] ?? null;
            foreach ($reports as $related) {
                if ((int) $related['status'] !== 0) throw new DomainException('Laporan penerimaan terkait harus terbuka untuk H10.');
            }
            if (!$this->access->allows('printing.h10', $actor) || !$report || $report['tanggal'] !== $today || (int) $report['status'] !== 0
                || !in_array((int) $report['shift'], [1, 2], true)) throw new DomainException('H10 memerlukan pilihan laporan penerimaan terkait yang terbuka dan belum disetor pada hari ini.');
        }
        $this->write($this->db->table('dp_nota_refund')->insert(array_replace($refund, ['dasar_id' => $basis['id'], 'laporan_id' => $target ?: null,
            'nota_id' => $id, 'tgl_refund' => $today, 'shift' => $target ? $reports[$target]['shift'] : null,
            'status_setor' => $after ? 1 : 0, 'user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now])));
    }

    private function query(string $sql, array $args = []): mixed
    {
        $result = $this->db->query($sql, $args);
        if ($result === false) throw new RuntimeException('Pembacaan refund gagal.');
        return $result;
    }

    private function write(bool $ok): void
    {
        if (!$ok) throw new RuntimeException('Simpan atau commit refund tidak dikonfirmasi.');
    }

    private function transaction(callable $operation): mixed
    {
        $this->write($this->db->transBegin());
        $committed = false;
        try {
            $result = $operation();
            $this->write($this->db->transStatus() && $this->db->transCommit());
            $committed = true;
            return $result;
        } finally { if (!$committed) $this->db->transRollback(); }
    }
}