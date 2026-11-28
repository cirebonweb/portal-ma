# Audit Sebelum Rancangan Database

> **Arsip audit yang sudah selesai.** Pertanyaan dan usulan di bawah adalah
> catatan historis, bukan daftar pekerjaan atau spesifikasi aktif. Aturan bisnis
> yang berlaku ada di [Log Keputusan](./05-keputusan-terkonfirmasi.md) dan
> [Ringkasan Alur Final](./08-ringkasan-alur-final.md); struktur database ada
> di `app/Database/Migrations/` dan trigger di `sql/trg_*.sql`.

> **Cakupan minimum & fokus (baca dulu).** Konsep **tidak** belum selesai: aturan
> yang berlaku sudah difinalkan pada `05` (K-nn) dan `08`. Yang masih tampak
> sebagai "pertanyaan" di bawah adalah riwayat proses, bukan pekerjaan tersisa.
>
> Fokus pengerjaan adalah **alur nota** lebih dulu, karena inilah target migrasi
> dari `.mde` (produk → bahan → nota → laporan). **Data Cetak** dan
> **Order/Stok Bahan** adalah fitur baru: strukturnya tetap dirancang di skema
> agar tidak perlu rombak database/alur nanti, tetapi **tidak** memblokir
> penyelesaian alur nota. Jangan loncat ke fitur baru/divisi lain sebelum alur
> nota (produk, bahan, nota, laporan) selesai.

## Pertanyaan yang masih terbuka (dijelaskan + contoh)

Hanya bagian ini yang benar-benar **belum diputuskan**. Sisanya di bawah adalah
arsip; aturan final ada di `05` (K-nn). Status: **Terbuka** = perlu keputusan;
**Sebagian** = sebagian sudah diputuskan.

### A. Alur nota (prioritas, target migrasi `.mde`)

1. **Quotation (penawaran) — Terbuka.**
   Apakah perlu fitur/riwayat penawaran di aplikasi, atau kesepakatan sebelum
   nota sepenuhnya di luar sistem?
   *Contoh:* CS menawarkan "Kartu nama 1.000 pcs = Rp500.000" via WhatsApp,
   konsumen belum setuju. Apakah penawaran ini disimpan sebagai draft di
   aplikasi, atau cukup di luar lalu baru dibuat nota saat disetujui?

2. **Data desain — Terbuka.**
   Seberapa detail desain dicatat?
   *Contoh:* desain final `logo-ayani.ai` + link Google Drive + tanggal
   konsumen menyetujui. Apakah semua (file/link, versi, bukti, waktu) disimpan,
   atau cukup satu status "Desain Disetujui"?

3. **Edit nota setelah dibuat — Terbuka.**
   Nota boleh diubah sampai tahap mana?
   *Contoh:* nota sudah dibuat, konsumen menambah 1 item. Boleh diedit sebelum
   SPK dibuat? Setelah SPK dibuat? Setelah produksi mulai? Setelah barang
   diserahkan? (masing-masing perlu batas jelas).

4. **Kewenangan Nota Batal + nota yang sudah punya SPK — Sebagian.**
   Siapa yang boleh membatalkan, dan bagaimana bila nota sudah dibuat SPK?
   *Contoh:* nota duplikat sudah dibuat SPK (belum diproduksi). Boleh dibatalkan?
   Siapa yang berwenang (CS/admin)? (Nota berpembayaran tidak bisa batal — sudah
   diputuskan.)

5. **Status lifecycle nota — Sebagian.**
   Apakah nota butuh status "siklus hidup" sendiri (mis. Draft/Final/Batal)
   terpisah dari status pembayaran & status barang?
   *Contoh:* `status_nota` (0 Belum Bayar…3 Batal) + `status_barang` sudah ada;
   apakah perlu tambahan status "Draf vs Final" atau cukup keduanya?

### B. Harga & margin

6. **Estimasi HPP vs aktual — Terbuka.**
   Apakah sistem menampilkan estimasi HPP saat penjualan dan HPP aktual setelah
   produksi?
   *Contoh:* produk Flexy 2×1 m, HPP bahan Rp30.000, jual Rp50.000. Apakah CS
   melihat margin saat membuat nota, atau hanya nilai jual?

7. **Biaya mitra aktual & margin — Terbuka.**
   Bila pekerjaan dialihkan ke Mitra, bagaimana biaya aktual & margin ditampilkan?
   *Contoh:* rencana internal (HPP Rp30.000) berubah ke Mitra (biaya Rp45.000).
   Siapa yang menyetujui, dan bagaimana margin nota ikut berubah?

