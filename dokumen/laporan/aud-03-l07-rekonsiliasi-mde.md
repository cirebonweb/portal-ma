# AUD-03 / L-07 — Rekonsiliasi aktual MDE Nota Digital Printing

**Status 5 Desember 2026:** audit baca-saja selesai untuk snapshot yang tersedia; **belum layak cutover atau menghapus lima kolom**. Persetujuan L-07 mencakup audit, bukan impor/implementasi. Angka berikut merupakan agregat dalam rupiah kecuali disebut lain.

## 1. Identitas sumber dan metode

Repo `cirebonweb/portal-ma`, branch `main`. HEAD awal `82f9ba90e959e425e27e5b707f515b3a14770350` adalah [L-06E](aud-03-l06e-audit-legacy.md); remote `main` berada di `fec9f008b8010648084c8ff89c69c27598dff02b`. Fast-forward tanpa autostash hanya membawa tiga perubahan dokumentasi yang sudah diterbitkan. Tidak ada perubahan tracked/staged awal; empat SQL untracked dipertahankan. Acuan: [keputusan L-01–L-07](../05-keputusan-terkonfirmasi.md), [migrasi](../06-migrasi-excel-mde.md), [skema Printing](../03-skema-db-printing.md), [penjelasan MDE](../lampiran/penjelasan-mde.md) dan [audit VBA](../lampiran/vba/audit-source-aplikasi-nota-vba.md). Hub opsional tidak dipakai.

| Lampiran Portal MA | Byte | SHA-256 sebelum = sesudah |
|---|---:|---|
| `db_nota.mde` | 2.727.936 | `31b3d124612782dbe86da938341668435f6ab600563a8e60e3bf5fd5c46ce085` |
| `db_laporan.mde` | 1.228.800 | `17f5db3cfb4817d6568b57be1510d146df840860d5066a82d4163d6396d6b6de` |
| `db_umum.mde` | 499.712 | `4630221bea81280b6724091db4e61d11460dce1ed8c529119558d40a58c50a33` |

Byte lampiran cocok dengan blob baseline dan salinan `digital-printing/dokumen/lampiran`; varian arsip lain berbeda untuk nota/master. Lampiran ini sudah terlacak pada `a9c9e7b8d6561a241db7e45d399a39c8cc03e65f` (28 November 2026, waktu commit), sehingga keberadaannya saat itu terbukti. Metadata modifikasi lokal: laporan 30 September, nota/master 3 Oktober 2026; **bukan** tanggal pengambilan snapshot. Tidak ada bukti ketiga berkas dibekukan secara atomik; konsistensi lintas berkas diuji, tidak diasumsikan. Kandidat di direktori operasional tidak dibuka, sekalipun timestamp nota lebih baru. Snapshot aplikasi Admin dikecualikan. Tidak ada klaim data produksi terkini.

PowerShell 64-bit dan `Microsoft.ACE.OLEDB.16.0`, `Mode=Read;Persist Security Info=False`, pada salinan di direktori pengguna di luar repo dengan atribut file read-only. Hanya `GetOleDbSchemaTable` dan `SELECT COUNT(*)` / `SELECT *` tabel pengguna; koneksi ditutup setiap pembacaan dan SHA diperiksa ulang. [Skrip skema](../lampiran/read-access-schema.ps1) ditinjau, tidak dijalankan apa adanya: mode awal `Share Deny Write` bukan jaminan koneksi `Read` dan default dapat mencetak contoh data. Skrip privat memakai `Read` saja, tanpa fallback. Detail exception, kandidat tanggal dan skrip tersedia privat untuk review berwenang; tidak dikomit.

## 2. Periode dan cakupan

| Tabel | Baris dibaca / populasi | Periode kolom transaksi |
|---|---:|---|
| `nota_data` | 6.228 / 6.228 | 2 Januari 2023–4 April 2026 |
| `nota_isi` | 10.875 / 10.875 | Tidak memiliki tanggal sendiri; lihat relasi header |
| `laporan_data` | 936 / 936 | 2 Januari 2023–4 April 2026 |
| `laporan_isi` | 6.771 / 6.771 | 2 Januari 2023–4 April 2026 |
| `tbl_bahan`, `tbl_harga`, `tbl_konsumen`, `tbl_satuan`, `tbl_tahun`, `tbl_update` | 42, 22, 28, 17, 0, 8 (seluruhnya) | Master/metadata, bukan periode transaksi |

