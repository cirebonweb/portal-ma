# Tahap 9D — Nota Penjualan Digital Printing

- Tanggal: 30 November 2026. Status: **proses implementasi/pengujian akhir**, belum memulai 9E.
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