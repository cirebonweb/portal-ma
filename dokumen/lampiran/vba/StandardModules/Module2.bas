Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset
Dim sql As String
Dim ir As Integer
Dim AppHome, AppLaporan As Worksheet

Sub FormLaporan()
UserForm1.show vbModeless
End Sub

Sub LaporanCariData()
'UserForm1.MenuLaporan_Click()
'Sub LaporanInputAdd()
'Sub LaporanInputEdit()
'Sub LaporanGenerate()
'Forms - LaporanInfo

If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

UserForm1.ListView2.ListItems.Clear
With UserForm1.ListView2.ColumnHeaders
    .Clear
    .Add , , "Tanggal", 65, lvwColumnLeft
    .Add , , "Pemasukan", 70, lvwColumnRight
    .Add , , "Pengeluaran", 60, lvwColumnRight
    .Add , , "Pendapatan", 70, lvwColumnRight
    .Add , , "Transfer", 65, lvwColumnRight '5
    .Add , , "Tunai", 65, lvwColumnRight
    .Add , , "Diserahkan", 70, lvwColumnLeft
    .Add , , "Diterima", 70, lvwColumnLeft
    .Add , , "Diketahui", 70, lvwColumnLeft
End With


Call ModAnimasi.show_loading("Pencarian database laporan... ")


On Error GoTo Salah
Set cn = Module3.db_laporan
rs.Open "SELECT * FROM laporan_data WHERE YEAR(Tanggal) = '" & UserForm1.CbTahun & "'" _
    & " AND Tanggal BETWEEN #" & UserForm1.TxtCariData & "# AND #" & UserForm1.TxtCariData2 & "#", _
    cn, adOpenDynamic, adLockOptimistic, adCmdText
    
Dim list As ListItem
Do While Not rs.EOF
    Set list = UserForm1.ListView2.ListItems.Add(, , Format(rs!Tanggal, "dd mmm yyyy"))
    list.SubItems(1) = Format(rs!Pemasukan, "#,##0")
    list.SubItems(2) = Format(rs!Pengeluaran, "#,##0")
    list.SubItems(3) = Format(rs!Pendapatan, "#,##0")
    list.SubItems(4) = Format(rs!Transfer, "#,##0")
    list.SubItems(5) = Format(rs!Tunai, "#,##0")
    list.SubItems(6) = rs!Diserahkan.value 'IIf(IsNull(rs!Diserahkan), "Null", rs!Diserahkan)
    list.SubItems(7) = rs!Diterima.value 'IIf(IsNull(rs!Diterima), "Null", rs!Diterima)
    list.SubItems(8) = rs!Diketahui.value 'IIf(IsNull(rs!Diketahui), "Null", rs!Diketahui)
    rs.MoveNext
Loop
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

If UserForm1.ListView2.ListItems.Count = 0 Then
    MsgBox "Database pencarian laporan tidak ada!", vbExclamation, "Peringatan"
    Exit Sub
End If

Dim item As ListItem
Dim c As Long
For c = 1 To UserForm1.ListView2.ListItems.Count
    Set item = UserForm1.ListView2.ListItems.item(c)
    If item.SubItems(3) < "0" Then 'total pendapatan
        With UserForm1.ListView2.ListItems.item(c)
            .ForeColor = &HD0&
            .ListSubItems(1).ForeColor = &HD0&
            .ListSubItems(2).ForeColor = &HD0&
            .ListSubItems(3).ForeColor = &HD0& 'pendapatan
            .ListSubItems(4).ForeColor = &HD0&
            .ListSubItems(5).ForeColor = &HD0&
        End With
    End If
    
    ' scroll ke bawah
    With UserForm1.ListView2.ListItems.item(c)
        .Selected = True
        .EnsureVisible
    End With
Next c

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanCariData"
End Sub

Sub LaporanDatabase()
'MsgBox UserForm1.ListView2.SelectedItem.ListSubItems(1).Text
If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

Dim i As Long
Set AppLaporan = ThisWorkbook.Sheets("Laporan")

If AppLaporan.Range("G1") = CDate(UserForm1.ListView2.SelectedItem) Then
    MsgBox "Laporan harian tanggal: " & Format(Range("G1"), "dd mmm yyyy") & vbNewLine & "Sudah ada di Form Laporan!", vbExclamation, "Peringatan"
    Exit Sub
End If

