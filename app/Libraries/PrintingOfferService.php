<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use DomainException;
use RuntimeException;

final class PrintingOfferService
{
    private const MONEY = ['subtotal', 'diskon_persen', 'diskon_nominal', 'diskon_efektif', 'total'];
    private const ITEM = ['produk_id', 'finishing_id', 'tema', 'finishing_custom', 'lebar', 'panjang', 'luas', 'qty', 'target_selesai', 'kategori_snapshot', 'rumus_snapshot', 'harga', 'promo_nominal', 'jumlah', 'alokasi_diskon', 'harga_min', 'keterangan_legacy'];
    public const LABEL = ['Dibuat', 'Disetujui', 'Kedaluwarsa', 'Ditolak', 'Dikonversi'];

    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public static function status(array $header, ?string $today = null): int
    {
        $status = (int) $header['status'];
        return in_array($status, [0, 1], true) && $header['berlaku_sampai'] < ($today ?? date('Y-m-d')) ? 2 : $status;
    }

    public function state(int $id, bool $lock = false): ?array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $header = $this->db->query('SELECT * FROM dp_penawaran WHERE id=?' . $suffix, [$id])->getRowArray();
        if (!$header) return null;
        $items = $this->db->query('SELECT * FROM dp_penawaran_isi WHERE penawaran_id=? ORDER BY urutan_item' . $suffix, [$id])->getResultArray();
        $replacement = $this->db->query('SELECT id FROM dp_penawaran WHERE menggantikan_id=?' . $suffix, [$id])->getRow()->id ?? null;
        $replacement = $replacement === null ? null : (int) $replacement;
        return ['header' => $header, 'items' => $items, 'replacement' => $replacement, 'status' => self::status($header),
            'revision' => PrintingNotaService::fingerprint([$header, $items, $replacement])];
    }

    public function preview(?int $id, array $input, User $actor, bool $lock = false): array
    {
        $this->allow('h01', $actor);
        $state = $id === null ? null : $this->checked($id, $input, $lock);
        if ($state && !in_array((int) $state['header']['status'], [0, 1, 2], true)) throw new DomainException('Penawaran tidak dapat direvisi.');
        $date = $input['tgl_nota'] ?? null;
        $until = $input['berlaku_sampai'] ?? null;
        if (!is_string($date) || !PrintingNotaService::validDate($date) || !is_string($until) || !PrintingNotaService::validDate($until)
            || $until < $date || $until < date('Y-m-d')) throw new DomainException('Tanggal atau masa berlaku tidak valid.');
        $calc = (new PrintingNotaService($this->db, $this->access))->calculate($input, $actor, $lock);
        $hash = PrintingNotaService::fingerprint([$calc, $until, $state['revision'] ?? null]);
        return ['calc' => $calc, 'hash' => $hash, 'state' => $state, 'until' => $until];
    }

    public function save(?int $id, array $input, User $actor, ?string $preview): int
    {
        return $this->transaction(function () use ($id, $input, $actor, $preview): int {
            $plan = $this->preview($id, $input, $actor, true);
            if ($preview === null || !hash_equals($plan['hash'], $preview)) throw new DomainException('Lakukan preview ulang; data berubah.');
            $calc = $plan['calc'];
            $state = $plan['state'];
            $replace = $state && ((int) $state['header']['status'] === 1 || $state['header']['disetujui_at'] !== null);
            $now = date('Y-m-d H:i:s');
            $header = array_intersect_key($calc, array_flip(self::MONEY)) + ['konsumen_id' => $calc['konsumen_id'], 'tgl_penawaran' => $calc['tgl_nota'], 'berlaku_sampai' => $plan['until'],
                'status' => 0, 'disetujui_at' => null, 'disetujui_oleh' => null, 'diskon_validasi_user_id' => null,
                'diskon_validasi_at' => null, 'user_ubah' => $actor->id, 'updated_at' => $now];
            if (!$state || $replace) {
                $this->write($this->db->table('dp_penawaran')->insert($header + ['no_penawaran' => PrintingNumberAllocator::next($this->db, 'penawaran'), 'menggantikan_id' => $replace ? $id : null, 'user_buat' => $actor->id, 'created_at' => $now]));
                $id = (int) $this->db->insertID();
            } else {
                $this->write($this->db->table('dp_penawaran')->where('id', $id)->update($header));
                $this->write($this->db->table('dp_penawaran_isi')->where('penawaran_id', $id)->delete());
            }
            foreach ($calc['items'] as $key => $item) {
                $this->write($this->db->table('dp_penawaran_isi')->insert(array_intersect_key($item, array_flip(self::ITEM)) + ['penawaran_id' => $id, 'urutan_item' => $key + 1, 'created_at' => $now, 'updated_at' => $now]));
            }
            return $id;
        });
    }

    public function decide(int $id, array $input, User $actor, bool $approve): void
    {
        $this->allow('h02', $actor);
        $this->transaction(function () use ($id, $input, $actor, $approve): void {
            $state = $this->checked($id, $input, true);
            if ($state['status'] !== 0) throw new DomainException('Hanya Penawaran belum disetujui dan masih berlaku yang dapat diputuskan.');
            if ($approve) {
                $this->requireDiscountValidation($state, $actor);
                $this->conversionItems($state);
            }
            $now = date('Y-m-d H:i:s');
            $this->write($this->db->table('dp_penawaran')->where('id', $id)->update(['status' => $approve ? 1 : 3,
                'disetujui_at' => $approve ? $now : null, 'disetujui_oleh' => $approve ? $actor->id : null, 'user_ubah' => $actor->id, 'updated_at' => $now]));
        });
    }

    public function validateDiscount(int $id, array $input, User $actor): void
    {
        $this->allow('h07', $actor);
        if (($input['konfirmasi_h07'] ?? null) !== '1') throw new DomainException('Konfirmasi rincian Penawaran untuk validasi H07.');
        $this->transaction(function () use ($id, $input, $actor): void {
            $state = $this->checked($id, $input, true);
            if (!in_array($state['status'], [0, 1], true) || !$this->requiresH07($state)) {
                throw new DomainException('Hanya diskon khusus/100% pada Penawaran aktif yang perlu divalidasi.');
            }
            $this->conversionItems($state);
            $now = date('Y-m-d H:i:s');
            $this->write($this->db->table('dp_penawaran')->where('id', $id)->update([
                'diskon_validasi_user_id' => $actor->id, 'diskon_validasi_at' => $now, 'user_ubah' => $actor->id, 'updated_at' => $now,
            ]));
        });
    }

    public function convert(int $id, array $input, User $actor): array
    {
        $this->allow('h02', $actor);
        return $this->transaction(function () use ($id, $input, $actor): array {
            $state = $this->checked($id, $input, true);
            $header = $state['header'];
            if ($state['status'] !== 1 || !$header['disetujui_oleh'] || !$header['disetujui_at']) throw new DomainException('Penawaran harus disetujui dan masih berlaku.');
            $this->requireDiscountValidation($state, $actor);
            $items = $this->conversionItems($state);
            $now = date('Y-m-d H:i:s');
            $result = array_intersect_key($header, array_flip(self::MONEY)) + ['konsumen_id' => $header['konsumen_id'], 'tgl_nota' => date('Y-m-d'), 'gratis' => (int) $header['total'] === 0, 'items' => $items];
            $validator = $header['diskon_validasi_user_id'];
            $saved = (new PrintingNotaService($this->db, $this->access))->storeCalculated($result, $actor,
                $validator === null ? null : (int) $validator, $header['diskon_validasi_at'], $id);
            $this->write($this->db->table('dp_penawaran')->where('id', $id)->update(['status' => 4, 'user_ubah' => $actor->id, 'updated_at' => $now]));
            return $saved;
        });
    }

    public function requiresH07(array $state): bool
    {
        $h = $state['header'];
        $limit = PrintingNotaCalculator::decimal(service('settings')->get('Printing.diskonMaksPersen'), 10000, 'Batas diskon');
        return (int) $h['total'] === 0 || PrintingNotaCalculator::decimal($h['diskon_persen'], 10000, 'Diskon') > $limit
            || (int) $h['diskon_nominal'] * 10000 > (int) $h['subtotal'] * $limit;
    }

    private function requireDiscountValidation(array $state, User $actor): void
    {
        $h = $state['header'];
        if ((int) $h['diskon_nominal'] > 0 || array_filter($state['items'], static fn ($i) => (int) $i['promo_nominal'] > 0)) $this->allow('h06', $actor);
        if ($this->requiresH07($state) && ($h['diskon_validasi_user_id'] === null || $h['diskon_validasi_at'] === null)) {
            throw new DomainException('Wajib validasi H07 melalui aksi terpisah pada rincian Penawaran.');
        }
    }

    private function conversionItems(array $state): array
    {
        $h = $state['header'];
        $items = $state['items'];
        if (!$items || (int) $h['subtotal'] <= 0 || (int) $h['subtotal'] - (int) $h['diskon_efektif'] !== (int) $h['total']
            || array_sum(array_column($items, 'jumlah')) !== (int) $h['subtotal'] || array_sum(array_column($items, 'alokasi_diskon')) !== (int) $h['diskon_efektif']
            || ((int) $h['total'] === 0 && (int) $h['diskon_nominal'] !== (int) $h['subtotal'])) throw new DomainException('Nilai Penawaran tidak konsisten; revisi dan setujui ulang.');
        $products = [];
        $ids = array_unique(array_column($items, 'produk_id')); sort($ids, SORT_NUMERIC);
        foreach ($ids as $key) $products[$key] = $this->db->query('SELECT * FROM dp_produk WHERE id=? FOR UPDATE', [$key])->getRowArray();
        $consumer = $this->db->query('SELECT divisi FROM konsumen WHERE id=? FOR UPDATE', [$h['konsumen_id']])->getRowArray();
        if (!$consumer || !in_array((int) $consumer['divisi'], [0, 1], true)) throw new DomainException('Konsumen tidak lagi memenuhi syarat; revisi Penawaran.');
        $lines = [];
        foreach ($items as $item) {
            $p = $products[$item['produk_id']];
            if ($item['kategori_snapshot'] === null || $item['rumus_snapshot'] === null || !$p || (int) $p['status'] !== 1
                || (int) $p['kategori'] !== (int) $item['kategori_snapshot'] || (int) $p['rumus'] !== (int) $item['rumus_snapshot']) {
                throw new DomainException('Snapshot tidak lengkap atau master berubah; revisi dan setujui ulang.');
            }
            foreach (['lebar', 'panjang'] as $field) if (((int) $p['rumus'] === 1 || (float) $p[$field] > 0) && (string) $p[$field] !== (string) $item[$field]) {
                throw new DomainException('Ukuran master tidak kompatibel; revisi dan setujui ulang.');
            }
            if ($item['finishing_id'] !== null && (int) ($this->db->query('SELECT status FROM dp_finishing WHERE id=? LOCK IN SHARE MODE', [$item['finishing_id']])->getRow()->status ?? 0) !== 1) throw new DomainException('Finishing tidak aktif; revisi dan setujui ulang.');
            $line = array_intersect_key($item, array_flip(self::ITEM)) + PrintingNotaCalculator::offerHpp($item, $p['hpp']);
            $line['jumlah_bersih'] = (int) $item['jumlah'] - (int) $item['alokasi_diskon'];
            if ($line['jumlah_bersih'] < 0 || ((int) $h['total'] !== 0 && $line['jumlah_bersih'] <= $line['hpp_total'])) throw new DomainException('Margin tidak memenuhi HPP terkini; revisi dan setujui ulang.');
            $line['kategori_snapshot'] = (int) $line['kategori_snapshot'];
            $lines[] = $line;
        }
        return $lines;
    }

    private function checked(int $id, array $input, bool $lock): array
    {
        $state = $this->state($id, $lock);
        if (!$state || $state['replacement'] !== null) throw new DomainException('Penawaran tidak ditemukan atau telah digantikan.');
        if (!is_string($input['revision'] ?? null) || !hash_equals($state['revision'], $input['revision'])) throw new DomainException('Penawaran berubah; muat ulang.');
        return $state;
    }

    private function allow(string $permission, User $actor): void
    {
        if (!$this->access->allows('printing.' . $permission, $actor)) throw new DomainException('Aksi memerlukan ' . strtoupper($permission) . '.');
    }

    private function write(bool $ok): void { if (!$ok) throw new RuntimeException('Transaksi Penawaran gagal.'); }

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