### C. Sudah diputuskan (tidak perlu ditanya)

- Kategori produk Cetak/Jasa (`K-13`), wajib pilih produk master (`K-94`).
- Harga snapshot di baris nota (`K-09`), harga bertingkat ambil terendah
  (`K-30`/`K-31`), diskon 2 kolom persen+nominal (`K-95`).
- Pembayaran bebas jumlah (`K-24`), metode Tunai/Transfer/QRIS (`K-25`).
- Nota Batal pertahankan nomor/tanggal/konsumen (`K-12`/`K-22`).
- SPK = nota, 1:1 (`K-44`); file cetak boleh gabung lintas nota (`K-46`/`K-77`).
- Pengambilan status 0/1/2 + keterangan (`K-23`/`K-41`).
- Header laporan harian via trigger (`K-27`).

### D. Fitur baru (tidak memblokir alur nota)

- **Data Cetak** dan **Order/Stok Bahan** adalah fitur baru. Aturannya sudah
  diputuskan pada `K-64`–`K-92` dan skemanya dirancang agar tidak rombak nanti,
  tetapi **tidak** perlu diselesaikan untuk menuntaskan alur nota.

## Kriteria mulai merancang database

**Kriteria ini sudah terpenuhi.** Rincian tiap butir ada pada
[Log Keputusan Terkonfirmasi](./05-keputusan-terkonfirmasi.md) dan
[Ringkasan Alur Final](./08-ringkasan-alur-final.md).

Rancangan skema dapat dimulai saat:

- [x] istilah Pesanan, Pekerjaan/Batch, Hasil, Siap Diserahkan, Pengambilan,
  Pemakaian, Sisa, Limbah, Pembayaran, dan Koreksi memiliki makna
  konsisten - lihat [Ringkasan Alur Final](./08-ringkasan-alur-final.md).
- [x] lifecycle normal dan jalur pengecualian utama sudah digambar dari awal
  sampai selesai - status produksi pada `K-78`, jalur item pada`K-79`/`K-80`,
  cetak ulang pada `K-87`.
- [x] perilaku kuantitas parsial dan batas validasinya dipahami - hanya
  kuantitas pesanan dan kuantitas dialokasikan yang wajib dicatat (`K-77`).
- [x] pemicu setiap perubahan stok/uang sudah jelas - `is_cetak` sebagai
  penanda satu arah (`K-65`, `K-88`) dan trigger laporan harian (`K-27`).
- [x] aktor yang boleh melakukan setiap aksi sudah dipetakan - lihat
  [Perkiraan penggunaan per role](./01-konsep-frontend.md) beserta `K-42`,
  `K-97`, dan `K-99` (CodeIgniter Shield).
- [x] daftar status dan kejadian yang harus punya jejak audit sudah
  ditetapkan - `K-23`, `K-86`, `K-91`.
- [x] simulasi Ahmad dan Budi dapat dijalankan end-to-end - lihat
  [Ringkasan Alur Final](./08-ringkasan-alur-final.md).

## Urutan audit dan daftar keputusan

### 1. Produk, variasi, dan satuan

- Apakah jenis katalog cukup Cetak dan Jasa?
- Apakah jasa dapat menghasilkan barang fisik, atau selalu non-pengambilan?
- Bagaimana produk dengan ukuran, warna, bahan, finishing, atau metode berbeda
  direpresentasikan di layar transaksi?
- Apakah opsi teknis adalah variasi produk tersimpan atau pilihan per item
  nota?
- Apa satuan kuantitas pesanan, misalnya pcs, box, meter persegi, set, atau
  jasa? Dapatkah satu pesanan mempunyai pecahan?
- Apakah satu produk dapat memakai lebih dari satu bahan/material atau
  mempunyai beberapa langkah produksi?

**Hasil yang harus disepakati:** jenis/variasi yang terlihat ke CS dan
satuan transaksi yang konsisten dari pesanan hingga serah-terima.

### 2. POS dan lifecycle pesanan

**Alur lapangan yang disepakati**

- Sebelum nota dicatat, CS telah menyepakati harga, waktu produksi, dan
  ketentuan lain dengan konsumen.
- Bila pesanan memerlukan desain, user desain membuat atau memeriksa desain
  terlebih dahulu dan konsumen menyetujuinya sebelum CS membuat nota.
- Saat CS membuat nota, pesanan langsung resmi dan nomor nota langsung
  diterbitkan. Draft/Quotation sebelum nomor nota bukan tahap transaksi yang
  perlu dicatat sebagai nota di aplikasi.
