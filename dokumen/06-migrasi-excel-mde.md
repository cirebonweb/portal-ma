# Migrasi dari Excel VBA/Access

## Klarifikasi pemilik — PM-20261205-03 (5 Desember 2026)

VBA tidak mencatat uang fisik yang diterima CS dan uang kembali. Saat memetakan pembayaran MDE yang valid: `uang_bayar = nominal pembayaran sumber`, `uang_terima = uang_bayar`, `uang_kembali = 0`. Ini default transformasi, bukan bukti nominal tender fisik aktual atau pembayaran tambahan. Target `kelebihan_bayar = 0` pada data migrasi normal; verifikasi total, pembayaran bersih dan sisa. Jika data sumber menunjukkan kelebihan/selisih nyata, masukkan ke daftar exception untuk rekonsiliasi, jangan menimpa nominal atau memalsukan pembayaran, metode, tanggal, bukti, refund atau FK. Kontrak ini tidak mengubah aturan pembayaran/refund baru.

Agenda evaluasi (belum persetujuan DDL): sederhanakan `keterangan_legacy` pada `dp_penawaran_isi`/`dp_nota_isi`, `no_referensi_legacy` pada `dp_laporan_isi`; evaluasi penghapusan `legacy_bayar` dan seluruh `is_legacy` (nota, bayar, laporan, laporan_isi), termasuk trigger, backend, UI, test, perlindungan laporan historis, shift 0, HPP/qty dan keputusan B07/T7/T8/9A. Target saldo seragam dari detail pembayaran dikurangi refund jika rekonsiliasi aktual membuktikan layak. Bukti migrasi disarankan berupa backup MDE privat, mapping, hasil rekonsiliasi per record dan agregat, exception serta laporan impor; belum ada kewajiban menambah tabel audit migrasi. Audit perubahan bukan izin melakukan impor. Keputusan aktif dan kontrak 9A di bawah tetap berlaku hingga pengganti disetujui; tidak mengubah trigger atau kolom sekarang.

**L-01 — disetujui 5 Desember 2026:** pemilik memilih A, keterangan umum opsional bagi item baru dan hasil migrasi. B07 telah direvisi di [05](./05-keputusan-terkonfirmasi.md); target skema pada [03 Printing](./03-skema-db-printing.md). Saat implementasi disetujui, petakan keterangan item historis ke `keterangan` tanpa membuang isinya. Kasus legacy terkait dibahas bertahap; tidak ada izin DDL atau impor.

