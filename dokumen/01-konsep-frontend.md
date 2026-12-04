# Konsep Frontend: Menu dan URL

> **Implementasi 9B (30 November 2026):** Dashboard/Profil serta menu administrasi CORE aktif menurut `CrbAkses`. Seluruh menu bisnis di bawah sudah disiapkan pada `CrbMenu::$menuBelumAktif`, tetapi belum dirender karena belum ada route/CRUD operasional. Tidak ada broken link bisnis atau menu role/permission baru. Label group memakai title AuthGroups; izin aksi H dan HPP tetap pemeriksaan backend terpisah. Rincian pada laporan 09B.

> **Printing:** acuan aturan bisnis A–H ada di [05](./05-keputusan-terkonfirmasi.md). Contoh role dan URL di bawah adalah konsep; hak akses final mengikuti H.

> **Status: konsep untuk dibekukan.** Dokumen ini menurunkan menu dan URL dari
> [Konsep Utama](./00-konsep-utama.md). Belum menjadi route final atau
> permission. `{id}` berarti ID data yang sedang dibuka. Nama tabel mengikuti
> kaidah prefix pada dokumen utama (`dp_`, `adv_`, `bb_`, `adm_`, `log_`).

## Prinsip

Arah konsep hak akses terbaru: menu/URL ditentukan per group melalui CORE; satu akun dapat memiliki beberapa group. Bedakan Lihat (read-only) dan Kelola (mutasi sesuai aturan), lalu bahas permission khusus bila diperlukan. Ini arah diskusi, bukan pemetaan izin final atau perubahan source; lihat [05](./05-keputusan-terkonfirmasi.md).

Satu halaman = satu URL = satu folder = satu prefix tabel (cermin 5 lapis).
Pengelompokan menu mengikuti alur kerja tiap divisi. Divisi yang belum
dikerjakan tetap dicantumkan agar konsep fix sejak awal.

## Struktur menu

```text
Beranda

Umum
  Konsumen
  Supplier
  Mitra
  Tipe Harga

CORE (vendor/*)
  Profil
  Pengguna (Daftar Pengguna, Riwayat Login)
  Setting (Umum, Cache, Optimasi)
  Log Email
  Statistik

Printing
  Transaksi & Laporan
    Penawaran (opsional)
    Nota Penjualan
    Laporan Harian
    Riwayat Pembayaran
    Riwayat Laporan
  Produksi
    Data Cetak
    Pengambilan Barang (manual/SPB, daftar belum diambil)
  Persediaan
    Jenis Bahan
    Bahan & Material
    Order Bahan
    Stok Bahan
    Stok Material
    Sisa Bahan
    Limbah Bahan
  Master Data
    Produk
    Mesin/Peralatan
    Finishing
    Harga Khusus

Billboard
  Sewa Reklame
  Lokasi
  Tagihan

Admin
  Keuangan
  Laporan Keuangan

Advertising
  Produk
  Bahan
  Order
```

## Umum (root)

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Beranda | Agregasi lintas fitur | `/` | Ringkasan aktivitas sesuai role |
| Konsumen | `konsumen` (+ `divisi`) | `/konsumen` | Kelola konsumen lintas divisi |
| Supplier | `supplier` (+ `divisi`) | `/supplier` | Kelola pemasok bahan/material |
| Mitra | `mitra` (+ `divisi`) | `/mitra` | Kelola Mitra pekerjaan pesanan |
| Tipe Harga | `harga_tipe` | `/harga-tipe` | Kelola tipe harga |

## CORE (`vendor/*`) — bawaan vendor, tidak dibuat ulang

| Menu/halaman | URL | Fitur |
|---|---|---|
| Profil | `/profil` | Foto, akun, info, perangkat aktif |
| Daftar Pengguna | `vendor/user-list` | Kelola akun + group |
| Riwayat Login | `vendor/user-login` | Device detection dari `auth_logins` |
| Setting Umum | `vendor/setting-umum` | Sistem, situs, logo, SMTP, Recaptcha |
| Setting Cache | `vendor/setting-cache` | Durasi & berkas cache |
| Setting Optimasi | `vendor/setting-optimasi` | Analisis/optimasi database |
| Log Email | `vendor/log-email` | Riwayat email keluar (tabel `log_email`) |
| Statistik | `vendor/statistik/*` | Statistik user, login, email |