Slot 1 bertanggal: 6.092, 30 Desember 2022–4 April 2026; slot 2: 271, 2 Januari 2023–2 April 2026. Tanggal ambil terisi pada 2.269 nota, 4 Maret 2024–4 April 2026.

| Tahun | Nota | Header laporan | Detail laporan | Pemasukan header / detail | Pengeluaran header / detail |
|---|---:|---:|---:|---:|---:|
| 2023 | 1.599 | 286 | 1.920 | 919.122.520 / 918.672.520 | 5.472.000 / 5.922.000 |
| 2024 | 2.009 | 291 | 2.049 | 626.535.000 / 626.535.000 | 422.000 / 422.000 |
| 2025 | 2.080 | 290 | 2.249 | 570.825.000 / 570.825.000 | 3.264.500 / 3.264.500 |
| 2026 s.d. 4 April | 540 | 69 | 553 | 105.950.000 / 105.950.000 | 45.000 / 45.000 |

## 3. Ringkasan eksekutif

- **6.228/6.228** cocok secara aritmetika `Bayar = nominal slot mentah`. Dengan syarat bukti minimum tanggal, metode dan nominal positif, **6.190 cocok, 0 tidak cocok dengan slot lengkap, 38 belum pasti**. Kekurangan terhadap `Bayar` Rp5.454.000 berasal dari slot tanpa tanggal. Kesetaraan bukan bukti uang fisik, refund nol secara historis, atau kelayakan seluruh ledger.
- **45 nota unik** perlu review kritis pada dua uji inti (38 ketidakpastian ledger + 7 kasus subtotal/detail, tanpa tumpang tindih); **1 header laporan** gagal rekonsiliasi kas dengan detail, dan **81 header** berbeda pada penjumlahan komponen metode. **165 item yatim** dan **396 baris pemasukan tanpa padanan unik** merupakan populasi lain, bukan angka yang bisa dijumlahkan menjadi total pelanggan/transaksi terdampak.
- Snapshot tidak membuktikan shift 2026, saldo pembuka pengambilan per item, HPP historis, atau nominal setoran. Angka sumber dapat dipertahankan tanpa memalsukan peristiwa. Tidak ada kebutuhan struktur baru yang dibuktikan oleh snapshot ini.

## 4. Pemeriksaan L-07A–L-07H

### A — Nota dan pembayaran

`NotaStatus` (`Module1.bas:316–344`) membandingkan subtotal, pembayaran dan total; Hapus diperlakukan terpisah. Formula diskon persen terlihat pada `Module1.bas:255` dan mapping worksheet di audit VBA. Uji `Net_Total` memakai `Subtotal × (100−Diskon)/100` eksak. Seluruh 213 selisih cocok dengan pembulatan **ke atas kelipatan 1.000**, sebagai pola empiris; tidak menyatakan versi formula transaksi atau membulatkan ulang sumber. Selisih 2024: 121 / Rp66.660; 2025: 91 / Rp41.770; 2026: 1 / Rp440. Diskon 0–17%. Total historis Rp2.240.114.820, bayar Rp2.193.072.320, sisa Rp47.042.500. Status: Lunas 6.121, Belum DP 75, Belum Lunas 9, Hapus 23; 23 Hapus memiliki detail dan nominal header nol. Tidak ada lebih bayar atau saldo negatif; status non-Hapus seluruhnya cocok.

