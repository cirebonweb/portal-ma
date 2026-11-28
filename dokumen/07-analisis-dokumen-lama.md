# Analisis Dokumen Lama (Portal MA) — Produksi & Inventori

> **Status: analisis, bukan aturan.** Folder `dokumen_lama` separuh benar dan
> separuh salah. Dokumen ini membandingkan isinya dengan keputusan pada
> [Log Keputusan](./05-keputusan-terkonfirmasi.md). Bagian bertanda *menunggu
> konfirmasi* belum boleh dipakai untuk rancangan skema.

## 1. Yang dijawab dokumen lama untuk alur produksi

| Pertanyaan | Isi dokumen lama | Status |
|---|---|---|
| Apakah satu item nota bisa masuk beberapa file cetak? | Bisa. Tabel `cetak_isi` (`cetak_id` + `nota_isi_id`) adalah jembatan, dan `07-konsep-alur.md` menyebut relasi item nota ke pekerjaan produksi sebagai **many-to-many dengan kuantitas per alokasi**. | Menunggu konfirmasi (bertentangan dengan usulan satu kolom status pada `nota_isi`) |
| Isian file cetak | `cetak`: pilihan roll (`bahan_stok_id`) atau potongan sisa (`bahan_sisa_id`), `lebar`, `panjang`, `luas`, `lokasi` (path file cetak), `user_id` operator; daftar itemnya di `cetak_isi`. Detail batch juga menampilkan kuantitas hasil, pemakaian bahan, serta sisa/limbah. | Sebagian; belum ada nomor file cetak dan finishing penambah ukuran |
| Letak status produksi | `07-konsep-alur.md`: status (0 Draft, 1 Antrian, 2 Pending, 3 Proses, 4 Selesai, 5 Batal) **berlaku pada batch/file cetak**. Implementasi lama (`03-alur-aplikasi.md`) menaruhnya pada `nota_isi.status` dengan alur `0 → 1 → 3 → 4`. | **Bertentangan di dalam dokumen lama sendiri** — menunggu konfirmasi |
| Hasil parsial dan cetak ulang | Belum dijawab; tercatat sebagai pertanyaan audit (butir 7). | Menunggu konfirmasi |
| Pemakaian bahan | Operator memilih roll atau potongan sisa, mengisi lebar/panjang, sistem memotong `stok_pakai` sebesar luas. Sisa bersih → `bahan_sisa` (0 Tersedia, 1 Tercetak Kembali); margin terbuang/cacat → `bahan_limbah` (jenis 0 Operasional, 1 Lainnya, 2 Cacat Cetak, 3 Mesin Error). Material dipotong saat `nota_isi.status` menjadi 4. | Sebagian; waktu potong material perlu konfirmasi |
| Nomor file cetak | Tidak ada kolom nomor pada tabel `cetak`. | Menunggu konfirmasi |
| Siapa membuat pekerjaan | "operator atau penjadwal" membuat pekerjaan dan memilih jalur Internal/Mitra. | Perlu disesuaikan dengan peran nyata (kepala produksi atau operator) |

## 2. Ketidaksesuaian dengan keputusan baru

