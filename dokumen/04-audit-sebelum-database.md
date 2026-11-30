# Audit Sebelum Rancangan Database

**Status 30 November 2026: Audit A–H, Tahap 7, dan Tahap 8B disetujui. Tahap 8 ditutup.**

Cline melaporkan audit Tahap 7 atas skeleton CI4, CORE belum terpasang, migration bisnis belum tersedia dan SQL baseline belum versioned. Pada Tahap 8/8B database lokal portal_ma berhasil diakses, hanya tabel migrations dengan 0 riwayat bisnis; Shield/Settings/CORE belum dijalankan. Database referensi digital_printing diperiksa. Ini hasil laporan Cline, bukan verifikasi runtime independen ChatGPT. Tidak ada kode/DDL berubah selama perancangan.

Keputusan aktif di [05](./05-keputusan-terkonfirmasi.md), data dictionary di [03](./03-skema-db-printing.md), roadmap di [00](./00-konsep-utama.md), legacy di [06](./06-migrasi-excel-mde.md). Tidak membuka audit bisnis baru.

## Gerbang implementasi
Tahap 9A hanya fondasi vendor CORE/Shield/Settings, verifikasi dependency, konfigurasi, migration vendor pada database lokal yang tepat dan smoke test. Jangan membuat migration bisnis atau CRUD pada 9A. Tahap 9B akses, 9C seluruh skema awal non-keuangan (termasuk produksi/persediaan/Billboard/Advertising sesuai rancangan), kemudian CRUD prioritas nota/pembayaran/laporan. Tabel adm_* menunggu audit Excel VBA keuangan. Detail produksi tetap audit terpisah. Uji setiap subtahap, laporkan perubahan, jangan commit/push sebelum persetujuan. Tahap 10 migrasi/cutover.

Uji integrasi wajib: concurrency nomor/konversi, margin/HPP historis, diskon 100%, kembalian/bukti, pembayaran lintas shift, refund sebelum/sesudah setor, lock/reopen, edit setelah setor, pengambilan manual/SPB, legacy belum lunas menerima pembayaran baru, rekonsiliasi nominal/qty/referensi asli. Jangan reset database/data penting.