98 nota tidak memiliki slot positif (Rp38.035.500 nilai nota; `Bayar=0`); 5.859 memiliki satu slot positif, 271 dua. Jika diterapkan kriteria lengkap: 134 tanpa slot sah minimum, 5.825 satu, 269 dua. Dari 6.401 slot terisi (6.130 slot 1; 271 slot 2) tidak ada nominal negatif, nol atau NULL pada slot terisi; 6.055 slot sepenuhnya kosong, bukan pembayaran nol. Metode pada 6.363 slot lengkap: 3.864 Tunai dan 2.499 Transfer. 38 slot 1 berisi nominal/metode tetapi tanpa tanggal, semuanya pada nota 2023. Setiap kasus punya satu kandidat laporan dari nomor, nominal dan metode tanpa kontradiksi penanda slot 2, tetapi tanpa penanda eksplisit slot 1; 3 kandidat sebelum tanggal nota. Ini bukti silang untuk review, bukan pemberian tanggal otomatis. 6.190 yang cocok mencakup Rp2.187.340.320 bayar header; 38 kasus mencakup bayar header Rp5.732.000, bukan seluruhnya selisih.

70 pembayaran bertanggal mendahului nota (Rp136.890.000; tidak otomatis salah), 81 berada pada tahun sesudah tahun nota (Rp91.133.000), satu urutan tanggal slot 2 lebih awal dari slot 1, dan dua nota hanya punya slot lengkap nomor 2. Ada 15 pasang slot lengkap dengan nominal sama; lima juga sama tanggal dan metode. Urutan sumber dipertahankan, bukan deduplikasi. Tidak ada tabel refund, nilai negatif atau bukti pengeluaran yang teridentifikasi sebagai refund; tidak membentuk refund sintetis. Target `SUM(pembayaran sah)−SUM(refund aktual sah)` hanya mendapat dukungan pada saldo tanpa refund terbukti dan slot lengkap di snapshot; review 38 nota dan kasus ambigu tetap diperlukan. Mapping tender yang disetujui (`uang_terima=uang_bayar`, `uang_kembali=0`, kelebihan per penerimaan 0) adalah default transformasi; tidak boleh meniadakan fakta kelebihan saldo nota bila muncul pada snapshot lain.

### B — Laporan, metode dan shift

Header identitas `Tanggal`, seluruhnya tengah malam dan unik per hari; 0 hari collision bila semuanya dipetakan ke shift 0 **pada snapshot ini**. Tidak ada kolom shift atau penanda shift yang teridentifikasi pada header pengesahan/detail, termasuk 69 laporan 2026. Waktu mulai shift tidak dapat ditentukan; periode setelah 4 April tidak tercakup. Default Tanpa Shift adalah usulan mapping yang telah ditetapkan, bukan bukti operasional tidak memakai shift. Simpan bukti jika snapshot berikut menunjukkan 1/2; jangan merge/split laporan. Nama/peran Diserahkan, Diterima, Diketahui terisi pada seluruh 936 header. Tidak ada nominal/tanggal setoran yang terpisah; teks serah-terima tidak membuktikan setoran atau posting Admin.

6.532 detail pemasukan positif dan 239 pengeluaran positif (Rp9.653.500), tanpa campuran keduanya pada satu detail, tanpa nominal negatif. Kelompok teks pemasukan: Tunai 3.946/Rp604.369.870; Transfer tanpa penanda tambahan 2.419/Rp1.599.541.150; QRIS 92/Rp15.783.000; EDC/debit 5/Rp1.873.500; metode tak diketahui 70/Rp415.000. QRIS pertama teramati pada kelompok tahun 2024 (4; 43 pada 2025; 45 pada 2026); penanda sering menempel pada Transfer, bukan kolom header QRIS. Klasifikasi teks tidak membuktikan settlement. Pengeluaran tidak diberi label refund atau setoran terverifikasi (termasuk tiga baris 2026/Rp45.000); jangan samakan pengeluaran kas dengan refund atau setoran. Header metode berbeda pada 4 hari 2023, 11 tahun 2024, 63 tahun 2025 dan 3 tahun 2026. Untuk 889 header dengan label pemasukan terbaca, Transfer cocok setelah penanda QRIS/debit dalam awalan Transfer tetap masuk kelompok sumber; kandidat Tunai kotor dikurangi seluruh pengeluaran **tidak** merupakan aturan universal (82 selisih). Jangan merekalkulasi header arsip otomatis.

