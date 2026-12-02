Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset
Dim sql As String
Dim ir As Integer
'https://www.sololearn.com/en/compiler-playground/WhQzZHGMJwbP/?ref=app

Private Sub UserForm_Initialize()
Call DataBahan
Call DataKonsumen
Call DataHarga
'If ThisWorkbook.Sheets("Home").Range("Q1") = "" Then Frame1.Visible = True Else Frame1.Visible = False
End Sub

Private Sub UserForm_Activate()
ThisWorkbook.Activate
End Sub

Private Sub ListView1_ColumnClick(ByVal ColumnHeader As MSComctlLib.ColumnHeader)
With ListView1
    .SortKey = ColumnHeader.Index - 1
    If .SortOrder = lvwAscending Then
        .SortOrder = lvwDescending
    Else
        .SortOrder = lvwAscending
    End If
End With
End Sub

Private Sub ListView1_DblClick()
ThisWorkbook.Activate
'If Not ThisWorkbook.Sheets("Home").Range("Q1") = "" Then
'    MsgBox "Tidak aksi ketika form lain aktif!", vbCritical, "Error"
'    Exit Sub
'End If

If ListView1.ListItems.Count = 0 Or Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

With ListView1
    TxtBahanNama = .SelectedItem
    TxtBahanRp = .SelectedItem.SubItems(3)
    TxtBahanID = .SelectedItem.SubItems(5)
    MsgBox "Data " & TxtBahanNama & " aktif!", vbInformation, "Informasi"
    TxtBahanID.SetFocus
    .SetFocus
    .HideSelection = False
    .SelectedItem = .FindItem(.SelectedItem.Index)
End With
End Sub

Private Sub ListView2_ColumnClick(ByVal ColumnHeader As MSComctlLib.ColumnHeader)
With ListView2
    .SortKey = ColumnHeader.Index - 1
    If .SortOrder = lvwAscending Then
        .SortOrder = lvwDescending
    Else
        .SortOrder = lvwAscending
    End If
End With
End Sub

Private Sub ListView2_DblClick()
ThisWorkbook.Activate
'If Not ThisWorkbook.Sheets("Home").Range("Q1") = "" Then
'    MsgBox "Tidak aksi ketika form lain aktif!", vbCritical, "Error"
'    Exit Sub
'End If

If ListView2.ListItems.Count = 0 Or Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

With ListView2
    TxtKsnNama = .SelectedItem
    TxtKsnID = .SelectedItem.SubItems(4)
    MsgBox "Data " & TxtKsnNama & " aktif!", vbInformation, "Informasi"
    TxtKsnID.SetFocus
    .SetFocus
    .HideSelection = False
    .SelectedItem = .FindItem(.SelectedItem.Index)
End With
End Sub

Private Sub ListView3_ColumnClick(ByVal ColumnHeader As MSComctlLib.ColumnHeader)
With ListView3
    .SortKey = ColumnHeader.Index - 1
    If .SortOrder = lvwAscending Then
        .SortOrder = lvwDescending
    Else
        .SortOrder = lvwAscending
    End If
End With
End Sub

Private Sub ListView3_DblClick()
ThisWorkbook.Activate
'If Not ThisWorkbook.Sheets("Home").Range("Q1") = "" Then
'    MsgBox "Tidak aksi ketika form lain aktif!", vbCritical, "Error"
'    Exit Sub
'End If

If ListView3.ListItems.Count = 0 Or Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

With ListView3
    TxtHargaNama = .SelectedItem
    TxtHargaBahan = .SelectedItem.SubItems(1)
    TxtHargaRp = .SelectedItem.SubItems(2)
    TxtHargaID = .SelectedItem.SubItems(3)
    MsgBox "Data " & TxtHargaNama & " aktif!", vbInformation, "Informasi"
    TxtHargaID.SetFocus
    .SetFocus
    .HideSelection = False
    .SelectedItem = .FindItem(.SelectedItem.Index)
End With
End Sub

