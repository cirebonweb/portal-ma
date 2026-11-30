# Laporan Tahap 9A — Fondasi Vendor dan Migration Non-Keuangan

- **Tahap pekerjaan:** 9A — fondasi vendor, migration bisnis, trigger, seed, dan validasi awal.
- **Tanggal pembaruan:** 30 November 2026.
- **Status:** Baseline diterima pemilik; pemeriksaan penutupan terbatas lulus. Tahap 9A ditutup, dilanjutkan 9B.
- **Commit implementasi:** `5ab09c5203d444b3b31fe7c9627d5757772344e7` — `feat(9a): tambah migration bisnis dan trigger printing`.
- **Commit koreksi baseline:** `1da5e2c7e6d5580af7880124e8d9c5f9b6bb354d` — `fix(9a): koreksi refund dan anchor legacy pada baseline`.
- **Commit penutupan:** `f20263b` — `fix(9a): tutup proteksi saldo dan laporan legacy`; push normal berhasil ke origin/main.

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

Baseline Tahap 9A memuat sembilan migration App; koreksi development diterapkan langsung pada migration utama:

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

Jumlah trigger terpasang: **16**.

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
| Trigger | 16 |
| Tabel `adm_*` | 0 |

### Database pengujian `portal_ma_test`

Database uji development dibuat ulang dari nol; baseline menggunakan 9 migration App, 44 tabel aplikasi, dan 16 trigger. Hasil pengujian ulang baseline utama dicatat pada bagian 12.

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
| Fresh migration | `php spark migrate --all` pada database kosong | Lulus pada `portal_ma_test` dan `portal_ma`; 9 migration App. |
| Idempotensi migration | Menjalankan `php spark migrate --all` kembali | Lulus; tidak ada migration tambahan. |
| Rollback | Rollback batch hasil fresh install | Lulus; semua migration dibalik dan hanya tabel `migrations` tersisa. |
| Fresh re-migrate | Migration ulang setelah rollback | Lulus pada `portal_ma_test`; 9 migration App dan 16 trigger. |
| Metadata database | Query `information_schema` | 44 tabel aplikasi, 87 FK, 215 index, 16 trigger, 0 `adm_*`. |
| SettingsSeeder | Hanya ketika `settings` database uji kosong | Lulus; 30 setting dibuat. |
| UserSeeder | Sekali pada `users` database uji kosong | Lulus; 2 user, 2 identity email, 2 group row, 2 profil. |
| Hash Shield | `password_verify` terhadap `auth_identities.secret2` | Lulus untuk user admin seed. |
| Login | GET `/login`, POST kredensial seed | GET 200; POST 303 ke base URL. |
| Session/dashboard | GET `/` memakai cookie login | Lulus; HTTP 200 dan Dashboard termuat. |
| Logout | GET `/logout` memakai cookie login | Lulus; HTTP 302 ke login. |
| Fixture refund bisnis | Total awal 300.000, DP 250.000, edit total 200.000, refund 50.000 | Menggantikan fixture awal yang tidak valid secara bisnis; expected/actual bagian 12. |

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
| `5ab09c5203d444b3b31fe7c9627d5757772344e7` | Implementasi awal 9 migration, 44 tabel aplikasi, dua aset trigger, serta pembaruan `.gitignore`. |
| `1da5e2c7e6d5580af7880124e8d9c5f9b6bb354d` | Koreksi trigger refund dan anchor legacy langsung pada baseline development; tanpa migration Alter/refresh tambahan. |

## 12. Koreksi review GPT Chat — 30 November 2026

### 12.1 Perubahan aktual

Review menemukan dua kekurangan trigger awal: refund laporan belum mengurangi saldo metode pembayaran/net setor, dan nominal snapshot legacy belum dilindungi dari rekalkulasi penuh. Koreksi yang diterapkan:

- `dp_nota.legacy_bayar` ditambahkan sebagai anchor **net pembayaran historis** untuk nota `is_legacy=1`.
- Trigger saldo nota hanya menjumlahkan pembayaran baru `dp_nota_bayar.is_legacy=0`, lalu menambahkannya ke `legacy_bayar` untuk nota legacy. Refund tetap dihitung sebagai delta terpisah.
- Trigger `BEFORE UPDATE dp_nota` menghitung ulang `bayar`, `sisa`, dan `kelebihan_bayar`; perubahan `total` nota karena edit sah langsung memutakhirkan saldo tanpa menunggu transaksi pembayaran/refund berikutnya.
- Agregat laporan menggunakan subquery pembayaran/laporan dan refund yang terpisah, sehingga tidak ada fan-out. `pemasukan` tetap bruto; `pendapatan` dikurangi refund; `tunai`, `transfer`, dan `qris` dikurangi refund berdasarkan `metode_refund` aktual.
- `nominal_setor_otomatis` mengikuti tunai bersih dan `selisih_setor` memakai signed arithmetic.
- Refund `laporan_id=NULL` tidak menyentuh laporan setoran sebelumnya. Update refund menyegarkan laporan lama dan baru bila `laporan_id` berubah.
- Sesuai arahan pengguna, koreksi berada langsung pada migration utama `140003` (anchor signed `NOT NULL DEFAULT 0`) dan aset trigger yang dipasang `140009`. Migration tambahan `140010`–`140012` dibatalkan. Database development di-rollback/drop lalu dibuat ulang; tidak ada jalur upgrade `ALTER TABLE` pada koreksi ini. Migration Alter baru dipersiapkan jika database berisi data yang harus dipertahankan, misalnya hasil import MDE.

### 12.2 Kontrak teknis importer legacy

Importer MDE belum dibuat pada Tahap 9A. Kontrak yang harus dipatuhi importer kelak:

1. Jalankan setiap batch import dalam transaksi database dan set `@portal_ma_import_legacy = 1` pada koneksi import.
2. Importer menulis snapshot historis `dp_nota.bayar`, `sisa`, `kelebihan_bayar`, `legacy_bayar`, dan `is_legacy=1` secara eksplisit; tidak membuat pembayaran historis sintetis untuk menutup saldo.
3. Reset `@portal_ma_import_legacy = 0` sebelum commit/akhir koneksi.
4. Setelah import, transaksi baru harus memakai `dp_nota_bayar.is_legacy=0`; trigger menambahkan delta itu ke `legacy_bayar` tanpa mengubah anchor historis.
5. Importer tidak boleh membuat refund modern dengan `laporan_id` untuk merevisi laporan CS yang sudah setor. Refund setelah setor memakai `laporan_id=NULL` sesuai keputusan bisnis.
6. `legacy_bayar` adalah net historis pada cutover, bukan hasil penjumlahan ulang slot pembayaran MDE. Baris pembayaran historis yang turut diimpor diberi `is_legacy=1` agar tidak dihitung dua kali. Refund historis yang sudah tercermin dalam anchor tidak boleh diimpor sebagai delta refund modern tanpa rekonsiliasi terlebih dahulu.
7. Guard berlaku pada koneksi khusus importer, bukan hak akses pengguna aplikasi. Selalu reset guard dalam `finally`, termasuk saat rollback/error dan sebelum koneksi dikembalikan ke pool. Selama import, snapshot header laporan dipertahankan; sebelum rekalkulasi laporan legacy di luar guard, selisih header-detail dan metode yang belum terpetakan wajib direkonsiliasi. Setelah koreksi penutup, update biasa mempertahankan nominal header legacy. Rekalkulasi eksplisit wajib memakai @portal_ma_reconcile_legacy=1 setelah rekonsiliasi, lalu reset dalam finally.

### 12.3 Pembagian tanggung jawab backend dan trigger