**L-02 — target disetujui 5 Desember 2026:** pemilik memilih A, penghapusan `legacy_bayar` dan `is_legacy` pada `dp_nota` dengan saldo seragam dari agregasi pembayaran dikurangi refund. Rujuk [05 — L-02](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Sebelum implementasi, buktikan untuk setiap nota dan agregat bahwa rincian pembayaran valid dari MDE (slot 1/2 dan bukti sumber yang dapat dipastikan) merekonsiliasi nilai bayar/sisa/total, tanpa pembayaran/refund fiktif atau hitung ganda. Selisih/negatif/kelebihan aktual masuk exception, bukan ditimpa; bila belum dapat direkonsiliasi, tahan penghapusan dan eskalasi ke pemilik. Kasus terkait dibahas bertahap. Kontrak 9A berikut tetap aktif; tidak ada izin DDL, runtime atau impor.

**L-03 — target disetujui 5 Desember 2026:** pemilik memilih A, hapus `dp_nota_bayar.is_legacy`, pertahankan shift 0 dengan label Tanpa Shift, 1/2 jika shift digunakan (opsional, sesuai revisi L-04). Pemetaan nominal mengikuti klarifikasi PM-20261205-03; jangan mengarang metode, urutan, tanggal, bukti, petugas atau FK. Pembayaran historis yang valid ikut agregasi L-02 tepat satu kali. Perlindungan berdasarkan kondisi data dan laporan setelah audit; transaksi baru dapat menggunakan shift 0 ketika operasional tanpa shift sesuai L-04. Rujuk [05](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Kasus terkait dibahas bertahap; kontrak fisik di bawah masih aktif, tidak ada izin impor/DDL.

**L-04 — target disetujui 5 Desember 2026:** hapus kedua flag laporan, rincian mengikuti header; klarifikasi pemilik bahwa shift opsional, baru berjalan beberapa bulan pada 2026 dan dapat ditiadakan. Shift 0 berlaku untuk histori tanpa shift maupun operasional tanpa shift; pertahankan shift 1/2 sumber jika diketahui. Jangan menyamakan shift 0 dengan arsip, status terkunci atau blokir H18. Laporan historis tetap terlindungi dan nominal header/detail/metode direkonsiliasi tanpa mengarang setoran, petugas atau waktu. Mekanisme status Arsip dan H18 diatur pada L-04A; detail koreksi/rekonsiliasi wajib dirancang sebelum implementasi. Rujuk [05 — L-04](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md); aturan importer lama berikut merupakan kontrak runtime saat ini, bukan target baru. Tidak ada izin DDL atau impor.

**L-04A — target disetujui 5 Desember 2026:** status 3 Arsip pada `dp_laporan.status` untuk laporan hasil migrasi; dapat dibuka melalui H18 sesuai kewenangan untuk koreksi berbukti (misalnya audit tahunan). Pertahankan data sumber, metadata/nominal sebelum koreksi dan jejak setoran; tidak mengarang bukti, petugas, waktu, metode atau FK. Rekonsiliasi header/detail/metode/setoran dan pembukuan Admin tetap wajib; jangan otomatis mengubah agregat historis saat H18 dibuka sebelum rekonsiliasi. Status akhir mengikuti L-06D; rincian teknis siklus koreksi belum final. Rujuk [05 — L-04A](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Kontrak runtime lama tetap berlaku sampai pengganti disetujui dan diuji; tidak ada izin DDL atau impor.

**L-05 — target disetujui 5 Desember 2026:** `no_referensi_legacy` → `no_referensi` VARCHAR(100) NULL pada `dp_laporan_isi`. Pemilik menjelaskan bahwa referensi pengeluaran adalah nota/faktur/invoice/PO eksternal atau dapat berupa kode kelompok; Lap Kain 2001 bukan nomor penjualan. Pemilik melaporkan kebiasaan mengisi nomor asal karena wajib. Verifikasi statis: [UserForm1.frm L1060–1064](./lampiran/vba/UserForms/UserForm1.frm#L1060-L1064) dan [L1080–1084](./lampiran/vba/UserForms/UserForm1.frm#L1080-L1084) mewajibkan TxtRptNota pada jalur input/edit; [Module2.bas L256–259](./lampiran/vba/StandardModules/Module2.bas#L256-L259) menyimpan TxtRptNota langsung ke laporan_isi.Nota. Ini tidak membuktikan validitas nomor atau frekuensi pengisian asal. Audit terdokumentasi [penjelasan MDE](./lampiran/penjelasan-mde.md) menyebut tiga baris pengeluaran pada data 2026 yang diaudit. Saat rekonsiliasi, pertahankan nilai referensi asli termasuk yang belum terverifikasi, bedakan dokumen/kode/nomor tak terverifikasi sejauh bukti memungkinkan; jangan paksa referensi palsu, FK palsu, atau ubah nilai historis tanpa bukti. Profiling aktual MDE read-only oleh Cline bila diperlukan pada L-07; belum ada hasil profiling baru. Aturan G04/G16–G20/T7-Q3 tetap, tidak mengizinkan pengeluaran baru. Master kode pengeluaran dibahas saat audit Admin. Tidak ada izin DDL/runtime/impor.

**L-06A — klarifikasi qty 5 Desember 2026:** pemilik menegaskan qty sebagai jumlah satuan barang dan ukuran desimal sebagai lebar/panjang; rumus luas wajib memiliki dimensi. Rujuk [05 — L-06A](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Pertahankan nilai qty/dimensi/nominal MDE yang valid sesuai T8-13; tipe Double di sumber bukan bukti ada/tidaknya pecahan aktual. Profiling L-07 harus mengidentifikasi qty noninteger, dimensi tidak lengkap dan status/riwayat pengambilan yang tidak dapat dipastikan; jangan membulatkan, menebak dimensi, membuat detail pengambilan/SPB fiktif atau menebak status di luar default eksplisit L-06A.2. Rancangan validasi pengambilan tanpa flag nota masih terbuka. Tidak ada izin impor/DDL.

**L-06A.2 — disetujui 5 Desember 2026:** pemilik menetapkan `Barang=NULL` pada VBA menjadi status Belum Diambil (0) di Portal MA; status barang tidak boleh NULL. Tujuan: evaluasi manajemen karena fitur pencatatan belum berjalan sepenuhnya dan diminta langsung oleh Owner. Pertahankan nilai asli di bukti migrasi dan laporkan jumlah default per periode/keadaan nota; bukan bukti fisik belum diambil. Jangan mengubah massal menjadi Sudah berdasarkan usia. Status Belum/Sudah sumber dipertahankan sesuai makna yang terverifikasi; audit arti Sudah sebelum menetapkan qty_diambil per item fisik. Pertahankan aturan nota batal/Jasa F05, tanggal asli jika tersedia, dan jangan membuat riwayat pengambilan/SPB palsu. Hasil profiling aktual, rancangan koreksi status/qty historis dan pengganti is_legacy tetap terbuka; usulan daftar evaluasi tidak boleh memalsukan kesiapan produksi. Rujuk [05](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Tidak ada izin DDL atau impor.

**L-06B — disetujui 5 Desember 2026:** pertahankan `hpp_satuan`/`hpp_total` NULL apabila HPP historis tidak diketahui, bukan nol atau estimasi HPP master sekarang. Pertahankan snapshot yang sah, jangan melakukan backfill tanpa keputusan terpisah. Rekonsiliasi L-07 melaporkan cakupan HPP lengkap/tidak lengkap serta penjualan terkait tanpa mengubah nominal. Rujuk [05 — L-06B](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Tidak ada izin DDL atau impor.

**L-06C — disetujui 5 Desember 2026:** pengaturan shift terpusat bertanggal efektif, tidak mengubah histori otomatis. Pemilik menetapkan default migrasi Tanpa Shift (0), dengan kemungkinan pemeriksaan laporan harian terutama 2026 sebelum pemetaan final, atau pemberlakuan shift saat Portal MA telah digunakan. Manajemen menentukan/mengedit tanggal awal shift setelah fitur Nota Digital Printing dinyatakan cukup. Klarifikasi atas L-03/L-04: informasi shift sumber yang tersedia harus dipertahankan dalam bukti migrasi; jangan mengarang atau menghilangkan informasi, menggabungkan/memisahkan laporan, memindahkan pembayaran atau mengubah setoran tanpa rekonsiliasi dan persetujuan. L-07 perlu profiling per tanggal/shift (khususnya 2026), potensi benturan unique tanggal/shift dan konsistensi header-detail-pembayaran-refund-setoran; pemetaan akhir ditentukan menjelang migrasi sesuai kesiapan manajemen. Rujuk [05 — L-06C](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Kontrak importer lama di bawah tetap baseline, tidak ada izin DDL, impor atau cutover.

**L-06D — disetujui 5 Desember 2026:** laporan hasil migrasi berstatus Arsip yang dibuka H18 kembali ke Arsip setelah koreksi dan rekonsiliasi disetujui, tanpa setoran baru. Pertahankan sumber, bukti perubahan sebelum/sesudah, petugas, waktu, alasan dan fakta setoran lama; jangan membuat penerimaan/setoran/refund fiktif atau menimpa histori otomatis. Rancangan identifikasi siklus koreksi, izin penutupan dan rekonsiliasi Admin menunggu audit L-06E; rujuk [05 — L-06D](./05-keputusan-terkonfirmasi.md) dan [03 Printing](./03-skema-db-printing.md). Belum ada izin DDL, impor atau cutover.

**L-07 — disetujui pemilik 5 Desember 2026:** audit data aktual sumber Nota MDE secara read-only sekarang, tanpa impor; rujuk [05 — L-07](./05-keputusan-terkonfirmasi.md) dan [laporan L-06E §8](./laporan/aud-03-l06e-audit-legacy.md#8-keputusan-lanjutan-dan-l-07). Gunakan salinan konsisten terbaru yang tersedia, verifikasi identitas, hash, periode aktual dan keterbatasan setiap berkas; sumber lama tetap utuh. Jika hanya snapshot lama tersedia, hasil berlaku untuk snapshot tersebut. Rekonsiliasi ledger per nota dan agregat, laporan per tanggal/shift, status/qty pengambilan, dimensi, HPP, referensi/relasi, tipe/rentang, allocator, mapping serta exception. Bedakan nilai sumber, hasil kalkulasi dan asumsi yang tidak terbukti. Simpan bukti per record secara privat; commit hanya laporan agregat/redaksi aman. Jangan mengarang transaksi, memperbaiki data, mengaktifkan guard impor, menulis ke DB, atau melakukan cutover. Lima penghapusan ditahan; tiga rename tetap bersyarat dan belum diizinkan implementasi. Rancangan teknis menunggu evaluasi hasil dan keputusan pemilik.

**R-01 — disetujui pemilik 5 Desember 2026:** lengkapi tanggal pembayaran historis yang kosong hanya dari bukti laporan harian yang terverifikasi dengan kecocokan nomor nota, nominal, metode, identitas pembayaran, padanan satu-ke-satu dan persetujuan rekonsiliasi. Rujuk [05 — R-01](./05-keputusan-terkonfirmasi.md) dan [L-07](./laporan/aud-03-l07-rekonsiliasi-mde.md). Pertahankan sumber NULL dan jejak bukti/persetujuan dalam manifest privat; review konflik tanggal/urutan, tiga kandidat sebelum tanggal nota dan risiko klaim bukti ganda. Kandidat bukan tanggal final. Kasus belum terbukti ditahan untuk keputusan terpisah, tidak memakai tanggal nota/tanggal impor sebagai tebakan. Tidak mengubah nullability `tgl_bayar`, data sumber, DDL atau kontrak fisik; bukan izin impor, eksekusi rekonsiliasi atau cutover.

## Kontrak importer setelah penutupan 9A (masih aktif)

Importer belum dibangun. Gunakan koneksi khusus dan transaksi atomik; verifikasi `SELECT DATABASE()` pada koneksi yang sama sebelum mutasi. Aktifkan `@portal_ma_import_legacy=1` hanya pada koneksi itu. Tulis snapshot eksplisit `is_legacy`, `legacy_bayar`, `bayar`, `sisa`, `kelebihan_bayar` dan nominal header laporan. `legacy_bayar` BIGINT signed NOT NULL DEFAULT 0 setelah R9D-01 adalah anchor net historis terverifikasi, bukan penjumlahan ulang slot pembayaran. Jangan membuat pembayaran/refund historis sintetis untuk menutup selisih; baris pembayaran historis yang valid diberi `is_legacy=1` sehingga tidak double count. Refund yang sudah tercermin dalam anchor tidak dimasukkan ulang sebagai delta modern.

Variabel sesi MySQL tidak ikut rollback. Selalu reset `@portal_ma_import_legacy=0` dalam `finally`, baik setelah commit sukses maupun error/rollback, sebelum koneksi dipakai ulang/dikembalikan ke pool. Uji penutupan 9A membuktikan reset pada kedua jalur; ini bukan importer lengkap.

Sesudah import, pembayaran baru `is_legacy=0` menambah anchor sebagai delta; refund modern sah menguranginya. Update total nota menghitung ulang sisa/kelebihan, bukan harga/HPP historis. Kalkulasi normal menolak saldo bersih negatif; snapshot signed legacy hanya dipertahankan melalui kontrak import, bukan clamp.

Laporan historis tanpa shift memakai 0 dan tidak menerima detail operasional atau refund modern. Pembayaran baru nota lama masuk laporan shift 1/2. Header legacy tidak berubah ketika metadata diperbarui. Sebelum rekalkulasi terencana, cocokkan header-detail, metode, referensi dan selisih melalui staging/exception. Hanya setelah rekonsiliasi yang disengaja aktifkan `@portal_ma_reconcile_legacy=1` untuk rekalkulasi; reset ke 0 dalam `finally`. Guard bukan permission pengguna dan tidak boleh berasal dari payload request. Jangan memakai guard rekonsiliasi untuk menyamarkan transaksi operasional sebagai histori.

Dokumen ini hanya mencatat konteks migrasi dan kebijakan pemindahan data.
Struktur berkas lama yang telah diaudit tersedia di
[`lampiran/penjelasan-mde.md`](./lampiran/penjelasan-mde.md). Struktur aplikasi
baru ditentukan oleh `app/Database/Migrations/`; aturan bisnis dijelaskan pada
[log keputusan](./05-keputusan-terkonfirmasi.md).

## Cakupan

- Aplikasi lama menyimpan nota penjualan dan laporan harian dalam berkas Access
  `.mde`.
- Persediaan, produksi, pekerjaan Mitra, dan pengambilan adalah fitur baru.
- Berkas `.mde` sudah diaudit secara read-only. Jangan menyalin detail struktur
  tabel lama ke dokumentasi ini; gunakan hasil audit di lampiran.

## Kebijakan migrasi

- Impor seluruh data sejak 2023 setelah aplikasi baru siap; gunakan data 2026
  untuk pengujian.
- Pertahankan nomor nota lama. Nomor berlanjut antar tahun.
- Karena aplikasi lama tetap dipakai hingga cutover, lakukan impor awal lalu
  salin perubahan terakhir (delta) sebelum perpindahan operasional.
- Data lama menyimpan beberapa nilai sebagai teks dan tidak seluruhnya cocok
  langsung dengan model baru. Validasi pemetaan dengan hasil audit di lampiran
  dan aturan bisnis pada log keputusan sebelum impor.

## Membaca ulang Access

Utamakan hasil audit tersimpan. Bila audit perlu diulang, gunakan skrip
read-only berikut dengan jumlah contoh baris yang dibatasi:

```powershell
powershell -ExecutionPolicy Bypass -File dokumen\lampiran\read-access-schema.ps1 `
  -Path "dokumen\lampiran\nama-berkas.mde" `
  -OutFile "dokumen\lampiran\mde-struktur.txt" `
  -SampleRows 10
```

File `.mde` menyimpan kode VBA dalam bentuk terkompilasi; kode sumber hanya
dapat diaudit bila file `.mdb` atau `.accdb` asli tersedia.


## Kompatibilitas laporan MDE pasca Audit G

Sumber: [db_laporan-struktur.txt](https://github.com/cirebonweb/digital-printing/blob/main/dokumen/lampiran/db_laporan-struktur.txt). Pertahankan nama, qty, satuan, harga, pemasukan, pengeluaran, keterangan asli dan nomor nota. Pengeluaran lama (mis. Lap Kain, nomor 2001) bukan FK nota penjualan; identitas asli harus tetap terbaca. Pemetaan metode/status dari teks lama hanya jika diketahui; jangan mengarang urutan atau shift yang tidak tersedia. T7-Q1: gunakan shift 0 untuk laporan historis tanpa shift; shift 1/2 hanya operasional. T7-Q3: nota_bayar_id nullable dan UNIQUE jika terisi; tautkan pembayaran historis hanya jika relasi dapat dipastikan, lainnya NULL. Pecah slot pembayaran MDE menjadi baris penerimaan, pertahankan tanggal/nominal; audit qty pecahan sebelum konversi integer, jangan cast diam-diam. Status pengambilan legacy tidak boleh direkayasa menjadi detail item/SPB yang tidak tersedia. Header historis pemasukan/pengeluaran/pendapatan tetap dapat direkonsiliasi; transaksi baru mengikuti G pada 05. Tidak melakukan impor pada tahap dokumentasi.


Tahap 8B: HPP snapshot tidak diketahui NULL, shift pembayaran legacy 0, bukti historis nullable, simpan nomor referensi non-nota asli. Qty nota pecahan dipertahankan (DECIMAL, input baru integer); data yang tidak terpetakan tetap staging/exception, jangan FK palsu. Proteksi is_legacy tidak boleh menghalangi pembayaran baru pada nota lama: rekonsiliasi saldo impor lalu terapkan delta transaksi baru. Jangan mengubah nominal historis dengan formula baru. Allocator disetel setelah impor/delta tanpa menurunkan nomor yang sudah dipakai. Tabel produksi/persediaan/Billboard/Advertising merupakan fitur baru, bukan target migrasi MDE Printing; dibuat sejak skema awal, CRUD kemudian. Aplikasi Excel VBA Admin Keuangan adalah sumber berbeda dan perlu audit tersendiri sebelum membuat adm_*.
