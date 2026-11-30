# Skema Database: Advertising (`adv_*`) — Konsep

> **Status: skema awal diterapkan pada 9A; CRUD belum diimplementasikan.** CRUD Advertising dikerjakan setelah laporan Printing stabil.
> Konsep sudah fix agar tidak berubah saat divisi lain berjalan. Semua tabel
> berprefix `adv_` dan folder `Advertising/`.

## 1. Prinsip

- Produk & bahan **spesifik per divisi** (keputusan di dokumen utama): advertising
  punya katalog sendiri, tidak berbagi dengan printing.
- Master bersama (konsumen, supplier, mitra) tetap dipakai lewat kolom `divisi`.
- Pola transaksi mengikuti pola printing (header + isi + pembayaran) namun
  disesuaikan untuk jasa/produk advertising.

## 2. Rencana tabel

| Tabel | Fungsi | Kolom kunci |
|---|---|---|
| `adv_produk` | Katalog produk/jasa advertising | `kategori`, `nama`, `harga`, `status` |
| `adv_bahan` | Bahan/material khusus advertising | `nama`, `satuan`, `stok` |
| `adv_order` | Header order pekerjaan | `konsumen_id`, `no_order`, `total`, `status` |
| `adv_order_isi` | Baris item order | `order_id`, `produk_id`, `qty`, `harga`, `jumlah` |
| `adv_bayar` | Pembayaran order | `order_id`, `metode_bayar`, `uang_bayar`, `tgl_bayar` |

## 3. Catatan konsep

- Bila advertising terbukti butuh produk yang identik dengan printing, tetap
  **tidak** digabung; duplikasi disengaja demi kejelasan maintenance.
- Billboard (`bb_*`) adalah bagian advertising namun tetap terpisah karena alur
  sewa reklame; pelaporan melebur keduanya di level `adm_*`.
- Rincian field final ditetapkan saat modul ini dikerjakan (urutan terakhir).

Tabel yang sudah dirancang di atas masuk fase skema awal non-keuangan 9A; tentukan tipe/FK minimum konsisten dengan baseline dan shared, jangan menciptakan fitur tambahan tanpa audit. CRUD menyusul. Tabel adm_* menunggu audit Excel VBA Admin Keuangan.
