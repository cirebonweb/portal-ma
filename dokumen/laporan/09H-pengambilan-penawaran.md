# 9H — Pengambilan dan Penawaran

**Status:** audit teknis diterima 2 Desember 2026 (WIB). Implementasi bertahap, dimulai dari H12 dan H13 manual. Tidak memulai 9I.

## Persiapan development

Migration refund `2026-12-02-000002` diterapkan setelah penghentian Apache, pemeriksaan tidak ada koneksi lain ke `portal_ma`, dan backup terkunci `build/portal_ma-pramigrasi-refund-20261202-091605.sql` (130.504 byte; SHA-256 `703083ee0a7661f30808a333965e0949863a78702c4ded0cbb3cf3a90dc19354`). Dump diperiksa untuk target dan terminator; tidak diuji restore. `SELECT DATABASE()` pada koneksi migration memverifikasi `portal_ma`. Riwayat bertambah tepat satu, tabel InnoDB, kolom nullable dan FK komposit diverifikasi. Definisi 16 trigger dan snapshot master/akun yang diperiksa identik (empat akun, termasuk CS dan Supervisor UAT; nol izin individu). Tidak rebuild atau seed ulang. Apache aktif kembali.

## Rancangan skema paket lanjutan

- SPB: `UNIQUE(no_spb)` setelah preflight data non-NULL dan allocator `spb` pada `dp_nomor_urut`. Nomor manual tetap NULL.
- H14: `dp_pengambilan_log` sebagai audit perubahan (ID transaksi, petugas, waktu, alasan, snapshot sebelum/sesudah); penanda batal nullable di header agar transaksi asli dapat tetap ditampilkan tetapi tidak masuk saldo. Tidak menulis qty negatif. Agregat, antrean, dan riwayat harus memakai aturan pembatalan yang sama.
- Penawaran: FK nullable dan unik dari Penawaran baru ke Penawaran yang digantikan. Ini mempertahankan histori dan mencegah dua pengganti langsung; validasi konversi dan penggantian harus mengunci baris lama yang sama. Tidak menambah snapshot HPP Penawaran.

## Paket awal: H12 dan pengambilan manual H13

- Alur manual Draft Produksi → Antrian → Proses → Selesai; hanya untuk item Cetak pada nota aktif, tanpa produksi nyata yang sudah terkait atau pengambilan sebelumnya. Tidak menyentuh stok maupun alokasi produksi.
- Antrean barang siap, pencarian nomor/konsumen/tema, akses riwayat lewat nomor nota, pencatatan parsial atau semua yang siap sebelum lunas. Service mengunci nota dan item, menjaga presisi dua desimal, menolak formulir kedaluwarsa, dan menyimpan transaksi beserta status atomik. Histori legacy yang tidak konsisten ditahan untuk rekonsiliasi, bukan dilengkapi dengan transaksi rekaan.
- Bukti pada `portal_ma_test`: 15 pemeriksaan integrasi khusus termasuk rollback, 95 pemeriksaan integrasi regresi nota/pembayaran/laporan, 11 pemeriksaan migration refund, dan PHPUnit 34 tes/2.091 assertion. Suite HTTP terarah dengan Edge mencapai 92 pemeriksaan; rerun gabungan HTTP tidak menghasilkan penanda selesai. Uji dua koneksi pengambilan dan paket SPB/koreksi/Penawaran masih terbuka.