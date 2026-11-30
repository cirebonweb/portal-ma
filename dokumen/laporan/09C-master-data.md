# Rencana Tahap 9C — Master Minimum dan Ekosistem Nota Printing

- Tanggal: 30 November 2026.
- Status: **DITUTUP — Paket 0 dan master minimum P1-a–P1-d diterima teknis oleh pemilik/GPT Chat pada commit `cecd8e80e77bcc3f254d4673f737d2082748b65a`. Implementasi 9D disetujui; hasil pada laporan 09D.**
- Acuan remote: `3f9e664538a80d99ba0a35c7b6719028811f16b8`, disinkronkan fast-forward dari `origin/main` setelah memeriksa working tree.
- 9A diterima dan ditutup; fondasi teknis 9B diterima. Tidak mengulang audit database/9B atau menetapkan matriks wewenang baru. Finalisasi jabatan dan H01–H20 menunggu meeting manajemen.
- Bagian 1–10 mencatat rencana dan bukti sesi perencanaan (historis). Hasil Paket 0 pada bagian 11, catatan akses bagian 12, hasil master terbaru bagian 13; status lama bukan status implementasi terbaru.

## 1. Dasar dan bukti pemeriksaan

Aturan aktif: [05 — keputusan pemilik terbaru dan A–H/T8](../05-keputusan-terkonfirmasi.md), [00 §12 — roadmap aktif](../00-konsep-utama.md), [01](../01-konsep-frontend.md), [02](../02-konsep-backend.md), [03 Printing](../03-skema-db-printing.md), [06 — kompatibilitas MDE](../06-migrasi-excel-mde.md). Dokumentasi 03 divisi lain, 04, 07–09, lampiran struktur dan laporan 09A/09B juga dibaca sebagai konteks, bukan dibuka ulang keputusannya. Jika uraian historis bertentangan, keputusan pemilik terbaru dan A–H yang kompatibel berlaku.

Lokasi sumber yang diperiksa read-only:

| Sumber | Lokasi absolut dan cakupan |
|---|---|
| Portal MA aktif | `D:\Data Aplikasi\Codeigniter\portal-ma`: konfigurasi akses/auth/cache/security/routes, BaseController, subclass User List, PrintingAccess, migration master sebagai kontrak dependensi, tests dan dokumentasi. Bukan audit ulang DDL/trigger. |
| Digital Printing | `D:\Data Aplikasi\Codeigniter\digital-printing`, HEAD `e525f92ed08613f224f6bde5bd26d7fc04c3596c`: controller Transaksi Nota/NotaDetail/NotaIsi/NotaBayar, master Produk/Jenis Bahan, models, views transaksi, route, CrudTrait dan aset `public\page\nota*.min.js`. Working tree bersih saat diperiksa. Keberadaan source bukan bukti seluruh fungsi lulus runtime. |
| Portal MA lama | `D:\Data Aplikasi\Codeigniter\portal-ma.lama`, HEAD `f99bcb3fd98e775d89661f8dfd16b96820b9aa78`: controller Data Nota dan item/bayar/detail, views data dan route; pembanding read-only, working tree bersih saat diperiksa. |
| Arsip dokumentasi lama | `D:\Data Aplikasi\Codeigniter\digital-printing.dok\dokumen_lama`: status proyek menyebut nota/POS berjalan tetapi tombol print, bukti transfer dan uji pengguna tersisa; dashboard/statistik belum mulai. Bukan spesifikasi aktif. |
| Lampiran migrasi | `D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran`: penjelasan MDE dan tiga hasil pembacaan struktur tersimpan. Tidak membaca ulang/mengubah berkas biner MDE. |
| CORE yang dipakai | `D:\Data Aplikasi\Codeigniter\portal-ma\vendor\cirebonweb\core\src`: UserSeeder/UserList, CrudTrait, CacheLibrari dan mekanisme akses; package 1.0.5 sesuai laporan 09B, bukan menyamakan dengan HEAD repository CORE lain. |

Empat SQL referensi lokal untracked (`trg_bahan_order_isi.sql`, `trg_nota.sql`, `trg_nota_bayar.sql`, `trg_nota_isi.sql`) tidak bertabrakan dengan perubahan remote; hash sebelum/sesudah sinkronisasi sama. Tidak dimasukkan ke commit. Tidak ada dump atau query database baru pada pekerjaan perencanaan ini.

## 2. Penyesuaian group sementara — rencana, bukan wewenang final

Pertahankan CORE/Shield/Settings, group tunggal, autentikasi, filter, navigasi dan policy reusable. Nama berikut adalah struktur pilihan akun sementara, **bukan daftar pemberian izin bisnis**.

| Label aktif yang diminta | Identifier APP yang diusulkan | Perlakuan kompatibilitas |
|---|---|---|
| Owner | `superadmin` | Pertahankan identifier seed/pengelola CORE; label APP berubah. Tidak memberi izin bisnis otomatis. |
| HRD (Manajemen) | `manajemen` | Gunakan identifier yang sudah ada; perubahan label tidak berarti persetujuan matriks H lama. |
| Supervisor Advertising | `supervisor_advertising` | Identifier baru APP; tidak menyalin kewenangan Supervisor Printing. |
| Supervisor Printing | `supervisor` | Pertahankan identifier lama untuk mengurangi migrasi; ubah label saja. |
| CS Printing | `cs` | Pertahankan identifier; ubah label APP. |
| Admin Printing | `admin_printing` | Identifier APP tersendiri; jangan otomatis memindahkan `admin_keuangan` atau menyalin H-nya. |
| Admin Advertising | `admin_advertising` | Identifier APP tersendiri, tanpa asumsi izin divisi. |
| Admin Umum | `admin` | Usulan kompatibilitas identifier teknis CORE; bukan keputusan memberikan administrasi akun/setting atau hak bisnis tambahan. |
| Karyawan | `user` | Ubah title User; pertahankan `defaultGroup='user'` dan identitas seed. |
| Programmer | `developer` | Ubah title Developer pada APP; pembatasan CORE tetap. |

### Dampak dan urutan pelaksanaan setelah evaluasi

1. Inventaris akun dan group secara read-only saat implementasi: jumlah akun per group, tanpa group/multi-group/tidak dikenal dan grant individual. Dua akun seed `superadmin`/`user` adalah hasil terakhir 09B, **bukan query ulang pada rencana ini**. Jangan menjalankan ulang UserSeeder CORE pada database berisi akun; seeder tersebut tidak idempoten.
2. Terapkan title dan pilihan aktif pada APP. CORE UserList membaca title dari AuthGroups; identifier `superadmin/admin/user/developer` juga dipakai sebagai syarat internal, sehingga rename identifier akan merusak kompatibilitas. Jangan mengubah vendor atau seed CORE global.
3. Pisahkan **group terdaftar untuk kompatibilitas/policy** dari **pilihan aktif yang boleh ditetapkan**. `beta`, `desainer`, `operator`, `kepala_produksi`, `admin_keuangan` yang belum mendapat pemetaan final tidak muncul untuk assignment baru. Bila masih dipakai akun, pertahankan sementara sebagai group transisi terdaftar agar `singleGroup` tidak mengunci akun. Jangan menolak seluruh daftar terdaftar hanya untuk menyembunyikan opsi.
4. Beta dihapus dari pilihan aktif Portal MA, termasuk payload backend, bukan hanya Select2. Jika ada pemilik akun Beta atau group lama, buat daftar pemetaan untuk persetujuan pemilik; jangan auto-map ke Karyawan/Admin Printing, menghapus relasi, atau memberi union group. Pergantian individual terkonfirmasi menggunakan `syncGroups()` secara atomik, tanpa mengubah ID akun/riwayat.
5. Subclass APP User List menyaring pilihan dan validasi assignment create/edit/update-group tanpa menduplikasi CRUD CORE. Hormati aturan CORE: superadmin dapat menetapkan pilihan sah; developer/admin hanya menangani `user` sesuai mekanisme yang sudah ada. Jangan memperluas administrasi hanya karena label baru.
6. `CrbAkses` administrasi CORE tetap memakai identifier stabil. Key modul/menu bisnis diaktifkan hanya ketika route siap. Group baru tidak otomatis dimasukkan ke matriks H, tidak ada wildcard `printing.*`, grant individual baru, atau permission bisnis default.
7. Matriks H01–H20 dan `PrintingAccess`/`printingAction` tetap disimpan dan diuji sebagai baseline bahan meeting, bukan disalin ke jabatan sementara. Akun transisi yang masih terdaftar tidak otomatis berarti boleh masuk route bisnis baru. Pisahkan jalur pengujian terkontrol di bawah dari matriks historis.
8. Uji label di profil/sidebar/User List, defaultGroup, akun seed login/logout, satu group, larangan group nonaktif di payload, hak CORE dan regresi policy. Select2 wajib diuji manual, bukan hanya lint.

