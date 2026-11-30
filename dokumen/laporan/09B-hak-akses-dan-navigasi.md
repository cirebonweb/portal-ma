# Laporan Tahap 9B — Hak Akses CORE dan Navigasi

- Tanggal: 30 November 2026.
- Status: implementasi dan pengujian terarah selesai; menunggu evaluasi GPT Chat. **Tidak melanjutkan 9C.**
- Prasyarat: baseline 9A diterima pemilik; penutupan terbatas selesai pada commit `f20263b` (push normal berhasil).
- Cakupan: konfigurasi group/permission Shield, akses modul CORE, navigasi belum aktif, filter dan fondasi policy backend; bukan CRUD bisnis.
- Commit implementasi: `1f3e13106d6c5b87245345248c4477953b3e5f3a` — `feat(9b): konfigurasi akses Shield dan navigasi CORE`.
- Status push implementasi: berhasil normal ke `origin/main`; tanpa force push. Pembaruan referensi commit laporan disimpan pada commit dokumentasi berikutnya.

## 1. Source yang diperiksa

Project utama `D:\Data Aplikasi\Codeigniter\portal-ma`. Source CORE `D:\xampp\htdocs\cirebonweb-core` diperiksa read-only, HEAD `fad8beb`; package yang benar-benar dijalankan Portal MA adalah `cirebonweb/core` 1.0.5 pada reference `1698701d7efab6441dac71e6b65b16755aef82fb`. Framework 4.7.6, Shield 1.5.0. Tidak melakukan update package atau menyamakan versi source lokal secara diam-diam.

Pemeriksaan meliputi AuthGroups/CrbAkses/CrbMenu, helper crb_akses/crb_menu, filter CrbAkses, UserList/UserModel/UserSeeder, CrbRoutes, CoreMenu, sidebar, dan `Authorizable` Shield (`getGroups`, `can`, `syncGroups`). CORE menyediakan filter/menu tingkat modul; permission aksi menggunakan fasilitas Shield yang sudah terpasang. CORE tidak memberi bypass global superadmin. Source User List menerima banyak group walaupun kontrak proyek satu group; diperketat di APP melalui inheritance dan namespace route resmi CORE, tanpa menyalin CRUD atau mengedit vendor.

Pembanding `D:\Data Aplikasi\Codeigniter\digital-printing` dan `D:\Data Aplikasi\Codeigniter\portal-ma.lama` dibaca saja: keduanya masih memakai group default Shield dan tidak memiliki CrbAkses APP. Route referensi memakai session/group lama; tidak dijadikan sumber permission H. Source/dataset referensi tidak diubah.

## 2. Pemetaan group aktual

| Identifier | Label | Kategori |
|---|---|---|
| cs | Customer Service | Bisnis |
| supervisor | Supervisor | Bisnis |
| desainer | Desainer | Bisnis |
| operator | Operator | Bisnis |
| kepala_produksi | Kepala Produksi | Bisnis |
| admin_keuangan | Admin Keuangan | Bisnis, bukan admin sistem |
| manajemen | Manajemen | Bisnis |
| superadmin | Super Admin | Teknis CORE; pengelola seluruh pilihan group |
| admin | Admin | Teknis CORE |
| developer | Developer | Teknis CORE; hanya dapat menetapkan user di User List |
| user | User | Default/seed CORE, tanpa izin H |
| beta | Beta User | Teknis CORE, tanpa izin H |

Group seed tidak diubah menjadi peran bisnis. Satu group per akun; akun CS/desainer memilih satu group sesuai tugas yang disetujui, bukan diberi union kewenangan. Tidak mengubah keputusan H atau membuat group gabungan. Akun tanpa group, multi-group, atau group tak dikenal ditolak filter; logout tetap tersedia. Shield secara umum masih mendukung multi-group untuk aplikasi lain; semua jalur manajemen pengguna APP menolak payload itu dan request APP menolak akun invalid. Skrip langsung/SQL di luar APP tetap tanggung jawab administrator, bukan constraint baru tabel vendor.

## 3. Matriks akses aksi aktual

Sumber tunggal: `AuthGroups::$permissions` dan `$matrix`; setiap H memakai `printing.hNN`.