Role/group dikelola manual di `app/Config/AuthGroups.php` (bukan halaman UI),
dan hak akses modul diatur di `app/Config/CrbAkses.php`.

## Printing (`printing/*`, prefix `dp_`)

### Transaksi & Laporan

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Nota Penjualan | `dp_nota` | `/printing/nota` | Daftar nota, buat nota resmi bernomor, lihat ringkasan |
| Detail Nota (non-menu) | `dp_nota`, `dp_nota_isi`, `dp_nota_bayar` | `/printing/nota/detail/{id}` | Kelola item, nilai, pembayaran, SPK, hasil, pengambilan, invoice |
| Laporan Harian | `dp_laporan`, `dp_laporan_isi` | `/printing/laporan` | Lihat/kelola laporan harian |
| Riwayat Pembayaran | `dp_nota_bayar` | `/printing/nota/bayar` | Daftar pembayaran lintas nota |
| Riwayat Laporan | `dp_laporan_log` | `/printing/log-laporan` | Telusuri perubahan laporan |

### Produksi

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Data Cetak | `dp_cetak`, `dp_cetak_isi`, `dp_nota_isi` | `/printing/cetak` | Daftar batch/SPK, buat pekerjaan dari item nota |
| Detail Produksi (non-menu) | `dp_cetak`, `dp_nota_isi`, `dp_bahan_sisa`, `dp_bahan_limbah` | `/printing/cetak/detail/{id}` | Alokasi, jalur Internal/Mitra, progres, pemakaian bahan, sisa/limbah |
| Pengambilan Barang | `dp_pengambilan`, `dp_nota_isi` | `/printing/pengambilan` | Antrean serah-terima lintas nota (opsional) |

### Persediaan

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Jenis Bahan | `dp_bahan_jenis` | `/printing/bahan-jenis` | Kelola karakter bahan/material |
| Bahan & Material | `dp_bahan`, `dp_bahan_jenis` | `/printing/bahan` | Kelola paket fisik bahan/material |
| Order Bahan | `dp_bahan_order`, `supplier` | `/printing/bahan-order` | Daftar order bahan |
| Detail Order (non-menu) | `dp_bahan_order`, `dp_bahan_order_isi` | `/printing/bahan-order/detail/{id}` | Rincian order dan penerimaan stok |
| Stok Bahan | `dp_bahan_stok`, `dp_bahan` | `/printing/bahan-stok` | Stok fisik bahan cetak |
| Stok Material | `dp_material_stok`, `dp_bahan_jenis` | `/printing/material-stok` | Stok material agregat |
| Sisa Bahan | `dp_bahan_sisa` | `/printing/bahan-sisa` | Telusuri sisa yang masih layak pakai |
| Limbah Bahan | `dp_bahan_limbah` | `/printing/bahan-limbah` | Limbah dan penyebabnya |

### Master Data

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Produk | `dp_produk`, `dp_bahan_jenis`, `dp_harga_tipe` | `/printing/produk` | Kelola produk Cetak/Jasa + atribut + harga |
| Mesin/Peralatan | `mesin` (shared, filter `divisi=1`) | `/printing/mesin` | Kelola mesin produksi printing |
| Finishing | `dp_finishing` | `/printing/finishing` | Opsi finishing |
| Harga Khusus | `dp_harga_khusus`, `dp_produk`, `konsumen` | `/printing/harga-khusus` | Aturan harga khusus per konsumen |

## Billboard (`billboard/*`, prefix `bb_`)

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Sewa Reklame | `bb_sewa` | `/billboard/sewa` | Kelola kontrak sewa reklame |
| Lokasi | `bb_lokasi` | `/billboard/lokasi` | Kelola titik/lokasi reklame |
| Tagihan | `bb_tagihan` | `/billboard/tagihan` | Tagihan sewa berkala |

