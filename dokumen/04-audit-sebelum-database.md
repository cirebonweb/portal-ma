# Audit Sebelum Rancangan Database

**Status 30 November 2026: Audit A–H, Tahap 7, dan Tahap 8B disetujui. Tahap 8 ditutup.**

Cline melaporkan audit Tahap 7 atas skeleton CI4, CORE belum terpasang, migration bisnis belum tersedia dan SQL baseline belum versioned. Pada Tahap 8/8B database lokal portal_ma berhasil diakses, hanya tabel migrations dengan 0 riwayat bisnis; Shield/Settings/CORE belum dijalankan. Database referensi digital_printing diperiksa. Ini hasil laporan Cline, bukan verifikasi runtime independen ChatGPT. Tidak ada kode/DDL berubah selama perancangan.

Keputusan aktif di [05](./05-keputusan-terkonfirmasi.md), data dictionary di [03](./03-skema-db-printing.md), roadmap di [00](./00-konsep-utama.md), legacy di [06](./06-migrasi-excel-mde.md). Tidak membuka audit bisnis baru.

## Gerbang implementasi

Penutupan 9A: baseline diterima pemilik setelah review source migration/trigger/laporan. Pemeriksaan terbatas menghasilkan 102/102 assertion regresi dan 34/34 assertion proteksi saldo/legacy/guard pada `portal_ma_test` dan `portal_ma`, ditambah 9/9 smoke test HTTP autentikasi pada `portal_ma` hasil rebuild. Nominal header legacy bertahan pada metadata, transaksi baru shift 0 ditolak, saldo normal negatif ditolak, guard direset sesudah commit dan error/rollback. Lihat laporan 09A untuk hasil dan batas pengujian; CRUD bisnis belum tersedia. Audit database tidak diulang.
Perluasan cakupan 9A disetujui: fondasi CORE/Shield/Settings, 9 migration seluruh skema non-keuangan, 44 tabel aplikasi, 16 trigger, seeder dan pengujian. Baseline diterima; pemeriksaan penutup lulus. Tahap 9B hak akses/navigasi, 9C CRUD shared/master Printing, kemudian nota/pembayaran/laporan sesuai roadmap 00. Tabel adm_* menunggu audit Excel VBA keuangan. Detail produksi tetap audit terpisah. Uji setiap subtahap dan laporkan perubahan. Pemilik telah meminta commit/push per kelompok pekerjaan yang selesai dan lolos pemeriksaan. Tahap 10 migrasi/cutover.

Uji integrasi wajib: concurrency nomor/konversi, margin/HPP historis, diskon 100%, kembalian/bukti, pembayaran lintas shift, refund sebelum/sesudah setor, lock/reopen, edit setelah setor, pengambilan manual/SPB, legacy belum lunas menerima pembayaran baru, rekonsiliasi nominal/qty/referensi asli. Jangan reset database/data penting.
