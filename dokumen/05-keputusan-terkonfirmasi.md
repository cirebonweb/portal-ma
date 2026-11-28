# Log Keputusan Terkonfirmasi

> Dokumen ini mencatat aturan bisnis dan alasan keputusan. Struktur database
> ditentukan oleh `app/Database/Migrations/`, sedangkan logika trigger berada
> di `sql/trg_*.sql`. Dokumen konsep dan audit lama bukan spesifikasi aktif;
> lihat [indeks dokumentasi](./00-konsep-utama.md).

> **Pemetaan nama tabel (baseline → Portal MA).** Dokumen ini dipindahkan dari
> proyek `digital-printing`; nama tabel di dalamnya memakai bentuk baseline.
> Pada Portal MA, tabel printing memakai prefix `dp_` (lihat
> [Skema Printing](./03-skema-db-printing.md)):
>
> | Baseline | Portal MA |
> |---|---|
> | `produk`, `bahan`, `bahan_jenis`, `finishing` | `dp_produk`, `dp_bahan`, `dp_bahan_jenis`, `dp_finishing` |
> | `harga_tipe`, `harga_khusus` | `dp_harga_tipe`, `dp_harga_khusus` |
> | `bahan_order`, `bahan_order_isi`, `bahan_stok`, `material_stok`, `stok_koreksi` | `dp_bahan_order`, `dp_bahan_order_isi`, `dp_bahan_stok`, `dp_material_stok`, `dp_stok_koreksi` |
> | `nota`, `nota_isi`, `nota_bayar` | `dp_nota`, `dp_nota_isi`, `dp_nota_bayar` |
> | `cetak`, `cetak_isi`, `bahan_sisa`, `bahan_limbah` | `dp_cetak`, `dp_cetak_isi`, `dp_bahan_sisa`, `dp_bahan_limbah` |
> | `laporan`, `laporan_isi`, `laporan_log` | `dp_laporan`, `dp_laporan_isi`, `dp_laporan_log` |
> | `konsumen`, `konsumen_tipe`, `supplier`, `mitra`, `mesin`, `mesin_tipe` | tetap (shared) + kolom `divisi` pada `supplier`/`mitra`/`mesin` |
>
> Kode keputusan (`K-nn`) tidak berubah.

## Konteks proyek

| Kode | Keputusan | Alasan/catatan |
|---|---|---|
| K-01 | `digital-printing` adalah instalasi baru CodeIgniter 4 tanpa database dan tanpa tabel. | Belum ada data yang harus diselamatkan. |
| K-02 | `app/Database/Migrations/2026-04-07-043304_CreateDigitalPrintingTables.php` adalah percobaan yang gagal dan akan dihapus. | Hanya dipakai sebagai gambaran pola; tidak dianggap pernah berjalan dan bukan acuan skema. |
| K-03 | Rancangan mengikuti paket dokumen konsep ini. | Urutan pembahasan tetap mengikuti [Audit Sebelum Database](./04-audit-sebelum-database.md). |
| K-04 | Belum membuat seeder master. | Prioritas saat ini adalah konsep database yang matang. |
| K-05 | Selama paket ini berstatus Draft, peninjauan tidak melebar ke struktur folder atau kode lain yang tidak berhubungan. | Menjaga audit tetap pada alur bisnis. |

## Keputusan data dan teknis

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-06 | Presisi angka | Dimensi dan luas memakai desimal kecil (pola 5,2); kuantitas bilangan bulat. `decimal(12,2)` ditolak. | Ukuran fisik terbesar yang dikelola sekitar 3,2 x 70 m. |
| K-07 | Trigger MySQL | Diperbolehkan bila ringan dan bersifat statis, khususnya pada `nota`, `nota_isi`, dan `nota_bayar`. | Bebannya wajar bagi server dan hasilnya deterministik. |
| K-08 | Nomor nota | Dibuat otomatis lima digit (`00001`) dan disimpan sebagai `varchar`. | Tetap fleksibel bila memuat kombinasi huruf. |
| K-09 | Harga pada baris pesanan | Harga jual disimpan pada baris pesanan/nota (snapshot). | Perubahan harga master tidak mengubah nota lama, dan selisih harga masih dapat dilihat. |
| K-10 | Harga minimum | `nota_isi.harga_min` (toggle 0/1) berlaku untuk produk perkalian luas: bila diaktifkan (nilai 1), `nota_isi.jumlah` dikunci (readonly) dengan nilai `nota_isi.harga`. Nilai minimal tidak lagi disimpan di master produk. | Mengakomodasi cetak dengan luas kecil secara transaksional. |
| K-11 | Finishing custom | Finishing yang tidak ada di master ditulis pada keterangan baris pesanan. | Jarang diminta konsumen. |
| K-12 | Nota batal | Istilah "Hapus Nota" diganti **Nota Batal**, dipakai untuk kesalahan input/duplikat. Membatalkan nota menghapus baris pesanannya; nota yang sudah memiliki pembayaran tidak dapat dibatalkan. | Menghindari ambiguitas kata "hapus" dan menjaga jejak pembayaran. |
| K-13 | Kategori produk | Kolom `produk.kategori` (0 = Cetak, 1 = Jasa); katalog hanya **Cetak** dan **Jasa**; Internal atau Mitra adalah **jalur pengerjaan**, bukan kategori produk. Nama kolom selaras `bahan_jenis.kategori` tetapi makna berbeda: pada `bahan_jenis` bernilai 0 Bahan / 1 Material. Kategori 0 (Cetak) membedakan status `nota_isi` agar item masuk SPK/antrian produksi cetak. | Satu produk dapat dikerjakan Internal maupun oleh Mitra. |
| K-14 | Status barang | Aplikasi mencatat status barang fisik: belum diambil atau sudah diambil konsumen. | Kebutuhan utama alur pengambilan setelah operator menyerahkan hasil bersama SPK ke CS. |
| K-15 | Kekurangan hasil mitra | Tidak dicatat aplikasi; diselesaikan manual di lapangan. | Bagian teknis Internal produksi, bukan prioritas data aplikasi. |
| K-16 | Persiapan fitur kunci | Belum ada sistem kunci; cukup disiapkan kolom penanda (waktu dan pelaku kunci) sebagai persiapan. | Belum diaktifkan sampai aturan perubahan nota ditetapkan. |
| K-17 | Pengembalian dana | Tidak ada pengembalian dana pada alur yang dijelaskan. | Konsisten dengan dokumen alur. |
| K-105 | Penghapusan kolom master | Kolom `produk.satuan` dan `produk.harga_min` dihapus dari master produk. | Keduanya tidak memiliki fungsi kalkulasi di master; `satuan` tidak relevan dalam struktur baru, `harga_min` sepenuhnya dikelola di tingkat `nota_isi` secara transaksional. |