### Akses pengembangan fungsi nota

- Gunakan session login valid + satu group terdaftar + allowlist ID akun fixture terkontrol dari konfigurasi server lokal, pada `development`/`testing` saja. Tidak berdasarkan nama jabatan, parameter request, wildcard, atau semua akun publik yang baru mendaftar.
- Gate reusable pada batas aplikasi memisahkan otorisasi dari service domain; semua aksi CRUD kelak melewati titik policy yang sama. Akses modul dapat memakai kebijakan session CORE pada lingkungan terkontrol tersebut, disertai pembatas akun fixture di backend. Di production, jalur sementara selalu deny; modul bisnis belum dirilis sampai policy final hasil meeting dan uji akses selesai. Jangan memberi bypass global pada `PrintingAccess::allows()`.
- HPP/margin tetap pemeriksaan terpisah: fallback akses umum **tidak** mengizinkan H19. Service boleh memakai HPP untuk validasi internal, tetapi respons umum/dropdown/JSON/HTML/cetak konsumen tidak mengirim HPP. Pengujian HPP/approval memakai fixture eksplisit dalam test, bukan pemberian izin kepada jabatan baru.
- Kelonggaran tidak melewati CSRF, validasi harga/diskon/HPP, kondisi produksi/lunas/barang, bukti pembayaran, transaksi atomik dan lock laporan. Identitas validator/petugas tetap tercatat; approval bukan flag dari klien.

## 3. Master minimum nota dan dependensinya

P0 = wajib sebelum endpoint bisnis; P1 = jalur minimum input nota nyata; P2 = bertahap saat kebutuhan timbul. Tidak perlu menuntaskan seluruh master sebelum mulai 9D.

| Komponen/tabel | Kebutuhan minimum dan sumber pola | Dependensi/dampak | Urutan |
|---|---|---|---|
| `konsumen_tipe` + `konsumen` | CRUD tipe dan konsumen terdaftar; pencarian/dropdown, validasi unik dan kontak, scope divisi Umum/Printing. Gunakan master konsumen referensi. Konsumen generik tidak dibuat; tidak hardcode tipe ID 1 seperti referensi. | Tipe wajib sebelum konsumen; satu konsumen sah sebelum simpan nota. Konsumen bersama tidak digandakan per divisi. | P1-a |
| `mesin_tipe` | CRUD ringan nama tipe untuk pasangan bahan, bukan CRUD mesin fisik. | Diperlukan untuk jenis bahan produksi K-100, meski mesin fisik belum dibuat. | P1-b |
| `dp_bahan_jenis` + pivot tipe mesin | Kode/nama/kategori/rumus/gsm; checkbox multi-tipe, sinkronisasi parent+pivot dalam satu transaksi. Bahan produksi minimal satu tipe valid; material tanpa tipe. Mug/kaos bahan kategori 0, bukan material. | Produk merujuk jenis bahan/material, bukan roll. Gunakan pola BahanJenis referensi, jangan menyalin penyimpanan pivot setelah save tanpa transaksi. | P1-b |
| `dp_produk` | Cetak/Jasa, jenis bahan/material opsional sesuai produk, dimensi/rumus, HPP/harga, promo aktif/tanggal dan status. Nonaktif ditolak untuk pilihan baru; riwayat tetap terbaca. | Tidak bergantung mesin fisik, supplier, stok atau pembelian. Harga/HPP tersedia sebelum transaksi; HPP tidak dikirim ke dropdown umum. Internal/Mitra bukan kategori produk. | P1-c |
| `dp_finishing` | CRUD ringan nama/status dan dropdown satu finishing/item, custom melalui `finishing_custom`. | FK opsional; dapat dikerjakan bersamaan form item, tidak memblokir nota Jasa/tanpa finishing. Tidak menambah field master biaya/ukuran yang belum ada. | P1-c |
| `dp_harga_tipe` | Harga per produk+tipe konsumen; validasi pasangan unik. | Setelah produk dan tipe. Jangan membuat tabel `harga_tipe` umum baru karena contoh menu lama; sumber nyata adalah `dp_harga_tipe` + `konsumen_tipe`. | P1-d |
| `dp_harga_khusus` | Harga per produk+konsumen; pasangan unik. | Setelah produk dan konsumen. Selesaikan bersama resolver harga sebelum uji konsumen bertarif khusus; tidak perlu menunggu semua tarif terisi. | P1-d |
| `dp_bahan` (paket fisik) | CRUD dasar kode/nama/dimensi/isi paket/satuan jika perlu mengelola katalog paket yang nyata; gunakan master Bahan referensi. | FK ke jenis bahan; **bukan dependensi langsung** produk/item nota dalam baseline. Jadwalkan sesudah input nota minimum jika tidak dipakai form nota, tanpa mengaktifkan order/stok. | P2 |
| `mesin` fisik | Ditunda kecuali ada dependensi nyata yang terbukti saat implementasi. | Nota memilih produk; kompatibilitas bahan cukup `mesin_tipe`+pivot. Mesin divisi 0/1 baru dibutuhkan produksi. | P2 |
| Supplier, Mitra, order/stok/koreksi, produksi lengkap, divisi lain | Bukan prasyarat 9D; tetap nonaktif. | Tidak membuat dummy stok/order/produksi supaya nota bisa disimpan. | Lanjutan |

Kriteria master minimum siap: dari database development yang ada, petugas fixture dapat membuat tipe+konsumen, tipe mesin+jenis bahan bila dibutuhkan, produk Cetak dan Jasa, finishing serta tarif terkait; lalu menyimpan nota tanpa SQL manual atau master supplier/stok. Data uji harus berlabel fixture dan dibersihkan; sampel harga pada 09 bukan harga/HPP production terkonfirmasi.

## 4. Urutan pembangunan fungsi nota

