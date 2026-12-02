# Audit Source VBA — Aplikasi Nota.xlsm (Referensi Portal MA Tahap 9I)

**Tanggal Audit**: 2026-12-02  
**Workbook Sumber**: `D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran\Aplikasi Nota.xlsm`  
**Metode Ekstraksi**: Excel COM Automation (VBProject) — read-only, macros disabled, no save  
**SHA256 workbook lokal**: `fb33c7fbee9257abe01839e9a7c032e2af28f13c3c59065f547f2faeb34188e2` (berbeda dari unggahan audit GPT Chat)
**Source VBA**: subfolder `StandardModules/`, `UserForms/`, dan `ThisWorkbook/`; kelengkapan lihat §9.
**Laporan Ini**: `D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran\vba\audit-source-aplikasi-nota-vba.md`  
**Inventaris**: `D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran\vba\inventaris-source-vba.md`  
**Source VBA**: `D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran\vba\source-vba\`

---

## 1. Metode Ekstraksi & Identitas Workbook

### 1.1 Metode Ekstraksi
- **Metode historis yang dilaporkan**: PowerShell dengan `Excel.Application`, `AutomationSecurity = 3` (`msoAutomationSecurityForceDisable`), pembukaan read-only dan penutupan tanpa simpan.
- **Perintah historis belum terverifikasi**: laporan ekstraksi lama mencatat `Workbooks.Open(FileName, UpdateLinks:=3, ReadOnly:=True, ...)`, sedangkan inventaris lama mencatat `UpdateLinks:=0`. Skrip atau log eksekusinya tidak ditemukan; jangan menyimpulkan nilai yang dipakai atau apakah link benar-benar diperbarui.
- **Semantik `Workbooks.Open`**: `UpdateLinks=0` tidak memperbarui referensi eksternal saat dibuka; `UpdateLinks=3` meminta pembaruan. `ReadOnly=True` bukan pengganti `UpdateLinks=0`. Rujukan: [Microsoft Learn — Workbooks.Open](https://learn.microsoft.com/en-us/office/vba/api/excel.workbooks.open#remarks).
- **Perintah yang dijalankan pada penutupan audit**: `Get-FileHash -Algorithm SHA256 -LiteralPath 'dokumen/lampiran/Aplikasi Nota.xlsm'` dari root repo; formula dan metadata diperiksa langsung dari Open XML dengan akses baca. Tidak ada pemanggilan Excel COM, eksekusi macro, atau penyimpanan workbook.

### 1.2 Identitas Workbook
| Properti | Nilai |
|----------|-------|
| Nama File | `Aplikasi Nota.xlsm` |
| Lokasi | `dokumen/lampiran/` |
| Format | Excel Macro-Enabled (.xlsm) |
| SHA256 unggahan GPT Chat (laporan pemilik) | `4218bb0a2c21c4ca9be9a53970a22937c5da0d71ea8b6c0b6d8a534383f596f8` |
| Hasil perbandingan | **Berbeda.** Workbook lokal dan unggahan bukan file identik. Hash saat ekstraksi lama tidak tercatat; asal-usul persis arsip source belum terverifikasi. |
| VBA Project | Unlocked (tidak diproteksi password) |
| Referensi VBA | `ADODB` (Microsoft ActiveX Data Objects), `MSComctlLib` (Microsoft Windows Common Controls 6.0), `MSForms` |

### 1.3 Hasil Ekstraksi Menurut Manifest
- **Total Komponen**: 39 (sinkron dengan Project Explorer screenshot)
- **Berhasil (non-empty)**: 28 komponen
- **Kosong (Empty)**: 11 worksheet modules
- **Gagal**: 0
- **Total manifest**: 9.085 baris. **Arsip tersedia**: 26 file, 9.020 baris fisik (lihat §9).

---

## 2. Daftar Komponen VBA Menurut Manifest

Lihat `inventaris-source-vba.md` untuk tabel lengkap. Ringkasan:

| Kategori | Jumlah | Total Baris |
|----------|--------|-------------|
| Standard Modules | 11 | 4.211 |
| UserForms | 14 | 4.806 |
| ThisWorkbook | 1 | 47 |
| Worksheet Modules | 13 | 21 (2 tercatat berisi code) |
| **Total** | **39** | **9.085** |

Subtotal 68 pada laporan lama mencakup 47 baris `ThisWorkbook` dan 21 baris worksheet. Menambahkan 47 lagi menghasilkan total keliru 9.132.

---

## 3. Inventaris Prosedur & Fungsi Relevan

### 3.1 Module1 (Nota Core) — 1.372 baris

| Prosedur/Fungsi | Baris | Deskripsi |
|-----------------|-------|-----------|
| `NotaDisable` | 7-53 | Nonaktifkan input form nota (locked, backcolor, visibility) |
| `NotaEnable` | 55-111 | Aktifkan input form nota baru/edit |
| `NotaInputEnable` | 113-146 | Aktifkan panel input isi nota (tema, bahan, L, P, qty, harga) |
| `NotaInputDisable` | 148-211 | Nonaktifkan panel input, reset field, update total dari sheet |
| `NotaResetBtn` | 213-247 | Handler tombol Reset/Cancel/Batal — logic state machine |
| `NotaReset` | 249-314 | Bersihkan worksheet Nota & form UserForm1 |
| `NotaStatus` | 316-344 | Hitung status: `Null`/`Belum DP`/`Belum Lunas`/`Lunas`/`Kelebihan` |
| `NotaStatusWarna` | 346-359 | Warna label status berdasarkan nilai |
| `NotaDatabase` | 361-568 | **Load nota dari DB** → isi worksheet `nota_isi` + `nota_data` ke form |
| `NotaKirimWa` | 570-591 | Kirim WA via web.whatsapp.com (copy range, sendkeys) |
| `NotaUpdate` | 593-624 | **Update nota_data** (nama, subtotal, diskon, net, bayar, sisa, status, pembayaran 1&2, barang) |
| `NotaBaru` | 626-784 | **Create/Edit/Simpan/Update nota** — validasi, insert nota_data, insert nota_isi, rekap laporan |
| `NotaCariData` | 786-920 | **Pencarian nota** — filter Tahun, Bulan, Nota, Tanggal, Nama, Status, Barang → ListView |
| `PindahReset1` / `PindahReset2` | 922-1000 | Reset form Nota Pindah (nota 1 & 2) |
| `PindahIsi` | 1002-1086 | **Pindah item antar nota** — validasi sisa, update DB `nota_isi.Nota`, sort sheet |
| `PindahBayar` | 1088-1182 | Kalkulasi pembayaran saat pindah nota (lebihan/kurang) |
| `PindahStatus` | 1184-1204 | Hitung status nota-2 (mirip `NotaStatus`) |
| `PindahView` | 1206-1244 | Refresh view form Nota Pindah |
| `PindahNota` | 1246-1278 | Simpan nota pindah (copy nota-2 → nota-1, update DB) |
| `PrintNotaDB` | 1280-1372 | **Cetak daftar nota** → sheet `Print Nota` → Print Dialog |

### 3.2 Module2 (Laporan Core) — 834 baris

| Prosedur/Fungsi | Baris | Deskripsi |
|-----------------|-------|-----------|
| `LaporanCariData` | 12-98 | **Pencarian laporan harian** — filter Tahun + rentang tanggal → ListView |
| `LaporanDatabase` | 100-154 | Load laporan harian ke sheet `Laporan` (isi + header diserahkan/diterima/diketahui) |
| `LaporanGenerate` | 156-189 | **Generate laporan hari ini** — insert `laporan_data(Tanggal=Today)` |
| `LaporanGetData` | 191-245 | Ambil data laporan (header + isi) untuk tanggal aktif |
| `LaporanInputAdd` | 247-314 | Insert `laporan_isi` → refresh sheet → `LaporanUpdate` → `LaporanCariData` |
| `LaporanInputEdit` | 316-374 | Update `laporan_isi` by ID → refresh |
| `LaporanInputDel` | 376-428 | Delete `laporan_isi` by ID → refresh |
| `LaporanInputDisable/Enable/Reset` | 430-538 | State management form input laporan |
| `LaporanOpsi` | 570-586 | Toggle Pemasukan/Pengeluaran |
| `LaporanRekap1` / `LaporanRekap2` | 588-668 | **Rekap pembayaran nota ke-1/2 ke laporan** — insert `laporan_isi` dengan keterangan bayar |
| `LaporanRekapDel1` / `Del2` | 670-694 | Hapus rekap pembayaran (reset field form) |
| `LaporanUpdate` | 696-731 | **Update `laporan_data`** (pemasukan, pengeluaran, pendapatan, transfer, tunai, diserahkan, diterima, diketahui) |
| `LaporanView` | 733-761 | Sync form ↔ sheet `Laporan` |
| `PrintLaporanDB` | 763-833 | **Cetak daftar laporan** → sheet `Print Laporan` → Print Dialog |

### 3.3 Module3 (Database, Utilitas, Statistik) — 1.059 baris

| Prosedur/Fungsi | Baris | Deskripsi |
|-----------------|-------|-----------|
| `CekServer` | 8-23 | Cek apakah file dijalankan dari server (`\\192.168.88.101`) — log akses, tolak, close |
| `CekUpdate` | 25-60 | Cek versi di `tbl_update` vs `Master!D1` — auto-update dari server |
| `cek_db_nota/laporan/umum` | 62-78 | Function cek file DB exists |
| `db_nota/laporan/umum` | 92-112 | Function return `ADODB.Connection` (DSN=MS Access Database) |
| `GetIpLokal` | 114-129 | WMI query `Win32_NetworkAdapterConfiguration` → IP lokal |
| `dbBahan_Get` | 131-187 | **Load bahan by nama** → Rumus, L, P, Qty, HargaDasar, InputHarga + harga spesifik konsumen (`tbl_harga`) |
| `dbBahan_GetRumus` | 189-223 | Load Rumus & HargaDasar saat edit |
| `dbBahan_Change` | 225-247 | Load harga default bahan (legacy) |
| `dbBahan_Load` | 249-280 | Load daftar bahan ke `UserForm1.InputBahan` combobox |
| `dbKonsumen_Get` | 282-319 | **Load konsumen by nama** → WA, Kategori, Member |
| `dbKonsumen_Load` | 321-352 | Load daftar konsumen ke `UserForm1.NotaNama` combobox |
| `dbTahun_Get` | 354-415 | Load tahun unik dari `nota_data` (legacy, unused) |
| `Update_Link` / `DbUmum_Formula` / `DbUmum_Update` | 417-505 | Sync db_umum.xlsm via link/external reference (legacy, unused) |
| `FormFolder_Buka` / `FormUmum_Buka` / `FormSatuan_Buka` / `FormNota_Buka` | 507-546 | Open forms dengan cek DB |
| `nota_clear` | 548-591 | Bersihkan sheet `Nota` & `Laporan` |
| `FormNota_Tutup` | 593-637 | Cleanup sheets saat tutup form |
| `StatNotaHari` | 663-833 | **Statistik Harian** — generate tanggal per hari dalam bulan, query `nota_data` GROUP BY DAY, hitung Belum DP/Belum Lunas/Hapus, Min/Max/Avg Net_Total, chart `Chart Hari` |
| `StatNotaBulan` | 835-934 | **Statistik Bulanan** — query GROUP BY MONTH, Belum DP/Belum Lunas per bulan, Nota Hapus, chart `Chart Bulan` |
| `RekapLaporanIsi` | 936-1006 | Export `laporan_isi` (Satuan='Nota') per bulan ke file .xlsx baru |
| `IsWorkBookOpen` | 1008-1016 | Function cek workbook terbuka |
| `AfterPrint` | 1018-1026 | Restore UserForm1 & activate sheet setelah print |
| `MenuWarna` | 1028-1058 | Highlight menu aktif (Nota Sales / Nota Pindah / Laporan) |

### 3.4 Module4-8, ModAnimasi, ModFungsi, WinAPI — 853 baris

| Module | Fungsi Kunci |
|--------|--------------|
| **Module4** | Test/debug: `SumSubTotal`, `test111`, `Bulan`, `tahun`, `Dynamic_Field_Number`, `gantinama`, `Macro1-3`, `macro2-3` |
| **Module5** | `SystemButtonSettings` — WinAPI hide system menu (caption) |
| **Module6** | Test: `Macro4`, `closing`, `Kode`, `Bulan` |
| **Module7** | Test: `Macro5`, `sb_Copy_Save_Worksheet_As_Workbook` |
| **Module8** | Test: `Macro6` (auto update link), `Macro7` (log file) |
| **ModAnimasi** | `delay`, `efek_scroll`, `show_loading` (modal), `show_progres` (modeless + timer), `geser_*` (animate control position/size) |
| **ModFungsi** | `get_akses` (role-based), `get_profil`, `get_sheet`, `hide_close`, `hide_title`, `terbilang` (angka→terbilang Rupiah) |
| **WinAPI** | Deklarasi PtrSafe: `SetTimer`, `KillTimer`, `GetWindowLongPtr`, `SetWindowLongPtr`, `FindWindow`, `DrawMenuBar`, `SetWindowPos`, `PlaySound`, `Sleep` + konstanta |

---

## 4. Mapping Worksheet, Prosedur, Tabel & Field

### 4.1 Worksheet Utama (Referensi di VBA)

| Sheet Name | Kode Nama | Digunakan Oleh | Deskripsi |
|------------|-----------|----------------|-----------|
| `Home` | `Sheet1` | `Module3` (ListTahun, ListBulan), `Module1`/`2` (CbTahun, CbBulan) | Dashboard, filter tahun/bulan |
| `Nota` | `AppNota` | `Module1`, `UserForm1` | Worksheet kerja nota — area isi (B9:H18), header (G3:G6), pembayaran (C21:D23, C26:C27), kalkulasi (H20:H24, K1, K4, K5) |
| `Laporan` | `AppLaporan` | `Module2`, `UserForm1` | Worksheet laporan harian — isi (B3:J31), header (G1, C38, E38, H38), ringkasan (D33:D35, H33:H34) |
| `Print Nota` | `PrintNota` | `Module1.PrintNotaDB` | Template cetak database nota |
| `Print Laporan` | `PrintLaporan` | `Module2.PrintLaporanDB` | Template cetak database laporan |
| `Stat Nota` | `StatNota` | `Module3.StatNotaHari/Bulan`, `Module4`, `Module6` | Worksheet statistik — data harian (A3:K33), bulanan (F3:G14, M3:O29), chart `Chart Hari` & `Chart Bulan` |
| `Master` | `AppMaster` | `Module3` (C1:C7 path DB), `FormFolder`, `FormTransfer` | Konfigurasi path database & folder |
| `Rincian Laporan` | `AppLaporan` | `Module3.RekapLaporanIsi`, `Module7` | Temp sheet untuk export rincian laporan |
| `Data` | `Stat` | `Module4.test111` | Legacy/test |
| `Harga` | `AppHarga` | `Module3` (DbUmum_*) | Legacy external link db_umum |
| `Konsumen` | `AppKonsumen` | `Module3` (DbUmum_*) | Legacy external link db_umum |
| `Login` | `Ws` | `ModFungsi.get_akses` | Role-based access (unused?) |
| `Profil` | `Ws` | `ModFungsi.get_profil` | User profile (unused?) |

### 4.2 Mapping Field Worksheet `Nota` (Kunci Print Nota)

| Range | Field Logikal | Sumber | Deskripsi |
|-------|---------------|--------|-----------|
| `G3` | `Nota` (Nomor) | `nota_data.Nota` | Auto-number dari DB |
| `G4` | `Tanggal` | `nota_data.Tanggal` | Date |
| `G5` | `Nama` (Konsumen) | `nota_data.Nama` / `tbl_konsumen.Nama` | |
| `G6` | `Whatsapp` | `nota_data` / `tbl_konsumen.Whatsapp` | Untuk WA Send |
| `B9:H18` | Item Detail (10 baris max) | `nota_isi` | Tema, Bahan, L, P, Qty, Harga, Subtotal |
| `H20` | `SubTotal` | Formula `=SUM(H9:H18)` | |
| `K4` | `DiskonPersen` | `nota_data.Diskon` / UserForm | % |
| `K5` / `H21` | `DiskonRp` | Formula `=H20*K4/100` | |
| `H22` | `NetTotal` | Formula `=H20-H21` | |
| `C21` / `C22` / `C23` | `Tanggal_1`, `Metode_1`, `Jumlah_1` | `nota_data` | Pembayaran ke-1 |
| `D21` / `D22` / `D23` | `Tanggal_2`, `Metode_2`, `Jumlah_2` | `nota_data` | Pembayaran ke-2 |
| `H23` | `Bayar` | Formula `=C23+D23` | Total bayar |
| `H24` | `Sisa` | Formula `=H22-H23` | Sisa tagihan |
| `K1` | `Status` | `nota_data.Status` / VBA computed | `Null`/`Belum DP`/`Belum Lunas`/`Lunas`/`Kelebihan`/`Hapus` |
| `C26` | `Barang` | `nota_data.Barang` | `Belum`/`Sudah` |
| `C27` | `Tgl_Ambil` | `nota_data.Tgl_Ambil` | Date |

### 4.3 Mapping Field Worksheet `Laporan` (Kunci Print Laporan)

| Range | Field Logikal | Sumber | Deskripsi |
|-------|---------------|--------|-----------|
| `G1` | `Tanggal` | `laporan_data.Tanggal` | |
| `B3:J31` | Item Detail (29 baris max) | `laporan_isi` | Nota, Nama, Qty, Satuan, Harga, Pemasukan, Pengeluaran, Keterangan, ID |
| `D33` | `Pemasukan` | Formula `=SUM(G3:G31)` | |
| `D34` | `Pengeluaran` | Formula `=SUM(H3:H31)` | |
| `D35` | `Pendapatan` | Formula `=D33-D34` | |
| `H33` | `Transfer` | Formula `=SUMIF(...)` | dari `laporan_isi` keterangan transfer |
| `H34` | `Tunai` | Formula `=SUMIF(...)` | dari `laporan_isi` keterangan tunai |
| `C38` | `Diserahkan` | `laporan_data.Diserahkan` | |
| `E38` | `Diterima` | `laporan_data.Diterima` | |
| `H38` | `Diketahui` | `laporan_data.Diketahui` | |

### 4.4 Tabel Database (MS Access .mde/.accdb via ODBC)

| Tabel | Database | Field Utama | Digunakan Oleh |
|-------|----------|-------------|----------------|
| `nota_data` | `db_nota` (Master!C1) | `Nota` (PK), `Tanggal`, `Nama`, `SubTotal`, `Diskon`, `Net_Total`, `Bayar`, `Sisa`, `Status`, `Tanggal_1`, `Metode_1`, `Jumlah_1`, `Tanggal_2`, `Metode_2`, `Jumlah_2`, `Barang`, `Tgl_Ambil` | `Module1`, `Module3` |
| `nota_isi` | `db_nota` | `Nota` (FK), `Tema`, `Bahan`, `L`, `P`, `Qty`, `Harga`, `Subtotal` | `Module1`, `UserForm1` |
| `laporan_data` | `db_laporan` (Master!C2) | `Tanggal` (PK), `Pemasukan`, `Pengeluaran`, `Pendapatan`, `Transfer`, `Tunai`, `Diserahkan`, `Diterima`, `Diketahui` | `Module2`, `Module3` |
| `laporan_isi` | `db_laporan` | `id` (PK), `Tanggal`, `Nota`, `Nama`, `Qty`, `Satuan`, `Harga`, `Pemasukan`, `Pengeluaran`, `Keterangan` | `Module2`, `Module3` |
| `tbl_bahan` | `db_umum` (Master!C3) | `ID` (PK), `Bahan`, `L`, `P`, `Harga`, `Rumus` (1=LxP, 2=Qty) | `Module3`, `FormUmum`, `FormInputBahan` |
| `tbl_konsumen` | `db_umum` | `ID` (PK), `Nama`, `Whatsapp`, `Kategori` (Corporate/Retail), `Member` | `Module3`, `FormUmum`, `FormInputKsn` |
| `tbl_harga` | `db_umum` | `ID` (PK), `ID_Nama` (FK), `ID_Bahan` (FK), `Harga` | `Module3`, `FormUmum`, `FormInputHarga` |
| `tbl_satuan` | `db_umum` | `ID` (PK), `Nama` | `Module2`, `FormSatuan` |
| `tbl_update` | `db_umum` | `Versi` | `Module3.CekUpdate` |

---

## 5. Analisis Mendalam per Kelompok Fitur

### 5.1 Print Nota (`Module1.PrintNotaDB`, `UserForm1.BtnNotaPrint_Click`, `UserForm1.BtnDataPrint_Click`)

#### 5.1.1 Prosedur Pengisian Worksheet `Print Nota`
- **Source**: `Module1.PrintNotaDB` (line 1280-1372)
- **Flow**:
  1. Validasi DB & ListView tidak kosong
  2. Bangun SQL query mirip `NotaCariData` (filter Tahun + CbFilter + TxtCariData)
  3. `SELECT Nota,Tanggal,Nama,Subtotal,Diskon,Net_Total,Bayar,Sisa,Status FROM nota_data WHERE ...`
  4. `CopyFromRecordset` ke `PrintNota.Range("A2")`
  5. Format kolom B sebagai `dd mmm yyyy`
  6. Setup `PageSetup`: PrintArea dinamis, `FitToPagesWide=1`, Footer (user, komputer, DB path, page numbers)
  7. `Application.Dialogs(xlDialogPrint).Show` → Print Preview/Dialog

#### 5.1.2 Mapping Field Database ke Sel (Print Nota)
| Kolom Print | Field DB | Format |
|-------------|----------|--------|
| A | `Nota` | Number |
| B | `Tanggal` | `dd mmm yyyy` |
| C | `Nama` | Text |
| D | `Subtotal` | `#,##0` |
| E | `Diskon` | `#,##0` |
| F | `Net_Total` | `#,##0` |
| G | `Bayar` | `#,##0` |
| H | `Sisa` | `#,##0` |
| I | `Status` | Text |