- Saat membuat nota, CS memilih apakah belum ada pembayaran, menerima
  pembayaran muka (DP), atau menerima pembayaran lunas. Nilai pembayaran
  tetap perlu dicatat sebagai transaksi pembayaran.
- Setelah nota dibuat, CS atau user desain membuat SPK untuk diserahkan kepada
  operator mesin.
- CS dan operator mengetahui apakah pekerjaan dilakukan Internal atau
  dialihkan ke Mitra. Pihak yang mengatur pekerjaan Mitra dapat berupa CS
  yang mengirim file melalui email/WhatsApp atau kepala produksi yang datang
  ke Mitra tersebut.
- Setelah produksi, operator menyerahkan hasil bersama SPK kembali kepada CS.
  Hasil kemudian ditandai siap/belum diambil sampai konsumen melakukan
  pengambilan.
- Istilah **Hapus Nota** diganti **Nota Batal**. Yang dipertahankan adalah
  nomor nota, tanggal, dan konsumen, sedangkan baris pesanannya dilepas; alasan
  batal disimpan pada kolom keterangan baru di header nota. Nota yang sudah
  memiliki pembayaran tidak dibatalkan.
  Tidak ada alur pengembalian dana dalam proses bisnis yang dijelaskan saat ini.

**Hal yang masih perlu diputuskan**

- Apakah tahap quotation tetap memerlukan fitur/riwayat dalam aplikasi, atau
  kesepakatan sebelum nota sepenuhnya dilakukan di luar aplikasi?
- Data desain apa yang perlu dicatat: file/link, versi, bukti persetujuan,
  waktu, atau hanya status desain disetujui?
- Apakah nota dapat diubah setelah dibuat? Jika ya, perubahan apa yang
  diperbolehkan sebelum dan sesudah SPK dibuat, pekerjaan dialokasikan,
  produksi dimulai, atau barang diserahkan?
- Apakah SPK diterbitkan satu per nota atau dapat mewakili batch produksi
  gabungan beberapa nota? Bagaimana SPK nota dihubungkan ke batch gabungan?
- Untuk duplikasi nota, siapa boleh mengubahnya menjadi Hapus Nota, apakah
  alasan wajib dicatat, dan bagaimana jika nota duplikat sudah memiliki
  pembayaran atau SPK?~~ Sudah diputuskan bahwa nota dengan pembayaran tidak
  dapat dibatalkan (lihat
  [Log Keputusan](./05-keputusan-terkonfirmasi.md)); yang masih terbuka adalah
  siapa yang berwenang membatalkan dan perlakuan bila nota sudah memiliki SPK.
- Apa status lifecycle nota yang dibutuhkan, terpisah dari status produksi,
  kesiapan barang, pembayaran, dan pengambilan?

**Hasil yang harus disepakati:** state pesanan dan matriks perubahan data
sejak nota resmi dibuat sampai ditutup, termasuk perubahan, pembatalan, dan
penanganan duplikasi.

### 3. Harga, estimasi biaya, dan margin

- Bagaimana harga jual dihitung untuk luas, kuantitas, ukuran tetap, box,
  finishing, jasa, atau kombinasi?
- Kapan harga dikunci pada transaksi? Apakah perubahan harga master hanya
  memengaruhi transaksi baru?
- Bagaimana diskon, biaya desain, pemasangan, kirim, dan biaya tambahan
  diberikan/dicatat?
- Apakah sistem menampilkan estimasi HPP saat penjualan, HPP aktual setelah
  pekerjaan internal, dan biaya mitra aktual?
- Jika pekerjaan dialihkan dari internal ke mitra setelah nota dibuat,
  siapa menyetujui perubahan biaya dan bagaimana margin ditampilkan?

> Sebagian sudah diputuskan: harga jual disimpan sebagai snapshot pada baris
> pesanan; harga minimum hanya berlaku untuk produk perkalian luas; dan harga
> dipilih bertingkat (produk default, diskon produk, tipe/grup konsumen, harga
> khusus konsumen) dengan aturan **ambil yang terendah**
> ([Log Keputusan](./05-keputusan-terkonfirmasi.md)). Estimasi-versus-aktual
> biaya produksi masih terbuka.

**Hasil yang harus disepakati:** komponen harga transaksi dan aturan
estimasi-versus-aktual untuk biaya produksi.

### 4. Perencanaan dan pekerjaan produksi

- Bagaimana SPK yang dibuat CS/desain menjadi antrean kerja operator?
- Apakah pekerjaan mitra dicatat sebagai pekerjaan produksi yang sama dengan
  jalur berbeda, atau mempunyai langkah pemesanan/pengiriman/penerimaan
  tersendiri?