| Paket | Hasil terukur | Dependensi dan batas |
|---|---|---|
| 0 — Pengaman/test | Gate development/test, CSRF, isolasi cache, perbaikan runner SQLite3/HealthTest, fixture dan regresi akses. | Sebelum mutasi master/nota diaktifkan; tidak menunggu finalisasi jabatan. |
| 9C bertahap | P1-a/b/c, lalu P1-d bersamaan resolver harga. Route/menu hanya untuk CRUD yang sudah tersedia. | Gunakan CORE CrudTrait untuk CRUD sederhana dan pola UI Digital Printing; patuhi kontrak BaseController `$modelClass`/`$model`. Jangan copy CrudTrait lokal referensi ke APP. |
| 9D-1 — Daftar/detail | DataTables server-side, pencarian nomor/konsumen/tema, filter tanggal nota/konsumen/status nota/barang, pagination, detail yang tidak ditemukan ditangani jelas. | Filter tambahan adalah rencana kebutuhan, bukan klaim semua ada di VBA. Riwayat legacy tetap tampil meski master nonaktif/HPP NULL. |
| 9D-2 — Input resmi | Konsumen wajib, item dinamis Cetak/Jasa, tema, qty integer positif, ukuran desimal/default terkunci, satu finishing/custom, target opsional. Header+item+snapshot+nomor allocator disimpan atomik; tanpa Draft nota. | Nomor otomatis minimal 5 digit, lintas tahun, lock allocator, nomor batal tidak dipakai kembali; bukan `MAX(no_nota)` referensi. Tidak membuat header kosong lalu membiarkannya menjadi Draft. |
| 9D-3 — Harga/promo/diskon | Resolver harga terendah default/promo aktif/tipe/khusus, snapshot harga/HPP/kategori/rumus; harga readonly; pembulatan Rp500 item dan total, minimum luas, alokasi diskon efektif/residu deterministik. | Formula server sumber kebenaran; validasi tiap item bersih > HPP kecuali diskon 100% tervalidasi. Jangan promo dua kali. Batas diskon memakai Settings APP yang divalidasi, bukan sistem setting baru atau angka batas karangan. |
| 9D-4 — Preview/cetak/statistik awal | Tampilan baca transaksi tersimpan, rancangan cetak sesuai sampel terkonfirmasi, ringkasan jumlah/nilai nota/filter. | Kerangka dapat berjalan bersama 9D-2/3; format cetak final dan padanan statistik VBA menunggu bukti §6–8. Tidak menunggu master lanjutan. |
| 9E + sambungan minimum 9F | DP/cicilan/pelunasan bebas jumlah, Tunai/Transfer/QRIS, tanggal sebenarnya dan shift input, bukti non-tunai, kembalian, riwayat lintas nota. | Pembayaran dan detail laporan dibuat dalam transaksi yang sama; jangan merilis bayar tanpa integrasi laporan, walaupun UI 9F lengkap menyusul. Tidak ada pembayaran Rp0 untuk diskon 100%. Lock nota/laporan dan cegah double-submit. |
| 9F lengkap | Daftar/filter laporan shift, rekap metode net/bruto/refund, setoran aktual/alasan selisih, serah-terima/kunci/buka dan log. | Satu tanggal+shift; shift 0 hanya histori. Non-tunai bukan kas fisik; omzet/piutang terpisah dari laporan kas. |
| 9G | Edit sah, batal beralasan tanpa hard delete header, koreksi pembayaran salah, refund akibat perubahan nota belum diproduksi. | Tolak edit nota lunas/seluruh barang diambil; kondisi layout/produksi sesuai D/T8. Batal ditolak bila sudah bayar/produksi. Refund sebelum setor dari edit sah dikonfirmasi aktual, dicatat terpisah; sesudah setor tidak mengubah laporan CS lama dan bukan CRUD adm_* sekarang. |
| 9H | Pengambilan manual/SPB parsial/semua siap, nama/tanggal/petugas, daftar belum diambil; Penawaran opsional dan konversi atomik. | Status produksi minimum sah/manual sesuai T8-11 tanpa record cetak fiktif; Jasa tanpa barang fisik. Penawaran tidak memblokir nota langsung. |
| 9I → 10 | Integrasi seluruh siklus, parity VBA terkonfirmasi, finalisasi policy setelah meeting, UAT cetak/statistik, lalu staging migrasi/delta/rekonsiliasi/cutover. | Jangan deployment operasional dengan kelonggaran development atau mengimpor seluruh MDE sekarang. |

Transaksi bisnis memakai service domain dan model/query sesuai cermin 5 lapis (`Printing`, `dp_*`, `printing/*`), bukan hard delete generik CORE. Trigger 9A tetap pemilik agregasi saldo/laporan; backend menghitung harga/status/approval dan mengatur transaksi. Cegah perhitungan saldo ganda. Riwayat transaksi berarti nota/item/pembayaran/refund/pengambilan/laporan terkait; tidak membuat log khusus seluruh edit nota karena D10 menolaknya.

## 5. Inventaris fungsi aplikasi lama — tingkat bukti

| Fungsi | Bukti yang tersedia | Perlakuan pada Portal MA |
|---|---|---|
| Daftar, cari, urut, filter nota | CI4 Digital Printing `app\Controllers\Transaksi\Nota.php`: searchable nomor/konsumen/keterangan, filter status nota/barang; view `transaksi\nota.php`. Portal MA lama mempunyai pola sama. | Reuse pola DataTables, sesuaikan kolom yang benar-benar ada; keterangan umum baru tidak ditambahkan hanya karena source lama. Tema dicari lewat item tanpa join menggandakan header. Belum bukti UI pencarian Excel. |
| Header/detail/item | Controller Nota/NotaDetail/NotaIsi, view `nota_isi.php`/modal; MDE `nota_data` dan `nota_isi` memiliki nomor/tanggal/nama/tema/bahan/ukuran/qty/harga/jumlah. | Ikuti A–D dan snapshot baseline, bukan menyalin input bebas harga/jumlah, auto-konsumen tipe 1, Draft produksi atau status header pengambilan referensi mentah. |
| Rumus luas/qty, harga konsumen | Lampiran `tbl_bahan` Rumus 1/2, `tbl_harga`, `tbl_konsumen`; audit menjelaskan tarif retail/corporate, harga khusus. | Resolver baru mengikuti C dan konvensi rumus baseline 0/1; pemetaan 1/2 hanya saat migrasi. Keterkaitan ID harga yang belum pasti tidak ditebak. |
| Ringkasan uang nota | MDE menyimpan Subtotal/Diskon/Net_Total/Bayar/Sisa; detail CI4 menampilkan subtotal/diskon/total/bayar/sisa. | Pertahankan nilai transaksi historis; tambahkan tampilan kelebihan bayar sesuai kontrak baru, jangan menghitung ulang histori dari master. |
| DP/pelunasan/riwayat | MDE dua slot pembayaran; contoh pembayaran lintas tahun; CI4 NotaBayar menyediakan daftar lintas nota/per nota, metode, diterima/bayar/kembali dan petugas. | Tanpa batas dua slot; bukti non-tunai wajib baru. Referensi CRUD bayar belum bukti semua aturan pembayaran baru terpenuhi. |
| Pembatalan dan edit | Audit MDE 2026 mendapati status Hapus dan tema alasan error; CI4 memiliki aksi edit/item hapus. | Batal resmi mengikuti D, bukan endpoint hapus generik. Tidak menganggap adanya tombol berarti aman dari nota lunas/produksi. |
| Pengambilan | MDE hanya Barang/Tgl_Ambil header, bukan qty per kejadian; source CI4 lama juga menampilkan status/tanggal header. | Riwayat qty manual/SPB adalah kebutuhan F baru; tidak merekayasa histori SPB MDE. |
| Laporan harian | MDE laporan header/detail, snapshot metode/status/urutan dalam teks, petugas serah/terima/tahu; lampiran membuktikan pengeluaran historis. | Model baru per shift dan lock mengikuti G; pengeluaran baru dilarang; referensi lama bukan alasan membuat input pengeluaran. |
| Riwayat/pencarian Excel lainnya | Struktur dan sampel data tersedia, tetapi workbook/form/menu/query VBA tidak tersedia dalam lokasi yang diperiksa. | Minta daftar operasi nyata atau demo pemilik; belum dapat menyatakan parity UI VBA selesai. |
| Statistik nota/penjualan | Tidak ditemukan implementasi statistik penjualan pada jalur nota referensi yang diperiksa. Arsip status menyebut dashboard/statistik belum mulai; statistik CORE adalah user/login/email. | Kebutuhan §6 adalah rencana, bukan klaim replikasi grafik Excel yang sudah diperiksa. Tidak mengganti statistik bisnis dengan dashboard CORE. |
| Print-out/preview/cetak ulang | View detail CI4 bukan template cetak terverifikasi; arsip masih menyebut tombol print tersisa. Tidak ditemukan workbook VBA, PDF atau gambar nota pada folder sumber/dokumen/public yang diperiksa. | Format, ukuran kertas dan perilaku cetak Excel belum dapat diverifikasi. §7 menetapkan pekerjaan dan konfirmasi, bukan mengarang layout. `dp_cetak` adalah produksi, bukan cetak nota. |

