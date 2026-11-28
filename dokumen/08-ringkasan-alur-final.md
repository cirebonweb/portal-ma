# Ringkasan Alur Final

Ringkasan ini memuat aturan bisnis inti saja. Rincian dan alasan keputusan ada
di [Log Keputusan](./05-keputusan-terkonfirmasi.md); struktur database ada di
`app/Database/Migrations/`, dan implementasi trigger ada di `sql/trg_*.sql`.

## Alur

1. CS membuat nota resmi setelah kesepakatan dengan konsumen. Setiap item
   memilih produk master berkategori Cetak atau Jasa; harga transaksi menjadi
   snapshot. Pembayaran dapat dilakukan beberapa kali.
2. Item Cetak dialokasikan ke satu atau beberapa file produksi. File dapat
   menggabungkan item dari beberapa nota. Jalurnya Internal atau Mitra; Jasa
   tidak masuk produksi cetak.
3. Penerimaan barang menambah stok. Produksi Internal memakai stok internal;
   produksi Mitra menggunakan bahan milik Mitra pada alur dasar. Pemakaian
   Internal dapat menyisakan bahan, menghasilkan limbah, atau tidak keduanya,
   bergantung pada bahan dan mesin.
4. Jika terjadi kesalahan setelah pemakaian stok diposting, koreksi stok
   dilakukan sebagai transaksi tersendiri; pembatalan tidak membalikkan stok
   secara otomatis.
5. Setelah hasil diserahkan kembali kepada CS, barang dapat dicatat belum
   diambil, sudah diambil, atau diambil sebagian. Jasa tidak melalui
   pengambilan barang.

## Aturan ringkas

- Harga yang berlaku adalah nilai terendah dari tingkat harga yang berlaku.
- Promo produk dan diskon nota terpisah; masing-masing dapat dinyatakan sebagai
  persen atau nominal.
- Nota yang sudah memiliki pembayaran tidak dapat dibatalkan.
- Pengeluaran belum menjadi modul tersendiri; pengeluaran tetap dicatat pada
  laporan harian.