## Keputusan prinsip dan batas proyek

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-18 | Prinsip praktis | Rancangan harus mempermudah CS dan operator: input seminimal mungkin, alur mengikuti kebiasaan lapangan, dan tidak menambah tabel untuk hal yang bukan prioritas. | Aplikasi menggantikan pencatatan manual, bukan menambah pekerjaan karyawan. |
| K-19 | Asal aplikasi | Aplikasi ini adalah migrasi dari sistem VBA+MDE (aplikasi yang saat ini berjalan). | Aturan lama tertentu tetap dipertahankan; lihat [Migrasi Excel/.mde](./06-migrasi-excel-mde.md). |
| K-20 | Fitur tambahan | Persediaan, produksi cetak, SPK, mitra produksi, dan pengambilan adalah fitur tambahan tanpa database lama sehingga skemanya bebas dirancang. | Aplikasi lama hanya mencakup nota penjualan dan laporan harian. |
| K-21 | Alur CS | Sepuluh langkah alur CS pada ringkasan alur final disepakati. | Menjadi dasar perancangan alur nota dan produksi. |

## Tingkat kuantitas (revisi setelah klarifikasi alur CS)

Usulan lima tingkat kuantitas diterima sebagian. Kekurangan atau keterlambatan
hasil mitra adalah urusan internal produksi, bukan data yang harus dicatat
aplikasi. Yang wajib disediakan aplikasi adalah **status barang fisik: belum
diambil atau sudah diambil**.

| Tingkat | Wajib dicatat aplikasi | Catatan |
|---|---|---|
| Kuantitas pesanan | Ya | Jumlah yang dijual pada satu baris nota. |
| Kuantitas dialokasikan | **Ya** | Tercatat pada `cetak_isi` sebagai jumlah per alokasi, karena satu item boleh dipecah ke beberapa file cetak (`K-77`). |
| Kuantitas hasil | Belum | Kekurangan/keterlambatan mitra ditangani di lapangan. Skema disiapkan agar `qty_selesai` dapat ditambah kelak (`K-61`, `K-86`). |
| Kuantitas siap diserahkan | Belum | Cukup diketahui saat operator menyerahkan hasil bersama SPK kepada CS. |
| Status barang | **Ya** | Tiga nilai: `0 Belum Diambil`, `1 Sudah Diambil`, `2 Diambil Sebagian` (lihat K-23). |

> Catatan: tabel ini disusun pada tahap awal audit. Baris **Kuantitas
> dialokasikan** kemudian berubah menjadi wajib ketika `K-77` menetapkan relasi
> many-to-many item nota ke file cetak. Tiga baris lain tetap berlaku sesuai
> keputusan terbaru.

## Keputusan nota, pembayaran, dan laporan

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-22 | Nota batal | Nota batal mempertahankan **nomor nota, tanggal, dan konsumen**; baris pesanannya dilepas. Header nota memerlukan kolom keterangan/alasan batal. | Aplikasi lama tidak punya kolom keterangan di header sehingga alasan ditulis di `nota_isi.Tema` (contoh nota `18390`, isi "nota error"), dipicu Excel VBA yang sering force close. |
| K-23 | Status pengambilan | Tiga nilai: `0 Belum Diambil`, `1 Sudah Diambil`, `2 Diambil Sebagian`. | Sebelumnya hanya Belum/Sudah. |
| K-24 | Jumlah pembayaran | Pembayaran **tanpa batas** (bisa jauh lebih dari dua kali); nota menampilkan total dibayar dan sisa. | Batas dua kali adalah kebijakan lama yang justru menjadi kendala. |
| K-25 | Metode bayar | Untuk saat ini tiga nilai: `0 Tunai`, `1 Transfer`, `2 QRIS`, dibuat agar mudah ditambah. | QRIS sudah dipakai; metode lain menyusul. |
| K-26 | Keterangan pembayaran | Boleh dinormalkan menjadi kolom tersendiri selama migrasi data lama tetap mudah. | Format lama mencampur metode, status, urutan bayar, dan catatan dalam satu teks. |
| K-27 | Header laporan harian | Dihitung otomatis dengan **trigger MySQL** dari baris laporan (misalnya jumlah pemasukan/pengeluaran/tunai/transfer). | Menghindari selisih antara header dan baris. |
| K-28 | Pengeluaran | Laporan harian yang baru hanya memuat **pendapatan penjualan**; pengeluaran berpindah ke area keuangan. Kolom pengeluaran tetap dipertahankan. | Menyesuaikan praktik baru, tetap kompatibel dengan data lama. |
| K-29 | Petugas laporan | Diserahkan/diterima/diketahui memakai `users.id`. | Aplikasi baru langsung memakai login. |

## Keputusan harga dan persediaan

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-30 | Harga bertingkat | Urutan sumber harga: harga produk default, harga diskon produk, harga tipe/grup konsumen (corporate, karyawan, reseller), lalu harga khusus per konsumen untuk produk tertentu. | — |
| K-31 | Pemilihan harga | Bila konsumen memiliki harga tipe/grup sekaligus harga khusus, harga yang dipakai adalah **yang terendah**. | Praktis bagi CS; harga terendah dapat berasal dari diskon, tipe, atau harga khusus. |
| K-32 | Stok masuk | Penerimaan order bahan menambah stok. | — |
| K-33 | Stok keluar | Proses cetak mengurangi stok. | — |
| K-34 | Sisa dan limbah | Proses cetak **dapat** menghasilkan bahan sisa dan limbah. Sisa dipisahkan antara layak pakai (dapat dipakai ulang) dan tidak layak. Berlaku kaidah `K-75`: satu baris `cetak` menghasilkan **tepat satu** dari `bahan_sisa` / `bahan_limbah` / tidak ada (mesin langsung habis, `K-55` + `K-71`); tidak ada baris `cetak` yang menghasilkan keduanya sekaligus. | Celah dokumen lama: semua mesin diasumsikan menghasilkan sisa. |
| K-35 | Kelayakan limbah | Dihitung dari ukuran **minimum/maksimum lebar dan panjang mesin**. | Menyambung konsep `print_area`, `min_lebar`, `max_lebar`, dan `min_panjang` pada mesin. |