On Error GoTo Salah
Set cn = Module3.db_laporan()
rs.CursorLocation = adUseClient
rs.Open "SELECT Nota,Nama,Qty,Satuan,Harga,Pemasukan,Pengeluaran,Keterangan,id FROM laporan_isi WHERE" _
    & " Tanggal = #" & CDate(UserForm1.ListView2.SelectedItem) & "#", cn, adOpenStatic, adLockReadOnly, adCmdText

AppLaporan.Range("B3:J31").ClearContents
If Not rs.EOF Then AppLaporan.Range("B3").CopyFromRecordset rs
rs.Close: Set rs = Nothing

rs.CursorLocation = adUseClient
rs.Open "SELECT Tanggal,Diserahkan,Diterima,Diketahui FROM laporan_data WHERE" _
    & " Tanggal = #" & CDate(UserForm1.ListView2.SelectedItem) & "#", cn, adOpenDynamic, adLockOptimistic, adCmdText
With AppLaporan
    .Activate
    .Range("G1") = rs!Tanggal.value
    .Range("C38") = rs!Diserahkan.value 'IIf(IsNull(rs!Diserahkan.value), "", rs!Diserahkan.value)
    .Range("E38") = rs!Diterima.value 'IIf(IsNull(rs!Diterima.value), "", rs!Diterima.value)
    .Range("H38") = rs!Diketahui.value 'IIf(IsNull(rs!Diketahui.value), "", rs!Diketahui.value)
End With
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Call LaporanView
If Not CDbl(UserForm1.ListView2.SelectedItem.SubItems(3)) = AppLaporan.Range("D35") Then
    If MsgBox("Total pendapatan database dengan excel tidak sama!" & vbNewLine & "Update data laporan?", vbYesNo + vbQuestion, "Konfirmasi") = vbYes Then
        Call LaporanUpdate
        Call LaporanCariData
        Call LaporanView
    End If
End If
    
Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanDatabase"
End Sub

Sub LaporanGenerate()
'Module1.FormLoad
' https://learn.microsoft.com/id-id/sql/ado/reference/ado-api/save-and-open-methods-example-vb?view=sql-server-ver16

On Error GoTo Salah
Set cn = Module3.db_laporan()
cn.Execute "INSERT INTO laporan_data (Tanggal) VALUES " & "('" & Date & "')"
cn.Close: Set cn = Nothing
        

Call ModAnimasi.show_loading("Generate database laporan... ")


Set AppLaporan = ThisWorkbook.Sheets("Laporan")
With AppLaporan
    .Activate
    .Range("G1") = Date
    .Range("B3:J31").ClearContents
    .Range("C38") = "Null"
    .Range("E38") = "Null"
    .Range("H38") = "Null"
End With
UserForm1.BtnRptGenerate.Visible = False
Call LaporanCariData
UserForm1.TxtRptTgl.Text = AppLaporan.Range("G1").Text

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanGenerate"
End Sub

Sub LaporanGetData()
'Sub LaporanRekap1
'Sub LaporanRekap2

On Error GoTo Salah
Dim i As Long
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
AppLaporan.Activate

'ambil laporan data
Set cn = Module3.db_laporan()
rs.CursorLocation = adUseClient
rs.Open "SELECT Diserahkan, Diterima, Diketahui FROM laporan_data WHERE" _
    & " Tanggal = #" & AppLaporan.Range("G1") & "#", cn, adOpenDynamic, adLockOptimistic, adCmdText
If rs.EOF = False Then
    With AppLaporan
        .Range("C38") = rs!Diserahkan.value 'IIf(IsNull(rs!Diserahkan), "", rs!Diserahkan)
        .Range("E38") = rs!Diterima.value 'IIf(IsNull(rs!Diterima), "", rs!Diterima)
        .Range("H38") = rs!Diketahui.value 'IIf(IsNull(rs!Diketahui), "", rs!Diketahui)
    End With
End If
rs.Close: Set rs = Nothing

'ambil laporan isi
rs.Open "SELECT Nota,Nama,Qty,Satuan,Harga,Pemasukan,Pengeluaran,Keterangan,id FROM laporan_isi WHERE" _
    & " Tanggal = #" & AppLaporan.Range("G1") & "#", cn, adOpenDynamic, adLockOptimistic, adCmdText