Uji padanan satu-ke-satu: nomor referensi yang bisa dibaca sebagai nomor nota, **tanggal pembayaran** (bukan tanggal nota), nominal, metode awalan dan urutan jika ada. Terima kandidat unik hanya jika baris punya satu kandidat dan slot juga hanya diklaim satu baris. 6.136/Rp2.088.738.020 kandidat unik; 2/Rp72.000 ambigu; 394/Rp133.172.500 tanpa padanan. Tahun 2023: 1.407/2/366; 2024: 2.011/0/27; 2025: 2.168/0/1; 2026: 550/0/0. Di sisi slot lengkap, 226/Rp98.844.300 tanpa kandidat dan 1/Rp36.000 diperebutkan. Ini kandidat relasi, bukan sertifikasi kas atau persetujuan FK. Detail unmatched tetap di arsip; kas laporan tidak digunakan sebagai saldo nota.

### C — Pengambilan barang

| Tahun | Belum | Sudah | NULL → Belum Diambil untuk evaluasi | Lain |
|---|---:|---:|---:|---:|
| 2023 | 0 | 4 | 1.595 | 0 |
| 2024 | 779 | 938 | 292 | 0 |
| 2025 | 1.007 | 1.065 | 8 | 0 |
| 2026 s.d. 4 April | 274 | 262 | 4 | 0 |
| Total | 2.060 | 2.269 | 1.899 | 0 |

Default L-06A.2 berdampak pada Rp1.085.007.320 nilai nota, termasuk semua 23 Hapus (nominal nol). Hapus dikecualikan dari aksi pickup. Ada tanggal pada semua Sudah dan tidak pada selain Sudah; dua tanggal mendahului tanggal nota. 2.266 nota Sudah memiliki 3.584 item tertaut (8.692 qty sumber, **bukan qty diambil**); tiga tidak memiliki detail. Tidak ada jumlah diambil, pengambilan per item atau histori berulang. Sumber tidak mempunyai tipe item Jasa/fisik yang sah menurut F05; cocok nama master tidak memastikan tipe historis. Jangan mengklasifikasikan nota seluruhnya Jasa tanpa pemetaan yang disetujui, atau mempromosikan semua Sudah ke seluruh qty fisik. **Saldo pembuka per item tidak dapat dibuktikan**; pertahankan fakta header/tanggal dan daftar review, bukan SPB/qty atau petugas fiktif. Belum Diambil default bukan bukti barang siap maupun penolakan fakta fisik bahwa barang mungkin sudah diambil.

### D — Qty, dimensi dan nominal item

10.875 item: 10.852 qty integer positif, 23 nol (subtotal Rp0), 0 pecahan/negatif/NULL; rentang 0–2.880. Lebar 0–254, panjang 0–58; masing-masing 311 nol, pada 311 item yang sama (subtotal Rp30.704.000). 10.564 memiliki dua dimensi positif. Lebar pecahan 4.357 dan panjang 5.088; 33 lebar dan 21 panjang melebihi dua desimal, gabungan **44 item / Rp4.715.000**. Tidak ada overflow rentang `DECIMAL(5,2)`; ada kehilangan presisi bila cast 44 item. Qty muat `DECIMAL(9,2)`; tidak ada alasan mengganti tipe historis hanya karena snapshot ini integer. Harga 0–14.416.000 dan subtotal 0–41.472.000; masing-masing 32 nol, tidak negatif/NULL.

Master: 16 rumus luas, 26 rumus qty. Kecocokan nama tanpa pengesahan identitas memberi 2.601 kandidat (1.645 luas, 956 qty); 8.274 tidak ditemukan. Kalkulasi `L×P×Qty×Harga` atau `Qty×Harga` diuji **sebagai simulasi** pada kandidat, bukan rekonstruksi; pada 925 selisih, 460 cocok pembulatan ke atas 1.000 dan 224 cocok kelipatan 500, kategori tumpang tindih. VBA `UserForm1.frm:67–101` memang memiliki jalur pembulatan tersebut dan cabang input harga. Master terkini tidak membuktikan rumus yang dipakai saat transaksi. Pertahankan nominal asli, jangan menghitung luas untuk mapping final tanpa fakta rumus dan dimensi; jangan membulatkan dimensi melebihi skala target tanpa persetujuan.

