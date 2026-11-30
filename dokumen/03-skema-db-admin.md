# Skema Database: Admin Keuangan (`adm_*`) — Konsep

> **Status: konsep sementara, dikecualikan dari migration awal.** Admin keuangan melayani **3 divisi
> operasional** (printing, billboard, advertising). Karena lintas divisi, tabel
> keuangan tidak berprefix divisi melainkan `adm_`, dan memakai kolom `divisi`
> untuk memisahkan sumber pemasukan/pengeluaran per divisi.

## 1. Prinsip

- Pemasukan/pengeluaran tiap divisi tetap dicatat di modul divisinya
  (`dp_laporan`, `bb_bayar`, dst); `adm_*` meng agregasi & mencatat kas terpusat.
- Setiap baris keuangan diberi `divisi` (`0` Umum, `1` Printing, `2` Billboard,
  `3` Advertising) agar laporan lintas divisi bisa dipisah.
- Modul pengeluaran khusus ditunda; sementara pengeluaran operasional tampung di
  laporan divisi (K-96).

## 2. Rencana tabel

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
- Hak akses: group `keuangan`/`admin` (lihat `CrbAkses`).
- Rincian field final ditetapkan saat modul ini dikerjakan (urutan: setelah
  billboard).

Keputusan pemilik 30 November 2026: jangan membuat tabel adm_* sampai data dan alur aplikasi Excel VBA khusus Admin Keuangan diaudit dan skema disetujui. dp_nota_refund adalah domain nota Printing, tetap dibuat; refund H11 nantinya dicatat keuangan tanpa mengubah laporan CS yang sudah disetor. Pembukuan keuangan menggunakan laporan/setoran CS sebagai sumber, bukan menggandakan penerimaan.