#### 5.1.3 Identitas Perusahaan & Konsumen
- **Perusahaan**: Tidak ada di DB — diambil dari `Environ("COMPUTERNAME")` & `ThisWorkbook.Sheets("Master").Range("C1")` (path DB) di footer
- **Konsumen**: Per row dari `nota_data.Nama`

#### 5.1.4 Rincian Item, Ukuran, Qty, Harga, Jumlah
- **Tidak tercetak di Print Nota DB** — ini hanya ringkasan header nota
- **Invoice individual**: `UserForm1.BtnNotaPrint_Click` mengaktifkan sheet `Nota` (termasuk detail item), lalu memanggil `PrintPreviewAndPrint`. Ini bukan sheet `Print Nota`, yang hanya memuat daftar header dari hasil query.

#### 5.1.5 Diskon & Net Total
- `Diskon` = `nota_data.Diskon` (persen, disimpan di `K4`)
- `Net_Total` = `nota_data.Net_Total` (sudah dihitung: `SubTotal - DiskonRp`)

#### 5.1.6 Data Pembayaran & Sisa Tagihan
- `Bayar` = `nota_data.Bayar` (total Jumlah_1 + Jumlah_2)
- `Sisa` = `nota_data.Sisa` (Net_Total - Bayar)

#### 5.1.7 Print Area, Ukuran Kertas, Orientasi, Margin
- `PrintArea` = dinamis `A1:I{lastRow}`
- `FitToPagesWide = 1`, `FitToPagesTall = False` (auto height)
- Orientasi/Margin: default sheet `Print Nota` (tidak di-set via VBA)

