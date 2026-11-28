# Sample Bahan Digital Printing

Daftar bahan pada dokumen ini dapat dijadikan rujukan dalam membangun Aplikasi Digital Printing. Dimana setiap bahan memiliki karakteristik sendiri berdasarkan tipe mesin. Catatan Penting: Data informasi dibawah ini adalah data produk Digital printing. 

## Keterangan Kode Mesin

| Nama | Tipe Mesin | Keterangan |
|-|-|-|
| Outdoor | Mesin outdoor (eco-solvent / solvent) | Untuk bahan yang membutuhkan daya tahan lebih baik terhadap cuaca dan penggunaan luar ruangan. |
| Indoor | Mesin indoor (dye / pigment / UV indoor) | Untuk hasil cetak dengan detail dan warna tinggi, umumnya digunakan di dalam ruangan. |
| UV | Mesin cetak UV (varian Indoor, bahan tertutup) | Bahan khusus UV bersifat tertutup: bahan UV tidak dipakai pada mesin Indoor/Outdoor, dan sebaliknya. Dipisah sebagai tipe tersendiri agar antrian dan kompatibilitas bahan tepat (`K-101`). |
| Cutting | Mesin cutting sticker (plotter) | Untuk memotong bahan berperekat atau bahan khusus tanpa mencetak gambar. |
| Copy Colour | Mesin digital colour copy A3+ | Untuk mencetak media lembaran menggunakan mesin toner digital. |
| Press Mug | Mesin press mug (sublimasi mug) | Untuk mencetak desain sublimasi pada mug yang memiliki coating khusus. |
| Press Kaos | Mesin press kaos (sublimasi / DTF / heat press) | Untuk bahan kaos polos yang sesuai dengan jenis transfer atau sablon. |
| Material | Produk material dan paket display | Produk siap jual yang terdiri dari bahan cetak, rangka, aksesori, atau finishing. |

> **Catatan kompatibilitas multi-mesin (`K-100`) — wajib dibaca sebelum mengerjakan CRUD dan frontend.**
> Kolom **Tipe Mesin** pada tabel-tabel di bawah ini boleh berisi **lebih dari satu tipe**, karena satu jenis bahan dapat dipakai pada beberapa mesin sekaligus. Contoh: Flexy `FLX-280` dipakai di **Outdoor + Indoor**, Albatros di **Indoor + UV**, dan Heat Transfer Vinyl di **Cutting + Press Kaos**.
> Di database relasi ini **bukan** satu kolom pada `bahan_jenis`, melainkan tabel pivot **`bahan_jenis_mesin_tipe`** (`bahan_jenis_id`, `mesin_tipe_id`, PK komposit, `ON DELETE CASCADE`).
> Konsekuensi implementasi:
> - Form **Jenis Bahan** memakai *checkbox* `mesin_tipe_id[]`, bukan dropdown tunggal. Bahan produksi (`kategori = 0`) wajib punya minimal satu tipe; material (`kategori = 1`) tidak boleh punya tipe.
> - Dropdown pemilihan bahan (nota, order, cetak), filter tabel, dan validasi **wajib** membaca pivot — bukan kolom pada `bahan_jenis`. Contoh: "bahan yang boleh dipakai mesin Indoor" = `WHERE mesin_tipe_id = <Indoor>`.
> - Satu bahan harus muncul pada **semua** tipe pasangannya (Flexy tampil untuk operator Outdoor maupun Indoor).
> - Saat jenis bahan diubah tipe mesinnya, baris pivot lama harus diganti (sync), bukan ditambah, agar tidak menumpuk.

---

# 1. Bahan Outdoor atau Indoor

Bahan pada kategori ini dapat digunakan pada mesin outdoor maupun indoor tertentu. Kompatibilitas tetap perlu disesuaikan dengan jenis tinta dan tipe mesin.

