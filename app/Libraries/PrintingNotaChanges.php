<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DomainException;
use RuntimeException;

final class PrintingNotaChanges
{
    private const MONEY = ['subtotal', 'diskon_persen', 'diskon_nominal', 'diskon_efektif', 'total'];
    private const ITEM = ['produk_id', 'tema', 'finishing_id', 'finishing_custom', 'target_selesai', 'lebar', 'panjang', 'luas', 'qty', 'kategori_snapshot', 'rumus_snapshot', 'hpp_satuan', 'hpp_total', 'harga', 'harga_min', 'promo_nominal', 'jumlah', 'alokasi_diskon', 'jumlah_bersih'];

    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public function snapshot(int $id, bool $lock = false): array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $header = $this->query('SELECT * FROM dp_nota WHERE id=?' . $suffix, [$id])->getRowArray();
        if (!$header) throw new DomainException('Nota tidak ditemukan.');
        $items = $this->query('SELECT * FROM dp_nota_isi WHERE nota_id=? ORDER BY urutan_item' . $suffix, [$id])->getResultArray();
        $layout = $this->query('SELECT j.*,c.status,c.is_cetak,c.bahan_stok_id,c.bahan_sisa_id FROM dp_cetak_isi j JOIN dp_nota_isi i ON i.id=j.nota_isi_id JOIN dp_cetak c ON c.id=j.cetak_id WHERE i.nota_id=? ORDER BY j.cetak_id,j.nota_isi_id' . $suffix, [$id])->getResultArray();
        $taken = $this->query('SELECT id FROM dp_pengambilan WHERE nota_id=? ORDER BY id' . $suffix, [$id])->getResultArray();
        $pickupItems = $this->query('SELECT p.* FROM dp_pengambilan_isi p JOIN dp_nota_isi i ON i.id=p.nota_isi_id WHERE i.nota_id=? ORDER BY p.pengambilan_id,p.nota_isi_id' . $suffix, [$id])->getResultArray();
        return ['header' => $header, 'items' => $items, 'layouts' => $layout, 'taken' => $taken, 'pickupItems' => $pickupItems,
            'revision' => PrintingNotaService::fingerprint([$header, $items, $layout, $taken, $pickupItems])];
    }

    public function page(int $id): array
    {
        $state = [];
        $this->transaction(function () use ($id, &$state): void { $state = $this->snapshot($id); }, 'REPEATABLE READ');
        return $state;
    }

    public function preview(int $id, array $payload, User $actor): array
    {
        $plan = [];
        $this->transaction(function () use ($id, $payload, $actor, &$plan): void {
            $plan = $this->plan($this->snapshot($id), $payload, $actor, false);
        }, 'REPEATABLE READ');
        return $plan;
    }

    public function save(int $id, array $payload, User $actor, ?string $preview): void
    {
        $this->transaction(function () use ($id, $payload, $actor, $preview): void {
            $state = $this->snapshot($id, true);
            $plan = $this->plan($state, $payload, $actor, true);
            if ($preview === null || !hash_equals($preview, PrintingNotaService::fingerprint($plan))) throw new DomainException('Lakukan preview ulang sebelum menyimpan.');
            if ($plan['detach'] && ($payload['konfirmasi_h12'] ?? null) !== '1') throw new DomainException('Konfirmasi H12 wajib sebelum melepas alokasi layout.');
            $header = $plan['header'];
            $now = date('Y-m-d H:i:s');
            $refunds = new PrintingRefundService($this->db, $this->access);
            if ($plan['financial']) {
                if ($plan['approval'] && (!$this->access->allows('printing.h07', $actor) || ($payload['konfirmasi_h07'] ?? null) !== '1')) throw new DomainException('Perubahan ini memerlukan validasi ulang H07.');
                $header += ['diskon_validasi_user_id' => $plan['approval'] ? $actor->id : null, 'diskon_validasi_at' => $plan['approval'] ? $now : null];
            }
            foreach ($plan['detach'] as $pair) {
                $this->write($this->db->table('dp_cetak_isi')->where(['cetak_id' => $pair['cetak_id'], 'nota_isi_id' => $pair['nota_isi_id']])->delete());
            }
            foreach ($plan['removed'] as $item) $this->write($this->db->table('dp_nota_isi')->where(['id' => $item, 'nota_id' => $id])->delete());
            $max = max([0, ...array_column($state['items'], 'urutan_item')]);
            foreach ($plan['items'] as $item) {
                $fields = array_intersect_key($item, array_flip(self::ITEM)) + ['updated_at' => $now];
                if (isset($item['id'])) {
                    if (in_array((int) $item['id'], array_map('intval', array_column($plan['detach'], 'nota_isi_id')), true)) $fields['status_cetak'] = 1;
                    $this->write($this->db->table('dp_nota_isi')->where(['id' => $item['id'], 'nota_id' => $id])->update($fields));
                } else {
                    if (++$max > 65535) throw new DomainException('Urutan item nota habis.');
                    $isService = (int) $item['kategori_snapshot'] !== 0;
                    $this->write($this->db->table('dp_nota_isi')->insert($fields + ['nota_id' => $id, 'urutan_item' => $max,
                        'kode' => $state['header']['no_nota'] . '.' . str_pad((string) $max, 2, '0', STR_PAD_LEFT),
                        'status_cetak' => $isService ? 4 : 1, 'status_barang' => $isService ? 1 : 0, 'created_at' => $now]));
                }
            }
            $physical = array_filter($plan['items'], static fn ($i) => (int) $i['kategori_snapshot'] === 0);
            $hasTaken = array_filter($physical, static fn ($i) => PrintingNotaCalculator::decimal($i['qty_diambil'] ?? '0', 999999999, 'Qty diambil') > 0);
            $paid = (int) $state['header']['bayar'];
            $header += ['status_barang' => !$physical ? 1 : ($hasTaken ? 2 : 0), 'status_nota' => $paid >= $header['total'] ? 2 : ($paid > 0 ? 1 : 0),
                'user_ubah' => $actor->id, 'updated_at' => $now];
            $this->write($this->db->table('dp_nota')->where('id', $id)->update($header));
            if ($plan['financial']) {
                $basis = $refunds->createBasis($state['header'], (int) $header['total'], $actor, $now);
                if ($plan['refund'] !== null) {
                    if ($basis === null) throw new DomainException('Edit tidak menghasilkan dasar refund.');
                    $refunds->recordLocked($refunds->nota($id, true), $basis, $plan['refund'], $actor, $now);
                }
            }
        });
    }

    public function cancel(int $id, mixed $revision, mixed $reason, User $actor): void
    {
        if (!$this->access->allows('printing.h05', $actor)) throw new DomainException('Pembatalan memerlukan H05.');
        if (!is_string($reason) || !mb_check_encoding($reason, 'UTF-8') || trim($reason) === '' || mb_strlen($reason) > 255) throw new DomainException('Alasan batal wajib, maksimal 255 karakter.');
        $this->transaction(function () use ($id, $revision, $reason, $actor): void {
            $state = $this->snapshot($id, true);
            $this->checkRevision($state, $revision);
            $h = $state['header'];
            if ((int) $h['status_nota'] === 3 || (string) $h['bayar'] !== '0' || (string) $h['legacy_bayar'] !== '0'
                || $state['layouts'] || $state['taken'] || $state['pickupItems'] || $this->produced($state)
                || array_filter($state['items'], static fn ($i) => (int) $i['kategori_snapshot'] === 0 && ((float) $i['qty_diambil'] > 0 || (int) $i['status_barang'] !== 0))
                || $this->query('SELECT id FROM dp_nota_bayar WHERE nota_id=? LIMIT 1 FOR UPDATE', [$id])->getRow()
                || $this->query('SELECT id FROM dp_nota_refund WHERE nota_id=? LIMIT 1 FOR UPDATE', [$id])->getRow()
                || $this->query('SELECT id FROM dp_nota_refund_dasar WHERE nota_id=? LIMIT 1 FOR UPDATE', [$id])->getRow()
                || $this->query('SELECT id FROM dp_laporan_isi WHERE nota_id=? LIMIT 1 FOR UPDATE', [$id])->getRow()) {
                throw new DomainException('Nota batal, sudah dibayar/diproduksi, atau memiliki relasi yang harus dipertahankan.');
            }
            $this->write($this->db->table('dp_nota_isi')->where('nota_id', $id)->delete());
            $this->write($this->db->table('dp_nota')->where('id', $id)->update(['status_nota' => 3, 'alasan_batal' => trim($reason),
                'user_ubah' => $actor->id, 'updated_at' => date('Y-m-d H:i:s')]));
        });
    }

    private function plan(array $state, array $payload, User $actor, bool $lock): array
    {
        if (!$this->access->allows('printing.h04', $actor)) throw new DomainException('Perubahan memerlukan H04.');
        $this->checkRevision($state, $payload['revision'] ?? null);
        $h = $state['header'];
        $physical = array_filter($state['items'], static fn ($i) => (int) $i['kategori_snapshot'] === 0);
        if (!in_array((int) $h['status_nota'], [0, 1], true) || $this->produced($state) || ($physical && (int) $h['status_barang'] === 1)) {
            throw new DomainException('Nota lunas, batal, diproduksi, atau seluruh barang fisik telah diambil.');
        }
        $inputs = $payload['items'] ?? null;
        if (!is_array($inputs) || !array_is_list($inputs) || !$inputs || count($inputs) > 65535) throw new DomainException('Rincian nota tidak valid.');
        $old = array_column($state['items'], null, 'id');
        $remaining = $old; $items = []; $detach = []; $financial = ($payload['ubah_diskon'] ?? null) === '1';
        $new = [];
        foreach ($inputs as $index => $input) {
            if (!is_array($input)) throw new DomainException('Rincian nota tidak valid.');
            if (empty($input['id'])) { $new[$index] = $input; $financial = true; continue; }
            $id = PrintingNotaCalculator::integer($input['id'], 4294967295, 'Item', 1);
            $item = $remaining[$id] ?? throw new DomainException('Item bukan milik nota atau dikirim dua kali.');
            unset($remaining[$id]);
            $next = $item;
            foreach (['tema', 'finishing_custom', 'target_selesai'] as $field) {
                if (!array_key_exists($field, $input)) continue;
                $value = $input[$field];
                if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > 255) throw new DomainException('Metadata item tidak valid.');
                $next[$field] = trim($value) ?: null;
            }
            if ($next['tema'] === null || ($next['target_selesai'] !== null && !PrintingNotaService::validDate($next['target_selesai']))
                || ($next['finishing_custom'] !== null && $next['finishing_id'] !== null)) throw new DomainException('Tema, finishing atau target tidak valid.');
            $basisChanged = false;
            foreach (['qty' => 999999999, 'lebar' => 99999, 'panjang' => 99999] as $field => $max) {
                if (!array_key_exists($field, $input)) continue;
                $num = PrintingNotaCalculator::decimal($input[$field], $max, $field);
                if ($num === PrintingNotaCalculator::decimal($item[$field], $max, $field)) continue;
                $next[$field] = PrintingNotaCalculator::format($num);
                $basisChanged = true;
            }
            if ($basisChanged) {
                if ((string) $item['promo_nominal'] !== '0' || $item['hpp_satuan'] === null || $item['hpp_total'] === null) throw new DomainException('Basis item berpromo atau HPP tidak diketahui tidak dapat diubah.');
                $rumus = (int) $item['rumus_snapshot'];
                if ($rumus !== 0 && ($next['lebar'] !== $item['lebar'] || $next['panjang'] !== $item['panjang'])) throw new DomainException('Dimensi item nonluas tidak dapat diubah.');
                $calc = (new PrintingNotaCalculator())->calculate([['product' => ['hpp' => $item['hpp_satuan'], 'rumus' => $rumus,
                    'kategori' => $item['kategori_snapshot'], 'lebar' => $rumus === 0 ? '0' : $item['lebar'], 'panjang' => $rumus === 0 ? '0' : $item['panjang']],
                    'input' => ['qty' => preg_replace('/\.00\z/', '', $next['qty']), 'lebar' => $next['lebar'], 'panjang' => $next['panjang'], 'harga_min' => $item['harga_min']],
                    'price' => ['harga' => $item['harga'], 'sumber' => 'historis']]], 'nominal', '0', '100')['items'][0];
                unset($calc['sumber_harga']);
                $next = array_replace($next, $calc); $financial = true;
            }
            if ($basisChanged || $next['tema'] !== $item['tema'] || $next['finishing_custom'] !== $item['finishing_custom']) {
                $this->planDetach($state, $id, $actor, $detach, $lock);
            }
            $items[$index] = $next;
        }
        foreach ($remaining as $id => $item) {
            $this->planDetach($state, (int) $id, $actor, $detach, $lock);
            $financial = true;
        }
        if ($new) {
            $fresh = (new PrintingNotaService($this->db))->calculate(['konsumen_id' => $h['konsumen_id'], 'tgl_nota' => $h['tgl_nota'],
                'items' => array_values($new), 'diskon_mode' => 'nominal', 'diskon' => '0'], $actor, $lock);
            foreach (array_keys($new) as $offset => $index) $items[$index] = $fresh['items'][$offset];
        }
        ksort($items); $items = array_values($items);
        $approval = false;
        $header = array_intersect_key($h, array_flip(self::MONEY));
        if ($financial) {
            $limit = service('settings')->get('Printing.diskonMaksPersen');
            if ((int) $h['diskon_nominal'] > 0 && ($payload['ubah_diskon'] ?? null) !== '1') throw new DomainException('Pilih kembali mode dan nilai diskon untuk perubahan finansial.');
            $mode = ($payload['ubah_diskon'] ?? null) === '1' ? ($payload['diskon_mode'] ?? null) : 'nominal';
            if (!is_string($mode)) throw new DomainException('Mode diskon tidak valid.');
            $discount = ($payload['ubah_diskon'] ?? null) === '1' ? ($payload['diskon'] ?? null) : $h['diskon_nominal'];
            $calc = (new PrintingNotaCalculator())->calculate(array_map(static fn ($i) => ['historical' => $i + ['historical_net' => $i['jumlah_bersih']]], $items), $mode, $discount, $limit);
            $approval = $calc['needs_approval']; $items = $calc['items'];
            $header = array_intersect_key($calc, array_flip(self::MONEY));
            if (((int) $header['diskon_nominal'] > 0 || array_filter($items, static fn ($i) => (int) $i['promo_nominal'] > 0)) && !$this->access->allows('printing.h06', $actor)) throw new DomainException('Promo/diskon memerlukan H06.');
        }
        $additional = $financial ? PrintingRefundService::additionalExcess((int) $h['total'], (int) $header['total'], (int) $h['bayar']) : 0;
        $refund = $payload['refund'] ?? null;
        if ($refund !== null) {
            if (!is_array($refund)) throw new DomainException('Data refund tidak valid.');
            $refund = PrintingRefundService::input($refund);
            if ($refund['nominal'] > $additional) throw new DomainException('Refund melebihi tambahan kelebihan bayar dari edit ini.');
        }
        return ['revision' => $state['revision'], 'items' => $items, 'removed' => array_keys($remaining), 'detach' => $detach,
            'header' => $header, 'financial' => $financial, 'approval' => $approval, 'refund' => $refund, 'additional' => $additional];
    }

    private function produced(array $state): bool
    {
        foreach ($state['items'] as $i) if ((int) $i['kategori_snapshot'] === 0 && in_array((int) $i['status_cetak'], [3, 4], true)) return true;
        foreach ($state['layouts'] as $layout) if ((int) $layout['is_cetak'] || in_array((int) $layout['status'], [3, 4], true)) return true;
        return false;
    }

    private function planDetach(array $state, int $id, User $actor, array &$detach, bool $lock): void
    {
        foreach ($state['items'] as $item) if ((int) $item['id'] === $id && (int) $item['kategori_snapshot'] === 0
            && ((float) $item['qty_diambil'] > 0 || (int) $item['status_barang'] !== 0)) throw new DomainException('Item fisik sudah diambil.');
        foreach ($state['pickupItems'] as $row) if ((int) $row['nota_isi_id'] === $id) throw new DomainException('Item terhubung pengambilan dan tidak dapat diubah/dihapus.');
        foreach ($state['layouts'] as $layout) {
            if ((int) $layout['nota_isi_id'] !== $id) continue;
            if (!$this->access->allows('printing.h12', $actor) || $layout['bahan_stok_id'] !== null || $layout['bahan_sisa_id'] !== null
                || !in_array((int) $layout['status'], [0, 1, 2], true)) throw new DomainException('Layout tidak dapat dilepas aman atau membutuhkan H12.');
            $suffix = $lock ? ' FOR UPDATE' : '';
            foreach (['dp_bahan_sisa', 'dp_bahan_limbah'] as $table) {
                if ($this->query("SELECT id FROM $table WHERE cetak_id=? LIMIT 1" . $suffix, [$layout['cetak_id']])->getRow()) throw new DomainException('Layout memiliki konsekuensi bahan.');
            }
            // Preserve the layout and every other allocation, including allocations from other notes.
            $detach[] = ['cetak_id' => $layout['cetak_id'], 'nota_isi_id' => $id];
        }
    }

    private function checkRevision(array $state, mixed $revision): void
    {
        if (!is_string($revision) || !hash_equals($state['revision'], $revision)) throw new DomainException('Nota berubah; buka ulang sebelum melanjutkan.');
    }

    private function query(string $sql, array $args): mixed
    {
        $result = $this->db->query($sql, $args);
        if ($result === false) throw new RuntimeException('Pembacaan perubahan nota gagal.');
        return $result;
    }

    private function write(bool $ok): void
    {
        if (!$ok) throw new RuntimeException('Simpan atau commit perubahan nota tidak dikonfirmasi.');
    }

    private function transaction(callable $operation, string $isolation = 'READ COMMITTED'): void
    {
        $this->query('SET TRANSACTION ISOLATION LEVEL ' . $isolation, []);
        $this->write($this->db->transBegin());
        $committed = false;
        try { $operation(); $this->write($this->db->transStatus() && $this->db->transCommit()); $committed = true; }
        finally { if (!$committed) $this->db->transRollback(); }
    }
}