#### 5.1.8 Print Preview & Pemilihan Printer
- `Application.Dialogs(xlDialogPrint).Show` → dialog print native Excel (preview + printer selection)
- `UserForm1.BtnNotaPrint_Click` → `ExecuteMso("PrintPreviewAndPrint")` pada sheet `Nota` (per-nota)

#### 5.1.9 Kondisi Cetak Ulang
- Tidak ada flag "sudah dicetak" di DB
- Bisa dicetak kapan saja via `PrintNotaDB` (database) atau `BtnNotaPrint` (per-nota)

#### 5.1.10 Pengaturan Cetak Dinamis oleh VBA
- `PrintArea` diset dinamis berdasarkan row count recordset
- Footer dinamis: user, timestamp, DB path, page numbers
- `Application.PrintCommunication = False/True` untuk batch PageSetup

---

### 5.2 Print Laporan (`Module2.PrintLaporanDB`, `UserForm1.BtnRptPrint_Click`, `UserForm1.BtnDataPrint_Click`)

#### 5.2.1 Prosedur Pengisian Worksheet `Print Laporan`
- **Source**: `Module2.PrintLaporanDB` (line 763-833)
- **Flow**: Mirip `PrintNotaDB` — query `laporan_data` filter Tahun + rentang tanggal → `CopyFromRecordset` ke `PrintLaporan` → PageSetup dinamis → Print Dialog