| Kode | Nama Bahan | GSM | Ukuran Roll | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|-|
| FLX-280 | Flexy China 280 | 280 | 3.2 x 60 m | 1 roll = 192 m² | 5.800/m² | 1.299.200 | Outdoor, Indoor |
| FLX-280-3270 | Flexy China 280 | 280 | 3.2 x 70 m | 1 roll = 224 m² | 5.800/m² | 1.299.200 | Outdoor, Indoor |
| FLX-280-2260 | Flexy China 280 | 280 | 2.2 x 60 m | 1 roll = 192 m² | 5.800/m² | 1.113.600 | Outdoor, Indoor |
| FLX-280-2270 | Flexy China 280 | 280 | 2.2 x 70 m | 1 roll = 224 m² | 5.800/m² | 1.299.200 | Outdoor, Indoor |
| FLX-300-3260 | Flexy China 300 | 300 | 3.2 x 60 m | 1 roll = 192 m² | 6.300/m² | 1.209.600 | Outdoor, Indoor |
| FLX-300-3270 | Flexy China 300 | 300 | 3.2 x 70 m | 1 roll = 224 m² | 6.300/m² | 1.411.200 | Outdoor, Indoor |
| FLX-300-2260 | Flexy China 300 | 300 | 2.2 x 60 m | 1 roll = 192 m² | 6.300/m² | 1.209.600 | Outdoor, Indoor |
| FLX-300-2270 | Flexy China 300 | 300 | 2.2 x 70 m | 1 roll = 224 m² | 6.300/m² | 1.411.200 | Outdoor, Indoor |
| FLX-340-3260 | Flexy China 340 | 340 | 3.2 x 60 m | 1 roll = 192 m² | 8.500/m² | 1.632.000 | Outdoor, Indoor |
| FLX-340-3270 | Flexy China 340 | 340 | 3.2 x 70 m | 1 roll = 224 m² | 8.500/m² | 1.904.000 | Outdoor, Indoor |
| FLX-340-2260 | Flexy China 340 | 340 | 2.2 x 60 m | 1 roll = 192 m² | 8.500/m² | 1.632.000 | Outdoor, Indoor |
| FLX-340-2270 | Flexy China 340 | 340 | 2.2 x 70 m | 1 roll = 224 m² | 8.500/m² | 1.904.000 | Outdoor, Indoor |
| FLX-440-3270 | Flexy Korea | 440 | 3.2 x 70 m | 1 roll = 224 m² | 13.000/m² | 2.288.000 | Outdoor, Indoor |
| FLX-510-3270 | Flexy Korea | 510 | 3.2 x 70 m | 1 roll = 224 m² | 15.000/m² | 3.360.000 | Outdoor, Indoor |
| FLX-510-3270 | Flexy Jerman | 510 | 3.2 x 70 m | 1 roll = 224 m² | 18.000/m² | 4.032.000 | Outdoor, Indoor |
| BL-440-3250 | Flexy Backlit | 440 | 3.2 x 50 m | 1 roll = 160 m² | 18.000/m² | 2.880.000 | Outdoor, Indoor |
| PVC-300-152 | PVC Banner | 300 | 1.52 x 50 m | 1 roll = 76 m² | 20.000/m² | 1.520.000 | Outdoor, Indoor |
| OWV-120-127 | One Way Vision | 120 | 1.27 x 50 m | 1 roll = 63.5 m² | 38.000/m² | 2.413.000 | Outdoor, Indoor |
| FLOOR-150-127 | Floor Sticker | 150 | 1.27 x 30 m | 1 roll = 38.1 m² | 75.000/m² | 2.857.500 | Outdoor, Indoor |

> Catatan luas bahan 2.2 m:
> Dalam data aplikasi ini, paket mengikuti data bisnis awal, yaitu 192 m² atau 224 m². Luas geometris aktual 2.2 x 60 m adalah 132 m² dan 2.2 x 70 m adalah 154 m².

---

# 2. Bahan Khusus Mesin Indoor

