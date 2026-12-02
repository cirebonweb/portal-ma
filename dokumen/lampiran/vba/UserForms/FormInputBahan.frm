Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Private Sub UserForm_Initialize()
CbRumus.list = Array("1", "2")
If Tombol.Caption = "Add" Then CbRumus = 1
End Sub

Private Sub TxtBahan_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtBahan.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub TxtHarga_Change()
If Trim(TxtHarga) = "" Then TxtHarga = "0"
TxtHarga = Format(TxtHarga, "#,##0")
End Sub

Private Sub TxtHarga_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, TxtHarga.Text, "-") > 0 Or _
           TxtHarga.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, TxtHarga.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub TxtHarga_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If KeyCode = 8 Then TxtHarga = "0" 'spasi
End Sub

Private Sub CbRumus_Change()
If CbRumus = 1 Then
    LblRumus1.Visible = True
    LblRumus2.Visible = False
Else
    LblRumus1.Visible = False
    LblRumus2.Visible = True
End If
End Sub

Private Sub Tombol_Click()
On Error GoTo Salah
If TxtBahan = "" Or TxtLebar = "" Or TxtPanjang = "" Or TxtHarga = "0" Then: MsgBox "Semua kolom wajib diisi!", vbCritical, "Error": Exit Sub
If Module3.cek_db_umum() = "False" Then: MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error": Exit Sub

If Tombol.Caption = "Add" Then
    Set cn = Module3.db_umum()
    cn.Execute "INSERT INTO tbl_bahan (Bahan,L,P,Harga,Rumus) VALUES " _
    & "('" & TxtBahan & "','" & TxtLebar & "','" & TxtPanjang & "','" & TxtHarga & "','" & CbRumus & "')"
    cn.Close: Set cn = Nothing
    
    Me.Hide
    MsgBox "Berhasil menyimpan dabatase bahan.", vbInformation, "Informasi"
    Call FormUmum.DataBahan
    TxtBahan = ""
    TxtHarga = 0
    TxtLebar = 1
    TxtPanjang = 1
    CbRumus = 1
    Me.show
Else
    Set cn = Module3.db_umum()
    cn.Execute "Update tbl_bahan SET Bahan='" & TxtBahan & "', L='" & TxtLebar & "', P='" & TxtPanjang & "', " _
    & "Harga='" & TxtHarga & "', Rumus='" & CbRumus & "' WHERE ID=" & TxtID & ""
    cn.Close: Set cn = Nothing
    
    MsgBox "Berhasil memperbaharui dabatase bahan.", vbInformation, "Informasi"
    Unload Me
    Call FormUmum.DataBahan
End If

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err.Number = -2147217900 Then
        MsgBox "Nama bahan sudah ada!", vbCritical, "Error"
        TxtBahan.SetFocus
        Exit Sub
    End If
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "FormInputBahan.Tombol_Click"
End Sub

Private Sub UserForm_Deactivate()
    Unload Me
End Sub
