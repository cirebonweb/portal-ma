# 9H — Pengambilan dan Penawaran

**Status:** paket awal H12/H13 manual `b2f1b0c` diterima. Paket SPB/H14 dan skema relasi revisi diuji pada database test; alur Penawaran belum selesai. Tidak memulai 9I.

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

## Paket lanjutan: SPB, H14, dan skema revisi

- Migration `2026-12-02-000003` dan `2026-12-02-000004` menambah skema yang disetujui tanpa mengubah baseline atau trigger. Uji install/rollback/reapply dan penolakan rollback yang menghapus histori revisi lulus pada `portal_ma_test` dan `portal_ma_test_fresh`, dengan `SELECT DATABASE()` pada koneksi aktual. Database fresh yang sudah tersedia dipakai untuk menjalankan `latest()`; database tidak dikosongkan ulang. DDL 9H belum diterapkan pada `portal_ma`.
- Manual dan SPB memakai service yang sama. Allocator `spb` serta header/detail dicatat dalam transaksi yang sama. H14 menyimpan snapshot lengkap sebelum/sesudah dan mempertahankan detail serta nomor asli jika pencatatan dibatalkan. Saldo historis yang sudah tercermin pada qty kumulatif dipertahankan dengan menerapkan hanya delta detail modern; data yang tidak konsisten ditolak. ID log terakhir mencegah revisi lama kembali berlaku.
- Uji integrasi pengambilan mencakup konflik dua koneksi pada item sama, penerbitan SPB pada dua nota berbeda, koreksi bersamaan dengan pengambilan, rollback, dan saldo legacy. Rerun HTTP gabungan non-browser mencapai `SUCCESS: 695 HTTP assertions; target portal_ma_test`. Bukti Edge paket awal tetap terpisah.
- Konversi Penawaran tertahan: `dp_penawaran_isi` menyimpan spesifikasi numerik dan nilai transaksi, tetapi tidak menyimpan kategori dan rumus yang disetujui. Mengambilnya dari master saat konversi tidak bisa membuktikan keduanya tidak berubah. Usulan terbatas: `kategori_snapshot` dan `rumus_snapshot` pada item, tanpa snapshot HPP; jika histori tanpa snapshot, wajib revisi dan persetujuan ulang. Belum ada kolom tambahan atau alur mutasi Penawaran. Uji persaingan konversi dan revisi juga belum dijalankan.
- Uji restore backup development secara terisolasi menjadi syarat 9I, bukan dikerjakan pada paket ini.