Bahan berikut diprioritaskan untuk mesin indoor atau mesin yang menggunakan tinta dye, pigment, UV, atau tinta foto. Sebagian bahan dapat digunakan pada mesin tertentu saja.

| Kode | Nama Bahan | GSM | Ukuran Roll | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|-|
| ALB-210-127 | Albatros Standard | 210 | 1.27 x 50 m | 1 roll = 63.5 m² | 25.000/m² | 1.587.500 | Indoor, UV |
| ALB-210-152 | Albatros Standard | 210 | 1.52 x 50 m | 1 roll = 76 m² | 25.000/m² | 1.900.000 | Indoor, UV |
| ALB-PREM-127 | Albatros Premium | 210 | 1.27 x 50 m | 1 roll = 63.5 m² | 35.000/m² | 2.222.500 | Indoor, UV |
| ALB-PREM-152 | Albatros Premium | 210 | 1.52 x 50 m | 1 roll = 76 m² | 35.000/m² | 2.660.000 | Indoor, UV |
| LUS-260-127 | Luster Photo Paper | 260 | 1.27 x 30 m | 1 roll = 38.1 m² | 35.000/m² | 1.333.500 | Indoor |
| GLO-200-127 | Glossy Photo Paper | 200 | 1.27 x 30 m | 1 roll = 38.1 m² | 30.000/m² | 1.143.000 | Indoor |
| BLF-180-127 | Backlit Film | 180 | 1.27 x 30 m | 1 roll = 38.1 m² | 45.000/m² | 1.714.500 | Indoor, UV |
| CAN-260-127 | Canvas | 260 | 1.27 x 30 m | 1 roll = 38.1 m² | 55.000/m² | 2.095.500 | Indoor, UV |
| CLOTH-260-152 | Satin Cloth / Banner Cloth | 260 | 1.52 x 50 m | 1 roll = 76 m² | 38.000/m² | 2.888.000 | Indoor |
| PP-180-127 | PP Paper | 180 | 1.27 x 30 m | 1 roll = 38.1 m² | 28.000/m² | 1.066.800 | Indoor |
| SYN-150-127 | Synthetic Paper | 150 | 1.27 x 30 m | 1 roll = 38.1 m² | 38.000/m² | 1.447.800 | Indoor, UV |
| WALL-VIN-106 | Wallpaper Vinyl | 150 | 1.06 x 50 m | 1 roll = 53 m² | 45.000/m² | 2.385.000 | Indoor, UV |
| WALL-NW-106 | Wallpaper Non-Woven | 150 | 1.06 x 50 m | 1 roll = 53 m² | 55.000/m² | 2.915.000 | Indoor |

---

# 3. Bahan Cutting Sticker atau Plotter

Bahan ini digunakan pada mesin cutting sticker. Mesin cutting tidak mencetak warna; mesin hanya memotong pola pada bahan.

| Kode | Nama Bahan | Tebal / GSM | Ukuran Roll | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|-|
| CUT-VIN-GLO | Sticker Vinyl Glossy | 100 micron | 1.27 x 50 m | 1 roll = 63.5 m² | 32.000/m² | 2.032.000 | Cutting |
| CUT-VIN-MAT | Sticker Vinyl Matte | 100 micron | 1.27 x 50 m | 1 roll = 63.5 m² | 35.000/m² | 2.222.500 | Cutting |
| CUT-VIN-CLR | Sticker Vinyl Transparan | 80 micron | 1.27 x 50 m | 1 roll = 63.5 m² | 42.000/m² | 2.667.000 | Cutting |
| CUT-VIN-REF | Sticker Reflective | 100 micron | 1.22 x 45 m | 1 roll = 54.9 m² | 65.000/m² | 3.568.500 | Cutting |
| CUT-VIN-HOL | Sticker Hologram | 80 micron | 1.27 x 50 m | 1 roll = 63.5 m² | 55.000/m² | 3.492.500 | Cutting |
| CUT-HTV-BAS | Heat Transfer Vinyl Basic | 80 micron | 50 cm x 25 m | 1 roll = 12.5 m² | 65.000/m² | 812.500 | Cutting, Press Kaos |
| CUT-HTV-GLI | Heat Transfer Vinyl Glitter | 300 micron | 50 cm x 25 m | 1 roll = 12.5 m² | 95.000/m² | 1.187.500 | Cutting, Press Kaos |
| CUT-HTV-FLO | Heat Transfer Vinyl Flock | 500 micron | 50 cm x 25 m | 1 roll = 12.5 m² | 110.000/m² | 1.375.000 | Cutting, Press Kaos |
| CUT-HTV-MET | Heat Transfer Vinyl Metallic | 100 micron | 50 cm x 25 m | 1 roll = 12.5 m² | 85.000/m² | 1.062.500 | Cutting, Press Kaos |
| CUT-MAG | Magnet Sheet | 400 micron | 1.00 x 10 m | 1 roll = 10 m² | 125.000/m² | 1.250.000 | Cutting |

