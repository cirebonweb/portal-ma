# Konsep Backend: Struktur MVC, Namespace, dan Integrasi CORE

> **Printing:** aturan aktif A–H ada di [05](./05-keputusan-terkonfirmasi.md); mapping group/permission harus diaudit terhadap CORE aktual.

> **Status: konsep untuk dibekukan.** Turunan dari
> [Konsep Utama](./00-konsep-utama.md) dan [Konsep Frontend](./01-konsep-frontend.md).
> Belum menjadi kode final. Tujuan dokumen ini mengunci struktur folder, namespace,
> pola route, dan cara integrasi dengan vendor CORE sebelum implementasi.

## 1. Prinsip

Cermin 5 lapis: URL ↔ Controller ↔ Model ↔ View ↔ Tabel memakai nama grup yang
sama. Satu fitur = satu namespace = satu folder = satu prefix tabel.

## 2. Struktur folder per divisi

```text
app/
  Controllers/
    Printing/        Nota.php, NotaIsi.php, NotaBayar.php, Cetak.php, Produk.php, ...
    Billboard/       Sewa.php, Lokasi.php, Tagihan.php
    Admin/           Keuangan.php, LaporanKeuangan.php
    Advertising/     Produk.php, Bahan.php, Order.php
    (root)           Home.php, Dropdown.php, Konsumen.php, Supplier.php, Mitra.php
  Models/
    Printing/  Billboard/  Admin/  Advertising/   (root) untuk umum
  Views/
    printing/  billboard/  admin/  advertising/   (root) untuk umum
  Database/
    Migrations/      ..._CreatePrintingNota.php, ..._CreateBillboardSewa.php, ...
    Seeds/
```

