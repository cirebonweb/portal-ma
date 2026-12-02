<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DomainException;
use RuntimeException;

class PrintingPickupService
{
    private const MAX_QTY = 999999999;
    private const NEXT = [0 => [1], 1 => [3], 3 => [4]];

    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public static function next(array $item): array
    {
        return (int) $item['kategori_snapshot'] === 0 && (int) $item['status_barang'] === 0
            && (float) $item['qty_diambil'] === 0.0 && !$item['allocated']
            ? self::NEXT[(int) $item['status_cetak']] ?? [] : [];
    }

    public function state(int $id, bool $lock = false): ?array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $header = $this->db->query('SELECT * FROM dp_nota WHERE id=?' . $suffix, [$id])->getRowArray();
        if (!$header) return null;
        $items = $this->db->query('SELECT id,kode,tema,qty,qty_diambil,kategori_snapshot,status_cetak,status_barang FROM dp_nota_isi WHERE nota_id=? ORDER BY id' . $suffix, [$id])->getResultArray();
        $allocations = $this->db->query('SELECT c.nota_isi_id FROM dp_cetak_isi c JOIN dp_nota_isi i ON i.id=c.nota_isi_id WHERE i.nota_id=? ORDER BY c.nota_isi_id,c.cetak_id' . $suffix, [$id])->getResultArray();
        $allocated = array_flip(array_column($allocations, 'nota_isi_id'));
        foreach ($items as &$item) $item['allocated'] = isset($allocated[$item['id']]);
        unset($item);
        $state = ['header' => $header, 'items' => $items];
        $state['legacyUncertain'] = (bool) $header['is_legacy'] && !$this->consistent($state);
        return $state + ['revision' => PrintingNotaService::fingerprint([$header['status_nota'], $header['status_barang'], $items])];
    }

    public static function remaining(array $item): int
    {
        if ((int) $item['kategori_snapshot'] !== 0 || (int) $item['status_cetak'] !== 4) return 0;
        return max(0, self::qty($item['qty']) - self::qty($item['qty_diambil']));
    }

    public static function formatQty(int $scaled): string
    {
        return sprintf('%d.%02d', intdiv($scaled, 100), $scaled % 100);
    }

    public function production(int $id, int $itemId, mixed $status, User $actor): void
    {
        $this->requirePermission('printing.h12', $actor);
        $next = PrintingNotaCalculator::integer($status, 5, 'Status produksi');
        $this->transaction(function () use ($id, $itemId, $next, $actor): void {
            $state = $this->active($id);
            foreach ($state['items'] as $item) {
                if ((int) $item['id'] !== $itemId) continue;
                if (!in_array($next, self::next($item), true)) throw new DomainException('Transisi produksi tidak diizinkan.');
                $now = date('Y-m-d H:i:s');
                $this->write($this->db->table('dp_nota_isi')->where('id', $itemId)->update(['status_cetak' => $next, 'updated_at' => $now]));
                $this->touch($id, $actor, $now);
                return;
            }
            throw new DomainException('Item bukan milik nota.');
        });
    }

    public function manual(int $id, array $input, User $actor): int
    {
        $this->requirePermission('printing.h13', $actor);
        $name = $input['nama_pengambil'] ?? null;
        $date = $input['tgl_pengambilan'] ?? null;
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 100) throw new DomainException('Nama pengambil wajib, maksimal 100 karakter.');
        if (!is_string($date) || !PrintingNotaService::validDate($date)) throw new DomainException('Tanggal pengambilan tidak valid.');
        return $this->transaction(function () use ($id, $input, $actor, $name, $date): int {
            $state = $this->active($id);
            if (!$this->consistent($state)) throw new DomainException('Status atau qty pengambilan tidak konsisten; perlu rekonsiliasi.');
            $revision = $input['revision'] ?? null;
            if (!is_string($revision) || !hash_equals($state['revision'], $revision)) throw new DomainException('Data pengambilan berubah. Periksa kembali.');
            $all = ($input['semua'] ?? null) === '1';
            $requested = $input['qty'] ?? [];
            if (!is_array($requested)) throw new DomainException('Qty pengambilan tidak valid.');
            $lines = [];
            foreach ($state['items'] as &$item) {
                $key = $item['id'];
                $remaining = self::remaining($item);
                $raw = $requested[$key] ?? '';
                unset($requested[$key]);
                $qty = $all ? $remaining : ($raw === '' ? 0 : self::qty($raw));
                if ($qty === 0) continue;
                if ($qty > $remaining) throw new DomainException('Item belum siap atau qty melebihi sisa.');
                $total = self::qty($item['qty_diambil']) + $qty;
                $item['qty_diambil'] = self::formatQty($total);
                $item['status_barang'] = $total === self::qty($item['qty']) ? 1 : 2;
                $lines[$key] = self::formatQty($qty);
            }
            unset($item);
            if ($requested) throw new DomainException('Item bukan milik nota.');
            if (!$lines) throw new DomainException('Pilih setidaknya satu qty yang siap diambil.');
            $now = date('Y-m-d H:i:s');
            $this->write($this->db->table('dp_pengambilan')->insert(['nota_id' => $id, 'no_spb' => null, 'mode' => 0,
                'tgl_pengambilan' => $date, 'nama_pengambil' => trim($name), 'user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now]));
            $pickup = (int) $this->db->insertID();
            foreach ($state['items'] as $item) {
                $key = $item['id'];
                if (!isset($lines[$key])) continue;
                $this->write($this->db->table('dp_pengambilan_isi')->insert(['pengambilan_id' => $pickup, 'nota_isi_id' => $key, 'qty' => $lines[$key]]));
                $this->write($this->db->table('dp_nota_isi')->where('id', $key)->update(['qty_diambil' => $item['qty_diambil'], 'status_barang' => $item['status_barang'], 'updated_at' => $now]));
            }
            $this->touch($id, $actor, $now, ['status_barang' => self::headerStatus($state['items'])]);
            return $pickup;
        });
    }

    private static function qty(mixed $qty): int
    {
        return PrintingNotaCalculator::decimal($qty, self::MAX_QTY, 'Qty pengambilan');
    }

    public static function headerStatus(array $items): int
    {
        $physical = array_filter($items, static fn ($i) => (int) $i['kategori_snapshot'] === 0);
        $statuses = array_map('intval', array_column($physical, 'status_barang'));
        if (!$statuses || !array_diff($statuses, [1])) return 1;
        return array_diff($statuses, [0]) ? 2 : 0;
    }

    private function consistent(array $state): bool
    {
        if ((int) $state['header']['status_barang'] !== self::headerStatus($state['items'])) return false;
        foreach ($state['items'] as $item) {
            if ((int) $item['kategori_snapshot'] !== 0) continue;
            try { $qty = self::qty($item['qty']); $taken = self::qty($item['qty_diambil']); }
            catch (DomainException) { return false; }
            if ($qty <= 0 || $taken > $qty || (int) $item['status_barang'] !== ($taken === 0 ? 0 : ($taken === $qty ? 1 : 2))) return false;
        }
        return true;
    }

    private function active(int $id): array
    {
        $state = $this->state($id, true);
        if (!$state || !in_array((int) $state['header']['status_nota'], [0, 1, 2], true)) throw new DomainException('Nota tidak aktif.');
        if ($state['legacyUncertain']) throw new DomainException('Riwayat pengambilan legacy perlu direkonsiliasi.');
        return $state;
    }

    private function touch(int $id, User $actor, string $now, array $fields = []): void
    {
        $this->write($this->db->table('dp_nota')->where('id', $id)->update($fields + ['user_ubah' => $actor->id, 'updated_at' => $now]));
    }

    private function requirePermission(string $permission, User $actor): void
    {
        if (!$this->access->allows($permission, $actor)) throw new DomainException('Aksi tidak diizinkan.');
    }

    private function write(bool $success): void
    {
        if (!$success) throw new RuntimeException('Gagal menyimpan transaksi pengambilan/produksi.');
    }

    private function transaction(callable $action): mixed
    {
        $this->write($this->db->transBegin());
        $committed = false;
        try {
            $result = $action();
            $this->write($this->db->transStatus() && $this->db->transCommit());
            $committed = true;
            return $result;
        } finally {
            if (!$committed) $this->db->transRollback();
        }
    }
}