#### 5.2.2 Mapping Field Database ke Sel (Print Laporan)
| Kolom Print | Field DB | Format |
|-------------|----------|--------|
| A | `Tanggal` | `dd mmm yyyy` |
| B | `Pemasukan` | `#,##0` |
| C | `Pengeluaran` | `#,##0` |
| D | `Pendapatan` | `#,##0` |
| E | `Transfer` | `#,##0` |
| F | `Tunai` | `#,##0` |
| G | `Diserahkan` | Text |
| H | `Diterima` | Text |
| I | `Diketahui` | Text |

#### 5.2.3 Detail & Rekap Laporan
- **PrintLaporanDB**: Ringkasan harian (satu row per tanggal)
- **Laporan individual**: `UserForm1.BtnRptPrint_Click` mengaktifkan sheet `Laporan`, dengan rincian (B3:J31), ringkasan dan pengesahan. Ini bukan daftar rekap periode di `Print Laporan`. `UserForm1.BtnDataPrint_Click` memilih `PrintNotaDB` atau `PrintLaporanDB` berdasarkan tab daftar aktif.

#### 5.2.4 Periode & Filter
- Filter: `CbTahun` + `TxtCariData` (tgl awal) + `TxtCariData2` (tgl akhir)
- Query: `WHERE YEAR(Tanggal) = '...' AND Tanggal BETWEEN #...# AND #...#`

#### 5.2.5 Tunai, Transfer, Pemasukan, Pengeluaran, Pendapatan
- **Pemasukan/Pengeluaran/Pendapatan**: Agregat harian dari `laporan_isi` (via `LaporanUpdate`)
- **Transfer/Tunai**: Pisah berdasarkan keterangan di `laporan_isi` (contains "Transfer" vs "Tunai")
- `LaporanRekap1/2`: Insert pembayaran nota ke `laporan_isi` dengan keterangan `"Metode - Status - Bayar ke-N"`

#### 5.2.6 Data Penyerahan & Penerimaan Laporan
- `Diserahkan`, `Diterima`, `Diketahui` — input manual via `LaporanInfo` form → simpan ke `laporan_data`

#### 5.2.7 Print Area & Pengaturan Halaman
- Sama dengan Print Nota: `FitToPagesWide=1`, footer dinamis, PrintArea otomatis

#### 5.2.8 Perbedaan Cetak Laporan Harian vs Rekap Periode
| Aspek | Cetak Harian (PrintLaporanDB) | Cetak Rekap Periode (Belum Ada) |
|-------|-------------------------------|--------------------------------|
| Source | `laporan_data` (1 row/tanggal) | Perlu query GROUP BY periode |
| Detail Item | Tidak | Perlu join `laporan_isi` |
| Filter | Rentang tanggal | Rentang tanggal + grouping |
| Implementasi | `Module2.PrintLaporanDB` ✅ | **Belum ada** (hanya `RekapLaporanIsi` export .xlsx) |

---

### 5.3 Stat Nota — Inventaris Indikator (`Module3.StatNotaHari`, `Module3.StatNotaBulan`)

#### 5.3.1 Statistik Harian (`StatNotaHari`, line 663-833)

| Indikator | Definisi (Source) | Formula/VBA | Query SQL | Tabel/Field | Periode/Filter | Pengecualian | Nota Lunas vs Belum | Pembayaran Bertahap | Grafik |
|-----------|-------------------|-------------|-----------|-------------|----------------|--------------|---------------------|---------------------|--------|
| **Penjualan Harian** | Net_Total per hari | `CopyFromRecordset` rs(MAX(Tanggal), SUM(Net_Total), COUNT(Nota)) GROUP BY DAY(Tanggal) | `SELECT MAX(Tanggal) AS tgl, SUM(Net_Total), COUNT(Nota) FROM nota_data WHERE Tanggal BETWEEN #tgl1# AND #tgl2# GROUP BY DAY(Tanggal)` | `nota_data.Tanggal`, `Net_Total`, `Nota` | 1 bulan (CbTahun + CbBulan) | — | Semua status | — | Chart `Chart Hari` (Series: Net_Total, Count) |
| **Belum DP — Total & Jumlah Nota** | `SUM(Sisa)`, `COUNT(Status)` WHERE `Status='Belum DP'` | `Range("B38")=Total`, `Range("C38")=Count` | `SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota FROM nota_data WHERE Status='Belum DP' AND YEAR(Tanggal)='...' AND MONTH(Tanggal)='...'` | `nota_data.Sisa`, `Status`, `Tanggal` | Bulan aktif | Status ≠ 'Belum DP' | Hanya `Belum DP` | — | Area B38:C38 |
| **Belum Lunas — Total & Jumlah Nota** | `SUM(Sisa)`, `COUNT(Status)` WHERE `Status='Belum Lunas'` | `Range("B39")=Total`, `Range("C39")=Count` | `SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota FROM nota_data WHERE Status='Belum Lunas' AND YEAR(Tanggal)='...' AND MONTH(Tanggal)='...'` | `nota_data.Sisa`, `Status`, `Tanggal` | Bulan aktif | Status ≠ 'Belum Lunas' | Hanya `Belum Lunas` | — | Area B39:C39 |
| **Nota Hapus — Jumlah** | `COUNT(Status)` WHERE `Status='Hapus'` | `Range("C40")=Count` | `SELECT COUNT(Status) AS Nota FROM nota_data WHERE Status='Hapus' AND YEAR(Tanggal)='...' AND MONTH(Tanggal)='...'` | `nota_data.Status`, `Tanggal` | Bulan aktif | — | — | — | Area C40 |
| **Min/Max/Avg Net_Total per Nota** | `MIN/MAX/ROUND(AVG(Net_Total),0)` | `Range("B51")=Rendah`, `B52=Tinggi`, `B53=Rata` | `SELECT MIN(Net_Total) AS Rendah, MAX(Net_Total) AS Tinggi, ROUND(AVG(Net_Total),0) AS Rata FROM nota_data WHERE YEAR(Tanggal)='...' AND MONTH(Tanggal)='...'` | `nota_data.Net_Total`, `Tanggal` | Bulan aktif | — | Semua status | — | Area B51:B53 |
| **Tanggal kalender ke-29–31** | `SUMIFS` nominal/jumlah untuk masing-masing tanggal `A31:A33` | `B31:C33`, bukan akumulasi | — | `I3:K33` | Bulan aktif | Tanggal valid tanpa record menghasilkan nol; jika `A` kosong, sel `B:C` dikosongkan setelah query berhasil | — | — | Area B31:C33 |

#### 5.3.2 Statistik Bulanan (`StatNotaBulan`, line 835-934)

| Indikator | Definisi | Formula/VBA | Query SQL | Tabel/Field | Periode/Filter | Pengecualian | Grafik |
|-----------|----------|-------------|-----------|-------------|----------------|--------------|--------|
| **Penjualan per Bulan** | `SUM(Net_Total)`, `COUNT(Nota)` GROUP BY Month | `CopyFromRecordset` ke `F3:G14` | `SELECT SUM(Net_Total), COUNT(Nota) FROM nota_data WHERE YEAR(Tanggal)=... GROUP BY Month(Tanggal)` | `nota_data.Net_Total`, `Nota`, `Tanggal` | 1 tahun (CbTahun) | — | Chart `Chart Bulan` |
| **Belum DP per Bulan** | `Month(Tanggal)`, `SUM(Net_Total)`, `COUNT(Nota)` WHERE `Status='Belum DP'` | `CopyFromRecordset` ke `M3:O14` | `SELECT Month(Tanggal), SUM(Net_Total), COUNT(Nota) FROM nota_data WHERE YEAR(Tanggal)='...' AND Status='Belum DP' GROUP BY Month(Tanggal)` | `nota_data.Net_Total`, `Nota`, `Tanggal`, `Status` | 1 tahun | Status ≠ 'Belum DP' | Area M3:O14 |
| **Belum Lunas per Bulan** | Sama di atas, `Status='Belum Lunas'` | `CopyFromRecordset` ke `M18:O29` | `SELECT Month(Tanggal), SUM(Net_Total), COUNT(Nota) FROM nota_data WHERE YEAR(Tanggal)='...' AND Status='Belum Lunas' GROUP BY Month(Tanggal)` | `nota_data.Net_Total`, `Nota`, `Tanggal`, `Status` | 1 tahun | Status ≠ 'Belum Lunas' | Area M18:O29 |
| **Nota Hapus per Tahun** | `COUNT(Status)` WHERE `Status='Hapus'` | `Range("G49")=Count` | `SELECT COUNT(Status) AS Nota FROM nota_data WHERE Status='Hapus' AND YEAR(Tanggal)='...'` | `nota_data.Status`, `Tanggal` | 1 tahun | — | Cell G49 |

