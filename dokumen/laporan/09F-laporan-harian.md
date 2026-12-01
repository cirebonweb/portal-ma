# 9F — Laporan Harian Digital Printing

**Status:** ditutup setelah implementasi inti diterima GPT Chat pada `1ae5880` dan koreksi R9F-01/02 lulus pada 2 Desember 2026 (WIB). Implementasi inti `ea37660`, penutupan 9E `c32ff9d`.

R9F-01 mengaktifkan kedua menu pada gate development dan modul. Filter metode/status snapshot mengubah tampilan detail saja. R9F-02 memeriksa hash snapshot konsisten meliputi header, detail tanpa filter, refund dan ID log terakhir setelah lock header. Halaman lama ditolak setelah penerimaan baru, perubahan rincian bernilai sama, atau serah ulang dengan header identik. Verifikasi penutup: 34 tes/2.091 assertion, 18 pemeriksaan MariaDB, dan 666 pemeriksaan HTTP termasuk klik menu dan filter di Edge.

## Alur dan cakupan

- Daftar CORE/DataTables dengan filter tanggal, shift dan status; detail menyajikan bruto per metode dari rincian dan neto dari header trigger. Refund terkait ditampilkan terpisah, tanpa pengurangan kedua atau jalur pembuatan refund. Laporan Legacy hanya-baca; nilai header dan referensi/nama/status historis dipertahankan. Fallback nama master diberi label dan hanya berlaku bagi rincian modern tanpa snapshot. Nominal BIGINT tetap presisi hingga browser.
- H15 menyerahkan dari Terbuka dengan aktual nonnegatif dan alasan wajib bila berbeda. H16 menerima setoran yang diserahkan dan mengunci. Shift 1 dijadwalkan sore tanggal transaksi, shift 2 pagi berikutnya; tidak ada cutoff jam otomatis. Tunai neto negatif diarahkan ke rekonsiliasi.
- H17 hanya untuk Diserahkan/Terkunci, satu kali per siklus; tidak mengubah status, bukan prasyarat, dan tidak mewajibkan petugas berbeda. H18 membuka dari kedua status itu dengan alasan wajib. Log menyimpan alasan dan satu entri `lama_*` per nilai lama, termasuk nilai null, lalu membersihkan metadata siklus aktif. Tidak memotong alasan 255 karakter.
- Mutasi memakai H terpisah di route dan service, proteksi CSRF, row lock laporan, aktor/waktu server, dan transaksi atomik. Service laporan tidak mengambil lock nota; pembayaran tetap `nota → laporan → pembayaran/rincian`. Jika status commit tidak dikonfirmasi, UI mengarahkan petugas memeriksa ulang laporan dan log. Tidak ada migration atau perubahan trigger 9F.

## Bukti pengujian

| Pemeriksaan | Hasil |
|---|---|
| `php -d extension=sqlite3 vendor/bin/phpunit --no-coverage` | 34 tes, 2.091 assertion. Matriks status, immutable legacy, batas nominal/signed BIGINT. |
| `php tests/integration/report.php` | 18 pemeriksaan pada `portal_ma_test`: refund tanpa duplikasi, selisih > 2^53, 255 karakter multibyte, buka dari status 1/2, H17 opsional, rollback status/log, simulasi commit gagal, pembayaran ditolak setelah serah/kunci, dan tunai neto negatif. |
| `php tests/http/security.php` dengan Playwright/Edge | 657 pemeriksaan HTTP pada `portal_ma_test`, termasuk filter Legacy/JSON unsigned BIGINT, snapshot/fallback, H15–H18, CSRF, serta UAT browser dari daftar hingga buka kembali. Menggunakan akun fixture dengan matriks yang sudah berlaku. |
| Regresi 9D/9E dan master | 21 integrasi nota, 31 integrasi pembayaran (termasuk retensi bukti pada commit tidak pasti dan race dua nota), 17 pemeriksaan master, serta verifikasi 16 definisi trigger strict pada suite migration. |

Database target diperiksa dengan `SELECT DATABASE()`. Uji Edge dijalankan pada server uji lokal, bukan kirim transaksi ke database operasional. Tidak ada klaim uji putus koneksi saat commit; pengujian memakai injeksi kegagalan. Keputusan bisnis dicatat di [05](../05-keputusan-terkonfirmasi.md). Finalisasi wewenang bersama manajemen serta kesiapan penyimpanan bukti/idempotensi tetap menjadi gerbang 9I. Koreksi transaksi atau refund operasional tidak diaktifkan.