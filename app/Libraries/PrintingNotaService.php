<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;

/** Snapshot dan transaksi domain; tidak tergantung route atau kalkulasi browser. */
class PrintingNotaService
{
    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public function calculate(array $payload, User $actor, bool $lock = false): array
    {
        $consumer = PrintingNotaCalculator::integer($payload['konsumen_id'] ?? null, 4294967295, 'Konsumen', 1);
        $date = $payload['tgl_nota'] ?? null;
        if (!is_string($date) || !self::validDate($date)) throw new \DomainException('Tanggal nota tidak valid.');
        $inputs = $payload['items'] ?? null;
        if (!is_array($inputs) || !array_is_list($inputs) || !$inputs || count($inputs) > 65535) throw new \DomainException('Item nota wajib diisi.');
        $ids = [];
        foreach ($inputs as $input) {
            if (!is_array($input)) throw new \DomainException('Item tidak valid.');
            $ids[] = PrintingNotaCalculator::integer($input['produk_id'] ?? null, 4294967295, 'Produk', 1);
        }
        $ids = array_values(array_unique($ids)); sort($ids, SORT_NUMERIC);
        // Selaras master tarif: semua produk urut ID -> konsumen -> relasi finishing.
        $products = [];
        foreach ($ids as $id) {
            $row = $this->db->query('SELECT * FROM dp_produk WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [$id])->getRowArray();
            if (!$row || (int) $row['status'] !== 1) throw new \DomainException('Pilih produk aktif.');
            $products[$id] = $row;
        }
        $owner = $this->db->query('SELECT id,divisi FROM konsumen WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [$consumer])->getRowArray();
        if (!$owner || !in_array((int) $owner['divisi'], [0, 1], true)) throw new \DomainException('Konsumen Umum/Printing wajib terdaftar.');
        $lines = []; $metadata = [];
        $resolver = new PrintingPriceResolver($this->db);
        foreach ($inputs as $input) {
            $theme = $input['tema'] ?? null;
            if (!is_string($theme) || trim($theme) === '' || mb_strlen($theme) > 255) throw new \DomainException('Tema wajib, maksimal 255 karakter.');
            $finish = $input['finishing_id'] ?? '';
            $custom = $input['finishing_custom'] ?? '';
            if (!is_string($custom) || mb_strlen($custom) > 255) throw new \DomainException('Finishing custom maksimal 255 karakter.');
            $custom = trim($custom);
            if ($finish !== '' && $finish !== null) {
                $finish = PrintingNotaCalculator::integer($finish, 4294967295, 'Finishing', 1);
                $row = $this->db->query('SELECT id,status FROM dp_finishing WHERE id=?' . ($lock ? ' LOCK IN SHARE MODE' : ''), [$finish])->getRowArray();
                if (!$row || (int) $row['status'] !== 1 || $custom !== '') throw new \DomainException('Pilih satu finishing aktif atau teks custom, bukan keduanya.');
            } else $finish = null;
            $target = $input['target_selesai'] ?? '';
            if ($target !== '' && $target !== null && (!is_string($target) || !self::validDate($target))) throw new \DomainException('Target selesai tidak valid.');
            $id = (int) $input['produk_id'];
            $lines[] = ['product' => $products[$id], 'input' => $input, 'price' => $resolver->resolve($id, $consumer, $date)];
            $metadata[] = ['produk_id' => $id, 'tema' => trim($theme), 'finishing_id' => $finish, 'finishing_custom' => $custom === '' ? null : $custom, 'target_selesai' => $target ?: null];
        }
        $mode = $payload['diskon_mode'] ?? '';
        if (!is_string($mode)) throw new \DomainException('Mode diskon tidak valid.');
        $result = (new PrintingNotaCalculator())->calculate($lines, $mode, $payload['diskon'] ?? null, service('settings')->get('Printing.diskonMaksPersen'));
        if ((PrintingNotaCalculator::decimal($result['diskon_persen'], 10000, 'Diskon persen') > 0 || array_sum(array_column($result['items'], 'promo_nominal')) > 0) && !$this->access->allows('printing.h06', $actor)) throw new \DomainException('Promo/diskon memerlukan H06.');
        foreach ($result['items'] as $key => &$item) $item += $metadata[$key];
        unset($item);
        return $result + ['konsumen_id' => $consumer, 'tgl_nota' => $date];
    }

    public function create(array $payload, User $actor, ?string $previewHash = null): array
    {
        if (!$this->access->allows('printing.h03', $actor)) throw new \DomainException('Tidak berwenang membuat nota.');
        if (!$this->db->transBegin()) throw new \RuntimeException('Transaksi tidak dapat dimulai.');
        $committed = false;
        try {
            $result = $this->calculate($payload, $actor, true);
            $validator = null; $validatedAt = null;
            if ($result['needs_approval']) {
                if (!$this->access->allows('printing.h07', $actor) || ($payload['konfirmasi_h07'] ?? null) !== '1') throw new \DomainException('Diskon khusus/100% harus dikonfirmasi saat simpan oleh pengguna sesi berwenang H07.');
                if ($previewHash === null || !hash_equals($previewHash, self::fingerprint($result))) throw new \DomainException('Rincian/harga telah berubah atau belum diperiksa. Periksa kalkulasi dan konfirmasi ulang H07.');
                $validator = $actor->id; $validatedAt = date('Y-m-d H:i:s');
            }
            $number = $this->allocateNumber();
            $now = date('Y-m-d H:i:s');
            $allServices = count(array_filter($result['items'], static fn ($i) => $i['kategori_snapshot'] === 0)) === 0;
            $header = array_intersect_key($result, array_flip(['konsumen_id', 'tgl_nota', 'subtotal', 'diskon_persen', 'diskon_nominal', 'diskon_efektif', 'total']));
            $header += ['no_nota' => $number, 'status_nota' => $result['gratis'] ? 2 : 0, 'status_barang' => $allServices ? 1 : 0,
                'diskon_validasi_user_id' => $validator, 'diskon_validasi_at' => $validatedAt,
                'user_buat' => $actor->id, 'user_ubah' => $actor->id, 'created_at' => $now, 'updated_at' => $now];
            if (!$this->db->table('dp_nota')->insert($header)) throw new \RuntimeException('Header nota gagal disimpan.');
            $id = (int) $this->db->insertID();
            foreach ($result['items'] as $key => $item) {
                unset($item['sumber_harga']);
                $item += ['nota_id' => $id, 'urutan_item' => $key + 1, 'kode' => $number . '.' . str_pad((string) ($key + 1), 2, '0', STR_PAD_LEFT),
                    'status_cetak' => $item['kategori_snapshot'] ? 4 : 1, 'status_barang' => $item['kategori_snapshot'] ? 1 : 0,
                    'created_at' => $now, 'updated_at' => $now];
                $this->insertItem($item);
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new \RuntimeException('Commit nota gagal.');
            $committed = true;
            return ['id' => $id, 'no_nota' => $number];
        } finally {
            if (!$committed) $this->db->transRollback();
        }
    }

    protected function insertItem(array $item): void
    {
        if (!$this->db->table('dp_nota_isi')->insert($item)) throw new \RuntimeException('Item nota gagal disimpan.');
    }

    public static function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date && $date >= '1000-01-01';
    }

    public static function fingerprint(array $calculation): string
    {
        return hash('sha256', json_encode($calculation, JSON_THROW_ON_ERROR));
    }

    protected function allocateNumber(): string
    {
        // Upsert awal juga mengambil lock pada row yang sama saat dua koneksi pertama bersaing.
        if (!$this->db->query("INSERT INTO dp_nomor_urut(kode,nomor_terakhir) VALUES('nota',0) ON DUPLICATE KEY UPDATE kode=VALUES(kode)")) throw new \RuntimeException('Allocator tidak tersedia.');
        $last = (int) $this->db->query("SELECT nomor_terakhir FROM dp_nomor_urut WHERE kode='nota' FOR UPDATE")->getRow()->nomor_terakhir;
        if ($last >= 4294967295) throw new \DomainException('Kapasitas nomor nota habis.');
        $next = $last + 1;
        if (!$this->db->table('dp_nomor_urut')->where('kode', 'nota')->update(['nomor_terakhir' => $next, 'updated_at' => date('Y-m-d H:i:s')])) throw new \RuntimeException('Allocator gagal diperbarui.');
        return str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}