## 6. Kebutuhan statistik — usulan implementasi untuk evaluasi

Tidak ada format grafik/KPI Excel yang cukup terbukti. Prioritaskan angka ringkas yang dapat ditelusuri ke daftar nota, bukan dashboard kompleks baru. Semua statistik wajib scope autentikasi, filter dan masking HPP yang sama dengan detail.

| Statistik | Definisi/sumber rencana | Batas/validasi |
|---|---|---|
| Jumlah nota per status | Hitung header `dp_nota` dengan rentang tanggal nota/konsumen/status. | Batal ditampilkan terpisah; tidak terhitung berulang karena join item/pembayaran. |
| Nilai penjualan/omzet nota | Jumlah total nota nonbatal menurut tanggal nota, bukan tanggal penerimaan. | Ringkasan bukan kolom tambahan di `dp_laporan`; label jelas nilai nota terkini setelah edit, bukan klaim histori nilai sebelum edit. |
| Piutang dan kelebihan bayar | Sisa dan kelebihan dipisahkan, telusur ke daftar nota. | Saldo terkini bukan piutang historis per tanggal; laporan aging/as-of belum ditetapkan dan tidak boleh diklaim tersedia. |
| Penerimaan dan refund | Pembayaran menurut tanggal transaksi/metode; refund query terpisah; bruto dan net ditampilkan jelas. | Tidak mencampur omzet dengan kas; pisahkan laporan shift/refund sesudah setor, jangan fan-out atau double count. |
| Penjualan produk/konsumen | Rincian jumlah bersih item setelah alokasi diskon, kelompok produk/konsumen; snapshot transaksi. | Qty/luas tidak dijumlahkan lintas rumus/satuan tanpa pemisahan; pilihan ranking/grafik/periode final dikonfirmasi pemilik. |
| HPP/margin | Jika nanti disetujui, jumlah bersih dikurangi HPP snapshot hanya untuk otorisasi khusus. | Legacy HPP NULL ditandai tidak diketahui, bukan nol; tidak ada akses HPP dari fallback umum. Bukan KPI wajib awal sebelum meeting. |
| Barang belum diambil | Daftar/ringkasan item Cetak yang sudah selesai dan masih bersisa. | Aktif bersama 9H dan status minimum sah; Jasa tidak dimasukkan antrean fisik. |

Filter periode konsisten antara angka dan drill-down, rentang dibatasi untuk beban server, pagination di server. Mulai tanpa cache respons privat; cache agregat hanya bila terbukti perlu, dengan key scope/izin/filter lengkap dan invalidasi setelah commit. Grafik, export Excel/PDF dan jadwal otomatis bukan fitur tambahan default tanpa konfirmasi kebutuhan.

## 7. Kebutuhan print-out, preview dan cetak ulang

1. Minta sampel nyata Excel/PDF/foto nota belum bayar, DP, lunas, diskon, banyak item/multi-halaman, dan cetak ulang. Periksa header usaha, nomor/tanggal, konsumen, tema/produk/ukuran/qty/harga/jumlah, ringkasan diskon/bayar/sisa, catatan/tanda tangan/footer **dari sampel**, bukan menganggap semuanya wajib dicetak.
2. Konfirmasi ukuran kertas/printer, orientasi, margin, jumlah rangkap, pemisah halaman, logo/kontak/rekening, tampilan status/batal, dan apakah cetak ulang menampilkan saldo terkini atau salinan persis keluaran lama. Detail/master snapshot yang ada belum menjamin salinan layout/identitas usaha historis identik; jangan menjanjikannya tanpa keputusan.
3. Rencanakan satu sumber data baca transaksi tersimpan untuk preview dan cetak ulang; render HTML/CSS print memakai fasilitas yang ada bila mencukupi. Jangan memasang PDF engine/library baru sebelum kebutuhan dan dependensinya terbukti. Cetak tidak mengalokasikan nomor baru, menyimpan ulang, membuat pembayaran, atau mengubah stok/status.
4. HPP/margin/metadata internal/bukti sensitif tidak masuk keluaran konsumen atau payload browser cetak. Semua route preview/cetak memerlukan login dan gate yang sama; ID nota langsung tidak melewati scope. Jangan membuat public link.
5. Setelah sampel tersedia, cocokkan kolom, pembulatan, wrapping tema panjang, nota legacy dan multi-halaman; lakukan print preview browser dan cetak fisik bersama pemilik. Status saat ini: **format final tertunda bukti, belum implementasi/UAT**. Cetak laporan baru mengikuti G dan rincian refund terpisah, bukan otomatis menyalin format laporan lama.

## 8. Pengaman dan pengujian implementasi

| Area | Kondisi aktual relevan | Rencana/verifikasi sebelum rilis fitur |
|---|---|---|
| Autentikasi/akun | `Auth::$allowRegistration=true`; session/singleGroup sudah tersedia. | Akses umum tidak boleh berarti registrasi publik memberi akses uji. Batasi akun development/test secara eksplisit; review/nonaktifkan self-registration pada APP bila tidak dipakai, pastikan kebijakan deployment tanpa mengedit CORE. |
| CSRF | Security dikonfigurasi session, tetapi `csrf` global di Filters masih komentar. `BaseController::ajax()` hanya memeriksa isAJAX, bukan CSRF. | Aktifkan perlindungan mutasi pada APP sebelum endpoint master/nota; audit routes CORE yang terdampak dan helper AJAX/token regenerasi, upload dan error JSON. Uji token kosong/salah/benar, multi-tab, login/logout; X-Requested-With bukan pengaman pengganti. |
| Cache privat | Required pagecache before/after terdaftar; konfigurasi cacheQueryString false. Ini belum membuktikan kebocoran terjadi atau seluruh respons tercache. | Pastikan respons login/private tidak disajikan sebelum auth karena cache. Pilih pengecualian pagecache privat dan no-store sesuai fasilitas terpasang; uji dua user/dua scope, query/filter berbeda, logout lalu back/direct URL, JSON/preview/cetak. Jangan bergantung key URL bersama. |
| Input/output | Referensi menerima sebagian angka hasil hitung klien dan menampilkan HPP produk. | Allowlist field/kolom sort/filter, parameter query, validasi ID/relasi/scope divisi, XSS escaping tema/nama/custom, hitung ulang server. HPP tidak dikirim lalu disembunyikan di JS. |
| Integritas | Baseline saldo/legacy/trigger 9A diterima. | Uji atomisitas header+item+allocator, parent+pivot, bayar+laporan, koreksi/refund; row lock urutan konsisten, rollback dan double-submit. Tidak menjalankan ulang audit DDL/trigger. |
| Harga/status | Formula dan kondisi bisnis mengikuti C–G/T8. | Unit data-provider: luas/qty/minimum, harga terendah, batas promo, Rp500 dua tingkat, residu alokasi, HPP strict/NULL legacy, diskon 100%/approval batal saat edit, lunas/batal/produksi/pengambilan. |
| Laporan | Pembayaran baru wajib link laporan, shift operasional 1/2. | Integration: lintas hari/shift, status snapshot Bayar ke-n, bukti transfer/QRIS, lock/reopen/log, aktual setor/alasan, refund lintas metode/sesudah setor, pemasukan bruto/net dan non-tunai bukan kas. |
| Histori MDE | Anchor legacy, qty pecahan, HPP NULL, bukti lama nullable, shift 0 sudah ditetapkan. | Fixture terkontrol nota legacy belum lunas menerima delta baru tanpa double count, harga lama tidak berubah, referensi non-nota asli tampil, shift/metode tidak diketahui tidak dikarang; guard reset finally sukses/gagal. Bukan impor massal atau rerun fixture 9A sekarang. |
| UI/keamanan endpoint | Menu nonaktif dan route eksplisit sudah ada. | Browser Select2 single-group, master/dropdown, form dinamis, cari/filter/pagination; HTTP anonim/akun tidak diizinkan/production bypass ditolak, verb mutasi salah, CSRF, direct ID, upload bukti privat dan cetak. Menu hanya route siap. |

