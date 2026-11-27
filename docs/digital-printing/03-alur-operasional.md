# Alur Operasional

> Dokumen konsep untuk mengaudit hubungan Penjualan/POS, Produksi,
> Persediaan, Pemenuhan Pesanan, dan Keuangan. Simulasi bukan data produksi
> dan belum menentukan struktur tabel final.

## Prinsip alur

- Produk dibedakan sebagai **Cetak** atau **Jasa**. Internal/Vendor adalah
  jalur pengerjaan aktual, bukan tipe produk.
- Sebelum CS membuat nota, kesepakatan dengan konsumen sudah dilakukan;
  desain yang diperlukan sudah dibuat/diperiksa dan disetujui konsumen.
- Nota yang dibuat CS langsung resmi dan langsung memiliki nomor nota.
- Pembayaran saat membuat nota dapat belum ada, berupa DP, atau lunas.
- Satu rincian pesanan menyatakan jumlah yang dijual ke konsumen.
- Jumlah satu rincian pesanan dapat dibagi ke beberapa pekerjaan; satu
  pekerjaan/file dapat menggabungkan rincian dari beberapa nota.
- Setelah nota dibuat, CS atau user desain membuat SPK untuk operator.
- Setelah pekerjaan selesai, operator mengembalikan hasil dan SPK kepada CS;
  CS menandai barang siap/belum diambil dan menyerahkan barang kepada
  konsumen ketika diambil.
- Catat kuantitas pesanan, kuantitas dialokasikan, hasil selesai, dan
  kuantitas diserahkan secara terpisah.
- Jasa tidak masuk pekerjaan cetak atau pengambilan barang kecuali nanti
  disepakati bahwa suatu jenis jasa menghasilkan barang fisik yang diserahkan.
- Produksi Vendor tidak memotong stok internal secara otomatis.
- Pengambilan barang tidak mengubah stok bahan; stok bahan berubah ketika
  bahan/material diterima atau benar-benar dipakai.

## Alur CS dan desain sebelum nota

```text
Konsumen meminta cetak
  -> CS menanyakan spesifikasi, ukuran, finishing, biaya tambahan, dan waktu
  -> user desain membuat atau memeriksa desain bila dibutuhkan
  -> konsumen menyetujui desain dan kesepakatan transaksi
  -> CS membuat nota resmi dan nomor nota diterbitkan
  -> CS mencatat pembayaran: belum bayar, DP, atau lunas
  -> CS/user desain membuat SPK dan menyerahkannya kepada operator
```

Quotation/kesepakatan harga dan waktu terjadi sebelum pencatatan nota menurut
alur lapangan saat ini. Apakah quotation atau persetujuan desain perlu dicatat
sebagai fitur di aplikasi masih perlu diputuskan.

### Ahmad — Nota 12345

| Item | Spesifikasi | Jumlah dipesan | Rencana |
|---|---|---:|---|
| Spanduk Flexy 280 | 2 × 1 m, outdoor | 10 pcs | 6 internal, 4 vendor |
| Kartu nama | Copy Colour A3+ | 3 box | Cetak |
| Jasa desain | — | sesuai satuan jasa | Jasa |
| Jasa pemasangan spanduk | — | sesuai satuan jasa | Jasa |

### Budi — Nota 12346

| Item | Spesifikasi | Jumlah dipesan | Rencana |
|---|---|---:|---|
| Spanduk Flexy 280 | 3 × 1 m, outdoor | 5 pcs | Dibagi ke pekerjaan 2 pcs dan 3 pcs |
| Stiker | 3 × 2 m, indoor | 1 pcs | Cetak |
| Mug | Press mug | 10 pcs | Jalur/alat perlu ditetapkan |
| Kaos | Sablon kaos | 5 pcs | Jalur/metode perlu ditetapkan |

Pembagian internal/vendor diketahui CS dan operator. Tindakan mengirim file
ke pihak luar dapat dilakukan CS melalui email/WhatsApp atau kepala produksi
dapat datang langsung; cara komunikasi dapat berbeda, tetapi status pekerjaan
dan hasilnya tetap perlu terlihat pada alur aplikasi.

## Diagram hubungan proses

