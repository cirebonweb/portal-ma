# Skema Database: Printing (`dp_*`)

> **Status: baseline terdokumentasi, belum skema target pasca Audit A–H.** Basis: migration `digital-printing`
> `000001`–`000006` + `000010` (trigger). Pada Portal MA, tabel printing memakai
> prefix `dp_`; tabel bersama (konsumen, supplier, mitra, mesin) tanpa prefix +
> kolom `divisi`; tabel bawaan CORE (`users`, `user_profil`, `log_email`) tidak
> dibuat ulang. Acuan keputusan: [05-keputusan-terkonfirmasi.md](./05-keputusan-terkonfirmasi.md) (aturan bisnis aktif).

## 1. Tabel bersama (referensi printing)

Dikelola di master umum, dipakai printing lewat kolom `divisi`:

| Tabel | Fungsi | Kolom kunci |
|---|---|---|
| `konsumen` | Pihak yang dicetak nota | `divisi`, `konsumen_tipe_id` |
| `konsumen_tipe` | Retail/Corporate/Karyawan/Reseller | `nama` |
| `supplier` | Pemasok bahan/material | `divisi`, `nama` |
| `mitra` | Pihak luar pengerjaan | `divisi`, `keterangan` |
| `mesin` | Unit produksi berukuran | `divisi`, `mesin_tipe_id`, `print_area`, `min/max_lebar`, `min_panjang` |
| `mesin_tipe` | Kelompok/tipe mesin | `nama` |

## 2. Master katalog (`dp_`)

| Tabel | Fungsi | Kolom kunci | Relasi |
|---|---|---|---|
| `dp_bahan_jenis` | Level 1 jenis bahan/material | `kategori` (0 bahan/1 material), `kode`, `gsm`, `rumus` | — |
| `dp_bahan_jenis_mesin_tipe` | Pivot kompatibilitas bahan × tipe mesin | `bahan_jenis_id`, `mesin_tipe_id` | ke `dp_bahan_jenis`, `mesin_tipe` |
| `dp_bahan` | Level 2 paket fisik bahan | `bahan_jenis_id`, `kode`, `lebar`, `panjang`, `isi_paket`, `satuan_1/2` | ke `dp_bahan_jenis` |
| `dp_finishing` | Opsi finishing | `nama` | — |
| `dp_produk` | Katalog produk Cetak/Jasa | `kategori`, `bahan_jenis_id`, `material_jenis_id`, `harga`, `promo`, `rumus`, `hpp` | ke `dp_bahan_jenis` |
| `dp_harga_tipe` | Tier 3 harga per tipe konsumen × produk | `konsumen_tipe_id`, `produk_id`, `harga` | ke `konsumen_tipe`, `dp_produk` |
| `dp_harga_khusus` | Tier 4 harga per konsumen × produk | `konsumen_id`, `produk_id`, `harga` | ke `konsumen`, `dp_produk` |

## 3. Persediaan (`dp_`)

Rantai: `dp_bahan_jenis` → `dp_bahan` → `dp_bahan_stok` (dinamis, per roll);
material → `dp_material_stok` (statis, per jenis). Keduanya lahir dari order.

| Tabel | Fungsi | Kolom kunci | Relasi |
|---|---|---|---|
| `dp_bahan_order` | Header pembelian | `supplier_id`, `tgl_order`, `status_order`, `status_stok` | ke `supplier`, `users` |
| `dp_bahan_order_isi` | Rincian pembelian + harga supplier | `bahan_order_id`, `bahan_id`, `harga_satuan`, `qty_paket` | ke `dp_bahan_order`, `dp_bahan` |
| `dp_bahan_stok` | Stok dinamis 1 baris/roll | `bahan_id`, `bahan_order_id`, `kode`, `masuk`, `pakai`, `kondisi`, `status` | ke `dp_bahan`, `dp_bahan_order` |
| `dp_material_stok` | Stok statis 1 baris/jenis | `bahan_jenis_id` (unik), `masuk`, `pakai`, `status` | ke `dp_bahan_jenis` |
| `dp_stok_koreksi` | Koreksi stok generik (polymorphic) | `jenis_stok`, `stok_id`, `qty_sebelum`, `qty_sesudah`, `alasan` | ke `users` |

## 4. Transaksi nota (`dp_`)

| Tabel | Fungsi | Kolom kunci | Relasi |
|---|---|---|---|
| `dp_nota` | Header transaksi = SPK | `no_nota` (unik), `subtotal`, `diskon_persen/nominal`, `total`, `bayar`, `sisa`, `status_nota`, `status_barang` | ke `konsumen`, `users` |
| `dp_nota_isi` | Baris pesanan (harga snapshot) | `produk_id`, `finishing_id`, `kode` (unik), `lebar/panjang/luas`, `qty`, `harga`, `harga_min`, `status_cetak` | ke `dp_nota`, `dp_produk`, `dp_finishing` |
| `dp_nota_bayar` | Pembayaran bebas jumlah | `metode_bayar`, `uang_terima`, `uang_bayar`, `uang_kembali`, `bukti_transfer` | ke `dp_nota`, `users` |

Status ringkas: `status_nota` 0 Belum Bayar/1 Belum Lunas/2 Lunas/3 Batal;
`status_barang` 0 Belum Diambil/1 Sudah/2 Sebagian; `status_cetak`
0 Draft/1 Antrian/2 Pending/3 Proses/4 Selesai/5 Batal.

## 5. Produksi (`dp_`)