### Runner pengujian

- Hasil ulang sesi perencanaan: `php vendor/bin/phpunit --filter 'PrintingAccessTest|AccessFoundationTest' --no-coverage` **11 test / 899 assertion lulus**. Ini regresi fondasi, bukan bukti CRUD baru sudah dibangun.
- Suite penuh `php vendor/bin/phpunit --no-coverage`: **16 test / 903 assertion, 2 error + 1 failure**. Dua ExampleDatabaseTest gagal karena SQLite3 tidak loaded; HealthTest gagal karena ConfigReader membaca baseURL kosong dari Config/App walaupun aplikasi memakai .env. Tidak ada perbaikan source/config runner pada pekerjaan laporan ini.
- Rencana perbaikan: siapkan runner PHP CLI dengan SQLite3 pada konfigurasi uji lokal, tanpa mengubah production atau vendor. Perbaiki HealthTest untuk menguji konfigurasi efektif dari environment/config, bukan mewajibkan duplikasi URL ke file App; periksa pencocokan .env yang saat ini hanya membandingkan hasil `preg_grep` terhadap false. Jangan skip assertion/gagal secara diam-diam.
- SQLite hanya untuk contoh/unit yang kompatibel. Integration bisnis dengan SQL trigger/row lock wajib database MySQL/MariaDB uji terpisah, target terverifikasi sebelum fixture; jangan memindahkan contoh database tests ke database operasional. Fixture HTTP memakai akun acak sementara dan cleanup; simpan test reproducible tanpa kredensial. Hasil 117 HTTP/9 smoke 09B adalah bukti sesi sebelumnya, tidak diklaim dijalankan ulang di sini.

## 9. Kendala dan informasi untuk pemilik

| Informasi belum tersedia | Dampak | Tindak lanjut terbatas |
|---|---|---|
| Workbook Excel VBA/source export atau demo menu/form yang dipakai harian | Belum dapat menjamin seluruh fungsi pendukung, pencarian/filter/statistik lama telah terinventaris penuh. MDE adalah bukti data, bukan UI/kode Excel. | Minta file yang boleh diperiksa read-only atau rekaman/demo; lanjutkan fungsi nota A–G yang sudah jelas tanpa mengulang audit bisnis. |
| Sampel print-out dan printer/kertas operasional | Layout/preview/cetak ulang final belum dapat diterima pengguna. | Minta sampel §7; jangan menebak format thermal/A4, rekening, footer atau salinan historis. |
| Bentuk statistik lama dan kebutuhan periode/ranking | Definisi dasar bisa direncanakan, padanan grafik Excel belum terbukti. | Pemilik mengevaluasi §6 dan menunjukkan laporan statistik yang benar-benar dipakai. |
| Mapping pemilik akun pada group transisi/Beta | Menonaktifkan definisi group langsung berisiko lockout; Admin Printing tidak identik otomatis Admin Keuangan. | Inventaris saat implementasi dan persetujuan pemetaan individual; pertahankan identifier/riwayat, tanpa wewenang baru. |
| Nilai operasional master harga/HPP/promo dan batas diskon | Sampel bahan bukan daftar harga production yang disahkan. | Sediakan data master terbatas untuk UAT; angka fixture bukan kebijakan operasional. |
| Finalisasi jabatan/izin/scope lihat/statistik/cetak | Bukan blocker pengembangan terkontrol, tetapi blocker deployment operasional. | Meeting terpisah sesuai agenda 05; tidak menyusun matriks H pengganti di 9C. |
| Refund setelah setor selama keuangan belum tersedia | Pembukuan lapangan masih manual sesuai T8-09; saldo tidak boleh dikurangi tanpa catatan sah. | Pertahankan batas tersebut dan tampilkan informasi kelebihan; implementasi pencatatan minimal mengikuti keputusan yang ada, bukan membuat CRUD adm_* atau menandai refund manual seolah sudah tercatat. |

## 10. Kriteria evaluasi dan batas akhir pekerjaan

- Persetujuan rencana membuka implementasi paket 0 dan master P1 bertahap menuju nota, bukan mandat menyelesaikan seluruh master terlebih dahulu.
- Evaluasi diperlukan untuk usulan identifier/pilihan transisi dan gate akun uji; tidak meminta penetapan wewenang jabatan sebelum meeting.
- 9C baru dinyatakan implementasi selesai sesudah master minimum benar-benar mendukung input nota dan test terkait lulus; laporan ini **tidak** menandai CRUD selesai.
- Sesudah laporan diperiksa, commit/push hanya dua berkas dokumentasi. Commit laporan dapat dilacak melalui riwayat Git; SHA final diberikan kepada pemilik, tidak memasukkan self-referential SHA ke isi commit ini.
- Validasi pekerjaan dokumentasi: regresi fondasi dan suite penuh di atas, cek tautan lokal/sumber, `git diff --check`, pemeriksaan staged file, dan verifikasi sinkronisasi `HEAD`/`origin/main` setelah push. Tidak ada lint kode baru karena tidak ada kode berubah; tidak ada klaim UAT/browser/database baru.

## 11. Hasil implementasi aktual — Paket 0 (30 November 2026)

Persetujuan pemilik atas rencana commit `a9c23e99552d6400115f3b5cc0c7469e19db3af8` membuka implementasi 9C, bukan 9D. Prioritas terbaru: fungsi inti nota/pembayaran/laporan/edit/batal/refund/pengambilan/Penawaran lebih dulu; statistik/dashboard/print-out sesudah inti stabil. Sampel MDE boleh digunakan read-only sebagai data pengembangan, bukan import historis Tahap 10; dummy harga/HPP/promo boleh sebagai fixture, bukan angka operasional. Belum ada pengambilan sampel MDE atau seeder master pada Paket 0.

### Perubahan aktual

