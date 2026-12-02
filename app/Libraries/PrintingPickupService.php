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
        // All writers hold the parent lock; no need to lock an audit index range.
        $last = $this->db->query('SELECT MAX(l.id) AS id FROM dp_pengambilan p JOIN dp_pengambilan_log l ON l.pengambilan_id=p.id WHERE p.nota_id=?', [$id])->getRow()->id;
        return $state + ['revision' => PrintingNotaService::fingerprint([$header['status_nota'], $header['status_barang'], $items, $last])];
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
        return $this->record($id, $input, $actor, false);
    }

    public function record(int $id, array $input, User $actor, bool $spb): int
    {
        $this->requirePermission('printing.h13', $actor);
        $identity = $this->identity($input);
        return $this->transaction(function () use ($id, $input, $actor, $identity, $spb): int {
            $state = $this->active($id);
            $this->checkRevision($state, $input);
            $this->verifyTotals($state);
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
                $this->checkPrecision($state, $qty);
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
            $number = $spb ? PrintingNumberAllocator::next($this->db, 'spb') : null;
            $this->write($this->db->table('dp_pengambilan')->insert($identity + ['nota_id' => $id, 'no_spb' => $number, 'mode' => (int) $spb,
                'user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now]));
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

    public function correct(int $id, int $pickupId, array $input, User $actor, bool $cancel): void
    {
        $this->requirePermission('printing.h14', $actor);
        $reason = $input['alasan'] ?? null;
        if (!is_string($reason) || trim($reason) === '' || mb_strlen(trim($reason)) > 255) throw new DomainException('Alasan wajib, maksimal 255 karakter.');
        $identity = $cancel ? [] : $this->identity($input);
        $this->transaction(function () use ($id, $pickupId, $input, $actor, $cancel, $reason, $identity): void {
            $state = $this->active($id);
            $this->checkRevision($state, $input);
            $this->verifyTotals($state);
            $header = $this->db->query('SELECT * FROM dp_pengambilan WHERE nota_id=? AND id=? FOR UPDATE', [$id, $pickupId])->getRowArray();
            if (!$header || $header['batal_at'] !== null) throw new DomainException('Pengambilan tidak ditemukan atau sudah batal.');
            $oldRows = $this->db->query('SELECT nota_isi_id,qty FROM dp_pengambilan_isi WHERE pengambilan_id=? ORDER BY nota_isi_id FOR UPDATE', [$pickupId])->getResultArray();
            $old = array_column($oldRows, 'qty', 'nota_isi_id');
            $requested = $cancel ? [] : ($input['qty'] ?? null);
            if (!is_array($requested) || !$old) throw new DomainException('Rincian koreksi tidak valid.');
            $new = [];
            $now = date('Y-m-d H:i:s');
            foreach ($state['items'] as &$item) {
                $key = $item['id'];
                if (!isset($requested[$key]) && !isset($old[$key])) continue;
                $prior = isset($old[$key]) ? self::qty($old[$key]) : 0;
                $raw = $requested[$key] ?? '';
                $qty = $raw === '' ? 0 : self::qty($raw);
                unset($requested[$key], $old[$key]);
                if (!$prior && !$qty) continue;
                if ((int) $item['kategori_snapshot'] !== 0 || ($qty > 0 && (int) $item['status_cetak'] !== 4)) throw new DomainException('Item bukan barang Cetak yang siap.');
                if ($qty !== $prior) $this->checkPrecision($state, $qty);
                $total = self::qty($item['qty_diambil']) - $prior + $qty;
                $limit = self::qty($item['qty']);
                if ($total < 0 || $total > $limit) throw new DomainException('Qty koreksi melebihi batas barang.');
                if ($qty > 0) $new[$key] = self::formatQty($qty);
                $item['qty_diambil'] = self::formatQty($total);
                $item['status_barang'] = $total === 0 ? 0 : ($total === $limit ? 1 : 2);
                $this->write($this->db->table('dp_nota_isi')->where('id', $key)->update(['qty_diambil' => $item['qty_diambil'], 'status_barang' => $item['status_barang'], 'updated_at' => $now]));
            }
            unset($item);
            if ($requested || $old) throw new DomainException('Item bukan milik nota.');
            if (!$cancel && !$new) throw new DomainException('Gunakan pembatalan jika tidak ada pengambilan.');
            $changes = ($cancel ? ['batal_at' => $now] : $identity) + ['updated_at' => $now];
            if (!$cancel) {
                $this->write($this->db->table('dp_pengambilan_isi')->where('pengambilan_id', $pickupId)->delete());
                foreach ($new as $key => $qty) {
                    $this->write($this->db->table('dp_pengambilan_isi')->insert(['pengambilan_id' => $pickupId, 'nota_isi_id' => $key, 'qty' => $qty]));
                }
            }
            $this->write($this->db->table('dp_pengambilan')->where('id', $pickupId)->update($changes));
            $this->write($this->db->table('dp_pengambilan_log')->insert(['pengambilan_id' => $pickupId, 'user_id' => $actor->id, 'aksi' => $cancel ? 'batal' : 'koreksi',
                'alasan' => trim($reason), 'created_at' => $now, 'sebelum' => json_encode(['header' => $header, 'items' => array_column($oldRows, 'qty', 'nota_isi_id')], JSON_THROW_ON_ERROR),
                'sesudah' => json_encode(['header' => $changes + $header, 'items' => $cancel ? array_column($oldRows, 'qty', 'nota_isi_id') : $new], JSON_THROW_ON_ERROR)]));
            $this->touch($id, $actor, $now, ['status_barang' => self::headerStatus($state['items'])]);
        });
    }

    private function verifyTotals(array $state): void
    {
        if (!$this->consistent($state)) throw new DomainException('Status atau qty pengambilan tidak konsisten; perlu rekonsiliasi.');
        $rows = $this->db->query('SELECT d.nota_isi_id,d.qty,i.nota_id,i.kategori_snapshot FROM dp_pengambilan p JOIN dp_pengambilan_isi d ON d.pengambilan_id=p.id
            JOIN dp_nota_isi i ON i.id=d.nota_isi_id WHERE p.nota_id=? AND p.batal_at IS NULL ORDER BY p.id,d.nota_isi_id', [$state['header']['id']])->getResultArray();
        $sums = [];
        foreach ($rows as $row) {
            $qty = self::qty($row['qty']);
            if ((int) $row['nota_id'] !== (int) $state['header']['id'] || (int) $row['kategori_snapshot'] !== 0 || !$qty) throw new DomainException('Histori pengambilan tidak konsisten; perlu rekonsiliasi.');
            $key = $row['nota_isi_id'];
            $sums[$key] = ($sums[$key] ?? 0) + $qty;
        }
        foreach ($state['items'] as $item) {
            if ((int) $item['kategori_snapshot'] !== 0) continue;
            $taken = self::qty($item['qty_diambil']);
            $sum = $sums[$item['id']] ?? 0;
            // Any verified legacy balance is the existing cumulative quantity minus active modern detail.
            if ($sum > $taken || (!(int) $state['header']['is_legacy'] && $sum !== $taken)) throw new DomainException('Histori pengambilan tidak konsisten; perlu rekonsiliasi.');
        }
    }

    private function checkPrecision(array $state, int $qty): void
    {
        if (!(int) $state['header']['is_legacy'] && $qty % 100 !== 0) throw new DomainException('Qty pengambilan nota baru harus bilangan bulat.');
    }

    private function checkRevision(array $state, array $input): void
    {
        $revision = $input['revision'] ?? null;
        if (!is_string($revision) || !hash_equals($state['revision'], $revision)) throw new DomainException('Data pengambilan berubah. Periksa kembali.');
    }

    private function identity(array $input): array
    {
        $name = $input['nama_pengambil'] ?? null;
        $date = $input['tgl_pengambilan'] ?? null;
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 100) throw new DomainException('Nama pengambil wajib, maksimal 100 karakter.');
        if (!is_string($date) || !PrintingNotaService::validDate($date)) throw new DomainException('Tanggal pengambilan tidak valid.');
        return ['nama_pengambil' => trim($name), 'tgl_pengambilan' => $date];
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