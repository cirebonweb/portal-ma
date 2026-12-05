# Log Keputusan Terkonfirmasi

> Keputusan aktif terbaru: Audit A–H di bawah. Catatan K historis dipertahankan untuk konteks keputusan produksi/persediaan; jika bertentangan, A–H berlaku.

## Keputusan aktif nota Printing — Audit A–H (28–30 November 2026)

Bagian ini adalah sumber tunggal keputusan bisnis terbaru ekosistem nota. ID A–H merupakan identitas konfirmasi, bukan status implementasi. Ketentuan K sebelumnya berlaku sepanjang kompatibel; bagian historis di bawah tidak mengungguli keputusan ini. Tidak ada perubahan kode/migration/trigger dalam konsolidasi ini.

### A — Alur nota
| ID | Keputusan |
|---|---|
| A01, A07, A09, A12 | Penawaran opsional, terpisah dari nota, masa berlaku wajib, konversi tanpa input ulang dengan validasi H02; pertahankan harga disetujui, cegah konversi ganda. |
| A02 | File dan persetujuan desain tidak dicatat. |
| A03, A13 | Target selesai opsional per item. |
| A04, A08, A10 | Draft nota ditiadakan (mengganti jawaban awal); nomor otomatis saat simpan, status awal Belum Bayar. Header tidak dihapus permanen. |
| A05, A06 | Konsumen terdaftar wajib, tidak ada konsumen umum generik. |
| A11 | Nota langsung tanpa Penawaran boleh. |

Nomor varchar lima digit berlanjut antar tahun, nomor batal tidak digunakan kembali (K-08/K-37). Penawaran belum memengaruhi pembayaran, stok atau laporan. Draft pekerjaan cetak berbeda dan tidak dihapus.

**Keputusan 9H (2 Desember 2026):** nomor otomatis `PNW-00001`, minimal lima digit, unik dan berlanjut antar tahun dengan allocator khusus. Tanggal berlaku inklusif; periksa kedaluwarsa pada baca dan mutasi tanpa scheduled job, kecuali status ditolak atau dikonversi. H01 untuk membuat dan merevisi sebelum persetujuan tanpa mengganti nomor; H02 baseline sementara untuk menyetujui, menolak, dan memvalidasi konversi. Perubahan transaksi setelah disetujui membutuhkan Penawaran baru dan persetujuan ulang; dokumen lama tetap sebagai histori dan tidak dapat dikonversi setelah diganti. Penawaran yang dikonversi tidak dapat diubah.

**Penutupan teknis Penawaran 9H:** H07 terpisah dari H02, oleh validator sesi terhadap rincian dengan fingerprint terkini dalam transaksi. Revisi membatalkan validasi; pengganti tidak mewarisinya. Konversi H02 tidak memerlukan H03 atau H07 jika bukti H07 yang diwajibkan sudah sah. Nota menyalin validator dan waktu H07, bukan metadata H02. Jika batas terkini mewajibkan H07 dan belum ada bukti, validasi terpisah sebelum konversi. Form revisi memakai nominal tersimpan secara eksak; pilih persen secara eksplisit untuk menghitung ulang dan periksa preview. Item baru menyimpan kategori dan rumus, bukan HPP; legacy tanpa snapshot wajib direvisi dan disetujui ulang.

### B — Input item
| ID | Keputusan |
|---|---|
| B01, B08 | Tema wajib; tema berbeda menjadi item terpisah. |
| B02, B06 | Input dinamis mengikuti rumus produk; ukuran default terkunci. |
| B03, B11 | Satu finishing per item; teks khusus jika custom. |
| B04 | Qty integer positif; ukuran desimal diperbolehkan. |
| B05, B12 | Tidak ada biaya tambahan item; desain/pemasangan dan jasa lain sebagai item Jasa terpisah. |
| B07 (revisi L-01, 5 Desember 2026) | Keterangan umum per item Penawaran dan Nota bersifat opsional, berlaku untuk transaksi baru maupun hasil migrasi. Target nama kolom `keterangan` pada `dp_penawaran_isi` dan `dp_nota_isi`, VARCHAR(255) NULL, menggantikan `keterangan_legacy` tanpa kolom duplikat. Disetujui pemilik melalui pilihan A dalam pembahasan L-01. Konsep disetujui, implementasi belum diizinkan; lihat [03](./03-skema-db-printing.md) dan [06](./06-migrasi-excel-mde.md). |
| B09 | Produk nonaktif tidak dapat dipilih baru, riwayat tetap tampil. |
| B10 | Target boleh diubah sesuai hak akses/kondisi nota. |

Kategori Cetak/Jasa; Internal/Mitra adalah jalur produksi, bukan kategori. Harga minimum toggle item rumus luas sesuai K-10/K-57/K-105; bukan kolom master.

### C — Harga, promo, diskon
| ID | Keputusan |
|---|---|
| C01 | Harga readonly dari master; terendah dari default, promo aktif, tipe/grup, khusus konsumen; snapshot transaksi. |
| C02, C12 (klarifikasi R-05C.1) | Diskon nota dibatasi maksimal pada setting aplikasi, tanpa jalur 100%; angka batas dan detail validasi/otorisasi menunggu finalisasi. |
| C03 | Harga promo/khusus boleh mendapat diskon nota. |
| C04, C14 | Harga bersih tiap item wajib lebih besar dari HPP, termasuk alokasi diskon header; sama dengan HPP ditolak. |
| C05 | H19 mengganti ketentuan visibilitas awal; CS juga boleh melihat HPP. |
| C06, C07 | Pembulatan ke atas Rp500 pada item dan total nota setelah potongan masing-masing. |
| C08, C10 | Tidak berlaku: biaya tambahan dan Draft ditiadakan. |
| C09, C15 | Harga Penawaran disetujui dipertahankan; jika tidak memenuhi HPP terbaru, tolak konversi, revisi dan setujui ulang. |
| C11, C13 (target direvisi R-05C.1) | Tidak ada diskon 100% untuk nota baru. Bantuan perusahaan tetap memakai nominal nota utuh dan dibebankan pada pengeluaran Admin Keuangan; mekanisme penyelesaian belum final. Kontrak runtime lama masih berlaku sampai revisi diuji. |

Promo = potongan produk/item; diskon = potongan subtotal nota. Persen atau nominal, nilai pasangannya dihitung otomatis (bukan dua potongan). Harga berlaku → rumus produk/harga minimum → promo yang belum diperhitungkan → pembulatan item → subtotal → diskon header → pembulatan total → validasi. Jangan mengurangi promo dua kali. Diskon di luar batas memerlukan H07; pengecualian HPP hanya diskon 100% tervalidasi. Nilai diskon berbeda dari estimasi beban HPP. Snapshot HPP dan alokasi diskon efektif proporsional dengan residu deterministik disetujui pada Tahap 8B (lihat 03). Harga historis tidak berubah akibat master.

### D — Perubahan dan batal
| ID | Keputusan |
|---|---|
| D01 | Edit sebelum lunas dan belum diproduksi. |
| D02 | Edit boleh menyebabkan kelebihan bayar jika belum diproduksi; refund mengikuti E. |
| D03 | Nota lunas tidak ditambah item; buat nota baru. |
| D04 | Sudah layout belum dicetak boleh diubah dengan validasi H12 dan penyesuaian data produksi. |
| D05, D06 | Item selesai produksi tidak dihapus; nota sudah diproduksi tidak dibatalkan. |
| D07, D09 | Alasan batal wajib; header nomor/tanggal/konsumen tetap, rincian dihapus (K-12/K-22). |
| D08 | Tidak berlaku karena Draft ditiadakan. |
| D10 | Tidak perlu log khusus edit nota. |
| D11 | Seluruh barang diambil: nota tidak boleh diedit. |
| D12 | Nota batal tidak diaktifkan kembali. |

Nota yang menerima pembayaran aktual atau memiliki refund tidak boleh dibatalkan. Pembatalan boleh setelah seluruh pembayaran salah dikoreksi secara sah dan tidak ada pembayaran aktual/refund atau relasi yang menghalangi. Header dan jejak koreksi tetap tersimpan. Spesifikasi barang tercetak tidak boleh diubah; jangan membalik stok otomatis. Status nota 0 Belum Bayar, 1 Belum Lunas, 2 Lunas, 3 Batal. Kelebihan bayar informasi saldo terpisah. Diskon 100% disetujui otomatis Lunas.

Keputusan audit teknis 9G: pertahankan snapshot harga, kategori, rumus, dan HPP item lama; master aktif hanya untuk item baru. Tahan perubahan basis promo jika tarif satuan tidak pasti. HPP historis `NULL` tidak diganti dan tidak menghalangi edit nonfinansial yang sah; tahan perubahan yang perlu memvalidasi margin yang tidak diketahui. H12 boleh melepas alokasi layout yang belum diproses bila tanpa penggunaan bahan, mutasi stok, atau konsekuensi produksi. Lepas hanya relasi yang terdampak, atomik dengan perubahan nota, tanpa menghapus alokasi lain atau membangun CRUD produksi.

### E — Pembayaran
| ID | Keputusan |
|---|---|
| E01 | Campuran metode dicatat terpisah; DP/pelunasan/cicilan tanpa batas; Tunai/Transfer/QRIS. |
| E02 | Bukti Transfer dan QRIS wajib. |
| E03 | Tanggal transaksi sebenarnya (tanggal transfer); waktu input terpisah. |
| E04 | Koreksi metode oleh petugas H09. |
| E05 | Salah nominal: hapus pembayaran salah dan input ulang dengan validasi. |
| E06 | Buka laporan terkunci sebelum koreksi. |
| E07 | Satu transfer untuk beberapa nota: input masing-masing. |
| E08 | Transfer langsung berlebih: catat sejumlah tagihan, selisih di luar aplikasi. |
| E09–E11 | Alasan refund opsional; metode fleksibel; tidak perlu persetujuan tambahan dari petugas berwenang. |
| E12 (target direvisi R-05C.1) | Jalur diskon 100% dan otomatis Lunas untuk nota baru dihapus pada target. Bantuan perusahaan tidak otomatis Lunas tanpa dasar penyelesaian sah; histori dipertahankan. |
| E13 | Refund akibat edit sebelum produksi: hari sama sebelum setor dan laporan terbuka oleh H10; setelah setor atau hari berikutnya H11. |

Uang bayar = uang terima − kembalian. Bayar bersih = jumlah uang bayar − refund; sisa = max(0,total−bayar bersih); kelebihan = max(0,bayar bersih−total). Kembalian langsung bukan refund kedua. Contoh tagihan 200.000, terima 250.000, kembali 50.000, bayar 200.000; terima 150.000 berarti sisa 50.000.

Penyempurnaan 9G: edit sah yang menambah kelebihan membuat `dp_nota_refund_dasar` secara atomik, sebesar **kenaikan** kelebihan, bukan seluruh saldo. Refund aktual langsung atau tertunda merujuk dasar yang sama; beberapa pengembalian per dasar boleh, masing-masing maksimum `min(sisa dasar, kelebihan aktual)` di bawah lock nota. Petugas H10/H11 dapat mencatat terpisah tanpa H04, termasuk setelah nota menjadi lunas akibat edit. H09 menahan penghapusan pembayaran yang dapat merusak dasar yang belum selesai. Dasar tidak digunakan sebagai log umum, persetujuan, atau pembukuan; tidak mengurangi saldo dan tidak dibuat secara sintetis untuk data lama.