## Impor data historis

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-36 | Rentang impor | Seluruh data lama sejak 2023 diimpor **setelah aplikasi baru selesai**; untuk keperluan uji cukup memakai data 2026. | — |
| K-37 | Nomor nota | Nomor nota lama **wajib dipertahankan** karena penomoran berlanjut (2026 sudah mencapai 18xxx). | — |
| K-38 | Aplikasi lama masih berjalan | Database `.mde` terus bertambah setiap hari, sehingga impor akhir dilakukan setelah aplikasi baru selesai dan perlu langkah penyalinan data terakhir (delta). | Aplikasi VBA masih dipakai untuk operasional harian. |

## Keputusan harga, diskon, dan status item

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-39 | Dua tipe pengurangan harga | (1) **Promo produk** = potongan pada item produk tertentu dengan tanggal awal dan akhir. (2) **Diskon nota** = potongan dari subtotal nota. | Pernah terjadi permintaan potongan pada produk tertentu sekaligus potongan pada subtotal. |
| K-40 | Bentuk diskon | CS boleh memilih **persen atau nominal**, dan nilai satunya dihitung otomatis. | Diskon persen pada aplikasi lama menghasilkan angka berkoma (22.000 x 17% = 3.740) sehingga menyulitkan CS. |
| K-41 | Diambil sebagian | Cukup **status dan keterangan**, tanpa mencatat jumlah yang diambil per transaksi. | Menjaga input tetap praktis. |
| K-42 | Petugas dan peran | Rosa = desainer, Salis = CS, Yopi = admin keuangan, Bowo = kepala produksi. Rosa dan Salis bergiliran shift sehingga keduanya berperan ganda CS/desainer. | Selaras dengan praktik: yang menyerahkan barang adalah CS/desainer, yang menerima keuangan, yang mengetahui kepala produksi. |
| K-43 | Cara kerja konsep | Konsep dimatangkan **sebelum** kode atau migrasi ditulis; tidak ada perubahan kolom di tengah implementasi. | Perubahan satu kolom berdampak pada CRUD yang sudah saling terikat. |

## Keputusan SPK dan produksi

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-44 | SPK tanpa nomor sendiri | SPK memakai **nomor nota**, dan hubungan nota dengan SPK **satu banding satu**: satu nota hanya boleh memiliki satu SPK. Karena itu belum diperlukan tabel SPK tersendiri. | Satu nota yang berisi beberapa `nota_isi` menghasilkan satu SPK yang memuat seluruh itemnya. |
| K-45 | Pembuatan SPK | SPK dibuat oleh user desain atau user CS **di luar aplikasi**; pembuatannya belum dicatat sebagai transaksi. | Aplikasi lama tidak merancang SPK; yang ditambahkan hanya status cetak pada item nota. |
| K-46 | Produksi menggabungkan beberapa SPK | Saat mencetak, beberapa SPK dapat digabung menjadi **satu file cetak** (sekali layout, sekali print) dengan nomor tersendiri (contoh `00001`) yang memuat item lintas nota, diidentifikasi sebagai `{nota}.{item}` (contoh `12345.01`). | Contoh: file cetak `00001` memuat `12345.01`, `12345.03`, `12346.01`, `12346.03`, `12347.02`. |
| K-47 | Operator memakai aplikasi | Bagian cetak dikerjakan user **operator** melalui aplikasi (Data Produksi beserta rinciannya). | — |
| K-48 | Tiga kategori hasil pemakaian bahan | Pemakaian bahan pada pencetakan dipisahkan menjadi: (1) **bahan cetak** yang menjadi produk, (2) **bahan sisa** yang layak dipakai kembali, dan (3) **bahan operasional** yang tidak dapat dipakai kembali (tes print/cek print head, batas aman mesin, kotor). **Bahan operasional bukan `bahan_limbah`**; keduanya tabel berbeda. Berlaku kaidah `K-75`: satu baris `cetak` menghasilkan **tepat satu** dari `bahan_sisa` / `bahan_limbah` / tidak ada (mesin langsung habis). Pemakaian operasional dicatat sebagai **pemakaian bahan** (mengurangi stok), bukan sebagai baris sisa/limbah; lihat `K-76`. | Contoh: sisa 0,62 x 0,48 m ditambah operasional 3,2 x 0,3 m untuk spanduk 2,5 x 0,4 m; sedangkan sisa 1,2 x 10 m masih layak pakai. |
| K-49 | Finishing menambah ukuran cetak | Beberapa finishing menambah kebutuhan ukuran cetak, contoh finishing mata itik menambah 0,08 m. | Contoh: 2,5 x 0,4 m menjadi 2,58 x 0,48 m. |
| K-50 | Kelayakan sisa | Kelayakan sisa bahan dinilai dari ukuran minimum yang dapat diproses mesin (contoh minimal 1 x 1 m karena mesin memakai penjepit dan batas aman panjang). Sisa di bawah ukuran itu menjadi bahan operasional/limbah. **Klarifikasi**: `min_panjang` dipakai pada penilaian layak/tidak di cabang sisa, bukan untuk memilih cabang sisa vs limbah (cabang dipilih oleh lebar vs `min_lebar`, lihat `K-75`). | Detail bahan sisa dan limbah dibahas pada alur tersendiri. |

## Usulan struktur status pada item nota (sudah dijawab)

> **Status: sudah diputuskan — lihat `K-77`, `K-78`, `K-83`, `K-86`, `K-87`.**
> Usulan di bawah disimpan sebagai riwayat proses. Jawaban akhirnya adalah
> **Opsi 3**: tabel `cetak` sebagai sumber kebenaran status, `nota_isi` menyimpan
> status ringkas yang diperbarui trigger, dan status per alokasi berada pada
> `cetak_isi`.

Usulan pemilik proyek: status dipindahkan dari header nota ke `nota_isi`.

| Kolom | Nilai |
|---|---|
| `nota_isi.cetak_status` | 0 Draft, 1 Antrian, 2 Pending, 3 Proses, 4 Selesai, 5 Batal |
| `nota_isi.barang_status` | 0 Belum Ambil, 1 Sudah Ambil |
| `nota_isi.barang_at` | waktu pengambilan barang |

Dengan begitu `nota_isi` memikul tiga fungsi: item produk, status produksi, dan
status pengambilan.

**Perlu keputusan.** Karena SPK memakai nomor nota dan berhubungan satu banding
satu dengan nota (`K-44`), status pada item nota dapat mengikuti SPK tanpa
masalah. Yang masih harus dipastikan: apakah satu item `nota_isi` selalu masuk
**tepat satu** file cetak. Bila satu item dapat dipecah ke beberapa file cetak
(misalnya 5 pcs dibagi menjadi 2 pcs dan 3 pcs, atau cetak ulang sebagian),
satu kolom `cetak_status` tidak lagi cukup karena setiap file cetak mempunyai
status sendiri.

