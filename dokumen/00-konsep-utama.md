# Konsep Utama Portal MA

> **Acuan aktif:** [05 — keputusan bisnis Printing](./05-keputusan-terkonfirmasi.md), §12 untuk gerbang implementasi, §13 untuk prioritas bisnis terbaru. Status/bukti teknis mengikuti [indeks laporan](./laporan/README.md), bukan pembuka historis.

> Dokumen hidup fondasi, arsitektur dan roadmap Portal MA. Usulan perubahan tidak menggantikan keputusan teknis aktif sampai disetujui; lihat 05.

## 1. Konteks proyek

- **MA = Mulyatama Abadi**, perusahaan yang bergerak di produk dan jasa:
  digital printing, advertising, dan billboard (sewa reklame).
- **Portal MA** adalah aplikasi baru terintegrasi perusahaan, berbasis CI4–MySQL, yang secara bertahap menggantikan aplikasi sumber pada §13. Proses bisnis dan data historis diadopsi; keterbatasan platform lama bukan standar arsitektur baru. Setelah cutover tiap modul, aplikasi sumber tersebut dihentikan dari operasional; arsip dan bukti migrasi dipertahankan.
- "Rombak total" di sini berarti **membangun versi final**, bukan dari nol:
  `portal-ma.lama` gagal, `digital-printing` adalah versi baru yang matang, lalu
  **disesuaikan** ke struktur multi-divisi Portal MA. Jadi Portal MA = kode
  `digital-printing` + penyesuaian (prefix `dp_`, shared `divisi`, CORE, multi-divisi).
