# Laporan Tahap 9A — Fondasi Vendor dan Migration Non-Keuangan

- **Tahap pekerjaan:** 9A — fondasi vendor, migration bisnis, trigger, seed, dan validasi awal.
- **Tanggal pembaruan:** 30 November 2026.
- **Status:** Selesai diuji awal; siap direview sebelum Tahap 9B.
- **Commit implementasi:** `5ab09c5203d444b3b31fe7c9627d5757772344e7` — `feat(9a): tambah migration bisnis dan trigger printing`.

## 1. Tujuan pekerjaan

Menyediakan baseline database Portal MA untuk Tahap 9A di atas fondasi CodeIgniter Shield, Settings, dan Cirebonweb CORE. Cakupan pekerjaan adalah migration non-keuangan, trigger agregasi yang deterministik, seed CORE untuk uji lokal, serta uji fresh install, rollback, constraint, dan autentikasi dasar.

Target yang dikonfirmasi:

- 44 tabel aplikasi baru di luar tabel vendor;
- tidak membuat tabel `adm_*`;
- mendahulukan ekosistem `dp_nota`;
- mempertahankan field kompatibilitas data historis Excel VBA dan MDE;
- tidak membuat trigger stok/produksi selama aturannya belum final.

## 2. Kondisi awal

Sebelum implementasi bisnis, database `portal_ma` hanya memuat fondasi vendor: migration Shield, Settings, dan CORE, beserta 30 setting hasil `SettingsSeeder`. Tidak ada tabel aplikasi Printing, Billboard, maupun Advertising.

Migration Digital Printing dan trigger SQL lama digunakan sebagai referensi implementasi, bukan untuk disalin mentah. Keputusan bisnis Audit A–H tanggal 28–30 November 2026 menjadi acuan final.

## 3. Implementasi aktual

### 3.1 Migration

Ditambahkan sembilan migration App:

1. `2026-11-30-140001_CreateSharedMaster.php`
2. `2026-11-30-140002_CreatePrintingMaster.php`
3. `2026-11-30-140003_CreatePrintingTransaction.php`
4. `2026-11-30-140004_CreatePrintingLaporan.php`
5. `2026-11-30-140005_CreatePrintingPersediaan.php`
6. `2026-11-30-140006_CreatePrintingProduksi.php`
7. `2026-11-30-140007_CreateBillboard.php`
8. `2026-11-30-140008_CreateAdvertising.php`
9. `2026-11-30-140009_CreatePrintingTriggers.php`

Migration tabel menghasilkan tepat **44 tabel aplikasi**:

| Kelompok | Jumlah | Cakupan |
|---|---:|---|
| Shared master | 6 | konsumen, supplier, mitra, mesin |
| Master Printing | 7 | bahan, produk, finishing, harga |
| Transaksi Printing | 6 | nomor urut, penawaran, nota, pembayaran |
| Laporan, refund, pengambilan | 6 | laporan shift, isi/log laporan, refund, pengambilan |
| Persediaan | 5 | order bahan, stok, material, koreksi |
| Produksi | 4 | cetak, detail cetak, sisa bahan, limbah |
| Billboard | 5 | jenis, lahan, billboard, sewa, pembayaran |
| Advertising | 5 | produk, bahan, order, detail, pembayaran |
| **Total** | **44** | |

Keputusan data penting yang diterapkan:

- `dp_nota_isi.hpp_satuan` dan `hpp_total` menjadi snapshot HPP.
- `dp_nota_refund` menjadi tabel terpisah.
- `dp_laporan_isi.nota_bayar_id` nullable dan unique.
- `dp_penawaran` opsional pada nota; `penawaran_id` unik bila dipakai.
- `dp_laporan` unik per `tanggal` dan `shift`.
- `dp_pengambilan` dan `dp_pengambilan_isi` menyimpan pengambilan parsial.
- Kolom `is_legacy`, `keterangan_legacy`, dan referensi legacy tersedia pada komponen yang membutuhkan kompatibilitas migrasi MDE.

### 3.2 Trigger