---

# 4. Bahan Mesin Copy Colour A3+

Bahan ini berbentuk lembaran dan dipakai pada mesin digital colour copy ukuran A3 atau A3+.

| Kode | Nama Bahan | Ukuran | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|
| CP-A3-ART | Art Paper Glossy | 33 x 48 cm | 1 rim = 250 lembar | 2.500/lembar | 625.000/rim | Copy Colour |
| CP-A3-MAT | Art Paper Matte | 33 x 48 cm | 1 rim = 250 lembar | 2.800/lembar | 700.000/rim | Copy Colour |
| CP-A3-CT | Coated Paper | 33 x 48 cm | 1 rim = 250 lembar | 3.200/lembar | 800.000/rim | Copy Colour |
| CP-A3-OP | HVS Premium | 33 x 48 cm | 1 rim = 250 lembar | 1.800/lembar | 450.000/rim | Copy Colour |
| CP-A3-IV | Ivory Paper | 33 x 48 cm | 1 rim = 250 lembar | 3.500/lembar | 875.000/rim | Copy Colour |
| CP-A3-BC | Brief Card | 33 x 48 cm | 1 rim = 250 lembar | 2.500/lembar | 625.000/rim | Copy Colour |
| CP-A3-SYN | Synthetic Paper | 33 x 48 cm | 1 rim = 100 lembar | 7.500/lembar | 750.000/rim | Copy Colour |
| CP-A3-VIN | Sticker Vinyl | 32 x 45 cm | 1 pack = 100 lembar | 12.500/lembar | 1.250.000/rim | Copy Colour |
| CP-A3-CLR | Sticker Transparan | 32 x 45 cm | 1 pack = 100 lembar | 15.000/lembar | 1.500.000/rim | Copy Colour |
| CP-A3-GLD | Sticker Gold / Silver | 32 x 45 cm | 1 pack = 100 lembar | 18.000/lembar | 1.800.000/rim | Copy Colour |
| CP-A3-CAN | Canvas Sheet | 32 x 45 cm | 1 pack = 50 lembar | 18.000/lembar | 900.000/rim | Copy Colour |

---

# 5. Gelas Polos untuk Press atau Sablon Mug

Harga berikut adalah harga referensi barang polos, belum termasuk biaya cetak. Untuk sublimasi, mug harus memiliki lapisan coating sublimasi.