Namespace mengikuti PSR-4 bawaan (`App\` → `app/`), jadi
`App\Controllers\Printing\Nota`, `App\Models\Printing\Nota`.

## 3. Konvensi penamaan

| Lapis | Pola | Contoh |
|---|---|---|
| Controller | `App\Controllers\<Divisi>\<Nama>` | `App\Controllers\Printing\Nota` |
| Model | `App\Models\<Divisi>\<Nama>` | `App\Models\Printing\Nota` |
| View | `app\Views\<divisi>\<nama>\` | `app/Views/printing/nota/` |
| Tabel | `<prefix>_<nama>` | `dp_nota`, `dp_nota_isi` |
| Route | `/<divisi>/<nama>` | `/printing/nota` |

Divisi umum (tanpa folder) memakai root: `App\Controllers\Konsumen`, view
`app/Views/konsumen/`, tabel `konsumen`.

## 4. Integrasi vendor CORE

CORE menyediakan halaman admin bawaan di bawah `vendor/*` dan **tidak diduplikasi**
di proyek. APP hanya:

1. Mendaftarkan menu bisnis di `app/Config/CrbMenu.php` (`$menuApp`).
2. Mengatur hak akses modul di `app/Config/CrbAkses.php` (`$modules`).
3. Memakai filter `crbAkses` pada setiap route nonpublik.
4. Mengubah label/ikon menu CORE via `CrbMenu::$menuCore` bila perlu (key & URL
   CORE tidak dapat diubah).

Controller CORE bersifat `public` agar dapat dioverride bila perlu (extend, jangan
duplikasi). Halaman CORE: profil, user-list, user-login, setting-umum/cache/optimasi,
log-email, statistik.

## 5. Pola route

Setiap grup route memakai namespace divisi + filter `crbAkses:<key>`.

```php
// app/Config/Routes.php
$routes->group('printing', ['namespace' => 'App\Controllers\Printing'], function ($routes) {
    $routes->group('nota', function ($routes) {
        $routes->get('', 'Nota::index',            ['filter' => 'crbAkses:printing.nota']);
        $routes->match(['GET', 'POST'], 'tabel', 'Nota::tabel', ['filter' => 'crbAkses:printing.nota']);
        $routes->post('simpan', 'Nota::simpan',    ['filter' => 'crbAkses:printing.nota']);
        $routes->get('detail/(:num)', 'NotaDetail::index/$1', ['filter' => 'crbAkses:printing.nota']);
    });
});
```

Key modul (mis. `printing.nota`) harus terdaftar di `CrbAkses::$modules` dan
dipakai sebagai key menu di `CrbMenu::$menuApp` agar visibilitas menu dan
keamanan route memakai aturan yang sama.

## 6. Hak akses per divisi

Kebijakan modul didefinisikan di `app/Config/CrbAkses.php`. Contoh:

```php
public array $modules = [
    'home.dashboard'        => 'session',
    'profil'                => 'session',
    'konsumen'              => 'session',
    'printing.nota'         => ['admin', 'user'],
    'printing.produksi'     => ['admin', 'produksi'],
    'printing.persediaan'   => ['admin', 'gudang'],
    'billboard.sewa'        => ['admin', 'marketing'],
    'admin.keuangan'        => ['admin', 'keuangan'],
    'advertising.order'     => ['admin', 'marketing'],
    // + key modul CORE (vendor.*) tetap dipertahankan
];
```

Group default CORE: `superadmin`, `admin`, `user`, `developer`, `beta`. Group
divisi (mis. `produksi`, `gudang`, `keuangan`, `marketing`) ditambah manual di
`app/Config/AuthGroups.php`. Arah konsep terbaru menggantikan batas satu group T7-Q4: satu akun dapat memiliki beberapa group terdaftar dengan wewenang aditif. CORE tetap menangani akses modul/menu tanpa bypass global superadmin; APP menetapkan wewenang umum (Lihat/Kelola), permission khusus bila perlu, scope data dan validasi domain pada backend. Permission individual bukan mekanisme utama. H01–H20 merupakan referensi aktivitas/baseline historis, bukan keharusan satu permission per aksi. Tidak membuat tabel atau menu role/permission baru. Mapping/identifier final dan bentuk implementasi menunggu diskusi; lihat [05](./05-keputusan-terkonfirmasi.md).

## 7. Organisasi migration

Migration mengikuti prefix divisi dan diberi urutan tanggal:

```text
2026-...-000001_CreateUmum.php          (konsumen, supplier, mitra, mesin + divisi)
2026-...-000002_CreatePrintingMaster.php (dp_produk, dp_bahan, dp_harga_*)
2026-...-000003_CreatePrintingTransaksi.php (dp_nota, dp_cetak, dp_laporan)
2026-...-000004_CreateBillboard.php     (bb_*)
(CreateAdmin ditunda sampai audit Excel VBA Admin Keuangan)
2026-...-000006_CreateLog.php           (log_*)
```

Migration CORE (Shield, Settings, log_email) berjalan lebih dulu; migration
proyek memakai `--all` dan merujuk tabel CORE (mis. `users`).

## 8. Batas tanggung jawab

- **CORE**: capability (auth, profil, user, setting, log email, statistik, hak
  akses mekanisme, menu bawaan).
- **APP**: domain bisnis per divisi (printing, billboard, admin, advertising),
  policy akses (`CrbAkses`), dan menu bisnis (`CrbMenu`).

## 9. Dokumentasi berikutnya

1. Skema database per divisi (migration + relasi + kolom `divisi`).
2. Aturan lintas divisi (keuangan `adm_`, pelaporan, hak akses per divisi).
3. Panduan implementasi CRUD per divisi mengikuti pola yang sudah ada.

## Validasi backend Printing

Tegakkan A–H pada backend, bukan hanya UI. Gunakan transaksi atomik untuk konversi, pembayaran/koreksi, batal, pengambilan dan serah terima. Validasi HPP dan otorisasi di backend; trigger ringan/deterministik (K-07) untuk agregasi bila sesuai. Hindari formula ganda dan duplikasi pembayaran/pengambilan. Hak akses aksi H perlu dipetakan ke mekanisme CORE tanpa membuat sistem role baru; ikuti keputusan T8 dan verifikasi CORE aktual.


Tahap 9A selesai: fondasi vendor, skema awal seluruh domain non-keuangan, trigger, seeder dan pengujian; 9B akses/navigasi; 9C CRUD shared/master Printing. Lihat roadmap 00 dan kontrak kalkulasi 03. SQL CreatePrintingTriggers tracked Git, file eksplisit, Alter hanya sesudah baseline harus dipertahankan. Backend domain memegang formula dan transaksi; agregat refund dan pembayaran terpisah. Pemeriksaan produksi manual H12 selama CRUD produksi belum tersedia. Jangan menggunakan hard delete CRUD generik untuk transaksi nota, pembayaran atau pengambilan tanpa validasi domain.

### Implementasi akses 9B

`AuthGroups` memuat tujuh group bisnis (`cs`, `supervisor`, `desainer`, `operator`, `kepala_produksi`, `admin_keuangan`, `manajemen`) dan lima group teknis CORE yang tetap dipertahankan. Permission Shield `printing.h01`–`printing.h20` mengikuti H secara eksak; group teknis tidak mendapat permission bisnis. Tidak ada tabel permission baru atau grant individual bisnis.

`App\Libraries\PrintingAccess::allows($permission, $user)` menggunakan matriks konfigurasi dan `User::can()` Shield; menolak anonim, multi-group, group/permission tidak dikenal, wildcard dan grant individual yang melampaui group. Kondisi transaksi tetap diperiksa service domain. Alias `printingAction:printing.hNN` tersedia untuk route mutasi berikutnya bersama `crbAkses:<modul>`; belum ada route bisnis atau CRUD baru. Akses modul bukan izin aksi, dan H19 harus diperiksa terpisah sebelum query/serialisasi HPP/margin (termasuk endpoint AJAX/ekspor), bukan hanya menyembunyikan kolom UI.

Filter global `singleGroup` menolak akun login tanpa tepat satu group terdaftar; logout dikecualikan agar akun invalid tetap dapat keluar. Route User List CORE memakai namespace APP dan subclass `App\Controllers\User\UserList`, bukan duplikasi CRUD. Payload multi-group/invalid ditolak, penetapan memakai `syncGroups()` Shield; aturan superadmin vs developer/admin milik CORE dipertahankan. UI dibatasi satu pilihan melalui asset APP. Tidak ada source/package CORE berubah.

Menu Dashboard/Profil dan menu vendor CORE aktif sesuai `CrbAkses`; rencana bisnis berada di `CrbMenu::$menuBelumAktif`, tidak dikirim ke renderer/helper URL sehingga tidak menimbulkan tautan 404. Master umum, persediaan/produksi lengkap, Billboard/Advertising dan keuangan yang belum punya keputusan akses detail tetap nonaktif, bukan diberikan akses publik. Lihat laporan 09B untuk matriks dan hasil pengujian aktual.

### Kontrak aktual trigger 9A

- Saldo nonlegacy = pembayaran nonlegacy − refund; saldo legacy = anchor `legacy_bayar` + pembayaran nonlegacy − refund. Perubahan total menghitung sisa/kelebihan. Saldo bersih normal negatif ditolak SQLSTATE 45000, bukan clamp.
- Importer menulis snapshot eksplisit dengan `@portal_ma_import_legacy=1`. Variabel koneksi tidak transactional; reset dalam `finally`, termasuk error/rollback, sebelum reuse koneksi.
- Metadata laporan legacy/shift 0 tidak merekalkulasi nominal. Rekalkulasi disengaja hanya melalui `@portal_ma_reconcile_legacy=1` setelah rekonsiliasi header/detail/metode; reset dalam `finally`. Guard bukan permission pengguna atau input request.
- Shift 0 hanya histori; detail operasional dan refund modern tidak boleh masuk laporan legacy. Pembayaran baru nota lama menggunakan laporan shift 1/2.
- Pemasukan tetap bruto, refund diagregasikan terpisah per metode; pendapatan/metode net/setor otomatis tunai bersih memakai signed arithmetic. Harga/HPP/diskon/status, izin, lock, transaksi atomik serta validasi domain lengkap tetap tanggung jawab backend pada tahap CRUD.

Pada 9F, mutasi hanya mengunci header laporan, tanpa mengambil lock nota. H15 mencatat aktual; H16 menerima dan mengunci; H17 boleh pada Diserahkan/Terkunci tanpa status baru, dan H18 membuka dari kedua status itu. H18 mengarsipkan metadata lama dalam `dp_laporan_log` dan mereset siklus secara atomik. Tak ada mutasi shift 0/legacy dan tak ada penulisan langsung agregat oleh service. Lihat [putusan 05](05-keputusan-terkonfirmasi.md) dan [laporan 9F](laporan/09F-laporan-harian.md).

### Kebijakan akses sementara setelah evaluasi 9B (30 November 2026)

Implementasi 9B di atas merupakan fakta historis source saat diuji, bukan matriks final organisasi. Paket 0 9C masih menggunakan pembatasan single-group. Arah multi-group terbaru belum diterapkan; evaluasi filter SingleGroup, User List/Select2, PrintingAccess, PrintingDevelopmentAccess dan regresi terkait sebelum perubahan source disetujui. Penetapan group sementara dan wewenang final mengikuti keputusan terbaru pada [05](./05-keputusan-terkonfirmasi.md). Pertahankan mekanisme CORE/Shield, policy reusable dan keamanan backend. Akses umum untuk pengujian fungsi nota hanya pada development/test terkontrol; tidak publik dan tidak menjadi izin production. Identitas group dan akun seed perlu dipetakan secara aman, tanpa revisi CORE global yang tidak diperlukan. Wewenang final dan uji akses wajib sebelum deployment operasional.
