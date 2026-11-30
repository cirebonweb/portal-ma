# Indeks Laporan Implementasi Portal MA

Folder ini menyimpan catatan implementasi aktual, hasil pengujian, kendala, dan status pekerjaan. Dokumen konsep serta keputusan bisnis tetap berada pada folder `dokumen/` utama.

| Tahap | Laporan | Status | Tanggal pembaruan | Commit implementasi | Pekerjaan berikutnya |
|---|---|---|---|---|---|
| 9A | [Fondasi vendor dan migration](09A-fondasi-dan-migration.md) | Koreksi baseline 9 migration diuji; menunggu evaluasi | 30 November 2026 | `1da5e2c7e6d5580af7880124e8d9c5f9b6bb354d` | Evaluasi koreksi refund/legacy; rebuild kedua database dan 102 assertion lulus. Tahap 9B belum dimulai. |

## Ketentuan pembaruan

- Gunakan satu laporan per subtahap dan perbarui laporan yang sama untuk revisi dalam subtahap tersebut.
- Referensi commit pada laporan harus menunjuk implementasi yang benar-benar sudah dibuat.
- Status **selesai diuji awal** berarti migration dan smoke test yang dicatat di laporan telah dijalankan; bukan jaminan seluruh fungsi bisnis Tahap berikutnya telah dibangun.