Keputusan audit teknis 9G: urutan pembayaran diterbitkan tidak dipakai ulang dan pembayaran selanjutnya tidak dinomori ulang. Simpan identitas nota/pembayaran, urutan, nominal, metode, laporan, petugas, waktu, alasan, dan bukti lama secara persisten; pertahankan laporan meski nol jika memiliki jejak koreksi. Setelah refund, tahan penghapusan pembayaran untuk rekonsiliasi; koreksi metode tanpa perubahan nominal tetap boleh pada laporan terbuka, relasi sah, dan kontrak uang terima/kembalian serta bukti yang sesuai. Jangan membuka laporan otomatis atau memindahkan refund.

Untuk H10, petugas memilih satu laporan modern terkait pengembalian aktual hari yang sama, terbuka dan belum pernah diterima. Bila sebagian atau seluruh penerimaan pernah disetor (termasuk setelah H18) atau refund dilakukan di hari berikutnya, seluruh refund masuk H11 dengan `laporan_id = NULL`, tanpa mengubah laporan CS lama. Tidak ada pembagian refund antar laporan atau H10/H11; pilih metode pengembalian aktual, tidak harus sama dengan pembayaran. Rencana pengembalian bukan refund dan tidak mengurangi saldo.

#### Konsep refund Admin Keuangan (disimpan sekarang, modul lanjutan)
Refund hanya akibat perubahan pesanan belum diproduksi, maksimum kelebihan bayar. Pembayaran awal dipertahankan; jangan samakan dengan koreksi pembayaran salah. Catat nota, nominal, metode, tanggal, petugas, alasan opsional; cegah duplikasi. Sebelum setor mengurangi penerimaan bersih sesuai metode tanpa pelaporan manual ganda; setelah setor/hari berikutnya dicatat keuangan tanpa mengubah laporan shift lama. Modul refund keuangan belum tersedia; audit teknis menentukan pencatatan minimal saldo nota ketika uang dikembalikan. Struktur penyimpanan disetujui: tabel dp_nota_refund terpisah (T7-Q2); rincian kolom/FK final pada 03 (T8-08–T8-10). E08 berbeda dari refund perubahan nota. Urutan penerimaan per nota dan status sesudah bayar dibentuk otomatis; refund tidak menambah urutan penerimaan. Urutan pencatatan merupakan rekomendasi teknis; koreksi tidak boleh diam-diam mengubah laporan terkunci.

### F — Pengambilan / SPB

**Keputusan 9H (2 Desember 2026):** SPB otomatis `SPB-00001`, minimal lima digit, unik di Printing, berlanjut antar tahun, tidak digunakan kembali, dan memakai allocator khusus. `no_spb` tetap NULL untuk manual; beberapa SPB per nota dan tidak ada tabel SPB terpisah. H14 hanya memperbaiki salah catat (qty, nama, tanggal), dengan audit sebelum/sesudah, petugas, waktu, dan alasan. Pembatalan karena tidak pernah terjadi tidak menghapus jejak asli. Qty dan status dikalkulasi kembali secara atomik; bukan pengembalian fisik, qty negatif, atau modul retur.
| ID | Keputusan |
|---|---|
| F01, F08 | Boleh sebelum lunas, hanya barang selesai diproduksi. |
| F02, F03 | Nama pengambil wajib, tanggal input manual. |
| F04 | Koreksi H14. |
| F05 | Nota seluruh Jasa otomatis Sudah Diambil; tidak ada barang fisik. |
| F06, F07 | Status per item; keterangan sebagian tidak perlu. |
| F09 | Menu khusus barang belum diambil (sudah selesai produksi). |
| F10–F13 | SPB opsional terhubung ID nota; status otomatis dengan SPB, manual tanpa SPB. |
| F14–F16 | Beberapa SPB per nota; qty pengambilan dicatat; manual/SPB boleh digabung tanpa hitung ganda. |
| F17, F18 | Petugas fleksibel sesuai H13; tombol ambil semua barang tersisa yang siap, kedua mode. |

Status 0 Belum Diambil, 1 Sudah Diambil, 2 Diambil Sebagian. Ringkasan header mengikuti item Cetak; Jasa tidak memengaruhi status fisik. Usulan riwayat pengambilan bersama dengan nomor SPB opsional dan qty manual juga tercatat agar mode campuran konsisten; simpan nama, tanggal, petugas tiap kejadian. SPB berbeda dari SPK 1:1 nota tanpa tabel tersendiri (K-44/K-45/K-89). Perlu mekanisme sah menandai selesai produksi sebelum modul cetak lengkap.

### G — Laporan harian per shift
| ID | Keputusan |
|---|---|
| G01 | Satu laporan per tanggal+shift; shift 1 setor sore hari sama, shift 2 pagi berikutnya. |
| G02, G03 | Pembayaran otomatis masuk saat simpan; Tunai/Transfer/QRIS terpisah. |
| G04 | Tidak input pengeluaran operasional baru; kolom historis tetap. |
| G05, G06 | Nominal setor otomatis; jika berbeda isi aktual dan alasan wajib; nominal asli tidak berubah. |
| G07, G08 | Kunci otomatis setelah serah terima; petugas menyerahkan, menerima, mengetahui. |
| G09 | H18 membuka Diserahkan (1) atau Terkunci (2) menjadi Terbuka (0), dengan alasan wajib. Arsipkan metadata siklus lama di `dp_laporan_log`, lalu reset metadata siklus aktif dalam transaksi yang sama. |
| G10, G11, G12 | Tanpa transaksi tidak perlu laporan; format baru; omzet/piutang terpisah. |
| G13 | Tanggal transaksi sebenarnya, shift saat input; buka laporan tujuan jika terkunci. |
| G14, G15 | Metode dan status pembayaran kolom terpisah pada dp_laporan_isi untuk filtering; keterangan otomatis Bayar ke-n. |
| G16–G20 | Pertahankan qty, satuan, harga, pemasukan, pengeluaran dan keterangan historis MDE; pengeluaran operasional tidak diinput baru. |

| Nota | Nama | Metode | Status | Pemasukan | Pengeluaran | Keterangan |
|---|---|---|---|---:|---:|---|
| 19001 | Ahmad | Tunai | Lunas | 200000 | 0 | Bayar ke-1 |
| 19002 | Budi | Transfer | Belum Lunas | 150000 | 0 | Bayar ke-1 |
| 19002 | Budi | QRIS | Lunas | 350000 | 0 | Bayar ke-2 |

Status snapshot setelah pembayaran, bukan status nota terkini. Tidak perlu kolom bayar_ke di dp_laporan_isi. nota_bayar_id nullable dan UNIQUE jika terisi telah disetujui (T7-Q3); wajib untuk penerimaan baru melalui validasi backend. Data legacy yang tidak dapat dipetakan tetap NULL. Shift 0 khusus Legacy (T7-Q1). Tanggal setoran berbeda dari tanggal laporan; nontunai bukan kas fisik. Refund sebelum setor mengurangi penerimaan bersih sesuai metode tanpa hitung ganda. Header historis pemasukan/pengeluaran/pendapatan tetap kompatibel. Jangan mengarang metode/status/urutan/shift data lama; lihat 06.

### H — Hak akses
CORE dan konfigurasi APP CrbAkses/CrbMenu tetap digunakan. Matriks H berikut adalah referensi aktivitas dan kewenangan historis, bukan nama group pasti atau keputusan final. Pembatasan satu group T7-Q4 digantikan oleh arah konsep multi-group pada keputusan pemilik terbaru di bawah; source lama belum direvisi. Admin aplikasi tidak otomatis memiliki hak transaksi. Backend menegakkan izin dan kondisi bisnis.

| ID | Aktivitas | Pengguna berwenang |
|---|---|---|
| H01 | Membuat Penawaran | Admin Keuangan, Manajemen |
| H02 | Validasi konversi Penawaran | Admin Keuangan, Manajemen, Supervisor |
| H03 | Membuat nota | CS, Supervisor, Desainer, Admin Keuangan |
| H04 | Mengubah nota | CS, Supervisor, Admin Keuangan |
| H05 | Membatalkan nota | Supervisor, CS |
| H06 | Promo dan diskon normal | CS, Supervisor, Manajemen, Admin Keuangan |
| H07 (baseline historis; target R-05C.1) | Validasi diskon khusus; jalur 100% tidak berlaku pada target, batas dan kebutuhan persetujuan masih dibahas | Supervisor, Manajemen (baseline, bukan grant baru) |
| H08 | Menerima pembayaran | CS, Manajemen |
| H09 | Koreksi/hapus pembayaran salah | Admin Keuangan, CS |
| H10 | Refund sebelum setor | CS, Admin Keuangan |
| H11 | Refund setelah setor | Admin Keuangan, Manajemen |
| H12 | Validasi perubahan produksi | Kepala Produksi, Supervisor, CS |
| H13 | Pengambilan/SPB | CS, Operator, Kepala Produksi, Supervisor |
| H14 | Koreksi pengambilan | Kepala Produksi, Supervisor, CS |
| H15 | Menyerahkan laporan | CS, Supervisor |
| H16 | Menerima/mengunci laporan | Admin Keuangan, Manajemen |
| H17 | Mengetahui laporan Diserahkan/Terkunci tanpa mengubah status; bukan prasyarat H15/H16 | Supervisor, Manajemen |
| H18 | Membuka laporan Diserahkan/Terkunci dengan alasan | Admin Keuangan, Manajemen |
| H19 | Melihat HPP/margin | Supervisor, Admin Keuangan, Manajemen, CS |
| H20 | Master harga/batas diskon | Supervisor, Manajemen |

Konfirmasi 9F: H15 mencatat setoran aktual; H16 menerima nilai yang sudah diserahkan dan mengunci. Tidak disyaratkan petugas serah, terima, dan mengetahui berbeda sampai finalisasi wewenang bersama manajemen. H18 mengarsipkan nominal otomatis/aktual, selisih, alasan, petugas, dan waktu siklus lama; gunakan beberapa entri terstruktur dalam `dp_laporan_log` bila perlu, tanpa pemotongan data. Metadata serah, terima, mengetahui, penguncian, dan setoran aktual direset pada siklus aktif. Laporan legacy hanya-baca.

### Keputusan teknis Tahap 7 — disetujui pengguna

| ID | Keputusan |
|---|---|
| T7-Q1 | Shift 0 = Legacy untuk laporan historis tanpa shift; 1 dan 2 untuk operasional. Jangan mengarang shift lama. |
| T7-Q2 | Refund disimpan di tabel dp_nota_refund terpisah. Pembayaran asli tetap utuh; modul Admin Keuangan penuh menyusul. |
| T7-Q3 | dp_laporan_isi.nota_bayar_id nullable dan UNIQUE jika terisi, FK ke pembayaran; wajib untuk penerimaan baru melalui aturan aplikasi. Legacy yang tidak bisa dipetakan tetap NULL. |
| T7-Q4 | Historis: pertahankan satu group per pengguna, CORE dan matriks H01–H20. Nama group aktual dan validasi aksi dipetakan pada Tahap 8 tanpa sistem role baru. Batas single-group digantikan arah konsep terbaru 30 November 2026; lihat keputusan pemilik di bawah. |

