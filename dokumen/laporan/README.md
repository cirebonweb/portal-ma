# Indeks Laporan Implementasi Portal MA

Folder ini menyimpan catatan implementasi aktual, hasil pengujian, kendala, dan status pekerjaan. Dokumen konsep serta keputusan bisnis tetap berada pada folder `dokumen/` utama.

| Tahap | Laporan | Status | Tanggal pembaruan | Commit implementasi | Pekerjaan berikutnya |
|---|---|---|---|---|---|
| 9A | [Fondasi vendor dan migration](09A-fondasi-dan-migration.md) | Ditutup; baseline diterima dan pemeriksaan penutup lulus | 30 November 2026 | `1da5e2c7e6d5580af7880124e8d9c5f9b6bb354d` | Lanjut 9B; 102 assertion regresi, 34 assertion penutup dan 9 pemeriksaan HTTP lulus. |
| 9B | [Hak akses CORE dan navigasi](09B-hak-akses-dan-navigasi.md) | Fondasi teknis diterima; arah konsep akses direvisi, source belum berubah | 30 November 2026 | `1f3e13106d6c5b87245345248c4477953b3e5f3a` (push berhasil) | Master minimum dan nota diprioritaskan; diskusi konsep multi-group sebelum materi meeting. |
| 9C | [Master minimum dan ekosistem nota](09C-master-data.md) | **Ditutup; Paket 0 dan P1-a–P1-d diterima teknis** | 30 November 2026 | Baseline disetujui `cecd8e8`; P1-a `4403340`, P1-b `c3694ff`, P1-c `88bf1f2`, P1-d `7756ba0` — push berhasil | Lanjut 9D sesuai persetujuan pemilik; hasil 9C 21 test/1.171 assertion + 495 HTTP. |
| 9D | [Nota penjualan](09D-nota-penjualan.md) | **Ditutup teknis; R9D-01–03 lulus** | 2 Desember 2026 (WIB) | Kalkulasi `111242a`, integrasi/UI `cdd4b74`, penutup `486c2a8` — push berhasil | 29 test/2.041 assertion, 606 HTTP termasuk Edge, 21 integrasi nota, 17 regresi master dan suite migration. |
| 9E | [Pembayaran](09E-pembayaran.md) | **Diterima GPT Chat; ditutup** | 2 Desember 2026 (WIB) | Penerimaan inti `d29c022`, penutup `c32ff9d` | Snapshot nama, presisi BIGINT dan perlindungan bukti ditutup; kesiapan produksi tetap di 9I. |
| 9F | [Laporan Harian Digital Printing](09F-laporan-harian.md) | **Ditutup; R9F-01/02 lulus** | 2 Desember 2026 (WIB) | Inti `ea37660`; penerimaan `1ae5880` | 34 tes PHPUnit, 18 verifikasi integrasi laporan, 666 verifikasi HTTP termasuk Edge. |
| 9G | [Perubahan Nota, Koreksi Pembayaran dan Refund](09G-perubahan-nota-refund.md) | **Diterima GPT Chat; ditutup** | 2 Desember 2026 (WIB) | Evaluasi `554407f`; migration `7a9d06f`; refund `335052e` | Lanjut 9H; gerbang produksi 9I tetap berlaku. |
| 9H | [Pengambilan dan Penawaran](09H-pengambilan-penawaran.md) | **Diterima teknis oleh GPT Chat; ditutup** | 2 Desember 2026 (WIB) | Baseline evaluasi `a073ad6`; manual `b2f1b0c`; SPB/H14 `fbdd378`; snapshot/H07 `84c297e`; Penawaran `74ca040` | Audit persiapan 9I saja; implementasi dan kesiapan produksi menunggu persetujuan terpisah. |
| 9I | [Pengujian integrasi dan paket demo](09I-pengujian-integrasi.md) | **9I-A–9I-D diterima teknis oleh GPT Chat sebagai kandidat demo lokal untuk integrasi CORE; ditutup administratif** | 3 Desember 2026 (WIB) | Baseline evaluasi `40b868cf3d18b106c8513c5780fd4f851c168122` | Portal MA dijeda hingga serah terima kandidat dari Arsitektur CORE. Verifikasi URL/vhost aktual, cetak fisik, multipage, dan UAT lintas petugas masih tertunda menjelang demo. Gerbang produksi tetap ditunda; belum ada izin integrasi CORE, deployment demo online, impor MDE, atau tahap 10. |

| AUD-03 / L-06E | [Audit teknis penyederhanaan legacy](aud-03-l06e-audit-legacy.md) | **Audit statis diterima GPT Chat; bukan acceptance runtime** | 5 Desember 2026 (WIB) | Laporan `82f9ba90e959e425e27e5b707f515b3a14770350` (dokumentasi saja; baseline `fab90ec`) | Tiga rename layak bersyarat; tahan lima penghapusan. L-07 diterima terbatas (lihat baris berikut); desain pengganti menunggu keputusan; gerbang CORE/9I/10 tetap. |

| AUD-03 / L-07 | [Rekonsiliasi aktual MDE](aud-03-l07-rekonsiliasi-mde.md) | **Audit read-only diterima GPT Chat untuk snapshot terbatas; bukan izin cutover** | 5 Desember 2026 (WIB) | Laporan `486b556065664b382ae42d7f6761ec24ea2421b9` (dokumentasi saja) | Snapshot 2 Jan 2023–4 Apr 2026, 6.228 nota; ledger mentah cocok semua, 38 belum pasti menurut bukti minimum. Tahan lima penghapusan, tiga rename bersyarat. Exception dan rancangan pengganti menunggu keputusan; snapshot baru/delta dan runtime belum teruji. |

## Ketentuan pembaruan

Keputusan terbaru hak akses: arah multi-group dan wewenang per group didokumentasikan pada [05](../05-keputusan-terkonfirmasi.md); 9B/Paket 0 masih single-group. Revisi ini dokumentasi saja, bukan hasil implementasi/pengujian multi-group atau persetujuan wewenang final.

Tahap 9B: [Hak akses CORE dan navigasi](09B-hak-akses-dan-navigasi.md) — implementasi dan pengujian terarah selesai 30 November 2026, fondasi diterima secara teknis; matriks final menunggu meeting manajemen. Prioritas selanjutnya master minimum dan nota, termasuk print-out dan statistik. Hasil: 11 test/899 assertion policy, 117 assertion HTTP, 9 assertion smoke seed lulus. Batas suite bawaan dan transaksi yang belum tersedia dijelaskan pada laporan.

- Gunakan satu laporan per subtahap dan perbarui laporan yang sama untuk revisi dalam subtahap tersebut.
- Referensi commit pada laporan harus menunjuk implementasi yang benar-benar sudah dibuat.
- Status **selesai diuji awal** berarti migration dan smoke test yang dicatat di laporan telah dijalankan; bukan jaminan seluruh fungsi bisnis Tahap berikutnya telah dibangun.