# Skema Database: Admin Keuangan (`adm_*`) — Konsep

> **Status: konsep sementara, dikecualikan dari migration awal.** Klarifikasi pemilik 5 Desember 2026 (PM-20261205-02): Admin Keuangan adalah fungsi pekerjaan bisnis, bukan role teknis CORE. Lingkup: Admin Umum/Utama (umum dan koordinasi kedua divisi), Admin Advertising (termasuk lingkup Billboard sesuai kebutuhan), Admin Printing. Rincian hak akses tetap menunggu keputusan manajemen. Aplikasi Admin.xlsm memakai MDE tersendiri, tanpa relasi dengan MDE Nota; Portal MA mengintegrasikannya setelah audit. Prioritas pada [00 §13](./00-konsep-utama.md#13-prioritas-bisnis-aktif--pm-20261205-01).

## 1. Prinsip

- Pemasukan/pengeluaran tiap divisi tetap dicatat di modul divisinya
  (`dp_laporan`, `bb_bayar`, dst); `adm_*` meng agregasi & mencatat kas terpusat.
- Lingkup kas dan pelaporan harus dapat dibedakan. Usulan lama satu tabel dengan kode `divisi` 0–3 bukan keputusan final; jangan menggunakan enum tersebut sebagai standar baru sebelum rekonsiliasi dengan master shared dan struktur organisasi.
- Modul pengeluaran khusus ditunda; sementara pengeluaran operasional tampung di
  laporan divisi (K-96).

## 2. Rencana tabel terdahulu (referensi, belum DDL final)

| Tabel | Fungsi | Kolom kunci |
|---|---|---|
| `adm_kas` | Saldo kas per divisi/periode | `divisi`, `saldo`, `tgl` |
| `adm_penerimaan` | Penerimaan terpusat | `divisi`, `sumber`, `jumlah`, `metode`, `tgl` |
| `adm_pengeluaran` | Pengeluaran terpusat | `divisi`, `kategori`, `jumlah`, `metode`, `tgl` |
| `adm_laporan` | Laporan keuangan lintas divisi | `periode`, `total_masuk`, `total_keluar` |
| `adm_laporan_isi` | Rincian laporan per divisi | `laporan_id`, `divisi`, `pemasukan`, `pengeluaran` |

## 3. Catatan konsep

- `adm_*` **tidak** menggantikan pencatatan transaksi sumber; ia merekonsiliasi.
- Sumber data divisi: printing dari `dp_laporan`/`dp_nota_bayar`, billboard dari
  `bb_bayar`/`bb_sewa`, advertising dari modul adv (belum ada).
- Hak akses: group/permission CORE dan scope data ditetapkan terpisah dari nama bagian Admin; tidak mengasumsikan role `admin` memberi hak keuangan.
- Rincian field final ditetapkan saat modul ini dikerjakan (urutan: setelah
  billboard).

Keputusan pemilik 30 November 2026: jangan membuat tabel adm_* sampai data dan alur aplikasi Excel VBA khusus Admin Keuangan diaudit dan skema disetujui. dp_nota_refund adalah domain nota Printing, tetap dibuat; refund H11 nantinya dicatat keuangan tanpa mengubah laporan CS yang sudah disetor. Pembukuan keuangan menggunakan laporan/setoran CS sebagai sumber, bukan menggandakan penerimaan.

## 4. Arah rancangan penamaan — PM-20261205-02 (5 Desember 2026)

Pemilik mengusulkan prefix sesuai lingkup Admin, dengan master bersama untuk ketiga bagian. Lingkup pekerjaan meliputi kas masuk/keluar, Penawaran, Invoice sebagai tindak lanjut Penawaran, dan administrasi keuangan lainnya.

| Lingkup | Contoh tabel usulan pemilik |
|---|---|
| Umum/Utama | `adm_umum_kas` atau `adm_utm_kas`; tidak ada Penawaran Umum |
| Advertising | `adm_adv_kas`, `adm_adv_penawaran` |
| Printing | `adm_dp_kas`, `adm_dp_penawaran` |
| Master bersama | `adm_kas_kode`, `admin_kas_biaya` (usulan konsistensi GPT Chat: `adm_kas_biaya`) |

Status: arah/usulan pemilik, belum persetujuan skema fisik. Pemilihan `umum` vs `utm`, konsistensi `adm_`, struktur satu kas berscope vs tiga tabel kas, FK/nomor/Invoice, dan pelaporan gabungan menunggu audit Aplikasi Admin.xlsm/MDE serta evaluasi integritas dan kebutuhan operasional. Jangan menduplikasi transaksi atau master; setoran CS dan kas Admin harus direkonsiliasi tanpa pencatatan pendapatan ganda. Pertahankan `dp_penawaran`, `dp_penawaran_isi`, konversi nota dan kontrak 9H yang sudah ada sampai desain integrasi disetujui. Penawaran disiapkan lebih awal pada ekosistem Nota untuk mengurangi perubahan skema ketika kedua aplikasi dilebur; rename/move bukan pekerjaan sekarang. Jangan membuat migration adm_* atau memperluas scope Nota hanya karena konsep ini dicatat.

## 5. Klarifikasi L-06E — Penawaran Printing dan Invoice (5 Desember 2026)

Pemilik memilih D dan mengangkat kembali lingkup Penawaran Printing: fungsi bisnis utama pembuatan Penawaran adalah Admin Keuangan; arah nama `adm_dp_penawaran` mengikuti PM-20261205-02.

**Klarifikasi lanjutan pemilik L-06E (5 Desember 2026):** tujuan nama `adm_dp_penawaran` adalah memperjelas fungsi bisnis dan penanggung jawab utama Penawaran (Admin Keuangan), sebagaimana `dp_nota` merupakan pekerjaan utama CS. Prefix mengidentifikasi domain/fungsi utama, bukan batas eksklusif hak akses atau ownership data per pengguna. Manajemen dapat memberi kewenangan pembuatan Penawaran kepada Supervisor atau petugas lain; demikian pula pengelolaan Nota dapat didelegasikan. Contoh delegasi bukan pemberian permission aktual. H01/H02/H03 dan matriks aktif tetap baseline sampai manajemen menetapkan perubahan; bahas penanggung jawab utama dan kewenangan tambahan secara terpisah pada meeting. Arah nama `adm_dp_penawaran` ditegaskan pada tingkat konsep; detail skema/relasi dan alur Nota vs Invoice belum diputuskan; waktu pemindahan dan izin audit Nota mengikuti keputusan lanjutan L-06E di bawah. Tidak ada izin rename fisik, duplikasi tabel atau perubahan hak akses.

Pemilik menanyakan kemungkinan menunda Penawaran hingga prioritas Admin Keuangan (kas/pembukuan, Invoice dan lain-lain). Praktik lapangan menurut pemilik: Nota untuk retail maupun corporate yang tidak memerlukan Penawaran; Invoice wajib disertai Penawaran, dan format Invoice berbeda dari Nota Digital Printing. Advertising: Penawaran selesai kemudian generate Invoice. Printing: belum dipastikan apakah Penawaran berakhir menjadi Nota atau Invoice. Masukkan ke materi meeting manajemen; pemilik menyatakan Nota dipending bila Penawaran wajib dibuat bersamaan.

**Hasil pemeriksaan statis GPT Chat:** A11/T8-02 pada [05](./05-keputusan-terkonfirmasi.md) membolehkan Nota langsung tanpa Penawaran. [PrintingNotaService::create/storeCalculated](../app/Libraries/PrintingNotaService.php) memakai offerId default NULL; `dp_nota.penawaran_id` nullable UNIQUE FK ke `dp_penawaran` (migration 140003). [9H](./laporan/09H-pengambilan-penawaran.md) membuktikan fitur Penawaran/konversi sudah diterima teknis pada baseline sebelumnya, bukan modul yang belum dibuat. Jadi penundaan penggunaan/pengembangan Penawaran secara konsep layak; penghapusan tabel bukan tindakan bebas dependensi. Belum ada uji runtime baru untuk mode Nota tanpa akses Penawaran.

**Lingkup sementara (keputusan lanjutan L-06E, pemilik memilih A pada 5 Desember 2026):** lanjutkan fokus Nota langsung; pertahankan tabel/source/relasi Penawaran yang sudah ada sebagai baseline, tunda rename/pemindahan Penawaran sampai tahap Admin Keuangan; pengembangan Penawaran/Invoice di luar lingkup audit sekarang, evaluasi penonaktifan akses/menu/endpoint konversi hanya sebagai usulan terpisah. Jangan hapus/rename/move tabel atau FK sekarang. Jangan menetapkan Invoice sebagai tabel transaksi baru sebelum mengetahui apakah perbedaan hanya dokumen atau siklus bisnis. Meeting perlu mengonfirmasi dokumen akhir, nomor, pihak berwenang, pemicu produksi, pembayaran/piutang, jatuh tempo, pajak bila relevan, pembukuan, pembatalan/revisi, serta pencegahan omzet/piutang ganda. Audit Admin.xlsm/MDE tetap DOC-04. B07/L-01 dan A/H/T8/9H yang berlaku tidak dicabut; perubahan Penawaran termasuk rename keterangan perlu diperiksa dampaknya terhadap Nota dan dijadwalkan tanpa memperluas scope. Pemilik mengizinkan audit read-only Nota oleh Cline sesuai L-06E pada [05](./05-keputusan-terkonfirmasi.md), bukan implementasi. Gerbang CORE/9I/10 tetap berlaku; tidak ada izin DDL, perubahan source, impor, atau deployment.

## Klarifikasi R-05C.1 — Bantuan perusahaan dan statistik (6 Desember 2026)

Pemilik menyampaikan hasil meeting pada audit DB: nota gratis (misalnya bantuan spanduk masjid Idulfitri) tidak menggunakan diskon nota 100%; nominal penjualan nota tetap utuh, pembebanan pada pengeluaran Admin Keuangan. Statistik pendapatan berada pada Admin Keuangan, statistik Nota pada penjualan. Lihat [05 — R-05C.1](./05-keputusan-terkonfirmasi.md) sebagai master keputusan. Agenda DOC-04/Meeting: tentukan dasar dan nilai pembebanan biaya, hubungan dengan nota, mekanisme penyelesaian tagihan tanpa kas fiktif, otorisasi, perlakuan sebelum modul Admin tersedia, serta rekonsiliasi agar tidak ada pendapatan/pengeluaran ganda. Jangan menyimpulkan nilai pembebanan sama dengan nominal penjualan atau HPP sebelum keputusan. Tidak membuka input pengeluaran CS, tidak menambah tabel/kolom/metode bayar dan tidak mengubah prioritas Admin/gerbang implementasi.

## Agenda R-06B — Pengeluaran historis laporan CS (6 Desember 2026)

Keputusan pemilik pilihan C pada [05 — R-06B](./05-keputusan-terkonfirmasi.md): tunda keputusan struktur pengeluaran historis sampai DOC-04. Masukkan kembali dalam materi Meeting melalui COORD-02. Audit Admin.xlsm/MDE, batas fungsi penerimaan/serah terima CS versus pembukuan Admin, rekonsiliasi pengeluaran lama dan setoran, refund sebelum/sesudah setor serta pencegahan pencatatan ganda. Pertahankan baseline G04/G16–G20 dan fakta historis; bukan izin pemindahan/penghapusan atau perubahan prioritas.
