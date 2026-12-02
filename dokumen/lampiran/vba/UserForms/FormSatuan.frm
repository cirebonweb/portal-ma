Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Private Sub UserForm_Initialize()
Call LoadData
End Sub

Private Sub TxtSatuanNama_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtSatuanNama.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub ListView1_DblClick()
ThisWorkbook.Activate

If ListView1.ListItems.Count = 0 Or Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

With ListView1
    TxtSatuanID = .SelectedItem
    TxtSatuanNama = .SelectedItem.SubItems(1)
End With

ImgAdd.Visible = False
ImgEdit.Visible = True
ImgDel.Visible = True
End Sub

Private Sub ImgAdd_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtSatuanNama = "" Then: MsgBox "Bidang nama tidak boleh kosong!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_satuan WHERE Nama='" & TxtSatuanNama & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    MsgBox "Duplikat entri database satuan." & vbCrLf & "Id: " & rs!ID & vbCrLf & "Nama: " & rs!Nama, vbCritical, "Error"
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    Exit Sub
End If
rs.Close: Set rs = Nothing
    
cn.Execute "INSERT INTO tbl_satuan (Nama) VALUES " & "('" & TxtSatuanNama & "')"
cn.Close: Set cn = Nothing
MsgBox "Berhasil menyimpan dabatase satuan.", vbInformation, "Informasi"
Call LoadData

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormSatuan.ImgAdd_MouseDown"
End Sub

Private Sub ImgEdit_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtSatuanNama = "" Then: MsgBox "Bidang nama tidak boleh kosong!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

Set cn = Module3.db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_satuan WHERE Nama='" & TxtSatuanNama & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    MsgBox "Tidak ada perubahan entri database satuan." & vbCrLf & "Id: " & rs!ID & vbCrLf & "Nama: " & rs!Nama, vbExclamation, "Peringatan"
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    Exit Sub
End If
rs.Close: Set rs = Nothing

cn.Execute "UPDATE tbl_satuan SET Nama='" & TxtSatuanNama & "' WHERE ID=" & TxtSatuanID & ""
cn.Close: Set cn = Nothing
MsgBox "Berhasil menghapus dabatase satuan.", vbInformation, "Informasi"
Call LoadData

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormSatuan.ImgEdit_MouseDown"
End Sub

Private Sub ImgDel_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error GoTo Salah
ThisWorkbook.Activate
If TxtSatuanNama = "" Then: MsgBox "Bidang nama tidak boleh kosong!", vbExclamation, "Peringatan": Exit Sub
If MsgBox("Hapus database " & TxtSatuanNama & " ?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error""Exit Sub"

Set cn = Module3.db_umum()
cn.Execute "DELETE * FROM tbl_satuan WHERE ID=" & TxtSatuanID
cn.Close: Set cn = Nothing
MsgBox "Berhasil memperbaharui dabatase satuan.", vbInformation, "Informasi"
Call LoadData

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormSatuan.ImgDel_MouseDown"
End Sub

Private Sub ImgLoad_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call LoadData
End Sub

Private Sub LoadData()
On Error GoTo Salah
With ListView1
    .ListItems.Clear
    .ColumnHeaders.Clear
    .ColumnHeaders.Add , , "ID", 30, lvwColumnLeft
    .ColumnHeaders.Add , , "Nama", 65, lvwColumnLeft
End With

TxtSatuanID = 0
TxtSatuanNama = ""
ImgAdd.Visible = True
ImgEdit.Visible = False
ImgDel.Visible = False

Set cn = Module3.db_umum
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM tbl_satuan", cn, adOpenStatic, adLockReadOnly, adCmdText
Dim list As ListItem
Do While Not rs.EOF
    Set list = ListView1.ListItems.Add(, , rs!ID)
    list.SubItems(1) = rs!Nama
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
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormSatuan.LoadData"
End Sub