| Kode | Nama Produk | Tipe / Spesifikasi | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|
| MUG-11-WHT | Mug Keramik Putih | Coating sublimasi standar | 1 dus = 10 pcs | 12.000 | 120.000/dus | Press Mug |
| MUG-11-PREM | Mug Keramik Premium | Coating sublimasi premium | 1 dus = 10 pcs | 18.000 | 180.000/dus | Press Mug |
| MUG-11-INS | Mug Keramik Inside Color | Bagian dalam berwarna | 1 dus = 10 pcs | 22.000 | 220.000/dus | Press Mug |
| MUG-11-MAGIC | Magic Mug | Lapisan berubah warna saat panas | 1 dus = 10 pcs | 35.000 | 350.000/dus | Press Mug |
| MUG-15-WHT | Mug Keramik Putih Besar | Coating sublimasi | 1 dus = 10 pcs | 22.000 | 220.000/dus | Press Mug |
| MUG-GLS-11 | Gelas Kaca Coating | Coating sublimasi | 1 dus = 10 pcs | 25.000 | 250.000/dus | Press Mug |
| MUG-ENM-11 | Enamel Mug Coating | Lapisan sublimasi | 1 dus = 10 pcs | 32.000 | 320.000/dus | Press Mug |
| MUG-TRVL | Travel Mug Coating | Stainless coating sublimasi |1 dus = 10 pcs | 55.000 | 550.000/dus | Press Mug |

> Merek yang dapat digunakan dalam database:
> Generic, AAA, A-One, Rhinotec, dan produk OEM distributor lokal.
> Untuk sample database, simpan merek sebagai data terpisah agar harga setiap pemasok dapat dibandingkan.

---

# 6. Kaos Polos untuk Press atau Sablon

Jenis kaos harus dipilih berdasarkan metode produksinya. Kaos cotton umumnya cocok untuk DTF, heat transfer, atau sablon, sedangkan sublimasi paling aman pada bahan polyester berwarna putih atau terang.

| Kode | Nama Produk | Bahan / Tipe | Gramasi | Ukuran | Satuan Stok | Harga Satuan | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|-|-|
| TSH-CTN-24 | Kaos Cotton Combed 24s | Cotton combed | 170–180 gsm | S–XXL | 1 pcs | 35.000 | 350.000/10 pcs | Press Kaos |
| TSH-CTN-30 | Kaos Cotton Combed 30s | Cotton combed | 140–150 gsm | S–XXL | 1 pcs | 32.000 | 320.000/10 pcs | Press Kaos |
| TSH-CTN-20 | Kaos Cotton Combed 20s | Cotton combed | 190–200 gsm | S–XXL | 1 pcs | 42.000 | 420.000/10 pcs | Press Kaos |
| TSH-CVC | Kaos CVC | Cotton viscose | 160–180 gsm | S–XXL | 1 pcs | 38.000 | 380.000/10 pcs | Press Kaos |
| TSH-POLY | Kaos Polyester | Polyester | 160–180 gsm | S–XXL | 1 pcs | 30.000 | 300.000/10 pcs | Press Kaos |
| TSH-DRY | Kaos Dry Fit | Polyester quick dry | 140–160 gsm | S–XXL | 1 pcs | 38.000 | 380.000/10 pcs | Press Kaos |
| TSH-RAGLAN | Kaos Raglan | Cotton combed / CVC | 160–180 gsm | S–XXL | 1 pcs | 42.000 | 420.000/10 pcs | Press Kaos |
| TSH-OVERSIZE | Kaos Oversize | Cotton combed | 220–240 gsm | M–XXL | 1 pcs | 65.000 | 650.000/10 pcs | Press Kaos |
| TSH-POLO | Polo Shirt | Cotton pique | 200–220 gsm | S–XXL | 1 pcs | 65.000 | 650.000/10 pcs | Press Kaos |
| TSH-BLACK | Kaos Cotton Hitam | Cotton combed | 170–180 gsm | S–XXL | 1 pcs | 38.000 | 380.000/10 pcs | Press Kaos |