| Komponen | Tanggung jawab |
|---|---|
| Backend | Harga, HPP, diskon, status nota, edit sah, otorisasi, lock laporan, dan validasi transaksi bisnis. |
| Trigger saldo nota | Rekonsiliasi saldo pembayaran/refund delta dan dampak perubahan total nota. |
| Trigger laporan | Agregat bruto pembayaran/laporan, refund per metode, pendapatan, tunai bersih, setor otomatis, dan selisih setor. |
| Importer MDE mendatang | Menulis snapshot legacy dan mengaktifkan guard session; bukan menebak ulang transaksi historis. |

### 12.4 Fixture pengujian koreksi

| Fixture | Expected result | Actual result |
|---|---|---|
| Pembayaran insert 250.000 pada total 300.000 | bayar 250.000, sisa 50.000 | Sesuai. |
| Update pembayaran 240.000 | bayar 240.000, sisa 60.000 | Sesuai. |
| Edit total 300.000 → 200.000 | bayar 250.000, sisa 0, kelebihan 50.000 | Sesuai. |
| Refund sebelum setor 50.000 | bayar 200.000, sisa 0, kelebihan 0 | Sesuai. |
| Laporan sebelum setor: bruto tunai 300.000, refund tunai 50.000 | pendapatan/tunai/setor otomatis 250.000 | Sesuai. |
| Refund setelah setor dengan `laporan_id=NULL` | laporan lama tidak berubah | Sesuai; saldo laporan tetap 250.000. |
| Tunai bruto 300.000, refund tunai 100.000, setor aktual 250.000 | tunai/setor otomatis 200.000, selisih +50.000 | Sesuai. |
| Setor aktual 200.000 dan 150.000 | selisih 0 dan -50.000 | Sesuai. |
| Refund beda metode: bruto transfer 120.000 + QRIS 80.000; refund QRIS 20.000 + transfer 30.000 | transfer 90.000, QRIS 60.000, pendapatan 150.000 | Sesuai. |
| Update refund pindah laporan | laporan lama pulih, laporan baru menerima dampak | Sesuai: lama transfer 90.000/QRIS 80.000; baru QRIS -20.000. |
| Delete refund | laporan tujuan kembali ke nilai sebelum refund | Sesuai. |
| Delete pembayaran | bayar 0, sisa kembali ke total | Sesuai: 0/100.000. |
| Import snapshot legacy 250.000 pada total 300.000 | snapshot tetap 250.000/50.000 | Sesuai sebelum dan sesudah rekonsiliasi. |
| Pembayaran baru 25.000 pada nota legacy | bayar 275.000, anchor 250.000, sisa 25.000 | Sesuai. |
| Update baris bayar dari legacy ke aktif | saldo menangkap delta aktif | Sesuai: 0/100.000 → 50.000/50.000. |
| Insert/update/delete refund lintas laporan | laporan lama/baru direkalkulasi | Sesuai: 40.000 → lama 50.000, baru 30.000 → baru 50.000. |

### 12.5 Struktur baseline yang dicatat

- `dp_cetak` belum memiliki relasi mitra atau jalur produksi.
- `dp_pengambilan_isi` menggunakan primary key komposit dan tidak memiliki timestamp.
- Dimensi `lebar`/`panjang` memakai `DECIMAL(5,2)`.

Ketiga hal tersebut dicatat sebagai perbedaan baseline terhadap data dictionary; tidak diubah dalam koreksi ini karena belum ada kebutuhan material yang disetujui dan audit produksi tidak diperluas.

### 12.6 Pengujian ulang baseline development sembilan migration

Arahan pengguna diterapkan dengan membatalkan migration tambahan `140010`–`140012`, bukan menjalankan Alter pada database development. Kolom `legacy_bayar` didefinisikan langsung dalam `140003`; pemasangan 16 trigger tetap dilakukan oleh `140009`.

Fixture ulang memakai assertion angka expected/actual dan transaksi yang di-rollback sehingga tidak meninggalkan data pengujian. Skenario refund valid dijalankan untuk metode 0 Tunai, 1 Transfer, 2 QRIS, masing-masing sebelum dan setelah setor:

| Pemeriksaan | Expected result | Actual result |
|---|---|---|
| DP setiap metode, total awal 300.000 | bayar 250.000; sisa 50.000; kelebihan 0 | 250.000 / 50.000 / 0, ketiga metode dan kedua kondisi setor. |
| Update DP menjadi 240.000 | bayar 240.000; sisa 60.000 | 240.000 / 60.000. |
| DP dipulihkan 250.000 lalu total diedit sah 200.000 | bayar 250.000; sisa 0; kelebihan 50.000 | 250.000 / 0 / 50.000. |
| Refund aktual 50.000 setiap metode | bayar 200.000; sisa 0; kelebihan 0 | 200.000 / 0 / 0. |
| Sebelum setor, bruto 250.000 | pendapatan dan metode net 200.000; setor otomatis tunai saja | 200.000; setor otomatis Tunai 200.000, Transfer/QRIS 0. |
| Setelah setor, laporan dikunci, refund `laporan_id=NULL` | laporan lama tetap bruto/net 250.000 | 250.000; tidak mengubah laporan lama pada ketiga metode. |
| Delete refund, uji mekanisme DB | bayar kembali 250.000; kelebihan 50.000 | 250.000 / 50.000; izin koreksi tetap tanggung jawab backend. |
| Bruto tunai 300.000, refund 100.000 | net/setor otomatis 200.000 | 200.000. |
| Aktual setor 250.000 / 200.000 / 150.000 | selisih +50.000 / 0 / -50.000 | +50.000 / 0 / -50.000. |
| Pembayaran tunai, metode refund diubah ke QRIS | tunai 300.000; QRIS -100.000; pendapatan 200.000 | 300.000 / -100.000 / 200.000. |
| Update refund ke laporan baru, nominal 50.000 | laporan lama pulih pendapatan 300.000/QRIS 0; baru -50.000/-50.000 | Sesuai kedua laporan. |
| Delete refund laporan baru | pendapatan/QRIS 0/0 | 0/0. |
| UPDATE/DELETE isi laporan | pemasukan 200.000 lalu 0 | 200.000 lalu 0. |
| DELETE pembayaran 300.000 setelah total 200.000 | bayar 0; sisa 200.000 | 0 / 200.000. |
| Import header legacy dengan detail belum identik, guard aktif | pemasukan 123.456; pengeluaran 456; pendapatan 123.000; tunai 120.000 tidak ditimpa | 123.456 / 456 / 123.000 / 120.000. |
| Rekonsiliasi nota legacy + baris bayar historis | anchor/bayar 250.000; sisa 50.000; tidak ganda | 250.000 / 250.000 / 50.000. |
| INSERT/UPDATE/DELETE pembayaran baru legacy | bayar/sisa 275.000/25.000 → 300.000/0 → 250.000/50.000 | Sesuai; anchor tetap 250.000. |

Hasil aktual pengujian ulang baseline utama:

| Pemeriksaan | Expected result | Actual result |
|---|---|---|
| Fresh install kedua database development | 9 migration App; 44 tabel aplikasi (56 total); 16 trigger; 0 `adm_*` | Sesuai pada `portal_ma_test` dan `portal_ma`. |
| Rollback penuh `portal_ma_test` | hanya `migrations`; 0 trigger | 1 tabel tersisa; 0 trigger. |
| Re-migrate dan rerun | 9 migration; 16 trigger; rerun tidak menambah migration | Sesuai. |
| Definisi trigger lintas database | nama, event, timing, dan body sama | Seluruh 16 trigger identik; query pembanding tidak mengembalikan perbedaan. |
| `legacy_bayar` pada fresh schema | signed INT, NOT NULL, default 0 | `int(11)`, Null NO, default 0 pada kedua database. |
| Fixture dengan assertion numerik | seluruh expected sama dengan actual | 51/51 lulus per database; 102/102 total. |
| Kebersihan setelah fixture | data uji tidak tersimpan | Transaksi fixture di-rollback; jumlah `dp_nota` 0 pada kedua database. |
| Seed ulang database kosong | 30 settings dan 2 akun | 30 settings dan 2 akun pada masing-masing database. |
| Konfigurasi setelah pengujian | `.env` dipulihkan ke `portal_ma` | Dipulihkan byte-for-byte; target kembali `portal_ma`. |

