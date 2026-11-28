## db_umum.mde

Merupakan database untuk master data seperti: tbl_bahan, tbl_harga, tbl_konsumen dan lainnya.

### tbl_bahan

Merupakan daftar bahan berikut harga dan rumus yang nantinya akan dijadikan sebagai tabel `produk`.
Kolom tabel `L dan P` artinya Lebar dan Panjang yang digunakan sebagai input nota. Untuk rumus:
- 1: Perkalian Luas = Lebar x Panjang x Qty x Harga
- 2: Perkalian Qty = Qty x Harga

### tbl_harga

Tabel ini nantinya akan dijadikan tabel `harga_tipe` dan `harga_khusus` dimana konsumen dengan harga produk tertentu terdapat harga khusus.
Ini kurang efektif karena tidak ada grup harga untuk Corporate. Sehingga `tbl_harga` ini lebih ke `harga_khusus`.

### tbl_konsumen

Kolom `tbl_konsumen.kategori` jika Retail =  `tbl_bahan.Harga`, Corporate = `tbl_harga.Harga`.

### tbl_satuan

Tabel ini hanya digunakan untuk `db_laporan.mde`.

### tbl_tahun & tbl_update

Tabel ini tidak terpakai.

## db_nota.mde

Merupakan database untuk menyimpan transaksi nota saja.

### nota_data & nota_isi

Pada tabel `nota_data` dan `nota_isi` ini tidak memiliki ID. Hanya menggunakan kolom `Nota` sebagai `ID`.
Tabel `nota_data` ini meliputi:
- Header Nota = dari kolom `Nota` sampai `Status`
- Pembayaran Nota = dari kolom `Tanggal_1` sampai `Jumlah_2`
- Pengambilan Barang = kolom `Barang` dan `Tgl_ambil`
- Untuk pembayaran nota kurang fleksibel, karena terbatas hanya bisa dua kali pembayaran dan sempat jadi masalah karena maksimal dua kali pembayaran.

## db_laporan.mde

Merupakan database untuk menyimpan transaksi laporan saja.

### laporan_data & laporan_isi

Konsepnya sama seperti tabel nota_*, hanya saja kolom Tanggal dijadikan sebagai relasi.
Adapun kolom `laporan_isi.id` tujuannya supaya bisa edit/delete pada data tertentu.

### Keterangan

- Alasan kenapa terdapat 3 (tiga) file .mde karena dikhawatirkan limit pada file .mde
- Banyak kolom tabel selalu jadi snapshot karena dabatase berada diluar (beda file .mde)

---

## Hasil audit struktur (dibaca read-only via ACE.OLEDB.16.0)

> Sumber: `db_umum-struktur.txt`, `db_nota-struktur.txt`, dan
> `db_laporan-struktur.txt` di folder yang sama. Data contoh dibatasi 10 baris
> per tabel agar hemat token. Setelah bagian ini terisi, berkas `.mde` tidak
> perlu dibaca ulang.

### db_umum.mde

**tbl_bahan** — PK `ID`, unik `Bahan`.

| Kolom | Tipe Access | Catatan |
|---|---|---|
| ID | Integer | primary key |
| Bahan | Text(255) | unik; nama produk/bahan |
| L | Text(255) | lebar default, disimpan sebagai teks |
| P | Text(255) | panjang default, disimpan sebagai teks |
| Harga | Integer | harga per satuan/luas |
| Rumus | Integer | 1 = L x P x Qty x Harga, 2 = Qty x Harga |

Contoh: `Flexy 340 | 1 | 1 | 28000 | 1`, `X-Banner 340gr + Rangka | 0.6 | 1.6 | 78000 | 2`.

**tbl_harga** — PK `ID`, kolom `ID_Nama`, `ID_Bahan`, `Harga` (semua Integer).
Contoh: `15 | 13 | 9 | 85000`, `36 | 26 | 9 | 85000`. Belum dipastikan apakah
`ID_Nama` menunjuk `tbl_konsumen.ID`.

**tbl_konsumen** — PK `ID`, unik `Nama` dan `ID`. Kolom: `Nama` Text(255),
`Whatsapp` Text(255), `Kategori` Text(255) (contoh nilai `Corporate`),
`Member` Text(255) (banyak NULL).

**tbl_satuan** — PK `ID`, unik `Nama` dan `ID`. Contoh: Bahan, Box, Buah, Dus,
Karung, Lembar, Lusin, Meter, Nota, Pak. Dipakai `db_laporan.mde`.

**tbl_tahun** — kosong, tidak terpakai.
**tbl_update** — catatan versi aplikasi; contoh terakhir `1.9.19 | 2/4/2026`.

### db_nota.mde

**nota_data** — PK `Nota` (Integer, tanpa auto-number), indeks non-unik `Nama`.

| Bagian | Kolom |
|---|---|
| Header | Nota, Tanggal, Nama, Subtotal, Diskon, Net_Total, Bayar, Sisa, Status |
| Pembayaran (maksimum dua) | Tanggal_1, Metode_1, Jumlah_1, Tanggal_2, Metode_2, Jumlah_2 |
| Pengambilan barang | Barang, Tgl_Ambil |

- `Nama` menyimpan **nama konsumen sebagai teks**, bukan ID konsumen.
- `Status` contoh `Lunas`; `Metode_*` contoh `Tunai` dan `Transfer`.
- `Diskon` SmallInt; `Barang` Text(10) (contoh NULL); `Tgl_Ambil` Date (contoh NULL).
- Contoh dua pembayaran: nota `12133` membayar 50.000 (12/30/2022, Tunai) dan
  15.000 (1/2/2023, Tunai) untuk Net_Total 65.000.