| # | Topik | Dokumen lama | Keputusan baru di `dokumen/` | Status |
|---|---|---|---|---|
| 1 | Letak status produksi | batch (`07`) atau `nota_isi` (`03`) | `K-44` SPK 1:1 dengan nota | ditunda sesuai `K-62`, dibahas setelah alur produksi dan inventori |
| 2 | Relasi item dan file cetak | many-to-many + kuantitas per alokasi | cukup status dan keterangan; gagal cetak dan cetak ulang sebagai teknis lapangan | disederhanakan (`K-61`), tetapi skema dipersiapkan agar tidak perombakan total |
| 3 | Kategori produk | `produk.kategori` 0 Internal / 1 Eksternal / 2 Jasa | jalur bukan kategori produk (`K-52`); master `mitra` (`K-53`) | dokumen lama sudah tidak dipakai |
| 4 | Konvensi rumus | `bahan_jenis.rumus` 0 luas / 1 qty | data VBA memakai 1 luas / 2 qty | masih terbuka |
| 5 | Pembulatan nilai | ke atas kelipatan 500 | ke atas kelipatan 500 (`K-56`) | selesai; contoh data diperiksa saat migrasi |
| 6 | Harga minimum | toggle per baris `nota_isi.harga_min` | tetap toggle per baris (`K-57`) | selesai |
| 7 | Waktu potong stok | material dipotong saat status item menjadi 4 | bahan dipotong saat proses mesin dan dipicu tabel cetak (`K-60`) | arah baru disepakati; rincian dibahas pada sesi produksi dan inventori |
| 8 | Bentuk stok | `bahan_stok` per roll + `material_stok` agregat; `bahan_jenis.kategori` 0 bahan / 1 material | belum diputuskan; mesin tanpa sisa/limbah (`K-55`) langsung mengurangi `bahan_stok` | terbuka (sesi persediaan) |
| 9 | Cara CS memilih | master `bahan_jenis` tanpa dimensi roll | memilih produk (`K-58`); nama bahan pada item lama dapat berupa teks bebas (`K-59`) | selesai |
| 10 | Berkas file cetak | `cetak.lokasi` menyimpan path/link, tanpa unggah berkas | belum diputuskan | terbuka (sesi produksi) |
| 11 | Tabel cetak sebagai poros | `cetak` + `cetak_isi` menentukan status item, pemotongan `bahan_stok`, serta kemunculan `bahan_sisa`/`bahan_limbah`; kolom penanda (`is_cetak`) dan tabel baru tetap dimungkinkan | `K-64`, `K-65`, `K-66` | dibahas berdasarkan audit yang sudah ada; terjadinya tabel baru tetap dimungkinkan |
| 12 | Rantai order bahan | `bahan_jenis` -> `bahan` -> `bahan_order`/`bahan_order_isi` -> `bahan_stok` + `material_stok`; satu order dapat memuat bahan (roll/rim) dan material (rangka) sekaligus | `K-68` | sesuai dokumen lama §3.1 |
| 13 | Stok dinamis versus statis | `bahan_stok` per roll/paket; `material_stok` agregat per jenis; keduanya dari `bahan_order` | `K-69` | sesuai dokumen lama |
| 14 | Penentu sisa versus limbah | operator menentukan `bahan_sisa` layak/tidak; `bahan_limbah` otomatis dari tabel `mesin` | `K-70` | **berbeda**: dokumen lama mencatat `bahan_limbah.jenis` manual dan tidak punya tabel `mesin` berukuran |
| 15 | Kaidah sisa pasti ada limbah | satu baris `cetak` menghasilkan tepat satu dari `bahan_sisa` / `bahan_limbah` / tidak ada; cabang sisa vs limbah dipilih oleh lebar sisa vs `min_lebar`; operasional tanpa SPK cukup ditandai habis (`K-76`); `mesin.print_area = 0` berarti langsung habis tanpa kolom baru | `K-34`, `K-71`, `K-75`, `K-76` (Opsi A dikunci) | ketentuan baru; celah dokumen lama (semua mesin menghasilkan sisa) |
| 16 | Satuan dan kode stok | `isi_paket` + `satuan_1`/`satuan_2` tetap dipakai; manual: `bahan_jenis.kode`, `bahan.kode`; generate: `bahan_stok.kode` = `{bahan.kode}-{order_id}-{urut}` (contoh `FLX-280-3260-1-001`) | `K-72`, `K-73` | sesuai dokumen lama; contoh `FLX280-202612-0001` tidak dipakai |
| 17 | Koreksi stok | admin gudang/kepala produksi, wajib alasan + sebelum/sesudah; mencakup rusak dari supplier (bukan limbah); CRUD ditunda; siapkan satu tabel log generik | `K-74` | ketentuan baru; dokumen lama tidak membahas koreksi |

## 3. Catatan

- Bagian dokumen lama yang **tidak boleh disalin**: status produksi pada
  `nota_isi`, kategori produk Internal/Eksternal/Jasa (istilah lama), dan pemotongan stok
  material yang bergantung pada status item.
- Bagian yang **layak dipertimbangkan**: pemisahan `bahan_jenis` (jenis, tanpa
  dimensi roll) dan `bahan` (paket fisik), pemisahan perilaku bahan cetak dan
  material, `bahan_stok` per roll dengan kode unik, `bahan_sisa` dengan status
  Tersedia/Tercetak Kembali, `bahan_limbah` beserta jenisnya, serta penggunaan
  potongan sisa sebagai sumber cetak.