If rs.EOF = False Then
    Application.ScreenUpdating = False
    AppLaporan.Range("B3").Select
    rs.MoveFirst
    Do While Not rs.EOF
        For i = 0 To rs.Fields.Count - 1
            ActiveCell.value = rs.Fields(i).value
            ActiveCell.Offset(0, 1).Activate
        Next i
            ActiveCell.Offset(1, -i).Activate
        rs.MoveNext
    Loop
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Mengambil database laporan " & Format(Date, "dd mmm yyyy") & " ")


Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanGetData"
End Sub

Sub LaporanInputAdd()
If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
Set cn = Module3.db_laporan() 'Simpan ke laporan_isi
cn.Execute "INSERT INTO laporan_isi (Tanggal,Nota,Nama,Qty,Satuan,Harga,Pemasukan,Pengeluaran,Keterangan) VALUES" _
    & " ('" & CDate(AppLaporan.Range("G1")) & "','" & UserForm1.TxtRptNota & "','" & UserForm1.TxtRptNama & "', '" & UserForm1.TxtRptQty & "'," _
    & " '" & UserForm1.CbRptSatuan & "','" & CDbl(UserForm1.TxtRptHarga) & "', '" & CDbl(UserForm1.TxtRptMasuk) & "'," _
    & " '" & CDbl(UserForm1.TxtRptKeluar) & "','" & UserForm1.TxtRptKeterangan & "')"
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Simpan laporan isi " & Format(Date, "dd mmm yyyy") & " ")


Set cn = Module3.db_laporan() 'ambil laporan isi
rs.CursorLocation = adUseClient
rs.Open "SELECT Nota,Nama,Qty,Satuan,Harga,Pemasukan,Pengeluaran,Keterangan,id FROM laporan_isi WHERE" _
    & " Tanggal = #" & CDate(AppLaporan.Range("G1")) & "#", cn, adOpenStatic, adLockReadOnly

'Dim i As Long
'If rs.EOF = False Then
'    Application.ScreenUpdating = False
'    With AppLaporan
'        .Range("B3:J31").ClearContents
'        .Range("B3").Select
'    End With
'
'    rs.MoveFirst
'    Do While Not rs.EOF
'        For i = 0 To rs.Fields.Count - 1
'            ActiveCell.value = rs.Fields(i).value
'            ActiveCell.Offset(0, 1).Activate
'        Next i
'            ActiveCell.Offset(1, -i).Activate
'        rs.MoveNext
'    Loop
'    Application.ScreenUpdating = True
'End If

If Not rs.EOF Then
    Application.ScreenUpdating = False
    With AppLaporan
        .Range("B3:J31").ClearContents
        .Range("B3").CopyFromRecordset rs
    End With
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Call LaporanInputDisable
Call LaporanView '*loading
Call LaporanUpdate '*loading
Call LaporanCariData '*loading

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanInputAdd"
End Sub

Sub LaporanInputEdit()
If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = Module3.db_laporan()
sql = "UPDATE laporan_isi SET" _
    & " Nota='" & UserForm1.TxtRptNota & "'," _
    & " Nama='" & UserForm1.TxtRptNama & "'," _
    & " Qty='" & UserForm1.TxtRptQty & "'," _
    & " Satuan='" & UserForm1.CbRptSatuan & "'," _
    & " Harga='" & CDbl(UserForm1.TxtRptHarga) & "'," _
    & " Pemasukan='" & CDbl(UserForm1.TxtRptMasuk) & "'," _
    & " Pengeluaran='" & CDbl(UserForm1.TxtRptKeluar) & "'," _
    & " Keterangan=" & IIf(IsEmpty(UserForm1.TxtRptKeterangan), "Null", "'" & UserForm1.TxtRptKeterangan & "'") & "" _
    & " WHERE id=" & UserForm1.TxtRptID & ""
cn.Execute (sql)
cn.Close: Set cn = Nothing

Dim sel, i As Long
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
AppLaporan.Activate
sel = ActiveCell.Row
i = ActiveSheet.Cells(Rows.Count, "B").End(xlUp).Row
AppLaporan.Range("B3:J31" & i).Find(What:=UserForm1.TxtRptID, LookIn:=xlValues, LookAt:=xlWhole).Activate