| ID | Aksi | Group yang diberi izin |
|---|---|---|
| H01 | Membuat Penawaran | admin_keuangan, manajemen |
| H02 | Validasi konversi | admin_keuangan, manajemen, supervisor |
| H03 | Membuat nota | cs, supervisor, desainer, admin_keuangan |
| H04 | Mengubah nota | cs, supervisor, admin_keuangan |
| H05 | Membatalkan nota | supervisor, cs |
| H06 | Promo/diskon normal | cs, supervisor, manajemen, admin_keuangan |
| H07 | Validasi khusus/100% | supervisor, manajemen |
| H08 | Menerima pembayaran | cs, manajemen |
| H09 | Koreksi/hapus pembayaran salah | admin_keuangan, cs |
| H10 | Refund sebelum setor | cs, admin_keuangan |
| H11 | Refund setelah setor | admin_keuangan, manajemen |
| H12 | Validasi perubahan produksi | kepala_produksi, supervisor, cs |
| H13 | Pengambilan/SPB | cs, operator, kepala_produksi, supervisor |
| H14 | Koreksi pengambilan | kepala_produksi, supervisor, cs |
| H15 | Menyerahkan laporan | cs, supervisor |
| H16 | Menerima/mengunci | admin_keuangan, manajemen |
| H17 | Mengetahui laporan | supervisor, manajemen |
| H18 | Membuka laporan terkunci | admin_keuangan, manajemen |
| H19 | Melihat HPP/margin | supervisor, admin_keuangan, manajemen, cs |
| H20 | Master harga/batas diskon | supervisor, manajemen |

Seluruh group teknis ditolak untuk H01–H20. Tidak ada wildcard bisnis atau grant permission individual. `PrintingAccess` menegakkan group tunggal terdaftar dan exact permission matriks, lalu memakai `User::can()` Shield. Permission individual tidak boleh menaikkan kewenangan di luar group. Ini policy kewenangan; validasi lunas/produksi/refund/lock/otorisasi payload/row lock belum dapat diuji sebagai transaksi bisnis karena CRUD belum ada.

H19 terpisah dari akses modul nota: desainer dapat H03 tetapi tidak H19. Backend nota/ekspor kelak wajib memeriksa H19 sebelum mengambil/menyerialisasi HPP/margin, bukan hanya hide kolom. Policy menyediakan pemeriksaan tersebut tanpa membuat endpoint nota palsu.

## 4. Struktur konfigurasi, route dan filter

| Komponen | Peran |
|---|---|
| AuthGroups | 12 group terdaftar; 20 permission bisnis dan matriks H; permission teknis CORE tetap |
| CrbAkses | Akses tingkat modul/menu; bukan izin membuat/mengubah/menerima/mengunci |
| CrbMenu | menuApp aktif + menuCore bawaan + menuBelumAktif non-rendered |
| PrintingAccess::allows | Policy reusable untuk service/controller; default deny |
| printingAction:printing.hNN | Alias filter aksi untuk route bisnis berikutnya; argumen invalid/anonim/izin kurang → 403 |
| singleGroup | Filter global akun login; tepat satu group terdaftar; kecuali logout |
| crbAkses | Filter route/menu CORE tetap dipakai tanpa override |
| App\Controllers\User\UserList | Extend CORE, tolak input multi-group/invalid, gunakan syncGroups |

Route operasional tidak ditambah. `/` tetap `crbAkses:home.dashboard`; profil/dropdown `session`; semua route vendor memakai key CrbAkses masing-masing. Semua delapan endpoint User List (index, tabel GET/POST, get-id, simpan, update, update-grup, update-status) diarahkan ke subclass APP dengan filter `crbAkses:vendor.user-list`. Auto-routing tetap false. `spark routes` dan `filter:check` GET index/POST update-grup membuktikan `singleGroup` + `crbAkses` terpasang.

`printingAction` diuji langsung sebagai filter dengan auth fixture; **belum dipasang pada route bisnis produksi** karena route tersebut memang belum ada. Pada tahap CRUD, pasang filter modul dan aksi sekaligus, serta panggil policy pada service yang tidak melalui HTTP. Jangan mengartikan izin modul sebagai izin aksi.

## 5. Menu aktif dan belum aktif

| Menu/module aktif | Group |
|---|---|
| Dashboard, Profil | Seluruh akun login dengan satu group terdaftar |
| CORE Daftar Pengguna | superadmin, developer |
| CORE Riwayat Login | superadmin, admin, developer |
| CORE Setting Umum | superadmin, developer |
| CORE Setting Cache/Optimasi, Log Email | superadmin, admin, developer |
| CORE Statistik (endpoint) | superadmin, admin, developer |