MySQL XAMPP sempat tidak berjalan (koneksi 10061); pemeriksaan menghentikan operasi sebelum DROP. Server lokal kemudian dijalankan dengan konfigurasi XAMPP yang tersedia, target diverifikasi, dan rebuild berhasil. Perintah inspeksi `spark db:table --show` mengembalikan exit code 1 walaupun menampilkan tabel; validasi target menggunakan `SELECT DATABASE()` dan exit code seluruh migration/seed diperiksa secara ketat. Source CORE dan database MDE tidak diubah. Smoke test autentikasi pada bagian 7 merupakan hasil tahap awal, bukan pengujian HTTP ulang pada rebuild terakhir.

## 13. Status pekerjaan

### Pemeriksaan penutup setelah persetujuan baseline

| Pengujian | Expected | Actual |
|---|---|---|
| Bayar bersih normal negatif melalui refund, update/hapus pembayaran, atau anchor negatif di luar import | SQLSTATE 45000; statement gagal atomik, bukan clamp | Lulus. |
| Snapshot signed negatif melalui import | Nilai eksplisit dipertahankan; kalkulasi normal berikutnya menolak sampai direkonsiliasi | Lulus. |
| Metadata header laporan legacy shift 0 | Seluruh sembilan field nominal tidak berubah | Lulus. |
| Insert shift 0 biasa dan perubahan identitas legacy | Ditolak | Lulus. |
| Detail operasional/refund menuju legacy; update/delete detail legacy biasa | Ditolak | Lulus. |
| Rekalkulasi terencana guard rekonsiliasi | Header dihitung dari detail hanya ketika guard eksplisit aktif | Lulus, pemasukan 111.111. |
| Reset import guard dalam finally setelah commit dan setelah SQL gagal/rollback | Variabel sesi kembali 0 pada koneksi yang sama | Lulus. |
| Fixture penutup transactional | 17 assertion per database; seluruh data fixture rollback | 34/34 lulus. |
| Fixture koreksi refund/anchor terdampak | 51 assertion per database | 102/102 lulus kembali. |
| HTTP pada portal_ma hasil rebuild: anonymous dashboard/vendor, login, dashboard/session, profil, user-list, logout, akses ulang | Redirect login/403 untuk anonim; 200 setelah login; logout mengakhiri session | 9/9 lulus. |

Koreksi hanya pada dua aset trigger baseline yang sama; tetap 9 migration App dan 16 trigger, tanpa migration Alter. Definisi aset dipasang ulang langsung hanya pada `portal_ma_test` dan `portal_ma` setelah `SELECT DATABASE()` cocok. Fixture tidak membangun importer atau backend bisnis; guard rekonsiliasi bukan otorisasi. Percobaan HTTP pertama memakai server PHP tanpa rewrite sehingga URL bertingkat 404; retest menggunakan `system/rewrite.php` CI4 lulus. Kredensial seed tidak dimuat dalam laporan. Dokumen utama 00/02/03/04/05/06 dan status skema Billboard/Advertising diselaraskan tanpa mengubah keputusan bisnis.

**Baseline dan koreksi diterima pemilik; pemeriksaan penutup lulus. Tahap 9A ditutup.** Tahap 9B boleh dimulai; tidak membuka audit database baru.
Database referensi digital_printing diverifikasi sebelum/sesudah melalui dump data+struktur+trigger/routine tanpa timestamp; SHA256 identik B27FDC2EC7ACCAFB6090043710B2F37D6A7B4D5BDA6CC303AD7E9BC961A04216. Tidak ada perubahan database referensi.