Application.ScreenUpdating = False
With UserForm1
Cells(sel, 2).value = .TxtRptNota.value
Cells(sel, 3).value = .TxtRptNama
Cells(sel, 4).value = .TxtRptQty.value
Cells(sel, 5).value = .CbRptSatuan
Cells(sel, 6).value = CDbl(.TxtRptHarga)
Cells(sel, 7).value = CDbl(.TxtRptMasuk)
Cells(sel, 8).value = CDbl(.TxtRptKeluar)
Cells(sel, 9).value = .TxtRptKeterangan
End With
AppLaporan.Range("G1").Select
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Update laporan isi " & Format(Date, "dd mmm yyyy") & " ")

    
Call LaporanInputDisable
Call LaporanView '*loading
Call LaporanUpdate '*loading
Call LaporanCariData '*loading

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanInputEdit"
End Sub

Sub LaporanInputDel()
If MsgBox("Yakin ingin menghapus data input laporan?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then
    Call LaporanInputDisable
    Exit Sub
End If

If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = Module3.db_laporan()
cn.Execute "DELETE * FROM laporan_isi WHERE id=" & UserForm1.TxtRptID & ""
cn.Close: Set cn = Nothing

Dim sel, i As Long
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
AppLaporan.Activate
i = AppLaporan.Cells(Rows.Count, "B").End(xlUp).Row
AppLaporan.Range("B3:J31" & i).Find(What:=UserForm1.TxtRptID, LookIn:=xlValues, LookAt:=xlWhole).Activate
sel = ActiveCell.Row

Application.ScreenUpdating = False
Cells(sel, 2) = ""
Cells(sel, 3) = ""
Cells(sel, 4) = ""
Cells(sel, 5) = ""
Cells(sel, 6) = ""
Cells(sel, 7) = ""
Cells(sel, 8) = ""
Cells(sel, 9) = ""
Cells(sel, 10) = ""
Range("B3", Range("B3:J31")).Sort Key1:=Range("B3"), Order1:=xlAscending, Header:=xlNo
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Hapus laporan isi " & Format(Date, "dd mmm yyyy") & " ")


Call LaporanInputDisable
Call LaporanView '*loading
Call LaporanUpdate '*loading
Call LaporanCariData '*loading

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanInputDel"
End Sub

Sub LaporanInputDisable()
'Sub LaporanInputAdd()
'Sub LaporanInputEdit()

Call LaporanInputReset
With UserForm1
    .LblRptOpsi.BackColor = &HFFFFC0
    .LblRptNota.BackColor = &HFFFFC0
    .LblRptNama.BackColor = &HFFFFC0
    .LblRptQty.BackColor = &HFFFFC0
    .LblRptSatuan.BackColor = &HFFFFC0
    .LblRptHarga.BackColor = &HFFFFC0
    .LblRptMasuk.BackColor = &HFFFFC0
    .LblRptKeluar.BackColor = &HFFFFC0
    .LblRptKeterangan.BackColor = &HFFFFC0
    
    .CbRptOpsi.Locked = True
    .TxtRptNota.Locked = True
    .TxtRptNama.Locked = True
    .TxtRptQty.Locked = True
    .CbRptSatuan.Locked = True
    .TxtRptHarga.Locked = True
    .TxtRptMasuk.Locked = True
    .TxtRptKeluar.Locked = True
    .TxtRptKeterangan.Locked = True
    
    .CbRptOpsi.ShowDropButtonWhen = 0
    .CbRptSatuan.ShowDropButtonWhen = 0

    If .BtnRptGenerate.Visible = True Then .BtnRptGenerate.Visible = False
    .BtnRptAdd.Enabled = True
    '.BtnRptEdit.Enabled = False
    '.BtnRptDel.Enabled = False
    '.BtnRptCancel.Enabled = False
    .BtnRptPrint.Enabled = True
    .BtnRptInfo.Enabled = True
    .LbLaporan.MultiSelect = 0
    .LbLaporan.Enabled = True
    .ListView2.Visible = True
    .FrameCariNota.Visible = True
    .FrameBtn.Visible = True
    .BtnRptAdd.SetFocus
End With
Range("G1").Select
End Sub

Sub LaporanInputEnable()
With UserForm1
    .LblRptOpsi.BackColor = &HFFFFFF
    .LblRptNota.BackColor = &HFFFFFF
    .LblRptNama.BackColor = &HFFFFFF
    .LblRptQty.BackColor = &HFFFFFF
    .LblRptSatuan.BackColor = &HFFFFFF
    .LblRptHarga.BackColor = &HFFFFFF
    .LblRptKeterangan.BackColor = &HFFFFFF
    
    .CbRptOpsi.Locked = False
    .TxtRptNota.Locked = False
    .TxtRptNama.Locked = False
    .TxtRptQty.Locked = False
    .CbRptSatuan.Locked = False
    .TxtRptHarga.Locked = False
    .TxtRptKeterangan.Locked = False
    
    .CbRptOpsi.ShowDropButtonWhen = 2
    .CbRptSatuan.ShowDropButtonWhen = 2
    
    .BtnRptDel.Enabled = False
    .BtnRptCancel.Enabled = True
    .BtnRptPrint.Enabled = False
    .BtnRptInfo.Enabled = False
    '.LbLaporan.MultiSelect = 1
    '.LbLaporan.Enabled = False
    .ListView2.Visible = False
    .FrameCariNota.Visible = False
    .FrameBtn.Visible = False
End With
End Sub

Sub LaporanInputReset()
'UserForm1.MenuLaporan_Click()
With UserForm1
    .CbRptOpsi = ""
    .TxtRptNota = ""
    .TxtRptNama = ""
    .TxtRptQty = ""
    .CbRptSatuan = ""
    .TxtRptHarga = ""
    .TxtRptMasuk = ""
    .TxtRptKeluar = ""
    .TxtRptKeterangan = ""
    .RptListIndex = ""
    .BtnRptAdd.Caption = "Add"
    .BtnRptEdit.Caption = "Edit"
    .BtnRptEdit.Enabled = False
    .BtnRptDel.Enabled = False
    .BtnRptCancel.Enabled = False
    
    If .TxtRptTgl = "Null" Or .TxtRptTgl = "" Then
        .BtnRptAdd.Enabled = False
        .BtnRptPrint.Enabled = False
        .BtnRptInfo.Enabled = False
    Else
        .BtnRptAdd.Enabled = True
        .BtnRptPrint.Enabled = True
        .BtnRptInfo.Enabled = True
    End If
End With
End Sub

Sub LaporanReset()
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
With AppLaporan
    .Range("G1") = ""
    .Range("B3:J31").ClearContents
    .Range("C38") = ""
    .Range("E38") = ""
    .Range("H38") = ""
End With


Call ModAnimasi.show_loading("Membersihkan area laporan... ")


With UserForm1
    .TxtRptTgl = "Null"
    .TxtRptDiserahkan = "Null"
    .TxtRptDiterima = "Null"
    .TxtRptDiketahui = "Null"
    .BtnRptAdd.Enabled = False
    .BtnRptPrint.Enabled = False
    .BtnRptInfo.Enabled = False
    .TxtRptTransfer = 0
    .TxtRptTunai = 0
    .TxtRptPemasukan = 0
    .TxtRptPengeluaran = 0
    .TxtRptTotal = 0
End With
End Sub

Sub LaporanOpsi()
With UserForm1
    If .CbRptOpsi.value = "Pemasukan" Then
        .LblRptMasuk.BackColor = &HFFFFFF
        .LblRptKeluar.BackColor = &HFFFFC0
        .TxtRptMasuk.Locked = False
        .TxtRptKeluar.Locked = True
        .TxtRptKeluar = 0
    Else
        .LblRptMasuk.BackColor = &HFFFFC0
        .LblRptKeluar.BackColor = &HFFFFFF
        .TxtRptMasuk.Locked = True
        .TxtRptKeluar.Locked = False
        .TxtRptMasuk = 0
    End If
End With
End Sub

Sub LaporanRekap1()
'module1 Sub NotaBaru()
UserForm1.BtnNotaRekapDel1.Visible = False
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
Set AppLaporan = ThisWorkbook.Sheets("Laporan")

On Error GoTo Salah
Set cn = Module3.db_laporan() 'Simpan pembayaran-1 ke laporan_isi
cn.Execute "INSERT INTO laporan_isi (Tanggal, Nota, Nama, Harga, Pemasukan, Keterangan) VALUES" _
    & " ('" & AppNota.Range("C21") & "', '" & AppNota.Range("G3") & "', '" & AppNota.Range("G5") & "', '" & AppNota.Range("C23") & "'," _
    & " '" & AppNota.Range("C23") & "', '" & AppNota.Range("C22") & " - " & AppNota.Range("K1") & " - Bayar ke-1')"
cn.Close: Set cn = Nothing

'Buka sheet laporan dan ambil data laporan dari rekap nota bayar ke-1
Application.ScreenUpdating = False
With AppLaporan
    .Activate
    .Range("G1") = AppNota.Range("C21")
    .Range("B3:J31").ClearContents
    .Range("C38") = ""
    .Range("E38") = ""
    .Range("H38") = ""
End With
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Simpan pembayaran-1 ke laporan " & AppLaporan.Range("G1").Text & " ")


Call LaporanGetData 'Buka sheet laporan dan ambil data laporan hari ini *loading
Call LaporanUpdate 'Update laporan rekap bayar ke-1 *loading

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanRekap1"
End Sub

Sub LaporanRekap2()
'module1 Sub NotaBaru()
UserForm1.BtnNotaRekapDel2.Visible = False
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
Set AppLaporan = ThisWorkbook.Sheets("Laporan")

On Error GoTo Salah
Set cn = Module3.db_laporan() 'Simpan pembayaran-2 ke laporan_isi
cn.Execute "INSERT INTO laporan_isi (Tanggal, Nota, Nama, Harga, Pemasukan, Keterangan) VALUES" _
    & " ('" & AppNota.Range("D21") & "', '" & AppNota.Range("G3") & "', '" & AppNota.Range("G5") & "', '" & AppNota.Range("D23") & "'," _
    & " '" & AppNota.Range("D23") & "', '" & AppNota.Range("D22") & " - " & AppNota.Range("K1") & " - Bayar ke-2')"
cn.Close: Set cn = Nothing

'Buka sheet laporan dan ambil data laporan dari rekap nota bayar ke-2
Application.ScreenUpdating = False
With AppLaporan
    .Activate
    .Range("G1") = AppNota.Range("D21")
    .Range("B3:J31").ClearContents
    .Range("C38") = ""
    .Range("E38") = ""
    .Range("H38") = ""
End With
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Simpan pembayaran-2 ke laporan " & AppLaporan.Range("G1").Text & " ")


Call LaporanGetData 'Buka sheet laporan dan ambil data laporan hari ini *loading
Call LaporanUpdate 'Update laporan rekap bayar ke-2 *loading

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanRekap2"
End Sub

Sub LaporanRekapDel1()
With UserForm1
    .NotaBayarMetod1.value = ""
    .NotaBayarTgl1 = ""
    .NotaBayarJml1 = ""
    .NotaBayarTgl1.BackColor = &HFFFFC0
    .NotaBayarJml1.BackColor = &HFFFFC0
    .NotaBayarJml1.BackColor = &HFFFFC0
    .NotaBayarTgl1.Locked = True
    .NotaBayarJml1.Locked = True
End With
End Sub

Sub LaporanRekapDel2()
With UserForm1
    .NotaBayarMetod2.value = ""
    .NotaBayarTgl2 = ""
    .NotaBayarJml2 = ""
    .NotaBayarTgl2.BackColor = &HFFFFC0
    .NotaBayarJml2.BackColor = &HFFFFC0
    .NotaBayarJml2.BackColor = &HFFFFC0
    .NotaBayarTgl2.Locked = True
    .NotaBayarJml2.Locked = True
End With
End Sub

Sub LaporanUpdate()
'UserForm1.BtnLaporanBaru_Click = Simpan Nota & Update Nota
'UserForm1.BtnPdhSimpan_Click
'Sub LaporanRekap1() & Sub LaporanRekap2()
'Sub LaporanInputAdd()
'Sub LaporanInputEdit()
'Forms - LaporanInfo

On Error GoTo Salah
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
Set cn = Module3.db_laporan()
sql = "UPDATE laporan_data SET" _
    & " Pemasukan='" & AppLaporan.Range("D33") & "'," _
    & " Pengeluaran='" & AppLaporan.Range("D34") & "'," _
    & " Pendapatan='" & AppLaporan.Range("D35") & "'," _
    & " Transfer='" & AppLaporan.Range("H33") & "'," _
    & " Tunai='" & AppLaporan.Range("H34") & "'," _
    & " Diserahkan=" & IIf(IsEmpty(AppLaporan.Range("C38")), "Null", "'" & AppLaporan.Range("C38") & "'") & "," _
    & " Diterima=" & IIf(IsEmpty(AppLaporan.Range("E38")), "Null", "'" & AppLaporan.Range("E38") & "'") & "," _
    & " Diketahui=" & IIf(IsEmpty(AppLaporan.Range("H38")), "Null", "'" & AppLaporan.Range("H38") & "'") & "" _
    & " WHERE Tanggal=#" & CDate(AppLaporan.Range("G1")) & "#"
cn.Execute (sql)
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Update laporan data " & AppLaporan.Range("G1").Text & " ")


Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.LaporanUpdate"
End Sub

Sub LaporanView()
'Sub LaporanInputAdd()
'Sub LaporanInputEdit()
'Sub LaporanDatabase()
Set AppLaporan = ThisWorkbook.Sheets("Laporan")

Call ModAnimasi.show_loading("Sinkron data laporan " & AppLaporan.Range("G1").Text & " ")


With UserForm1
    .TxtRptTgl.Text = AppLaporan.Range("G1").Text
    .TxtRptTransfer.Text = AppLaporan.Range("H33").Text
    .TxtRptTunai.Text = AppLaporan.Range("H34").Text
    .TxtRptPemasukan.Text = AppLaporan.Range("D33").Text
    .TxtRptPengeluaran.Text = AppLaporan.Range("D34").Text
    .TxtRptTotal.Text = AppLaporan.Range("D35").Text
    .TxtRptDiserahkan.Text = AppLaporan.Range("C38").Text
    .TxtRptDiterima.Text = AppLaporan.Range("E38").Text
    .TxtRptDiketahui.Text = AppLaporan.Range("H38").Text
    .BtnRptPrint.Enabled = True
    .BtnRptInfo.Enabled = True
    
    If AppLaporan.Range("G1") = Date Then
    .BtnRptAdd.Enabled = True
    Else
    .BtnRptAdd.Enabled = True
    End If
End With
End Sub

Sub PrintLaporanDB()
If Module3.cek_db_laporan() = "False" Then: MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error": Exit Sub
If UserForm1.ListView2.ListItems.Count = 0 Then: MsgBox "Database pencarian laporan tidak ada!", vbExclamation, "Peringatan": Exit Sub

Dim db As String: db = ThisWorkbook.Sheets("Master").Range("C2").Text
Dim i As Long
Dim PrintLaporan As Worksheet

On Error GoTo Salah
Set cn = Module3.db_laporan()
sql = "SELECT * FROM laporan_data WHERE YEAR(Tanggal) = '" & UserForm1.CbTahun.value & "'" _
    & " AND Tanggal BETWEEN #" & UserForm1.TxtCariData.value & "# AND #" & UserForm1.TxtCariData2.value & "#"
rs.CursorLocation = adUseClient
rs.Open sql, cn, adOpenDynamic, adLockOptimistic, adCmdText

Set PrintLaporan = ThisWorkbook.Sheets("Print Laporan")

If Not rs.EOF Then
    Application.ScreenUpdating = False
    With PrintLaporan
        .Activate
        i = .Cells(Rows.Count, "A").End(xlUp).Row
        .Range("A2:I" & i).ClearContents
        .Range("A2").CopyFromRecordset rs
        .Columns("A").NumberFormat = "dd mmm yyyy"
    End With
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With PrintLaporan.PageSetup
    .LeftFooter = ""
    .CenterFooter = ""
    .RightFooter = ""
End With


Call ModAnimasi.show_loading("Generate database print laporan... ")


Application.PrintCommunication = False
With PrintLaporan.PageSetup
    .PrintArea = PrintLaporan.Range("A1:I" & PrintLaporan.Range("A" & Rows.Count).End(xlUp).Row).Address
    .FitToPagesWide = 1
    .FitToPagesTall = False
    .LeftFooter = "Dicetak oleh " & Application.UserName & vbLf & Format(Date, "dd-mm-yyyy") & Format(Time, " hh:mm:ss")
    .CenterFooter = "Lokasi file database " & vbLf & db
    .RightFooter = "Arsip database laporan " & vbLf & "&P dari total &N halaman"
End With
Application.PrintCommunication = True

UserForm1.Hide
Dim batal As Boolean
batal = Application.Dialogs(xlDialogPrint).show
If batal = False Then
    Call Module3.AfterPrint
    Exit Sub
Else
    Call Module3.AfterPrint
End If
PrintLaporan.PageSetup.PrintArea = ""

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module2.PrintLaporanDB"
End Sub