- Dokumen lama tidak memuat: finishing penambah ukuran, nomor file cetak,
  kuantitas hasil, mekanisme cetak ulang, **tabel `mesin` berukuran**, dan
  aturan limbah otomatis dari `mesin` (`K-70`).
- Verifikasi pemilik (tiga poin bahan): (1) rantai order roll/rim/rangka
  **sesuai** dokumen lama §3.1; (2) pemisahan `bahan_stok` dinamis vs
  `material_stok` statis dari `bahan_order` yang sama **sesuai** dokumen lama;
  (3) penentu sisa oleh operator vs limbah otomatis dari `mesin` **berbeda**
  — dokumen lama mencatat `bahan_limbah.jenis` manual dan tidak punya tabel
  `mesin` berukuran. Selain itu dokumen lama (§1.1) mengasumsikan **semua**
  bahan menghasilkan sisa/limbah, sedangkan keputusan baru (`K-55`) mesin
  seperti Copy Colour A3+, press mug, dan sablon kaos langsung mengurangi
  `bahan_stok` tanpa sisa/limbah. Kaidah yang disepakati: satu baris `cetak`
  menghasilkan tepat satu dari `bahan_sisa` / `bahan_limbah` / tidak ada
  (`K-34`, `K-75`); penanda `print_area = 0` sudah dikunci (`K-71`, Opsi A).
- Kebijakan `dokumen_lama/` + `app/Database/Migrations/2026-04-07-043304_CreateDigitalPrintingTables.php`:
  satu kesatuan proyek buntu; tetap dipakai sebagai bahan pembanding sampai
  dokumentasi baru dianggap final (tidak ambigu, struktur dan alur jelas),
  lalu dihapus bersamaan. Yang sudah benar dipakai, yang perlu disesuaikan diperjelas,
  sisanya tidak digunakan.

## 4. Konteks Proyek (Terminologi)

1. **Aplikasi VBA+MDE**: Sistem Excel VBA lama yang saat ini berjalan dan menjadi acuan utama migrasi.
2. **Aplikasi lama (Portal-MA)**: Proyek *intermediate* yang gagal karena kebuntuan arsitektur/dokumentasi saat tahap CRUD. Tidak digunakan.
3. **Aplikasi baru (digital-printing)**: Sistem CodeIgniter 4 saat ini yang dibangun sebagai pengganti total sistem VBA+MDE.

---

## 5. Penyebab kebuntuan proyek lama (keterangan pemilik proyek)

1. **Status barang** semula berada pada tabel nota; solusi yang dicoba adalah
   memindahkannya ke `nota_isi`.
2. **Kategori Internal/Eksternal/Jasa (istilah lama) pada tabel produk**; solusi yang dicoba
   adalah membuat tabel `mitra` yang serupa `konsumen` dan `supplier`.
3. Pengerjaan terhenti pada bagian produk karena jalur cetak bersifat
   fleksibel:
   - CS dapat menentukan saat nota dibuat bahwa suatu produk pasti dikerjakan
     mitra;
   - operator atau kepala produksi dapat memindahkan pekerjaan ke mitra karena
     mesin error, deadline mendesak, atau kendala teknis lainnya, padahal
     rencana awalnya dikerjakan sendiri.
4. Akibatnya kategori jalur **tidak boleh** melekat pada produk; jalur dicatat
   pada pekerjaan (`K-52`), dan pemisahan cetak sendiri dengan mitra tetap
   diperlukan karena memengaruhi `bahan_stok`, `bahan_sisa`, dan `bahan_limbah`
   (`K-54`). Tabel `cetak` menjadi poros: status `nota_isi`, pemotongan
   `bahan_stok`, kemunculan `bahan_sisa`/`bahan_limbah`, kolom penanda
   (`is_cetak`), serta kemungkinan tabel baru dibahas berdasarkan audit yang
   sudah ada (`K-64`, `K-65`, `K-66`). Kaidah keluaran sisa/limbah mengikuti
   `K-75`.
5. Mesin yang tidak menghasilkan sisa/limbah (Copy Colour A3+, press mug,
   sablon kaos) langsung mengurangi `bahan_stok` (`K-55`).
