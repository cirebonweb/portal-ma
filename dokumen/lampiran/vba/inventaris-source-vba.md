# Inventaris Source VBA — Aplikasi Nota.xlsm

**Ekstraksi**: 2026-12-02  
**Metode**: Excel COM Automation (VBProject) — read-only, macros disabled, no save  
**Workbook**: `dokumen/lampiran/Aplikasi Nota.xlsm`  
**Total Komponen**: 39 (1 ThisWorkbook + 13 Worksheet + 14 UserForm + 11 Standard Module)  
**Total baris tercatat dalam manifest**: 9.085.

**Status menurut manifest**: 28 nonkosong (`Success`), 11 kosong (`Empty`), 0 gagal.

**Arsip terverifikasi**: 26 file source, 9.020 baris fisik; dua modul tidak tersedia dan satu file lebih pendek dari manifest.

---

## Ringkasan Komponen

| No | Nama | Jenis | Baris (manifest) | Status (manifest) | Artefak pada baseline dan lokal |
|----|------|-------|-------|--------|-------------|
| 1 | ThisWorkbook | ThisWorkbook | 47 | Success | `ThisWorkbook/ThisWorkbook.cls` (3 baris fisik) |
| 2 | Sheet1 (Home) | Worksheet | 18 | Success | Tidak tersedia |
| 3 | Sheet2 | Worksheet | 0 | Empty | — |
| 4 | Sheet3 | Worksheet | 0 | Empty | — |
| 5 | Sheet4 | Worksheet | 0 | Empty | — |
| 6 | Sheet5 | Worksheet | 0 | Empty | — |
| 7 | Sheet6 | Worksheet | 0 | Empty | — |
| 8 | Sheet7 | Worksheet | 0 | Empty | — |
| 9 | Sheet8 | Worksheet | 0 | Empty | — |
| 10 | Sheet9 | Worksheet | 0 | Empty | — |
| 11 | Sheet10 | Worksheet | 3 | Success | Tidak tersedia |
| 12 | Sheet11 | Worksheet | 0 | Empty | — |
| 13 | Sheet12 | Worksheet | 0 | Empty | — |
| 14 | Sheet13 | Worksheet | 0 | Empty | — |
| 15 | Module1 | StandardModule | 1.372 | Success | `StandardModules/Module1.bas` |
| 16 | Module2 | StandardModule | 834 | Success | `StandardModules/Module2.bas` |
| 17 | Module3 | StandardModule | 1.059 | Success | `StandardModules/Module3.bas` |
| 18 | Module4 | StandardModule | 288 | Success | `StandardModules/Module4.bas` |
| 19 | Module5 | StandardModule | 47 | Success | `StandardModules/Module5.bas` |
| 20 | Module6 | StandardModule | 92 | Success | `StandardModules/Module6.bas` |
| 21 | Module7 | StandardModule | 46 | Success | `StandardModules/Module7.bas` |
| 22 | Module8 | StandardModule | 37 | Success | `StandardModules/Module8.bas` |
| 23 | ModAnimasi | StandardModule | 161 | Success | `StandardModules/ModAnimasi.bas` |
| 24 | ModFungsi | StandardModule | 183 | Success | `StandardModules/ModFungsi.bas` |
| 25 | WinAPI | StandardModule | 92 | Success | `StandardModules/WinAPI.bas` |
| 26 | UserForm1 (NotaSales) | UserForm | 1.412 | Success | `UserForms/UserForm1.frm` |
| 27 | UserForm2 | UserForm | 77 | Success | `UserForms/UserForm2.frm` |
| 28 | FormFolder | UserForm | 301 | Success | `UserForms/FormFolder.frm` |
| 29 | FormUmum | UserForm | 563 | Success | `UserForms/FormUmum.frm` |
| 30 | FormInputBahan | UserForm | 93 | Success | `UserForms/FormInputBahan.frm` |
| 31 | FormInputKsn | UserForm | 80 | Success | `UserForms/FormInputKsn.frm` |
| 32 | FormInputHarga | UserForm | 82 | Success | `UserForms/FormInputHarga.frm` |
| 33 | FormSatuan | UserForm | 163 | Success | `UserForms/FormSatuan.frm` |
| 34 | FormTransfer | UserForm | 126 | Success | `UserForms/FormTransfer.frm` |
| 35 | CalendarForm | UserForm | 1.709 | Success | `UserForms/CalendarForm.frm` |
| 36 | ProgressBar1 | UserForm | 18 | Success | `UserForms/ProgressBar1.frm` |
| 37 | TampilLoading | UserForm | 78 | Success | `UserForms/TampilLoading.frm` |
| 38 | TampilProgres | UserForm | 42 | Success | `UserForms/TampilProgres.frm` |
| 39 | LaporanInfo | UserForm | 62 | Success | `UserForms/LaporanInfo.frm` |