| Komponen | Hasil |
|---|---|
| Group sementara | Label Owner/HRD (Manajemen)/Supervisor Printing/CS Printing/Admin Umum/Karyawan/Programmer; tambahan identifier `supervisor_advertising`, `admin_printing`, `admin_advertising` dengan matriks kosong. Identifier teknis CORE dan policy H01–H20 tetap. |
| Assignment | `AuthGroups::$assignableGroups` + override kecil UserList menyaring opsi dan validasi backend CORE; Beta/group transisi tetap terdaftar tetapi tidak bisa ditetapkan baru. Tidak auto-map akun. |
| Inventaris read-only `portal_ma` | Dua akun: satu `superadmin`, satu `user`; tidak ada tanpa/multi-group, tidak ada grant individual. Tidak menjalankan ulang seed akun. |
| Gate | `PrintingDevelopmentAccess` + filter `printingDevelopment`: session terautentikasi, akun aktif, tepat satu group terdaftar dan ID allowlist server. Hanya development/testing; production/staging selalu ditolak, allowlist kosong default deny. Tidak mengubah `PrintingAccess`; gate tidak memberi H19 atau izin bisnis H lainnya. Alias siap untuk master berikutnya; belum ada route master. |
| CSRF | Filter global aktif, session token tetap diverifikasi setiap mutasi. `regenerate=false` mendukung request paralel/multi-tab tanpa token usang; helper AJAX CORE memakai meta token yang sudah ada. Token kosong/salah ditolak. Tidak membuat CSRF exception bisnis. |
| Cache privat | Pagecache before/after dihapus dari required; header respons normal private/no-store/max-age=0, Pragma no-cache, Expires 0. Tidak menghapus cache Settings/statistik CORE. Respons redirect/penolakan tetap memakai no-store session bawaan; uji antar akun dan setelah logout lulus. |
| Registrasi | `Auth::$allowRegistration=false`, route register dikecualikan agar Settings override tidak membuka endpoint self-registration. Login/logout/profil dan administrasi CORE dipertahankan. |
| SQLite/HealthTest | Runner `tests/run.php` memuat ekstensi SQLite3 pada proses anak bila belum loaded (tidak mengubah php.ini global), meneruskan exit status PHPUnit. `composer test -- --no-coverage` memakai runner. HealthTest menguji URL efektif environment/config beserta scheme/host, bukan mewajibkan URL ganda di App.php. Tidak menghapus/skip test. |
| Browser CORE | Uji Edge menemukan limit runtime Select2 belum cukup mencegah pilihan kedua; event `select2:selecting` APP kini menolak pilihan tambahan. Backend single-group tetap sumber integritas. Tidak mengubah vendor CORE. |

### Pengujian yang benar-benar dijalankan

- `php tests/run.php --no-coverage`: **21 test / 1.171 assertion lulus**, termasuk semua tes sebelumnya, SQLite ExampleDatabaseTest, HealthTest, policy 9B, group sementara, gate production/default deny dan header privat.
- `php tests/http/security.php` dengan browser lokal diaktifkan: **157 assertion HTTP lulus** pada target terverifikasi `portal_ma_test`; browser Edge headless lulus login, DataTables AJAX, opsi group aktif, penolakan pilihan kedua Select2, create akun melalui form/CSRF AJAX. Akun/password acak dan cleanup pada finally; server uji dihentikan. Tidak menulis ke database referensi.
- Pengujian mencakup 12 group fixture termasuk group transisi, autentikasi/direct URL, larangan assignment transisi, assignment aktif tepat satu, pembatasan Programmer, GET mutasi tidak terdaftar, token kosong/salah/benar, response privat antar akun, profil CORE, logout dan penolakan URL privat sesudah logout.
- Uji HTTP memakai router **khusus CLI server** dalam `tests/http/router.php` agar override environment Windows benar-benar menuju `portal_ma_test`, bukan `.env` lokal. Router tidak berada di public/ dan tidak didaftarkan sebagai endpoint aplikasi. Penyiapan pertama gagal karena environment bertitik Windows tidak diteruskan efektif; diperbaiki di runner, bukan mengubah `.env`/aplikasi untuk meloloskan test.
- Runner browser opsional menggunakan instalasi automation lokal melalui `PORTAL_BROWSER_MODULE` dan `PORTAL_BROWSER_EXECUTABLE`; bukan dependency aplikasi baru. Tanpa kedua variabel, runner hanya menjalankan 156 assertion HTTP dan **tidak boleh diklaim sebagai uji browser**. Variabel DB opsional: `PORTAL_TEST_DB_HOST`, `PORTAL_TEST_DB_USER`, `PORTAL_TEST_DB_PASSWORD`; nama target tetap `portal_ma_test`.

### File dan batas hasil

