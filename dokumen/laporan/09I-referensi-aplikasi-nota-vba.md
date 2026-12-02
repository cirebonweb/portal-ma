# 09I — Referensi Aplikasi Nota VBA

**Status:** audit referensi selesai untuk serah terima konsep minimum demo; bukan penerimaan implementasi atau izin produksi.  
**Baseline Portal MA:** `main` pada `ed98e8f7ad490204a9f5de22ca8fb6afce51e374`.  
**Tujuan:** melengkapi ekosistem Nota Digital Printing untuk demo online dengan data dummy 2026, tanpa membuka kembali keputusan 9A–9H atau menunda meeting karena perluasan fitur.

## 1. Sumber dan tingkat verifikasi

- Workbook `Aplikasi Nota.xlsm` yang diunggah, 835.082 byte, SHA256 `4218bb0a2c21c4ca9be9a53970a22937c5da0d71ea8b6c0b6d8a534383f596f8`. Dibaca secara statis tanpa menjalankan macro atau menyimpan ulang. DrawingML tidak seluruhnya didukung parser; screenshot melengkapi pemeriksaan visual.
- Screenshot Nota Sales, invoice, Data Laporan, Print Laporan Harian, Data Umum, VBA Project Explorer, Statistik Harian dan Bulanan; `contoh stat nota.pdf` (1 halaman, contoh Desember dan tahun 2025). Angka contoh bukan fixture demo 2026.
- [Ekstraksi Cline](https://github.com/cirebonweb/portal-ma/tree/ed98e8f7ad490204a9f5de22ca8fb6afce51e374/dokumen/lampiran/vba), terutama `audit-source-aplikasi-nota-vba.md`, `inventaris-source-vba.md`, `StandardModules/Module1.bas` (`PrintNotaDB`) dan `Module3.bas` (`StatNotaHari`, `StatNotaBulan`). Cline melaporkan 39 komponen, 28 nonkosong, 11 kosong; bukan pengujian runtime GPT Chat.
- [Lampiran MDE](https://github.com/cirebonweb/portal-ma/tree/ed98e8f7ad490204a9f5de22ca8fb6afce51e374/dokumen/lampiran), khususnya `db_nota-struktur.txt`. MDE tidak dibuka langsung. Tidak perlu audit ulang MDE untuk minimum demo.
- [Dokumentasi Portal MA](https://github.com/cirebonweb/portal-ma/tree/ed98e8f7ad490204a9f5de22ca8fb6afce51e374/dokumen): konsep utama, keputusan terkonfirmasi, skema printing, ringkasan alur, indeks laporan. Indeks menyatakan 9A–9H diterima teknis.
- Source CI4 pada baseline: `app/Config/Routes.php`, `CrbMenu.php`, `CrbAkses.php`; controller Printing `Nota`, `NotaPerubahan`, `Laporan`, `Pembayaran`, `Pengambilan`; `app/Models/NotaModel.php`; view `printing/nota/{index,detail}.php`, `printing/laporan/{index,detail}.php`; migration `2026-11-30-140003_CreatePrintingTransaction.php`; `app/Libraries/PrintingDevelopmentAccess.php`. Audit statis terarah, bukan pemeriksaan semua library, trigger atau runtime.
- CORE: `src/Dokumen/tambahan-kebutuhan-hak-akses.md`, `daftar-kerja.md`, dan daftar direktori dokumen. Meeting hak akses tetap terpisah. Isi kedua tautan ChatGPT Share tidak diperiksa; keputusan dalam percakapan audit ini menjadi dasar serah terima.

## 2. Inventaris workbook dan fungsi legacy

13 worksheet: Home, Nota, Laporan, Master, Nota Pindah, Bahan, Konsumen, Stok, Tambahan, Stat Nota, Print Nota, Print Laporan, Rincian Laporan. Enam hidden: Master, Nota Pindah, Bahan, Konsumen, Stok, Tambahan. Template invoice sebenarnya sheet `Nota` (A1:H24, A4 portrait), laporan individual sheet `Laporan` (A1:I38, A4 landscape). Sheet `Print Nota` dan `Print Laporan` adalah daftar database (A4 landscape, area tersimpan A1:I36 dan A1:I23; VBA daftar nota mengubah area secara dinamis). Jangan menyamakan keduanya.

| Fungsi lama | Sumber | Perlakuan 9I |
|---|---|---|
| Input/edit nota, kalkulasi ukuran/qty, diskon, status | Module1, UserForm1 | Sudah cakupan 9D/9G; regresi saja |
| Pembayaran 1/2, status, rekap | Module1/2 | Sudah cakupan 9E–9G; tanpa batas dua transaksi |
| Item maksimal 10 | range Nota, UserForm1 | Batas teknis lama, tidak diadopsi |
| Cetak invoice individual | UserForm1.BtnNotaPrint_Click (laporan Cline), sheet Nota, screenshot | Prioritas demo |
| Cetak daftar nota | Module1.PrintNotaDB (diperiksa langsung) | Inventaris, tunda |
| Laporan harian dan penyerahan | Module2, LaporanInfo | Sudah cakupan 9F; cetak prioritas |
| Cetak daftar laporan | Module2.PrintLaporanDB (laporan Cline) | Inventaris, tunda |
| Statistik harian/bulanan | Module3.StatNotaHari/Bulan (diperiksa langsung), formula worksheet | Harian penjualan saja untuk demo |
| Pencarian nomor/nama/tanggal/status/barang, refresh | Module1.NotaCariData, laporan Cline | CI4 sudah punya padanan; UAT |
| Ekspor rincian laporan bulanan satuan Nota ke XLSX | Module3.RekapLaporanIsi, laporan Cline | Tunda; bukan ekspor daftar umum |
| Database Bahan, Konsumen, Harga | FormUmum dan Module3, screenshot | Produk `dp_produk`, Konsumen `konsumen`, Harga Khusus `dp_harga_khusus` (keputusan pemilik); cakupan 9C |
| Pengambilan barang | UserForm1 | 9H, termasuk pengambilan sebagian dan SPB |
| WhatsApp Send | Module1.NotaKirimWa, laporan Cline | Tunda; jangan port SendKeys |
| Terbilang | ModFungsi.terbilang, laporan Cline | Opsional pasca-demo |
| Backup Database | Handler placeholder menurut Cline | Bukan fitur berfungsi; backup server tetap gerbang demo |
| Nota Pindah | Module1.Pindah* | Tidak digunakan, dikeluarkan |
| Stok | Worksheet Stok | Belum selesai, bukan acuan persediaan CI4 |
| Auto-update workbook, link MDE, WinAPI, animasi | Module3, ModAnimasi, WinAPI | Tidak relevan untuk adopsi CI4 |

## 3. Print Nota — kebutuhan terkonfirmasi

A4 portrait tunggal, konten dinamis. Target normal sekitar setengah A4 (148,5 mm tinggi), bukan ukuran printer A5 terpisah atau batas keras. Konten boleh memenuhi satu halaman atau lebih. Tidak ada batas 10 item atau dua pembayaran.

Header kiri: identitas/logo, alamat, kontak perusahaan; kanan: judul invoice, nomor/tanggal nota, konsumen, WhatsApp, status nota (Belum Bayar, Belum Lunas, Lunas; Batal merupakan status sah CI4, perlakuan cetaknya lihat usulan). Gunakan data perusahaan resmi, jangan mengarang rekening.

Tiga tabel: (1) rincian nota wajib; (2) data pembayaran opsional default OFF; (3) data pengambilan barang opsional, default OFF direkomendasikan (belum dikonfirmasi eksplisit). Dua opsi independen; detail diminta konsumen. Bagian bawah tabel utama tiga kolom: catatan/ketentuan, Hormat Kami dan ruang tanda tangan/stempel, ringkasan transaksi. Ringkasan bayar dan sisa tetap dicetak meskipun detail pembayaran OFF.

**Mapping usulan implementasi:** nomor urut, tema/materi, Produk (bukan Bahan), ukuran bila relevan, qty, harga, jumlah; finishing/promo/diskon ditampilkan sesuai kontrak kalkulasi aktual agar total tidak ambigu. Source `NotaModel::detail` menyediakan item `tema`, `produk`, `lebar`, `panjang`, `luas`, `qty`, `harga`, `promo_nominal`, `jumlah`, `alokasi_diskon`, `jumlah_bersih`, finishing dan status. Ringkasan `subtotal`, `diskon_efektif`, `total`, `bayar`, `sisa`; kelebihan bayar ditampilkan bila relevan sesuai kontrak, bukan dihitung ulang. Jangan mengurangi diskon dua kali. Verifikasi sumber WhatsApp dan snapshot nama produk/konsumen: model saat ini join nama master, jangan mengklaim cetak historis identik.

Tabel pembayaran: usulan tanggal, metode, nominal bayar, urutan; terima/kembali atau refund bila perlu rekonsiliasi, dengan label jelas. `PrintingPaymentModel::history` sudah digunakan oleh detail nota; saldo anchor legacy tidak boleh dianggap pembayaran baru atau diduplikasi. Tabel pengambilan: usulan tanggal, item, qty, nama pengambil, nomor SPB bila ada; baca data sah dari jalur Pengambilan, jangan tampilkan event batal sebagai pengambilan aktif. Tidak mencetak bukti pembayaran, identitas internal petugas, HPP, harga minimum internal, path server atau audit internal kepada konsumen.

**Usulan teknis:** satu template modular, CSS cetak A4 portrait, header tabel berulang, baris dinamis, pembagian halaman yang terbaca; tidak memaksa skala kecil. Cetak ulang read-only berdasarkan kondisi terkini dengan tanggal cetak bila diperlukan; jangan menjanjikan reproduksi invoice historis. Nota batal bila dicetak harus jelas bertanda BATAL; keputusan apakah dapat dicetak eksternal menunggu konsep utama. Catatan perusahaan melalui Settings jika fasilitas tersedia; bukan migration baru. Opsi cetak harus dicek otorisasi server, tidak melewati akses pembayaran/pengambilan yang sudah ada.

## 4. Print Laporan — kebutuhan terkonfirmasi

A4 landscape; dinamis; mengikuti struktur CI4, bukan tabel VBA. Cetak individual berdasarkan ID laporan (tanggal dan shift), bukan sekadar satu tanggal tanpa shift. Gunakan snapshot konsisten sebagaimana `Laporan::detail` (REPEATABLE READ). Header: tanggal, shift, status, identitas perusahaan; tabel detail aktual: Referensi, Nama, Qty/satuan, Harga, Metode, Status saat bayar, Pemasukan, Pengeluaran, Keterangan. Ringkasan aktual: bruto/neto per Tunai, Transfer, QRIS; pemasukan bruto, pengeluaran historis, pendapatan neto, setoran otomatis/aktual, selisih dan alasan, keterangan; pengesahan menyerahkan/menerima/mengetahui serta status/waktu penguncian sesuai data. Rincian refund terkait terpisah bila ada; neto telah memperhitungkannya, jangan kurangi lagi. Legacy read-only: header historis, nilai tidak diketahui ditandai, bukan nol palsu.

Usulan default cetak seluruh rincian laporan, bukan hanya halaman atau filter UI; bila kelak cetak hasil filter diperlukan, beri label jelas dan jangan mencampur subtotal hasil filter dengan total keseluruhan tanpa penjelasan. Log internal tidak wajib cetak. Header tabel berulang, ringkasan dan pengesahan di akhir. Cetak tidak mengubah status atau membuka lock. Daftar rekap periode ditunda.

## 5. Stat Nota — definisi aktual legacy dan penyempurnaan

### 5.1 Inventaris indikator legacy

| Indikator | Definisi dan sumber aktual |
|---|---|
| Harian dalam bulan | Module3.StatNotaHari: SUM(Net_Total), COUNT(Nota) GROUP BY DAY(Tanggal), rentang awal–akhir bulan; tidak mengecualikan status |
| Penjualan/jumlah bulan | Stat Nota B37/C37: SUM(B3:B33)/SUM(C3:C33) masing-masing |
| Belum DP, Belum Lunas bulan | SUM(Sisa), COUNT(Status), filter status dan tahun/bulan; B38:C39 |
| Hapus bulan | COUNT(Status='Hapus') C40; nominal B40 nol |
| Lunas bulan | B41=B37-B38-B39-B40; C41 analog; nominal bukan SUM khusus Lunas dan bisa memasukkan bagian pembayaran nota belum lunas |
| Harian min/max/avg | B45:B47 MIN/MAX/AVERAGE(J3:J33); hari tanpa record kosong tidak dihitung, hari ber-record nol dapat dihitung; tanggal ekstrem SUMIFS I3:I33 dapat salah bila seri |
| Min/max/avg per nota | SQL MIN/MAX/ROUND(AVG(Net_Total),0), seluruh status; B51:B53 |
| Tanggal akhir bulan | B31:C33 SUMIFS per tanggal A31:A33; bukan akumulasi tiga hari terakhir berdata |
| Bulanan dalam tahun | StatNotaBulan SUM(Net_Total), COUNT(Nota) GROUP BY Month(Tanggal), F3:G14; query tidak menyertakan nomor bulan pada hasil, risiko pergeseran jika bulan kosong |
| Belum DP/Belum Lunas per bulan | SUM(Net_Total), COUNT(Nota) per bulan/status, M3:O14/M18:O29; berbeda dari SUM(Sisa) pada statistik harian |
| Hapus tahun | COUNT(Status='Hapus'), G49; nominal nol |
| Ringkasan tahun | F46:G46 SUM total/jumlah; F47:G48 agregasi bucket; F50:G50 residual Lunas |
| Min/max/avg bulanan | F54:F56 MIN/MAX/AVERAGE(F3:F14), bulan kosong tidak dihitung; tanggal/bulan ekstrem perlu penanganan seri |
| Grafik | Home Chart Hari/Chart Bulan, judul mengikuti bulan/tahun |

Status dibaca saat query dijalankan, bukan snapshot akhir periode. Sumber `nota_data` MDE; bukan laporan kas. Pembayaran bertahap tidak mengubah nilai penjualan secara langsung, tetapi dapat mengubah status dan sisa. PDF/screenshot Desember 2025 menunjukkan 184 nota termasuk 2 Hapus, total Rp31.169.000, 1 Belum DP Rp214.000, 181 Lunas Rp30.955.000. Workbook yang diunggah menyimpan nilai lain pada B38; contoh visual tidak diperlakukan sebagai snapshot workbook yang sama.

### 5.2 Ruang lingkup terbaru pemilik

Empat jenis statistik mendatang: Penjualan Harian (per hari satu bulan), Penjualan Bulanan (per bulan satu tahun), Laporan Harian (per hari satu bulan), Laporan Bulanan (per bulan satu tahun). **Hanya Penjualan Harian untuk demo 9I.** Statistik pembayaran, piutang khusus, konsumen, produk dan tiga jenis lain ditunda hingga meeting. Statistik penjualan berbeda dari laporan keuangan harian.

### 5.3 Kontrak minimum yang direkomendasikan (validasi konsep utama)

Satu halaman bisnis Digital Printing, bukan mengubah statistik vendor CORE. Filter tahun/bulan (default periode demo berdata direkomendasikan); grafik batang semua tanggal kalender termasuk nol, label bulan/tahun, lima kartu (Total Penjualan, Belum Bayar, Belum Lunas, Batal, Lunas), jumlah nota dan nominal. Tidak perlu min/max/avg, ekspor, grafik tambahan atau analisis historis untuk demo. Jika nanti diperlukan, definisikan penyebut dan pengecualian secara eksplisit.

Sumber `dp_nota` saja: `tgl_nota`, `total`, `status_nota`, `is_legacy`; status 0 Belum Bayar, 1 Belum Lunas, 2 Lunas, 3 Batal diverifikasi pada `Nota::STATUS_NOTA` dan skema. Migration mempunyai index tanggal dan status. Usulan: gunakan SUM(total) per status 0/1/2, bukan SUM(sisa); Batal jumlahnya tersendiri dan kontribusi penjualan nol (jangan menghapus nilai historis DB). Total penjualan = jumlah nominal tiga status sah; jumlah nota total termasuk Batal sesuai contoh lama, dengan label jelas dan jumlah nota sah bila perlu. Grafik mengecualikan kontribusi batal, harus sama dengan total kartu. Status terkini untuk nota yang tanggal terbitnya dalam bulan terpilih; bukan piutang historis. Pilihan nominal dan definisi jumlah ini rekomendasi audit, belum keputusan eksplisit pemilik.

Gunakan query parameterized, rentang tanggal setengah terbuka [awal bulan, awal bulan berikutnya), GROUP BY tanggal/status atau agregasi setara, isi tanggal kosong dengan nol, presisi BIGINT/decimal string tanpa float, hasil kartu dan grafik dari snapshot konsisten. Tidak join item/pembayaran sehingga tidak menggandakan nota. Tidak perlu tabel statistik baru. Data legacy: gunakan total/status sah yang sudah direkonsiliasi, jangan mengarang klasifikasi; demo data baru terisolasi. Uji bulan kosong, Februari kabisat, pergantian tahun, status batal, pembayaran lintas bulan, edit/refund, angka besar dan akses langsung endpoint.

## 6. Analisis kesenjangan source CI4

| Kebutuhan | Bukti baseline | Kesimpulan |
|---|---|---|
| Nota/filter | Nota::tabel: tanggal awal/akhir, status nota/barang; search nomor/nama/tema via EXISTS, sorting 11 kolom, default id desc, pagination 1–100 | Sudah tersedia; UAT, tidak duplikasi. Shortcut tahun/bulan dan Belum All bukan blocker |
| Detail nota | NotaModel::detail, view nota/detail; HPP opsional H19 | Sudah tersedia; template konsumen belum ditemukan |
| Pembayaran | Pembayaran::tabel/form/simpan/koreksi; history di detail nota; metode/status/tanggal/search | Sudah tersedia; gunakan data sah untuk cetak |
| Pengambilan | Pengambilan::index/detail/manual/correct, SPB mode; history; q dan pagination | Sudah tersedia; integrasi tabel opsional |
| Laporan | Laporan::tabel/detail, filter shift/status/tanggal, sorting/pagination; filter detail metode/status | Sudah tersedia; cetak snapshot belum ditemukan |
| Master | Routes Produk/Konsumen/HargaKhusus dan controller terkait; laporan 9C diterima | Tidak perlu CRUD ulang |
| Print Nota/Laporan | Routes printing tidak memiliki endpoint cetak; controller dan view terarah tidak punya template cetak | Kesenjangan prioritas demo |
| Statistik Penjualan Harian | Routes hanya statistik vendor `vendor.statistik`; tidak ada route/menu statistik bisnis Printing pada pemeriksaan | Kesenjangan prioritas demo; jangan mengganti vendor |
| Cetak daftar/ekspor/WA/terbilang | Tidak ditemukan endpoint pada route printing yang diperiksa | Kandidat tunda, bukan klaim tidak ada utilitas di seluruh repo |

## 7. Prioritas, demo dan gerbang keamanan

P0: Print Nota, Print Laporan, Statistik Penjualan Harian minimum. P0 juga integrasi/UAT 9A–9H dan ketiga fitur baru, akun demo dan database dummy terisolasi, backup/recovery, konfigurasi hosting, akses terkontrol. P1 setelah demo/meeting: tiga statistik lainnya, piutang/pembayaran khusus, konsumen/produk, cetak daftar, ekspor, WA, terbilang, finalisasi wewenang. Nota Pindah dan batas lama tidak diadopsi.

Data dummy satu atau dua bulan 2026, fiktif, dibuat melalui seeder atau service yang menjaga trigger/relasi/nomor/shift; contoh status 0–3, lebih dari 10 item, lebih dari dua pembayaran, metode yang sah, pengambilan sebagian, laporan terkunci, refund/koreksi, SPB/penawaran bila relevan. Jangan impor data pelanggan nyata sebagai dummy tanpa keputusan terpisah. Demo online bukan penggunaan operasional nyata.

**Gerbang material:** route group printing memakai `session` + `printingDevelopment` dan `crbAkses` pada modul terkait. `PrintingDevelopmentAccess::allowsInEnvironment` membatasi kelonggaran pada development/testing; jangan membuka bypass production atau menyalakan CI_ENVIRONMENT development di hosting publik sebagai solusi. Periksa akses akun demo dan policy aktual; gunakan autentikasi, least privilege, default deny, HTTPS, konfigurasi production tanpa debug, database terisolasi, secret terpisah, backup dan reset demo. Jika akses demo tidak dapat dipenuhi oleh policy saat ini, ajukan rancangan akses demo tersendiri kepada pemilik sebelum perubahan. Finalisasi bisnis multi-group/CORE setelah meeting; tidak mengubah global grant atau release CORE untuk sekadar demo.

UAT minimum: cetak empat kombinasi opsi, nota 1 dan >10 item, >2 pembayaran, halaman lanjutan, angka dan diskon konsisten, refund/legacy, tanpa HPP dan tanpa akses lintas modul; laporan shift 1/2 dan legacy, QRIS, refund tidak ganda, lock tetap; statistik sesuai query pembanding; regresi nota/master/pembayaran/laporan/pengambilan/penawaran; uji browser print preview dan PDF aktual A4; akses tanpa login/role tidak sah ditolak. Catat expected/actual, bukan sekadar lint.

## 8. Koreksi dokumentasi Cline yang diperlukan (kecil, bukan blocker demo)

1. Hash laporan masih placeholder; hash upload ada di §1. Cline hitung hash file lokal dan cocokkan, jangan mengganti tanpa verifikasi identitas.
2. `UpdateLinks:=3` tidak berarti link tidak diperbarui; untuk pembukaan tanpa update gunakan 0. Koreksi narasi sesuai perintah yang benar-benar dijalankan; jangan mengklaim tidak ada update link bila tidak terbukti. Tidak perlu mengulang ekstraksi hanya demi ini kecuali integritas file meragukan.
3. `nota_isi` PK komposit masih tanda tanya; struktur MDE yang sudah tersedia menunjukkan index Nota nonunik dan tidak mencantumkan PK. Koreksi menjadi tidak terverifikasi/tidak tercantum, bukan menebak PK. Field pembayaran/pengambilan sudah tercantum dalam struktur; bukan temuan tambahan eksklusif VBA.
4. Koreksi definisi statistik §5.1, terutama residual Lunas, B31:C33, hari kosong, beda SUM(Sisa)/SUM(Net_Total), risiko bulan kosong. Bedakan invoice/daftar dan laporan detail/daftar.
5. Rekonsiliasi inventaris: laporan menyebut 9.085 baris tetapi subtotal kategori 4.211+4.806+47+68=9.132. Tree baseline tidak memperlihatkan WorksheetModules/; pastikan dua file nonkosong memang tersedia atau jelaskan lokasi/ketidaktersediaan. Jangan menyatakan semua source terverifikasi lengkap sebelum cek. Scan source dan lampiran untuk rahasia/path sensitif sebelum publikasi lebih luas; jangan menyalin kredensial ke laporan. Jika ditemukan secret aktif, eskalasi rotasi dan penanganan histori Git.

Tidak ada keharusan audit ulang MDE atau ekspor manual seluruh VBA untuk kebutuhan demo saat ini. Koreksi dokumentasi dapat ditangani bersamaan dengan persiapan konsep, tanpa menunda serah terima kecuali ditemukan rahasia aktif atau bukti integritas material.

## 9. Keputusan pemilik dan hal terbuka

**Terkonfirmasi:** Nota Pindah tidak dipakai, Stok VBA tidak selesai, batas 10 item/2 pembayaran tidak diadopsi; Produk/Konsumen/Harga Khusus sesuai mapping §2; format cetak baru tiga tabel dan tiga kolom bawah, status header kanan, pembayaran default OFF, pengambilan opsional; A4 portrait dinamis untuk nota, A4 landscape laporan, kolom laporan mengikuti CI4; empat jenis statistik mendatang dengan hanya Penjualan Harian untuk demo, Belum DP menjadi Belum Bayar, statistik penjualan berbeda dari laporan; dummy 2026 satu atau dua bulan, demo mempercepat meeting.

**Belum dikonfirmasi:** default pengambilan OFF (rekomendasi), detail kolom konsumen, penanganan cetak ulang/batal, isi catatan/rekening, margin/font, definisi kartu nominal/jumlah, default bulan demo, fixture data dan akun demo, mekanisme akses hosting. Konsep utama dapat menuntaskan keputusan kecil ini sekaligus; tidak perlu rangkaian pertanyaan baru di percakapan audit. Hak akses final dan statistik lanjutan menunggu meeting. Tidak ada implementasi, migration, runtime, commit atau deployment oleh GPT Chat pada audit ini.

## 10. Ringkasan serah terima ke Konsep Nota Digital

Audit referensi VBA 9I telah selesai pada tingkat statis terarah. Baseline `ed98e8f`. Gunakan dokumen ini bersama keputusan aktif 9A–9H. Jangan port batas legacy atau mengulang CRUD master/nota/pembayaran/laporan/pengambilan. Prioritaskan Print Nota A4 portrait dinamis (tiga tabel, dua opsional, pembayaran default OFF, bagian bawah tiga kolom), Print Laporan A4 landscape sesuai source CI4 dan Statistik Penjualan Harian satu bulan (lima kartu dan grafik harian, bukan statistik kas). Tunda statistik lain dan fitur tambahan sampai meeting. Siapkan demo online terisolasi dengan dummy satu atau dua bulan 2026, UAT dan keamanan; jangan bypass policy production. Validasi keputusan teknis terbuka §9, tangani koreksi dokumentasi §8 secara terbatas, lalu tetapkan paket implementasi dan prompt Cline pada percakapan utama. Audit ini bukan persetujuan tahap implementasi atau penggunaan data nyata.

## 11. Catatan verifikasi penutup

- **Identitas workbook:** SHA256 `Aplikasi Nota.xlsm` lokal adalah `fb33c7fbee9257abe01839e9a7c032e2af28f13c3c59065f547f2faeb34188e2`, berbeda dari workbook yang diaudit GPT Chat (`4218bb0a2c21c4ca9be9a53970a22937c5da0d71ea8b6c0b6d8a534383f596f8`). Hash saat ekstraksi historis tidak tercatat, sehingga belum dapat dipastikan workbook mana yang menghasilkan arsip VBA.
- **Manifest dan arsip:** inventaris historis mencatat **39 komponen dan 9.085 baris**. Arsip yang tersedia berisi **26 file dan 9.020 baris fisik**. `Sheet1.cls` (18 baris) dan `Sheet10.cls` (3 baris) tidak ditemukan di workspace lokal maupun tree GitHub baseline `ed98e8f`. `ThisWorkbook.cls` tersedia dengan 3 baris fisik, bukan 47 seperti tercatat. Selisih total terhadap manifest adalah 65 baris.
- **Parameter ekstraksi:** nilai `UpdateLinks` yang dipakai saat ekstraksi historis belum terverifikasi. Dua catatan lama menyebut nilai berbeda (`3` dan `0`), dan skrip atau log eksekusi tidak ditemukan. Tidak ada dasar untuk menyimpulkan bahwa referensi eksternal diperbarui atau tidak pada saat itu.
- **Rujukan:** [Audit source VBA](../lampiran/vba/audit-source-aplikasi-nota-vba.md) dan [Inventaris source VBA](../lampiran/vba/inventaris-source-vba.md).

Keterbatasan bukti ini tidak menghalangi penutupan audit referensi. Tidak dilakukan ekstraksi ulang VBA atau audit ulang MDE. Penanganan kredensial aktif, jika ada, dilakukan secara privat dan terpisah. Catatan ini tidak mengubah keputusan pemilik, spesifikasi cetak, ruang lingkup statistik, atau prioritas demo 9I.
