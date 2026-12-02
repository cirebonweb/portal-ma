Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Private Sub UserForm_Initialize()
CbKsnKategori.list = Array("Corporate", "Retail")
End Sub

Private Sub UserForm_Deactivate()
Unload Me
End Sub

Private Sub TxtKsnNama_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtKsnNama.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub CbKsnKategori_Change()
Tombol.SetFocus
End Sub

Private Sub Tombol_Click()
On Error GoTo Salah
If TxtKsnNama = "" Then
    MsgBox "Bidang nama tidak boleh kosong!", vbExclamation, "Peringatan"
    TxtKsnNama.SetFocus
    Exit Sub
End If
If CbKsnKategori = "" Then: MsgBox "Bidang Kategori tidak boleh kosong!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

Set cn = Module3.db_umum()
If Tombol.Caption = "Add" Then
    rs.CursorLocation = adUseClient
    rs.Open "SELECT ID,Nama,Kategori FROM tbl_konsumen WHERE Nama='" & TxtKsnNama & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
    If Not rs.EOF Then
        MsgBox "Duplikat entri database konsumen." & vbCrLf & "Id: " & rs!ID & vbCrLf & "Nama: " & rs!Nama & vbCrLf & "Kategori: " & rs!Kategori, vbCritical, "Error"
        rs.Close: Set rs = Nothing
        cn.Close: Set cn = Nothing
        Exit Sub
    End If
    rs.Close: Set rs = Nothing
    
    cn.Execute "INSERT INTO tbl_konsumen (Nama,Whatsapp,Kategori,Member) VALUES " _
    & "('" & TxtKsnNama & "','" & TxtKsnWa & "','" & CbKsnKategori & "','" & TxtKsnMember & "')"
    cn.Close: Set cn = Nothing
    
    Me.Hide
    MsgBox "Berhasil menyimpan dabatase konsumen.", vbInformation, "Informasi"
    Call FormUmum.DataKonsumen
    TxtKsnNama = ""
    TxtKsnWa = ""
    CbKsnKategori.ListIndex = -1
    TxtKsnMember = ""
    TxtKsnID = 0
    Me.show
Else
    cn.Execute "Update tbl_konsumen SET Nama='" & TxtKsnNama & "', Whatsapp='" & TxtKsnWa & "', " _
    & "Kategori='" & CbKsnKategori & "', Member='" & TxtKsnMember & "' WHERE ID=" & TxtKsnID & ""
    cn.Close: Set cn = Nothing
    
    MsgBox "Berhasil memperbaharui dabatase konsumen.", vbInformation, "Informasi"
    Unload Me
    Call FormUmum.DataKonsumen
End If

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err.Number = -2147217900 Then
        MsgBox "Nama konsumen sudah ada!", vbCritical, "Error"
        TxtKsnNama.SetFocus
        Exit Sub
    End If
If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormInputKsn.Tombol_Click"
End Sub


