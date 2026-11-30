# Indeks Laporan Implementasi Portal MA

Folder ini menyimpan catatan implementasi aktual, hasil pengujian, kendala, dan status pekerjaan. Dokumen konsep serta keputusan bisnis tetap berada pada folder `dokumen/` utama.

| Tahap | Laporan | Status | Tanggal pembaruan | Commit implementasi | Pekerjaan berikutnya |
|---|---|---|---|---|---|
| 9A | [Fondasi vendor dan migration](09A-fondasi-dan-migration.md) | Ditutup; baseline diterima dan pemeriksaan penutup lulus | 30 November 2026 | `1da5e2c7e6d5580af7880124e8d9c5f9b6bb354d` | Lanjut 9B; 102 assertion regresi, 34 assertion penutup dan 9 pemeriksaan HTTP lulus. |
| 9B | [Hak akses CORE dan navigasi](09B-hak-akses-dan-navigasi.md) | Fondasi teknis diterima; finalisasi wewenang ditunda | 30 November 2026 | `1f3e13106d6c5b87245345248c4477953b3e5f3a` (push berhasil) | Master minimum dan nota diprioritaskan; meeting hak akses terpisah. |
| 9C | [Master minimum dan ekosistem nota](09C-master-data.md) | Rencana diterima; Paket 0 selesai diuji awal; master belum implementasi | 30 November 2026 | Paket `feat: secure 9C development and test foundation`; SHA/status push dicatat sesudah commit | Lanjut P1-a konsumen/tipe, lalu P1-b–d; 21 test/1.171 assertion + 157 HTTP termasuk browser CORE lulus. Belum 9D. |

## Ketentuan pembaruan

Tahap 9B: [Hak akses CORE dan navigasi](09B-hak-akses-dan-navigasi.md) — implementasi dan pengujian terarah selesai 30 November 2026, fondasi diterima secara teknis; matriks final menunggu meeting manajemen. Prioritas selanjutnya master minimum dan nota, termasuk print-out dan statistik. Hasil: 11 test/899 assertion policy, 117 assertion HTTP, 9 assertion smoke seed lulus. Batas suite bawaan dan transaksi yang belum tersedia dijelaskan pada laporan.

- Gunakan satu laporan per subtahap dan perbarui laporan yang sama untuk revisi dalam subtahap tersebut.
- Referensi commit pada laporan harus menunjuk implementasi yang benar-benar sudah dibuat.
- Status **selesai diuji awal** berarti migration dan smoke test yang dicatat di laporan telah dijalankan; bukan jaminan seluruh fungsi bisnis Tahap berikutnya telah dibangun.