#### 5.3.3 Perlakuan Khusus
- **Lunas adalah residual worksheet**, bukan query `WHERE Status='Lunas'`. Ringkasan bulan pada statistik harian: `B41=B37-B38-B39-B40`, `C41=C37-C38-C39-C40`; `B40` nol, `C40` hitung Hapus. Karena `B38:B39` memakai `SUM(Sisa)`, residual dapat memuat bagian yang sudah dibayar dari nota belum lunas. Ringkasan tahun: `F50=F46-F47-F48-F49` dan `G50=G46-G47-G48-G49`, dengan bucket nominal `SUM(Net_Total)` (bukan `SUM(Sisa)`), `F49` nol dan `G49` hitung Hapus. Total penjualan pada kedua query utama tidak mengecualikan status.
- **Hari kosong**: hasil query di `I3:K33` hanya berisi hari yang mempunyai record; `SUMIFS` untuk tanggal valid tanpa record menghasilkan nol. Statistik ekstrem/rata-rata `B45:B47` membaca `J3:J33`, sehingga hari tanpa record tidak ikut, sedangkan nilai numerik nol dapat ikut. Jika satu bulan tidak menghasilkan record (`I3` kosong), VBA berhenti setelah reset awal; formula akhir bulan belum dipasang ulang. Tanggal ekstrem berbasis `SUMIFS` dapat menjumlahkan tanggal bila nilainya seri.
- **Bulan kosong dan pergeseran posisi**: `F3:F14` direset kosong, `G3:G14` ke nol. Query tahunan utama tidak mengeluarkan nomor bulan dan tidak memiliki `ORDER BY` eksplisit; `CopyFromRecordset` menulis rapat mulai `F3`. Bulan hilang tidak disisipkan sehingga hasil dapat bergeser dari label kalender, bahkan bila urutannya kebetulan benar. Bucket status membawa `Month(Tanggal)` dan formula `SUMIFS` mencocokkannya dengan nomor bulan. `MIN/MAX/AVERAGE(F3:F14)` mengabaikan sel kosong, bukan menganggapnya nol. VBA keluar bila `F3` kosong.
- **Nota Belum DP vs Belum Lunas**: Dua bucket terpisah — `Belum DP` = belum ada pembayaran sama sekali (`Bayar=0`), `Belum Lunas` = ada DP tapi belum lunas (`Bayar>0` AND `Sisa>0`)
- **Pembayaran bertahap**: Tidak langsung mengubah `Net_Total`; dapat mengubah `Status` dan `Sisa` yang dibaca saat query berjalan. Statistik penjualan legacy ini bukan laporan kas atau snapshot status akhir periode.
- **Transaksi Historis**: Termasuk selama `YEAR(Tanggal)` match filter tahun
- **Grafik**: `Chart Hari` (Sheet1.Shapes) & `Chart Bulan` — title dinamis, data dari `StatNota` ranges

#### 5.3.4 Formula Worksheet `Stat Nota` (Pendukung VBA)
| Range | Formula | Sumber |
|-------|---------|--------|
| `A3` | `=tgl1` (tanggal 1 bulan) | VBA `StatNotaHari` |
| `A4:A33` | Tanggal sebelumnya + 1, hanya sampai akhir bulan; sisa baris kosong | Nilai ditulis oleh loop VBA |
| `I3:K33` | Data harian dari DB (CopyFromRecordset) | VBA `StatNotaHari` |
| `B31` | `=SUMIFS(J3:J33,I3:I33,">="&A31,I3:I33,"<="&A31)` | VBA set formula |
| `C31` | `=SUMIFS(K3:K33,I3:I33,">="&A31,I3:I33,"<="&A31)` | VBA set formula |
| `B38` | `=Total Belum DP` (value dari VBA) | VBA `StatNotaHari` |
| `B51:B53` | Min/Max/Avg Net_Total (value dari VBA) | VBA `StatNotaHari` |

---

### 5.4 Pencarian & Pengelolaan Data

#### 5.4.1 Pencarian Nota (`Module1.NotaCariData`, `UserForm1.BtnDataCari_Click`)

| Fitur | Implementasi |
|-------|--------------|
| **Filter Tahun** | `CbTahun` (ComboBox) → `WHERE YEAR(Tanggal) = '...'` |
| **Filter Bulan** | `CbBulan` (ComboBox) → hanya untuk filter Tanggal (set `TxtCariData`/`TxtCariData2` ke first/last day of month) |
| **Filter Tanggal** | `CbFilter="Tanggal"` → `TxtCariData` (tgl awal) + `TxtCariData2` (tgl akhir) → `BETWEEN #...# AND #...#` |
| **Filter Nama** | `CbFilter="Nama"` → `TxtCariData` → `LIKE '%...%'` |
| **Filter Nota** | `CbFilter="Nota"` → `TxtCariData` → `= ...` (exact match) |
| **Filter Status** | `CbFilter="Status"` → `TxtCariData` dropdown (`Belum All`/`Belum DP`/`Belum Lunas`/`Lunas`/`Hapus`) → `= '...'` atau `LIKE 'Belum%'` |
| **Filter Barang** | `CbFilter="Barang"` → `TxtCariData` dropdown (`Belum`/`Sudah`) → `= '...'` |
| **Sorting** | Default ORDER BY `Tanggal` DESC (karena ListView append rs.MoveNext) — tidak ada sort column click handler |
| **Refresh** | `BtnDataReset_Click` → `resetTahun` + `NotaCariData`/`LaporanCariData` |
| **Ekspor Data** | `PrintNotaDB` (cetak ke PDF/printer), `RekapLaporanIsi` (export .xlsx) — **tidak ada export CSV/Excel langsung dari ListView** |

#### 5.4.2 Pencarian Laporan (`Module2.LaporanCariData`)
- Filter: `CbTahun` + `TxtCariData`/`TxtCariData2` (rentang tanggal) → `BETWEEN #...# AND #...#`
- Kolom ListView: Tanggal, Pemasukan, Pengeluaran, Pendapatan, Transfer, Tunai, Diserahkan, Diterima, Diketahui
- Warna merah (`&HD0&`) jika `Pendapatan < 0`

#### 5.4.3 Pencarian Konsumen & Bahan
- **Konsumen**: `Module3.dbKonsumen_Load` → load all ke `UserForm1.NotaNama` combobox; `dbKonsumen_Get` → lookup by nama (WA, Kategori, Member)
- **Bahan**: `Module3.dbBahan_Load` → load all ke `UserForm1.InputBahan` combobox; `dbBahan_Get` → lookup by nama (L, P, Harga, Rumus) + harga spesifik konsumen via `tbl_harga` (ID_Nama + ID_Bahan)

---

### 5.5 Fungsi Operasional Tambahan

| Fungsi | Lokasi | Deskripsi |
|--------|--------|-----------|
| **WhatsApp Send** | `Module1.NotaKirimWa` (570-591) | Copy range `A1:H24` → buka `web.whatsapp.com/send?phone=...&text=...` → `SendKeys("^v")` + `SendKeys("{ENTER}")` |
| **Backup Database** | `UserForm1.BtnDataBackup_Click` (881-883) | **Belum diimplementasikan** — `MsgBox "Belum dibuat atau sedang dibuat."` |
| **Nota Get Konsumen** | `Module3.dbKonsumen_Get` (282-319) | Lookup `tbl_konsumen` by `Nama` → isi WA, Kategori, Member |
| **Nota Get Bahan** | `Module3.dbBahan_Get` (131-187) | Lookup `tbl_bahan` by `Bahan` → isi L, P, Harga, Rumus; cek `tbl_harga` untuk harga konsumen-spesifik |
| **Generate Laporan** | `Module2.LaporanGenerate` (156-189) | Insert `laporan_data(Tanggal=Today)` → clear sheet `Laporan` → `LaporanCariData` |
| **LaporanInfo** | `UserForms/LaporanInfo.frm` | Form input `Diserahkan`, `Diterima`, `Diketahui` → simpan ke `laporan_data` & `LaporanView` |
| **Data Umum** | `FormUmum` + sub-forms | CRUD `tbl_bahan`, `tbl_konsumen`, `tbl_harga`, `tbl_satuan` |
| **Kategori Konsumen** | `tbl_konsumen.Kategori` | `Corporate` / `Retail` — digunakan di `dbKonsumen_Get` & `FormInputKsn` |
| **Member/Non-Member** | `tbl_konsumen.Member` | Text field — `Member` / `Non Member` / `Null` → default `Non Member` |
| **Pengambilan Barang** | `UserForm1.NotaBarangStatus`/`NotaBarangTgl` | `Belum`/`Sudah` + tanggal → simpan ke `nota_data.Barang`, `Tgl_Ambil` |
| **Nota Pindah** | `Module1.PindahIsi`, `PindahBayar`, `PindahNota`, `PindahStatus`, `PindahView`, `PindahReset1/2` | **Fitur tidak dipakai** (konfirmasi pemilik) — pindah item & pembayaran antar 2 nota |
| **Stok** | — | **Belum berfungsi** (konfirmasi pemilik) — tidak ada tabel stok, tidak ada logic |
| **Cek Update Aplikasi** | `Module3.CekServer`, `CekUpdate` | Cek file di server `\\192.168.88.101` → auto-download & replace → restart |
| **Log Akses** | `Module3.CekServer`, `Module8.Macro7` | Tulis ke `\\192.168.88.101\Database\Printing\log.txt` / `D:\App Nota\log.txt` |
| **Terbilang (Angka ke Huruf)** | `ModFungsi.terbilang` | Recursive function → Indonesian rupiah text (Nol, Satu, ..., Triliun) |