Path relatif berikut berada di `D:\Data Aplikasi\Codeigniter\portal-ma\`:

- Konfigurasi: `app/Config/{Auth,AuthGroups,Filters,Routes,Security,PrintingDevelopment}.php`.
- APP: `app/Controllers/User/UserList.php`, `app/Filters/{PrintingDevelopment,PrivateResponse}.php`, `app/Libraries/PrintingDevelopmentAccess.php`, `public/js/user_single_group.js`.
- Pengujian: `tests/run.php`, `tests/unit/{HealthTest,AccessFoundationTest,PrintingDevelopmentTest}.php`, `tests/http/{security.php,router.php,core-browser.cjs}`, script test pada `composer.json`.
- Dokumentasi: laporan ini dan indeks yang sama. Tidak mengubah migration/trigger/vendor/.env; empat SQL referensi lokal tetap untracked dan tidak disertakan commit.

**Paket 0 selesai diuji awal; master P1-a–P1-d, fixture master/MDE dan pengujian CRUD master belum dikerjakan. 9C belum selesai dan 9D belum dimulai.** Tidak mengklaim pengujian integritas trigger/locking atau produk/harga/HPP master yang belum ada. Allowlist development lokal tetap kosong sampai akun fixture dipilih eksplisit pada server lokal.

Commit paket pengaman: `5106013c5dae0d58c5bba23e386008558c52dd1c` — `feat: secure 9C development and test foundation`, **push berhasil ke origin/main**. Setelah push, HEAD dan origin/main sama (ahead/behind 0/0); working tree hanya empat SQL referensi untracked. Lint seluruh PHP yang diubah/ditambah, `node --check` kedua JavaScript, `composer validate --no-check-publish`, dan diff/staged check lulus. Pembaruan SHA ini merupakan commit dokumentasi sesudah commit implementasi.

## 12. Catatan revisi konsep hak akses (30 November 2026)

Keputusan terbaru pada [05](../05-keputusan-terkonfirmasi.md) mengarahkan multi-group dan penyederhanaan wewenang per group; pembahasan materi meeting ditunda hingga konsep matang. Rencana/hasil Paket 0 di atas tetap merekam baseline single-group yang benar-benar diimplementasikan dan diuji. Revisi dokumentasi ini tidak mengubah gate akun uji, source, hasil uji, pilihan group, matriks H atau prioritas pekerjaan master/nota. Evaluasi perubahan SingleGroup, User List/Select2, PrintingAccess, PrintingDevelopmentAccess dan test terkait diperlukan sebelum implementasi multi-group disetujui. Jangan mengaktifkan permission atau akses production baru berdasarkan diskusi ini.

## 13. Hasil implementasi master minimum

### P1-a — Tipe Konsumen dan Konsumen

- Sinkronisasi read-only remote lalu fast-forward commit dokumentasi `8207d839c5efa37715504c6cd0d3cf50232cfe94`; konsep multi-group tidak diimplementasikan dalam pekerjaan master.
- CRUD memakai **CrudTrait dan TabelLibrari CORE**, dua controller/model khusus domain, satu halaman induk konsumen+tipe. Select2 tipe konsumen, filter tipe, DataTables server-side, form create/edit/delete serta dropdown tersedia di `printing/konsumen` dan `printing/konsumen-tipe`. Seluruh route melewati session + gate Paket 0; navigasi development hanya tampil untuk akun allowlist. Tidak menyalin framework CRUD referensi atau mengubah vendor.
- Tipe wajib, tidak hardcode ID; unique nama/validasi panjang sesuai migration, FK tipe, email/kontak, allowlist field (bukan user_id dari klien). Scope konsumen Umum/Printing diterapkan pada list/dropdown/get-id/update/delete; Advertising ditolak termasuk direct ID. FK RESTRICT melindungi konsumen yang sudah dipakai nota dan tipe yang sudah dipakai konsumen. Tidak menambah status/soft delete/kolom/tabel; snapshot transaksi tidak disentuh.
- MDE `db_umum.mde` dibaca **langsung Mode=Read** melalui ACE: agregat kategori Retail/Corporate dan tiga sampel katalog tanpa identitas pelanggan; SHA256 sebelum/sesudah sama. Seeder development reusable memakai kategori tersebut dan identitas anonim `DEV Sampel Retail/Corporate`, domain `example.test`, tanpa nomor telepon/alamat pelanggan asli. Tidak ada raw export pribadi baru yang di-commit. Ini bukan migrasi historis. Sampel katalog dan tarif menyusul P1-c/d.
- Seeder menolak selain environment development/testing dan nama target `portal_ma`/`portal_ma_test`; tidak mengubah akun/allowlist. Pengujian seed dua kali pada `portal_ma_test` memastikan idempoten, di-rollback setelah pengujian. Tidak rebuild/drop database pada paket ini.
- Validasi aktual: **21 test/1.171 assertion PHPUnit lulus; 215 assertion HTTP lulus** termasuk regresi CORE/Paket 0 dan CRUD P1-a. Browser Edge: create tipe, Select2 tipe, create/edit konsumen, pencarian DataTables lulus. Uji HTTP mencakup valid/invalid/unique/FK, proteksi nota, scope direct ID, payload mass assignment, XSS escaping tabel, token CSRF kosong, verb GET mutasi, anonim dan akun nonallowlist.
- File pada root `D:\Data Aplikasi\Codeigniter\portal-ma\`: `app/Models/{Konsumen,KonsumenTipe}Model.php`, `app/Controllers/Printing/{Konsumen,KonsumenTipe}.php`, `app/Views/printing/konsumen.php`, `public/js/printing/konsumen.js`, `app/Config/Routes.php`, `app/Views/layout/sidebar_menu.php`, `app/Database/Seeds/PrintingMasterDevelopmentSeeder.php`, `tests/http/{security.php,master-consumer.php,consumer-browser.cjs}`, `tests/integration/master-seeder.php`, laporan dan indeks.
- Commit kelompok: `feat(9c): implement consumer masters with scoped CORE CRUD`. SHA/status push akan direkam setelah commit dibuat; P1-b/c/d belum selesai, 9D tidak dimulai.

### P1-b — Tipe Mesin, Jenis Bahan, kompatibilitas

- P1-a commit `4403340`, push berhasil. P1-b memakai CORE CRUD dengan halaman induk jenis bahan+tipe mesin; pilihan kompatibilitas berupa **checkbox multi-mesin** sesuai K-100, filter dan dropdown membaca pivot. Material kategori 1 menolak pasangan mesin; bahan produksi wajib minimal satu. Validasi ID mesin ketat, deduplikasi, unique kode, rentang GSM/rumus dan sinkronisasi penggantian pivot tersedia.
- Simpan induk+pivot dalam satu transaksi, row lock induk untuk update; kegagalan CRUD/pivot rollback. Tipe mesin yang masih dipetakan dilindungi; jenis bahan yang dirujuk produk dilindungi dari hapus/perubahan kategori (lebih aman daripada membiarkan FK SET NULL mengosongkan produk). FK RESTRICT ke bahan fisik/riwayat tetap utuh. Tidak menambah schema/status/soft delete.
- Seeder menambahkan Outdoor/Indoor dan bahan produksi DEV Flexy 340 + material DEV Rangka X-Banner; nama katalog dari MDE/referensi, kompatibilitas contoh dokumen sampel, bukan klaim pemetaan historis. Tetap idempoten dua kali dalam transaksi test rollback.
- Pengujian **21 test/1.171 assertion PHPUnit, 278 assertion HTTP lulus**. Browser Edge lulus checkbox mesin (restore edit), create/update jenis bahan, switch material menghapus pivot; regresi P1-a/CORE tetap lulus. HTTP menguji input salah/unique/FK, sync dua mesin→satu dengan deduplikasi, filter/dropdown pivot, proteksi produk dan storage rollback parent/pivot akibat FK gagal. Uji storage ini bukan simulasi race endpoint/concurrency menyeluruh.
- File tambahan pada root repository: `app/Models/{MesinTipe,BahanJenis}Model.php`, `app/Controllers/Printing/{MesinTipe,BahanJenis}.php`, `app/Views/printing/bahan_jenis.php`, `public/js/printing/bahan_jenis.js`, `tests/http/master-material.php`; route/sidebar, seeder/test/browser/laporan yang sama diperbarui. Tidak rebuild database atau mengubah allowlist lokal persisten; harness hanya memberi ID akun fixture sendiri ke child server dan membersihkan akun setelah selesai.
- Commit kelompok: `feat(9c): add material types and atomic machine compatibility`; P1-c/d menyusul, 9D belum dimulai.

### P1-c — Produk dan Finishing

- P1-b commit `c3694ff`, push berhasil. CRUD produk/finishing terintegrasi menggunakan CORE DataTables/CrudTrait; simpan produk menggunakan transaksi khusus untuk validasi lintas field, row lock dan HPP. Cetak/Jasa dan rumus luas/qty, bahan/material opsional sesuai kategorinya, default dimensi, status/unggulan serta promo nominal bertanggal memakai kolom migration aktual. Tidak menambah schema/soft delete/mesin fisik/stok.
- H20 wajib untuk mutasi produk/finishing, H19 wajib untuk endpoint HPP terpisah. List/get-id/dropdown umum tidak mengirim HPP bahkan untuk pemilik H19; HTML Programmer tidak memuat form HPP. Fixture Supervisor berwenang H19/H20 dan CS H19 disertakan allowlist child server, **matrix H01–H20/group sementara tidak diubah**.
- Harga positif wajib > HPP; promo adalah potongan nominal (bukan harga akhir), periode lengkap/valid/berurutan, harga setelah promo wajib > HPP. Kenaikan HPP juga menolak konflik tarif tipe/khusus tersimpan. FK melindungi produk/finishing yang dirujuk transaksi; nonaktif tidak ditawarkan dropdown baru namun tetap terbaca via ID. Perubahan harga/HPP/status tidak mengubah snapshot nota lama.
- Perbaikan kontrak ditemukan oleh uji finishing: `Model::__call` membuat `is_callable(getIdCustom)` bernilai true meski method belum ada, sehingga ditambahkan implementasi eksplisit pada model tipe dasar APP. Regresi get-id tipe konsumen dan tipe mesin ditambahkan; vendor tidak diubah.
- Seeder menambahkan produk Cetak luas DEV Flexy 340 (contoh katalog/harga MDE), paket Qty DEV X-Banner, Jasa Desain, dan finishing anonim. Mapping rumus MDE 1 luas/2 qty → Portal 0 luas/1 qty; HPP/promo dan tarif contoh bukan nilai operasional resmi. Seeder dua kali tetap idempoten dan test di-rollback.
- Pengujian aktual: **21 test/1.171 assertion PHPUnit dan 385 assertion HTTP lulus**, termasuk browser Edge CORE/P1-a/b/c. P1-c browser create/edit produk+finishing, pemuatan HPP terotorisasi, promo dan DataTables lulus. HTTP mencakup input invalid, batas unsigned/dimensi, unique/FK, promo/tanggal, H19 tanpa H20, HPP tidak bocor, nonaktif tetap terbaca, relasi transaksi dan snapshot tidak berubah.
- File tambahan di root repository: `app/Models/{Produk,Finishing}Model.php`, `app/Controllers/Printing/{Produk,Finishing}.php`, `app/Views/printing/produk.php`, `public/js/printing/produk.js`, `tests/http/{master-product.php,product-browser.cjs}`; route/sidebar/seeder dan regresi yang sama diperbarui. Commit kelompok `feat(9c): implement product and finishing masters with HPP isolation`; P1-d berikutnya, 9D belum dimulai.

### P1-d — Harga Tipe, Harga Khusus dan resolver master

- P1-c commit `88bf1f2`, push berhasil. Dua model/controller tarif menggunakan tabel aktual `dp_harga_tipe`/`dp_harga_khusus`, satu halaman terpadu `printing/harga`, CRUD/DataTables CORE dan Select2. Mutasi/list/detail tarif dan halaman memerlukan gate development **serta H20**. HPP tidak masuk respons tarif. Pencarian konsumen Select2 server-side mendukung daftar >50; pilihan produk baru hanya aktif, tarif produk nonaktif tetap terbaca/dapat dihapus.
- Validasi server: owner/produk wajib, FK terdaftar, scope Umum/Printing untuk harga khusus termasuk direct ID/list/update/delete, integer positif/rentang unsigned, harga > HPP, pasangan unik pada validator **dan constraint database**. Transaksi tarif mengunci produk yang sama dengan update HPP; update HPP produk menolak konflik tarif yang sudah disimpan. Derived price memakai CASCADE sesuai K-104; tidak mengubah snapshot transaksi. Tidak menambah kolom/status/tabel/migration/trigger.
- Resolver `PrintingPriceResolver` memilih minimum default, harga setelah potongan promo pada tanggal inklusif, tipe, khusus. Tidak mengurangi promo dua kali, seri deterministik, tanggal invalid/konsumen di luar scope/produk nonaktif atau hilang ditolak; hasil tidak mengirim HPP. **Bukan** implementasi item nota: pembulatan Rp500, luas/qty/minimum transaksional, diskon header/alokasi, H07, snapshot/locking nota tetap menunggu evaluasi 9C dan izin 9D.
- Seeder reusable melengkapi dua tarif dummy anonim (Corporate 26.000, khusus fixture Corporate 25.000 untuk contoh produk 28.000/HPP dummy 12.000). Lookup semua relasi berdasarkan nilai/kunci alami, tidak hardcode ID konsumen/tipe. Seeder tidak menimpa master yang sudah ada, idempoten; perubahan katalog UAT yang sudah ada bukan direset diam-diam. Contoh harga/HPP/promo **bukan nilai produksi yang disahkan**.
- Review akhir memperketat presisi dimensi dua desimal agar tidak dipotong diam-diam; sinkron pivot memeriksa hasil database, transaksi menghindari rollback tambahan setelah commit. Fault injection pada model test memaksa FK pivot gagal **setelah induk diubah** melalui controller nyata: response gagal, induk dan pivot kembali persis seperti sebelumnya. Tidak menambah fault endpoint/trigger di aplikasi.
- Browser Edge menguji create/edit kedua tarif lewat Select2/DataTables dan regresi CORE/P1-a/b/c; tabel harga diberi wrapper responsif setelah browser menemukan overflow menutupi tombol panel sebelah. HTTP mencakup H20, H19 saja ditolak, CSRF, input/FK/unique, scope direct ID Advertising, produk nonaktif, konflik HPP, unique/FK database dan cascade harga turunan.

### Verifikasi akhir dan penggunaan development

| Pemeriksaan | Hasil aktual |
|---|---|
| `php tests/run.php --no-coverage` | **21 test / 1.171 assertion lulus** (regresi PHPUnit Paket 0/H01–H20). CRUD master diuji terpisah di HTTP/MySQL, bukan dihitung sebagai test PHPUnit tambahan. |
| `php tests/http/security.php` | **495 assertion HTTP lulus** dengan browser lokal dikonfigurasi; mencakup CORE dan P1-a–P1-d. Browser memakai module/executable lokal, tidak menambah dependency aplikasi. |
| `php tests/integration/master-seeder.php` | Seeder 9 tabel master dijalankan dua kali tanpa duplikasi, **17 pemeriksaan resolver/controller lulus**, fixture di-rollback/dibersihkan. Menolak target selain `portal_ma_test` pada runner. Exception runner menghasilkan exit nonzero. |
| Pemeriksaan statis | Lint PHP baru/berubah, `node --check` JavaScript, `composer validate --no-check-publish`, `git diff --check` lulus; `spark routes` mengonfirmasi session/gate/H19/H20 pada route yang relevan. |
| Database dan akun | Inventaris read-only akhir: `portal_ma` dan `portal_ma_test` masing-masing tetap 2 akun, 0 akun fixture `ma9c*`, 0 individual grants, master uji bersih. Tidak drop/rebuild; database operasional/reference/MDE tidak ditulis oleh test. |
| Allowlist | Konfigurasi default tetap kosong, `.env` tidak diubah. Harness mengizinkan ID fixture Developer/Supervisor/CS secara eksplisit **hanya di child server `portal_ma_test`**; akun dibersihkan sesudah uji. Tidak membuat izin group sementara/auto-remap. |
| Batas uji | Fault rollback controller diuji, tetapi belum load/race test multi-worker menyeluruh atau migrasi historis MDE; tidak mengklaim alur nota UI/print/statistik sudah tersedia. |

Untuk pengisian master development persisten, dari `D:\Data Aplikasi\Codeigniter\portal-ma` jalankan `php spark db:seed PrintingMasterDevelopmentSeeder` **setelah** memeriksa environment development dan koneksi database `portal_ma` (atau koneksi development test yang sengaja dipilih). Seeder sendiri memeriksa `SELECT DATABASE()` dan environment. Seeder telah diuji pada koneksi eksplisit `portal_ma_test` dalam transaksi rollback; tidak otomatis mengisi database lokal pengguna. Konfigurasikan `printingdevelopment.accountIds` di server lokal dengan ID fixture yang benar-benar aktif dan satu group terdaftar; tarif membutuhkan H20 dan baca HPP H19. Setelah rebuild, ID/allowlist harus diperiksa ulang, jangan memakai ID lama secara membuta. Tidak ada kredensial/identitas pribadi pelanggan baru dalam commit.

File P1-d pada root `D:\Data Aplikasi\Codeigniter\portal-ma\`: `app/Controllers/Printing/{HargaTipe,HargaKhusus}.php`, `app/Models/{HargaTipe,HargaKhusus}Model.php`, `app/Libraries/PrintingPriceResolver.php`, `app/Views/printing/harga.php`, `public/js/printing/harga.js`, `tests/http/master-price.php`; route/sidebar/seeder/test/regresi dan laporan yang sama diperbarui. Commit kelompok: `feat(9c): implement scoped price masters and minimum price resolver`.

**Kesimpulan:** P1-a–P1-d selesai untuk pengembangan terkontrol dan siap evaluasi akhir 9C. Tidak ada blocker master minimum. Pengamanan Paket 0, CORE/Shield/Settings, identifier group dan matriks H01–H20 dipertahankan. Tidak memulai 9D, master persediaan/produksi lanjutan, print-out atau statistik. Persyaratan “menyimpan nota tanpa SQL manual” adalah penerimaan integrasi nota sesudah 9D tersedia, bukan klaim hasil CRUD master ini.

**Status Git akhir:** empat commit implementasi `4403340` (P1-a), `c3694ff` (P1-b), `88bf1f2` (P1-c), dan `7756ba0` (P1-d) seluruhnya berhasil di-push ke `origin/main`. Verifikasi setelah push P1-d menunjukkan ahead/behind **0/0**; ulang PHPUnit, HTTP/browser (495) dan integrasi (17) pada commit tersebut lulus. Working tree hanya empat SQL referensi untracked yang sejak awal dikecualikan. Pembaruan SHA/status ini disimpan sebagai commit dokumentasi terpisah.