> Merek atau tipe yang dapat digunakan dalam database:
> Gildan, Anvil, Cottonink basic, Stanley/Stella, MOKA, Be Nice, dan produk OEM lokal.
> Nama merek sebaiknya tidak disamakan dengan jenis bahan karena satu merek dapat memiliki beberapa gramasi dan model.
>
> **Catatan kategori Mug dan Kaos (`K-103c`).** Mug dan Kaos adalah **bahan dinamis** (`bahan_jenis.kategori = 0`, `rumus = 1` perkalian qty), **bukan** material. Alasannya: keduanya tetap butuh antrian mesin press (Press Mug / Press Kaos), sedangkan material (`kategori = 1`) dilewati antrian produksi. Kolom `gsm` serta `lebar`/`panjang` diisi `0` karena tidak memakai ukuran roll; pembeda antar varian cukup pada `nama` (contoh: `Kaos hitam XL`, `Mug putih lokal`). Stok per dus/pack dicatat lewat `bahan_stok`. `kategori = 1` hanya untuk rangka/aksesori paket (X-Banner, tripod, frame) yang memakai `material_stok`.

---

# 7. Material Paket Penjualan

Material di bawah ini merupakan produk atau paket siap jual. Harga mencakup bahan cetak dan komponen utama, tetapi dapat berbeda berdasarkan jenis rangka, finishing, laminasi, dan biaya desain.

| Kode | Nama Material | Ukuran | Bahan Cetak | Isi Paket | Harga/unit | Harga Paket | Tipe Mesin |
|-|-|-|-|-|-|-|-|
| MAT-XB-60160 | X-Banner Standard | 60 x 160 cm | Flexy / Albatros | Cetak + rangka X-banner | 75.000 | 110.000 | Outdoor, Indoor |
| MAT-XB-80180 | X-Banner Large | 80 x 180 cm | Flexy / Albatros | Cetak + rangka X-banner | 110.000 | 160.000 | Outdoor, Indoor |
| MAT-YB-60160 | Y-Banner Standard | 60 x 160 cm | Flexy / Albatros | Cetak + rangka Y-banner | 85.000 | 125.000 | Outdoor, Indoor |
| MAT-YB-80180 | Y-Banner Large | 80 x 180 cm | Flexy / Albatros | Cetak + rangka Y-banner | 125.000 | 180.000 | Outdoor, Indoor |
| MAT-RB-60160 | Roll Banner Standard | 60 x 160 cm | Albatros | Cetak + tabung roll banner | 150.000 | 225.000 | Indoor, UV |
| MAT-RB-80180 | Roll Banner Large | 80 x 180 cm | Albatros | Cetak + tabung roll banner | 210.000 | 300.000 | Indoor, UV |
| MAT-RB-85200 | Roll Banner Premium | 85 x 200 cm | Albatros Premium | Cetak + rangka premium | 275.000 | 400.000 | Indoor, UV |
| MAT-DB-60160 | Door Banner | 60 x 160 cm | Albatros / Flexy | Cetak + rangka door frame | 250.000 | 385.000 | Outdoor, Indoor |
| MAT-TRI-60160 | Tripod Banner | 60 x 160 cm | Albatros | Cetak + tripod | 180.000 | 275.000 | Indoor |
| MAT-BG-100200 | Backdrop Stand | 100 x 200 cm | Flexy / Albatros | Cetak + rangka backdrop | 350.000 | 550.000 | Outdoor, Indoor |
| MAT-BG-200200 | Backdrop Large | 200 x 200 cm | Flexy / Albatros | Cetak + rangka backdrop | 650.000 | 950.000 | Outdoor, Indoor |
| MAT-FLAG-60160 | Mini Flag Banner | 60 x 160 cm | Kain / satin cloth | Cetak + tiang + kaki | 125.000 | 200.000 | Indoor |
| MAT-POP-240 | Pop Up Display | 240 x 240 cm | Fabric / albatros | Cetak + frame pop-up | 1.500.000 | 2.250.000 | Indoor |
| MAT-STAND-A3 | Standing Poster A3 | A3 | Art paper / albatros | Cetak + frame berdiri | 75.000 | 125.000 | Indoor, Copy Colour |
| MAT-POSTER-A3 | Poster A3 | A3 | Art paper / PP paper | Cetak poster | 15.000 | 25.000 | Indoor, Copy Colour |
| MAT-POSTER-A2 | Poster A2 | A2 | Albatros / PP paper | Cetak poster | 45.000 | 75.000 | Indoor |