---

### 5.6 Database MDE — Koneksi, Tabel, Field, Query SQL

#### 5.6.1 Koneksi (3 Database File via ODBC DSN-less)

| Logical Name | Path (Master Sheet) | Connection String (VBA) |
|--------------|---------------------|-------------------------|
| `db_nota` | `Sheets("Master").Range("C1")` | `Provider=MSDASQL.1;DSN=MS Access Database;DBQ=<path>;HDR=yes` |
| `db_laporan` | `Sheets("Master").Range("C2")` | `Provider=MSDASQL.1;DSN=MS Access Database;DBQ=<path>;HDR=yes` |
| `db_umum` | `Sheets("Master").Range("C3")` | `Provider=MSDASQL.1;DSN=MS Access Database;DBQ=<path>;HDR=yes` |

- **Provider**: `MSDASQL` (ODBC bridge ke Access)
- **CursorLocation**: `adUseClient` (client-side cursor, diset per Recordset)
- **LockType**: `adLockReadOnly` (select), `adLockOptimistic` (update laporan_data), `adLockReadOnly` mostly
- **CursorType**: `adOpenStatic` (select), `adOpenDynamic` (some)

#### 5.6.2 Tabel & Field (Ringkasan — detail di Section 4.4)

| Tabel | Database | PK | Field Utama |
|-------|----------|----|-------------|
| `nota_data` | `db_nota` | `Nota` (AutoNumber) | `Tanggal`, `Nama`, `SubTotal`, `Diskon`, `Net_Total`, `Bayar`, `Sisa`, `Status`, `Tanggal_1`, `Metode_1`, `Jumlah_1`, `Tanggal_2`, `Metode_2`, `Jumlah_2`, `Barang`, `Tgl_Ambil` |
| `nota_isi` | `db_nota` | Tidak tercantum di [`db_nota-struktur.txt`](../db_nota-struktur.txt); indeks `Nota` nonunik, `pk=False` | `Nota`, `Tema`, `Bahan`, `L`, `P`, `Qty`, `Harga`, `Subtotal` |
| `laporan_data` | `db_laporan` | `Tanggal` (Date, PK) | `Pemasukan`, `Pengeluaran`, `Pendapatan`, `Transfer`, `Tunai`, `Diserahkan`, `Diterima`, `Diketahui` |
| `laporan_isi` | `db_laporan` | `id` (AutoNumber) | `Tanggal`, `Nota`, `Nama`, `Qty`, `Satuan`, `Harga`, `Pemasukan`, `Pengeluaran`, `Keterangan` |
| `tbl_bahan` | `db_umum` | `ID` | `Bahan`, `L`, `P`, `Harga`, `Rumus` (1=LxP, 2=Qty) |
| `tbl_konsumen` | `db_umum` | `ID` | `Nama`, `Whatsapp`, `Kategori` (Corporate/Retail), `Member` |
| `tbl_harga` | `db_umum` | `ID` | `ID_Nama`, `ID_Bahan`, `Harga` |
| `tbl_satuan` | `db_umum` | `ID` | `Nama` |
| `tbl_update` | `db_umum` | — | `Versi` |

#### 5.6.3 Query SQL Kunci (Sudah Dibersihkan)

**Nota Core:**
```sql
-- NotaCariData (Module1:843)
SELECT * FROM nota_data 
WHERE YEAR(Tanggal) = '2025' AND Nama LIKE '%search%'  -- dynamic filter
```

```sql
-- NotaDatabase load isi (Module1:408)
SELECT Tema, Bahan, L, P, Qty, Harga, Subtotal 
FROM nota_isi WHERE Nota = 1234
```

```sql
-- NotaDatabase load header (Module1:433)
SELECT * FROM nota_data WHERE Nota = 1234
```

```sql
-- NotaUpdate (Module1:598-609)
UPDATE nota_data SET 
  Nama='...', Subtotal=..., Diskon=..., Net_Total=..., Bayar=..., Sisa=..., Status='...',
  Tanggal_1=#...#, Metode_1='...', Jumlah_1=..., Tanggal_2=#...#, Metode_2='...', Jumlah_2=...,
  Barang='...', Tgl_Ambil=#...#
WHERE Nota=1234
```

```sql
-- NotaBaru insert (Module1:641)
INSERT INTO nota_data (Nama) VALUES ('Nama Konsumen')
```

```sql
-- NotaBaru insert isi (Module1:326-329)
INSERT INTO nota_isi (Nota,Tema,Bahan,L,P,Qty,Harga,Subtotal) 
VALUES (1234,'Spanduk','Bahan',1.5,2.0,1,50000,75000)
```

```sql
-- PrintNotaDB (Module1:1312-1313)
SELECT Nota,Tanggal,Nama,Subtotal,Diskon,Net_Total,Bayar,Sisa,Status 
FROM nota_data WHERE YEAR(Tanggal)='2025' AND <filter>
```

**Laporan Core:**
```sql
-- LaporanCariData (Module2:44-46)
SELECT * FROM laporan_data 
WHERE YEAR(Tanggal) = '2025' AND Tanggal BETWEEN #1/1/2025# AND #1/31/2025#
```

```sql
-- LaporanDatabase load isi (Module2:118-119)
SELECT Nota,Nama,Qty,Satuan,Harga,Pemasukan,Pengeluaran,Keterangan,id 
FROM laporan_isi WHERE Tanggal = #1/15/2025#
```

```sql
-- LaporanRekap1 insert (Module2:596-598)
INSERT INTO laporan_isi (Tanggal,Nota,Nama,Harga,Pemasukan,Keterangan) 
VALUES (#1/15/2025#, 1234, 'Nama', 500000, 500000, 'Transfer - Lunas - Bayar ke-1')
```

```sql
-- LaporanUpdate (Module2:707-716)
UPDATE laporan_data SET 
  Pemasukan=..., Pengeluaran=..., Pendapatan=..., Transfer=..., Tunai=...,
  Diserahkan='...', Diterima='...', Diketahui='...'
WHERE Tanggal = #1/15/2025#
```

```sql
-- PrintLaporanDB (Module2:773-774)
SELECT * FROM laporan_data 
WHERE YEAR(Tanggal) = '2025' AND Tanggal BETWEEN #...# AND #...#
```

**Statistik:**
```sql
-- StatNotaHari harian (Module3:731-733)
SELECT MAX(Tanggal) AS tgl, SUM(Net_Total), COUNT(Nota) 
FROM nota_data 
WHERE Tanggal BETWEEN #1/1/2025# AND #1/31/2025# 
GROUP BY DAY(Tanggal)
```

```sql
-- StatNotaHari Belum DP (Module3:752-753)
SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota 
FROM nota_data 
WHERE Status = 'Belum DP' AND YEAR(Tanggal)='2025' AND MONTH(Tanggal)='1'
```

```sql
-- StatNotaBulan bulanan (Module3:862-864)
SELECT SUM(Net_Total), COUNT(Nota) 
FROM nota_data 
WHERE YEAR(Tanggal) = 2025 
GROUP BY Month(Tanggal)
```