Evaluasi Tahap 7 diterima dengan koreksi: adaptasi baseline digital-printing; master bahan minimum P1; SQL trigger harus versioned; tidak menambah omzet/piutang ke dp_laporan; Penawaran tidak memblokir nota langsung; pemasangan CORE dan perubahan route menunggu implementasi. Database lokal tidak boleh dihapus karena audit runtime belum berhasil. Lihat 04 untuk status audit dan 03 untuk rancangan skema. Persetujuan ini bukan izin menjalankan DDL.

### Keputusan final Tahap 8B — disetujui 30 November 2026

| ID | Keputusan |
|---|---|
| T8-01 | Baseline Create bersih; Alter hanya setelah baseline diterapkan pada environment yang harus dipertahankan. SQL tracked Git, path eksplisit, bukan glob mutable. |
| T8-02 | Hanya dp_nota.penawaran_id nullable UNIQUE FK; tidak ada dp_penawaran.nota_id. Penawaran opsional, konversi atomik dengan lock; nota langsung tidak menunggu CRUD Penawaran. |
| T8-03 | dp_nomor_urut allocator row lock, no_nota varchar(10) minimal lima digit, lintas tahun, tidak reuse nomor batal. Setelah impor/delta gunakan maksimum nomor numerik historis dan allocator yang sudah terpakai, tidak menurunkan nilai. |
| T8-04 | dp_nota.bayar = penerimaan bersih dikurangi refund sah; sisa dan kelebihan_bayar terpisah; tidak ada kolom bayar_bruto/bayar_bersih duplikat. |
| L-02 (5 Desember 2026) | Pemilik memilih A: setujui target penghapusan `dp_nota.legacy_bayar` dan `dp_nota.is_legacy`; saldo seragam per nota = total `dp_nota_bayar.uang_bayar` dikurangi total refund aktual yang sah (`dp_nota_refund.nominal`), termasuk pembayaran hasil migrasi tanpa hitung ganda. Pertahankan total, bayar, sisa, kelebihan_bayar; sisa/kelebihan mengikuti T8-04/E. Implementasi hanya setelah rekonsiliasi MDE dan audit ketergantungan, penyelesaian kasus legacy terkait dan izin terpisah. Kontrak fisik 9A masih aktif sampai pengganti diterapkan dan diuji; L-03 mengatur target flag pembayaran. Jangan membuat transaksi sintetis, mengubah aturan refund, atau membuka tahap 10. |
| L-03 (5 Desember 2026) | Pemilik memilih A: target hapus `dp_nota_bayar.is_legacy`; seluruh pembayaran mengikuti agregasi L-02. Pertahankan `shift=0` dengan label Tanpa Shift, `1/2` jika shift digunakan. Pembatasan awal shift 0 hanya histori direvisi oleh klarifikasi L-04: shift opsional untuk transaksi baru maupun migrasi. Perlindungan koreksi, bukti, refund dan relasi laporan berdasarkan kondisi data/laporan setelah audit dependensi; shift saja tidak dianggap bukti lengkap asal data atau kewenangan. L-04 mengatur target laporan dan revisi shift. Kontrak fisik 9A tetap berlaku hingga pengganti diterapkan dan diuji; tidak ada izin implementasi, DDL atau impor. |
| L-04 (5 Desember 2026) | Pemilik memilih A: target hapus `dp_laporan.is_legacy` dan `dp_laporan_isi.is_legacy`; rincian mengikuti perlindungan header. Klarifikasi pemilik: shift opsional, baru berjalan beberapa bulan pada 2026 dan dapat ditiadakan lagi. Revisi target L-03/T7-Q1: `shift=0` Tanpa Shift dapat berlaku untuk data migrasi maupun transaksi baru ketika operasional tanpa shift; 1/2 jika shift digunakan. Shift bukan asal data, status atau kewenangan. Persetujuan penghapusan flag tidak berarti semua shift 0 harus terkunci atau dilarang H18. Laporan historis tetap dilindungi dari perubahan operasional, termasuk yang memiliki shift 1/2; metadata tidak diketahui tidak direkayasa. Status Arsip dan kewenangan H18 diatur pada L-04A; kebijakan pemilihan shift per periode, relasi/refund/rekonsiliasi, dan dampak lintas modul menunggu pembahasan serta audit. Kontrak fisik lama masih aktif sampai pengganti disetujui dan diuji. Tidak ada izin DDL, runtime atau impor. |
| L-04A (5 Desember 2026) | Pemilik memilih A dengan koreksi eksplisit: tambah nilai `3 = Arsip` pada kolom `dp_laporan.status` yang sudah ada; pertahankan 0 Terbuka, 1 Diserahkan, 2 Terkunci. Laporan Arsip (termasuk hasil migrasi) tetap dapat dibuka melalui H18 oleh petugas berwenang untuk revisi, misalnya temuan audit tahunan terkait pembukuan Admin vs laporan harian CS. Revisi target G09/H18/konfirmasi 9F: H18 dapat membuka status 1/2/3 dengan alasan wajib dan jejak siklus lama; bukan penguncian permanen atau izin mutasi tanpa batas. Shift tidak menentukan status atau kewenangan. Pertahankan bukti, metadata/nominal lama dan rekonsiliasi; jangan mengarang petugas, waktu atau setoran historis, jangan menghapus jejak setoran terdahulu atau menganggap pembukaan sebagai pembatalan setoran/refund. Status penutupan kembali diatur L-06D; detail koreksi arsip (FK tidak lengkap, rekalkulasi, log perubahan sebelum/sesudah dan dampak pembukuan Admin) masih perlu rancangan/audit dan persetujuan; tidak menambah kolom baru sekarang. Kontrak fisik lama masih aktif hingga pengganti disetujui, diimplementasikan dan diuji. Tidak ada izin DDL, runtime atau impor. |
| L-05 (5 Desember 2026) | Pemilik memilih A: rename `dp_laporan_isi.no_referensi_legacy` menjadi `no_referensi` VARCHAR(100) NULL, referensi umum (nota beli, faktur, invoice, PO eksternal atau kode kelompok pengeluaran bila diperlukan). Klarifikasi pemilik: nomor pengeluaran CS pada VBA sering diisi asal karena wajib diisi; contoh Lap Kain 2001 adalah nomor nota pembelian, bukan nota penjualan; contoh kode kelompok 1001 lap kain dan 1002 pengiriman ojek online adalah ilustrasi, bukan master disetujui. Pertahankan nilai sumber dan pisahkan validitas referensi dari relasi nota; jangan mengaitkan FK hanya dari kesamaan nomor. T7-Q3 dan G04/G16–G20 tetap berlaku: rename tidak mengizinkan input pengeluaran operasional baru atau penerimaan baru tanpa FK pembayaran. Usulan teknis GPT Chat: jangan UNIQUE karena nomor eksternal/kode dapat berulang; finalisasi master kode pada audit Admin, bukan sekarang. Audit/rekonsiliasi MDE dan implementasi menunggu izin terpisah; lihat [03](./03-skema-db-printing.md) dan [06](./06-migrasi-excel-mde.md). |
| L-06A (5 Desember 2026, klarifikasi qty) | Pemilik memilih D: qty adalah jumlah satuan barang (contoh 1 pcs spanduk 2,3 × 4,2 m; 10 unit; 12 lusin; 5 pak), ukuran boleh desimal (contoh 0,62 × 1 m); apabila rumus luas, wajib ada lebar dan panjang untuk menghitung luas, bukan menjadikan luas sebagai qty. Klarifikasi mempertegas B04 (qty integer positif untuk item baru), B02/B06 (dimensi tetap dari master atau input sesuai rumus), dan pemisahan luas satuan vs basis harga/HPP luas × qty. Tidak mengubah formula, presisi, pembulatan, aturan harga minimum atau mengembalikan kolom satuan master (K-105). T8-13 tetap melindungi qty pecahan sumber yang valid; jangan membulatkan atau mengubah nominal historis. Audit data aktual dan mekanisme pengambilan/koreksi setelah hapus flag nota masih terbuka; tidak menganggap semua qty historis integer. Tidak ada izin DDL, runtime atau impor. |
| L-06A.2 (5 Desember 2026, status barang) | Pemilik memilih D: status barang Portal MA tidak boleh NULL; nilai Barang NULL pada VBA diberi default Belum Diambil (0) untuk evaluasi ulang manajemen, bukan otomatis dianggap selesai berdasarkan umur nota. Fitur status barang belum sepenuhnya berjalan pada VBA dan merupakan permintaan langsung Owner Mulyatama Abadi. Default ini kebijakan migrasi, bukan bukti fisik barang masih tersedia; pertahankan sumber dan catat transformasi untuk audit. Status Belum/Sudah mengikuti makna sumber yang terverifikasi; pemetaan Sudah menjadi qty penuh per item fisik mengikuti klarifikasi pemilik R-05; rekonsiliasi identitas/qty dan desain perlindungan tetap diperlukan. F05 (seluruh Jasa), nota batal, dan F/H14/9H tetap berlaku; jangan buat SPB, nama pengambil, waktu atau transaksi pengambilan fiktif. Usulan teknis: daftar evaluasi manajemen mencakup status belum terkonfirmasi tanpa mengubah syarat barang siap diambil operasional F09. Mekanisme koreksi status/qty historis, baseline pengambilan yang dapat dibuktikan dan validasi tanpa is_legacy masih perlu rancangan serta rekonsiliasi L-07. Tidak ada izin implementasi/DDL/impor. |
| L-06B (5 Desember 2026) | Pemilik memilih A: pertahankan HPP NULL jika tidak diketahui, menegaskan T8-05/T8-13 dan keputusan 9G. Snapshot `dp_nota_isi.hpp_satuan` dan `hpp_total` yang diketahui tetap dipertahankan; item baru wajib memiliki HPP sesuai aturan aktif, tanpa ketergantungan pada flag is_legacy. Tidak mengisi HPP yang tidak diketahui dengan nol atau HPP master kini. Statistik penjualan mencakup seluruh transaksi yang memenuhi filter bisnis; laba kotor/margin hanya untuk cakupan item dengan HPP lengkap, tampilkan cakupan penjualan dengan/tanpa HPP dan jangan menyatakan laba parsial sebagai laba keseluruhan. Pertahankan izin H19, aturan validasi HPP, diskon dan edit 9G; tidak mengizinkan backfill HPP atau fasilitas koreksi HPP historis baru. Detail statistik dan audit dependensi menunggu implementasi yang disetujui. Tidak ada izin DDL/runtime/impor. |
| L-06C (5 Desember 2026) | Pemilik memilih A: pengaturan shift terpusat dengan tanggal efektif, tanpa mengubah histori otomatis; backend mengikuti kebijakan tanggal transaksi. Nilai 0 Tanpa Shift, 1/2 ketika shift digunakan. Default pemetaan migrasi MDE Tanpa Shift; pemilik membuka kemungkinan pemeriksaan laporan harian terutama 2026 sebelum pemetaan final, atau pemberlakuan shift saat Portal MA sudah diterapkan. Manajemen berwenang menentukan/mengedit kapan shift mulai berlaku; evaluasi pemetaan dan waktu penerapan setelah fitur Nota Digital Printing dinyatakan cukup oleh manajemen. Revisi target L-03/L-04/T7-Q1: jangan memaksakan shift 1/2 saat migrasi; pertahankan bukti informasi shift sumber yang tersedia, jangan menebak, penggabungan/pemisahan laporan atau koreksi histori perlu rekonsiliasi dan keputusan terpisah. Pengaturan kebijakan bukan izin mengubah laporan historis; H18 dan audit tetap berlaku. Usulan teknis: perubahan mode efektif pada batas tanggal operasional, simpan riwayat kebijakan, validasi transaksi tanggal mundur, konsistensi pembayaran/laporan/refund, cegah laporan ganda dan perubahan saat transaksi bersamaan; penyimpanan (Settings atau alternatif) dan permission final belum ditetapkan. Kontrak fisik lama masih aktif; tidak ada izin DDL, runtime, impor atau cutover. |
| L-06D (5 Desember 2026) | Pemilik memilih A: laporan Arsip (3) yang dibuka melalui H18 kembali ke Arsip (3) setelah koreksi dan rekonsiliasi disetujui petugas berwenang, tanpa setoran baru. Pertahankan histori sebelum/sesudah, alasan, petugas, waktu dan jejak setoran lama. Pembukaan tidak membatalkan penerimaan lama atau menjadi izin transaksi kas/refund baru; H10/H11 tetap berdasarkan transaksi aktual dan kondisi setor, bukan status terbuka saja. Siklus koreksi arsip harus dapat dibedakan dari siklus operasional terbuka; usulan teknis: identifikasi siklus melalui log yang dapat dibuktikan, cegah mutasi di luar ruang lingkup koreksi, tutup kembali secara atomik, rekonsiliasi header/detail/pembayaran dan pembukuan Admin tanpa duplikasi. Kecukupan dp_laporan_log, mekanisme otorisasi penutupan, penyimpanan konteks revisi, koreksi tanpa FK lengkap, dan kebijakan pengarsipan laporan operasional baru belum diputuskan; audit L-06E sebelum rancangan final. Kontrak fisik lama tetap aktif; tidak ada izin DDL, runtime, impor atau cutover. |
| L-06E (5 Desember 2026) | Pemilik memilih A pada konfirmasi waktu perubahan Penawaran: rename `dp_penawaran` menuju `adm_dp_penawaran` ditunda sampai tahap Admin Keuangan/DOC-04; pertahankan tabel/detail/relasi dan baseline 9H. Fungsi utama Penawaran Admin Keuangan, Nota CS; delegasi menurut manajemen, bukan prefix sebagai permission. Alur Penawaran Printing → Nota atau Invoice menunggu meeting dan audit Admin, tanpa mengubah kontrak fisik sekarang. A11/T8-02: Nota langsung tidak memerlukan Penawaran. L-01/B07 tetap target; audit dampak lintas Penawaran saja, termasuk rename keterangan dan konversi. Pemilik mengizinkan L-06E audit teknis read-only Nota oleh GPT Cline Portal MA; source/DDL/data/dependency tidak boleh diubah, laporan audit dokumentasi saja boleh dipublikasikan. L-07 profiling/rekonsiliasi MDE, rancangan teknis final dan implementasi tetap tahap terpisah. Gerbang CORE/9I/10 tetap berlaku. Rujuk [03 Admin §5](./03-skema-db-admin.md#5-klarifikasi-l-06e--penawaran-printing-dan-invoice-5-desember-2026). |
| L-07 (5 Desember 2026) | Pemilik memilih A: audit data aktual MDE sekarang secara read-only oleh GPT Cline Portal MA, tanpa impor. Gunakan salinan konsisten terbaru yang tersedia dan teridentifikasi dari sumber Aplikasi Nota.xlsm (db_nota, db_laporan, db_umum sesuai relevansi), bukan MDE Admin. Jika hanya snapshot lama tersedia, laporkan periode, batas dan kebutuhan data terbaru; jangan klaim data operasional terkini. Audit statis L-06E telah diterima terbatas ([laporan](./laporan/aud-03-l06e-audit-legacy.md)); fokus L-07 rekonsiliasi saldo per nota, laporan/metode/setoran per tanggal/shift, qty/pengambilan, dimensi, HPP, referensi, integritas dan allocator, manifest/exception. Pertahankan data sumber, jangan menebak atau memperbaiki nilai, jangan membuat transaksi/SPB palsu. Publikasikan hanya laporan agregat yang aman; bukti rinci tetap privat. Tidak ada izin DDL, mutasi DB, impor, implementasi atau cutover. Hasil audit menjadi bahan desain pengganti dan persetujuan terpisah; gerbang CORE/9I/10 tetap berlaku. |
| R-01 (5 Desember 2026) | Pemilik memilih A: tanggal pembayaran historis yang kosong dapat dilengkapi berdasarkan bukti laporan harian terverifikasi. Syarat: nomor nota, nominal, metode, identitas pembayaran dan padanan satu-ke-satu terbukti sesuai, hasil rekonsiliasi disetujui; periksa tanggal/urutan, konflik dan penggunaan ganda baris bukti. L-07 menemukan 38 kandidat (Rp5.454.000) pada snapshot hingga 4 April 2026, bukan 38 tanggal yang sudah disahkan; tiga kandidat mendahului tanggal nota dan perlu review, bukan otomatis ditolak/diterima. Pertahankan tanggal asli yang diketahui; catat nilai sumber NULL, asal bukti, tanggal hasil rekonsiliasi, pihak persetujuan dan alasan dalam manifest privat. Kasus belum terbukti tetap ditahan, tanpa tanggal perkiraan atau receipt sintetis. Belum menyetujui tgl_bayar nullable, perlakuan cutover exception, perubahan DDL/source, impor atau eksekusi rekonsiliasi data. Lima penghapusan masih ditahan sampai gerbang L-02/L-06/L-07 terpenuhi. Rujuk [L-07 §4A](./laporan/aud-03-l07-rekonsiliasi-mde.md#a--nota-dan-pembayaran). |
| R-02 (5 Desember 2026) | Pemilik memilih D: normalisasi, deduplikasi identitas dan pemetaan master dilakukan pada pra-migrasi agar data MDE sesuai konsep Portal MA, bukan melonggarkan struktur target. Contoh variasi kapitalisasi Grage Mall dipandang satu konsumen oleh perusahaan; prinsip berlaku pula untuk bahan/produk dan master lain yang relevan. Pertahankan skema konsumen pada migration 140001, dp_produk pada 140002, FK wajib konsumen_id/produk_id pada transaksi dan UNIQUE nama master; tidak menyetujui FK nullable atau kolom khusus untuk masalah nama. Gunakan staging/salinan privat, pertahankan sumber serta manifest pemetaan nama asli ke ID kanonik, review identitas dan atribut wajib; jangan menggabungkan entitas berbeda hanya karena nama mirip atau membuat master fiktif. L-07 menghitung ketidakcocokan nama tanpa peka kapital, sehingga normalisasi kapitalisasi saja tidak membuktikan seluruh exception selesai. Hitung nama unik dan kandidat mapping sebelum menilai beban kerja; verifikasi tipe konsumen, kategori/rumus/harga/HPP master, relasi dan nominal historis; HPP transaksi tak diketahui tetap NULL (L-06B). Produk nonaktif dapat dievaluasi dengan status yang ada; default atribut wajib dan penyelesaian kasus tak terpetakan belum disetujui. Tidak ada izin mutasi MDE, DDL, impor, implementasi atau cutover. Rujuk [06](./06-migrasi-excel-mde.md) dan [L-07](./laporan/aud-03-l07-rekonsiliasi-mde.md). |
| R-03 (5 Desember 2026) | Pemilik memilih A: rekonsiliasi header/detail dan nominal pada pra-migrasi; pisahkan exception yang belum terselesaikan di staging/arsip privat, pertahankan sumber dan jejak bukti. L-07 menemukan 165 item yatim pada 68 nomor, 4 header tanpa detail, 3 nota berselisih subtotal; angka berlaku untuk snapshot hingga 4 April 2026. Telusuri backup/snapshot lain dan bukti asli; koreksi staging hanya berdasarkan bukti dan persetujuan, tanpa membuat header/item/FK fiktif atau menghapus data sumber. Data yang memenuhi seluruh syarat integritas dapat dipersiapkan untuk migrasi, bukan izin impor. Kasus belum terselesaikan beserta dampak saldo/piutang/laporan, relasi, nominal dan cakupan harus diperlihatkan untuk persetujuan khusus sebelum cutover; jangan memisahkan transaksi terkait secara tidak konsisten, mengecualikan saldo diam-diam atau menganggap exception selesai. Keputusan apakah batch dapat berjalan dengan exception terbuka belum diberikan. Pertahankan FK wajib dan skema bersih sesuai R-02. R-03 tidak mengubah nominal historis berdasarkan formula baru, tidak menyetujui penghapusan kolom, mutasi sumber, DDL, implementasi, impor atau cutover. Rujuk [06](./06-migrasi-excel-mde.md) dan [L-07](./laporan/aud-03-l07-rekonsiliasi-mde.md). |
| R-04 (5 Desember 2026) | Pemilik memilih A: pertahankan presisi dua desimal ukuran Portal MA, rekonsiliasi pra-migrasi dan pertahankan nominal historis. L-07 menemukan 44 item dengan dimensi melebihi dua desimal (subtotal sumber Rp4.715.000), 213 nota dengan selisih terhadap diskon eksak (pola empiris pembulatan ke atas Rp1.000), pada snapshot hingga 4 April 2026. Penyesuaian dimensi pada staging harus ditinjau/disetujui, simpan nilai asli, hasil, alasan dan dampak di manifest privat; jangan membulatkan diam-diam atau mengubah nominal transaksi berdasarkan ukuran yang dinormalisasi. Rekonsiliasi subtotal/detail, diskon, net, bayar dan sisa; pertahankan nominal sumber yang sah, kasus tidak konsisten mengikuti R-03. Pertahankan DECIMAL(5,2) dimensi item, luas/qty DECIMAL(9,2), L-06A dan aturan kalkulasi baru (termasuk pembulatan Rp500 sesuai kontrak aktif); tidak menaikkan presisi, mengubah formula, atau membulatkan qty historis yang valid tanpa bukti. Metode penyesuaian 44 item dan cara menjaga konsistensi snapshot saat edit masih memerlukan review teknis. Tidak ada izin perubahan DDL/source, pembersihan aktual, impor atau cutover. Rujuk [06](./06-migrasi-excel-mde.md) dan [L-07](./laporan/aud-03-l07-rekonsiliasi-mde.md). |
| R-05 (5 Desember 2026) | Pemilik memilih B: status Barang Sudah pada VBA berarti seluruh barang dalam nota telah diambil; aturan mapping qty penuh pada item fisik yang sah disetujui. Ini menyelesaikan makna status yang terbuka pada L-06A.2, bukan bukti event/qty per item yang tercatat di MDE. Pada pra-migrasi setelah R-02/R-03, Sudah dipetakan qty_diambil=qty dan status 1 untuk item fisik yang valid; Belum dan NULL mengikuti L-06A.2 (NULL menjadi Belum untuk evaluasi, bukan fakta fisik). Pertahankan F05 untuk seluruh Jasa, nota batal dikecualikan dari aksi pickup. L-07: 2.269 Sudah, 2.266 memiliki 3.584 item tertaut, 3 tanpa detail dan 2 tanggal ambil mendahului nota perlu review; angka snapshot hingga 4 April 2026. Pertahankan status/tanggal asli dan jejak derivasi dari keputusan pemilik dalam manifest privat; jangan membuat SPB, detail event, nama pengambil, user atau waktu fiktif. Pengganti validasi qty kumulatif vs detail aktif dan koreksi saldo pembuka masih memerlukan desain terpisah sebelum penghapusan is_legacy; tidak menyetujui kolom/tabel baru atau kelonggaran validasi tanpa bukti. Tidak ada izin DDL/source, impor atau cutover. Audit/revisi rancangan database diselesaikan pada obrolan audit DB; koordinasi implementasi dan task Cline melalui obrolan GPT Chat Portal-MA sesuai WF-20261205-01. Rujuk [06](./06-migrasi-excel-mde.md) dan [L-07](./laporan/aud-03-l07-rekonsiliasi-mde.md). |
| R-05A (6 Desember 2026) | Pemilik memilih D: Portal MA adalah aplikasi baru, MDE menyesuaikan target melalui pra-migrasi; sederhanakan, jangan menambah struktur permanen hanya karena keterbatasan VBA. Arahan revisi dp_nota_isi: qty bilangan bulat (bukan luas/desimal); target_selesai → deadline; kategori_snapshot → kategori, rumus_snapshot → rumus (nilai transaksi tetap snapshot, tidak berubah saat master berubah); promo_nominal → promo dengan semantik/denominasi yang masih perlu konfirmasi; hapus finishing_custom, gunakan keterangan umum hasil L-01 (pertahankan finishing_id dan fakta teks); komentar arti kode TINYINT pada definisi kanonik, tidak diulang untuk domain nilai identik. L-07 tidak menemukan qty pecahan, 23 qty nol perlu R-03; jika sumber berikutnya pecahan, pertahankan bukti dan rekonsiliasi, tidak dibulatkan otomatis. Preferensi nama qty_total/qty_ambil/qty_sisa perlu finalisasi (sisa=total−ambil, contoh 10−5=5); evaluasi qty_sisa derivatif, bukan nilai bebas. Pemilik meminta penjelasan alokasi_diskon/jumlah_bersih; keduanya saat ini pembagian diskon efektif header dan pendapatan item setelah alokasi, bukan laba. Harga aktual sudah sesudah promo; promo master per satuan basis, promo_nominal item total potongan aktual; jangan mengurangi promo dua kali. Perubahan semantik promo, penyimpanan diskon/alokasi, jumlah_bersih, saldo pengambilan tanpa qty_diambil_awal dan bentuk qty_sisa belum diputuskan; usulan qty_diambil_awal tidak disetujui pada pilihan D. R-05 mapping Sudah tetap. Rekomendasi/desain pengganti C04/C14, HPP dan audit pengambilan harus dibuktikan; cakupan Penawaran ditunda menurut L-06E, hanya audit kompatibilitas, bukan rename tabel sekarang. Arahan nama/penyederhanaan dicatat untuk rancangan, belum persetujuan DDL, implementasi, impor atau cutover. Rujuk [03 Printing](./03-skema-db-printing.md) dan [06](./06-migrasi-excel-mde.md). |
| R-05B (6 Desember 2026) | Pemilik memilih B: `dp_nota_isi.qty` → `qty_total` INT UNSIGNED, `qty_diambil` → `qty_ambil` INT UNSIGNED, `qty_sisa` generated column = qty_total − qty_ambil (bukan input/kolom bebas); `urutan_item` → `no_urut` pada dp_nota_isi, pertahankan tipe SMALLINT UNSIGNED, UNIQUE(nota_id,no_urut), identitas kode serta urutan stabil. Target integer positif untuk qty_total valid, 0 ≤ qty_ambil ≤ qty_total, qty_sisa turunan; validasi/rentang, detail pickup dan F05 Jasa, nota batal, R-05 serta audit pengambilan tanpa flag tetap perlu desain/tes; jenis VIRTUAL/STORED, indeks dan kompatibilitas MySQL/CI4 Forge belum ditetapkan. Standar komentar migration: PHPDoc awal mencantumkan tautan master dokumentasi dan ID keputusan; komentar inline singkat untuk kode enum, satuan, formula dan semantik penting (misal promo), sekali pada definisi kanonik untuk domain identik, referensi bila membantu; arti berbeda harus didefinisikan terpisah. Acuan gaya read-only [Digital Printing](https://github.com/cirebonweb/digital-printing/blob/main/app/Database/Migrations/2026-09-30-000002_CreateMasterProduk.php) (blob referensi `489ffd48db7e64337df2154f37b4a733e8c4b8de` saat dibaca), bukan menyalin kontrak lama. Pemilik meminta evaluasi tujuan/peruntukan dp_nota_isi sebelum memutuskan alokasi_diskon/jumlah_bersih (R-05C); keduanya dan semantik promo belum disetujui untuk diubah/dihapus. Tidak ada izin perubahan fisik, implementasi, impor, cutover atau task Cline dari obrolan audit DB. |
| R-05C (6 Desember 2026) | Pemilik memilih A dengan klarifikasi: pertahankan validasi harga bersih tiap item > HPP (C04/C14, cantumkan ID pada komentar migration terkait); tanggung jawab harga/promo/jumlah/HPP item berada pada dp_nota_isi, sedangkan diskon subtotal merupakan perlakuan tersendiri pada dp_nota. Harga item setelah promo, sebelum diskon nota, wajib memenuhi HPP untuk transaksi baru; diskon 100% adalah kewenangan tingkat nota, tidak mengubah jumlah item. Target tidak menyimpan alokasi_diskon/jumlah_bersih sebagai kolom fisik dp_nota_isi; evaluasi penghapusan dengan backend deterministik jika diperlukan untuk validasi header, statistik dan histori, tanpa kehilangan fakta nominal. C11/C13/E12/H07 diskon 100% tervalidasi tetap berlaku; bukan izin harga item nol atau HPP fiktif. Klarifikasi membedakan validasi item dari kebijakan diskon header, tetapi belum menetapkan apakah diskon header non-100% boleh menurunkan pendapatan setelah alokasi hingga <= HPP atau memerlukan pengecualian/persetujuan. Jangan diam-diam mencabut pemeriksaan C04/C14 setelah diskon yang berlaku pada baseline; finalisasi batas validasi header sebelum implementasi. Pertahankan L-06B (HPP tidak diketahui NULL, statistik laba per cakupan item), R-04 nominal historis dan proteksi edit 9G; perhitungan alokasi bila dibutuhkan harus reproduktif dari fakta tersimpan dan no_urut stabil, sum alokasi = diskon efektif, sum pendapatan item = total. Tidak menyebut pendapatan bersih sebagai laba; diskon 100% menghasilkan pendapatan nol. Semantik promo, kelayakan rekalkulasi histori, perubahan dependensi Penawaran (L-06E) dan desain fisik belum final. Tidak ada izin DDL/source, impor, cutover atau task Cline. |
| R-05C.1 (6 Desember 2026) | Pemilik memilih D dan menyampaikan hasil meeting: tidak ada diskon nota 100% untuk transaksi baru; diskon nota terbatas pada maksimal diskon yang diatur aplikasi. Harga/promo item memenuhi HPP sebelum diskon nota; diskon berada pada header, bukan alokasi fisik item. Nota barang/jasa gratis untuk bantuan perusahaan (contoh spanduk masjid Idulfitri) tetap memakai nominal penjualan utuh, pembebanan pada pengeluaran Admin Keuangan; statistik Nota cukup statistik penjualan, statistik pendapatan di Admin Keuangan. Ini mengganti target C11/C13/E12 dan ketentuan 100% pada H07/T8-06/R-05C; nilai maksimum aktual, kebijakan persetujuan diskon, termasuk apakah H07 khusus di bawah maksimum masih diperlukan dan aturan margin setelah diskon biasa, belum difinalisasi secara eksplisit. Jangan memperkenalkan jalur melebihi maksimum atau diskon 100%, harga nol, pembayaran/refund/setoran fiktif atau otomatis Lunas untuk bantuan. Mekanisme pembebanan, nilai biaya akuntansi (HPP vs nilai nota atau lainnya), relasi nota, penyelesaian tagihan, otorisasi, pencegahan pendapatan/pengeluaran ganda dan proses sementara sebelum Admin tersedia dibahas pada Meeting/DOC-04; jangan menambah tabel atau metode pembayaran sekarang. Target statistik bisnis Nota adalah penjualan, bukan pendapatan/laba pembukuan; HPP snapshot L-06B tetap untuk validasi dan data biaya, tidak berarti meniadakan kebutuhan HPP. Laporan kas harian CS tetap sesuai fungsi operasional, tidak otomatis dihapus. Target penghapusan alokasi_diskon/jumlah_bersih R-05C tetap bersyarat; histori nominal/approval/transaksi lama dipertahankan sesuai R-04, exception R-03, jangan mengubah nota historis 100% bila ada. Kontrak runtime lama belum diganti, revisi dependensi dan uji diperlukan. Rujuk [03 Printing](./03-skema-db-printing.md), [03 Admin](./03-skema-db-admin.md) dan [06](./06-migrasi-excel-mde.md). Tidak ada izin DDL/source, implementasi, impor, cutover atau grant baru. |
| R-05D (6 Desember 2026) | Pemilik memilih A: dp_nota_isi.harga adalah harga satuan transaksi sebelum promo, promo adalah potongan per satuan basis harga (bukan total baris), jumlah adalah hasil setelah promo dan pembulatan item. C01 tetap memilih harga efektif terendah dari default/promo aktif/tipe/khusus dengan urutan seri stabil; jika promo terpilih simpan harga dasar master pada saat transaksi dan promo satuan aktual; jika default/tipe/khusus terpilih simpan harga pilihan dan promo=0, tidak menumpuk promo. Snapshot tidak mengikuti perubahan master. Basis fisik lebar×panjang×qty_total atau qty_total, harga_min sesuai T8-06 menggunakan harga efektif satuan, HPP tetap basis fisik, pembulatan C06/C07 tetap; jangan mengurangi promo dua kali. Cantumkan C01/C03/C04/C14/R-05D dalam komentar relevan. Ini perubahan semantik, bukan rename saja; rekonstruksi harga sebelum promo dari data historis hanya jika terbukti, jangan membagi promo total secara membabi buta atau mengambil master kini; nominal R-04 tetap, exception R-03. Penawaran tetap L-06E, audit kompatibilitas konversi. Pemilik mengklarifikasi R-05C.1 sebagai informasi hasil meeting parsial yang disampaikan sebelum laporan lengkap; materi 10 dari 25 tahap telah dibahas, belum seluruhnya final. Rekonsiliasi dengan hasil meeting resmi berikutnya, tanpa menganggap seluruh agenda disetujui. Batas diskon, kebijakan margin header dan penyelesaian bantuan masih terbuka. Tidak ada izin DDL/source/impor/cutover/task Cline. |
| R-05E (6 Desember 2026) | Pemilik menyetujui konsolidasi rancangan dp_nota_isi R-05A–D: luas DECIMAL(9,2) generated dari lebar × panjang, status_barang tetap fisik dengan validasi backend. Luas per satuan, bukan luas total qty; kalkulasi harga/HPP tetap memakai hasil perkalian dimensi penuh sebelum pembulatan sesuai R-04/T8-06. Generated qty_sisa dan luas tidak diisi manual. Standar revisi DB Portal MA: kelompokkan field berdasarkan fungsi dengan komentar judul grup (identitas/relasi, spesifikasi, kuantitas, harga/HPP, operasional, timestamp atau sesuai tabel), pertahankan PHPDoc link master dan komentar inline kode keputusan/enum/semantik R-05B, tidak menduplikasi definisi kode identik. Konsolidasi 27 kolom target tercatat pada [03 Printing](./03-skema-db-printing.md); tipe/relasi/default lama yang tidak direvisi tetap, penghapusan finishing_custom melalui konsolidasi keterangan serta alokasi_diskon/jumlah_bersih tetap dengan syarat R-05C. Status barang fisik wajib konsisten qty/kategori/F05 dan aturan batal; audit pengambilan tanpa is_legacy, jenis VIRTUAL/STORED, kompatibilitas Forge/MySQL dan indeks belum final. Audit writer/importer/edit/konversi agar tidak menulis generated columns; rekonsiliasi luas sumber dan nominal tanpa pembulatan diam-diam. Penawaran tetap L-06E; kebijakan diskon dan hasil meeting berikutnya belum final. Standar berlaku untuk revisi DB Portal MA, bukan otomatis perubahan CORE atau repo read-only. Tidak ada izin DDL/source/impor/cutover/task Cline. |
| R-06A (6 Desember 2026) | Pemilik memilih B: dp_laporan berfokus pada penerimaan pembayaran dan serah terima CS, bukan pembukuan pendapatan perusahaan; pengeluaran operasional baru tetap Admin Keuangan (G04/G16–G20), refund aktual mengikuti H10/H11. Rename dp_laporan: nominal_setor_otomatis → setor_otomatis; nominal_setor_aktual → setor_aktual; alasan_selisih → selisih_alasan; terkunci_oleh → user_kunci; diserahkan_at → waktu_serah; diterima_at → waktu_terima; diketahui_at → waktu_tahu; terkunci_at → waktu_kunci. Pertahankan tipe/null/default/FK dan semantik aktif setelah migration WidenPrintingMoney, termasuk otomatis signed, aktual unsigned nullable, alasan nullable, FK users RESTRICT dan DATETIME nullable; selisih_setor tidak direname. G05/G06, L-04A/L-06C/L-06D dan bukti siklus lama tetap. Audit trigger, service, model/UI/cetak, payload, log lama, test dan importer. Evaluasi agregat penerimaan/refund/bersih, pengeluaran historis dan redundansi setor pada R-06B; belum ada keputusan penghapusan kolom lain atau generated baru. Tidak ada izin DDL/source/impor/cutover/task Cline. Rujuk [03 Printing](./03-skema-db-printing.md) dan [06](./06-migrasi-excel-mde.md). |
| R-06B (6 Desember 2026) | Pemilik memilih C: tunda keputusan pengeluaran historis laporan CS sampai audit Admin Keuangan (DOC-04); pertahankan struktur dan semantik baseline pengeluaran pada dp_laporan/dp_laporan_isi, G04/G16–G20 tetap (tidak ada input pengeluaran operasional baru). R-06A fokus penerimaan/serah terima dan delapan rename tetap berlaku. Usulan rename pemasukan/pendapatan, penghapusan pengeluaran dan generated/redundansi nilai setoran belum disetujui. L-07 snapshot menemukan 239 baris pengeluaran positif Rp9.653.500; pertahankan sumber, header/detail, bukti dan rekonsiliasi R-03/R-04. Pemilik meminta GPT Meeting memasukkan kembali topik ini ke materi meeting melalui repo relevan; koordinasi COORD-02 dan DOC-04 pada Development Hub. Bahas batas tanggung jawab CS/Admin, pengeluaran historis, rekonsiliasi kas/setoran, refund H10/H11 dan pencegahan pencatatan ganda; keputusan struktur final setelah audit Admin, bukan persetujuan pemindahan atau penghapusan sekarang. Tidak mengubah prioritas roadmap. Tidak ada izin DDL/source/impor/cutover/task Cline. |
| T8-05 | dp_produk.hpp aktif; dp_nota_isi.hpp_satuan dan hpp_total snapshot saat item dibuat, tidak berubah karena master. NULL jika HPP legacy tidak diketahui. Penawaran tidak perlu snapshot HPP; validasi HPP terkini saat konversi. Harga transaksi disimpan sebagai harga dan jumlah; snapshot kategori/rumus untuk histori. |
| T8-06 | harga_min toggle opsional khusus rumus luas menurut K-10/K-57/K-105: ketika aktif nilai dasar dikunci pada harga satuan berlaku; tidak ada harga_minimum tersendiri. Tolak penggunaan yang tidak sesuai (mis. mengurangi tagihan normal di atas minimum). HPP total berdasarkan basis fisik aktual; harga bersih wajib > HPP kecuali diskon 100% sah. |
| T8-07 | H07 cukup validator dan waktu, tanpa snapshot approval lengkap. Batalkan persetujuan pada perubahan yang memengaruhi transaksi; validasi ulang secara atomik dengan payload yang disetujui. |
| T8-08 | Refund sebelum setor berasal dari edit sah atas nota sebelumnya belum lunas dan belum masuk cetak. Uang benar-benar kembali, lalu backend mencatat refund pada dasar yang tersimpan, langsung saat edit atau melalui form refund di modul Pembayaran. Pembayaran asli tidak dihapus. H10 menunjuk laporan aktif via laporan_id nullable. |
| T8-09 | Setelah setor/hari berikutnya H11 mencatat refund tanpa mengubah laporan CS lama; pembukuan Admin Keuangan menggunakan setoran CS tanpa duplikasi. Struktur dp_nota_refund dibuat sekarang, CRUD keuangan kemudian. Selama modul keuangan belum ada, proses lapangan manual; saldo tidak boleh dikurangi tanpa pencatatan sah. Edit nota yang sah tidak dilarang hanya karena laporan pembayaran lama terkunci. |
| T8-10 | Tidak ada kolom refund/nota_refund_id/jenis_entri pada laporan CS. Pemasukan bruto dari detail, refund dari tabel refund terkait laporan, pendapatan bersih = pemasukan - refund - pengeluaran legacy; rekap metode net. Tampilkan rincian refund melalui query terpisah agar rekonsiliasi jelas; tidak dihitung dua kali. Pengeluaran baru tetap dilarang. |
| T8-11 | Status cetak minimum diperiksa manual H12 sebelum modul produksi tersedia; backend memvalidasi status, tidak menciptakan record cetak fiktif. Detail qty/status alokasi dan cetak ulang ditunda untuk audit produksi, relasi dasar tetap. |
| T8-12 | Seluruh tabel non-keuangan yang sudah dirancang dibuat pada baseline awal, termasuk cetak, bahan sisa/limbah, stok, order bahan, Billboard dan Advertising sesuai skema masing-masing. Adaptasi migration digital-printing, prefix dan shared. CRUD modul lanjutan menunggu laporan Printing stabil. Tabel adm_* tidak dibuat sebelum audit aplikasi Excel VBA khusus Admin Keuangan. CORE vendor tidak diduplikasi. |
| T8-13 | Legacy: shift 0, is_legacy untuk perlindungan nominal historis, bukti lama boleh NULL, HPP tidak diketahui NULL, nomor referensi laporan asli dipertahankan, qty pecahan tidak dibulatkan diam-diam. Nota legacy belum lunas tetap menerima pembayaran baru; jangan skip pembaruan saldo sah karena flag legacy. |
| T8-14 | Tahap 8 ditutup; cakupan 9A kemudian diperluas dengan persetujuan pemilik menjadi fondasi vendor, migration seluruh skema non-keuangan, trigger, seeder dan pengujian. Roadmap di 00, skema di 03, status audit di 04, tanpa dokumen baru. |

### Hubungan dengan keputusan K

### Kebijakan teknis penutupan 9A — disetujui pemilik, 30 November 2026

- Cakupan 9A diperluas dan diterima: fondasi vendor, sembilan migration App seluruh skema non-keuangan, 44 tabel aplikasi, 16 trigger, seeder dan pengujian; tanpa `adm_*`. 9B akses/navigasi, 9C CRUD shared/master Printing, 9D nota, 9E pembayaran, 9F laporan, 9G perubahan/refund, 9H pengambilan/Penawaran, 9I integrasi, 10 migrasi MDE/deployment.
- `legacy_bayar` signed INT NOT NULL DEFAULT 0 merupakan anchor net historis, bukan total slot MDE yang dijumlahkan ulang. Tambahkan pembayaran baru nonlegacy sebagai delta dan kurangi refund modern yang sah; larang double count atau transaksi historis sintetis.
- Kalkulasi normal menolak bayar bersih negatif, bukan menyimpan atau clamp ke nol. Snapshot import mengikuti kontrak legacy dengan guard koneksi `@portal_ma_import_legacy`; reset wajib dalam `finally`, termasuk rollback.
- Header laporan legacy shift 0 dipertahankan pada update metadata. Rekalkulasi disengaja memerlukan rekonsiliasi dan guard `@portal_ma_reconcile_legacy=1`, direset dalam `finally`. Shift 0 tidak menerima transaksi operasional baru; validasi domain lengkap menyusul backend pembayaran/laporan.
- Baseline development tetap Create bersih tanpa migration Alter tambahan selama database dapat dibangun ulang. Database referensi tidak boleh berubah. Keputusan bisnis A–H dan K yang kompatibel tetap berlaku; penutupan teknis bukan pembukaan audit bisnis baru.

K-14/K-23 diperluas status item/SPB; K-16 sepanjang laporan diganti penguncian G; K-21 alur terbaru; K-28 dipertahankan, K-96 sepanjang mengizinkan input pengeluaran baru diganti G04; K-27/K-29 diperluas shift; K-12/K-22 tambah larangan batal produksi; K-24 pembayaran bebas tetap, larangan refund lama diganti E; K-39/K-40/K-95 promo item/diskon header; K-56 pembulatan dua tingkat; K-79/K-83 Jasa tanpa barang fisik. Ketentuan lama Penawaran di luar aplikasi, Draft nota, header-only pengambilan, satu laporan per tanggal, dan kewenangan berbeda digantikan A–H. Keputusan teknis produksi dan persediaan lain tetap berlaku.


---

## Catatan keputusan K sebelumnya (berlaku sepanjang kompatibel)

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
| K-12 (lihat A–H) | Nota batal | Istilah "Hapus Nota" diganti **Nota Batal**, dipakai untuk kesalahan input/duplikat. Membatalkan nota menghapus baris pesanannya; nota yang sudah memiliki pembayaran tidak dapat dibatalkan. | Menghindari ambiguitas kata "hapus" dan menjaga jejak pembayaran. |
| K-13 | Kategori produk | Kolom `produk.kategori` (0 = Cetak, 1 = Jasa); katalog hanya **Cetak** dan **Jasa**; Internal atau Mitra adalah **jalur pengerjaan**, bukan kategori produk. Nama kolom selaras `bahan_jenis.kategori` tetapi makna berbeda: pada `bahan_jenis` bernilai 0 Bahan / 1 Material. Kategori 0 (Cetak) membedakan status `nota_isi` agar item masuk SPK/antrian produksi cetak. | Satu produk dapat dikerjakan Internal maupun oleh Mitra. |
| K-14 (lihat A–H) | Status barang | Aplikasi mencatat status barang fisik: belum diambil atau sudah diambil konsumen. | Kebutuhan utama alur pengambilan setelah operator menyerahkan hasil bersama SPK ke CS. |
| K-15 | Kekurangan hasil mitra | Tidak dicatat aplikasi; diselesaikan manual di lapangan. | Bagian teknis Internal produksi, bukan prioritas data aplikasi. |
| K-16 (lihat A–H) | Persiapan fitur kunci | Belum ada sistem kunci; cukup disiapkan kolom penanda (waktu dan pelaku kunci) sebagai persiapan. | Belum diaktifkan sampai aturan perubahan nota ditetapkan. |
| K-17 | Pengembalian dana | Tidak ada pengembalian dana pada alur yang dijelaskan. | Konsisten dengan dokumen alur. |
| K-105 | Penghapusan kolom master | Kolom `produk.satuan` dan `produk.harga_min` dihapus dari master produk. | Keduanya tidak memiliki fungsi kalkulasi di master; `satuan` tidak relevan dalam struktur baru, `harga_min` sepenuhnya dikelola di tingkat `nota_isi` secara transaksional. |

## Keputusan prinsip dan batas proyek

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-18 | Prinsip praktis | Rancangan harus mempermudah CS dan operator: input seminimal mungkin, alur mengikuti kebiasaan lapangan, dan tidak menambah tabel untuk hal yang bukan prioritas. | Aplikasi menggantikan pencatatan manual, bukan menambah pekerjaan karyawan. |
| K-19 | Asal aplikasi | Aplikasi ini adalah migrasi dari sistem VBA+MDE (aplikasi yang saat ini berjalan). | Aturan lama tertentu tetap dipertahankan; lihat [Migrasi Excel/.mde](./06-migrasi-excel-mde.md). |
| K-20 | Fitur tambahan | Persediaan, produksi cetak, SPK, mitra produksi, dan pengambilan adalah fitur tambahan tanpa database lama sehingga skemanya bebas dirancang. | Aplikasi lama hanya mencakup nota penjualan dan laporan harian. |
| K-21 (lihat A–H) | Alur CS | Sepuluh langkah alur CS pada ringkasan alur final disepakati. | Menjadi dasar perancangan alur nota dan produksi. |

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
| K-22 (lihat A–H) | Nota batal | Nota batal mempertahankan **nomor nota, tanggal, dan konsumen**; baris pesanannya dilepas. Header nota memerlukan kolom keterangan/alasan batal. | Aplikasi lama tidak punya kolom keterangan di header sehingga alasan ditulis di `nota_isi.Tema` (contoh nota `18390`, isi "nota error"), dipicu Excel VBA yang sering force close. |
| K-23 (lihat A–H) | Status pengambilan | Tiga nilai: `0 Belum Diambil`, `1 Sudah Diambil`, `2 Diambil Sebagian`. | Sebelumnya hanya Belum/Sudah. |
| K-24 (lihat A–H) | Jumlah pembayaran | Pembayaran **tanpa batas** (bisa jauh lebih dari dua kali); nota menampilkan total dibayar dan sisa. | Batas dua kali adalah kebijakan lama yang justru menjadi kendala. |
| K-25 | Metode bayar | Untuk saat ini tiga nilai: `0 Tunai`, `1 Transfer`, `2 QRIS`, dibuat agar mudah ditambah. | QRIS sudah dipakai; metode lain menyusul. |
| K-26 | Keterangan pembayaran | Boleh dinormalkan menjadi kolom tersendiri selama migrasi data lama tetap mudah. | Format lama mencampur metode, status, urutan bayar, dan catatan dalam satu teks. |
| K-27 (lihat A–H) | Header laporan harian | Dihitung otomatis dengan **trigger MySQL** dari baris laporan (misalnya jumlah pemasukan/pengeluaran/tunai/transfer). | Menghindari selisih antara header dan baris. |
| K-28 (lihat A–H) | Pengeluaran | Laporan harian yang baru hanya memuat **pendapatan penjualan**; pengeluaran berpindah ke area keuangan. Kolom pengeluaran tetap dipertahankan. | Menyesuaikan praktik baru, tetap kompatibel dengan data lama. |
| K-29 (lihat A–H) | Petugas laporan | Diserahkan/diterima/diketahui memakai `users.id`. | Aplikasi baru langsung memakai login. |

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
| K-39 (lihat A–H) | Dua tipe pengurangan harga | (1) **Promo produk** = potongan pada item produk tertentu dengan tanggal awal dan akhir. (2) **Diskon nota** = potongan dari subtotal nota. | Pernah terjadi permintaan potongan pada produk tertentu sekaligus potongan pada subtotal. |
| K-40 (lihat A–H) | Bentuk diskon | CS boleh memilih **persen atau nominal**, dan nilai satunya dihitung otomatis. | Diskon persen pada aplikasi lama menghasilkan angka berkoma (22.000 x 17% = 3.740) sehingga menyulitkan CS. |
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
| K-56 (lihat A–H) | Pembulatan nilai | Dibulatkan **ke atas pada kelipatan 500**. | Mengikuti praktik VBA. Contoh data perlu diperiksa saat migrasi (67.500 dan 79.200 pada data 2023 tercatat 68.000 dan 80.000). |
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
| K-79 (lihat A–H) | Tiga jalur item nota | Setiap baris `nota_isi` masuk salah satu dari tiga jalur: **(1) Cetak Internal** — operator + mesin, ada bahan, sisa/limbah; **(2) Cetak Mitra** — dikerjakan Mitra, tidak memotong stok internal otomatis; **(3) Jasa** — tidak ada produksi fisik, tidak ada serah-terima barang. | Jalur Cetak Internal dan Cetak Mitra dicatat di tabel `cetak` yang sama menggunakan kolom jalur; Jasa tidak masuk tabel `cetak`. |
| K-80 | Siapa menentukan jalur Mitra | Jalur Mitra **fleksibel**: bisa CS saat membuat nota, operator, atau kepala produksi — siapa saja yang pertama kali menangani. Perpindahan Internal → Mitra karena kondisi teknis juga valid. | Selaras dengan `K-52`: jalur dicatat pada pekerjaan, bukan pada produk. |
| K-81 | Biaya Mitra dan bahan Mitra | Biaya Mitra sudah termasuk dalam **HPP produk**; tidak ada kolom biaya mitra terpisah di tabel pekerjaan untuk saat ini. Mitra selalu **menggunakan bahan milik Mitra sendiri**; tidak ada pengiriman bahan internal ke Mitra pada alur dasar. | Menyederhanakan alur; jika kelak ada pengiriman bahan, ditambahkan tabel pengiriman bahan terpisah. |
| K-82 | Status default per jalur | Status default saat pekerjaan/alokasi dibuat: **Cetak Internal** → `1 Antrian`; **Cetak Mitra** → `3 Proses`; **Jasa** → `4 Selesai` (langsung selesai saat nota dibuat, atau bisa diubah CS jika butuh waktu). | Jasa desain biasanya selesai sebelum/saat nota; jasa pemasangan dapat membutuhkan waktu. |
| K-83 (lihat A–H) | Status Jasa di nota_isi | Jasa memiliki **status per item `nota_isi`** yang dapat diubah CS (default `4 Selesai`). Status ini **tidak diturunkan dari tabel cetak** karena Jasa tidak masuk tabel `cetak`. | Memberi CS fleksibilitas untuk menandai jasa yang masih dalam proses. |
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
| K-95 (lihat A–H) | Penyimpanan nilai diskon | Diskon disimpan dalam **dua kolom terpisah**: `diskon_persen` (misal 15) dan `diskon_nominal` (misal 15000). Jika CS mengisi persen, nominal otomatis terhitung dan tersimpan, begitu juga sebaliknya. Berlaku untuk diskon di header nota maupun di `nota_isi`. | Menyimpan histori transaksi dengan presisi penuh sesuai permintaan; mempermudah perhitungan di laporan. |

## Keputusan keuangan, peran, dan konvensi skema (sesi 2026-09-30)

| Kode | Topik | Keputusan | Alasan/catatan |
|---|---|---|---|
| K-96 (lihat A–H) | Modul admin keuangan | Modul pengeluaran khusus/admin keuangan **ditunda sebagai fitur tambahan**. Saat ini tetap menggunakan tabel dan kolom yang sudah ada (`pengeluaran` pada `laporan_isi`). | Fokus pada migrasi dari VBA/MDE agar tidak buntu karena fitur baru yang belum urgen. |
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

## Keputusan pemilik — 30 November 2026: prioritas nota dan penundaan finalisasi wewenang

- Fondasi 9A dan mekanisme akses/navigasi 9B diterima secara teknis. Finalisasi wewenang bisnis per jabatan, termasuk H01–H20, ditunda hingga meeting manajemen; matriks lama tetap disimpan sebagai bahan konfirmasi, bukan ketetapan final.
- Prioritas adalah ekosistem Nota Digital Printing pengganti Excel VBA: master minimum yang dibutuhkan nota, input/edit nota, pembayaran, pencarian/filter/riwayat, print-out nota, statistik nota/penjualan dan laporan. Audit fungsi Excel VBA dan referensi lama agar fungsi penting tidak terlewat; format statistik dan print-out ditentukan dari referensi aktual dan dikonfirmasi bila ambigu. Tidak perlu menuntaskan seluruh CRUD master atau modul lain sebelum nota.
- Group sementara yang diminta: Owner, HRD (Manajemen), Supervisor Advertising, Supervisor Printing, CS Printing, Admin Printing, Admin Advertising, Admin Umum, Karyawan (pengganti label User), Programmer (pengganti label Developer); Beta dihapus dari pilihan aktif. Identifier fisik dan pemetaan akun lama perlu diperiksa Cline; jangan mengubah group/seed CORE secara global, memberi hak bisnis otomatis, atau mengunci akun yang sudah ada. Struktur ini belum merupakan matriks wewenang final.
- Selama development lokal, gunakan akses umum terautentikasi untuk pengujian fungsi nota dan master yang diperlukan, dengan akun pengujian terkontrol. Pertahankan autentikasi, group tunggal, keamanan endpoint, validasi domain, proteksi HPP/data sensitif dan pembatasan administrasi CORE. Jangan menganggap akses umum berarti publik atau izin production. Policy H tetap dipelihara sebagai fondasi; jangan menetapkan kewenangan baru tanpa meeting. Bila perlu kelonggaran pengujian, isolasi pada environment development/test, default deny di production. Finalisasi dan uji otorisasi sebelum deployment operasional.

### Struktur organisasi — M1-01 (5 Desember 2026)

**Disetujui manajemen pada Meeting Hak Akses Tahap 1:** jawaban M1-01 A (Sudah sesuai). Struktur berikut menggantikan referensi organisasi 30 November 2026 sebagai dasar pembahasan wewenang bisnis.

```text
Owner + Direktur Utama
├── HRD
├── Admin Umum & Akunting
├── Staff Legalitas
├── Manajer Advertising
│   └── Supervisor Advertising
│       ├── Admin Keuangan
│       ├── Staff Operasional
│       ├── Staff Gudang
│       ├── Driver Operasional
│       └── Tim Produksi & Lapangan
├── Manajer Digital Printing
│   └── Supervisor Digital Printing
│       ├── Customer Service (CS)
│       ├── Desainer Grafis
│       ├── Admin Keuangan
│       └── Bagian Produksi
│           ├── Operator Mesin Outdoor
│           ├── Operator Mesin Cutting & Copy Colour
│           └── Tim Produksi
└── Petugas Umum & Keamanan
```

Konfirmasi ini hanya menetapkan struktur organisasi. Tidak menetapkan identifier atau daftar group aplikasi, pewarisan wewenang, tugas rangkap, scope data, hak lihat/kelola, permission khusus, atau matriks H final. Label group sementara terdahulu tetap baseline implementasi sampai revisi disetujui. Hubungan wewenang antarjabatan ditetapkan pada M1-02 di bawah; tidak ada izin perubahan source, schema, integrasi CORE atau deployment dari keputusan M1-01.

### Wewenang antarjabatan — M1-02 (5 Desember 2026)

**Disetujui manajemen pada Meeting Hak Akses Tahap 1:** jawaban M1-02 C (Wewenang ditentukan sesuai kebutuhan setiap jabatan).

- Kedudukan sebagai atasan tidak otomatis memberikan hak melihat maupun mengelola seluruh pekerjaan bawahan. Wewenang pengawasan dan pelaksanaan ditetapkan secara eksplisit menurut fungsi jabatan dan kebutuhan bisnis yang disetujui manajemen.
- Tidak ada pewarisan otomatis hak akses dari hierarki organisasi. Hak dari beberapa group yang benar-benar diberikan tetap aditif sesuai kontrak CORE; ketentuan Owner dari diskusi konsep Q06 tetap menjadi acuan tersendiri, tanpa bypass atau hak Kelola otomatis.
- Contoh: Supervisor Digital Printing tidak otomatis memperoleh akses administrasi keuangan hanya karena Admin Keuangan berada di bawahnya. Hak lihat/kelola serta aktivitas khusus ditentukan kemudian dalam matriks bisnis, dengan tetap mematuhi validasi transaksi.
- Keputusan ini menyelesaikan pertanyaan Q03 yang ditunda hingga meeting. Belum menetapkan wewenang spesifik per jabatan, penugasan group, perubahan konfigurasi, source, database, integrasi CORE atau deployment. Tidak diperlukan mekanisme pewarisan role baru di CORE.

### Penggantian petugas dan tugas rangkap — M1-03 (5 Desember 2026)

**Disetujui manajemen pada Meeting Hak Akses Tahap 1:** jawaban M1-03 C (Kombinasi keduanya).

- Perusahaan dapat menetapkan petugas pengganti tetap berdasarkan jabatan, sekaligus menunjuk petugas pengganti lain sesuai kebutuhan (cuti, berhalangan, kekurangan petugas atau tugas rangkap).
- Untuk penugasan sementara, wewenang tambahan diberikan sesuai kebutuhan dan dicabut setelah tugas penggantian selesai. Ini kewajiban peninjauan/pencabutan penugasan, bukan keputusan menambah expiry otomatis pada permission. Kontrak review grant dan audit CORE tetap berlaku.
- Setiap petugas memakai akun dan ID pengguna masing-masing; tidak meminjam atau menyerahkan akun. Riwayat aktivitas tetap mengarah pada pelaku sebenarnya.
- Daftar jabatan pengganti tetap, pejabat pemberi persetujuan/penugasan, cakupan akses tambahan dan prosedur pelaksanaan belum ditetapkan. Jangan menganggap contoh Supervisor, Desainer atau Admin Keuangan sebagai grant pengganti CS yang telah disetujui.
- Kebijakan ini mengikuti M1-02 dan konsep multi-group/permission tambahan yang telah dibahas. Tidak mengubah matriks H sementara, membuka editor grant CORE yang masih tertutup, atau mengizinkan implementasi/integrasi/deployment. Evaluasi mekanisme aktual setelah kandidat CORE siap; tidak menambah sistem delegasi paralel tanpa kebutuhan dan persetujuan.

### Agenda meeting hak akses (referensi awal; materi ditunda sampai diskusi konsep selesai)

Buat percakapan khusus hak akses ketika meeting dijadwalkan. Atas permintaan pemilik, GPT Chat membaca bagian ini, matriks H01–H20, konfigurasi aktual AuthGroups/CrbAkses/CrbMenu dan modul yang sudah dibangun, lalu menyusun daftar pertanyaan konfirmasi manajemen. Bahas pemetaan jabatan ke group (termasuk manajer, supervisor per divisi, desainer, staf legalitas, admin keuangan dan karyawan), multi-group per akun dan tugas rangkap/shift, scope lihat data lintas divisi, CRUD master, harga/HPP/margin, diskon/persetujuan, nota/edit/batal, pembayaran/koreksi/refund, laporan/setoran/lock, produksi/pengambilan, statistik, print-out/cetak ulang/ekspor, administrasi akun dan delegasi. Pertanyaan harus membedakan akses lihat, aksi, persetujuan dan batas kondisi transaksi. Catat keputusan, pihak yang menyetujui, dan hal yang masih terbuka sebelum menerapkan matriks final. Tidak perlu mengulang audit bisnis selain aspek wewenang yang terdampak.

## Keputusan pemilik — 30 November 2026: penyederhanaan konsep hak akses (revisi dokumentasi)

CORE dan Portal MA masih dalam development, belum pernah deployment production. Kontradiksi dokumentasi/implementasi dapat diperbaiki secara terkontrol. Arah konsep berikut disetujui untuk didokumentasikan dan dibahas lebih lanjut sebelum materi meeting disusun; belum merupakan penetapan matriks atau persetujuan implementasi baru.

- Satu akun/ID pengguna dapat menjadi anggota satu atau beberapa group terdaftar melalui fasilitas Shield/CORE. Arah ini menggantikan pembatasan group tunggal T7-Q4 dan keputusan terdahulu yang terkait. Wewenang group bersifat aditif (gabungan); tidak membuat group kombinasi untuk setiap tugas rangkap atau konfigurasi hak akses per nama pengguna.
- Group mewakili fungsi pekerjaan. Pengaturan dasar dilakukan per group, bukan per pengguna. Bahas akses halaman dan wewenang umum lebih dahulu; tiga kategori awal untuk diskusi: Tidak Akses, Lihat (read-only), Kelola (mutasi sesuai kewenangan dan aturan bisnis). Bentuk konfigurasi/backend, rincian aksi dan cakupan data masih terbuka. Akses halaman tidak otomatis memberi hak mutasi atau akses ke semua informasi sensitif.
- Pertahankan CORE sebagai penyedia mekanisme menu/route (`CrbMenu`, `CrbAkses`) dan Shield sebagai penyedia group/permission; APP menentukan kebijakan bisnis. CORE tidak memaksakan bypass global `superadmin`. Hak lihat/kelola dan wewenang khusus Owner di Portal MA belum ditetapkan; hak administrasi teknis tidak otomatis memberi hak bisnis. Semua pengguna tetap mengikuti validasi domain dan keamanan backend.
- Permission spesifik dibahas setelah wewenang umum disepakati, misalnya validasi diskon 100% atau membuka laporan terkunci. Utamakan pemberian melalui group; permission individual Shield hanya jika benar-benar diperlukan dan disetujui, bukan konfigurasi utama. Permission tambahan tidak mencabut hak yang berasal dari group. H01–H20 tetap sebagai referensi aktivitas dan baseline historis policy, bukan kewajiban membuat satu permission per baris atau matriks final. Jangan mengaktifkan grant baru dari contoh diskusi.
- `user_buat` dan `user_ubah` mencatat pembuat dan pengubah terakhir; dapat mendukung pembatasan data jika disepakati, bukan hak akses otomatis atau log perubahan lengkap. Scope divisi, tugas rangkap/shift, kepemilikan data, status transaksi dan HPP tetap perlu konfirmasi; jangan mengubah aturan A–G/T8 yang tidak terkait wewenang.
- Struktur organisasi dan pilihan group sementara pada keputusan sebelumnya tetap referensi; identifier contoh seperti `dp_cs` belum disetujui sebagai rename. Belum menentukan role baru, izin per group, bypass Owner, permission khusus, atau materi meeting. Diskusi konsep sederhana terlebih dahulu, baru konfirmasi manajemen.
- Source aktual 9B/Paket 0 9C masih menegakkan single-group dan baseline H. Revisi ini dokumentasi saja, tidak mengubah source, database, konfigurasi, dependency atau hasil uji. Sebelum menerapkan konsep multi-group, evaluasi `SingleGroup`, User List APP/Select2, `PrintingAccess`, `PrintingDevelopmentAccess`, konfigurasi/filter dan regression test terkait; pertahankan validasi group sah, assignment, autentikasi, gate development/test terkontrol dan default deny production. Jangan memberi bypass atau mengaktifkan wewenang final otomatis. Perubahan implementasi memerlukan arahan/persetujuan tersendiri.

## Keputusan pemilik — sasaran demo 9I

- Print Nota A4 portrait dan Print Laporan per tanggal/shift A4 landscape bersifat baca-saja. Opsi Pembayaran dan Pengambilan Nota default mati; cetak tidak membuka lock dan tidak mengekspos bukti privat atau HPP.
- Statistik bisnis sementara untuk Supervisor dan Manajemen: default bulan berjalan, agregasi `dp_nota` menurut `tgl_nota` dan status terkini. Nominal = total nota sah; nota batal menambah jumlah terbit, bukan nominal.
- Gunakan data dummy 2026 dan migration/seeder sebagai sumber pembangunan ulang. Rebuild hanya untuk database development/test setelah target diverifikasi. Tidak ada impor MDE, deployment, atau perubahan matriks CORE.
- Backup/restore, RPO/RTO, retensi, idempotensi lintas crash, rekonsiliasi bukti, performa skala produksi dan finalisasi akses tetap gerbang kesiapan produksi. Integrasi CORE hanya setelah persetujuan terpisah; tahap 10 belum dimulai.

## Catatan status

Log ini merekam keputusan dari fase perancangan dan bukan daftar status
implementasi. Struktur database dan trigger yang berlaku dapat diperiksa pada
folder `app/Database/Migrations/` dan `sql/`; lihat
[indeks dokumentasi](./00-konsep-utama.md) untuk sumber lainnya.