# Audit Sebelum Rancangan Database

> Gunakan daftar ini sebagai urutan pembahasan. Jangan mengubahnya menjadi
> tabel atau migrasi sebelum keputusan yang memengaruhi data dan lifecycle
> disepakati. Kolom keputusan dapat diisi selama sesi audit.

## Kriteria mulai merancang database

Rancangan skema dapat dimulai saat:

- istilah Pesanan, Pekerjaan/Batch, Hasil, Siap Diserahkan, Pengambilan,
  Pemakaian, Sisa, Limbah, Pembayaran, dan Koreksi memiliki makna konsisten;
- lifecycle normal dan jalur pengecualian utama sudah digambar dari awal
  sampai selesai;
- perilaku kuantitas parsial dan batas validasinya dipahami;
- pemicu setiap perubahan stok/uang sudah jelas;
- aktor yang boleh melakukan setiap aksi sudah dipetakan;
- daftar status dan kejadian yang harus punya jejak audit sudah ditetapkan;
- simulasi Ahmad dan Budi dapat dijalankan end-to-end tanpa status/tabel yang
  memiliki dua arti.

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
- CS dan operator mengetahui apakah pekerjaan dilakukan internal atau
  dialihkan ke pihak luar. Pihak yang mengatur pekerjaan luar dapat berupa CS
  yang mengirim file melalui email/WhatsApp atau kepala produksi yang datang
  ke pihak tersebut.
- Setelah produksi, operator menyerahkan hasil bersama SPK kembali kepada CS.
  Hasil kemudian ditandai siap/belum diambil sampai konsumen melakukan
  pengambilan.
- Status Hapus Nota dipakai terutama untuk nota duplikat akibat kesalahan
  input. Tidak ada alur pengembalian dana dalam proses bisnis yang dijelaskan
  saat ini.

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
  pembayaran atau SPK?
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
  pekerjaan internal, dan biaya vendor aktual?
- Jika pekerjaan dialihkan dari internal ke vendor setelah nota dibuat,
  siapa menyetujui perubahan biaya dan bagaimana margin ditampilkan?

**Hasil yang harus disepakati:** komponen harga transaksi dan aturan
estimasi-versus-aktual untuk biaya produksi.

### 4. Perencanaan dan pekerjaan produksi

- Bagaimana SPK yang dibuat CS/desain menjadi antrean kerja operator?
- Apakah pekerjaan vendor dicatat sebagai pekerjaan produksi yang sama dengan
  jalur berbeda, atau mempunyai langkah pemesanan/pengiriman/penerimaan
  tersendiri?
- Apa yang dimaksud satu batch/file cetak? Kapan item dari beberapa nota boleh
  digabung (mesin, bahan, lebar, warna, finishing, deadline, vendor)?
- Apakah satu batch hanya memakai satu mesin/vendor dan satu jenis jalur?
- Bagaimana satu item dibagi ke beberapa batch atau dibagi internal/vendor?
- Apakah kuantitas Draft sudah dialokasikan, atau baru dialokasikan setelah
  Antrian?
- Status mana yang berlaku di batch dan mana yang memerlukan status per
  alokasi/item?
- Bagaimana pending, pembatalan, pemindahan kuantitas, cetak ulang, hasil
  parsial, kekurangan, cacat, dan kelebihan hasil dicatat?
- Apakah “pekerjaan vendor selesai” berbeda dari “hasil diterima dan lolos
  pemeriksaan”?

**Hasil yang harus disepakati:** lifecycle pekerjaan, aturan alokasi dan
penggabungan, serta definisi kuantitas dialokasikan/selesai/gagal.

### 5. Vendor dan pengerjaan pihak luar

**Istilah sementara:** gunakan label **Mitra Produksi** pada antarmuka untuk
pihak luar yang mengerjakan pesanan pelanggan. Istilah **Supplier** tetap
dipakai untuk pemasok bahan/material yang dibeli perusahaan. `Vendor` dapat
dipakai sebagai istilah teknis bila sesuai konvensi, tetapi pada UI berisiko
tertukar dengan pemasok barang.

**Hal yang masih perlu diputuskan**

- Apakah Mitra Produksi mempunyai master data sendiri atau berbagi identitas
  kontak dengan Supplier?
- Informasi apa yang diperlukan untuk Mitra Produksi (kontak, jenis layanan,
  tarif, termin, status aktif)?
- Bagaimana pengiriman pekerjaan, biaya aktual, progres, penerimaan, dan
  pemeriksaan dilakukan bila instruksi dapat dikirim CS melalui email/WhatsApp
  atau dibawa kepala produksi?
- Apakah Mitra Produksi dapat menerima sebagian kuantitas atau mengirim hasil
  parsial?
- Bagaimana stok internal dicatat jika bahan dibawa/dikirim ke Mitra Produksi?
- Siapa yang bertanggung jawab atas bahan, hasil cacat, cetak ulang, dan
  kekurangan hasil pihak luar?

**Hasil yang harus disepakati:** tahapan vendor dan tanggung jawab biaya,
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

