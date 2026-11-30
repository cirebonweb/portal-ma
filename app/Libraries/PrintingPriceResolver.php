<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Pemilihan sumber master saja; tanpa diskon header/pembulatan/simpan transaksi 9D. */
final class PrintingPriceResolver
{
    public function __construct(private BaseConnection $db) {}

    public function resolve(int $productId, int $consumerId, string $date): array
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) throw new \InvalidArgumentException('Tanggal harga tidak valid.');
        $consumer = $this->db->table('konsumen')->select('id,konsumen_tipe_id')->where('id', $consumerId)->whereIn('divisi', [0, 1])->get()->getRow();
        $product = $this->db->table('dp_produk')->select('id,harga,promo,promo_awal,promo_akhir')->where('id', $productId)->where('status', 1)->get()->getRow();
        if (!$consumer || !$product) throw new \DomainException('Konsumen terdaftar dan produk aktif wajib tersedia.');
        $candidates = ['default' => (int) $product->harga];
        if ($product->promo !== null && $product->promo_awal !== null && $product->promo_akhir !== null && $product->promo_awal <= $date && $date <= $product->promo_akhir) {
            $candidates['promo'] = (int) $product->harga - (int) $product->promo;
        }
        foreach (['tipe' => ['dp_harga_tipe', 'konsumen_tipe_id', $consumer->konsumen_tipe_id], 'khusus' => ['dp_harga_khusus', 'konsumen_id', $consumerId]] as $source => [$table, $owner, $id]) {
            $row = $this->db->table($table)->select('harga')->where($owner, $id)->where('produk_id', $productId)->get()->getRow();
            if ($row) $candidates[$source] = (int) $row->harga;
        }
        if (min($candidates) <= 0) throw new \DomainException('Master harga tidak valid.');
        $harga = min($candidates);
        // Urutan stabil saat seri: default, promo, tipe, khusus. Tidak mengurangi promo dua kali.
        return ['produk_id' => $productId, 'konsumen_id' => $consumerId, 'harga' => $harga, 'sumber' => array_search($harga, $candidates, true)];
    }
}