Pilihannya:

1. status produksi berada di `nota_isi` (satu item dianggap satu pekerjaan);
2. status produksi berada di tabel pekerjaan, `nota_isi` tidak menyimpan status
   produksi;
3. keduanya: tabel pekerjaan sebagai sumber kebenaran, `nota_isi` menyimpan
   status ringkas yang diperbarui dari pekerjaan.

Selain itu perlu dipastikan: `barang_status` memakai **dua** nilai (ditambah
keterangan) atau **tiga** nilai seperti pada `K-23`.

**Jawaban final:** `nota_isi.cetak_status` memakai enam nilai tersebut sebagai
*status ringkas*, bukan sumber kebenaran (`K-78`). Status per alokasi memakai
empat nilai pada `cetak_isi` — `0 Antrian`, `1 Proses`, `2 Selesai`,
`3 Gagal` (`K-86`). `barang_status` memakai **tiga** nilai (`K-23`).

## Keputusan istilah, jalur kerja, dan mesin

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-51 | Istilah baku **Mitra** | Semua pihak luar yang berkaitan dengan produksi (cetak di luar, eksternal, vendor, pihak ketiga) cukup disebut **Mitra**. | Menghindari banyak istilah untuk satu hal yang sama. |
| K-52 | Jalur kerja bukan kategori produk | Kategori Internal/Eksternal/Jasa (istilah lama) **tidak** disimpan pada produk. Jalur ditentukan pada pekerjaan: CS dapat menandai item yang diproduksi mitra saat nota dibuat, dan operator atau kepala produksi dapat mengubahnya kemudian. | Mesin dapat mendadak error, deadline mendesak, atau muncul kendala teknis sehingga item yang direncanakan internal berakhir di mitra. Aplikasi mencatat jalur aktual dan tidak ikut mengurus persoalan teknis. |
| K-53 | Tabel `mitra` | Diperlukan tabel **`mitra`** (kurang lebih serupa `konsumen` dan `supplier`) sebagai master Mitra produksi. | Menggantikan kategori Eksternal pada produk. |
| K-54 | Pemisahan cetak sendiri dan mitra tetap wajib | Meski jalurnya fleksibel, aplikasi tetap harus membedakan cetak sendiri dan cetak mitra karena berpengaruh pada `bahan_stok`, `bahan_sisa`, dan `bahan_limbah`. | Pekerjaan mitra tidak otomatis memotong stok internal. |
| K-55 | Tidak semua mesin menghasilkan sisa/limbah | Mesin yang bahannya pasti habis (contoh Copy Colour A3+, press mug, sablon kaos) **tidak** memakai istilah sisa dan limbah; pemakaiannya langsung mengurangi `bahan_stok`. | Sifatnya kompleks: beberapa mesin dengan kriteria bahan berbeda dalam satu lingkup digital printing (`K-71`). |
| K-56 | Pembulatan nilai | Dibulatkan **ke atas pada kelipatan 500**. | Mengikuti praktik VBA. Contoh data perlu diperiksa saat migrasi (67.500 dan 79.200 pada data 2023 tercatat 68.000 dan 80.000). |
| K-57 | Harga minimum | Melekat pada **baris pesanan** (`nota_isi`) sebagai pilihan (toggle), dan hanya berlaku untuk rumus perkalian luas. | Penjelasan terakhir ada pada `dokumen_lama/03-alur-aplikasi.md` bagian 1.2. |
| K-58 | CS memilih produk, bukan bahan | CS memilih **produk** dari master produk dan tidak perlu mengetahui detail ukuran bahan; admin keuangan dan operator **wajib** memakai detail bahan (`bahan`/`bahan_stok`) pada `bahan_order` dan `cetak`. | Volume/roll fisik ditangani operator; selaras dengan pemisahan front-office/back-office dokumen lama. |
| K-59 | Nama bahan pada item nota | Pada VBA, `nota_isi.Bahan` dapat berupa teks yang tidak ada pada master bahan (contoh `Flexy 280 + sterofoam`). | Perlu penanganan khusus saat migrasi: simpan sebagai keterangan/teks disertai produk yang dipilih. |
| K-60 | Status cetak item nota ditentukan tabel cetak | Yang mengubah status cetak `nota_isi` adalah **tabel cetak**. Dasar pertimbangannya: satu-satunya peristiwa yang pasti terjadi pada pekerjaan Internal adalah **pemotongan `bahan_stok`**; status `nota_isi` (Antrian/Proses/Selesai) dan kemunculan sisa/limbah mengikuti peristiwa itu, bukan sebaliknya. Mekanisme yang diusulkan: kolom penanda pada tabel cetak (mis. `is_cetak`) yang menentukan status SPK/`nota_isi` sekaligus memicu pemotongan bahan. | Bahan dipotong saat proses mesin, sedangkan material (non cetak) mengikuti kaidah tersendiri. Masih akan dibahas, termasuk kemungkinan tabel baru. Audit tabel cetak dilakukan berdasarkan informasi yang sudah ada; terjadinya tabel baru tetap dimungkinkan. |
| K-61 | Fitur tambahan boleh tumbuh | Gagal cetak dan cetak ulang untuk sementara ditangani sebagai teknis lapangan, tetapi skema **dipersiapkan** agar penambahan satu dua kolom atau satu tabel baru tidak memaksa perombakan total. | Prioritas saat ini adalah migrasi nota dan laporan dari VBA. |
| K-62 | Penempatan status produksi | **Ditunda** sampai alur produksi dan inventori memperoleh informasi yang cukup; fitur ini bersifat tambahan sehingga bentuknya bebas. | Menghindari keputusan prematur. |
| K-63 | Penyebab kebuntuan proyek lama | (1) Status barang semula pada tabel nota lalu dipindah ke `nota_isi`; (2) kategori Internal/Eksternal/Jasa pada tabel produk, solusinya tabel `mitra` serupa `konsumen` dan `supplier`; (3) pengerjaan terhenti pada bagian produk karena jalur cetak fleksibel (CS menentukan saat nota, operator/kepala produksi dapat mengubah karena mesin error, deadline, atau kendala teknis). | Pelajaran agar jalur tidak dilekatkan ke produk. |
| K-64 | Tabel cetak sebagai poros | Tabel cetak menentukan banyak hal: status `nota_isi`, pemotongan `bahan_stok`, serta kemunculan `bahan_sisa` atau `bahan_limbah`. Kemungkinan tabel baru terkait cetak tetap terbuka. | Perlu perhatian khusus; pembahasan berdasarkan audit yang sudah ada. |
| K-65 | Penanda status cetak pada tabel cetak | **Ditetapkan**: kolom `cetak.is_cetak` dipakai (0 = belum sah, 1 = sah memotong stok dan meneruskan status ke item terkait). Kolom ini **bukan status** Antrian/Proses/Selesai (status tetap milik baris `cetak`), melainkan penanda bahwa baris `cetak` tersebut sudah sah memotong stok dan meneruskan status ke item terkait. | Alasan aman: status item tidak boleh berubah padahal stok belum dipotong, dan sebaliknya. |
| K-66 | Material versus bahan cetak | **Bahan** diproses mesin sehingga stok dipotong saat status cetak proses; **material** (non cetak, contoh rangka) mengikuti kaidah tersendiri. | Penjelasan pemilik: yang mengubah status `nota_isi` dari tabel cetak; detail waktu potong material masih terbuka. |
| K-67 | Matangkan konsep dulu | Konsep dimatangkan sebelum ngoding; perombakan database setelah CRUD terintegrasi harus dihindari karena antar tabel saling terikat. | Trauma proyek 2026-04-07: satu kolom berubah, semua ikut berubah. |
| K-68 | Rantai order bahan | Pembelian bahan baku lewat `bahan_order` + `bahan_order_isi` dapat berupa roll, rim, maupun rangka. Rantai master-stok: `bahan_jenis` -> `bahan` -> `bahan_order`/`bahan_order_isi` -> `bahan_stok` + `material_stok`. | Sesuai `dokumen_lama/06-skema-bahan.md` dan `03-alur-aplikasi.md §3.1` (order menerima dua jenis item sekaligus; tidak ada tabel order terpisah untuk material). |
| K-69 | Stok dinamis versus statis | `bahan_stok` (dinamis, 1 baris per roll/paket) dan `material_stok` (statis/agregat, 1 baris per jenis) **tetap dipisah**; keduanya dihasilkan oleh `bahan_order`. | Sesuai dokumen lama: bahan diproses mesin, material pendukung tidak lewat mesin, tanpa sisa/limbah. |
| K-70 | Penentu sisa versus limbah | Operator menentukan `bahan_sisa` layak/tidak cetak; `bahan_limbah` **otomatis dihasilkan dari tabel `mesin`** (batas ukuran/min-max mesin). | **Perbedaan dengan dokumen lama**: dokumen lama hanya mencatat `bahan_limbah.jenis` (0 Operasional, 1 Lainnya, 2 Cacat Cetak, 3 Mesin Error) secara manual dan tidak memiliki tabel `mesin` berukuran; aturan otomatis dari `mesin` adalah ketentuan baru (`K-35`, `K-50`). |
| K-71 | Penanda mesin tanpa sisa/limbah | Dipilih **Opsi A**: `mesin.print_area = 0` berarti mesin langsung habis (tanpa `bahan_sisa` dan tanpa `bahan_limbah`), tanpa kolom baru dan tanpa perlakuan khusus. | Prinsip simpel dan praktis selama tidak kompleks. |
| K-72 | Satuan dan isi paket | Kolom `isi_paket` + `satuan_1`/`satuan_2` pada `bahan` **tetap dipakai** agar fleksibel (contoh: m=m², unit=unit, lembar=rim, pcs=dus). Nilai 1 roll/rim bisa berbeda-beda dan mengikuti rumus. | Sesuai dokumen lama `06-skema-bahan.md` (contoh `3,2 x 60 = 192 m²`, `satuan_1 = m²`, `satuan_2 = roll`). |
| K-73 | Kode stok | Tiga level: (1) `bahan_jenis.kode` ditulis **manual** user (contoh `FLX-280`); (2) `bahan.kode` ditulis **manual** user sebagai `{bahan_jenis.kode}-{dimensi}` (contoh `3260` = 3,2 x 60 m); (3) `bahan_stok.kode` **digenerate controller** sebagai `{bahan_jenis.kode}-{bahan.kode}-{order_id}-{urut}` (contoh order 1: `FLX-280-3260-1-001` s.d. `FLX-280-2270-1-004`; order 5: `FLX-280-3260-5-001` dst). Satu kolom `bahan_stok.kode` (nama lama: `kode_bahan`). | Menghapus ambiguitas: manual vs generate kini eksplisit; contoh dokumen lama `FLX280-202612-0001` tidak dipakai. |
| K-74 | Koreksi stok | Aturan standar: hanya **admin gudang/kepala produksi**, wajib **alasan tertulis**, menyimpan **nilai sebelum/sesudah**. Mencakup bahan **rusak dari supplier** (random awal/tengah/akhir roll, contoh 3,2 x 3 m kotor/rusak/sobek langsung dibuang): dicatat sebagai koreksi/pengurang stok, **bukan** `bahan_limbah`. Implementasi CRUD-nya **ditunda** (skip saat pembuatan CRUD). Skema **dipersiapkan** berupa satu tabel koreksi/log generik (bukan kolom tambahan di tabel stok) agar tidak merombak total. | Usulan pemilik; rincian tabel dibahas pada sesi audit skema. |
| K-75 | Satu baris cetak, satu keluaran sisa/limbah | Satu baris `cetak` menghasilkan **tepat satu** dari: (a) satu baris `bahan_sisa`, atau (b) satu baris `bahan_limbah`, atau (c) tidak ada (mesin `print_area = 0`, langsung habis). Cabang (a)/(b) ditentukan oleh **lebar sisa vs `min_lebar` mesin** (bukan oleh panjang): sisa selebar `>= min_lebar` -> `bahan_sisa`; sisa selebar `< min_lebar` -> `bahan_limbah`. Panjang (`min_panjang`) hanya dipakai menilai layak/tidak pada cabang sisa (`K-50`), bukan untuk memilih cabang. | Mengunci penjelasan pemilik + audit simulasi 001/002 (2026-10-11): sisa vs limbah dari satu proses cetak itu salah satu, tidak keduanya. |
| K-76 | Bahan operasional dan tombol Habiskan | Praktik lapangan mengenal **5 keluaran bahan**: (1) sisa proses cetak, (2) limbah proses cetak, (3) salah cetak proses cetak, (4) rusak dari supplier, (5) operasional batas aman mesin. Kaidah praktis: (1)+(2) mengikuti `K-75` (tepat satu per baris `cetak`); (3) teknis lapangan (`K-61`); (4) **bukan** `bahan_limbah` melainkan koreksi/pengurang stok dengan alasan (lihat `K-74`), karena kejadiannya random (awal/tengah/akhir roll, contoh 3,2 x 3 m kotor/rusak/sobek langsung dibuang); (5) **tidak dirinci** — stok tercatat mis. 3,2 x 5 m tetapi fisik habis → operator klik **satu tombol "Habiskan"** (`stok_pakai = stok_masuk`, status Habis) **tanpa** baris sisa/limbah dan **tanpa** menyentuh `nota_isi`. | Prinsip `K-18`: aplikasi tidak boleh menekan operator. Tidak perlu kolom `bahan_stok.is_habis`; status Habis yang sudah ada cukup sebagai penanda. |