Dua aset SQL ditambahkan dan dijalankan oleh migration trigger:

- `sql/trg_dp_nota_saldo.sql`
- `sql/trg_dp_laporan_agregat.sql`

Jumlah trigger terpasang: **14**.

Ruang lingkup trigger:

- saldo `dp_nota` dari insert/update/delete pembayaran dan refund;
- agregasi pemasukan, pengeluaran, tunai, transfer, dan QRIS dari isi laporan;
- kalkulasi pendapatan, setor otomatis, dan selisih setor laporan;
- rekalkulasi pendapatan ketika refund yang terkait laporan berubah.

Trigger stok dan produksi sengaja belum dibuat. Perhitungan tersebut menunggu aturan bisnis rinci agar tidak terjadi kalkulasi ganda antara backend dan database.

### 3.3 Penyesuaian Git

`.gitignore` diperbarui agar hanya aset trigger Portal MA `sql/trg_dp_*.sql` yang dilacak. SQL referensi lama tetap diabaikan dan tidak dimasukkan ke commit Tahap 9A.

## 4. Daftar file berubah

| Jenis | File |
|---|---|
| Konfigurasi Git | `.gitignore` |
| Migration | `app/Database/Migrations/2026-11-30-140001_CreateSharedMaster.php` sampai `2026-11-30-140009_CreatePrintingTriggers.php` |
| Trigger SQL | `sql/trg_dp_nota_saldo.sql` |
| Trigger SQL | `sql/trg_dp_laporan_agregat.sql` |

Tidak ada perubahan pada source CORE, `.env`, database dump, atau proyek referensi Digital Printing.

## 5. Perubahan database dan migration

### Database development `portal_ma`

Setelah migration Tahap 9A:

| Pemeriksaan | Hasil |
|---|---:|
| Tabel aplikasi | 44 |
| Total tabel termasuk vendor dan `migrations` | 56 |
| Foreign key | 87 |
| Index | 215 |
| Trigger | 14 |
| Tabel `adm_*` | 0 |

### Database pengujian `portal_ma_test`

Database uji dibuat ulang dari nol untuk pengujian migration. Kondisi akhir setelah fresh re-migrate dan seed user: 9 migration App tercatat, 44 tabel aplikasi, 14 trigger, serta 2 user seed.

## 6. Perubahan CORE

Tidak ada revisi source CORE.

CORE digunakan sebagaimana tersedia:

- migration Shield, Settings, dan Cirebonweb;
- `Cirebonweb\Database\Seeds\SettingsSeeder`;
- `Cirebonweb\Database\Seeds\UserSeeder`;
- route, filter `crbAkses`, autentikasi session Shield, serta tabel profil/sesi CORE.

## 7. Pengujian yang dilakukan

| Pengujian | Metode | Hasil aktual |
|---|---|---|
| Lint migration | `php -l` pada 9 migration | Semua lolos tanpa syntax error. |
| Fresh migration | `php spark migrate --all` pada `portal_ma_test` kosong | Lulus; seluruh migration vendor dan 9 migration App berjalan. |
| Idempotensi migration | Menjalankan `php spark migrate --all` kembali | Lulus; tidak ada migration tambahan. |
| Rollback | Rollback batch hasil fresh install | Lulus; semua migration dibalik dan hanya tabel `migrations` tersisa. |
| Fresh re-migrate | Migration ulang setelah rollback | Lulus; 9 migration App dan 14 trigger kembali terpasang. |
| Metadata database | Query `information_schema` | 44 tabel aplikasi, 87 FK, 215 index, 14 trigger, 0 `adm_*`. |
| SettingsSeeder | Hanya ketika `settings` database uji kosong | Lulus; 30 setting dibuat. |
| UserSeeder | Sekali pada `users` database uji kosong | Lulus; 2 user, 2 identity email, 2 group row, 2 profil. |
| Hash Shield | `password_verify` terhadap `auth_identities.secret2` | Lulus untuk user admin seed. |
| Login | GET `/login`, POST kredensial seed | GET 200; POST 303 ke base URL. |
| Session/dashboard | GET `/` memakai cookie login | Lulus; HTTP 200 dan Dashboard termuat. |
| Logout | GET `/logout` memakai cookie login | Lulus; HTTP 302 ke login. |
| Fixture trigger nota | Nota 1.000, bayar 600, refund 100 | `bayar=500`, `sisa=500`, `kelebihan_bayar=0`. |
| Fixture trigger laporan | Pemasukan 300, refund 100, setor aktual 250 | `pendapatan=200`, `nominal_setor_otomatis=300`, `selisih_setor=-50`. |

