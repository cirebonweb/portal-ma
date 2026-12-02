# 9H — Pengambilan dan Penawaran

**Status:** diterima secara teknis oleh GPT Chat pada 2 Desember 2026 terhadap commit `a073ad6ba7767cfcb833911e544ab598722c6407`; 9H ditutup. Penerimaan ini bukan izin implementasi 9I atau deployment produksi.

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

- Pada paket awal SPB/H14, migration `2026-12-02-000003` dan `2026-12-02-000004` lulus install/rollback/reapply dan proteksi rollback histori revisi di database test. Saat itu `latest()` dijalankan pada schema test yang sudah ada; bukti fresh install dan rollout development dicatat pada bagian penutupan di bawah.
- Manual dan SPB memakai service yang sama. Allocator `spb` serta header/detail dicatat dalam transaksi yang sama. H14 menyimpan snapshot lengkap sebelum/sesudah dan mempertahankan detail serta nomor asli jika pencatatan dibatalkan. Saldo historis yang sudah tercermin pada qty kumulatif dipertahankan dengan menerapkan hanya delta detail modern; data yang tidak konsisten ditolak. ID log terakhir mencegah revisi lama kembali berlaku.
- Uji integrasi pengambilan mencakup konflik dua koneksi pada item sama, penerbitan SPB pada dua nota berbeda, koreksi bersamaan dengan pengambilan, rollback, dan saldo legacy. Rerun HTTP gabungan non-browser mencapai `SUCCESS: 695 HTTP assertions; target portal_ma_test`. Bukti Edge paket awal tetap terpisah.

## Penutupan Penawaran — 2 Desember 2026 (WIB)

- `84c297e` menambah snapshot kategori/rumus dan pasangan validator/waktu H07 tanpa backfill atau snapshot HPP. `74ca040` mencakup daftar, pencarian, revisi, validasi H07 terpisah, keputusan H02 dan konversi atomik. Revisi sebelum persetujuan mempertahankan nomor dan mulai dari nominal diskon tersimpan; revisi setelah persetujuan membuat pengganti tanpa H07 warisan. H02 tidak membutuhkan H03 dan tidak perlu memiliki H07 ketika bukti sah tersedia. Konversi mempertahankan nilai yang disetujui dan memeriksa kategori, rumus, dimensi, dan margin terhadap HPP terkini.
- Lulus lint PHP/JS, `git diff --check`, PHPUnit 34 tes/2.091 assertion, integrasi Nota (21), pembayaran (56), laporan (18), pengambilan/SPB dan migration regresi. Uji Penawaran membuktikan konversi ganda, kedua urutan kemenangan revisi vs konversi, rollback allocator/header/item/relasi/status, proteksi rollback histori snapshot/H07, harga/HPP/master berubah, legacy, H07 terpisah, kedaluwarsa inklusif, fingerprint usang, dan 100% tervalidasi. Regresi HTTP/Edge sebelumnya mencapai 697 pemeriksaan; suite terarah Penawaran mencapai 109, termasuk Edge.
- Fresh migration berjalan pada instance MariaDB terpisah (`127.0.0.1:33487`) dengan `portal_ma_test_fresh` yang diverifikasi kosong sebelum DDL. Hasil: 23 catatan migration dan 16 trigger, termasuk verifikasi rollback/pasang ulang snapshot serta metadata H07. Ini bukan uji restore backup.
- Development: hentikan Apache, verifikasi tidak ada koneksi lain ke `portal_ma`, lalu buat backup terkunci `build/portal_ma-pramigrasi-9h-20261202-194411.sql` (139.395 byte; SHA-256 `ed364f172d59c473723ba9bcdbae74e3cb78d05767396112604d04eb41c6cc0e`). Periksa target/terminator backup dan `SELECT DATABASE()` pada runner aktual (`portal_ma`, port 3306, server ID 1). Terapkan `2026-12-02-000003`–`000006`; verifikasi riwayat, constraint dan tidak adanya backfill. Data lama di 56 tabel (termasuk master, akun UAT, dan tabel transaksi) serta definisi 16 trigger identik. Apache kembali aktif.
- Uji restore backup development secara terisolasi dan seluruh gerbang kesiapan produksi tetap syarat 9I, belum dikerjakan.