## Keputusan alur produksi (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-77 | Relasi item (SPK) dan file cetak | Item dari SPK (bersumber dari `nota_isi`) **dapat masuk ke lebih dari satu file cetak** dengan kuantitas berbeda (many-to-many melalui tabel alokasi `cetak_isi`). Istilah "SPK" dipakai untuk mewakili item `nota_isi` yang sudah masuk ranah produksi. | Contoh: 10 spanduk Ahmad dibagi 6 pcs ke Cetak-001 dan 4 pcs ke Cetak-002 (ke Mitra). |
| K-78 | Model status produksi (Opsi C) | **Tabel cetak adalah sumber kebenaran**; `nota_isi` menyimpan **status ringkas** (Antrian/Proses/Selesai) yang diperbarui otomatis via trigger MySQL dari tabel cetak. Status ringkas di `nota_isi` berguna untuk filter/tampilan daftar nota. | Perlu trigger yang meringkas status semua alokasi `cetak_isi` menjadi satu nilai ringkas di `nota_isi`. |
| K-79 | Tiga jalur item nota | Setiap baris `nota_isi` masuk salah satu dari tiga jalur: **(1) Cetak Internal** — operator + mesin, ada bahan, sisa/limbah; **(2) Cetak Mitra** — dikerjakan Mitra, tidak memotong stok internal otomatis; **(3) Jasa** — tidak ada produksi fisik, tidak ada serah-terima barang. | Jalur Cetak Internal dan Cetak Mitra dicatat di tabel `cetak` yang sama menggunakan kolom jalur; Jasa tidak masuk tabel `cetak`. |
| K-80 | Siapa menentukan jalur Mitra | Jalur Mitra **fleksibel**: bisa CS saat membuat nota, operator, atau kepala produksi — siapa saja yang pertama kali menangani. Perpindahan Internal → Mitra karena kondisi teknis juga valid. | Selaras dengan `K-52`: jalur dicatat pada pekerjaan, bukan pada produk. |
| K-81 | Biaya Mitra dan bahan Mitra | Biaya Mitra sudah termasuk dalam **HPP produk**; tidak ada kolom biaya mitra terpisah di tabel pekerjaan untuk saat ini. Mitra selalu **menggunakan bahan milik Mitra sendiri**; tidak ada pengiriman bahan internal ke Mitra pada alur dasar. | Menyederhanakan alur; jika kelak ada pengiriman bahan, ditambahkan tabel pengiriman bahan terpisah. |
| K-82 | Status default per jalur | Status default saat pekerjaan/alokasi dibuat: **Cetak Internal** → `1 Antrian`; **Cetak Mitra** → `3 Proses`; **Jasa** → `4 Selesai` (langsung selesai saat nota dibuat, atau bisa diubah CS jika butuh waktu). | Jasa desain biasanya selesai sebelum/saat nota; jasa pemasangan dapat membutuhkan waktu. |
| K-83 | Status Jasa di nota_isi | Jasa memiliki **status per item `nota_isi`** yang dapat diubah CS (default `4 Selesai`). Status ini **tidak diturunkan dari tabel cetak** karena Jasa tidak masuk tabel `cetak`. | Memberi CS fleksibilitas untuk menandai jasa yang masih dalam proses. |
| K-84 | Satu menu frontend produksi | Seluruh jalur (Cetak Internal, Cetak Mitra, Jasa) ditampilkan dalam **satu menu Data Produksi** dengan filter/tab jalur; tidak ada menu terpisah per jalur. | Prinsip `K-18`: input dan navigasi seminimal mungkin. |
| K-85 | Lokasi file cetak | Tabel `cetak` menyimpan **kolom `lokasi`** berisi path atau link file desain gabungan (contoh: path folder jaringan lokal atau link Google Drive). Operator yang mengisinya. | Mengikuti kebiasaan operator; path/link bersifat referensial dan tidak divalidasi aplikasi. |
| K-86 | Kuantitas hasil di cetak_isi | Kolom `cetak_isi` cukup menyimpan **status per alokasi** (`0 Antrian`, `1 Proses`, `2 Selesai`, `3 Gagal`); detail kuantitas hasil dan keterangan gagal **tidak dicatat** di aplikasi untuk saat ini. Skema disiapkan agar kolom `qty_selesai`, `qty_gagal`, dan `keterangan_gagal` dapat ditambahkan kelak tanpa perombakan total. | Prinsip simpel dulu; cetak ulang karena mesin error ditangani lapangan. |
| K-87 | Cetak ulang parsial | Bila satu alokasi dalam file cetak gagal (contoh: satu `nota_isi` dari empat dalam file cetak error), operatornya mengubah status alokasi tersebut menjadi `3 Gagal`. Cetak ulang dibuat sebagai **file cetak baru** yang hanya memuat alokasi yang perlu diulang; tidak mengubah file cetak lama. | Menjaga histori file cetak lama; trigger dapat memperbarui status ringkas `nota_isi` saat alokasi baru selesai. |
| K-88 | Alur 5 langkah operator dan fungsi is_cetak | Alur operator Cetak Internal: (1) CS membuat SPK; (2) Operator layout file berdasarkan SPK; (3) Operator mengisi input tabel `cetak` (mesin, bahan, lebar, panjang, luas, lokasi file, daftar item via `cetak_isi`) lalu **simpan** — baris `cetak` tersimpan dengan `is_cetak = 0`; (4) Operator menjalankan mesin cetak; (5) Operator klik **tombol Selesai** yang mengeset `is_cetak = 1`. Trigger `is_cetak = 1` sekaligus: memotong `bahan_stok`, menghasilkan `bahan_sisa` atau `bahan_limbah` (`K-75`), dan memperbarui status ringkas `nota_isi` (`K-78`). `is_cetak` bukan kolom status melainkan **tombol eksekusi satu arah** (0 → 1, tidak dapat dikembalikan). | Klarifikasi pemilik: simpan dulu isi form, baru eksekusi dengan klik Selesai. |
| K-89 | Konsep SPK | SPK adalah istilah operasional untuk "Nota yang diserahkan ke produksi". SPK **tidak memiliki tabel database tersendiri** (datanya diambil langsung dari `nota` dan `nota_isi`). Penempatan SPK di frontend (apakah menu terpisah, tab, atau sekadar label teks) bersifat fleksibel dan akan ditentukan saat merancang frontend. | Menjaga database tetap efisien dan tidak mengikat desain antarmuka secara prematur. |