Admin Keuangan/Manajemen bukan pengelola setting/pengguna sistem. Superadmin tidak otomatis mendapat kewenangan transaksi. CORE membatasi developer/admin hanya menetapkan group user; superadmin dapat memilih group terdaftar. Ini bukan perluasan peran admin teknis menjadi bisnis.

`CrbMenu::$menuBelumAktif` memuat kelompok Umum, Digital Printing, Billboard, Advertising, Admin Keuangan sesuai 01. Semua 30 entri rencana tidak dirender dan tidak masuk `crb_menu_urls()`. Tidak ada link ke controller yang belum tersedia. Policy modul Printing yang disiapkan mengikuti irisan tugas H (nota, penawaran, pembayaran, laporan, pengambilan, harga), tetap nonaktif. Nilai module null menandakan keputusan akses rinci belum ada, **bukan []/publik**.

Kendala yang sengaja tidak diselesaikan dengan asumsi: H tidak menetapkan izin lihat lintas peran seluruh nota/master/produksi/persediaan/Billboard/Advertising/keuangan. Tidak memberikan hak tambahan untuk modul itu. Pada aktivasi CRUD terkait, definisikan scope lihat/endpoint berdasarkan keputusan pemilik. Persiapan navigasi nonaktif ini tidak memblokir policy H yang sudah eksak dan bukan alasan membuka audit database.

## 6. Pengujian expected dan actual

| Pengujian | Expected | Actual |
|---|---|---|
| Seluruh group × 20 H, policy dan Shield | Tepat matriks H; semua teknis deny | Lulus, assertion ekspektasi independen dari matriks kode |
| Group anonim/tidak dikenal/kosong/multi/struktur invalid | Default deny | Lulus |
| Permission unknown, wildcard, matriks invalid | Default deny | Lulus |
| Permission individual melampaui group | Tidak menaikkan izin bisnis | Lulus |
| Filter H19 vs teknis/operator/CS | Teknis/operator deny, CS allow | Lulus |
| Menu/helper/filter CORE | Kebijakan sama, akses langsung tidak bypass | Lulus |
| Invalid CrbAkses | Exception konfigurasi, tidak memberi akses | Lulus |
| Regresi User List validation | superadmin pilih group terdaftar; developer/admin hanya user; bisnis tidak kelola group | Lulus |
| HTTP 12 group | Login/dashboard/session, menu sesuai, URL vendor 200/403, logout dan akses ulang redirect | Lulus |
| HTTP akun unknown/multi-group | Dashboard 403, logout tetap bisa | Lulus |
| HTTP get-id/create/update/update-grup/status CORE | Sukses pada akun sah; multi/unknown/nested ditolak; tepat satu group tersimpan | Lulus |
| HTTP developer menurunkan group akun bisnis | Ditolak | Lulus |
| Menu belum ada CRUD | Tidak ada tautan bisnis belum tersedia | Lulus |
| Single-group UI | Asset termuat pada User List; PHP/JS syntax valid | Lulus pemeriksaan HTTP/syntax; interaksi Select2 manual belum diuji browser |

Pengujian HTTP menggunakan fixture lokal dengan password acak, tidak menyimpan kredensial di laporan/repository. Akun fixture dibersihkan setelah uji; seed tetap dua akun. Fixture HTTP ada di direktori TEMP, bukan source aplikasi. Pengujian policy/unit disimpan di tests/unit untuk regresi. Smoke login seed 9/9 juga lulus setelah perubahan akses.

Suite penuh bawaan belum hijau: dua ExampleDatabaseTest gagal karena ekstensi SQLite3 tidak aktif pada PHP XAMPP; HealthTest lama mengharuskan baseURL nonkosong di Config/App, sementara aplikasi memakai .env. Tidak mengubah baseline App/SQLite demi menyamarkan kegagalan. Test 9B terarah lulus; hasil ini dibedakan dari suite bawaan dan dari E2E transaksi yang belum tersedia.

## 7. File berubah

### Hasil akhir terverifikasi