### E — HPP

Metadata dan populasi tiga MDE tidak menyediakan kolom biaya produksi/HPP historis; `Harga` adalah harga jual dalam formula VBA. **0 item lengkap / Rp0; 10.875 item tidak lengkap / Rp2.342.036.020 subtotal item mentah**, termasuk 165 item yatim Rp97.714.000. Subset tertaut: 10.710 item, Rp2.244.322.020 subtotal (bukan net penjualan header). **0 nota terbukti seluruh item HPP lengkap**; jangan menghitung nota tanpa item sebagai lengkap. Tetapkan `hpp_satuan`/`hpp_total` NULL sesuai L-06B, bukan nol/backfill; tidak menghitung laba historis dari data ini.

### F — Referensi

`laporan_isi.Nota` adalah teks, panjang maks. 5; `Keterangan` maks. 35, NULL 199. Ada 302 kelompok referensi berulang / 895 baris, bukan duplikat transaksi. Tidak ada referensi kosong; satu bentuk nonnumerik (Rp36.000) tetap dipertahankan, bukan otomatis invalid. Penjualan: 6.136 padanan unik, 2 kandidat ambigu; 260 hanya cocok nomor header tanpa dukungan lengkap (Rp81.672.500), 134 lain belum diketahui (Rp51.500.000). Pengeluaran: 18 baris kode kelompok sesuai kombinasi yang dijelaskan pemilik di L-05 (Rp900.000); 221 referensi pengeluaran belum bisa dibedakan nota pembelian vs dokumen eksternal vs kode/tidak valid (Rp8.753.500). Tidak ada referensi pembelian atau eksternal yang terbukti secara terpisah. Pertahankan teks asli, `VARCHAR(100) NULL` cukup untuk snapshot ini, tidak UNIQUE/FK. Hanya relasi pembayaran yang terverifikasi boleh mengisi FK lain.

### G — Integritas dan batas tipe

`nota_data`: PK Nota, indeks Nama nonunik, 0 duplikat nomor. `nota_isi`: tanpa PK, indeks Nota nonunik; nama fisik `U+FEFF` + `Nota` dinormalisasi **hanya saat baca**. Empat header tanpa detail (Rp146.000 net); 165 item yatim pada 68 nomor (Rp97.714.000). `laporan_data`: PK/indeks unik Tanggal; `laporan_isi`: indeks nonunik Tanggal, tanpa PK; 0 detail tanpa header dan 0 sebaliknya, 0 duplikat `id` tetapi satu `id` nonpositif (Rp450.000). Jangan gunakan ID sumber tanpa validasi. Enam tabel master ber-PK ID; nama bahan/konsumen/satuan unik pada tabel terkait. 22 harga khusus tidak ditemukan yatim pada kedua ID master; ini kecocokan key snapshot, bukan identitas transaksi.

8.274 item/Rp1.783.163.800 subtotal tidak cocok nama bahan dan 5.485 nota/Rp1.920.725.820 net tidak cocok nama konsumen (perbandingan nama tanpa peka kapital, tanpa fuzzy match). Nama yang cocok juga bukan bukti identitas; target FK wajib menjadi gerbang, bukan alasan memakai master pengganti fiktif. NULL transaksi: nota hanya Barang 1.899, Tgl_Ambil 3.959, tanggal/metode/nominal slot 1 masing-masing 136/98/98 dan slot 2 masing-masing 5.957. Item dan header laporan tidak memiliki NULL; detail hanya Keterangan 199; master hanya Member 2. DATE dibaca sebagai nilai bertipe, bukan parse string locale; uang Access bertipe integer, item Double dikonversi decimal untuk pemeriksaan skala/simulasi. Maks. tema 51, bahan 29, nama detail 33, teks pengesahan 7; tidak ada overflow pada batas teks target yang dibandingkan (tema 255, nama detail 100, referensi 100, keterangan 255). Nomor 12.125–18.495 muat `VARCHAR(10)`; allocator harus mempertimbangkan snapshot baru, delta dan nomor Portal MA yang sudah dipakai, tidak diturunkan ke maksimum snapshot ini. Maksimum nominal Nota Rp78.336.000; sisa Rp8.000.000; nilai positif ini muat rentang uang yang relevan. Tidak menguji server target atau allocator aktif.

