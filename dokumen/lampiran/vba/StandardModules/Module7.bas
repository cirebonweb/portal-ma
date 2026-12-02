Sub Macro5()
'Dim Wb1, Wb2 As Workbook
'Dim AppHarga, AppKonsumen, UpdateHarga, UpdateKonsumen As Worksheet
'Set Wb1 = ThisWorkbook
'Set Wb2 = Workbooks("db_umum.xlsm")
'Set AppHarga = Wb1.Sheets("Harga")
'Set AppKonsumen = Wb1.Sheets("Konsumen")
'Set UpdateHarga = Wb2.Sheets("Harga")
'Set UpdateKonsumen = Wb2.Sheets("Konsumen")

'UpdateHarga.Range("A1").CurrentRegion.AdvancedFilter Action:=xlFilterCopy, CriteriaRange:="", _
        CopyToRange:=AppHarga.Range("A1:E1"), Unique:=False
        
'Range(Selection, Selection.End(xlDown)).Select

Dim AppLaporan As Worksheet
Dim i As Long
Set AppLaporan = ThisWorkbook.Sheets("Rincian Laporan")

i = AppLaporan.Cells(Rows.Count, "A").End(xlUp).Row
MsgBox "Berhasil mengambil rincian laporan " & AppLaporan.Range("A3:A" & i).Rows.Count, vbInformation, "Sukses"
End Sub

Sub sb_Copy_Save_Worksheet_As_Workbook()
Dim Wb1, Wb2 As Workbook
Dim Bulan, tahun, LokasiFile, NamaFile As String
Dim CbBulan As ComboBox

Set Wb1 = ThisWorkbook
Set Wb2 = Workbooks.Add
tahun = Wb1.Sheets("Home").ListTahun
Bulan = Wb1.Sheets("Home").ListBulan.ListIndex + 1
Set CbBulan = ThisWorkbook.Sheets("Home").ListBulan

LokasiFile = ThisWorkbook.Sheets("Master").Range("C6")
NamaFile = "Rincian Nota - " & tahun & " (" & Bulan & ") " & CbBulan

Wb1.Sheets("Stat Nota").Copy Before:=Wb2.Sheets(1)

With Wb2
    .SaveAs FileName:=LokasiFile & NamaFile, FileFormat:=xlOpenXMLWorkbook, CreateBackup:=False
    .Close False
End With

Shell "Explorer.exe /select," & LokasiFile & NamaFile & ".xlsx", vbMaximizedFocus
End Sub