**Umum:**
```sql
-- dbBahan_Get (Module3:142)
SELECT L, P, Harga, Rumus FROM tbl_bahan WHERE Bahan = 'Spanduk'
```

```sql
-- dbBahan_Get harga konsumen (Module3:170)
SELECT Harga FROM tbl_harga WHERE ID_Nama = 5 AND ID_Bahan = 3
```

```sql
-- dbKonsumen_Get (Module3:293)
SELECT Whatsapp, Kategori, Member FROM tbl_konsumen WHERE Nama = 'PT ABC'
```

```sql
-- dbKonsumen_Load (Module3:329)
SELECT Nama FROM tbl_konsumen
```

```sql
-- dbBahan_Load (Module3:257)
SELECT Bahan FROM tbl_bahan
```

#### 5.6.4 Perbandingan dengan Dokumentasi `dokumen/lampiran/`
- Dokumentasi lampiran berisi struktur tabel & relasi — **sesuai** dengan findings VBA
- **Penggunaan field dalam VBA** (field nota untuk pembayaran dan pengambilan sudah tercatat di [`db_nota-struktur.txt`](../db_nota-struktur.txt)):
  - `nota_data` field: `Tanggal_1`, `Metode_1`, `Jumlah_1`, `Tanggal_2`, `Metode_2`, `Jumlah_2`, `Barang`, `Tgl_Ambil` — untuk pembayaran 2x & pengambilan barang
  - `laporan_data` field: `Transfer`, `Tunai`, `Diserahkan`, `Diterima`, `Diketahui` — untuk rekap & penandatangan
  - `tbl_bahan.Rumus` (1/2) — logika harga LxP vs Qty
  - `tbl_harga` — harga override per konsumen per bahan
  - `tbl_update` — versi aplikasi untuk auto-update
  - Saved query `Query1` (digunakan `FormUmum.DataHarga`) — join `tbl_harga` + `tbl_konsumen` + `tbl_bahan`

#### 5.6.5 Pemeriksaan MDE Read-Only (Material Findings)
- **Tidak dilakukan** — info dari VBA sudah cukup untuk audit
- **Direkomendasikan** jika perlu: buka MDE read-only via Access untuk verifikasi:
  - Relasi FK (Nota→Nota_isi, Tanggal→Laporan_Isi)
  - Index pada `nota_data.Tanggal`, `nota_data.Nama`, `nota_data.Status`
  - Saved query `Query1` definition
  - Data type & size field (AutoNumber, Text(255), Currency, Date/Time, Yes/No)

---

## 6. Keterbatasan & Informasi Belum Diketahui

| Kategori | Detail |
|----------|--------|
| **Max 10 Item/Nota** | Hardcoded di `UserForm1.BtnInputAdd_Click` (line 291): `If Not AppNota.Range("B18") = "" Then` — range B9:H18 = 10 rows. **Batas Excel VBA, bukan bisnis** |
| **Max 2 Pembayaran/Nota** | Hardcoded di `nota_data` schema (Tanggal_1/2, Metode_1/2, Jumlah_1/2) & form UI. **Batas Excel VBA, bukan bisnis** |
| **Nota Pindah** | Fitur lengkap tapi **tidak dipakai** (konfirmasi pemilik). Logic: pindah item & bayar antar 2 nota, validasi sisa, update DB |
| **Stok** | **Belum berfungsi** — tidak ada tabel stok, tidak ada logic in/out barang |
| **Backup Database** | `BtnDataBackup_Click` — placeholder `MsgBox "Belum dibuat"` |
| **Role-Based Access** | `ModFungsi.get_akses` + sheet `Login` — **tidak terpakai** di form utama (tidak ada login form) |
| **External Link db_umum.xlsm** | `Module3.Update_Link`, `DbUmum_Formula`, `DbUmum_Update`, `Module4-8` — legacy, **tidak terpakai** (migration ke MDE/ODBC) |
| **UserForm2** | Legacy/test form — duplikat ListView nota, tidak dipakai |
| **CalendarForm** | Third-party (Trevor Eyre v1.5.2) — imported as-is, tidak dimodifikasi |
| **Error Handling** | Pattern `On Error GoTo Salah` + cleanup rs/cn — konsisten tapi tidak ada logging ke DB/file |
| **Concurrency** | Tidak ada locking/optimistic concurrency control — single user assumed |
| **Transaction** | Tidak ada `BeginTrans`/`CommitTrans` — multi-table update (nota_data + nota_isi) tidak atomik |
| **SQL Injection** | String concatenation di SQL — **rentan** (input dari form langsung ke query) |
| **Password/Credential** | `FormFolder` membaca/menyimpan nilai konfigurasi di `Master!C7`; workbook lokal berisi nilai yang tersimpan tanpa perlindungan kriptografis pada sel tersebut. Nilai dan status aktif tidak diungkap atau diuji. Lihat §9. |
| **Print Layout** | Hardcoded di sheet `Print Nota` & `Print Laporan` — tidak dinamis dari code |
| **Chart** | `Chart Hari` & `Chart Bulan` di `Sheet1` — title dinamis, data dari `StatNota` ranges |

---

## 7. Referensi Nama Module, Prosedur, Nomor Baris (Key Findings)

| Temuan | Module/Form | Prosedur/Event | Baris (Source) |
|--------|-------------|----------------|----------------|
| **Nota Status Logic** | Module1 | `NotaStatus` | 316-344 |
| **Nota Status Warna** | Module1 | `NotaStatusWarna` | 346-359 |
| **Load Nota dari DB** | Module1 | `NotaDatabase` | 361-568 |
| **Update Nota ke DB** | Module1 | `NotaUpdate` | 593-624 |
| **Create/Edit/Simpan Nota** | Module1 | `NotaBaru` | 626-784 |
| **Pencarian Nota** | Module1 | `NotaCariData` | 786-920 |
| **Print Nota Database** | Module1 | `PrintNotaDB` | 1280-1372 |
| **Pindah Item Antar Nota** | Module1 | `PindahIsi` | 1002-1086 |
| **Pindah Pembayaran** | Module1 | `PindahBayar` | 1088-1182 |
| **Statistik Harian** | Module3 | `StatNotaHari` | 663-833 |
| **Statistik Bulanan** | Module3 | `StatNotaBulan` | 835-934 |
| **Rekap Laporan Isi Export** | Module3 | `RekapLaporanIsi` | 936-1006 |
| **DB Connection Functions** | Module3 | `db_nota`, `db_laporan`, `db_umum` | 92-112 |
| **Load Bahan + Harga Konsumen** | Module3 | `dbBahan_Get` | 131-187 |
| **Load Konsumen** | Module3 | `dbKonsumen_Get` | 282-319 |
| **Auto-Update dari Server** | Module3 | `CekServer`, `CekUpdate` | 8-60 |
| **Laporan Generate Harian** | Module2 | `LaporanGenerate` | 156-189 |
| **Laporan Rekap Bayar ke-1/2** | Module2 | `LaporanRekap1`, `LaporanRekap2` | 588-668 |
| **Laporan Update Agregat** | Module2 | `LaporanUpdate` | 696-731 |
| **Print Laporan Database** | Module2 | `PrintLaporanDB` | 763-833 |
| **WhatsApp Send** | Module1 | `NotaKirimWa` | 570-591 |
| **Terbilang (Rupiah)** | ModFungsi | `terbilang` | 98-163 |
| **Animation/Loading** | ModAnimasi | `show_loading`, `show_progres` | 38-93 |
| **WinAPI Declarations** | WinAPI | All declares | 1-92 |
| **Form Nota Main Events** | UserForm1 | `BtnInputAdd_Click`, `BtnInputEdit_Click`, `BtnInputDel_Click`, `BtnNotaBaru_Click`, `BtnNotaReset_Click`, `BtnNotaPrint_Click`, `BtnNotaCancel_Click`, `ListView1_DblClick`, `BtnDataCari_Click`, `BtnDataPrint_Click` | 284-505, 501, 506-539, 267-282, 497-499, 501-504, 810-879, 1144-1159, 501, 1281-1287 |
| **Form Laporan Events** | UserForm1 | `BtnRptAdd_Click`, `BtnRptEdit_Click`, `BtnRptDel_Click`, `BtnRptPrint_Click`, `BtnRptInfo_Click`, `ListView2_DblClick`, `BtnRptGenerate_Click` | 1040-1066, 1068-1086, 1088-1090, 1096-1099, 1101-1103, 1161-1176, 956-964 |
| **Form Umum CRUD** | FormUmum | `DataBahan`, `DataKonsumen`, `DataHarga`, `Img1_add/edit/del`, `Img2_add/edit/del`, `Img3_add/edit/del` | 389-562, 124-208, 219-306, 309-386 |