- PHPUnit terarah: **11 tests, 899 assertions, lulus** (`php vendor/bin/phpunit --filter 'PrintingAccessTest|AccessFoundationTest' --no-coverage`).
- HTTP fixture lokal: **117 assertion lulus**, diuji ulang setelah perubahan terakhir; smoke seed **9/9 lulus**.
- PHP lint seluruh 12 file PHP implementasi/test dan `node --check` asset JavaScript lulus; `git diff --check` lulus.
- Setelah cleanup: `portal_ma` menyisakan 2 akun seed, 0 fixture user, 0 akun dengan jumlah group invalid, 0 nota fixture, 16 trigger, 0 tabel adm_*.
- Dump database referensi digital_printing tetap identik SHA256 `B27FDC2EC7ACCAFB6090043710B2F37D6A7B4D5BDA6CC303AD7E9BC961A04216`. `.env` tidak diubah dan tetap menargetkan portal_ma.

Seluruh path relatif di tabel ini berada di root absolut `D:\Data Aplikasi\Codeigniter\portal-ma`.

| File | Perubahan |
|---|---|
| app/Config/AuthGroups.php | Group operasional, permission H, matriks |
| app/Config/CrbAkses.php | Pisah akses administrasi CORE dari bisnis; persiapan modul Printing |
| app/Config/CrbMenu.php | Struktur menu bisnis nonaktif |
| app/Config/Filters.php | singleGroup, printingAction |
| app/Config/Routes.php | Namespace subclass User List APP |
| app/Controllers/User/UserList.php | Validasi satu group dan Shield syncGroups |
| app/Filters/SingleGroup.php | Default deny group invalid |
| app/Filters/PrintingAction.php | Guard aksi reusable |
| app/Libraries/PrintingAccess.php | Policy Shield H |
| app/Views/layout/template.php | Label group CORE dan asset pembatas pilihan |
| public/js/user_single_group.js | Select2 maksimal satu pilihan; backend tetap penentu |
| tests/unit/PrintingAccessTest.php | Matriks H, HPP, invalid dan deny teknis |
| tests/unit/AccessFoundationTest.php | Modul/menu/filter/User List regression |
| dokumen/00-konsep-utama.md, 01-konsep-frontend.md, 02-konsep-backend.md | Status dan kontrak aktual 9B |
| dokumen/laporan/09B-hak-akses-dan-navigasi.md, README.md | Laporan tunggal dan indeks |

## 8. CORE, database, Git dan batas akhir

Tidak ada revisi repository CORE, tidak ada perubahan composer.lock/package, sehingga tidak ada commit atau prosedur sinkronisasi package baru. Extension APP memakai public/protected API CORE/Shield yang sudah diperiksa. Database referensi tetap read-only. Tidak ada migration, tabel adm_*, tabel role/permission baru, CRUD master/nota/pembayaran/produksi/laporan, atau import MDE pada 9B. SQL referensi lokal dan .env tidak di-commit. Commit dan hasil verifikasi akhir dicatat setelah kelompok implementasi selesai.
## 9. Evaluasi dan keputusan lanjutan pemilik (30 November 2026)

Fondasi 9B diterima secara teknis. Hasil pengujian di atas tetap merupakan bukti implementasi saat commit 1f3e131; tidak menyatakan group sementara sudah diterapkan. Finalisasi wewenang H01–H20 dan pemetaan jabatan ditunda sampai meeting manajemen. Prioritas berikutnya master minimum dan nota Digital Printing termasuk print-out/statistik. Referensi organisasi, group sementara dan agenda meeting ada di [05](../05-keputusan-terkonfirmasi.md). Catatan review: verifikasi CSRF endpoint mutasi, isolasi pagecache privat, SQLite3/HealthTest dan Select2; tidak perlu mengulang audit 9B tanpa alasan material.

## 10. Catatan revisi konsep hak akses (30 November 2026)

Pembahasan pemilik setelah 9B/Paket 0 9C menetapkan arah penyederhanaan dokumentasi: multi-group, kewenangan berdasarkan group, pemisahan akses halaman/Lihat/Kelola dan permission khusus bila diperlukan. H01–H20 tetap referensi historis; tidak menetapkan izin baru. Lihat [keputusan terbaru 05](../05-keputusan-terkonfirmasi.md). Implementasi single-group dan hasil uji di atas tetap fakta baseline, bukan bukti bahwa multi-group sudah diterapkan. Evaluasi source dan regresi terkait diperlukan sebelum perubahan implementasi disetujui; tidak ada perubahan kode atau uji runtime pada revisi dokumen ini.