```text
Master produk dan teknis
        │
        v
Konsumen -> Nota -> Rincian pesanan Cetak/Jasa -> Pembayaran
                    │
                    ├── Jasa -> penyelesaian layanan
                    │
                    └── Cetak -> alokasi kuantitas
                                  │
                    ┌─────────────┴─────────────┐
                    v                           v
              Pekerjaan Internal          Pekerjaan Vendor
              pilih mesin/alat             pilih vendor
              catat hasil                   catat progres/penerimaan
              catat bahan aktual            stok internal tak berubah*
              hasilkan sisa/limbah
                    └─────────────┬─────────────┘
                                  v
                   Hasil + SPK kembali kepada CS
                                  │
                                  v
                        Kuantitas siap diserahkan
                                  │
                                  v
                  Satu/beberapa transaksi pengambilan
                                  │
                                  v
                     Sisa item siap dan keuangan
```

`*` Pengecualian: apabila bahan milik usaha diserahkan kepada vendor, aliran
keluar bahan tersebut harus dicatat eksplisit dan hasil/sisanya
dipertanggungjawabkan.

## Contoh alokasi pekerjaan

| Pekerjaan/file | Jalur dan alat | Alokasi item |
|---|---|---|
| Cetak 001 | Internal, mesin outdoor | Ahmad: spanduk 6 pcs; Budi: spanduk 2 pcs |
| Cetak 002 | Internal, mesin outdoor | Budi: spanduk 3 pcs |
| Cetak 003 | Internal, mesin indoor | Budi: stiker 1 pcs |
| Pekerjaan vendor | Vendor yang dipilih | Ahmad: sisa spanduk 4 pcs |
| Pekerjaan mug | Belum diputuskan | Budi: mug 10 pcs |
| Pekerjaan kaos | Belum diputuskan | Budi: kaos 5 pcs |

Pekerjaan 001 memperlihatkan penggabungan dua nota. Spanduk Ahmad
memperlihatkan pembagian satu rincian pesanan ke pekerjaan internal dan vendor.
Pekerjaan vendor dapat digabung dengan pesanan lain jika vendor dan kebutuhan
kerja sesuai.

## SPK dan perpindahan tanggung jawab

Setelah nota resmi dibuat, CS atau user desain membuat **SPK (Surat Perintah
Kerja)** dan menyerahkannya kepada operator mesin. SPK menjadi dokumen kerja
yang ikut kembali bersama hasil produksi kepada CS. Alur ini menunjukkan
perpindahan tanggung jawab dari CS/desain ke operator dan kembali ke CS.

Masih perlu diputuskan apakah satu SPK selalu mewakili satu nota, atau apakah
SPK merupakan dokumen batch yang dapat menggabungkan sebagian item dari
beberapa nota. Jika satu SPK per nota sementara satu batch/file produksi
menggabungkan nota, hubungan antara SPK dan batch harus tetap dapat ditelusuri
tanpa mengubah kuantitas pesanan atau membuat salinan yang rancu.

## Pembayaran saat pembuatan nota

CS dapat menyimpan nota:

- tanpa pembayaran awal;
- dengan pembayaran muka (DP);
- dengan pembayaran lunas.

Pilihan tersebut menjelaskan kondisi pembayaran awal saat pencatatan nota;
transaksi pembayaran tetap perlu ditampilkan dan direkonsiliasi secara
terpisah. Nota dengan DP dapat memiliki pembayaran lanjutan. Aturan lain
seperti metode bayar, bukti transfer, kelebihan bayar, dan koreksi pembayaran
masih perlu diaudit.

## Status pekerjaan dan hasil

Status batch sementara untuk diskusi:

| Nilai konsep | Status | Pertanyaan terkait |
|---:|---|---|
| 0 | Draft | Apakah item yang ada di Draft sudah dianggap dialokasikan? |
| 1 | Antrian | Kapan pekerjaan resmi masuk antrean? |
| 2 | Pending | Siapa yang dapat menunda dan apa alasan wajibnya? |
| 3 | Proses | Bagaimana mencatat hasil parsial dan pemakaian aktual? |
| 4 | Selesai | Kapan hasil internal/vendor dinyatakan siap diserahkan? |
| 5 | Batal | Bagaimana melepaskan alokasi dan mengoreksi bahan yang sudah dipakai? |