- Basis kode Portal MA yang baru bersumber dari proyek `digital-printing`
  (<https://github.com/cirebonweb/digital-printing>). Backup proyek lama
  tersimpan di `portal-ma.lama`
  (<https://github.com/cirebonweb/portal-ma-lama>) — tidak dipakai sebagai acuan
  aktif, hanya bahan pembanding/arsip.
- Alasan versi lama gagal: `portal-ma.lama` **buntu** pada tahap CRUD karena
  status barang, kategori produk, dan jalur cetak yang kaku. Rincian kebuntuan
  tercatat pada arsip `digital-printing/dokumen/07-analisis-dokumen-lama.md`.
- Fondasi admin (auth, profil, pengguna, setting, log email, statistik) memakai
  vendor CORE `cirebonweb/core`
  (<https://github.com/cirebonweb/core>) — lihat §2b.

## 2. Divisi, prefix, folder, dan URL

Prefix tabel dan namespace mengidentifikasi domain aplikasi, tidak otomatis sama dengan struktur organisasi atau group akses.

| Divisi | Prefix tabel | Folder & URL | Keterangan |
|---|---|---|---|
| Digital Printing | `dp_` | `printing/*` | Divisi yang dikerjakan pertama |
| Advertising | `adv_` | `advertising/*` | Operasional Advertising; audit GAS dan implementasi terakhir |
| Billboard | `bb_` | `billboard/*` | Bagian dari advertising, dipisah karena sifatnya hanya sewa reklame |
| Admin Keuangan | `adm_` (rincian konsep di 03 Admin) | `admin/*` | Fungsi administrasi bisnis Umum, Advertising dan Printing; bukan role teknis CORE |
| Umum | (tanpa prefix) | root (tanpa folder) | Master lintas divisi: konsumen, supplier, mitra, dll |
| Log Sistem | `log_` | `log-*` | Log sistem lain (email/notifikasi bawaan CORE di `vendor/*`) |

**Prioritas bisnis aktif:** lihat §13; Billboard merupakan domain sewa reklame dalam lingkup Advertising, bukan divisi organisasi ketiga.

## 2b. Vendor CORE (halaman bawaan)

Halaman admin bawaan disediakan CORE dan **tidak dibuat ulang** di proyek. Semua
URL CORE berada di bawah prefiks `vendor/*` (path datar), sehingga dari URL saja
jelas mana halaman CORE mana halaman proyek.

| Halaman CORE | URL | Keterangan |
|---|---|---|
| Login / Magic Link | `magic-link`, `verify-magic-link` | Autentikasi Shield |
| Profil | `/profil` | Foto, akun, info, perangkat aktif |
| Daftar Pengguna | `vendor/user-list` | Kelola akun + group |
| Riwayat Login | `vendor/user-login` | Device detection dari `auth_logins` |
| Setting Umum | `vendor/setting-umum` | Sistem, situs, logo, SMTP, Recaptcha |
| Setting Cache | `vendor/setting-cache` | Durasi & berkas cache |
| Setting Optimasi | `vendor/setting-optimasi` | Analisis/optimasi database |
| Log Email | `vendor/log-email` | Riwayat email keluar (tabel `log_email`) |
| Statistik | `vendor/statistik/*` | Statistik user, login, email |

Hak akses diatur APP lewat `app/Config/CrbAkses.php` (key modul → group), dan
menu APP didaftarkan di `app/Config/CrbMenu.php` (`$menuApp`). CORE **tidak**
menyediakan halaman "Role & Permission": group dikelola manual di
`app/Config/AuthGroups.php` (default: `superadmin`, `admin`, `user`, `developer`,
`beta`). Arah konsep terbaru: satu akun dapat memiliki beberapa group terdaftar; hak akses ditetapkan per group. Akses halaman, wewenang umum Lihat/Kelola, permission khusus dan kondisi data dibedakan. Rincian dan batas revisi pada [05](./05-keputusan-terkonfirmasi.md); source 9B/Paket 0 masih single-group hingga revisi implementasi disetujui. Rincian mekanisme: `modul-hak-akses.md` pada CORE.

## 3. Aturan penamaan: cermin 5 lapis

Nama grup yang sama dipakai konsisten di lima lapis. Tujuannya memudahkan
maintenance: satu fitur cukup dicari di satu namespace.

```text
URL        : /printing/nota
Controller : App\Controllers\Printing\Nota
Model      : App\Models\Printing\Nota
View       : app\Views\printing\nota\
Tabel      : dp_nota
```

## 4. Klasifikasi tabel

### 4.1 Shared + kolom `divisi` (tanpa prefix)

Master yang dapat dipakai lintas divisi memakai satu tabel + kolom `divisi`
(`0` Umum, `1` Printing, `2` Advertising). Daftar awal:

- `konsumen` (sudah punya kolom `divisi`)
- `supplier` (tambah kolom `divisi`)
- `mitra` (tambah kolom `divisi`)
- `mesin` (tambah kolom `divisi`; lihat §5)
- `mesin_tipe`, `konsumen_tipe`, `harga_tipe` (master tipe, umum)

### 4.2 Per divisi (berprefix)

Data yang **turunan/relasi dari produk** bersifat spesifik per divisi:

- Printing: `dp_produk`, `dp_bahan`, `dp_bahan_jenis`, `dp_harga_tipe`,
  `dp_harga_khusus`, `dp_nota`, `dp_nota_isi`, `dp_nota_bayar`, `dp_cetak`,
  `dp_laporan`, dst.
- Advertising: `adv_produk`, `adv_bahan`, `adv_order`, dst (konsep).
- Billboard: `bb_sewa`, `bb_lokasi`, `bb_tagihan`, dst (konsep).

### 4.3 Admin & log

- `adm_*` untuk administrasi bisnis (kas, Penawaran, Invoice, dan lainnya); master bersama dan prefix lingkup merupakan konsep pada [03 Admin](./03-skema-db-admin.md), belum DDL final.
- `log_*` untuk log sistem (email, notifikasi, dan sejenisnya).

### 4.4 Aturan memilih

- **Ragu apakah data dipakai lintas divisi** → taruh shared + kolom `divisi`,
  **jangan** prefix-gandakan.
- **Turunan/relasi dari produk** → spesifik per divisi (berprefix).
- Prinsip: biaya menambah kolom `divisi` sekarang jauh lebih murah daripada
  rename/merge tabel nanti.

## 5. Keputusan `mesin`

`mesin` dibuat **shared + kolom `divisi`** (opsi 2) agar fleksibel untuk
printing dan advertising.

- Kolom: `divisi` (`0` Umum, `1` Printing, `2` Advertising).
- Alternatif yang ditolak: `dp_mesin` + `adv_mesin` (opsi 1) — hanya dipakai
  bila kelak terbukti perlu benar-benar terpisah.

## 6. Draf menu dan URL

### Umum (root)

```text
/                         beranda
/konsumen                 konsumen
/supplier                 supplier
/mitra                    mitra
/harga-tipe               harga_tipe
```

### Vendor CORE (`vendor/*`)

```text
/profil                       profil
vendor/user-list              daftar pengguna
vendor/user-login             riwayat login
vendor/setting-umum           setting umum
vendor/setting-cache          setting cache
vendor/setting-optimasi       setting optimasi
vendor/log-email              log email
vendor/statistik/*            statistik
```

### Printing (`printing/*`, prefix `dp_`)

```text
/printing/nota                    dp_nota
/printing/nota/detail/{id}        dp_nota, dp_nota_isi, dp_nota_bayar
/printing/nota/bayar              dp_nota_bayar
/printing/laporan                 dp_laporan
/printing/cetak                   dp_cetak (produksi)
/printing/pengambilan             dp_pengambilan
/printing/bahan-jenis             dp_bahan_jenis
/printing/bahan                   dp_bahan
/printing/bahan-order             dp_bahan_order
/printing/bahan-stok              dp_bahan_stok
/printing/material-stok           dp_material_stok
/printing/bahan-sisa              dp_bahan_sisa
/printing/bahan-limbah            dp_bahan_limbah
/printing/produk                  dp_produk
/printing/mesin                   mesin (shared, filter divisi)
/printing/finishing               dp_finishing
/printing/harga-khusus            dp_harga_khusus
```

### Billboard (`billboard/*`, prefix `bb_`)

```text
/billboard/sewa                 bb_sewa
/billboard/lokasi               bb_lokasi
/billboard/tagihan              bb_tagihan
```

### Admin (`admin/*`, prefix `adm_`)

Menu dan tabel Admin Keuangan belum final; lihat [03 Admin](./03-skema-db-admin.md).

### Advertising (`advertising/*`, prefix `adv_`) — konsep

```text
/advertising/produk             adv_produk
/advertising/bahan              adv_bahan
/advertising/order              adv_order
```

## 7. Dampak ke migration yang ada

Migration `digital-printing` yang menjadi baseline perlu disesuaikan:

- `..._CreateMasterEksternal` → tambah kolom `divisi` pada `supplier` dan
  `mitra` (`konsumen` sudah punya).
- `..._CreateMasterProduk` → `mesin` diberi kolom `divisi`; `produk`, `bahan`,
  `bahan_jenis`, `harga_tipe`, `harga_khusus` menjadi berprefix `dp_`.
- Migration transaksi (`dp_nota`, `dp_cetak`, `dp_laporan`, dll) memakai prefix
  `dp_` dan folder `Printing/`.

Penyesuaian ini dikerjakan setelah dokumen konsep disepakati, bukan sekarang.

## 8. Urutan dokumentasi

1. [Konsep Frontend](./01-konsep-frontend.md) — menu + URL final.
2. [Konsep Backend](./02-konsep-backend.md) — struktur folder MVC + namespace + CORE.
3. Skema database per divisi:
   - [Printing](./03-skema-db-printing.md) (`dp_*`)
   - [Billboard](./03-skema-db-billboard.md) (`bb_*`)
   - [Admin Keuangan](./03-skema-db-admin.md) (`adm_*`, konsep)
   - [Advertising](./03-skema-db-advertising.md) (`adv_*`, konsep)
4. Aturan lintas divisi (keuangan `adm_`, pelaporan, hak akses per divisi).

Setiap dokumen baru menautkan kembali ke dokumen ini sebagai sumber utama.

## 9. Dokumen aturan (dibawa dari `digital-printing`)

Dokumen berikut dipindahkan dari `digital-printing/dokumen` sebagai sumber aturan
bisnis. Nama tabel baseline dipetakan ke prefix `dp_` pada
[Log Keputusan](./05-keputusan-terkonfirmasi.md).

- [Audit Sebelum Database](./04-audit-sebelum-database.md) — arsip audit (selesai).
- [Log Keputusan Terkonfirmasi](./05-keputusan-terkonfirmasi.md) — K-01…K-105.
- [Migrasi Excel/.mde](./06-migrasi-excel-mde.md) — kebijakan impor data 2023+.
- [Analisis Dokumen Lama](./07-analisis-dokumen-lama.md) — perbandingan & kebuntuan.
- [Ringkasan Alur Final](./08-ringkasan-alur-final.md) — aturan inti.
- [Sampel Bahan](./09-sampel-bahan.md) — data bahan + pivot multi-mesin (K-100).
- [`lampiran/`](./lampiran/) — audit `.mde` (struktur, penjelasan, skrip read-only).

## 10. Tahapan pengerjaan (roadmap historis)

Referensi rancangan awal, bukan status aktif atau urutan cutover. Gerbang implementasi di §12; prioritas bisnis terbaru di §13. Status lama dipertahankan sebagai konteks historis.

| # | Tahap | Isi | Status |
|---|---|---|---|
| 0 | Dokumentasi | Konsep (00–03), aturan (04–09), lampiran | `[x]` |
| 1 | Fondasi aplikasi | Pasang `cirebonweb/core`, `shield:setup`, `cirebonweb:publish --all`, `.env`, `CrbMenu`/`CrbAkses`, layout | `[ ]` |
| 2 | Skema inti | Migration shared (`konsumen`, `supplier`, `mitra`, `mesin` + `divisi`) + `dp_` master (`dp_produk`, `dp_bahan`, `dp_harga_*`) | `[ ]` |
| 3 | Skema transaksi printing | `dp_nota`/`dp_nota_isi`/`dp_nota_bayar`, `dp_cetak*`, `dp_bahan_sisa/limbah`, `dp_laporan*` + trigger `sql/trg_*.sql` | `[ ]` |
| 4 | CRUD printing | Master minimum → nota/POS → pembayaran → laporan → pengambilan/SPB → Penawaran; stok/produksi penuh lanjutan | `[ ]` |
| 5 | Billboard | Migration `bb_*` + CRUD sewa/lokasi/tagihan | `[ ]` |
| 6 | Admin keuangan | Audit Excel VBA Admin Keuangan dahulu; migration adm_* dan CRUD setelah skema disetujui | `[ ]` |
| 7 | Advertising | Migration `adv_*` + CRUD (katalog/bahan/order) | `[ ]` |
| 8 | Migrasi data | Impor Excel/.mde 2023+ (uji data 2026), validasi pemetaan, delta sebelum cutover | `[ ]` |
| 9 | Pengujian & finalisasi | Uji tiap modul, finalisasi role/permission, panduan pengguna | `[ ]` |
| 10 | Deployment | Siapkan production, backup, cutover dari aplikasi lama | `[ ]` |

Catatan:
- Tahap 2–4 adalah inti printing; tahap 5–7 menambah divisi tanpa mengganggu yang
  sudah stabil (cermin 5 lapis + prefix).
- Tahap 8 baru berjalan setelah aplikasi baru siap; aplikasi lama tetap dipakai
  sampai cutover (K-36, K-38).
- Setiap tahap yang selesai memperbarui status pada tabel ini.

## 11. Fokus & cakupan minimum

Konsep Portal MA **sudah final** untuk keperluan mulai membangun; pertanyaan yang
tampak di [Audit](./04-audit-sebelum-database.md) adalah arsip, bukan sisa kerja.

**Cakupan minimum (critical path) = alur nota**, karena ini target migrasi `.mde`:

```text
produk (dp_produk) → bahan (dp_bahan) → nota (dp_nota/isi/bayar) → laporan (dp_laporan)
```

- **Selesaikan alur nota dulu** (produk, bahan, nota, laporan). Jangan loncat ke
  Data Cetak, Order/Stok Bahan, atau divisi lain sebelum alur nota stabil.
- **Data Cetak** dan **Order/Stok Bahan** = fitur baru. Skemanya tetap dirancang
  (agar tidak rombak database/alur nanti) tetapi tidak memblokir alur nota.
- **Mendesak karena `.mde` menumpuk tiap hari**: makin lama proyek berjalan, makin
  banyak data lama yang harus diimpor. Karena itu alur nota diprioritaskan agar
  cutover tidak makin berat.

Critical path adalah pengganti Nota Digital Printing (prioritas 1 pada §13); tahap implementasi mengikuti §12.

## 12. Roadmap implementasi aktif Tahap 9–10

Tahap 8 ditutup. Roadmap ini mengungguli urutan implementasi modul §10; nomor tahap §10 hanya referensi historis.

| Tahap | Cakupan |
|---|---|
| 9A | Selesai: fondasi CORE/Shield/Settings, 9 migration seluruh skema non-keuangan, 44 tabel aplikasi, 16 trigger, seeder dan pengujian. |
| 9B | Fondasi CrbAkses/CrbMenu, filter dan policy H diterima teknis pada baseline single-group; arah multi-group menggantikan batas lama secara konsep, implementasi menunggu revisi. Finalisasi wewenang menunggu diskusi dan meeting. |
| 9C | Ditutup: Paket 0 dan master minimum P1-a–P1-d diterima teknis oleh pemilik/GPT Chat pada baseline `cecd8e8`. |
| 9D | Ditutup teknis setelah R9D-01–03; pembuatan, daftar/detail nota resmi, allocator, snapshot, kalkulasi, preview wajib dan validasi H07. |
| 9E | Ditutup setelah penerimaan GPT Chat: pembayaran atomik, bukti privat, snapshot nama konsumen dan perlindungan bukti saat hasil commit tidak pasti. |
| 9F | Ditutup setelah evaluasi GPT Chat; menu, filter rincian dan proteksi revisi H15–H18 lulus uji. |
| 9G | [Edit/batal nota, koreksi pembayaran, dan refund](laporan/09G-perubahan-nota-refund.md): ditutup; evaluasi teknis `554407f` diterima. |
| 9H | [Pengambilan manual/SPB dan Penawaran; status produksi minimum](laporan/09H-pengambilan-penawaran.md): diterima teknis oleh GPT Chat; ditutup. |
| 9I | [Kandidat demo lokal Nota Digital Printing](laporan/09I-pengujian-integrasi.md): 9I-A–9I-D diterima teknis oleh GPT Chat sebagai kandidat Portal MA untuk integrasi CORE pada `40b868cf3d18b106c8513c5780fd4f851c168122`; ditutup administratif. |
| 10 | Impor 2023+, delta, rekonsiliasi, backup, cutover; belum diizinkan dan belum dimulai. |

Verifikasi URL/vhost aktual, cetak fisik, tata letak banyak halaman (multipage), dan UAT lintas petugas masih menunggu pemeriksaan menjelang demo. Seluruh [gerbang kesiapan produksi](laporan/09I-pengujian-integrasi.md#gerbang-produksi-dan-batas-pekerjaan) tetap ditunda, termasuk uji restore terisolasi dan finalisasi wewenang.

Pekerjaan Portal MA dihentikan setelah penutupan 9I sambil menunggu serah terima kandidat CORE dari obrolan **Arsitektur CORE**. Penutupan ini tidak mengizinkan penambahan fitur, sistem akses sementara baru, integrasi CORE, deployment demo online, impor MDE, atau tahap 10. Integrasi CORE memerlukan persetujuan terpisah.

CRUD produksi/persediaan dan modul berikut mengikuti prioritas §13 serta gerbang persetujuan masing-masing. Audit detail produksi tersendiri; tabel adm_* tidak dibuat sebelum audit Excel VBA Admin Keuangan dan persetujuan skema. Tidak perlu menunggu CRUD modul lain untuk membuat skema awal.

### Arahan historis 30 November 2026 (fokus Nota dan wewenang)

Fokus fungsi inti ekosistem nota pengganti Excel VBA terlebih dahulu. Print-out, statistik/dashboard bisnis dan fitur pelengkap sesudah seluruh fungsi inti selesai dan stabil (arahan penutupan 9C/pembukaan 9D). Finalisasi hak akses tidak memblokir pengembangan lokal; jangan membuka akses publik atau menerapkan hak sementara pada production. Konsep multi-group belum mendapat izin implementasi pada 9D; matriks H01–H20 dan pengaman Paket 0 tetap. Struktur organisasi, group sementara dan agenda meeting dicatat pada [05 — Keputusan pemilik](./05-keputusan-terkonfirmasi.md#keputusan-pemilik--30-november-2026-prioritas-nota-dan-penundaan-finalisasi-wewenang). Keputusan terbaru ini mengungguli roadmap lama yang bertentangan.

## 13. Prioritas bisnis aktif — PM-20261205-01

Arahan eksplisit pemilik pada 5 Desember 2026, pembahasan penyederhanaan legacy dan integrasi aplikasi: Portal MA menggantikan aplikasi sumber secara bertahap. Prioritas berikut mengungguli urutan bisnis lama, bukan penomoran atau acceptance tahap teknis §12.

| Prioritas | Lingkup | Aplikasi sumber/tujuan |
|---|---|---|
| 1 | Nota Digital Printing | Menggantikan Aplikasi Nota.xlsm (Excel VBA–MDE) |
| 2 | Fitur tambahan Digital Printing | Cetak/produksi, inventori, persediaan, bahan sisa/limbah dan pendukung Printing |
| 3 | Billboard | Menggantikan Google Sheets |
| 4 | Admin Keuangan | Menggantikan Aplikasi Admin.xlsm (Excel VBA–MDE terpisah dari Nota) |
| 5 | Advertising | Menggantikan GAS (Google Apps Script); tetap terakhir karena kompleksitas |

Prioritas 1–4 dapat disesuaikan dengan kondisi lapangan/permintaan manajemen melalui keputusan pemilik; Advertising tetap terakhir sesuai arahan ini. Tidak menunggu semua domain selesai untuk merencanakan cutover masing-masing; kesiapan, rekonsiliasi, backup/recovery, persetujuan dan pengujian tetap wajib. Dokumen 03 Admin menampung konsep penamaan/fungsi Admin; dokumen 06 menampung normalisasi dan evaluasi legacy. Penamaan dan arsitektur harus mudah dipahami programmer perusahaan, fokus kebutuhan bisnis Portal MA, menghindari redundansi; transformasi data sumber sejauh memungkinkan diselesaikan saat migrasi. Tidak ada izin otomatis membuka tahap 10, integrasi CORE, deployment, perubahan skema, atau implementasi modul lain.