### H — Mapping dan kesiapan

| Kategori | Mapping / syarat |
|---|---|
| Langsung | Nomor, tanggal, nominal/snapshot dan referensi sebagai fakta sumber di staging privat; item/relasi hanya jika identitas dan tipe terbukti. Simpan asal baris dan checksum; jangan menulis target pada audit. |
| Default disetujui | Tender/kembalian per penerimaan, Barang NULL → Belum Diambil untuk evaluasi, HPP NULL, Tanpa Shift sebagai default; Arsip (3) adalah target lifecycle, bukan bypass aturan fisik sekarang. |
| Rekonsiliasi | Tanggal slot, subtotal/net, yatim, mapping master, presisi, kandidat FK pembayaran dan selisih laporan/metode. Pertahankan nilai lama dan bandingkan nilai terhitung secara terpisah. |
| Keputusan tambahan | Kelayakan tanggal dari bukti silang, penanganan exception/cutover, label/metode ambigu, jadwal dan bukti shift, rule F05/identitas historis, koreksi arsip dan snapshot setoran. |
| Tidak terbukti | Tender aktual, refund/setoran historis, HPP, shift pertama, kuantitas/pengambil/pengambilan per item, rumus historis per transaksi serta relasi yang hanya cocok nomor. Jangan isi nol atau FK sebagai pengganti bukti. |

## 5. Matriks rekonsiliasi

Populasi penuh pada tiap baris; angka aktual/ekspektasi dijumlahkan hanya pada pasangan yang bisa dibandingkan. Delta = aktual − ekspektasi, absolut = SUM(ABS(delta per record)). Nominal NULL bukan nol. Slot kosong menyumbang nol pada agregat, bukan receipt. Header tanpa item dianggap tidak pasti kecuali Hapus tanpa item (tidak terjadi). Kolom laporan tidak NULL; jumlah detail adalah per tanggal asli. Baris simulasi tidak mengesahkan data untuk migrasi.

| Aktual ← ekspektasi | Populasi | Cocok / beda / tidak pasti | Aktual / ekspektasi | Delta net / absolut |
|---|---:|---:|---:|---:|
| Subtotal header ← SUM(item) | 6.228 | 6.221 / 3 / 4 | 2.244.243.820 / 2.244.322.020 | −78.200 / 78.200 |
| Net_Total ← subtotal setelah diskon, eksak | 6.228 | 6.015 / 213 / 0 | 2.240.114.820 / 2.240.005.950 | 108.870 / 108.870 |
| Bayar ← slot mentah | 6.228 | 6.228 / 0 / 0 | 2.193.072.320 / 2.193.072.320 | 0 / 0 |
| Bayar ← hanya slot positif dan lengkap (simulasi) | 6.228 | 6.190 / 38 / 0 | 2.193.072.320 / 2.187.618.320 | 5.454.000 / 5.454.000 |
| Bayar ← ledger dengan bukti minimum | 6.228 | 6.190 / 0 / 38 | 2.187.340.320 / 2.187.340.320 pada cohort pasti | 0 / 0 pada cohort pasti |
| Sisa ← Net_Total − Bayar (signed sumber) | 6.228 | 6.228 / 0 / 0 | 47.042.500 / 47.042.500 | 0 / 0 |
| Status ← aturan nominal (kecuali Hapus) | 6.228 | 6.205 / 0 / 23 di luar uji | Label, bukan nominal | — |
| Subtotal item ← simulasi rumus master kini | 10.875 | 1.676 / 925 / 8.274 | 558.872.220 / 542.749.642,75 | 16.122.577,25 / 17.755.727,25 |
| Pemasukan header ← SUM(detail) | 936 | 935 / 1 / 0 | 2.222.432.520 / 2.221.982.520 | 450.000 / 450.000 |
| Pengeluaran header ← SUM(detail) | 936 | 935 / 1 / 0 | 9.203.500 / 9.653.500 | −450.000 / 450.000 |
| Pendapatan header ← pemasukan − pengeluaran header | 936 | 936 / 0 / 0 | 2.213.229.020 / 2.213.229.020 | 0 / 0 |
| Pendapatan header ← pemasukan − pengeluaran detail | 936 | 935 / 1 / 0 | 2.213.229.020 / 2.212.329.020 | 900.000 / 900.000 |
| Pendapatan header ← Tunai + Transfer header | 936 | 855 / 81 / 0 | 2.213.229.020 / 2.217.151.020 | −3.922.000 / 3.922.000 |
| Transfer header ← detail awalan Transfer | 936 | 889 / 0 / 47 | 1.422.686.050 / 1.422.686.050 | 0 / 0 |
| Tunai header ← detail Tunai − seluruh pengeluaran (simulasi) | 936 | 807 / 82 / 47 | 566.461.680 / 561.639.680 | 4.822.000 / 4.822.000 |