- Apa yang dimaksud satu batch/file cetak? Kapan item dari beberapa nota boleh
  digabung (mesin, bahan, lebar, warna, finishing, deadline, mitra)?
- Apakah satu batch hanya memakai satu mesin/mitra dan satu jenis jalur?
- Bagaimana satu item dibagi ke beberapa batch atau dibagi internal/mitra?
- Apakah kuantitas Draft sudah dialokasikan, atau baru dialokasikan setelah
  Antrian?
- Status mana yang berlaku di batch dan mana yang memerlukan status per
  alokasi/item?
- Bagaimana pending, pembatalan, pemindahan kuantitas, cetak ulang, hasil
  parsial, kekurangan, cacat, dan kelebihan hasil dicatat?
- Apakah “pekerjaan mitra selesai” berbeda dari “hasil diterima dan lolos
  pemeriksaan”?

**Hasil yang harus disepakati:** lifecycle pekerjaan, aturan alokasi dan
penggabungan, serta definisi kuantitas dialokasikan/selesai/gagal.

### 5. Mitra dan pengerjaan Mitra

**Istilah sementara:** gunakan label **Mitra** pada antarmuka untuk
Mitra yang mengerjakan pesanan pelanggan. Istilah **Supplier** tetap
dipakai untuk pemasok bahan/material yang dibeli perusahaan. `Mitra` dapat
dipakai sebagai istilah teknis bila sesuai konvensi, tetapi pada UI berisiko
tertukar dengan pemasok barang.

**Hal yang masih perlu diputuskan**

- Apakah Mitra mempunyai master data sendiri atau berbagi identitas
  kontak dengan Supplier?
- Informasi apa yang diperlukan untuk Mitra (kontak, jenis layanan,
  tarif, termin, status aktif)?
- Bagaimana pengiriman pekerjaan, biaya aktual, progres, penerimaan, dan
  pemeriksaan dilakukan bila instruksi dapat dikirim CS melalui email/WhatsApp
  atau dibawa kepala produksi?
- Apakah Mitra dapat menerima sebagian kuantitas atau mengirim hasil
  parsial?
- Bagaimana stok internal dicatat jika bahan dibawa/dikirim ke Mitra?
- Siapa yang bertanggung jawab atas bahan, hasil cacat, cetak ulang, dan
  kekurangan hasil Mitra?

**Hasil yang harus disepakati:** tahapan mitra dan tanggung jawab biaya,
kuantitas, serta bahan.

### 6. Persediaan, pemakaian, sisa, dan limbah

- Objek apa yang menjadi stok: roll/paket, luas, pcs, atau agregat material?
- Apakah bahan perlu lot/barcode per roll dan lokasi penyimpanan?
- Apakah stok direservasi saat pekerjaan direncanakan atau baru dikurangi saat
  operator mencatat pemakaian aktual?
- Kapan event pemakaian diposting: mulai kerja, progres aktual, atau selesai?
- Bagaimana pemakaian satu pekerjaan yang menghasilkan banyak item dibagi ke
  item nota?
- Bagaimana sisa roll, potongan yang dapat dipakai ulang, bahan cacat, dan
  limbah diukur serta ditautkan ke sumber?
- Apakah material stoknya dikurangi saat dipakai untuk produksi, saat item
  selesai, atau melalui transaksi lain?
- Bagaimana koreksi stok, stock opname, retur ke supplier, kerusakan gudang,
  dan pembatalan pemakaian diaudit?
- Bagaimana mencegah stok negatif dan transaksi stok yang sama diposting dua
  kali?

> Catatan konteks: persediaan adalah fitur tambahan tanpa database lama,
> sehingga konsepnya bebas dirancang dengan prinsip praktis
> ([Migrasi Excel/.mde](./06-migrasi-excel-mde.md)).

**Hasil yang harus disepakati:** jenis transaksi yang menambah/mengurangi
stok, satuan, waktu posting, dan prosedur koreksi.

### 7. Pemeriksaan, hasil siap, dan pengambilan

- Apa syarat kuantitas dianggap siap diserahkan untuk produksi internal dan
  mitra?
- Bagaimana barang gagal QC, perbaikan, cetak ulang, atau hasil kurang
  memengaruhi kuantitas siap?
- Apakah barang dapat diambil sebagian sebelum seluruh item di nota selesai?
- Apakah satu serah-terima dapat memuat banyak nota atau hanya satu nota?
- Informasi apa yang perlu pada bukti serah-terima (waktu, petugas, penerima,
  tanda tangan/foto, catatan)?