---

## Detail per Kategori

### Standard Modules (11) — 4.211 baris

| Module | Fungsi Utama | Baris |
|--------|--------------|-------|
| **Module1** | Core Nota: CRUD nota, input isi, pembayaran, status, print, pencarian, nota pindah | 1.372 |
| **Module2** | Core Laporan: CRUD laporan harian, rekap pembayaran, print laporan | 834 |
| **Module3** | Database & Utilitas: koneksi DB (nota, laporan, umum), cek server/update, load bahan/konsumen/harga/tahun, stat nota harian/bulanan, rekap laporan isi, form navigation | 1.059 |
| **Module4** | Test/Development: `SumSubTotal`, `test111`, `Bulan`, `tahun`, `Dynamic_Field_Number`, `gantinama`, `Macro1-3`, `macro2-3` | 288 |
| **Module5** | WinAPI: `SystemButtonSettings` (hide system menu) | 47 |
| **Module6** | Test: `Macro4`, `closing`, `Kode`, `Bulan` | 92 |
| **Module7** | Test: `Macro5`, `sb_Copy_Save_Worksheet_As_Workbook` | 46 |
| **Module8** | Test: `Macro6`, `Macro7` (update link, log file) | 37 |
| **ModAnimasi** | Animasi/Loading: `delay`, `efek_scroll`, `show_loading`, `show_progres`, timer progress bar, `geser_*` (animasi control) | 161 |
| **ModFungsi** | Utilitas: `get_akses` (role-based), `get_profil`, `get_sheet`, `hide_close`, `hide_title`, `terbilang` (angka ke huruf) | 183 |
| **WinAPI** | Deklarasi PtrSafe: `SetTimer`, `KillTimer`, `GetWindowLong`, `SetWindowLong`, `FindWindow`, `DrawMenuBar`, `SetWindowPos`, `PlaySound`, `Sleep` + konstanta `GWL_STYLE`, `WS_CAPTION`, `WS_SYSMENU` | 92 |

### UserForms (14) — 4.806 baris

| UserForm | Deskripsi | Baris |
|----------|-----------|-------|
| **UserForm1** | Form utama Nota Sales / Nota Pindah / Laporan — 3 MultiPage, ListView, input isi nota, pembayaran, barang, pencarian, filter, print | 1.412 |
| **UserForm2** | Form tambahan (legacy/test) — ListView nota data | 77 |
| **FormFolder** | Konfigurasi path database (nota, laporan, umum, transfer, backup, laporan isi) + password | 301 |
| **FormUmum** | Management database umum: Bahan, Konsumen, Harga, Satuan — ListView + CRUD via sub-forms | 563 |
| **FormInputBahan** | Input/Edit bahan (L, P, Harga, Rumus 1/2) | 93 |
| **FormInputKsn** | Input/Edit konsumen (Nama, WA, Kategori, Member) | 80 |
| **FormInputHarga** | Input/Edit harga per konsumen per bahan | 82 |
| **FormSatuan** | CRUD satuan untuk laporan | 163 |
| **FormTransfer** | Upload bukti transfer (drag-drop, preview, simpan ke folder per tahun) | 126 |
| **CalendarForm** | Date picker kustom (Trevor Eyre v1.5.2) — fully featured | 1.709 |
| **ProgressBar1** | Progress bar sederhana (legacy) | 18 |
| **TampilLoading** | Loading modal dengan progress bar otomatis | 78 |
| **TampilProgres** | Progress bar modeless dengan timer (SetTimer/KillTimer) | 42 |
| **LaporanInfo** | Input Diserahkan/Diterima/Diketahui untuk laporan harian | 62 |

