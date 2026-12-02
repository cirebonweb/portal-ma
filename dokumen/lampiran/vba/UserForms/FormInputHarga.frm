Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Private Sub UserForm_Initialize()
'If Tombol.Caption = "Add" Then
'    With FormUmum
'        TxtBahan = .TxtBahanNama
'        TxtKsn = .TxtKsnNama
'    End With
'    TxtHargaRp = ""
'Else
'    With FormUmum
'        TxtBahan = .TxtHargaBahan
'        TxtKsn = .TxtHargaNama
'        TxtHargaRp = .TxtHargaRp
'    End With
'End If
End Sub

Private Sub TxtHargaRp_Change()
On Error Resume Next
TxtHargaRp = Format(TxtHargaRp, "#,##0")
End Sub

Private Sub TxtHargaRp_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, TxtHargaRp.Text, "-") > 0 Or _
           TxtHargaRp.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, TxtHargaRp.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub TxtHargaRp_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If KeyCode = 8 Then TxtHargaRp = 0 'spasi
End Sub

Private Sub Tombol_Click()
On Error GoTo Salah
If TxtHargaRp = "" Or TxtHargaRp = "0" Then: MsgBox "Input harga tidak boleh kosong atau nol!", vbExclamation, "Peringatan": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

Set cn = Module3.db_umum()
If Tombol.Caption = "Add" Then
    rs.CursorLocation = adUseClient
    rs.Open "SELECT ID FROM tbl_harga WHERE ID_Nama=" & FormUmum.TxtKsnID & " AND ID_Bahan=" & FormUmum.TxtBahanID, cn, adOpenStatic, adLockReadOnly
    If Not rs.EOF Then
        MsgBox "Duplikat entri database harga." & vbCrLf & "Id: " & rs!ID & vbCrLf & "Nama: " & TxtHargaNama & vbCrLf & "Bahan: " & TxtHargaBahan, vbCritical, "Error"
        rs.Close: Set rs = Nothing
        cn.Close: Set cn = Nothing
        Exit Sub
    End If
    rs.Close: Set rs = Nothing
    cn.Execute "INSERT INTO tbl_harga (ID_Nama,ID_Bahan,Harga) VALUES " _
    & "('" & FormUmum.TxtKsnID & "','" & FormUmum.TxtBahanID & "','" & CDbl(TxtHargaRp) & "')"
    MsgBox "Berhasil menyimpan dabatase harga.", vbInformation, "Informasi"
Else
    cn.Execute "UPDATE tbl_harga SET Harga='" & CDbl(TxtHargaRp) & "' WHERE ID=" & FormUmum.TxtHargaID & ""
    MsgBox "Berhasil memperbaharui dabatase harga.", vbInformation, "Informasi"
End If

cn.Close: Set cn = Nothing
Unload Me
Call FormUmum.DataHarga

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormInputHarga.Tombol_Click"
End Sub

Private Sub UserForm_Deactivate()
    Unload Me
End Sub
