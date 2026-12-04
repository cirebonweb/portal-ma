# Skema Database: Printing (dp_*) — target Tahap 8B

Status: diterapkan dan diuji pada Tahap 9A, 30 November 2026. Migration aktual merupakan sumber DDL; ringkasan dictionary bukan definisi semua kolom. Baseline [migration Digital Printing](https://github.com/cirebonweb/digital-printing/tree/main/app/Database/Migrations) 000001–000006, 000010; adaptasi prefix dp_, shared master divisi 0 umum/1 Printing/2 Advertising. Mesin divisi 0 dan 1 tersedia untuk Printing. CORE memiliki tabel vendor sendiri (jangan duplikasi 000008/000009). Semua tabel di bawah dibuat pada baseline awal; CRUD produksi/persediaan ditunda sampai laporan stabil. Billboard dan Advertising lihat dokumen masing-masing; adm_* dikecualikan. Keputusan bisnis di [05](./05-keputusan-terkonfirmasi.md), migrasi di [06](./06-migrasi-excel-mde.md).

## Konvensi data dictionary

Notasi ringkas: U = INT UNSIGNED, T = TINYINT UNSIGNED, S = SMALLINT UNSIGNED, D = DECIMAL(9,2), V(n) = VARCHAR(n), $ = U rupiah, I = INT signed, DT = DATETIME. Kecuali dinyatakan nullable (?), kolom NOT NULL; angka default 0 kecuali ID/FK wajib dan nilai wajib tanpa default; teks/tanggal wajib tanpa default. Kolom nullable default NULL. Semua tabel memiliki id U AUTO_INCREMENT PK dan created_at/updated_at TIMESTAMP NULL, kecuali pivot dan allocator yang disebut eksplisit. FK ke id induk, ON UPDATE CASCADE; ON DELETE RESTRICT default, CASCADE untuk pivot/harga turunan murni dan log sesuai K-104, SET NULL hanya FK opsional yang ditetapkan K-104. Periksa tipe PK vendor users aktual sebelum DDL. Indeks FK, unique serta indeks operasional disebut di bawah; hindari indeks duplikat. Rincian baseline yang tidak diubah tetap mengikuti migration referensi, termasuk field yang tidak tercantum pada ringkasan.

## Shared master (tanpa prefix)

| Tabel | Kolom / tipe dan constraint |
|---|---|
| konsumen_tipe | nama V(30) UNIQUE |
| konsumen | konsumen_tipe_id U FK; user_id U? FK users; nama V(100) UNIQUE; perusahaan V(100)?, alamat V(255)?, kota V(50)?, whatsapp V(20)?, telegram_id V(50)?, email V(100)?; divisi T IX |
| supplier | nama V(100) UNIQUE; perusahaan V(100)?, alamat V(255)?, kota V(50)?, kontak V(30)?, email V(100)?; divisi T IX |
| mitra | seperti supplier + keterangan V(255)? |
| mesin_tipe | nama V(30) UNIQUE |
| mesin | mesin_tipe_id U FK; nama V(50) UNIQUE; divisi T IX; print_area T; min_lebar, max_lebar, min_panjang DECIMAL(5,2)? |

## Master Printing

| Tabel | Kolom / tipe dan constraint |
|---|---|
| dp_bahan_jenis | kategori T IX (0 bahan,1 material); kode V(30) UNIQUE; nama V(100) IX; gsm S; rumus T (0 luas,1 qty) |
| dp_bahan_jenis_mesin_tipe | bahan_jenis_id U FK, mesin_tipe_id U FK, PK komposit; tanpa id/timestamp; CASCADE |
| dp_bahan | bahan_jenis_id U FK; kode V(50) UNIQUE; nama V(100) IX; lebar,panjang DECIMAL(5,2); isi_paket D default 1; satuan_1 V(10), satuan_2 V(10)? |
| dp_finishing | nama V(100) UNIQUE; status T default 1 |
| dp_produk | kategori T (0 Cetak,1 Jasa); nama V(100) UNIQUE; bahan_jenis_id,material_jenis_id U? FK dp_bahan_jenis; lebar,panjang DECIMAL(5,2); rumus T; hpp,harga $; promo $?; promo_awal,promo_akhir DATE?; unggulan T; status T default 1; IX(status,kategori), IX(promo_awal,promo_akhir) |
| dp_harga_tipe | konsumen_tipe_id U FK, produk_id U FK, harga $; UNIQUE(konsumen_tipe_id,produk_id) |
| dp_harga_khusus | konsumen_id U FK, produk_id U FK, harga $; UNIQUE(konsumen_id,produk_id) |

## Nomor, Penawaran dan nota

**Target revisi L-01/B07 — disetujui pemilik 5 Desember 2026, belum diterapkan:** ganti `dp_penawaran_isi.keterangan_legacy` dan `dp_nota_isi.keterangan_legacy` menjadi `keterangan` (VARCHAR(255) NULL, opsional untuk transaksi baru dan hasil migrasi). Pertahankan isi historis; tidak menambah kolom duplikat. Dictionary di bawah masih menggambarkan DDL aktual. Implementasi memerlukan penyesuaian pemanggil, validasi, konversi Penawaran ke Nota dan uji regresi; tidak ada izin mengubah migration/source sekarang. Kontrak lain tetap berlaku.

**DDL 9H di development:** `000003` menambah audit pengambilan dan nomor SPB unik; `000004` menambah relasi pengganti unik. Migration `2026-12-02-000005` menambah `dp_penawaran_isi.kategori_snapshot` dan `rumus_snapshot` (`TINYINT(1) UNSIGNED NULL`; keduanya NULL untuk legacy, atau keduanya bernilai 0/1). Tidak ada backfill atau snapshot HPP Penawaran. `000006` menambah `dp_penawaran.diskon_validasi_user_id` (`INT UNSIGNED NULL`, FK `users.id`, `ON UPDATE CASCADE ON DELETE RESTRICT`) dan `diskon_validasi_at` (`DATETIME NULL`); `CHECK` mengharuskan keduanya terisi atau keduanya NULL. Rollback snapshot dan H07 menolak bila histori terkait sudah tersimpan. Konversi atomik memakai `dp_nota.penawaran_id` yang nullable dan unik; HPP Nota berasal dari master terkini dan spesifikasi tersimpan.

| Tabel | Kolom / tipe dan constraint |
|---|---|
| dp_nomor_urut | kode V(30) PK (nota); nomor_terakhir U default 0; updated_at TIMESTAMP NULL; tanpa id/created_at |
| dp_penawaran | konsumen_id U FK; no_penawaran V(20) UNIQUE; tgl_penawaran,berlaku_sampai DATE IX; subtotal $, diskon_persen DECIMAL(5,2), diskon_nominal,diskon_efektif,total $; status T IX (0 dibuat,1 disetujui,2 kedaluwarsa,3 ditolak,4 dikonversi); disetujui_at DT?, disetujui_oleh U? FK users; keterangan V(255)?; user_buat,user_ubah U? FK users; menggantikan_id U? UNIQUE self-FK RESTRICT |
| dp_penawaran_isi | penawaran_id U FK; urutan_item S, UNIQUE(penawaran_id,urutan_item); produk_id U FK, finishing_id U? FK; tema V(255), finishing_custom V(255)?; lebar,panjang,luas D; qty U default 1; target_selesai DATE?; harga,promo_nominal,jumlah,alokasi_diskon $; harga_min T; keterangan_legacy V(255)?; tanpa snapshot HPP |
| dp_nota | konsumen_id U FK; penawaran_id U? FK UNIQUE; no_nota V(10) UNIQUE; tgl_nota DATE IX; subtotal $, diskon_persen DECIMAL(5,2), diskon_nominal,diskon_efektif,total $; legacy_bayar BIGINT signed NOT NULL DEFAULT 0 (anchor net historis); bayar BIGINT signed; sisa,kelebihan_bayar $; status_nota,status_barang T IX; alasan_batal V(255)?; diskon_validasi_user_id U? FK users, diskon_validasi_at DT?; is_legacy T IX; user_buat,user_ubah U? FK users; IX(konsumen_id,tgl_nota) |
| dp_nota_isi | nota_id U FK, urutan_item S UNIQUE bersama nota; produk_id U FK, finishing_id U? FK; kode V(20) UNIQUE format 12345.01; tema V(255), finishing_custom V(255)?; lebar,panjang,luas D; qty D (default 1; integer positif wajib untuk transaksi baru, pecahan legacy dipertahankan jika valid); target_selesai DATE? IX; kategori_snapshot,rumus_snapshot T; hpp_satuan,hpp_total $? (wajib untuk baru); harga,promo_nominal,jumlah,alokasi_diskon,jumlah_bersih $; harga_min T; status_cetak T default 1 IX; qty_diambil D; status_barang T IX; keterangan_legacy V(255)? |
| dp_nota_bayar | nota_id U FK; urutan U (nullable legacy bila urutan tidak diketahui), UNIQUE(nota_id,urutan); tgl_bayar DATE; shift T (0 legacy,1/2 baru); metode_bayar T? (0 tunai,1 transfer,2 QRIS; NULL hanya legacy tidak diketahui); uang_terima,uang_kembali,uang_bayar $; bukti_bayar V(255)?; keterangan V(255)?; is_legacy T; user_id U? FK users; IX(tgl_bayar,shift,metode_bayar) |
| dp_nota_refund_dasar | id U PK; nota_id U FK RESTRICT; total_sebelum $, total_sesudah $; bayar_saat_edit BIGINT signed; nominal $ positif (tambahan kelebihan akibat edit); user_id U FK RESTRICT; created_at; UNIQUE (nota_id,id) |
| dp_nota_refund | nota_id U FK; dasar_id U? (FK komposit `(nota_id,dasar_id)` RESTRICT, 1:N); laporan_id U? FK dp_laporan RESTRICT (hanya sebelum setor); tgl_refund DATE IX; shift T? (1/2 bila sebelum setor); metode_refund T; nominal $ wajib positif; status_setor T (0 sebelum,1 setelah); alasan V(255)?; user_id U FK users |

Migration `2026-12-02-000002` tidak melakukan backfill: refund lama tetap berelasi `dasar_id = NULL`. Dasar baru menyimpan selisih kelebihan sebelum dan sesudah edit pada saldo pembayaran yang sama; `CHECK` memvalidasi nilai. Sisa dasar dihitung dari pengembalian aktual terkait, bukan disimpan. Dasar refund tidak memicu agregat; trigger v2 tetap menghitung saldo dan laporan dari refund aktual. Rollback menolak bila dasar sudah berisi histori.

Status nota 0 belum bayar,1 belum lunas,2 lunas,3 batal; status barang 0 belum,1 sudah,2 sebagian; status cetak 0 draft produksi,1 antrian,2 pending,3 proses,4 selesai,5 batal. Tidak ada Draft nota. Item Jasa otomatis status barang sudah; tidak membuat pengambilan fisik. H12 menandai status produksi minimum dengan otorisasi, tanpa record cetak palsu.

## Laporan dan pengambilan

| Tabel | Kolom / tipe dan constraint |
|---|---|
| dp_laporan | tanggal DATE, shift T, UNIQUE(tanggal,shift); pemasukan,pengeluaran BIGINT unsigned; pendapatan,tunai,transfer,qris,nominal_setor_otomatis,selisih_setor BIGINT signed; nominal_setor_aktual BIGINT unsigned nullable; alasan_selisih V(255)?; status T IX (0 terbuka,1 diserahkan,2 terkunci); user_serah,user_terima,user_tahu,terkunci_oleh U? FK users; diserahkan_at,diterima_at,diketahui_at,terkunci_at DT?; is_legacy T; keterangan V(255)?; user_buat,user_ubah U? FK users |
| dp_laporan_isi | laporan_id U FK; nota_id U? FK; nota_bayar_id U? FK UNIQUE RESTRICT; no_referensi_legacy V(100)? (nomor asli non-nota); nama V(100)?; qty D; satuan V(20)?; harga,pemasukan,pengeluaran $; metode_bayar,status_bayar T? IX; keterangan V(255)?; is_legacy T; user_buat,user_ubah U? FK users |
| dp_laporan_log | laporan_id U FK; user_id U? FK; aksi V(30) IX; status_sebelum,status_sesudah T?; catatan V(255)?; append-only |
| dp_pengambilan | nota_id U FK; no_spb V(30)? UNIQUE; mode T (0 manual,1 SPB); tgl_pengambilan DATE; nama_pengambil V(100); keterangan V(255)?; user_id U FK users; batal_at DT?; IX(nota_id,tgl_pengambilan) |
| dp_pengambilan_log | pengambilan_id U FK RESTRICT; user_id U FK RESTRICT; aksi (koreksi/batal); alasan V(255); sebelum dan sesudah LONGTEXT JSON; created_at DT; IX(pengambilan_id,id) |
| dp_pengambilan_isi | pengambilan_id U FK; nota_isi_id U FK; qty D positif (integer untuk nota baru; presisi legacy dipertahankan); UNIQUE(pengambilan_id,nota_isi_id) |

T7-Q3: penerimaan baru wajib nota_bayar_id; data legacy boleh NULL. Status snapshot setelah pembayaran (1 belum lunas,2 lunas), keterangan Bayar ke-n. Refund tidak membuat baris detail pembayaran; lihat kontrak agregasi. Tidak ada kolom refund, nota_refund_id, jenis_entri, omzet, piutang pada laporan. no_referensi_legacy adalah usulan nama fisik untuk kebutuhan referensi asli yang disetujui; gunakan nama baseline ekuivalen bila ada.

Pembayaran baru menyalin nama konsumen saat pembayaran ke `dp_laporan_isi.nama`. Baris modern lama tanpa snapshot dapat menampilkan nama relasi dengan label «nama master saat ini», tanpa backfill. Baris legacy tidak mengambil nama master sebagai nama historis. BIGINT dikirim sebagai string desimal saat masuk JSON; browser tidak mengubahnya menjadi `Number`.

## Persediaan dan produksi — tabel dibuat, CRUD kemudian

Adaptasi struktur lengkap migration referensi 000003 dan 000005, jangan mengganti dengan tabel kosong/placeholder. Ringkasan kolom kunci (tipe/default lain mengikuti baseline):

| Tabel | Kolom kunci dan relasi |
|---|---|
| dp_bahan_order | supplier_id FK shared, tgl_order,tgl_terima,no_order,total_qty,subtotal,ongkir,diskon,total,status_order,status_stok,keterangan,user_id FK |
| dp_bahan_order_isi | bahan_order_id FK,bahan_id FK,harga_satuan,harga_paket,qty_paket,jumlah,keterangan |
| dp_bahan_stok | bahan_id FK,bahan_order_id nullable FK,kode UNIQUE,masuk,pakai,kondisi,status,keterangan |
| dp_material_stok | bahan_jenis_id FK UNIQUE,masuk,pakai,status,keterangan |
| dp_stok_koreksi | jenis_stok,stok_id polymorphic,qty_sebelum,qty_sesudah,alasan,user_id FK |
| dp_cetak | kode UNIQUE,mesin_id FK,bahan_stok_id FK nullable,bahan_sisa_id FK nullable,lebar,panjang,luas,lokasi,status,is_cetak,keterangan,user_id FK; jalur Internal/Mitra dan relasi mitra dipersiapkan sesuai baseline/keputusan, detail audit produksi |
| dp_cetak_isi | cetak_id FK,nota_isi_id FK; relasi dasar many-to-many; detail qty/status alokasi ditunda, jangan membuat kolom baru tanpa audit |
| dp_bahan_sisa | cetak_id FK UNIQUE,bahan_stok_id FK nullable,lebar,panjang,luas,status,keterangan |
| dp_bahan_limbah | cetak_id FK UNIQUE,bahan_stok_id FK nullable,lebar,panjang,luas,keterangan,user_id FK |

Satu cetak menghasilkan maksimal satu sisa ATAU satu limbah, atau tidak keduanya; unique masing-masing tabel saja tidak cukup untuk menjamin eksklusivitas lintas tabel, validasi saat audit/implementasi produksi. is_cetak satu arah 0→1; koreksi stok terpisah. Jangan mengaktifkan proses pemakaian stok sebelum domain produksi siap.

## Kontrak kalkulasi dan integritas

**Target revisi L-02 — disetujui pemilik 5 Desember 2026, belum diterapkan:** hapus `dp_nota.legacy_bayar` dan `dp_nota.is_legacy` setelah rekonsiliasi saldo MDE dan audit seluruh dependensi. Agregasi per nota: `bayar = COALESCE(SUM(uang_bayar),0) - COALESCE(SUM(refund.nominal),0)` dari dua sumber terpisah (hindari fan-out), termasuk pembayaran hasil migrasi yang valid; `sisa = max(0,total-bayar)`, `kelebihan_bayar = max(0,bayar-total)`. Pertahankan tipe/rentang, atomisitas, lock dan validasi saldo negatif serta aturan refund yang berlaku. `dp_nota_bayar.is_legacy` ditargetkan dihapus sesuai L-03; tidak menjadi filter saldo pada target L-02. Implementasi bergantung pada kasus terkait, rekonsiliasi dan izin terpisah. Dictionary dan kontrak di bawah masih menggambarkan baseline yang berlaku; tidak boleh menghapus anchor/flag pada runtime sebelum pengganti siap.

**Target revisi L-03 — disetujui pemilik 5 Desember 2026, belum diterapkan:** hapus `dp_nota_bayar.is_legacy` bersama perubahan saldo L-02; pertahankan `shift` dengan label 0 Tanpa Shift, 1/2 jika shift digunakan. Klarifikasi L-04 mengganti pembatasan awal: 0 juga valid untuk operasional tanpa shift. Tidak mengubah kolom pembayaran lain, termasuk nullable informasi yang memang tidak tersedia. Audit trigger, model, service koreksi/refund, tampilan/bukti, relasi dan status laporan; perlindungan histori tidak boleh melemah dan shift sendiri bukan pengganti seluruh pemeriksaan. L-04 untuk laporan. Dictionary masih DDL aktual; penghapusan fisik bersyarat audit, rekonsiliasi, uji regresi dan izin implementasi.

**Target revisi L-04 — disetujui pemilik 5 Desember 2026, belum diterapkan:** hapus `dp_laporan.is_legacy` dan `dp_laporan_isi.is_legacy`; perlindungan rincian melalui header/FK `laporan_id`. Shift opsional secara bisnis, bukan penanda impor: 0 Tanpa Shift, 1/2 sesuai kebutuhan; berlaku untuk pembayaran dan laporan, serta audit dampak refund/validasi terkait. Pertahankan nilai shift yang diketahui pada histori; tidak mengarang shift. Rancangan awal mengunci seluruh shift 0 tidak berlaku pada target yang diklarifikasi. Harus melindungi laporan migrasi (termasuk shift 1/2), tanpa memblokir laporan operasional shift 0; status 2 operasional tetap mengikuti H18. Mekanisme arsip menggunakan status sesuai L-04A; kebijakan perubahan mode shift dan rekonsiliasi header/detail/metode/setoran masih perlu keputusan lanjutan. Jangan mengubah DDL sekarang. Kontrak fisik lama di bawah masih berlaku; implementasi menunggu audit, rekonsiliasi dan izin.

**Target revisi L-04A — disetujui pemilik 5 Desember 2026, belum diterapkan:** `dp_laporan.status`: 0 Terbuka, 1 Diserahkan, 2 Terkunci, 3 Arsip (tanpa kolom tambahan). Laporan migrasi ditargetkan berstatus Arsip, terpisah dari informasi shift. Arsip terlindungi selama tertutup, tetapi H18 berwenang membuka status 1/2/3 dengan alasan wajib, log siklus lama dan transaksi atomik, termasuk untuk audit tahunan. Pertahankan jejak setoran dan nominal/metadata lama; pembukaan bukan pembatalan setoran atau izin refund/ubah pembukuan otomatis. Audit `PrintingReportService`, trigger v2, koreksi pembayaran/refund, relasi historis nullable, UI, `dp_laporan_log` dan test. Kecukupan log sebelum/sesudah, aturan koreksi arsip dan pengembalian status penutupan serta rekonsiliasi Admin belum final. Tidak menetapkan hak baru, kolom baru, atau izin implementasi. Dictionary/kontrak berikut tetap menggambarkan baseline fisik.

**Target revisi L-05 — disetujui pemilik 5 Desember 2026, belum diterapkan:** rename `dp_laporan_isi.no_referensi_legacy` menjadi `no_referensi` VARCHAR(100) NULL. Referensi eksternal (nota beli/faktur/invoice/PO) atau kode kelompok sesuai kebutuhan; tidak terbatas pada sumber MDE. Relasi nota/pembayaran tetap sumber utama transaksi penjualan yang terverifikasi; tidak menambah duplikat kolom. Usulan teknis: tidak UNIQUE (nilai dapat berulang); kode kelompok belum master final. Tidak mengubah G04/G16–G20/T7-Q3 atau membuka input pengeluaran baru. Audit tampilan detail/cetak, pencarian/filter, pemetaan sumber dan test; dictionary tetap baseline fisik sampai implementasi disetujui.

**Klarifikasi L-06A — 5 Desember 2026:** qty merupakan jumlah satuan barang, bukan ukuran atau luas. B04 tetap: item baru integer positif, ukuran desimal. Rumus luas wajib mempunyai lebar dan panjang positif (nilai tetap master atau input sesuai B02/B06), luas per satuan = lebar × panjang, basis luas total = lebar × panjang × qty; rumus qty menggunakan jumlah satuan. Tidak mengubah aturan harga/HPP/pembulatan atau mengembalikan kolom satuan master. Pertahankan DECIMAL qty nota dan pengambilan untuk histori yang valid sesuai T8-13; bukan izin input pecahan baru. `PrintingNotaCalculator.php` sudah memisahkan ukuran, qty dan basis kalkulasi. Pengganti pemeriksaan `dp_nota.is_legacy` pada `PrintingPickupService.php` (presisi, konsistensi qty kumulatif vs detail, status) masih perlu rancangan dan rekonsiliasi aktual. Tidak ada izin implementasi.

**Target L-06A.2 — disetujui pemilik 5 Desember 2026:** status barang tidak boleh NULL; sumber VBA `Barang=NULL` dipetakan menjadi Belum Diambil (0) untuk evaluasi manajemen, bukan bukti barang fisik tersedia. Jangan menutup otomatis berdasarkan usia nota. Pertahankan aturan nota batal dan F05 untuk Jasa, serta status 1 Sudah Diambil dan 2 Diambil Sebagian. Qty_diambil harus konsisten dengan fakta yang terverifikasi; status NULL sumber bukan bukti pengambilan. Usulan awal 0 untuk kuantitas belum terkonfirmasi pada item fisik, dengan bukti transformasi; jangan menebak qty sudah diambil untuk status Sudah sebelum validasi makna sumber. Tidak membuat SPB/riwayat fiktif. Usulan daftar evaluasi terpisah dari aksi pengambilan barang siap (F09); tidak mengubah status_cetak hanya agar nota lama tampil. Pengganti validasi flag pada service, histori qty kumulatif dan koreksi hasil evaluasi belum final; lihat L-07. Tidak ada izin DDL/runtime.

**L-06B — disetujui pemilik 5 Desember 2026:** pertahankan HPP yang tidak diketahui sebagai NULL sesuai T8-05/9G, tanpa flag asal data. Tidak mengubah tipe/nullability snapshot HPP, aturan item baru atau konversi Penawaran. Statistik penjualan tetap mencakup transaksi yang memenuhi filter bisnis; laba kotor/margin hanya pada item yang HPP-nya lengkap dengan cakupan penjualan diketahui/tidak diketahui ditampilkan. Jangan memakai COALESCE(HPP,0) sebagai biaya aktual atau mengganti histori dengan HPP master terkini. Perhitungan margin memakai pembilang dan penyebut dengan cakupan sama; jika tidak ada data lengkap, laba/margin tidak diketahui. Hak akses H19 tetap. Detail query/statistik serta validasi konsistensi pasangan snapshot diaudit sebelum implementasi; tidak menetapkan kolom/tabel baru.

**Target L-06C — disetujui pemilik 5 Desember 2026:** shift opsional melalui pengaturan terpusat bertanggal efektif, backend sesuai tanggal transaksi; 0 Tanpa Shift, 1/2 ketika digunakan. Default migrasi 0 dengan evaluasi laporan harian terutama 2026 dan keputusan pemetaan akhir setelah Nota Digital Printing dinyatakan cukup oleh manajemen; pertahankan bukti shift asli. Manajemen menentukan kapan berlaku; tidak ada perubahan histori otomatis. Klarifikasi ini mengatur target L-03/L-04; baseline fisik tetap. Usulan teknis: riwayat kebijakan efektif, perubahan pada batas hari operasional, konsistensi `dp_nota_bayar.shift` dan laporan tujuan, audit `dp_nota_refund.shift`/status setor, koreksi tanggal mundur, uniqueness `(tanggal,shift)` serta pencegahan mode campur tanpa keputusan, lock/transaksi dan audit. Jangan menyamakan 0 dengan asal data atau kewenangan. Penyimpanan kebijakan (evaluasi Settings vs alternatif), permission, penanganan tanggal historis dan koreksi/penggabungan laporan masih perlu rancangan; tidak menetapkan tabel/kolom baru atau izin implementasi.

**R9D-01:** migration tambahan memperluas `dp_nota.bayar` dan `legacy_bayar` ke BIGINT signed, serta semua nominal header `dp_laporan` ke BIGINT dengan signedness/default/nullability asli. Tabel di atas mencatat tipe baseline 9A. `sisa`, `kelebihan_bayar` dan nominal per baris pembayaran/refund/rincian tetap INT UNSIGNED. Trigger v2 menggunakan DECIMAL eksak, pemeriksaan rentang sebelum assignment dan mode strict.

- Harga terendah yang berlaku dari default/promo/tier/khusus. harga snapshot, promo_nominal hanya informasi potongan yang benar-benar berlaku, tidak dikurangi dua kali. Basis fisik luas = lebar×panjang×qty atau qty. harga_min opsional luas mengikuti K-10: nilai dasar harga satuan berlaku; tolak toggle yang menurunkan nilai normal di atas minimum. Jumlah = pembulatan ke atas Rp500 setelah promo. HPP total = ceil(hpp_satuan×basis fisik), snapshot saat item dibuat. Edit qty/ukuran item mempertahankan HPP satuan historis dan menghitung ulang HPP total; item baru mengambil HPP terkini. Konversi Penawaran memvalidasi HPP terkini.
- subtotal = sum(jumlah); total = ceil((subtotal-diskon_nominal)/500)×500; diskon_efektif=subtotal-total. Validasi rentang 0–100%/0–subtotal; alokasi diskon efektif proporsional, residu deterministik tanpa membuat alokasi melebihi jumlah item; jumlah bersih seluruh item = total. HPP ketat per item kecuali H07 100%. Simpan harga/jumlah/hasil alokasi sebagai snapshot, bukan kalkulasi ulang dari master untuk nota lama.
- bayar=(is_legacy=1 ? legacy_bayar : 0)+sum(uang_bayar WHERE is_legacy=0)-sum(refund.nominal); saldo normal negatif ditolak dengan SIGNAL SQLSTATE 45000, bukan clamp; sisa=max(0,total-bayar); kelebihan=max(0,bayar-total). Refund hanya kelebihan sah akibat edit nota sebelumnya belum lunas dan belum masuk cetak; lock nota dan laporan, konfirmasi uang dikembalikan; jangan mengubah pembayaran asli. Pembayaran langsung berlebih E08/kembalian minimarket tidak menjadi refund.
- Laporan: pemasukan=sum(detail.pemasukan), pengeluaran=sum(detail.pengeluaran legacy); refund = sum(refund.nominal WHERE laporan_id=laporan.id) sebagai nilai query, bukan kolom. pendapatan=pemasukan-pengeluaran-refund; metode net = penerimaan metode dikurangi refund metode. Agregasikan dua sumber terpisah sebelum join, agar tidak fan-out. Tampilkan rincian refund terpisah saat cetak/rekonsiliasi laporan. nominal_setor_otomatis=tunai bersih; bila negatif, eskalasi rekonsiliasi kas, jangan mengarang setoran negatif fisik. Laporan setelah setor tidak berubah karena refund H11. Koreksi transaksi laporan terkunci perlu H18, log dan rekonsiliasi setoran; edit nota sendiri bukan mutasi laporan.
- Pembayaran/nomor/konversi/refund/pengambilan atomik, lock induk dengan urutan konsisten. Pembayaran baru pada nota legacy masih memperbarui saldo sah: lindungi nominal historis, jangan melewati semua agregasi saldo karena is_legacy; gunakan saldo impor terverifikasi dan delta baru, cegah hitung ulang yang menghapus selisih lama. Detail strategi staging di 06.
- Backend sumber formula domain/otorisasi (H01–H20 sebagai referensi aktivitas historis; kebijakan akses final mengikuti 05); trigger hanya agregasi deterministik dengan pemilik kalkulasi tunggal, bukan membuat laporan atau approval. Koreksi pembayaran salah mengikuti E05, hapus detail FK RESTRICT yang sah sebelum hapus pembayaran dalam transaksi, log dan lindungi laporan lain; snapshot pembayaran berikutnya tidak berubah diam-diam. Nomor pembayaran per nota row lock, kebijakan koreksi urutan dijelaskan sebelum coding. Pengambilan per item siap, qty kumulatif tidak melebihi qty, manual/SPB satu riwayat.
- SQL tracked Git, CreatePrintingTriggers memanggil aset eksplisit, down menghapus trigger eksplisit. Tidak perlu Alter pada baseline belum dirilis. Trigger stok/produksi diaktifkan ketika domain siap; tabel tetap dibuat sejak awal.

## Urutan migration awal (dependensi, bukan urutan CRUD)

### Kontrak legacy dan perbedaan dictionary terhadap DDL 9A

`dp_nota.legacy_bayar` adalah **BIGINT signed NOT NULL DEFAULT 0** setelah R9D-01, anchor net historis saat cutover. Pembayaran historis berflag legacy tidak dijumlahkan lagi; transaksi pembayaran baru nonlegacy ditambahkan sebagai delta. Snapshot impor ditulis eksplisit dengan guard koneksi `@portal_ma_import_legacy=1`, direset ke 0 melalui `finally` pada sukses maupun gagal/rollback. Snapshot signed historis tidak dinormalisasi diam-diam; kalkulasi normal menolak bayar bersih negatif.

Header laporan `is_legacy=1` atau shift 0 tidak direkalkulasi pada update metadata biasa. Rekalkulasi terencana memerlukan rekonsiliasi header/detail/metode dahulu dan `@portal_ma_reconcile_legacy=1`, lalu reset melalui `finally`. Shift 0 hanya dibuat melalui import; detail operasional dan refund modern tidak boleh masuk laporan legacy. Pembayaran baru nota lama menggunakan laporan baru shift 1/2.

Perbedaan ringkasan dictionary yang dicatat, bukan perubahan bisnis baru: dimensi item memakai DECIMAL(5,2); `dp_pengambilan_isi` memakai PK komposit tanpa id/timestamp; `dp_cetak` belum mempunyai kolom jalur/mitra. Detail produksi tetap menunggu audit produksi, bukan alasan menambah fitur atau kolom sekarang. Gunakan sembilan migration aktual untuk semua nama/default/FK yang tidak dirinci pada dictionary ini.

1. CORE/Shield/Settings vendor terlebih dahulu.
2. Shared master (adaptasi 000001).
3. Master Printing (000002).
4. Allocator dan Penawaran, nota/item/pembayaran (000004).
5. Laporan/detail/log (000006), kemudian refund (FK laporan), pengambilan.
6. Persediaan (000003), produksi (000005); FK cetak→bahan_sisa ditambahkan terakhir di Create yang sama, rollback urutan terbalik.
7. Billboard (000007), Advertising sesuai dokumen skema.
8. Trigger awal tracked Git; seeder minimum setelah struktur stabil.

Tidak membuat migration adm_*; tunggu audit Excel VBA Admin Keuangan. Tidak membuat ulang user_profil/log_email dari baseline jika CORE menyediakan. Tahap 9A telah mencakup vendor dan seluruh skema non-keuangan; 9C hanya CRUD shared/master Printing. Sebelum DDL, cocokkan nama/tipe/default/FK baseline aktual, dokumentasikan perbedaan material; rincian Advertising dan produksi yang belum terkunci jangan diada-adakan.