Private Sub Img1_add_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
With FormInputBahan
    .Tombol.Caption = "Add"
    .show
End With
End Sub

Private Sub Img1_edit_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtBahanID = 0 Then: MsgBox "Pilih bahan pada [Database Bahan] terlebih dahulu!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub
    
Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_bahan WHERE ID=" & TxtBahanID, cn, adOpenDynamic, adLockReadOnly, adCmdText
With FormInputBahan
    .TxtBahan = rs!Bahan
    .TxtLebar = rs!L
    .TxtPanjang = rs!p
    .TxtHarga = rs!Harga
    .CbRumus = rs!Rumus
    .TxtID = TxtBahanID
    .Tombol.Caption = "Edit"
    .show
End With
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img1_edit_MouseDown"
End Sub

Private Sub Img1_del_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtBahanID = 0 Then: MsgBox "Pilih bahan pada [Database Bahan] terlebih dahulu!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub
If MsgBox("Hapus database " & TxtBahanNama & " ?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub

'cek tbl_harga
Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT COUNT(ID_Bahan) AS prd FROM tbl_harga WHERE ID_Bahan=" & TxtBahanID, cn, adOpenStatic, adLockReadOnly, adCmdText

If Not rs.EOF Then
    If rs!prd > 0 Then
        If MsgBox("Peringatan!" & vbNewLine & "Terdapat [" & rs!prd & "] data [" & TxtBahanNama & "]" & vbNewLine & "Yang akan dihapus pada database harga!", vbYesNo + vbQuestion, "Konfirmasi") = vbYes Then
            'hapus tbl_harga
            cn.Execute "DELETE * FROM tbl_harga WHERE ID_Bahan=" & TxtBahanID & ""
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            MsgBox "Database harga [" & TxtBahanNama & "] berhasil dihapus!", vbInformation, "Informasi"
            Call DataHarga
        Else
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            Exit Sub
        End If
    End If
Else
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
End If

'hapus tbl_bahan
Set cn = Module3.db_umum()
cn.Execute "DELETE * FROM tbl_bahan WHERE ID=" & TxtBahanID & ""
cn.Close: Set cn = Nothing
MsgBox "Database bahan [" & TxtBahanNama & "] berhasil dihapus!", vbInformation, "Informasi"
Call DataBahan

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img1_del_MouseDown"
End Sub

Private Sub Img1_refresh_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call DataBahan
End Sub
'#----- End database Bahan -----#

Private Sub Img2_add_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
FormInputKsn.show
End Sub

Private Sub Img2_edit_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtKsnID = 0 Then
    MsgBox "Pilih nama pada [Database Konsumen] terlebih dahulu!", vbExclamation, "Peringatan"
    Exit Sub
End If

If Module3.cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_konsumen WHERE ID=" & TxtKsnID, cn, adOpenStatic, adLockReadOnly, adCmdText
With FormInputKsn
    .TxtKsnID = rs!ID
    .TxtKsnNama = rs!Nama
    .TxtKsnWa = rs!Whatsapp
    .CbKsnKategori = rs!Kategori
    .TxtKsnMember = rs!Member
    .Tombol.Caption = "Edit"
    .show
End With
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img2_edit_MouseDown"
End Sub

Private Sub Img2_del_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtKsnID = 0 Then: MsgBox "Pilih nama pada [Database Konsumen] terlebih dahulu!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub
If MsgBox("Hapus database " & TxtKsnNama & " ?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub

'cek tbl_harga
Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT COUNT(ID_Nama) AS nama FROM tbl_harga WHERE ID_Nama=" & TxtKsnID, cn, adOpenStatic, adLockReadOnly, adCmdText

If Not rs.EOF Then
    If rs!Nama > 0 Then
        If MsgBox("Peringatan!" & vbCrLf & "Terdapat [" & rs!Nama & "] data [" & TxtKsnNama & "]" & vbCrLf & "Yang akan dihapus pada database harga!", vbYesNo + vbQuestion, "Konfirmasi") = vbYes Then
            'hapus tbl_harga
            cn.Execute "DELETE * FROM tbl_harga WHERE ID_Nama=" & TxtKsnID & ""
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            MsgBox "Database harga [" & TxtKsnNama & "] berhasil dihapus!", vbInformation, "Informasi"
            Call DataHarga
        Else
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            Exit Sub
        End If
    End If
Else
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
End If

'hapus tbl_konsumen
Set cn = Module3.db_umum()
cn.Execute "DELETE * FROM tbl_konsumen WHERE ID=" & TxtKsnID & ""
cn.Close: Set cn = Nothing
MsgBox "Database konsumen [" & TxtKsnNama & "] berhasil dihapus!", vbInformation, "Informasi"
Call DataKonsumen

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img2_del_MouseDown"
End Sub

Private Sub Img2_refresh_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call DataKonsumen
End Sub
'#----- End database konsumen -----#

Private Sub Img3_add_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
ThisWorkbook.Activate
If TxtBahanID = 0 Then
    MsgBox "Pilih bahan pada [Database Bahan] terlebih dahulu!", vbExclamation, "Peringatan"
    Exit Sub
End If

If TxtKsnID = 0 Then
    MsgBox "Pilih nama pada [Database Konsumen] terlebih dahulu!", vbExclamation, "Peringatan"
    Exit Sub
End If

With FormInputHarga
    .TxtHargaNama = TxtKsnNama
    .TxtHargaBahan = TxtBahanNama
    .TxtBahanRp = TxtBahanRp
    .TxtHargaRp = ""
    .Tombol.Caption = "Add"
    .show
End With
End Sub

Private Sub Img3_edit_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtHargaID = 0 Then: MsgBox "Pilih nama pada [Database Harga] terlebih dahulu!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Harga FROM tbl_bahan WHERE Bahan='" & TxtHargaBahan & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then FormInputHarga.TxtBahanRp = Format(rs!Harga, "#,##0")
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With FormInputHarga
    .TxtHargaNama = TxtHargaNama
    .TxtHargaBahan = TxtHargaBahan
    .TxtHargaRp = CDbl(TxtHargaRp)
    .Tombol.Caption = "Edit"
    .show
End With

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img3_edit_MouseDown"
End Sub

Private Sub Img3_del_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtHargaID = 0 Then: MsgBox "Pilih nama pada [Database Harga] terlebih dahulu!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

'hapus tbl_harga
If MsgBox("Hapus database harga?" & vbCrLf & "Nama : " & TxtHargaNama & vbCrLf & "Bahan : " & TxtHargaBahan & vbCrLf & "Harga : " & TxtHargaRp, vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
Set cn = Module3.db_umum()
cn.Execute "DELETE * FROM tbl_harga WHERE ID=" & TxtHargaID & ""
cn.Close: Set cn = Nothing
MsgBox "Database harga [" & TxtHargaNama & "] berhasil dihapus!", vbInformation, "Informasi"
Call DataHarga

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.Img3_del_MouseDown"
End Sub

Private Sub Img3_refresh_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call DataHarga
End Sub
'#----- End database harga -----#

Sub DataBahan()
On Error GoTo Salah
With ListView1
    .ListItems.Clear
    .ColumnHeaders.Clear
    .ColumnHeaders.Add , , "Bahan", 120, lvwColumnLeft
    .ColumnHeaders.Add , , "Lebar", 40, lvwColumnCenter
    .ColumnHeaders.Add , , "Panjang", 45, lvwColumnCenter
    .ColumnHeaders.Add , , "Harga", 55, lvwColumnRight '5
    .ColumnHeaders.Add , , "Rumus", 40, lvwColumnCenter
    .ColumnHeaders.Add , , "ID", 25, lvwColumnCenter
End With

TxtBahanNama = "Null"
TxtBahanRp = 0
TxtBahanID = 0


Call ModAnimasi.show_loading("Mengambil database harga... ")


Set cn = Module3.db_umum
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_bahan", cn, adOpenStatic, adLockReadOnly

Dim list As ListItem
Do While Not rs.EOF
    Set list = ListView1.ListItems.Add(, , rs!Bahan)
    list.SubItems(1) = rs!L
    list.SubItems(2) = rs!p
    list.SubItems(3) = Format(rs!Harga, "#,##0")
    list.SubItems(4) = rs!Rumus
    list.SubItems(5) = rs!ID
    rs.MoveNext
Loop
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With ListView1.ListItems
    If .Count > 0 Then
        .item(1).Selected = True
        .item(1).EnsureVisible
    Else
        MsgBox "Pencarian database harga tidak ada atau kosong!", vbExclamation, "Peringatan"
    End If
End With
ThisWorkbook.Activate

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.DataBahan"
End Sub

Sub DataKonsumen()
On Error GoTo Salah
ListView2.ListItems.Clear
With ListView2.ColumnHeaders
    .Clear
    .Add , , "Nama", 110, lvwColumnLeft
    .Add , , "Whatsapp", 90, lvwColumnCenter
    .Add , , "Kategori", 50, lvwColumnCenter
    .Add , , "Member", 60, lvwColumnCenter
    .Add , , "ID", 25, lvwColumnCenter
End With

TxtKsnNama = "Null"
TxtKsnID = 0


Call ModAnimasi.show_loading("Mengambil database konsumen... ")


Set cn = Module3.db_umum
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_konsumen", cn, adOpenStatic, adLockReadOnly

Dim list As ListItem
Do While Not rs.EOF
    Set list = ListView2.ListItems.Add(, , rs!Nama)
    list.SubItems(1) = IIf(IsNull(rs!Whatsapp), "", rs!Whatsapp)
    list.SubItems(2) = rs!Kategori
    list.SubItems(3) = IIf(IsNull(rs!Member), "", rs!Member)
    list.SubItems(4) = rs!ID
    rs.MoveNext
Loop
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With ListView2.ListItems
    If .Count > 0 Then
        .item(1).Selected = True
        .item(1).EnsureVisible
    Else
        MsgBox "Pencarian database konsumen tidak ada atau kosong!", vbExclamation, "Peringatan"
    End If
End With
ThisWorkbook.Activate

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.DataKonsumen"
End Sub

Sub DataHarga()
On Error GoTo Salah
ListView3.ListItems.Clear
With ListView3.ColumnHeaders
    .Clear
    .Add , , "Nama", 100, lvwColumnLeft
    .Add , , "Bahan", 110, lvwColumnLeft
    .Add , , "Harga", 55, lvwColumnRight
    .Add , , "ID", 25, lvwColumnCenter
End With

TxtHargaNama = "Null"
TxtHargaBahan = "Null"
TxtHargaRp = 0
TxtHargaID = 0


Call ModAnimasi.show_loading("Mengambil database harga... ")


Set cn = Module3.db_umum
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM Query1", cn, adOpenStatic, adLockReadOnly
Dim list As ListItem
Do While Not rs.EOF
    Set list = ListView3.ListItems.Add(, , rs!Nama)
    list.SubItems(1) = rs!Bahan
    list.SubItems(2) = Format(rs!Harga, "#,##0")
    list.SubItems(3) = rs!ID
    rs.MoveNext
Loop
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With ListView3.ListItems
    If .Count > 0 Then
        .item(1).Selected = True
        .item(1).EnsureVisible
    Else
        MsgBox "Pencarian database harga tidak ada atau kosong!", vbExclamation, "Peringatan"
    End If
End With

'Dim item As ListItem
'Dim c As Long
'For c = 1 To ListView3.ListItems.Count
'    Set item = ListView3.ListItems.item(c)
'
'    With ListView3.ListItems.item(c)
'        .Selected = True
'        .EnsureVisible
'    End With
'Next c
ThisWorkbook.Activate

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormUmum.DataHarga"
End Sub