| Tabel | Fungsi | Kolom kunci | Relasi |
|---|---|---|---|
| `dp_cetak` | Satu file cetak/pekerjaan | `kode` (unik), `mesin_id`, `bahan_stok_id`, `bahan_sisa_id`, `luas`, `status`, `is_cetak` | ke `mesin`, `dp_bahan_stok`, `dp_bahan_sisa`, `users` |
| `dp_cetak_isi` | Alokasi many-to-many nota_isi ↔ cetak | `cetak_id`, `nota_isi_id` | ke `dp_cetak`, `dp_nota_isi` |
| `dp_bahan_sisa` | Potongan layak pakai (1 per cetak) | `cetak_id` (unik), `bahan_stok_id`, `status` | ke `dp_cetak`, `dp_bahan_stok` |
| `dp_bahan_limbah` | Potongan tidak layak (1 per cetak) | `cetak_id` (unik), `bahan_stok_id`, `keterangan` | ke `dp_cetak`, `dp_bahan_stok`, `users` |

Kaidah: satu baris `dp_cetak` menghasilkan tepat satu `dp_bahan_sisa` **atau**
`dp_bahan_limbah` **atau** tidak ada (dijaga unique `cetak_id`). `is_cetak`
penanda satu arah pemicu trigger.

## 6. Laporan (`dp_`)

| Tabel | Fungsi | Kolom kunci | Relasi |
|---|---|---|---|
| `dp_laporan` | Penutupan kas harian | `tanggal` (unik), `pemasukan`, `pengeluaran`, `pendapatan`, `tunai`, `transfer`, `user_serah/terima/tahu` | ke `users` |
| `dp_laporan_isi` | Rincian pemasukan/pengeluaran | `laporan_id`, `nota_id` (NULL = manual), `nama` (snapshot), `pemasukan`, `pengeluaran` | ke `dp_laporan`, `dp_nota` |
| `dp_laporan_log` | Jejak perubahan laporan | `laporan_id`, `user_id`, `aksi`, `catatan` | ke `dp_laporan`, `users` |

## 7. Trigger (`000010`)

Trigger menjaga perilaku database (ringan & statis): `dp_nota`, `dp_nota_isi`,
`dp_nota_bayar`, `dp_cetak`, `dp_bahan_order_isi`, `dp_laporan`. Logika ada di
`sql/trg_*.sql`; migration hanya `DROP TRIGGER` pada `down()`.

## 8. Catatan migrasi ke Portal MA

- `dp_nota`/`dp_nota_isi` merujuk `dp_produk`, `dp_finishing` (bukan lagi
  `produk`/`finishing` tanpa prefix).
- `mesin` menjadi shared + `divisi`; `dp_cetak.mesin_id` tetap merujuk `mesin`.
- `user_profil` dan `log_email` (baseline `000008`/`000009`) disediakan CORE,
  bukan migration proyek.
- Seluruh FK `ON DELETE RESTRICT` untuk data riwayat; `CASCADE` hanya untuk
  turunan murni (pivot, harga bertingkat).

## 9. Kebutuhan skema target pasca Audit A–H dan Tahap 7 (belum DDL)

| Objek | Review teknis |
|---|---|
| Master | Pertahankan shared/master; periksa status aktif, rumus, ukuran, HPP. |
| dp_nota | Referensi Penawaran opsional, kelebihan bayar, validasi diskon, alasan batal; tanpa Draft. |
| dp_nota_isi | Tema, qty integer, promo, target, finishing custom, HPP snapshot, status barang/qty. |
| dp_nota_bayar | Tanggal, shift, bukti, urutan/status bila perlu; refund terpisah (T7-Q2). |
| dp_nota_refund | Tabel terpisah (T7-Q2); FK nota, tanggal, metode, nominal, petugas, alasan opsional, relasi laporan bila sebelum setor; detail fisik pada Tahap 8. |
| dp_penawaran/isi | Usulan baru, konversi tervalidasi. |
| dp_pengambilan/isi | Usulan riwayat bersama manual/SPB. |
| dp_laporan | Tanggal+shift unik; shift 0 Legacy, 1/2 operasional (T7-Q1), QRIS terpisah, serah terima, selisih, kunci. |
| dp_laporan_isi | Metode dan status snapshot kolom terpisah, keterangan Bayar ke-n; pertahankan qty/satuan/harga/pemasukan/pengeluaran/keterangan; nota_bayar_id nullable dan UNIQUE jika terisi (T7-Q3); wajib secara aturan bisnis untuk penerimaan baru, bukan untuk pengeluaran legacy/refund. |
| dp_laporan_log | Pembukaan ulang laporan. |
| dp_cetak/isi dan stok | Pertahankan konsep, verifikasi relasi; implementasi lengkap lanjutan. |

Nama dan tipe kolom fisik belum ditetapkan. Jangan menghapus kolom legacy atau menganggap perubahan sudah diterapkan. Audit source tahap 7 telah selesai; lihat 04 untuk keterbatasan runtime dan gerbang berikutnya. Adaptasi migration baseline digital-printing; jangan menganggap skema sudah terpasang.


Tahap 8 menetapkan data dictionary, FK/index, strategi alokasi nomor, agregasi/trigger yang versioned, urutan migration dan kontrak transaksi. Tabel refund terpisah tidak berarti modul Admin Keuangan penuh harus dibangun sekarang. Jangan menambah omzet/piutang pada dp_laporan (G12). Master bahan minimum merupakan bagian critical path; stok penuh lanjutan. Rancangan referensi refund ke laporan dan koreksi pembayaran dengan FK RESTRICT harus eksplisit agar tidak ada penghapusan atau pengurangan ganda.