## Keputusan alur persediaan (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-90 | Eksekusi order bahan | `bahan_order` menggunakan alur bertahap dengan satu tombol eksekusi "Generate Stok" (dikendalikan via kolom `status_stok`). Tombol ini hanya dapat diklik satu kali untuk memasukkan `bahan_stok`/`material_stok`. Setelah diklik, rincian barang terkunci (disable), namun header order masih dapat diedit. | Menjaga keabsahan fisik barang yang sudah di-generate menjadi stok roll unik. |
| K-91 | Tabel log koreksi stok | Menggunakan **satu tabel generik `stok_koreksi`** untuk mencatat semua koreksi/penyesuaian baik pada `bahan_stok` (roll) maupun `material_stok` (agregat). Kolom utamanya: referensi jenis stok, ID stok terkait, qty sebelum, qty sesudah, alasan, dan petugas. | Skema dipersiapkan, sedangkan antarmuka CRUD-nya ditunda (K-74). |
| K-92 | Tidak ada pengembalian stok otomatis | Karena eksekusi `is_cetak = 1` bersifat satu arah (K-88), sistem **tidak memiliki fitur pembatalan otomatis** yang membalikkan pemotongan stok. Bila terjadi pembatalan/kesalahan setelah `is_cetak = 1`, hal itu dianggap human error dan stok dikembalikan/disesuaikan secara manual melalui tabel `stok_koreksi`. | Menjaga prinsip satu sumber kebenaran pada mutasi stok fisik. |