## 6. Statistik exception dan tindakan

| Exception | Cakupan / dampak | Usulan review sebelum mapping final |
|---|---|---|
| Slot tanpa tanggal | 38 nota; Rp5.454.000 nominal tak terbentuk pada ledger lengkap | Verifikasi kandidat laporan privat atau karantina; jangan menyamarkan anchor sebagai receipt. |
| Subtotal/detail | 3 beda Rp78.200 absolut; 4 tanpa detail Rp146.000 net; 165 item yatim Rp97.714.000 | Telusuri snapshot/delta dan fakta pembatalan; jangan membuang item atau menambah detail sintetis. |
| Net historis | 213 beda Rp108.870 absolut, semuanya konsisten dengan kelipatan 1.000 ke atas | Pertahankan nilai historis; konfirmasi aturan per periode, bukan hitung ulang. |
| Header laporan | 1 header 2023, selisih pendapatan Rp900.000; 81 selisih metode Rp3.922.000 absolut | Pertahankan dua fakta header/detail dan hasil kalkulasi; review bukti kas/setoran. Jangan jumlahkan baris uji yang mungkin tumpang tindih. |
| Relasi pembayaran laporan | 396 detail Rp133.244.500 ambigu/tiada padanan unik | Kandidat disimpan privat; default FK nullable bila tak terbukti, input laporan tidak menutup saldo nota. |
| Master, dimensi dan pickup | 8.274 item dan 5.485 nota tak cocok nama; 44 item presisi; 1.899 default Barang | Review peta identitas/toleransi, daftar evaluasi status dan bukti fisik. Tahan mutasi pickup historis bila fakta awal belum sah. |

## 7. Matriks delapan target kolom

| Target | Kelayakan setelah audit |
|---|---|
| Rename `dp_penawaran_isi.keterangan_legacy` → `keterangan` | Bersyarat; tidak ada Penawaran di MDE ini; preservasi target dan regresi konversi 9H. |
| Rename `dp_nota_isi.keterangan_legacy` → `keterangan` | Bersyarat; MDE item tidak menyediakan keterangan terpisah, jangan menyamakan Tema dengan keterangan; jaga isi existing. |
| Rename `dp_laporan_isi.no_referensi_legacy` → `no_referensi` | Bersyarat; panjang memadai, wajib preserve mentah tanpa UNIQUE/FK; regresi tampilan. |
| Hapus `dp_nota.legacy_bayar` | **Tahan**: 38 saldo belum terbukti dengan ledger lengkap; jangan mengganti anchor dengan transaksi fiktif. |
| Hapus `dp_nota.is_legacy` | **Tahan**: saldo, histori/qty pickup tak terbukti dan pengganti guard belum lolos regresi. |
| Hapus `dp_nota_bayar.is_legacy` | **Tahan**: cutover bersama anchor; eligibility bukti, koreksi/refund dan tanggal/relasi ambigu perlu kontrak. |
| Hapus `dp_laporan.is_legacy` | **Tahan**: selisih dan fakta setoran hilang; Arsip/H18 harus melindungi snapshot dan jejak, termasuk saat dibuka. |
| Hapus `dp_laporan_isi.is_legacy` | **Tahan**: perlindungan mengikuti header perlu dibuktikan untuk semua operasi; kandidat FK ambigu tidak boleh dipaksa. |

