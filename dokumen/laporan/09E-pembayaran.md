# 09E — Pembayaran Digital Printing

Status per 2 Desember 2026 (WIB): **diterima GPT Chat dan ditutup** (`c32ff9d`). Acuan: E01–E13, G01–G20, T8 dan kontrak skema Printing. Pola NotaBayar Digital Printing dipakai sebagai referensi read-only. Kelanjutan laporan harian dicatat di [9F](09F-laporan-harian.md).

## Implementasi aktual

- Detail nota menampilkan ringkasan saldo dan riwayat. Riwayat lintas nota memakai DataTables dengan pencarian nomor/konsumen/petugas dan filter tanggal transaksi, shift, metode dan status saat bayar. Pemegang H08 dapat membuka form dari detail atau mencari nomor melalui modul pembayaran tanpa akses H03 atau akses ke detail nota penuh.
- DP, cicilan dan pelunasan dicatat sebagai transaksi terpisah (Tunai, Transfer, QRIS). Server memakai sisa yang dibaca dengan lock, bukan nominal balik dari browser. Tunai berlebih menghasilkan kembalian. Transfer berlebih (E08) dibukukan sejumlah sisa, tanpa refund/kembalian aplikasi; QRIS berlebih ditolak. Tidak ada pembayaran Rp0. Nota batal, lunas dan gratis ditolak; nota legacy dengan tagihan sah tetap menerima delta baru.
- Lock: nota → laporan tanggal transaksi + shift input → pembayaran dan rincian. Unique `(tanggal, shift)`, `(nota_id, urutan)` dan `nota_bayar_id` melindungi relasi. Pembayaran, status nota dan rincian penerimaan `Bayar ke-n` (nominal uang bayar, metode, snapshot status setelah bayar) commit bersama. Trigger 9A/v2 tetap satu-satunya pemilik agregat. Status barang tidak berubah. Shift 0, laporan legacy, diserahkan dan terkunci tidak menerima transaksi baru. Tidak membuat pengeluaran operasional maupun refund.
- Bukti Transfer/QRIS wajib: JPG/PNG maksimal 5 MiB, validasi nama, MIME, dimensi dan decode; gambar di-encode ulang dan disimpan dengan nama acak di `writable/printing-payment-proof`, diabaikan Git. Unduhan attachment memakai gate sesi, development dan modul pembayaran; path penyimpanan tidak dikirim ke klien. Bukti legacy tidak dipublikasikan lewat endpoint baru. File gagal disimpan membatalkan transaksi; kegagalan database yang tertangani membersihkan file.
- CSRF, private response, gate development/testing, H19 dan matriks akses tidak diubah; H08 mengendalikan penerimaan, bukan hak melihat riwayat. Tidak ada bypass Owner.

## Hasil pengujian

| Expected | Actual |
|---|---|
| Kalkulasi nominal, batas UINT dan Paket 0 | `php tests/run.php --no-coverage`: 32 tes / 2.047 assertion lulus. |
| Transaksi berhasil dan snapshot stabil | Integrasi MariaDB `tests/integration/payment.php`: 30 pemeriksaan lulus. Tunai terima Rp250 untuk tagihan Rp200 menghasilkan Rp50 kembali; Transfer mencatat Rp200, kembali Rp0. Tiga transaksi metode campuran menghasilkan snapshot 1, 1, 2; laporan berbeda shift dalam tanggal sama. |
| Tidak ada commit parsial atau duplikasi | Simulasi kegagalan file, insert pembayaran, insert rincian dan commit lulus; laporan baru dibatalkan, file dibersihkan. Dua koneksi pada nota sama menghasilkan satu pelunasan; dua nota berbeda pada tanggal+shift sama menghasilkan satu laporan dengan agregat Rp120. |
| Akses, bukti privat dan alur UI nyata | `tests/http/security.php` dengan Edge: 639 assertion lulus. Transfer dengan bukti, penolakan bukti kosong/palsu, unduhan privat, double-submit, penolakan akses tanpa modul/H08, filter, dan pelunasan QRIS dari detail nota sampai pencarian riwayat. |
| Regresi dan pembersihan | 21 integrasi nota dan 17 regresi master lulus. `portal_ma_test` diverifikasi bebas fixture transaksi dan master; tidak ada file bukti uji tersisa. Smoke login/form nota dan pencarian konsumen seeder untuk kedua akun UAT development lulus. |

Kendala uji: Settings Shield pada bootstrap terisolasi memakai fixture konfigurasi tanpa SQLite. Browser menormalkan representasi string saldo `"0"` pada assertion; payload filter DataTables diperbaiki agar tidak diganti dengan objek jQuery. SQL strict dipakai untuk integrasi dan harness HTTP; file fixture sintetis saja.

## Perubahan dan publikasi

- `486c2a8` — koreksi penutup 9D terpisah, sudah di-push; lihat [laporan 9D](09D-nota-penjualan.md).
- `92a9bad` — service transaksi, penyimpanan bukti privat, unit dan integrasi MariaDB; push berhasil.
- `b529c8a` — controller, model, route, tampilan nota/pembayaran, JS dan HTTP/browser; push berhasil.

## UAT dan batas sebelum produksi

Gunakan akun UAT CS yang sudah tersedia: **Nota Penjualan → Detail → Terima Pembayaran**, atau **Riwayat Pembayaran**. Akun Supervisor bukan penerima pembayaran menurut matriks saat ini. Gunakan nota dan gambar uji; kredensial tetap di file lokal ignored. Smoke development tidak mencatat pembayaran; transaksi sintetis dijalankan pada `portal_ma_test`.

**Penutupan:** GPT Chat menerima implementasi inti pada `d29c022721f23aa6ff3fb2985768b4e7f568dca2` dan mengizinkan 9F. Pembayaran baru menyimpan snapshot nama; nilai BIGINT `bayar` dikirim sebagai string desimal. Bukti privat dihapus hanya jika kegagalan terjadi sebelum percobaan commit dan rollback dikonfirmasi. Bila hasil commit tidak pasti, bukti dipertahankan dan kasus dicatat untuk rekonsiliasi; periksa riwayat sebelum mengirim ulang.

**Gerbang 9I sebelum produksi:** strategi idempotensi durable lintas crash/session, prosedur rekonsiliasi file/database untuk hasil commit tidak pasti dan bukti yatim, backup serta uji pemulihan database dan bukti privat, dan finalisasi akses bersama manajemen. Simulasi kegagalan bukan pengganti uji crash atau putus koneksi produksi. Koreksi pembayaran dan pembuatan refund tidak termasuk 9E/9F.