## Keputusan alur mitra (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-93 | Struktur master mitra | Tabel master `mitra` memiliki struktur yang **sama dengan tabel `supplier`** (nama, perusahaan, alamat, kota, kontak, email), dengan tambahan satu kolom **`keterangan`** (untuk mencatat layanan spesifik, misal 'Spesialis Mug'). | Menyederhanakan rancangan skema; supplier dan mitra tetap dipisah tabelnya karena peran operasionalnya berbeda. |

## Keputusan alur nota (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-94 | Input nama produk pada nota | CS **wajib memilih Produk dari tabel master** untuk setiap baris `nota_isi`. Bila konsumen meminta tambahan custom/finishing yang tidak ada di master, teks tersebut diinput ke kolom tambahan (misal `keterangan_item`) pada `nota_isi`. | Mencegah kerusakan relasi ke tabel master akibat input nama teks bebas dari kebiasaan lama (K-59). |
| K-95 | Penyimpanan nilai diskon | Diskon disimpan dalam **dua kolom terpisah**: `diskon_persen` (misal 15) dan `diskon_nominal` (misal 15000). Jika CS mengisi persen, nominal otomatis terhitung dan tersimpan, begitu juga sebaliknya. Berlaku untuk diskon di header nota maupun di `nota_isi`. | Menyimpan histori transaksi dengan presisi penuh sesuai permintaan; mempermudah perhitungan di laporan. |

## Keputusan keuangan, peran, dan konvensi skema (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-96 | Modul admin keuangan | Modul pengeluaran khusus/admin keuangan **ditunda sebagai fitur tambahan**. Saat ini tetap menggunakan tabel dan kolom yang sudah ada (`pengeluaran` pada `laporan_isi`). | Fokus pada migrasi dari VBA/MDE agar tidak buntu karena fitur baru yang belum urgen. |
| K-97 | Sistem Role (Otorisasi) | Menggunakan tabel `role` dan `user_role` (many-to-many), mengikuti konvensi nama tabel singular pada `K-98`. **Satu user dapat memiliki lebih dari satu peran sekaligus** (contoh: user Rosa dicentang sebagai CS dan juga Desainer). **Mekanisme pelaksanaannya ditetapkan pada `K-99`: menggunakan CodeIgniter Shield; sifat many-to-many dan peran ganda tetap berlaku.** | Mengakomodasi praktik lapangan di mana staf memiliki peran ganda atau shift bergilir. |
| K-98 | Konvensi Skema (Timestamps & Delete) | Disederhanakan menjadi **Hard Delete** (tanpa kolom `deleted_at`), namun tetap wajib menggunakan `created_at` dan `updated_at`. Penamaan tabel menggunakan bentuk tunggal (singular) bahasa Indonesia (contoh: `user`, `nota`, `bahan`). | Menghindari kompleksitas query akibat soft delete jika belum terlalu dibutuhkan, namun tetap menjaga jejak waktu (timestamp). |
| K-99 | Autentikasi & role memakai CodeIgniter Shield | Login, akun, dan otorisasi memakai **CodeIgniter Shield** (`codeigniter4/shield` ^1.4, sudah terpasang pada `composer.json`). Role memakai fitur *group* Shield: daftar role didefinisikan di `app/Config/AuthGroups.php`, relasi user↔role many-to-many lewat tabel `auth_groups_users` (memenuhi `K-97`: satu user dapat memiliki lebih dari satu role), dan matriks role-aksi didefinisikan sebagai *permission* pada `$permissions`/`$matrix` lalu diberlakukan lewat filter Shield (`session`, `group`, `permission`). Nama role mengikuti peran pada `K-42` (CS, desainer, kepala produksi, admin keuangan, operator, dst.) dan ditetapkan saat implementasi. Tabel bawaan Shield (`users`, `identities`, `logins`, `auth_groups_users`, `auth_permissions_users`, dll.) **dikecualikan dari konvensi penamaan singular `K-98`** dan memakai skema bawaan Shield apa adanya (termasuk kolom `deleted_at` pada `users`). | Tidak membangun sistem login dan otorisasi dari nol: Shield sudah menyediakan login, sesi, hashing password, dan kontrol per role yang matang; proyek cukup menyesuaikan group/permission sesuai alur bisnis. |