- Bagaimana salah input/retur setelah barang diserahkan ditangani?
- Apakah perlu daftar antrean pengambilan lintas nota selain detail nota?

> Sudah diputuskan: kekurangan/keterlambatan hasil mitra tidak dicatat aplikasi,
> dan pengambilan memakai status (`0 Belum Diambil`, `1 Sudah Diambil`,
> `2 Diambil Sebagian`) ditambah keterangan, tanpa mencatat jumlah per transaksi
> ([Log Keputusan](./05-keputusan-terkonfirmasi.md)). Yang masih terbuka adalah
> penempatan status produksi per item pada `nota_isi`, lihat usulannya pada log
> keputusan.

**Hasil yang harus disepakati:** aturan readiness dan lifecycle pengambilan
parsial yang dapat direkonsiliasi.

### 8. Pembayaran dan keuangan

- Nota dapat dibuat tanpa pembayaran, dengan pembayaran muka (DP), atau
  langsung lunas sesuai keputusan CS.
- Belum ada proses pengembalian dana dalam alur lapangan yang dijelaskan.
- Apakah pembayaran tambahan setelah DP, kelebihan bayar, pembatalan,
  piutang, dan pembayaran gabungan didukung?
- Apakah satu pembayaran hanya terkait satu nota?
- Bagaimana tunai, transfer, biaya administrasi, bukti transfer, dan
  verifikasi bank ditangani?
- Apa yang termasuk Laporan Harian: penerimaan, pembayaran mitra,
  pengeluaran kas, koreksi, atau semuanya?
- Bagaimana pergantian hari, tutup kas, selisih kas, dan transaksi backdate
  ditangani?
- Siapa yang dapat mengubah/menghapus pembayaran setelah direkonsiliasi?
- Apakah riwayat pembayaran adalah daftar transaksi sumber, sedangkan log
  audit perubahan merupakan kebutuhan terpisah?

> Sudah diputuskan: tidak ada pengembalian dana; pembayaran tidak dibatasi
> jumlahnya; metode bayar `0 Tunai`, `1 Transfer`, `2 QRIS`; header laporan
> harian dihitung trigger dari baris; dan laporan harian baru hanya memuat
> pendapatan penjualan karena pengeluaran berpindah ke area keuangan, meskipun
> kolom pengeluaran tetap dipertahankan
> ([Log Keputusan](./05-keputusan-terkonfirmasi.md)).

**Hasil yang harus disepakati:** lifecycle uang dan aturan rekonsiliasi antara
nota, pembayaran, kas, mitra, dan laporan.

### 9. Peran, otorisasi, dan jejak audit

- Siapa membuat/mengonfirmasi nota dan menyetujui diskon?
- Siapa menentukan atau mengubah jalur internal/mitra?
- Siapa mengubah status pekerjaan, mencatat pemakaian, menerima hasil mitra,
  dan memposting stok?
- Siapa menyerahkan barang serta mengoreksi pengambilan?
- Siapa boleh membatalkan, mengembalikan uang, memperbaiki stok, atau mengubah
  data historis?
- Perubahan apa yang harus menyimpan pelaku, waktu, alasan, nilai sebelum dan
  sesudah?

**Hasil yang harus disepakati:** matriks peran-aksi dan daftar event yang
wajib dapat diaudit.

### 10. Laporan dan indikator operasional

- Apa definisi penjualan, omset, pembayaran diterima, piutang, dan margin?
- Apakah tanggal laporan berdasarkan waktu nota, pembayaran, produksi, atau
  pengambilan?
- Laporan apa yang diperlukan CS, produksi, gudang, counter, dan keuangan?
- Apakah diperlukan laporan pekerjaan terlambat, kuantitas belum dialokasikan,
  hasil siap belum diambil, pemakaian bahan, sisa, limbah, dan biaya mitra?
- Data historis mana yang harus tersedia untuk ekspor dan audit?

**Hasil yang harus disepakati:** metrik, filter, periodisasi, dan role yang
dapat mengakses masing-masing laporan.

## Status gerbang rancangan database

Gerbang audit ini **sudah dilewati**: keputusan bisnis dicatat pada
[Log Keputusan](./05-keputusan-terkonfirmasi.md), struktur database
diimplementasikan pada `app/Database/Migrations/`, dan trigger berada di
`sql/trg_*.sql`. Daftar pertanyaan dan kriteria di atas adalah arsip proses
perancangan, bukan pekerjaan yang masih menunggu sebelum migration dibuat.
