# Tahap 9D — Nota Penjualan Digital Printing

- Tanggal: 30 November 2026. Status: **9D.1–9D.5 selesai implementasi dan pengujian terkontrol; siap evaluasi akhir GPT Chat**, belum memulai 9E.
- Persetujuan pemilik: 9C ditutup pada baseline `cecd8e80e77bcc3f254d4673f737d2082748b65a`; Act 9D. Tidak mengulang keputusan A–H/T8 atau mengimplementasikan konsep multi-group.
- Root seluruh path relatif di bawah: `D:\Data Aplikasi\Codeigniter\portal-ma\`.
- Acuan: dokumen 00–03/05/06/08 dan laporan 09A–C; migration transaksi/trigger saldo aktual. Referensi `D:\Data Aplikasi\Codeigniter\digital-printing\` (controller Nota/NotaDetail, model, view/Select2/DataTables), tambahan `D:\Data Aplikasi\Codeigniter\portal-ma.lama\app\Controllers\Data\Nota.php`, CORE vendor aktif; semua referensi read-only. Tidak menyalin allocator MAX/header kosong/input nominal bebas dari referensi yang bertentangan dengan keputusan terbaru.

## 1. Paket kalkulasi reusable (9D.2)

`app/Libraries/PrintingNotaCalculator.php` memisahkan kalkulasi murni dari akses/database. `app/Config/Printing.php` menyediakan `Printing.diskonMaksPersen` melalui CodeIgniter Settings; default 0 (deny diskon normal sebelum konfigurasi). Nilai fixture lokal 10 bukan kebijakan operasional resmi.

- Dimensi maksimal 999,99 dan dua desimal, qty baru integer positif maksimal 9.999.999 karena DECIMAL(9,2), bukan INT unsigned pada item. Uang dibatasi 4.294.967.295, termasuk subtotal/HPP/promo hasil perkalian. Kalkulasi integer berskala: dimensi 1/100, luas 1/10000; cek overflow sebelum perkalian uang.
- Resolver menghasilkan **harga efektif**; promo tidak dikurangi lagi. Snapshot `harga` adalah harga efektif per satuan, `promo_nominal` informasi potongan promo yang benar-benar menang dikalikan basis penagihan (minimum: satu satuan). Default/tarif tipe/khusus menghasilkan promo_nominal 0 walaupun master punya promo lain. Hasil seri tetap kontrak resolver 9C.
- Basis fisik luas = lebar×panjang×qty; qty memakai qty saja. Dimensi master nonnol terkunci; dimensi nol pada rumus luas dinamis. Minimum hanya luas total fisik ≤1, tagihan dasar satu harga efektif; HPP tetap basis fisik aktual.
- Jumlah item = ceil(nilai efektif fisik/500)×500; HPP total = ceil(hpp_satuan×basis fisik). Luas empat desimal tetap dipakai sampai uang selesai dihitung, snapshot luas DECIMAL(9,2) dibulatkan ke dua desimal hanya untuk penyimpanan. Jangan memakai snapshot luas yang telah terkuantisasi untuk menghitung ulang histori.
- Subtotal=sum(jumlah). Diskon persen dihitung sebagai rasio tepat 1/100 persen; pasangan nominal snapshot dibulatkan rupiah terdekat. Diskon nominal input integer 0–subtotal; pasangan persen dua desimal sebagai informasi. Total=ceil(nilai sesudah diskon/500)×500, diskon efektif=subtotal−total. Persen memakai nilai rasio tepat untuk total, bukan nominal rupiah yang sudah dibulatkan.
- Alokasi proporsional dengan metode sisa terbesar; seri mengikuti urutan item. Operasi rasio dipecah basis 65536 agar dua unsigned32 tidak overflow signed64. Sum alokasi=efektif; sum bersih=total. Bersih item > HPP; gratis 100% dikecualikan hanya sesudah validasi H07 oleh service penyimpanan.

| Contoh | Expected | Actual suite awal |
|---|---|---|
| Harga promo efektif 27.000, 1,01×1,01×1, HPP 12.000 | Jumlah 28.000, HPP 12.242, promo info 1.021, luas snapshot 1,02 | Sesuai |
| Minimum 0,50×0,50, harga efektif 27.000 | Jumlah 27.000, HPP fisik 3.000, promo info 1.000 | Sesuai |
| Qty 3×27.000, diskon nominal 1.234 | Total 80.000, diskon efektif 1.000 | Sesuai |
| Dua item 2 miliar, diskon 3.999.999.999 | Total 500, masing-masing bersih 250 tanpa overflow | Sesuai |

Unit test `tests/unit/PrintingNotaCalculatorTest.php`: 6 test baru, regresi seluruh suite **27 test / 1.234 assertion lulus**. PHP/JS lint awal dan diff check lulus. Pengujian HTTP/browser/MariaDB dan rincian paket 9D.1/3/4/5 diperbarui pada laporan ini setelah verifikasi akhir, bukan klaim kalkulator murni sudah menyimpan nota.

Commit kelompok kalkulasi/penutupan 9C: **`111242a`**, push berhasil ke origin/main. Unit test kemudian diperluas menjadi 8 test kalkulasi, termasuk 200 kasus deterministik alokasi dan batas HPP; hasil akhir di bawah mengungguli angka awal.

## 2. Hasil aktual 9D.1/3/4/5

| Paket/komponen | Perubahan aktual | Dampak/pengaman |
|---|---|---|
| Daftar/detail | `app/Controllers/Printing/Nota.php`, `app/Models/NotaModel.php`, `app/Views/printing/nota/{index,detail}.php`, `public/js/printing/nota-list.js`: CORE TabelLibrari/DataTables, nomor/konsumen/tema, tanggal/status, paging maksimal 100 baris, subtotal/diskon efektif/total/bayar/sisa/kelebihan, header dan seluruh item, 404. Tema menggunakan EXISTS, bukan join item ke header. | Master nonaktif tetap tampil; legacy qty pecahan/HPP NULL tidak dinormalisasi. HPP dipilih SQL hanya bila H19, bukan disembunyikan setelah query umum. Tidak ada hard delete/edit/batal route. |
| Input | `app/Views/printing/nota/form.php`, `public/js/printing/nota-form.js`: Select2 pencarian konsumen, katalog produk aktif, tambah/edit/hapus item sebelum simpan, tema, qty/dimensi, minimum, satu finishing atau custom, target opsional, preview server ter-debounce dan ringkasan item/header. | Nominal browser tidak dipercaya. Form tidak membuat row/header/Draft. Harga readonly dari resolver. Ukuran default nonnol dikunci dan divalidasi server. Tombol simpan disabled sebelum preview sah dan selama submit. |
| Kalkulasi domain | `app/Libraries/PrintingNotaService.php` mengambil master sah dan `PrintingPriceResolver` 9C, delegasi formula ke kalkulator murni. | Tidak mengganti resolver atau membuat framework/auth baru; policy `PrintingAccess` tetap terpisah dari rumus. H06 untuk promo/diskon; H03 untuk pembuatan; HPP umum tidak diserialisasi tanpa H19. |
| H07 | Saat menyimpan diskon khusus/gratis, pengguna **sesi terautentikasi yang sedang menyimpan** wajib H07 dan memberi konfirmasi eksplisit. Server menyimpan fingerprint kalkulasi preview di session per token form, lalu menghitung ulang dengan master terkunci dan mencocokkan fingerprint. | Identitas validator dan waktu dihasilkan server; user_id/approval/time kiriman diabaikan. Payload/qty/tema/target/harga/HPP/setting berubah → fingerprint berubah → wajib preview/konfirmasi ulang. Tidak ada token approval lintas akun atau tabel approval baru. Hanya validator+waktu disimpan sesuai T8-07. |
| Penyimpanan | Lock produk urut ID → konsumen → finishing → allocator; allocator upsert row `nota` lalu SELECT FOR UPDATE, update monoton, minimal 5 digit, lintas tahun. Header+semua item+snapshot+allocator satu transaksi. | Tidak MAX(no_nota), tidak overwrite unique. Nomor berhasil/batal tidak diturunkan; transaksi gagal sebelum terbit rollback allocator. kode item nomor.urutan minimal dua digit. TransCommit wajib true sebelum respons sukses. |
| Snapshot/status | Simpan kategori/rumus/harga/promo/jumlah/alokasi/bersih/HPP sah, user_buat/user_ubah dari sesi. Cetak Antrian/Belum Diambil; Jasa Selesai/Sudah Diambil tanpa riwayat pengambilan palsu. Header seluruh Jasa Sudah Diambil. | Normal Belum Bayar; gratis H07 Lunas tanpa pembayaran Rp0. Saldo hanya trigger 9A; service tidak mengirim/menghitung bayar/sisa/kelebihan sendiri. Perubahan master tidak mengubah item tersimpan. |
| Double-submit | Token form server acak disimpan pada session, hash payload dan hasil id/no_nota disimpan setelah commit; session database lock tetap dipegang. | Pengiriman ulang token+payload sama mengembalikan ID yang sama, payload berbeda ditolak. Maksimal 20 form tersimpan di session; kedaluwarsa 8 jam atau saat session berakhir. Ini idempotensi session, bukan outbox/durable idempotency lintas crash proses. |
| Regresi master | `app/Controllers/Printing/{Produk,HargaTipe,BahanJenis}.php` memeriksa transBegin/transCommit. Mutasi/pemindahan/penghapusan tarif mengunci produk terkait (dua ID diurutkan pada pemindahan) dan menolak relasi berubah. | Selaras pembacaan harga/HPP saat simpan nota. Tarif yang dipindah dari produk lama juga mengambil lock lama, bukan hanya produk baru. Snapshot nota tetap terpisah. |
| Route/menu | `app/Config/Routes.php`, `app/Views/layout/sidebar_menu.php`: daftar/detail/baru/kalkulasi/simpan di `printing/nota`. Menu lokal memeriksa akses modul CORE dan gate development. | Semua melewati session, SingleGroup, CSRF, printingDevelopment dan crbAkses:printing.nota; form/mutasi H03. Matriks H/CrbAkses/AuthGroups tidak diubah; default deny production tetap Paket 0. |

### Batas mekanisme persetujuan sementara

Validasi atomik oleh pengguna H07 saat simpan merupakan implementasi T8-07, **bukan penetapan wewenang baru**. CS tidak dapat memasukkan ID Supervisor sebagai validator atau memakai flag kiriman untuk meloloskan diskon. Supervisor dapat meninjau dan menyimpan melalui sesinya sendiri. Tidak mengimplementasikan login validator di modal, delegasi/persetujuan lintas sesi/pengiriman form CS ke Supervisor atau pergantian akun dalam satu form. Bila alur lintas akun diperlukan, konfirmasi desain bisnis/UX secara terpisah; tidak menebaknya dalam 9D.

## 3. Persiapan development yang benar-benar dijalankan

- `app/Database/Seeds/PrintingMasterDevelopmentSeeder.php` tetap idempoten, tidak menimpa master; menambahkan `DEV Flexy Dinamis` (dimensi 0/0, rumus luas) sebagai dummy tambahan, melengkapi Flexy ukuran tetap, X-Banner Cetak qty, Jasa, promo, finishing, Retail/Corporate, tarif tipe dan khusus anonim dari 9C. Katalog anonim berbasis sampel MDE 9C; tidak mengimpor data historis/pelanggan pribadi baru.
- `app/Commands/PrintingDevelopmentSetup.php`, perintah `php spark printing:development-setup`, memverifikasi ENVIRONMENT=development dan SELECT DATABASE()=portal_ma sebelum seed/akun/setting. Perintah memanggil seeder yang diminta, dijalankan **dua kali** untuk memeriksa reuse akun lokal.
- Target aktual persisten **development / portal_ma**; tidak drop/rollback/rebuild karena baseline sudah cocok. Empat akun: dua asli tetap dan dua UAT baru CS/Supervisor melalui provider Shield + profil CORE; tepat satu group, tanpa grant individual. Kredensial acak hanya di `D:\Data Aplikasi\Codeigniter\portal-ma\build\printing-uat-local.json`, diabaikan Git dan di luar public. Tidak dicetak dalam laporan/commit.
- Allowlist dua ID akun UAT ditulis pada `.env` lokal yang ignored, default source tetap kosong. Fixture CodeIgniter Settings `Printing.diskonMaksPersen=10`; **bukan batas diskon perusahaan**. Sampel harga/HPP tidak resmi. Konsep multi-group/matriks H tidak berubah.
- Browser Edge lokal pada database development persisten membuktikan kedua akun login, membuka form nota, mencari konsumen seeder dan visibilitas H07 sesuai akun. Smoke ini tidak menyimpan nota pada portal_ma. Bukti pembuatan nota UI lengkap dijalankan pada portal_ma_test menggunakan seeder yang sama.
- Penggunaan pemilik: buka aplikasi lokal seperti biasa, masuk dengan akun di file lokal tersebut, pilih menu Nota Penjualan atau `/printing/nota`, lalu Buat Nota. Akun CS untuk normal, Supervisor untuk validasi khusus/100%. Jangan membagikan file kredensial atau memakai akun uji di production. CLI server sementara smoke dihentikan setelah tes; tidak meninggalkan server publik.

## 4. Pengujian akhir dan bukti

| Perintah/area | Expected | Actual |
|---|---|---|
| `php tests/run.php --no-coverage` | Kalkulasi dan regresi Paket 0/H01–H20 lulus | **29 test / 2.041 assertion lulus**; delapan test kalkulasi termasuk 200 kasus alokasi deterministik. |
| `php tests/http/security.php` | CORE/Paket 0, CRUD P1-a–d dan nota HTTP/browser | **588 assertion HTTP lulus**, browser Edge diaktifkan via module/executable lokal; tidak menambah dependency aplikasi. |
| `php tests/integration/master-seeder.php` | Seeder idempoten, resolver 4 sumber, promo inklusif/belum/expired, invalid master/scope, rollback pivot controller | Lulus, **17 pemeriksaan resolver/controller**, fixture rollback/cleanup. |
| `php tests/integration/nota.php` | Atomisitas, saldo trigger, kapasitas/presisi, lock allocator, legacy, HPP, Settings | **21 assertion MariaDB lulus** pada portal_ma_test, strict SQL; dua proses/koneksi independen dengan produk/konsumen berbeda sengaja bersaing pada allocator. |
| Lint/konfigurasi | PHP/JS, route filter, Composer, diff | PHP baru/berubah, node --check, composer validate --no-check-publish dan git diff --check lulus; spark routes memuat filter yang diuraikan di atas. |
| Browser dev persisten | Akun uji pemilik dapat memakai form dan master seed | **2 akun** login/form/Select2/H07 lulus di portal_ma; server smoke dihentikan. |

Cakupan HTTP/integrasi nota:

- Manipulasi total/harga/HPP/user_buat diabaikan; simpan menghasilkan total benar 92.500 untuk Cetak 1,01×1,01×2×28.000 dibulatkan 57.500 + Jasa 35.000. Saldo trigger sisa 92.500, bayar 0, status Belum Bayar.
- Cetak saja, Jasa saja dan campuran; status awal item/header; konsumen tidak terdaftar/Advertising dan produk nonaktif ditolak untuk input baru; histori tetap bisa dibaca setelah master berubah. Fixed dimension yang dimanipulasi ditolak. Finishing custom/target sah diterima, finishing invalid/ganda dan tanggal invalid ditolak.
- Token CSRF kosong/verb GET/anon/nonallowlist/teknis ditolak, HPP preview/detail tidak dikirim untuk Desainer tanpa H19. Search tema tidak fan-out; filter tanggal/status, 404, payload kosong/malformed/jenis data salah ditolak.
- CS tidak dapat mengarang validator H07. H07 tanpa konfirmasi/preview ditolak; preview tidak sah untuk tema berubah atau master harga berubah. Gratis sah menghasilkan total 0/Lunas dengan validator sesi dan tanpa pembayaran Rp0.
- Double-submit token sama menghasilkan ID sama; payload berubah dengan token terpakai ditolak. Snapshot tidak berubah setelah update master; legacy pecahan 1,25 dan HPP NULL dibaca tanpa cast/rekalkulasi.
- Fault injection **item kedua FK gagal setelah header dan item pertama tersimpan** → seluruh header/item/allocator rollback. Driver transCommit dipaksa false pada koneksi test → tidak sukses, seluruh rollback. Tidak ada fault endpoint/trigger produksi.
- Dua koneksi nyata menghasilkan nomor unik berurutan; seluruh item dan saldo benar. Tidak mengklaim stress/load/race semua master multi-worker menyeluruh.
- Browser `tests/http/nota-browser.cjs`: login CS, Select2 konsumen/produk dari **PrintingMasterDevelopmentSeeder**, tambah dua item Cetak dinamis+Jasa, edit qty/ukuran/tema, tambah lalu hapus item sementara, preview, klik Simpan resmi, detail dua item, pencarian nomor DataTables. Nota dibuat dari UI, tanpa SQL manual untuk membuat transaksi/master browser tersebut. Harness akun/cleanup memang memakai SQL fixture terbatas portal_ma_test.

### Kendala yang ditemukan dan diselesaikan

1. Simulasi driver commit awal memakai subclass anonim yang tidak cocok dengan konvensi Result/Builder CI; diperbaiki pada class fixture test bernama, tanpa perubahan vendor.
2. Browser awal mencoba membaca body response setelah navigasi detail sehingga Edge menolak; bukti diubah menjadi tunggu navigasi/detail tersimpan dan cari nomor, tidak mengubah aplikasi untuk meloloskan tes. Selector login dipersempit ke button submit agar tidak bertabrakan dengan Debug Toolbar development.
3. Satu akun/seed test sempat tertinggal dari run integrasi awal yang gagal; inventaris dan cleanup identitas fixture spesifik pada portal_ma_test telah dilakukan. Run ulang akhir kembali **2 akun asli, 0 akun fixture, 0 grant individual dan 0 master fixture**. Allocator nomor yang sudah diterbitkan uji tidak diturunkan/dipakai ulang.

Log lokal ignored: `build/9d-{http,integration,master-integration,routes}.txt`, `build/9d-push-calculation.txt`; tidak mengandalkan keluaran kosong atau mengklaim tes yang belum dijalankan.

## 5. Batas dan penerimaan

- Implementasi selesai untuk pengembangan terkontrol, **belum evaluasi akhir GPT Chat/penerimaan operasional**. Hasil 9D tidak menyatakan policy akses final, parity seluruh UI VBA atau deployment production.
- Idempotensi token menggunakan session database existing. Request paralel satu session terserialisasi oleh handler, tetapi crash proses tepat setelah commit DB sebelum hasil token tertulis dapat memerlukan rekonsiliasi manual; belum ada penyimpanan idempotency key durable dalam schema yang disetujui. Tidak mengklaim exactly-once lintas crash/session hilang.
- Kalkulator dan service reusable untuk Penawaran/perubahan nota berikutnya; perubahan nota tersimpan tetap harus membangun policy/state/snapshot historis khusus 9G, bukan langsung membuka metode create sebagai update.
- Tidak ada migration/DDL/trigger/vendor baru, no production bypass, no multigroup, no matriks H baru, no kredensial/data pribadi/config lokal dalam commit. Empat SQL referensi untracked tetap dikecualikan.
- Tidak memulai pembayaran/DP/pelunasan (9E), laporan (9F), edit/batal/refund (9G), pengambilan/Penawaran (9H), print-out/statistik/dashboard, produksi/persediaan penuh atau impor historis MDE. **9E menunggu evaluasi akhir 9D.**

## 6. Git

- Kalkulasi/penutupan 9C: `111242a`, push origin/main berhasil.
- Paket integrasi nota/UI/penyimpanan/akun lokal/tests: **`cdd4b74`**, push origin/main berhasil. Pada source tersebut ulang PHPUnit 29/2.041, HTTP/browser 588 dan integrasi nota 21 lulus. Regresi master/resolver 17 juga lulus; pemeriksaan akhir target test bersih dan source referensi tetap read-only.
- Verifikasi Git sesudah push implementasi: HEAD=origin/main, ahead/behind 0/0; working tree hanya empat SQL referensi untracked yang dikecualikan sejak awal. Pembaruan SHA/status laporan ini di-commit terpisah agar tidak memakai SHA self-referential.
- Laporan satu ini dipakai seluruh 9D; tidak membuat laporan paket redundan. **Siap evaluasi akhir GPT Chat, belum memulai 9E.**

## 7. Penutupan teknis R9D-01–03 — 2 Desember 2026 (WIB)

- R9D-01: `WidenPrintingMoney` memperlebar saldo/anchor dan nominal header laporan. Trigger v2 menjaga rumus/guard 9A dengan DECIMAL eksak dan menolak selisih nota atau agregat yang melampaui kapasitas. Rollback memeriksa seluruh kolom sebelum ALTER; aset baseline tidak berubah. Mode sesi dipulihkan dalam `finally`.
- R9D-02/03: semua simpan membutuhkan fingerprint preview yang sama setelah kalkulasi terkunci; H07 tetap memerlukan sesi berwenang. H06 memakai nominal aktual; diskon Rp1 yang tampil 0,00% ditolak untuk Desainer tanpa H06.
- Insiden development: override target `spark` tidak efektif; migration diterapkan ke `portal_ma` sebelum test. Tidak ada backup pramigrasi dari run tersebut. Sesuai arahan pemilik, DDL tidak diulang atau di-rollback di development. Backup **pascamigrasi** terkunci saat dump di `build/portal_ma-pascamigrasi-20261202-023623.sql` (127.550 byte, ignored). Runner baru memverifikasi `SELECT DATABASE()` pada koneksi runner/forge dan menolak mismatch. Vendor Settings/Shield memakai forge yang sama; fixture SQLite tidak ikut migration MariaDB.
- Bukti: upgrade baseline, rebuild fresh terisolasi, rollback/reapply, penolakan rollback sebelum DDL, relasi FK/unique dan 16 definisi strict cocok. Saldo Rp4.294.967.295 tersimpan; laporan Rp4.294.967.305 dan selisih −Rp4.294.967.304 tersimpan; overflow ditolak tanpa hasil parsial. Anchor dan snapshot legacy terpelihara. Metadata kolom/relasi `portal_ma` dan `portal_ma_test` identik; master dan dua login/form UAT development lulus.
- Regresi: **29 PHPUnit / 2.041 assertion**, **606 HTTP termasuk Edge**, **21 integrasi nota**, **17 regresi master**. H07 antar-akun, multi-group dan risiko idempotensi lintas crash tetap ditunda.
- Pemulihan DDL parsial: hentikan penulisan, ambil backup kondisi saat ini, verifikasi target/kolom/riwayat/trigger. Untuk melanjutkan ke v2, jalankan ulang migration `up()` melalui forge yang sudah diverifikasi (ALTER ulang dan pemasangan trigger eksplisit), lalu rekonsiliasi history hanya setelah metadata cocok; untuk kembali ke baseline gunakan preflight rentang atau restore backup yang sesuai. Jangan menghapus riwayat sebagai pengganti migrasi atau melanjutkan aplikasi dengan trigger tidak lengkap.