## 8. Keputusan teknis dan pemilik

1. Minta snapshot serempak yang disetujui dan bukti periode setelah 4 April 2026, berikut tanggal efektif shift jika tersedia; ulangi uji collision, delta, allocator dan cutover secara terpisah.
2. Tetapkan standar bukti untuk 38 kandidat tanggal dan penerimaan/refund sah, presisi, master tak cocok dan item yatim. Putuskan apakah exception dapat ditahan di luar cutover atau memblokir seluruh batch. Tetapkan kebijakan review pengambilan tanpa membuat status fisik fiktif.
3. Setujui alur Arsip → H18 → rekonsiliasi → Arsip dengan histori before/after, kontrol header/child dan fakta setoran tidak berubah. Review kumpulan laporan beda metode dengan Admin melalui persetujuan tersendiri. Jangan menyamakan persetujuan audit dengan persetujuan tahapan berikutnya.

## 9. Rekomendasi penyederhanaan

Pertama gunakan manifest/delta dan daftar exception privat tanpa struktur runtime baru, serta atribut yang tersedia: referensi teks nullable, HPP NULL, status Arsip dan relasi nullable yang sah. Bandingkan penggantian guard dengan kondisi faktual terhadap alternatif mempertahankan kolom sementara; jangan melepas anchor atau flag sebelum per-nota setara dan perlindungan L-06E teruji. Jangan menambah tabel pickup pembuka berdasarkan status header yang tidak dapat membuktikan qty. Pertimbangkan struktur tambahan hanya jika data berikutnya membuktikan fakta yang perlu disimpan atau prototipe audit Arsip tidak dapat menjamin identitas siklus/jejak dengan struktur yang ada. Ketiga rename tidak memerlukan kolom duplikat, tetapi bukan izin DDL.

## 10. Reproduksi, keterbatasan, dan blocker

Pakai byte yang sama menurut SHA, hitung COUNT, baca semua tabel dengan ACE `Mode=Read`, pertahankan DBNull, kelompokkan item dengan nomor yang dibersihkan dari BOM nama kolom, gabungkan laporan dengan tanggal asli; gunakan `Decimal` untuk nominal, group per nota/tanggal sebelum SUM terhadap header. Untuk slot: tandai sepenuhnya kosong, valid minimum (tanggal, metode dikenal, nominal positif), atau ambigu, lalu bandingkan dua agregat mentah dan sah. Pencocokan laporan gunakan kandidat dua arah seperti §4B; jangan mengandalkan total bersih karena selisih bisa saling meniadakan. Ulangi hitung NULL, batas skala, rentang, distribusi dan kelas exception per tahun. Untuk detail tanpa PK, gunakan bukti privat dari snapshot yang sama; jangan mengasumsikan urutan scan sebagai ID lintas snapshot.

Audit tidak membuktikan sumber transaksi setelah 4 April, identitas master historis, seluruh refund/setoran atau formula historis. Lima penghapusan tertahan dan impor/cutover di luar lingkup. Tidak ada data personal, dump, kredensial, atau bukti mentah dalam laporan.

## 11. Konfirmasi sumber tidak berubah

Hash SHA-256 ketiga sumber dan ketiga salinan baca tetap cocok dengan nilai awal; blob sumber cocok dengan baseline. Empat SQL untracked dipertahankan. Tidak menjalankan macro, DML/DDL, guard, migration, rollback, seeder, rebuild, impor, atau deployment. Tidak mengubah MDE, source code Portal MA, CORE, dependency ataupun hak akses. Commit audit hanya laporan ini.