## Keputusan kompatibilitas bahan multi-mesin (sesi 2026-10-01 s/d 2026-10-02)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-100 | Kompatibilitas bahan multi-mesin (pivot m:n) | Satu jenis bahan (`bahan_jenis` kategori 0) dapat dipakai di **lebih dari satu tipe mesin** (contoh: Flexy `FLX-280` di Outdoor + Indoor). Dipetakan lewat tabel pivot **`bahan_jenis_mesin_tipe`** (`bahan_jenis_id`, `mesin_tipe_id`, PK komposit, FK CASCADE ke kedua induk). Kolom tunggal lama `bahan_jenis.mesin_tipe_id` **dihapus** (pivot dibuat langsung di migrasi `2026-09-30-000002_CreateMasterProduk`, bersama tabel `mesin_tipe`). Material (`kategori = 1`) tidak masuk pivot (selalu tanpa tipe mesin). Seluruh query kompatibilitas (dropdown CS, filter tabel, validasi simpan `bahan`, order bahan, master produk, cetak) wajib lewat pivot — bukan kolom langsung. | Kolom tunggal tidak mampu menyimpan `Outdoor, Indoor` / `Indoor, UV` / `Cutting, Press Kaos` pada `dokumen/09-sampel-bahan.md`; satu FK memaksa salah satu tipe dibuang. |
| K-101 | UV = tipe mesin tersendiri (varian Indoor, bahan tertutup) | `UV` adalah baris tersendiri pada `mesin_tipe`. Sifat: varian Indoor dari sisi teknologi, tetapi **bahannya khusus dan tertutup** — bahan UV tidak boleh dipakai mesin Indoor/Outdoor dan sebaliknya. Di pivot ini berarti jenis bahan UV hanya dipasangkan ke `{UV}` (contoh: `ALB-UV` → `{UV}`), sedangkan Flexy tetap `{Outdoor, Indoor}`. | Menjawab `09-sampel-bahan.md` seksi 2 (`Indoor, UV`): tanpa baris UV sendiri, bahan khusus UV tidak punya rumah dan operator bisa salah roll. |
| K-102 | Press Mug vs Press Kaos (merchandising bukan mesin) | `mesin_tipe` berisi **`Press Mug`** (bukan `Press Mug & Merchandising`) dan **`Press Kaos`** sebagai dua mesin berbeda. Kata *merchandising* bukan mesin melainkan kategori hasil (hasil press mug dapat dikategorikan merchandise). Kanonis 7 baris `mesin_tipe`: `Outdoor, Indoor, UV, Cutting Sticker, Copy Colour A3+, Press Mug, Press Kaos`. | Mesin fisiknya berbeda (press mug vs press kaos/sablon); menggabung keduanya membuat antrian press salah rute. |
| K-103 | GSM/micron/size fleksibel; Mug/Kaos = bahan qty | (a) Kolom `bahan_jenis.gsm` menampung angka gramasi **atau** angka micron cutting (80/100/300/500) sebagai pembeda — tidak ada kolom `micron` tersendiri; beda asal/karakteristik dengan angka sama (Flexy China 280 vs Korea 280) dibedakan lewat `nama`, bukan gsm. (b) Kaos/Mug tidak memakai gsm/size khusus: `gsm = 0`, `lebar = 0`, `panjang = 0`, pembeda di `nama` (contoh: `Kaos hitam XL`, `Mug putih lokal`). (c) Mug dan Kaos adalah **bahan dinamis** (`bahan_jenis.kategori = 0`, `rumus = 1` qty, stok per dus via `bahan_stok`); `kategori = 1` (material statis, `material_stok`) hanya untuk rangka/aksesori paket (X-banner, tripod, frame). (d) `bahan.kode` dan `bahan_jenis.kode` diisi manual oleh user (unik); kode duplikat di dokumen (2× `FLX-510-3270` Korea vs Jerman) wajib dibedakan manual sebelum insert. `bahan_stok.kode` tetap auto-generate controller (`{kode bahan}-{ke}-{nomor}`). | Skema sudah mendukung nol/unik; aturan ini mencegah penambahan kolom yang tidak perlu dan menjaga antrian press (Mug/Kaos kategori 0 tetap masuk `produksi()`). |
| K-104 | Aturan FOREIGN KEY (ON UPDATE / ON DELETE) | Urutan argumen CodeIgniter: `addForeignKey($kolom, $tabelInduk, $kolomInduk, $onUpdate, $onDelete)` — **argumen ke-4 = ON UPDATE, ke-5 = ON DELETE**, ditulis berpasangan seperti `('CASCADE', 'RESTRICT')`. Ketetapan: **(1) ON UPDATE = CASCADE untuk seluruh FK.** **(2) ON DELETE = RESTRICT secara default** — wajib untuk data yang sudah masuk turunan/riwayat (`nota`, `nota_isi`, `nota_bayar`, `cetak`, `cetak_isi`, `bahan_sisa`, `bahan_limbah`, `laporan`, `laporan_isi`, `bahan_order`, `bahan_order_isi`, `bahan_stok`, `material_stok`, `stok_koreksi`) dan untuk rujukan dari riwayat ke master (`users`, `konsumen`, `konsumen_tipe`, `produk`, `mesin`, `mesin_tipe`, `bahan`, `bahan_jenis`, `supplier`, `finishing`). **(3) ON DELETE = CASCADE hanya untuk baris turunan murni**: `bahan_jenis_mesin_tipe` (pivot K-100), `harga_tipe`, `harga_khusus`, dan `laporan_log.laporan_id`. **(4) ON DELETE = SET NULL hanya untuk rujukan opsional pada kolom nullable**: `produk.bahan_jenis_id`, `produk.material_jenis_id`, `bahan_stok.bahan_order_id`, `bahan_sisa.bahan_stok_id`, `bahan_limbah.bahan_stok_id`, `cetak.bahan_sisa_id`. Seluruh aturan ini ditulis langsung pada migrasi `Create...` (`2026-09-30-000001` s/d `000006`); perubahan tabel saat sudah production baru memakai migrasi `Alter...`. | Hapus data master tidak boleh ikut menghapus riwayat nota/laporan, tetapi baris pemetaan dan harga turunan harus ikut hilang bersama induknya. Urutan argumen yang tertukar membuat ON DELETE justru terpasang sebagai CASCADE (data hilang tanpa sengaja) atau RESTRICT (hapus master selalu gagal) — persis yang terjadi sebelum pivot diperbaiki. |

## Catatan status

Log ini merekam keputusan dari fase perancangan dan bukan daftar status
implementasi. Struktur database dan trigger yang berlaku dapat diperiksa pada
folder `app/Database/Migrations/` dan `sql/`; lihat
[indeks dokumentasi](./00-konsep-utama.md) untuk sumber lainnya.