Status ini konsep awal dan belum menjadi daftar status final. Karena pekerjaan
dapat mempunyai hasil parsial, status batch saja mungkin tidak menjelaskan
berapa unit yang selesai, rusak, atau masih kurang. Tentukan kebutuhan hasil
kuantitatif sebelum database dirancang.

## Penggunaan stok pada alur

### Stok bertambah

```text
Order bahan/material
  -> barang diterima dan diverifikasi
  -> penerimaan diposting
  -> stok bertambah
```

Perlu diputuskan apakah penerimaan parsial didukung, kapan order dikunci,
bagaimana penolakan barang, dan apakah stok dapat diedit langsung atau hanya
melalui transaksi penerimaan/koreksi.

### Stok berkurang pada produksi internal

```text
Pekerjaan Internal
  -> operator pilih bahan/roll/sisa yang digunakan
  -> catat ukuran dan kuantitas aktual
  -> stok sumber berkurang
  -> catat sisa layak pakai dan limbah
```

Pemakaian harus ditautkan ke pekerjaan dan item sumber agar stok, sisa, dan
limbah dapat ditelusuri. Pengurangan berdasarkan rencana, saat mulai, saat
selesai, atau input aktual operator masih harus dipilih. Pembatalan/cetak
ulang tidak boleh membuat mutasi ganda atau menghapus jejak koreksi.

### Jalur Vendor

```text
Pekerjaan Mitra Produksi dibuat
  -> vendor dan kuantitas dialokasikan
  -> progres pihak luar dipantau
  -> hasil diterima/diperiksa
  -> kuantitas lolos menjadi siap diserahkan
```

Jika vendor menggunakan bahan milik usaha, perlu transaksi pengiriman bahan
dan pencatatan pengembalian/sisa yang terpisah dari stok pemakaian internal.
Istilah UI yang disarankan adalah **Mitra Produksi** untuk membedakan pihak
yang mengerjakan pesanan konsumen dari **Supplier** yang memasok bahan.
Status pihak luar menyelesaikan pekerjaan dan hasil diterima serta lolos
pemeriksaan mungkin merupakan kejadian berbeda.

## Produksi selesai dan serah-terima internal

Setelah produksi, operator membawa/mengembalikan hasil beserta SPK kepada CS.
Pada titik ini CS mengetahui barang telah kembali dan dapat menentukan
kuantitas yang siap diambil atau masih belum siap. Catatan lapangan menyebut
status barang diambil/belum diambil, tetapi aturan hasil parsial perlu
memastikan jumlah yang selesai dan siap dapat dicatat per item—bukan hanya
satu status untuk seluruh nota.

## Pengambilan bertahap

Ahmad mengambil spanduk 6 pcs dan kartu nama 3 box pada Senin, 1 Januari,
kemudian mengambil sisa spanduk 4 pcs pada Rabu, 3 Januari. Budi mengambil
semua barang yang sudah siap pada Senin, 1 Januari.

Setiap serah-terima harus menjelaskan item dan jumlahnya. UI menunjukkan
kuantitas pesanan, kuantitas hasil siap, jumlah yang sudah diambil, serta
jumlah tersisa. Satu transaksi pengambilan dapat mencakup beberapa item dan
satu item dapat muncul pada beberapa transaksi pengambilan.

## Jalur uang

Pembayaran dapat terjadi sebelum atau sesudah barang siap; titik ini perlu
diputuskan sebagai aturan operasional, bukan ditentukan oleh status cetak.
Secara frontend, CRUD pembayaran dimulai dari detail nota; halaman riwayat
lintas nota hanya membantu pencarian dan navigasi.

Laporan harian harus merekonsiliasi penerimaan dengan pembayaran dan metode
bayar yang benar. Definisi waktu transaksi, penutupan kas, pembatalan,
kelebihan bayar, dan koreksi pembayaran masih menjadi topik audit. Pengembalian
dana tidak termasuk dalam alur operasional yang dijelaskan saat ini.