**nota_isi** — tanpa primary key, hanya indeks non-unik `Nota`. Kolom: `Nota`,
`Tema`, `Bahan`, `L`, `P`, `Qty`, `Harga`, `Subtotal`.

- `Bahan` disimpan sebagai **teks nama bahan**, bukan ID.
- `L`, `P`, `Qty` bertipe Double; `Harga` dan `Subtotal` Integer.
- Cacat data: nama kolom pertama (`Nota`) mengandung karakter BOM (U+FEFF).
- Contoh: `12847 | Banner Tanah Kavling | Flexy 300 | 0.6 | 1 | 2 | 18000 | 22000`
  (0.6 x 1 x 2 x 18000 = 21.600, tercatat 22.000).

### db_laporan.mde

**laporan_data** — PK `Tanggal`. Kolom: Tanggal, Pemasukan, Pengeluaran,
Pendapatan, Transfer, Tunai, Diserahkan, Diterima, Diketahui (tiga terakhir Text).

- Contoh 1/2/2023: Pemasukan 1.416.000, Pengeluaran 50.000, Pendapatan
  1.366.000, Transfer 1.022.000, Tunai 344.000.
- Terlihat pola: `Pendapatan = Pemasukan - Pengeluaran` dan
  `Pendapatan = Transfer + Tunai`.

**laporan_isi** — tanpa primary key, indeks non-unik `Tanggal`. Kolom: Tanggal,
Nota (Text), Nama, Qty (Byte), Satuan, Harga, Pemasukan, Pengeluaran,
Keterangan, `id` (Integer).

- `Nota` di sini bertipe **Text**, berbeda dari `nota_data.Nota` yang Integer.
- `Qty` bertipe Byte sehingga terbatas maksimum 255.
- `Keterangan` dipakai sebagai keterangan pembayaran: `Tunai - Lunas`,
  `Transfer - Lunas`, `Transfer`, atau NULL.
- Terdapat baris pengeluaran yang bukan nota, contoh
  `2001 | Lap Kain | Karung | 50.000 (Pengeluaran)`.

---

## Temuan data periode 2026 (penerapan baru)

Dibaca memakai filter tahun/bulan dan agregasi, bukan seluruh isi tabel.

### Sebaran data

| Tabel | 2023 | 2024 | 2025 | 2026 (sampai 4 April) |
|---|---:|---:|---:|---:|
| `nota_data` | 1.599 | 2.009 | 2.080 | 540 |
| `laporan_isi` | 1.920 | 2.049 | 2.249 | 553 |

- Nomor nota **tidak direset per tahun**: nota pertama 2026 adalah `17956`
  (5/1/2026) dan nota terakhir yang terbaca `18495`.
- Baris laporan mengikuti tanggal **pembayaran**, sehingga nota tahun
  sebelumnya dapat muncul di laporan tahun berikutnya (contoh nota `17829`
  muncul pada laporan 6/1/2026).

### Nilai kolom `nota_data` sepanjang 2026 (540 nota)

| Kolom | Nilai (jumlah kemunculan) |
|---|---|
| `Status` | Lunas (505), Belum DP (31), Hapus (4) |
| `Barang` | Belum (274), Sudah (262), NULL (4) |
| `Metode_1` | Tunai (257), Transfer (248), NULL (35) |

- `Tgl_Ambil` terisi ketika `Barang` bernilai `Sudah`.
- Empat nota berstatus `Hapus` memiliki `Barang` NULL.

### Pola `laporan_isi.Keterangan` pada 2026

Pola baku: `{Metode} - {Status bayar} - Bayar ke-{n}`, dengan catatan tambahan
opsional.

| Keterangan | Jumlah |
|---|---:|
| Tunai - Lunas - Bayar ke-1 | 251 |
| Transfer - Lunas - Bayar ke-1 | 210 |
| Transfer - Lunas - Bayar ke-1 QRIS | 41 |
| Tunai - Lunas - Bayar ke-2 | 14 |
| Tunai - Belum Lunas - Bayar ke-1 | 11 |
| Transfer - Lunas - Bayar ke-2 | 8 |
| Transfer - Belum Lunas - Bayar ke-1 | 8 |
| Transfer - Lunas - Bayar ke-2 QRIS | 4 |
| Transfer - Lunas - Bayar ke-1 EDC / Debit / 1QR EDC | 1 masing-masing |
| Tunai - Keterangan | 3 |

- Tidak ditemukan `Bayar ke-3` pada 2026, sesuai batas dua slot pembayaran.
- Satu nota dapat muncul beberapa kali dalam laporan; contoh nota `18268`
  (Alya) tercatat `Bayar ke-1` 500.000 lalu `Bayar ke-2` 436.000.

### Pengeluaran pada laporan 2026

- `laporan_data` 2026: 69 hari laporan, hanya **3 hari** bernilai
  `Pengeluaran > 0`.
- `laporan_isi` 2026: tepat **3 baris** bernilai `Pengeluaran > 0`, sehingga
  `Pengeluaran` pada header = jumlah baris pengeluaran hari itu.
- Mekanisme pengeluaran tetap dipakai, tetapi pada 2026 jarang terjadi.

### Perbandingan dengan pola lama (2023)

- `Barang` pada 2023 masih `NULL`, sedangkan 2026 memakai `Belum`/`Sudah`.
- `Keterangan` pada 2023 sederhana (`Tunai - Lunas`, `Transfer`), sedangkan
  2026 memakai akhiran `Bayar ke-N`.
- `Pengeluaran` pada 2023 sering bernilai lebih dari nol, sedangkan 2026 jarang.