### Worksheet Modules (13) — 21 baris dalam manifest

| Sheet | Baris | Catatan |
|-------|-------|---------|
| Sheet1 (Home) | 18 | Source tidak tersedia dalam arsip; isi tidak diverifikasi |
| Sheet10 | 3 | Source tidak tersedia dalam arsip; isi tidak diverifikasi |
| Sheet2–9, 11–13 | 0 | Tercatat kosong dalam manifest |

### ThisWorkbook (1) — 47 baris dalam manifest

File yang tersedia hanya 3 baris fisik; 44 baris selisih belum terjelaskan.

### Rekonsiliasi manifest dan arsip

- `inventory.csv` dan `inventory.json` mencatat 39 komponen dengan nilai yang konsisten. Kolom `Type`/`Subdir` pada manifest historis mengelompokkan semua 14 document modules di bawah `ThisWorkbook`; nilai itu bukan bukti bahwa setiap file ada. Manifest dipertahankan sebagai catatan ekstraksi.
- Subtotal yang benar: 4.211 (11 standard modules) + 4.806 (14 UserForms) + 47 (`ThisWorkbook`) + 21 (13 worksheet modules) = **9.085**. Angka **9.132** menghitung ulang 47 baris `ThisWorkbook`: subtotal 68 sebenarnya gabungan 47 + 21.
- Tree GitHub baseline `ed98e8f` dan working tree lokal sama-sama tidak memuat `Sheet1.cls` atau `Sheet10.cls`, baik di `WorksheetModules/` maupun `ThisWorkbook/`. Arsip memuat 11 `.bas` (4.211), 14 `.frm` (4.806), dan satu `.cls` (3): **26 file / 9.020 baris fisik**, dihitung per baris termasuk baris kosong. Selisih terhadap manifest: **65 baris** (18 + 3 tidak tersedia, 44 selisih `ThisWorkbook`). Jangan menyatakan arsip lengkap tanpa artefak tambahan dari pemilik.

---

## Perbandingan dengan Project Explorer (Screenshot)

| Kategori | Project Explorer | Hasil Ekstraksi | Selisih |
|----------|------------------|-----------------|---------|
| ThisWorkbook | 1 | 1 | ✓ |
| Worksheet Objects | 13 | 13 (2 berisi code, 11 kosong) | ✓ |
| UserForms | 14 | 14 | ✓ |
| Standard Modules | 11 | 11 | ✓ |
| **Total** | **39** | **39** | **✓ Sinkron** |

---

## Catatan Ekstraksi

- **Metode historis yang dilaporkan**: Excel COM via PowerShell, `AutomationSecurity = 3`, workbook read-only, ditutup tanpa simpan. Catatan lama berbeda soal `UpdateLinks`; lihat [audit ekstraksi §1](audit-source-aplikasi-nota-vba.md). Penutupan audit tidak menjalankan Excel COM atau macro.
- **UserForm Resources**: hanya file `.frm` yang tersedia dalam arsip; resource/designer biner tidak diverifikasi.
- **Output**: Folder `dokumen/lampiran/vba/` dengan struktur flat per jenis komponen
- **Inventory**: `dokumen/lampiran/vba/inventory.csv` & `inventory.json` untuk referensi terstruktur