## Admin (`admin/*`, prefix `adm_`) — draf historis

Rincian tabel/menu di bawah belum final; arah Admin Umum/Utama, Advertising dan Printing serta master bersama mengikuti [03 Admin](./03-skema-db-admin.md). Audit Aplikasi Admin.xlsm dan persetujuan skema diperlukan sebelum implementasi; tidak mengubah menu Penawaran Printing saat ini.

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Keuangan | `adm_kas`, `adm_penerimaan`, `adm_pengeluaran` | `/admin/keuangan` | Kas lintas divisi, penerimaan, pengeluaran |
| Laporan Keuangan | `adm_laporan` | `/admin/laporan-keuangan` | Laporan keuangan lintas divisi |

## Advertising (`advertising/*`, prefix `adv_`) — konsep

| Menu/halaman | Tabel/Domain | URL | Fitur |
|---|---|---|---|
| Produk | `adv_produk` | `/advertising/produk` | Katalog produk advertising |
| Bahan | `adv_bahan` | `/advertising/bahan` | Bahan/material advertising |
| Order | `adv_order` | `/advertising/order` | Order pekerjaan advertising |

## Navigasi inti

```text
/printing/nota
  -> /printing/nota/detail/{id}
       -> kelola pesanan dan pembayaran
       -> lihat progres pekerjaan
       -> catat pengambilan item yang siap

/printing/cetak
  -> pilih item/kuantitas dari satu atau beberapa nota
  -> /printing/cetak/detail/{id}
       -> proses internal atau Mitra
       -> catat hasil dan pemakaian persediaan

/printing/nota/bayar
  -> telusuri pembayaran lintas nota
  -> /printing/nota/detail/{id}
```

## Perkiraan penggunaan per role

| Role konseptual | Area utama |
|---|---|
| CS/Kasir | Nota, detail nota, konsumen, produk; pembayaran dari detail nota |
| Penjadwal/Kepala Produksi | Data cetak, alokasi pekerjaan, mesin/Mitra |
| Operator | Detail batch, hasil, pemakaian bahan, sisa/limbah |
| Petugas Mitra/Procurement | Data Mitra, progres Mitra, penerimaan hasil |
| Petugas Counter | Detail nota dan pengambilan |
| Keuangan/Admin | Keuangan lintas divisi, laporan, penutupan kas |
| Pengelola Master | Produk, harga, bahan, mesin, supplier, Mitra |

Ini bukan keputusan permission; satu akun dapat memegang beberapa tanggung
jawab. Hak akses per divisi ditetapkan pada dokumen backend/skema.

## Kebutuhan UI Printing terbaru

Nota tanpa Draft; input dinamis dan harga readonly (A–C). Pengambilan manual/SPB dengan pilihan semua barang tersisa siap (F). Laporan per shift: Nota, Nama, Metode, Status snapshot, Pemasukan, Pengeluaran, Keterangan Bayar ke-n; filter metode/status, pengeluaran historis saja. Form penerimaan nominal otomatis, input aktual dan alasan hanya saat selisih (G). Route baru belum dikunci.


Refund sebelum setor: konfirmasi pengembalian aktual pada alur edit nota, tanpa menu refund terpisah. Setelah setor, arahkan H11/Admin Keuangan; laporan CS lama tetap. Tampilkan penerimaan bruto, rincian refund terkait dari query terpisah dan rekap net, tanpa kolom refund fisik pada tabel laporan. CRUD produksi/persediaan/Billboard/Advertising menunggu laporan Printing stabil; menu yang belum siap jangan diaktifkan. Tabel adm_* belum dibuat.

### Prioritas frontend setelah evaluasi 9B

Fokus nota Digital Printing: master minimum, daftar/pencarian/filter/riwayat nota, input dan detail, pembayaran, print-out nota dan statistik yang dibutuhkan sebagai pengganti Excel VBA. Audit referensi aktual untuk memastikan keluaran dan statistik yang diperlukan. Menu diaktifkan ketika route tersedia; wewenang per jabatan menunggu meeting sesuai [05](./05-keputusan-terkonfirmasi.md), tanpa membuka akses publik.
