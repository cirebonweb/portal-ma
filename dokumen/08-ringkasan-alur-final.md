# Ringkasan Alur Final

Acuan aturan bisnis lengkap: [Log Keputusan, Audit A–H](./05-keputusan-terkonfirmasi.md). Ringkasan ini tidak menggantikan keputusan tersebut.

1. Konsumen terdaftar → Penawaran opsional (validasi konversi) atau nota langsung tanpa Draft.
2. Item Cetak/Jasa → spesifikasi produk → promo, diskon, pembulatan dan validasi HPP (A–C).
3. Pembayaran bertahap; edit/batal mengikuti D–E. Refund sebelum setor dikonfirmasi dalam edit sah, backend mencatat; setelah setor H11 menangani tanpa mengubah laporan CS lama.
4. Item Cetak dialokasikan ke produksi Internal/Mitra; SPK tetap 1:1 nota, alokasi bisa lintas nota. Mitra memakai bahan sendiri; Internal memakai stok internal. Koreksi stok transaksi tersendiri, bukan pembalikan otomatis.
5. Barang selesai diserahkan manual atau SPB; bisa sebagian/semua dan sebelum lunas (F).
6. Pembayaran otomatis masuk laporan tanggal transaksi + shift saat input; serah terima shift 1 sore, shift 2 pagi berikutnya; kunci saat diterima (G).
7. Hak akses setiap aktivitas mengikuti H; omzet/piutang dan keuangan lanjutan terpisah.

Pembayaran, produksi dan pengambilan dapat berlangsung paralel. Seluruh tabel non-keuangan dibuat sejak skema awal; CRUD produksi/stok/Billboard/Advertising menunggu laporan stabil. Status produksi sementara manual H12, tanpa record palsu. Tabel adm_* menunggu audit Excel VBA keuangan.
