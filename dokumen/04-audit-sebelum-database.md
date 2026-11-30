# Audit Sebelum Rancangan Database

**Status 30 November 2026: Audit bisnis A–H dan evaluasi Tahap 7 disetujui.** Keputusan aktif dan empat konfirmasi teknis T7-Q1–Q4 berada di [05-keputusan-terkonfirmasi.md](./05-keputusan-terkonfirmasi.md). Riwayat pertanyaan terdahulu tersedia melalui Git.

## Hasil Tahap 7 — audit source read-only

Berdasarkan laporan Cline 30 November 2026 (54 temuan): working tree masih skeleton CI4; migration dan model Printing belum tersedia, controller bisnis/view tidak tersedia, route baseline menunjuk class lama, belum berprefix printing dan belum memakai filter akses CORE. CORE belum terpasang; Shield tersedia dengan konfigurasi bawaan. Empat trigger baseline lokal memakai nama tabel tanpa dp_ dan folder sql diabaikan Git; trigger laporan belum tersedia. Pemeriksaan sintaks PHP dilaporkan lulus, bukan bukti aplikasi berfungsi. Temuan tersebut merupakan laporan audit lokal, bukan hasil pemeriksaan runtime independen.

**Batas verifikasi:** MySQL localhost:3306 menolak koneksi saat audit. Tabel fisik, histori migration, FK/index/trigger dan data lokal belum terverifikasi. Jangan menghapus database lama; periksa metadata read-only saat tersedia. Tidak ada kode, SQL, database atau migration yang diubah pada tahap audit.

## Gerbang Tahap 8 — finalisasi rancangan

- Adaptasi migration digital-printing, bukan merancang dari nol; bedakan baseline, source aktual dan skema target.
- Tetapkan skema target/data dictionary, relasi, constraint, transaksi atomik, pembulatan/alokasi diskon, snapshot HPP, nomor nota aman concurrency, refund, pengambilan, laporan shift, mapping akses CORE dan strategi SQL versioned. Keputusan T7-Q1–Q4 tidak dibuka ulang.
- Master bahan minimum bagian critical path. Nota langsung tidak menunggu Penawaran; produksi/stok penuh dan Admin Keuangan penuh lanjutan.
- Pertahankan kompatibilitas Excel VBA + MDE (06); data 2026 untuk tes, impor 2023+ dan delta cutover. Rancang rekonsiliasi nominal dan pengecualian legacy tanpa menebak nilai.
- Susun skenario pengujian untuk nota/DP/lunas, bukti, kembalian, harga=HPP, diskon 100%, konversi, edit/refund, batal, pengambilan campuran, backdate/shift, laporan terkunci, selisih, concurrency dan migrasi.
- Tahap 8 hanya rancangan untuk persetujuan; jangan pasang CORE, ubah route, tulis/jalankan migration atau trigger, ubah database, commit/push kode. Tahap 9 adalah implementasi dan pengujian; Tahap 10 migrasi/deployment.

Audit runtime masih perlu dilengkapi sebelum penerapan DDL. Jangan membuka audit bisnis baru kecuali ditemukan konflik nyata.
