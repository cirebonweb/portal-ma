# Skema Database: Billboard (`bb_*`)

> **Status: skema target baseline, disetujui untuk migration awal; belum diterapkan.** Basis: migration `digital-printing`
> `000007_CreateBillboard`. Billboard adalah cabang advertising yang dipisah
> karena alurnya khusus sewa reklame. Semua tabel berprefix `bb_`.

## 1. Relasi umum

```text
bb_jenis ──┐
           ├──< bb >──< bb_sewa ──> konsumen
bb_lahan ──┘      │
                  └──< bb_bayar >── bb_lahan
```

## 2. Tabel

### `bb_jenis` — Jenis billboard
| Kolom | Tipe | Ket. |
|---|---|---|
| `id` | int PK | |
| `nama` | varchar(30) unik | Baliho Frontlight, Backlight, Neon Box |

### `bb_lahan` — Pemilik lahan & biaya sewa lahan
| Kolom | Tipe | Ket. |
|---|---|---|
| `id` | int PK | |
| `biaya` | int | Biaya sewa lahan per periode |
| `periode` | tinyint | Masa sewa (bulan) |
| `tgl_bayar`, `tgl_awal`, `tgl_akhir` | date | Jadwal & bukti bayar lahan |

### `bb` — Data billboard (unit fisik)
| Kolom | Tipe | Ket. |
|---|---|---|
| `id` | int PK | |
| `bb_jenis_id` | FK → `bb_jenis` | RESTRICT |
| `bb_lahan_id` | FK → `bb_lahan` | RESTRICT |
| `kode` | varchar(10) | BL-001, BL-002, … |
| `nama` | varchar(100) | Baliho A. Yani |
| `lebar`, `panjang` | decimal(5,2) | Ukuran |
| `jumlah` | tinyint | Unit pada lokasi sama |
| `alamat`, `kota` | varchar | Lokasi |
| `latitude`, `longitude` | double null | Koordinat |
| `status_sewa` | tinyint | 0 Tersewa, 1 Tersedia |
| `status_aktif` | tinyint | 0 Nonaktif, 1 Aktif |
| `foto` | varchar(255) null | |
| `user_buat`, `user_ubah` | FK → `users` | RESTRICT |

### `bb_sewa` — Sewa billboard oleh konsumen
| Kolom | Tipe | Ket. |
|---|---|---|
| `id` | int PK | |
| `bb_id` | FK → `bb` | RESTRICT |
| `konsumen_id` | FK → `konsumen` null | Penyewa |
| `periode` | tinyint | Masa sewa (bulan) |
| `tgl_bayar`, `tgl_awal`, `tgl_akhir` | date | |
| `status` | tinyint | 0 Aktif, 1 Selesai |

### `bb_bayar` — Pembayaran sewa lahan billboard
| Kolom | Tipe | Ket. |
|---|---|---|
| `id` | int PK | |
| `bb_id` | FK → `bb` | RESTRICT |
| `bb_lahan_id` | FK → `bb_lahan` | RESTRICT |
| `nomor` | varchar(10) null | No. bukti bayar |
| `biaya` | int | Biaya periode |
| `periode` | tinyint | Masa sewa (bulan) |
| `tgl_bayar`, `tgl_awal`, `tgl_akhir` | date | |

## 3. Catatan

- `bb_sewa` memakai `konsumen` bersama (master umum + `divisi`), bukan tabel
  konsumen khusus billboard.
- `bb` adalah "unit" billboard; `bb_sewa` transaksi penyewaan; `bb_bayar`
  pembayaran sewa lahan. Pembayaran sewa billboard ke konsumen direncanakan
  menyusul (lihat dokumen admin/keuangan).
- Status `bb.status_sewa` (0/1) dan `bb.status_aktif` (0/1) memisahkan ketersediaan
  sewa dari keaktifan unit.

Tabel Billboard dibuat pada fase skema awal 9C dari migration 000007, setelah shared master. CRUD Billboard menyusul setelah laporan Printing stabil; tidak ada migration Admin Keuangan pada fase awal.