## 8. Kendala dan penyelesaian

### 8.1 Override database environment tidak dipakai bootstrap CLI

Percobaan awal mengubah database melalui environment process, tetapi CLI CodeIgniter tetap membaca `.env`; migration awal karena itu berjalan pada `portal_ma`, bukan `portal_ma_test`. Tidak ada data operasional yang hilang karena database saat itu hanya berisi fondasi schema vendor dan setting awal. Setelah itu seluruh uji fresh-install/rollback dilakukan dengan penggantian `.env` sementara yang dibackup dan selalu dipulihkan otomatis.

### 8.2 Aritmetika unsigned pada trigger laporan

Fixture awal memunculkan error MySQL ketika `nominal_setor_aktual - nominal_setor_otomatis` bernilai negatif. Aset trigger diperbaiki memakai `CAST(... AS SIGNED)`. Trigger refund laporan juga diperbaiki agar menghitung ulang pendapatan, bukan hanya memperbarui timestamp. Retest fixture lulus dengan selisih setor `-50`.

### 8.3 Format identity Shield

Pada versi Shield yang digunakan, email disimpan di `auth_identities.secret`, sedangkan hash password berada di `secret2`. Validasi hash disesuaikan ke `secret2` dan berhasil.

### 8.4 Redirect base URL pada server smoke test

Server smoke test berjalan di port 8091 sementara base URL aplikasi mengarah ke `localhost:8080`. Redirect login/logout karenanya tidak diikuti lintas port. Status respons dan akses Dashboard memakai cookie session tetap berhasil diverifikasi tanpa mengubah konfigurasi aplikasi.

## 9. Hal yang belum selesai

- Controller, model, view, route bisnis, dan hak akses spesifik Printing belum dibangun; itu bukan cakupan migration Tahap 9A.
- Aturan stok dan produksi belum ditranslasikan ke trigger/backend karena detail bisnisnya belum final.
- Pengujian end-to-end proses bisnis nota, pembayaran, refund, pengambilan, dan laporan melalui UI belum dilakukan.
- Pengujian integrasi lintas divisi Billboard dan Advertising belum dilakukan.
- Seeder user CORE tidak bersifat idempoten untuk database berisi user; pengujian menjalankannya hanya sekali sesuai ketentuan.

## 10. Rekomendasi tahap berikutnya

1. Review dan setujui baseline schema Tahap 9A ini.
2. Lanjutkan Tahap 9B untuk hak akses CORE dan navigasi berdasarkan modul/fungsi yang sudah disepakati.
3. Bangun ekosistem `dp_nota` terlebih dahulu pada tahap aplikasi berikutnya, memakai snapshot HPP, pembayaran terpisah, dan aturan refund yang telah dimigrasikan.
4. Sebelum menambah trigger stok/produksi, tetapkan kontrak tunggal apakah kalkulasi berada di backend atau database untuk tiap alur.
5. Tambahkan test integrasi aplikasi ketika controller/model/view Tahap berikutnya tersedia.

## 11. Referensi commit

| Commit | Keterangan |
|---|---|
| `5ab09c5203d444b3b31fe7c9627d5757772344e7` | Implementasi 9 migration, 44 tabel aplikasi, dua aset trigger, serta pembaruan `.gitignore`. |

## 12. Status pekerjaan

**Selesai diuji awal.** Baseline database dan trigger Tahap 9A telah dibangun, diuji fresh-install/rollback, diverifikasi metadata constraint, dismoke-test dengan seed CORE dan autentikasi session, lalu siap untuk review sebelum Tahap 9B.