---

## 8. Fakta Source vs Analisis vs Asumsi

| Kategori | Fakta Source (Code) | Analisis (Dari Code) | Asumsi (Belum Terverifikasi Runtime) |
|----------|---------------------|----------------------|--------------------------------------|
| **Max 10 Item** | `Range("B18")` check di `BtnInputAdd_Click` | Hard limit 10 baris di sheet | Bisa diperluas di Portal MA (tidak ada batas teknis) |
| **Max 2 Bayar** | Schema `nota_data` + UI 2x pembayaran | Hard limit 2 pembayaran | Portal MA harus support N pembayaran |
| **Nota Pindah** | Code lengkap & fungsional | Fitur complete tapi unused | Tidak perlu di-port ke Portal MA |
| **Stok** | Tidak ada table/logic | Belum dikembangkan | Portal MA butuh modul stok terpisah |
| **Backup DB** | Placeholder only | Tidak ada implementasi | Butuh fitur backup/restore di Portal MA |
| **Role Access** | `get_akses` + sheet `Login` | Code ada tapi tidak dipanggil | Portal MA butuh RBAC proper |
| **SQL Injection** | String concat di SQL | Vulnerable | Harus parameterized query di CI4 |
| **Transaction** | Tidak ada BeginTrans | Non-atomic multi-table update | Harus pakai DB transaction di CI4 |
| **Concurrency** | Single-user pattern | No locking | Portal MA multi-user → butuh optimistic locking |
| **Print Layout** | Sheet-based static | Fixed template | Portal MA butuh template engine (PDF/HTML) |
| **Chart** | Excel Chart objects | Static charts | Portal MA butuh JS chart library (Chart.js) |
| **Auto-Update** | File copy from server | Working mechanism | Portal MA butuh version check API |
| **WA Send** | SendKeys + web.whatsapp | Fragile, UI automation | Portal MA butuh WA Business API |

---

## 9. Lokasi Output & Status Keberhasilan

```
D:\Data Aplikasi\Codeigniter\portal-ma\dokumen\lampiran\vba\
├── StandardModules\       (11 .bas files)
├── UserForms\             (14 .frm files)
├── ThisWorkbook\\          (1 .cls file, 3 baris)
├── inventory.csv
├── inventory.json
├── inventaris-source-vba.md
└── audit-source-aplikasi-nota-vba.md
```

**Status arsip: tidak lengkap terhadap manifest.** Baseline GitHub `ed98e8f` dan workspace lokal tidak memuat `Sheet1.cls` (18 baris) dan `Sheet10.cls` (3 baris). `ThisWorkbook.cls` tersedia dengan 3 baris fisik, bukan 47 seperti tercatat. Total 26 file / 9.020 baris; selisih 65 dari 9.085. Lihat [rekonsiliasi inventaris](inventaris-source-vba.md#rekonsiliasi-manifest-dan-arsip). Tidak ada modul yang direkonstruksi dari workbook yang berbeda hash.

**Pemeriksaan sensitif, terbatas dan statis.** Pemeriksaan pola pada 26 file source tersedia tidak mengonfirmasi kredensial aktif. Jalur penyimpanan/DB internal dan nilai konfigurasi password di workbook lokal perlu diperlakukan sebagai sensitif. Tidak dilakukan uji kredensial, pemindaian menyeluruh binary/resource, atau review seluruh histori. Pemilik perlu memverifikasi status dan pemakaian ulang nilai tersebut secara privat sebelum distribusi lebih luas. Jika masih aktif atau pernah terekspos: rotasi/cabut, identifikasi salinan dan riwayat yang terdampak, lalu koordinasikan penanganan dengan pemilik. Jangan menambahkan workbook, nilai password atau detail infrastruktur ke commit dokumentasi.

---

## 10. Rekomendasi Historis (Bukan Lingkup Implementasi 9I)

Bagian ini mempertahankan usulan awal ekstraksi sebagai konteks. Bukan keputusan aktif atau perintah untuk mem-port ulang. Rujukan keputusan pemilik: [audit referensi GPT Chat](../../laporan/09I-referensi-aplikasi-nota-vba.md), bersama keputusan 9A–9H. Penutupan ini tidak menetapkan implementasi.

### 10.1 Kandidat Port pada Catatan Awal (Historis)
1. **Nota CRUD** → `Module1.NotaBaru`, `NotaDatabase`, `NotaUpdate`, `NotaCariData`
2. **Item Nota (10→N)** → `UserForm1.BtnInputAdd/Edit/Del_Click` + `nota_isi` logic
3. **Pembayaran Multi (2→N)** → `nota_data` payment fields → normalize ke tabel `nota_pembayaran`
4. **Status Nota** → `NotaStatus` logic (Belum DP/Belum Lunas/Lunas/Kelebihan/Hapus)
5. **Laporan Harian** → `Module2.LaporanGenerate`, `LaporanGetData`, `LaporanInputAdd/Edit/Del`, `LaporanUpdate`
6. **Rekap Pembayaran ke Laporan** → `LaporanRekap1/2` logic
7. **Statistik Harian/Bulanan** → `Module3.StatNotaHari/Bulan` queries & formulas
8. **Master Data** → `Module3.dbBahan_Get`, `dbKonsumen_Get`, `dbBahan_Load`, `dbKonsumen_Load` + `FormUmum` CRUD
9. **Harga per Konsumen** → `tbl_harga` + `dbBahan_Get` lookup logic
10. **Terbilang** → `ModFungsi.terbilang` untuk PDF/Print
11. **Print/Export** → Logic `PrintNotaDB`, `PrintLaporanDB`, `RekapLaporanIsi` → adapt ke PDF/Excel library

### 10.2 Tidak Diport (Keterbatasan VBA / Unused)
- ❌ **Nota Pindah** (full module) — confirmed unused
- ❌ **Stok** — not implemented
- ❌ **Backup Database** — placeholder only
- ❌ **External Link db_umum.xlsm** — legacy, replaced by MDE/ODBC
- ❌ **UserForm2** — legacy test form
- ❌ **CalendarForm** — third-party, replace with HTML5 date picker
- ❌ **WinAPI/Animation** — Excel-specific UI, not web
- ❌ **SendKeys WhatsApp** — fragile, replace with WA Business API
- ❌ **Role Access (get_akses)** — incomplete, redesign for Portal MA

### 10.3 Perlu Redesign Fundamental
| Aspek | VBA Approach | Portal MA (CI4) Approach |
|-------|--------------|--------------------------|
| **Database** | 3 file .mde via ODBC | Single MySQL/PostgreSQL, migrations |
| **Auth** | None (sheet Login unused) | Full RBAC, JWT/API tokens |
| **Concurrency** | Single user | Optimistic locking, transactions |
| **SQL** | String concat (vulnerable) | Query Builder / Parameterized |
| **Print** | Excel Print Dialog | PDF generation (dompdf/tcpdf) |
| **Chart** | Excel Chart objects | Chart.js / ApexCharts |
| **Date Picker** | CalendarForm (VBA) | HTML5 `<input type="date">` |
| **WA** | SendKeys automation | WA Business API / Twilio |
| **File Storage** | Local folder (transfer bukti) | S3/MinIO + DB reference |
| **Auto-Update** | File copy replace | CI/CD pipeline, version API |

---

## 11. Catatan Akhir

Laporan ini berdasarkan **analisis statis source code VBA** yang diekstrak secara otomatis. Tidak ada verifikasi runtime, tidak ada testing fungsional, dan tidak ada asumsi perilaku yang tidak terlihat di source.

Rujukan nomor baris merujuk ke `StandardModules/` dan `UserForms/` yang tersedia. Formula worksheet diperiksa dari Open XML workbook lokal; identitasnya terhadap versi unggahan berbeda (§1), dan kelengkapan document modules belum terverifikasi (§9).

**Lokasi File (siap commit GitHub)**:
- `dokumen/lampiran/vba/` — 39 komponen VBA terstruktur
- `dokumen/lampiran/vba/inventaris-source-vba.md` — Inventaris lengkap
- `dokumen/lampiran/vba/audit-source-aplikasi-nota-vba.md` — Audit mendalam

---
*Generated: 2026-12-02 | Kilo Audit Engine*