**Hasil yang harus disepakati:** jenis transaksi yang menambah/mengurangi
stok, satuan, waktu posting, dan prosedur koreksi.

### 7. Pemeriksaan, hasil siap, dan pengambilan

- Apa syarat kuantitas dianggap siap diserahkan untuk produksi internal dan
  vendor?
- Bagaimana barang gagal QC, perbaikan, cetak ulang, atau hasil kurang
  memengaruhi kuantitas siap?
- Apakah barang dapat diambil sebagian sebelum seluruh item di nota selesai?
- Apakah satu serah-terima dapat memuat banyak nota atau hanya satu nota?
- Informasi apa yang perlu pada bukti serah-terima (waktu, petugas, penerima,
  tanda tangan/foto, catatan)?
- Bagaimana salah input/retur setelah barang diserahkan ditangani?
- Apakah perlu daftar antrean pengambilan lintas nota selain detail nota?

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
- Apa yang termasuk Laporan Harian: penerimaan, pembayaran vendor,
  pengeluaran kas, koreksi, atau semuanya?
- Bagaimana pergantian hari, tutup kas, selisih kas, dan transaksi backdate
  ditangani?
- Siapa yang dapat mengubah/menghapus pembayaran setelah direkonsiliasi?
- Apakah riwayat pembayaran adalah daftar transaksi sumber, sedangkan log
  audit perubahan merupakan kebutuhan terpisah?

**Hasil yang harus disepakati:** lifecycle uang dan aturan rekonsiliasi antara
nota, pembayaran, kas, vendor, dan laporan.

### 9. Peran, otorisasi, dan jejak audit

- Siapa membuat/mengonfirmasi nota dan menyetujui diskon?
- Siapa menentukan atau mengubah jalur internal/vendor?
- Siapa mengubah status pekerjaan, mencatat pemakaian, menerima hasil vendor,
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
  hasil siap belum diambil, pemakaian bahan, sisa, limbah, dan biaya vendor?
- Data historis mana yang harus tersedia untuk ekspor dan audit?

**Hasil yang harus disepakati:** metrik, filter, periodisasi, dan role yang
dapat mengakses masing-masing laporan.

## Skenario uji alur sebelum database

Setelah keputusan di atas dibahas, jalankan walkthrough tanpa merancang tabel
terlebih dahulu:

1. Ahmad membuat pesanan 10 spanduk, 3 box kartu nama, jasa desain, dan jasa
   pemasangan.
2. Bagi spanduk Ahmad menjadi 6 internal dan 4 vendor; catat kartu nama,
   biaya/hasil jasa, pembayaran, dan beberapa pengambilan.
3. Budi memesan spanduk 5 pcs, stiker, mug, dan kaos.
4. Gabungkan 6 pcs spanduk Ahmad dengan 2 pcs spanduk Budi dalam satu batch
   outdoor, lalu kerjakan sisa 3 pcs Budi pada batch lain.
5. Alihkan pekerjaan internal ke vendor karena mesin rusak setelah alokasi
   dibuat.
6. Selesaikan hasil secara parsial, catat cacat/cetak ulang, dan pastikan
   jumlah siap tidak melebihi hasil yang lolos.
7. Catat pemakaian roll, sisa yang dapat dipakai, dan limbah; gunakan sisa
   tersebut pada pekerjaan berikutnya.
8. Terima hasil vendor, serahkan sebagian kepada Ahmad, lalu sisanya pada
   transaksi pengambilan lain.
9. Batalkan pekerjaan setelah bahan dipakai dan lakukan koreksi tanpa
   kehilangan histori atau menggandakan pengurangan stok.
10. Rekonsiliasi pembayaran, pengembalian/koreksi yang relevan, dan laporan
    harian untuk periode yang sama.

Jika salah satu skenario tidak dapat dijelaskan dengan status, kuantitas,
aktor, dan event yang jelas, audit alur belum selesai dan skema database
sebaiknya belum dimulai.

## Gerbang mulai rancangan database

Sebelum mulai, isi dan setujui minimal:

- [ ] Glosarium istilah dan satuan.
- [ ] State diagram pesanan, batch internal, batch vendor, hasil, pengambilan,
  pembayaran, dan status stok.
- [ ] Diagram relasi bisnis/kuantitas: pesanan → alokasi → hasil → siap →
  diserahkan.
- [ ] Tabel pemicu stok masuk/keluar dan mekanisme koreksi.
- [ ] Matriks lifecycle yang menjelaskan kapan entitas terkunci atau dapat
  diubah.
- [ ] Matriks role dan aksi yang memerlukan persetujuan.
- [ ] Hasil walkthrough simulasi Ahmad/Budi serta skenario pengecualian.
- [ ] Daftar laporan dan kebutuhan audit yang dapat memengaruhi retensi data.

Database adalah konsekuensi model bisnis. Jika gerbang ini belum lolos,
lanjutkan audit proses dan frontend, bukan membuat migration dengan asumsi
sementara.
