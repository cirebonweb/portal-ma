Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset
Dim AppNota As Worksheet
Dim ir As Integer
'https://www.spreadsheet1.com/office-excel-ribbon-imagemso-icons-gallery-page-01.html
'https://excelbaby.com/learn/more-than-10-ways-to-speed-up-macros/
'https://cloudconvert.com/png-to-gif

Private Sub UserForm_Initialize()
    Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
    
    MultiPage1.value = 0
    MultiPage2.value = 0
    
    Dim i As Integer
    Dim tahunSekarang As Integer: tahunSekarang = Year(Date)
    With CbTahun
        .Clear
        For i = 2023 To tahunSekarang
            .AddItem i
        Next i
    End With

    CbBulan.list = Array("Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Augustus", "September", "Oktober", "November", "Desember")
    CbFilter.list = Array("Nota", "Tanggal", "Nama", "Status", "Barang")
    
    NotaBarangStatus.list = Array("Belum", "Sudah")
    NotaBayarMetod1.list = Array("Tunai", "Transfer")
    NotaBayarMetod2.list = Array("Tunai", "Transfer")
    CbRptOpsi.list = Array("Pemasukan", "Pengeluaran")
    
    Call Module3.dbKonsumen_Load
    Call Module3.dbBahan_Load
        
    Set cn = Module3.db_umum()
    rs.Open "SELECT Nama FROM tbl_satuan", cn, adOpenStatic, adLockReadOnly, adCmdText
    Do While Not rs.EOF
        CbRptSatuan.AddItem rs!Nama
        rs.MoveNext
    Loop
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    
    Call resetTahun
    TxtDateTgl = AppNota.Range("K3").Text
    If AppNota.Range("G3") <> "" Then Call Module3.nota_clear
    Call Module1.NotaCariData
End Sub

Private Sub UserForm_Activate()
ThisWorkbook.Activate
End Sub

Private Sub Kalkulasi_Ribuan()
    On Error Resume Next
    Dim ukuran, hasil, rumus1, rumus2 As Double
    ukuran = CDbl(InputLebar) * CDbl(InputPanjang) * CDbl(InputQty)
    hasil = CDbl(InputHarga) / 2
    rumus1 = ukuran * CDbl(InputHarga)
    rumus2 = CDbl(InputQty) * CDbl(InputHarga)
    LxP.Caption = ukuran & " meter"
    
    If RumusBahan = 1 Then
        SimulasiJumlah = rumus1
        If ukuran <= "0.5" Then
           InputJumlah = Application.RoundUp(hasil, -3)
        ElseIf ukuran > "0.5" And ukuran < 1 Then
           InputJumlah = CDbl(InputHarga)
        ElseIf ukuran >= 1 Then
            InputJumlah = Application.RoundUp(rumus1, -3)
        End If
    Else
        SimulasiJumlah = rumus2
        InputJumlah = Application.RoundUp(rumus2, -3)
    End If
End Sub

Private Sub Kalkulasi()
    On Error Resume Next
    Dim ukuran As Double, hasil As Double, rumus1 As Double, rumus2 As Double
    
    ukuran = CDbl(InputLebar) * CDbl(InputPanjang) * CDbl(InputQty)
    hasil = CDbl(InputHarga) / 2
    rumus1 = ukuran * CDbl(InputHarga)
    rumus2 = CDbl(InputQty) * CDbl(InputHarga)
    
    LxP.Caption = ukuran & " meter"
    
    If RumusBahan = 1 Then
        SimulasiJumlah = rumus1
        If ukuran <= 0.5 Then
            InputJumlah = Application.RoundUp(hasil / 500, 0) * 500
        ElseIf ukuran > 0.5 And ukuran < 1 Then
            InputJumlah = Application.RoundUp(CDbl(InputHarga) / 500, 0) * 500
        ElseIf ukuran >= 1 Then
            InputJumlah = Application.RoundUp(rumus1 / 500, 0) * 500
        End If
    Else
        SimulasiJumlah = rumus2
        InputJumlah = Application.RoundUp(rumus2 / 500, 0) * 500
    End If
End Sub

Private Sub NotaStatus_Change()
Call Module1.NotaStatusWarna
End Sub

Private Sub NotaNomor_Change()
On Error Resume Next
ThisWorkbook.Sheets("Nota").Range("G3") = NotaNomor
End Sub

Private Sub NotaTanggal_Change()
If IsDate(NotaTanggal.value) Then
    ThisWorkbook.Sheets("Nota").Range("G4").value = CDate(NotaTanggal.value)
    'NotaTahun.value = Year(CDate(NotaTanggal.value))
    NotaTanggal = Format(NotaTanggal, "dd mmmm yyyy")
End If
End Sub

Private Sub NotaTanggal_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If Not NotaNomor = "" And BtnNotaBaru.Caption = "Edit Nota" Then
    Dim dateVariable As Date
    dateVariable = CalendarForm.GetDate
    If dateVariable <> 0 Then NotaTanggal = dateVariable
    If NotaTanggalCek.Visible = False Then NotaTanggalCek.Visible = True
End If
End Sub

Private Sub NotaNama_Change()
On Error Resume Next
ThisWorkbook.Sheets("Nota").Range("G5") = NotaNama
End Sub

Private Sub NotaNama_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If Not NotaNama = "" Then If KeyCode = 13 Then Call Module3.dbKonsumen_Get 'enter
End Sub

Private Sub NotaNama_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If NotaNama.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub NotaWa_Change()
ThisWorkbook.Sheets("Nota").Range("G6") = NotaWa
End Sub

Private Sub NotaWaSend_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If NotaWa = "" Then MsgBox "Nomor Whatsapp tidak boleh kosong!", vbCritical, "Error": Exit Sub
Call Module1.NotaKirimWa
End Sub

'Start input isi nota
Private Sub InputTema_Change()
On Error Resume Next
If InputTema.Locked = False Then If Trim(InputTema) = "" Then InputTema = "Spanduk"
ThisWorkbook.Sheets("Nota").Range("K10") = InputTema
End Sub

Private Sub InputTema_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If InputTema.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub RumusBahan_Change()
If RumusBahan = 0 Then Exit Sub
If RumusBahan = 1 Then
    LblInputLebar.BackColor = &HFFFFFF
    LblInputPanjang.BackColor = &HFFFFFF
Else
    LblInputLebar.BackColor = &HFFFFC0
    LblInputPanjang.BackColor = &HFFFFC0
End If
End Sub

Private Sub RumusBahan_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
If RumusBahan.BackColor = &HFFFFFF Then If RumusBahan = 1 Then RumusBahan = 2 Else RumusBahan = 1
End Sub

Private Sub InputBahan_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If Not InputBahan = "" Then If KeyCode = 13 Then Call Module3.dbBahan_Get 'enter
End Sub

Private Sub InputBahan_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If InputBahan.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub InputLebar_Change()
Call Kalkulasi
If InputLebar.Locked = False Then If Trim(InputLebar) = "" Then InputLebar = "0"
End Sub

Private Sub InputPanjang_Change()
Call Kalkulasi
If InputPanjang.Locked = False Then If Trim(InputPanjang) = "" Then InputPanjang = "0"
End Sub

Private Sub InputQty_Change()
Call Kalkulasi
If InputQty.Locked = False Then If Trim(InputQty) = "" Or InputQty = "0" Then InputQty = "1"
End Sub

Private Sub InputQty_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, InputQty.Text, "-") > 0 Or _
           InputQty.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, InputQty.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub HargaDasar_Change()
HargaDasar = Format(HargaDasar, "#,##0")
End Sub

Private Sub InputHarga_Change()
Call Kalkulasi
If InputHarga.Locked = False Then If Trim(InputHarga) = "" Then InputHarga = "0"
InputHarga = Format(InputHarga, "#,##0")
End Sub

Private Sub InputHarga_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, InputHarga.Text, "-") > 0 Or _
           InputHarga.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, InputHarga.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub InputHarga_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If KeyCode = 8 Then InputHarga = 0 'spasi
End Sub

Private Sub SimulasiJumlah_Change()
On Error Resume Next
SimulasiJumlah = Format(SimulasiJumlah, "#,##0")
End Sub

Private Sub InputJumlah_Change()
On Error Resume Next
If InputJumlah.Locked = False Then If Trim(InputJumlah) = "" Then InputJumlah = "0"
InputJumlah = Format(InputJumlah, "#,##0")
End Sub

Private Sub InputJumlah_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, InputJumlah.Text, "-") > 0 Or _
           InputJumlah.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, InputJumlah.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub
'End input isi nota

Private Sub BtnNotaBaru_Click()
If BtnNotaRekapDel1.Visible = True Or BtnNotaRekapDel2.Visible = True Then
    If Module3.cek_db_laporan() = "False" Then
        MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
        Exit Sub
    End If

    If Module3.cek_laporan() = "False" Then
        MsgBox "Database laporan hari ini tidak ada!" & vbNewLine & "Buka kembali form dan generate laporan!", vbCritical, "Error"
        Call Module1.NotaResetBtn
        Call MenuLaporan_Click
        Exit Sub
    End If
End If
Call Module1.NotaBaru
End Sub

Private Sub BtnInputAdd_Click()
On Error GoTo Salah

Dim Rng As Range
Set AppNota = ThisWorkbook.Sheets("Nota")

If BtnInputAdd.Caption = "Add" Then
    If Not AppNota.Range("B18") = "" Then
        MsgBox "Tidak dapat melakukan aksi." + vbNewLine + "Kolom nota sudah penuh!", vbExclamation, "Peringatan"
        Exit Sub
    End If

    Call Module1.NotaInputEnable
    InputTema = "Spanduk"
    If InputBahan.ListCount > 0 Then InputBahan.ListIndex = 0
    If Not InputBahan = "" Then Call Module3.dbBahan_Get
    BtnInputAdd.Caption = "Input"
    InputTema.SetFocus
Else 'Input Add
    If NotaNama.value = "" Then
        MsgBox "Nama konsumen wajib di isi", vbCritical, "Error"
        Exit Sub
    End If
    
    If InputTema = "" Or InputBahan = "" Or InputLebar = "" Or InputPanjang = "" Or InputQty = "" Or InputHarga = "" Or InputJumlah = "" Then
        MsgBox "Kolom Tema/Materi, Qty, Harga dan Jumlah wajib di isi", vbCritical, "Error"
        Exit Sub
    End If
    
    Set Rng = AppNota.Range("B9:H18").Find(What:=InputTema.Text, LookIn:=xlValues, LookAt:=xlWhole)
    If Not Rng Is Nothing Then
        MsgBox "Tema/Materi tidak boleh sama!" + vbNewLine + "Gunakan angka atau huruf dibelakang Tema/Materi.", vbCritical, "Error"
        Exit Sub
    End If
    
    If Module3.cek_db_nota() = "False" Then
        MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
        Exit Sub
    End If
    
    Set cn = Module3.db_nota()
    Dim sql As String
    sql = "INSERT INTO nota_isi (Nota,Tema,Bahan,L,P,Qty,Harga,Subtotal) VALUES " _
    & "('" & NotaNomor & "','" & InputTema & "','" & InputBahan & "'," _
    & "'" & CDbl(InputLebar) & "','" & CDbl(InputPanjang) & "'," _
    & "'" & CDbl(InputQty) & "','" & CDbl(InputHarga) & "','" & CDbl(InputJumlah) & "')"
    cn.Execute (sql)
    cn.Close: Set cn = Nothing

    AppNota.Range("B9:H18").Activate
    Dim i As Long
    Do While IsEmpty(ActiveCell.Offset(i, 0)) = False
      i = i + 1
    Loop
    
    Application.ScreenUpdating = False
        ActiveCell.Offset(i, 0).value = InputTema
        ActiveCell.Offset(i, 1).value = InputBahan
        ActiveCell.Offset(i, 2).value = CDbl(InputLebar)
        ActiveCell.Offset(i, 3).value = CDbl(InputPanjang)
        ActiveCell.Offset(i, 4).value = CDbl(InputQty)
        ActiveCell.Offset(i, 5).value = CDbl(InputHarga)
        ActiveCell.Offset(i, 6).value = CDbl(InputJumlah)
        AppNota.Range("G3").Select
    Application.ScreenUpdating = True
    
    
    Call ModAnimasi.show_loading("Simpan data input nota " & Range("G3") & " ")
    
    
    Call Module1.NotaInputDisable
    BtnNotaReset.Enabled = False
End If

Exit Sub
Salah:
If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
Set rs = Nothing
If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
Set cn = Nothing
If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "UserForm1.BtnInputAdd_Click"""
Exit Sub
End Sub

Private Sub BtnInputEdit_Click()
On Error GoTo Salah
Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

If BtnInputEdit.Caption = "Edit" Then
    Call Module1.NotaInputEnable
    InputTema.SetFocus
    BtnInputEdit.Caption = "Input"
    Call Module3.dbBahan_GetRumus
Else 'Input = Edit
    If InputTema = "" Or InputBahan = "" Or InputLebar = "" Or InputPanjang = "" Or InputQty = "" Or InputHarga = "" Or InputJumlah = "" Then
        MsgBox "Kolom Tema/Materi, Qty, Harga dan Jumlah Wajib di Isi", vbCritical, "Error"
        Exit Sub
    End If
    
    If InputHarga = 0 Then
        MsgBox "Input harga tidak boleh kosong atau null!", vbCritical, "Error"
        InputHarga.SetFocus
        Exit Sub
    End If
    
    Cells(ActiveCell.Row, 2).value = InputTema.value
    If AppNota.Range("K11").value >= 2 Then
        MsgBox "Tema/judul tidak boleh sama! Gunakan angka atau huruf dibelakang tema/judul!", vbExclamation, "Peringatan!"
        Cells(ActiveCell.Row, 2).value = AppNota.Range("K9").value
        InputTema.value = AppNota.Range("K9").value
        ListBox1.Selected(NotaListIndex) = True
        'ListBox1.Selected(ListBox1.ListIndex) = False
        Exit Sub
    End If
    
    If Module3.cek_db_nota() = "False" Then
        MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
        Exit Sub
    End If
    
    Set cn = Module3.db_nota()
    Dim sql As String
    sql = "UPDATE nota_isi SET" _
        & " Tema='" & InputTema & "', Bahan='" & InputBahan & "', L='" & CDbl(InputLebar) & "', P='" & CDbl(InputPanjang) & "'," _
        & " Qty='" & CDbl(InputQty) & "', Harga='" & CDbl(InputHarga) & "', Subtotal='" & CDbl(InputJumlah) & "'" _
        & " WHERE Nota=" & NotaNomor & " AND Tema='" & Range("K9") & "'"
    cn.Execute (sql)
    cn.Close: Set cn = Nothing
   
    Dim sel, i As Long
    i = ActiveSheet.Cells(Rows.Count, "B").End(xlUp).Row
    AppNota.Range("B9:H18" & i).Find(What:=ListBox1.value, LookIn:=xlValues, LookAt:=xlWhole).Activate
    sel = ActiveCell.Row
    
    Application.ScreenUpdating = False
        Cells(sel, 2).value = InputTema
        Cells(sel, 3).value = InputBahan
        Cells(sel, 4).value = CDbl(InputLebar)
        Cells(sel, 5).value = CDbl(InputPanjang)
        Cells(sel, 6).value = CDbl(InputQty)
        Cells(sel, 7).value = CDbl(InputHarga)
        Cells(sel, 8).value = CDbl(InputJumlah)
        AppNota.Range("G3").Select
    Application.ScreenUpdating = True
    
    
    Call ModAnimasi.show_loading("Update data input nota " & Range("G3") & " ")
    
    
    Call Module1.NotaInputDisable
    BtnNotaReset.Enabled = False
End If

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "UserForm1.BtnInputEdit_Click"
End Sub

Private Sub BtnInputDel_Click()
On Error GoTo Salah

If MsgBox("Yakin ingin menghapus data input nota?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
If Module3.cek_db_nota() = "False" Then MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error": Exit Sub

Set AppNota = ThisWorkbook.Sheets("Nota")
If AppNota.Range("B10") = "" Then
    MsgBox "Isi nota tidak boleh kosong!", vbCritical, "Error"
    Call Module1.NotaInputDisable
    Exit Sub
End If

Set cn = Module3.db_nota()
cn.Execute "DELETE * FROM nota_isi WHERE Nota=" & NotaNomor & " AND Tema='" & InputTema & "'"
cn.Close: Set cn = Nothing

Dim sel, i As Long
i = AppNota.Cells(Rows.Count, "B").End(xlUp).Row
AppNota.Range("B9:H18" & i).Find(What:=ListBox1.value, LookIn:=xlValues, LookAt:=xlWhole).Activate
sel = ActiveCell.Row

Application.ScreenUpdating = False
    Cells(sel, 2) = ""
    Cells(sel, 3) = ""
    Cells(sel, 4) = ""
    Cells(sel, 5) = ""
    Cells(sel, 6) = ""
    Cells(sel, 7) = ""
    Cells(sel, 8) = ""
    Range("B9", Range("B9:H18")).Sort Key1:=Range("B9"), Order1:=xlAscending, Header:=xlNo
    AppNota.Range("G3").Select
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Hapus data input nota " & Range("G3") & " ")


Call Module1.NotaInputDisable
BtnNotaReset.Enabled = False

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "UserForm1.BtnInputDel_Click"
End Sub

Private Sub BtnNotaReset_Click()
Call Module1.NotaResetBtn
End Sub

Private Sub BtnNotaPrint_Click()
ThisWorkbook.Sheets("Nota").Activate
Application.CommandBars.ExecuteMso ("PrintPreviewAndPrint")
End Sub

Private Sub ListBox1_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

If ListBox1.value = "" Then
MsgBox "Tidak dapat seleksi area kosong", vbCritical, "Error"
Exit Sub
End If

AppNota.Range("K9") = ListBox1.Column(0)
InputTema.value = ListBox1.Column(0)
InputBahan.value = ListBox1.Column(1)
InputLebar.value = ListBox1.Column(2)
InputPanjang.value = ListBox1.Column(3)
InputQty.value = ListBox1.Column(4)
InputHarga.value = ListBox1.Column(5)
InputJumlah.value = ListBox1.Column(6)
NotaListIndex = ListBox1.ListIndex

Dim i As Long
Dim say
i = ActiveSheet.Cells(Rows.Count, "B").End(xlUp).Row
AppNota.Range("B9:H18").Find(What:=ListBox1.value, LookIn:=xlValues, LookAt:=xlWhole).Activate
say = ActiveCell.Row
AppNota.Range("B" & say & ":H" & say).Select

BtnNotaBaru.Enabled = False
BtnInputAdd.Enabled = False
BtnInputEdit.Enabled = True
BtnInputDel.Enabled = True
BtnNotaReset.Enabled = True
BtnNotaReset.Caption = "Cancel"
End Sub

Private Sub NotaDiskonPersen_Change()
If NotaDiskonPersen = "" Then NotaDiskonPersen = 0
Set AppNota = ThisWorkbook.Sheets("Nota")
With AppNota
    .Range("K4") = NotaDiskonPersen
    NotaDiskonRp.Text = .Range("K5").Text
    NotaDiskon.Text = .Range("H21").Text
    NotaTotal.Text = .Range("H22").Text
    NotaSisa.Text = .Range("H24").Text
End With
End Sub

Private Sub NotaDiskonPersen_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If NotaDiskonPersen.Locked = True Then Exit Sub
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, NotaDiskonPersen.Text, "-") > 0 Or _
           NotaDiskonPersen.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, NotaDiskonPersen.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub NotaDiskonPersen_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If KeyCode = 8 Then NotaDiskonPersen = 0 'spasi
End Sub

Private Sub NotaDiskonPersen_Exit(ByVal Cancel As MSForms.ReturnBoolean)
With NotaDiskonPersen
    If .Locked = False Then
        .Locked = True
        .BackColor = &HFFFFC0
    End If
End With
End Sub

Private Sub NotaDiskonPersen_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
If FrameBtn.Visible = True Then Exit Sub
With NotaDiskonPersen
If .Locked = True Then
    .Locked = False
    .BackColor = &HFFFFFF
Else
    .Locked = True
    .BackColor = &HFFFFC0
End If
End With
End Sub

Private Sub NotaSisa_Change()
Call Module1.NotaStatus
End Sub

'Start status barang
Private Sub NotaBarangStatus_Change()
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")

If NotaBarangStatus = "" Then
    AppNota.Range("C26") = ""
Else
    AppNota.Range("C26") = NotaBarangStatus
End If

If NotaBarangStatus.Locked = True Then Exit Sub
If NotaBarangStatus.ListIndex = 1 Then
    NotaBarangTgl.value = Date
Else
    NotaBarangTgl.value = ""
    AppNota.Range("C27") = ""
End If
End Sub

Private Sub NotaBarangTgl_Change()
Set AppNota = ThisWorkbook.Sheets("Nota")
If NotaBarangTgl = "" Then
    AppNota.Range("C27") = ""
Else
    AppNota.Range("C27").value = CDate(NotaBarangTgl.value)
    NotaBarangTgl = Format(NotaBarangTgl, "dd mmmm yyyy")
End If
End Sub

Private Sub NotaBarangTgl_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error Resume Next
If NotaBarangTgl.Locked = False And NotaBarangStatus = "Sudah" Then
    Dim dateVariable As Date
    dateVariable = CalendarForm.GetDate(SelectedDate:=NotaBarangTgl.value)
    If dateVariable <> 0 Then NotaBarangTgl = dateVariable
End If
End Sub
' End status barang

'Start data pembayaran
Private Sub NotaBayarTgl1_Change()
Set AppNota = ThisWorkbook.Sheets("Nota")
If NotaBayarTgl1 = "" Then
    AppNota.Range("C21") = ""
    NotaBayarThn1 = ""
Else
    AppNota.Range("C21").value = CDate(NotaBayarTgl1.value)
    NotaBayarThn1.value = Year(CDate(NotaBayarTgl1.value))
    NotaBayarTgl1 = Format(NotaBayarTgl1, "dd mmmm yyyy")
End If
End Sub

Private Sub NotaBayarTgl1_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
'On Error Resume Next
If NotaBayarTgl1.BackColor = &HFFFFFF Then
    Dim dateVariable As Date
    dateVariable = CalendarForm.GetDate(SelectedDate:=NotaBayarTgl1.value)
    If dateVariable <> 0 Then NotaBayarTgl1 = dateVariable
End If
End Sub

Private Sub NotaBayarMetod1_Change()
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")

If NotaBayarMetod1 = "" Then
    AppNota.Range("C22") = ""
Else
    AppNota.Range("C22") = NotaBayarMetod1
End If

If NotaBayarMetod1.Locked = True Then
    NotaBayarTgl1.BackColor = &HFFFFC0
    NotaBayarJml1.BackColor = &HFFFFC0
    NotaBayarJml1.Locked = True
Else
    NotaBayarTgl1.BackColor = &HFFFFFF
    NotaBayarJml1.BackColor = &HFFFFFF
    NotaBayarJml1.Locked = False
    NotaBayarTgl1 = Date
    If NotaBayarJml1 = "" Then NotaBayarJml1 = NotaTotal
End If

If NotaBayarMetod1.ListIndex = 1 Then BtnNotaTransfer1.Visible = True Else BtnNotaTransfer1.Visible = False
If NotaBayarMetod1 = "" Or NotaBayarMetod1.Locked = True Then BtnNotaRekapDel1.Visible = False Else BtnNotaRekapDel1.Visible = True
End Sub

Private Sub NotaBayarJml1_Change()
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")
If NotaBayarJml1 = "" Then
    AppNota.Range("C23") = ""
Else
    AppNota.Range("C23") = CDbl(NotaBayarJml1)
    NotaBayarJml1 = Format(NotaBayarJml1, "#,##0")
End If
If NotaBayarJml1.Locked = False And Not NotaBayarMetod1 = "" Then
    If Trim(NotaBayarJml1) = "" Then NotaBayarJml1 = "0"
End If
NotaBayar.Text = AppNota.Range("H23").Text
NotaSisa.Text = AppNota.Range("H24").Text
End Sub

Private Sub NotaBayarJml1_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If NotaBayarJml1.Locked = True Then Exit Sub
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, NotaBayarJml1.Text, "-") > 0 Or _
           NotaBayarJml1.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, NotaBayarJml1.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub NotaBayarJml1_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
If KeyCode = 8 Then NotaBayarJml1 = 0 'spasi
End Sub

Private Sub NotaBayarTgl2_Change()
Set AppNota = ThisWorkbook.Sheets("Nota")
If NotaBayarTgl2 = "" Then
    AppNota.Range("D21") = ""
    NotaBayarThn2 = ""
Else
    AppNota.Range("D21").value = CDate(NotaBayarTgl2.value)
    NotaBayarThn2.value = Year(CDate(NotaBayarTgl2.value))
    NotaBayarTgl2 = Format(NotaBayarTgl2, "dd mmmm yyyy")
End If
End Sub

Private Sub NotaBayarTgl2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
'On Error Resume Next
If NotaBayarTgl2.BackColor = &HFFFFFF Then
    Dim dateVariable As Date
    dateVariable = CalendarForm.GetDate(SelectedDate:=NotaBayarTgl2.value)
    If dateVariable <> 0 Then NotaBayarTgl2 = dateVariable
End If
End Sub

Private Sub NotaBayarMetod2_Change()
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")

If NotaBayarMetod2 = "" Then AppNota.Range("D22") = "" Else AppNota.Range("D22") = NotaBayarMetod2
If NotaBayarMetod2.Locked = True Then
    NotaBayarTgl2.BackColor = &HFFFFC0
    NotaBayarJml2.BackColor = &HFFFFC0
    NotaBayarJml2.Locked = True
Else
    NotaBayarTgl2.BackColor = &HFFFFFF
    NotaBayarJml2.BackColor = &HFFFFFF
    NotaBayarJml2.Locked = False
    NotaBayarTgl2 = Date
    If NotaBayarJml2 = "" Then NotaBayarJml2 = NotaSisa
End If

If NotaBayarMetod2.ListIndex = 1 Then BtnNotaTransfer2.Visible = True Else BtnNotaTransfer2.Visible = False
If NotaBayarMetod2 = "" Or NotaBayarMetod2.Locked = True Then BtnNotaRekapDel2.Visible = False Else BtnNotaRekapDel2.Visible = True
End Sub

Private Sub NotaBayarJml2_Change()
On Error Resume Next
Set AppNota = ThisWorkbook.Sheets("Nota")
If NotaBayarJml2 = "" Then
    AppNota.Range("D23") = ""
Else
    'If NotaBayarJml1 = "0" Then NotaBayarJml1 = AppNota.Range("H24")
    AppNota.Range("D23") = CDbl(NotaBayarJml2)
    NotaBayarJml2 = Format(NotaBayarJml2, "#,##0")
End If
NotaBayar.Text = AppNota.Range("H23").Text
NotaSisa.Text = AppNota.Range("H24").Text
End Sub

Private Sub BtnNotaTransfer1_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If Not NotaBayarMetod1 = "Transfer" Then Exit Sub
NotaBayarThn1.BackColor = &HFFFF&
FormTransfer.show
End Sub

Private Sub BtnNotaTransfer2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If Not NotaBayarMetod2 = "Transfer" Then Exit Sub
NotaBayarThn2.BackColor = &HFFFF&
FormTransfer.show
End Sub

Private Sub BtnNotaRekap1_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If MsgBox("Rekap pembayaran nota ke-1?" & vbNewLine & "Pastikan sudah menerima uang sebesar Rp. " & UserForm1.NotaBayarJml1.Text _
& vbNewLine & "Data tidak dapat diedit ketika klik tombol 'Yes'", _
vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
Call Module2.LaporanRekap1
End Sub

Private Sub BtnNotaRekap2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If MsgBox("Rekap pembayaran nota ke-2?" & vbNewLine & "Pastikan sudah menerima uang sebesar Rp. " & NotaBayarJml2.Text _
& vbNewLine & "Data tidak dapat diedit ketika klik tombol 'Yes'", _
vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
Call Module2.LaporanRekap2
End Sub

Private Sub BtnNotaRekapDel1_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call Module2.LaporanRekapDel1
End Sub

Private Sub BtnNotaRekapDel2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call Module2.LaporanRekapDel2
End Sub
'End data pembayaran

Private Sub BtnNotaCancel_Click()
On Error GoTo Salah
If Not NotaStatus = "Belum DP" Then
    MsgBox "Tidak dapat membatalkan nota dengan adanya pembayaran!", vbExclamation, "Peringatan"
    Exit Sub
End If

Dim Alasan As Variant
Set AppNota = ThisWorkbook.Sheets("Nota")

showInputBox:
Alasan = Application.InputBox("Nomor nota: " & NotaNomor & " - " & NotaNama & " akan dihapus secara PERMANEN dan tidak dapat digunakan kembali..! Berikut data yang akan dihapus:" _
& vbNewLine & "1. Semua isi nota." _
& vbNewLine & "2. Data pengambilan barang.*" _
& vbNewLine & "3. Data pembayaran.*" _
& vbNewLine & "*Jika berisi data.", "Peringatan!")

If Alasan = False Then 'tombol cancel
    Exit Sub
ElseIf Alasan = "" Then 'tombol ok=""
    MsgBox "Form input tidak boleh kosong!", 48, "Peringatan!"
    GoTo showInputBox
Else
    With AppNota
        .Range("K1").value = "Hapus"
        .Range("B9:H18").ClearContents
        .Range("B9").value = Alasan
    End With
    
    'delete isi nota
    Set cn = Module3.db_nota()
    cn.Execute "DELETE * FROM nota_isi WHERE Nota=" & NotaNomor & ""
    
    Call ModAnimasi.show_loading("Hapus database isi nota " & NotaNomor)
    
    
    'insert isi nota
    cn.Execute "INSERT INTO nota_isi (Nota, Tema, Bahan, L, P, Qty, Harga, Subtotal) VALUES " _
    & "('" & NotaNomor & "', '" & Alasan & "', 'Hapus', '0', '0', '0','0','0')"
    
    Call ModAnimasi.show_loading("Update database isi nota " & NotaNomor)
    
    
    'update data nota
    Dim sql As String
    sql = "UPDATE nota_data SET" _
    & " Nama='" & NotaNama & "', Subtotal='0', Diskon='0'," _
    & " Net_Total='0', Bayar='0', Sisa='0', Status='Hapus'," _
    & " Tanggal_1=Null, Metode_1=Null, Jumlah_1=Null," _
    & " Tanggal_2=Null, Metode_2=Null, Jumlah_2=Null," _
    & " Barang=Null, Tgl_Ambil=Null WHERE Nota=" & NotaNomor & ""
    cn.Execute (sql)
    cn.Close: Set cn = Nothing
    
    
    Call ModAnimasi.show_loading("Update database nota " & NotaNomor)
    

    Call Module1.NotaResetBtn
    Call Module1.NotaCariData '*loading
End If

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "UserForm1.BtnNotaCancel_Click"
End Sub

Private Sub BtnDataBackup_Click()
MsgBox "Belum dibuat atau sedang dibuat.", vbInformation, "Informasi"
End Sub

'page 2 : nota pindah
Private Sub PdhNomor1_Change()
If PdhNomor1 = "" Then BtnPdhReset1.Enabled = False Else BtnPdhReset1.Enabled = True
If PdhNomor1 = "" And PdhNomor2 = "" Then
    LbNota1.Enabled = False
    FrameBtn.Visible = True
Else
    LbNota1.Enabled = True
    FrameBtn.Visible = False
End If
End Sub

Private Sub PdhNomor2_Change()
If PdhNomor2 = "" Then BtnPdhReset2.Enabled = False Else BtnPdhReset2.Enabled = True
If PdhNomor1 = "" And PdhNomor2 = "" Then
    LbNota1.Enabled = False
    FrameBtn.Visible = True
Else
    LbNota1.Enabled = True
    FrameBtn.Visible = False
End If
End Sub

Private Sub PdhTanggal1_Change()
If IsDate(PdhTanggal1.value) Then
    PdhTahun1.value = Year(CDate(PdhTanggal1.value))
    PdhTanggal1 = Format(PdhTanggal1, "dd mmmm yyyy")
End If
End Sub

Private Sub PdhTanggal2_Change()
If IsDate(PdhTanggal2.value) Then
    PdhTahun2.value = Year(CDate(PdhTanggal2.value))
    PdhTanggal2 = Format(PdhTanggal2, "dd mmmm yyyy")
End If
End Sub

Private Sub LbNota1_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
Call Module1.PindahIsi
End Sub

Private Sub BtnPdhReset1_Click()
Call Module1.PindahReset1
End Sub

Private Sub BtnPdhReset2_Click()
Call Module1.PindahReset2
End Sub

Private Sub BtnPdhCancel_Click()
Call Module1.PindahReset1
Call Module1.PindahReset2
BtnPdhCancel.Enabled = False
End Sub

Private Sub BtnPdhSimpan_Click()
If MsgBox("Simpan pemindahan data nota?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
If Module3.cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
    Exit Sub
End If
Call Module1.NotaUpdate 'update nota 1 *loading
Call Module1.PindahNota 'salin nota 2 ke nota 1 *loading
Call Module1.NotaUpdate 'update nota 2 *loading
MsgBox "Selesai memindahkan nota!", vbInformation, "Informasi"
Call BtnPdhCancel_Click 'clear nota 1 dan 2
Call MenuNotaSales_Click 'kembali ke form menu nota sales
Call Module1.NotaCariData '*loading
End Sub

'page 3
Private Sub BtnRptGenerate_Click()
If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

If MsgBox("Generate database laporan hari ini?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
Call Module2.LaporanGenerate
End Sub

Private Sub KalulasiLaporan()
On Error Resume Next
Dim hasil As Double: hasil = CDbl(TxtRptQty) * CDbl(TxtRptHarga)

If CbRptOpsi = "Pemasukan" Then
    TxtRptMasuk = hasil
    TxtRptKeluar = 0
Else
    TxtRptMasuk = 0
    TxtRptKeluar = hasil
End If
End Sub

Private Sub CbRptOpsi_Change()
Call KalulasiLaporan
End Sub

Private Sub CbRptOpsi_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
KeyAscii = 0
End Sub

Private Sub TxtRptNama_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtRptNama.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub TxtRptKeterangan_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtRptKeterangan.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub TxtRptQty_Change()
Call KalulasiLaporan
End Sub

Private Sub TxtRptQty_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, TxtRptQty.Text, "-") > 0 Or _
           TxtRptQty.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, TxtRptQty.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub TxtRptHarga_Change()
Call KalulasiLaporan
TxtRptHarga = Format(TxtRptHarga, "#,##0")
End Sub

Private Sub TxtRptHarga_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If KeyAscii > Asc("9") Or KeyAscii < Asc("0") Then
    If KeyAscii = Asc("-") Then
        If InStr(1, TxtRptHarga.Text, "-") > 0 Or _
           TxtRptHarga.SelStart > 0 Then KeyAscii = 0
    ElseIf KeyAscii = Asc(".") Then
        If InStr(1, TxtRptHarga.Text, ".") > 0 Then KeyAscii = 0
    Else
        KeyAscii = 0
    End If
End If
End Sub

Private Sub TxtRptMasuk_Change()
On Error Resume Next
TxtRptMasuk = Format(TxtRptMasuk, "#,##0")
End Sub

Private Sub TxtRptKeluar_Change()
On Error Resume Next
TxtRptKeluar = Format(TxtRptKeluar, "#,##0")
End Sub

Private Sub BtnRptAdd_Click()
Dim AppLaporan As Worksheet: Set AppLaporan = ThisWorkbook.Sheets("Laporan")
AppLaporan.Activate

If BtnRptAdd.Caption = "Add" Then
    If Not AppLaporan.Range("B31") = "" Then
        MsgBox "Tidak dapat melakukan aksi." + vbNewLine + "Kolom laporan sudah penuh!", vbExclamation, "Peringatan"
        Exit Sub
    End If

    Call Module2.LaporanInputEnable
    BtnRptAdd.Caption = "Input"
    CbRptOpsi.ListIndex = 0
    TxtRptNota = "1234"
    TxtRptNama = "Nama"
    TxtRptQty = "1"
    CbRptSatuan = "Nota"
    TxtRptHarga = "0"
    TxtRptKeterangan = "Tunai - Keterangan"
Else
    If TxtRptNota = "" Or TxtRptNama = "" Or TxtRptQty = "" Or TxtRptQty = "0" Or CbRptSatuan = "" Or TxtRptHarga = "" Or TxtRptHarga = "0" Then
        MsgBox "Tanda bintang pada kolom wajib di isi", vbCritical, "Error"
        Exit Sub
    End If
    Call Module2.LaporanInputAdd
End If
End Sub

Private Sub BtnRptEdit_Click()
Dim AppLaporan As Worksheet: Set AppLaporan = ThisWorkbook.Sheets("Laporan")

If BtnRptEdit.Caption = "Edit" Then
    If Not AppLaporan.Range("B31") = "" Then
        MsgBox "Tidak dapat melakukan aksi." + vbNewLine + "Kolom laporan sudah penuh!", vbExclamation, "Peringatan"
        Exit Sub
    End If

    Call Module2.LaporanInputEnable
    BtnRptEdit.Caption = "Input"
Else
    If TxtRptNota = "" Or TxtRptNama = "" Or TxtRptQty = "" Or TxtRptQty = "0" Or CbRptSatuan = "" Or TxtRptHarga = "" Or TxtRptHarga = "0" Then
        MsgBox "Tanda bintang pada kolom wajib di isi", vbCritical, "Error"
        Exit Sub
    End If
    Call Module2.LaporanInputEdit
End If
End Sub

Private Sub BtnRptDel_Click()
Call Module2.LaporanInputDel
End Sub

Private Sub BtnRptCancel_Click()
Call Module2.LaporanInputDisable
End Sub

Private Sub BtnRptPrint_Click()
ThisWorkbook.Sheets("Laporan").Activate
Application.CommandBars.ExecuteMso ("PrintPreviewAndPrint")
End Sub

Private Sub BtnRptInfo_Click()
LaporanInfo.show
End Sub

Private Sub LbLaporan_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
On Error Resume Next
Dim AppLaporan As Worksheet: Set AppLaporan = ThisWorkbook.Sheets("Laporan")
AppLaporan.Activate

If LbLaporan.value = "" Then
MsgBox "Tidak dapat seleksi area kosong", vbCritical, "Error"
Exit Sub
End If

TxtRptNota.value = LbLaporan.Column(0)
TxtRptNama.value = LbLaporan.Column(1)
TxtRptQty.value = LbLaporan.Column(2)
CbRptSatuan.value = LbLaporan.Column(3)
TxtRptHarga.value = LbLaporan.Column(4)
TxtRptMasuk.value = LbLaporan.Column(5)
TxtRptKeluar.value = LbLaporan.Column(6)
TxtRptKeterangan.value = LbLaporan.Column(7)
TxtRptID.value = LbLaporan.Column(8)
RptListIndex = LbLaporan.ListIndex

Dim i As Long
Dim say
i = ActiveSheet.Cells(Rows.Count, "B").End(xlUp).Row
AppLaporan.Range("B3:J31").Find(What:=TxtRptID, LookIn:=xlValues, LookAt:=xlWhole).Activate
say = ActiveCell.Row
AppLaporan.Range("B" & say & ":J" & say).Select

If TxtRptMasuk.value = 0 Then CbRptOpsi.ListIndex = 1 Else CbRptOpsi.ListIndex = 0

BtnRptAdd.Enabled = False
BtnRptEdit.Enabled = True
BtnRptDel.Enabled = True
BtnRptCancel.Enabled = True
BtnRptPrint.Enabled = False
BtnRptInfo.Enabled = False
End Sub

'page database : nota sales, nota pindah
Private Sub ListView1_DblClick()
On Error Resume Next
ListIndex1 = ListView1.SelectedItem.Index
If Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

Call Module1.NotaDatabase
If MultiPage1.value = 0 Then Call Module3.dbKonsumen_Get
With ListView1
    .SetFocus
    .HideSelection = False
    .SelectedItem = .FindItem(ListIndex1)
End With
End Sub

Private Sub ListView2_DblClick() 'laporan
On Error Resume Next
ListIndex1 = ListView2.SelectedItem.Index
If Err.Number = 91 Then
    MsgBox "Tidak dapat menyeleksi area kosong!", vbCritical, "Error"
    Exit Sub
End If

Call Module2.LaporanDatabase
With ListView2
    .SetFocus
    .HideSelection = False
    .SelectedItem = .FindItem(ListIndex1)
End With
'If Not Range("G1") = Date Then BtnRptInfo.Enabled = False Else BtnRptInfo.Enabled = True
End Sub

'pencarian database : nota sales, nota pindah dan laporan
Private Sub CbTahun_Change()
On Error Resume Next

If CbFilter.ListIndex = 1 Then 'tanggal
TxtCariData.value = CbBulan.ListIndex + 1 & "/1/" & CbTahun.value
TxtCariData2.value = Format(Application.EoMonth(CDate(TxtCariData.value), 0), "m/d/yyyy")
End If

BtnDataCari.SetFocus
End Sub

Private Sub CbBulan_Change()
On Error Resume Next
CbFilter.ListIndex = 1 'tanggal
TxtCariData.value = CbBulan.ListIndex + 1 & "/1/" & CbTahun.value
TxtCariData2.value = Format(Application.EoMonth(CDate(TxtCariData.value), 0), "m/d/yyyy")
BtnDataCari.SetFocus
End Sub

Private Sub CbFilter_Change()
On Error Resume Next

If CbFilter = "Status" Then
    With TxtCariData
        .Clear
        .list = Array("Belum All", "Belum DP", "Belum Lunas", "Lunas", "Hapus")
        .ListIndex = 0
        .ShowDropButtonWhen = 2
        .Style = fmStyleDropDownList
    End With
ElseIf CbFilter = "Barang" Then
    With TxtCariData
        .Clear
        .list = Array("Belum", "Sudah")
        .ListIndex = 0
        .ShowDropButtonWhen = 2
        .Style = fmStyleDropDownList
    End With
Else
    With TxtCariData
        .value = ""
        .Clear
        .ShowDropButtonWhen = 0
        .Style = fmStyleDropDownCombo
    End With
End If

If CbFilter.value = "Tanggal" Then
    Label102.Visible = True
    CbBulan.Visible = True
    Label104.Caption = "Tgl. Awal"
    TxtCariData2.Visible = True
    Label105.Visible = True
    TxtCariData.value = CbBulan.ListIndex + 1 & "/1/" & CbTahun.value
    TxtCariData2.value = Format(Application.EoMonth(CDate(TxtCariData.value), 0), "m/d/yyyy")
Else
    Label102.Visible = False
    CbBulan.Visible = False
    Label104.Caption = "Pencarian"
    TxtCariData2.Visible = False
    Label105.Visible = False
End If
TxtCariData.SetFocus
End Sub

Private Sub TxtCariData_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error Resume Next
If CbFilter.value = "Tanggal" Then
    Dim dateVariable As Date
    dateVariable = CalendarForm.GetDate(SelectedDate:=TxtCariData.value)
    If dateVariable <> 0 Then TxtCariData = dateVariable
End If
End Sub

Private Sub TxtCariData2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
On Error Resume Next
Dim dateVariable As Date
dateVariable = CalendarForm.GetDate(SelectedDate:=TxtCariData2.value)
If dateVariable <> 0 Then TxtCariData2 = dateVariable
End Sub

Private Sub BtnDataCari_Click()
If CbFilter.value = "Tanggal" Then
    If TxtCariData.value = "" Or TxtCariData2.value = "" Then
        Call MsgBox("Input tanggal awal dan tanggal akhir tidak boleh kosong!", vbExclamation, "Peringatan")
        Exit Sub
    End If
Else
    If TxtCariData.value = "" Then
        Call MsgBox("Input pencarian tidak boleh kosong!", vbExclamation, "Peringatan")
        TxtCariData.SetFocus
        Exit Sub
    End If
End If
If MultiPage1.value = 2 Then Call Module2.LaporanCariData Else Call Module1.NotaCariData
End Sub

Private Sub BtnDataReset_Click()
Call resetTahun
If MultiPage2.value = 1 Then Module2.LaporanCariData Else Module1.NotaCariData
End Sub

Private Sub BtnDataPrint_Click()
If MultiPage2.value = 0 Then
    Call Module1.PrintNotaDB
Else
    Call Module2.PrintLaporanDB
End If
End Sub

'page footer
Private Sub FrameBtn_MouseMove(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Call Module3.MenuWarna
End Sub

Private Sub MenuNotaSales_Click()
ThisWorkbook.Sheets("Home").Range("Q1") = "Nota Sales"
ThisWorkbook.Sheets("Nota").Activate
MultiPage1.value = 0
MultiPage2.value = 0
CbFilter.Locked = False
Call Module3.MenuWarna
End Sub

Private Sub MenuNotaPindah_Click()
If Not NotaNomor = "" Then
    MsgBox "Bersihkan form nota sales terlebih dahulu!", vbExclamation, "Peringatan"
    MenuNotaSales_Click
    Exit Sub
End If

ThisWorkbook.Sheets("Home").Range("Q1") = "Nota Pindah"
ThisWorkbook.Sheets("Nota").Activate
MultiPage1.value = 1
MultiPage2.value = 0
CbFilter.Locked = False
Call Module3.MenuWarna
End Sub

Private Sub MenuLaporan_Click()
If Module3.cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Call Module3.MenuWarna
    Exit Sub
End If

MultiPage1.value = 2
MultiPage2.value = 1
CbFilter.Locked = True
Call Module3.MenuWarna
If Module3.cek_laporan() = "False" Then BtnRptGenerate.Visible = True Else BtnRptGenerate.Visible = False
If Not CbFilter = "Tanggal" Then Call BtnDataReset_Click
If ListView2.ListItems.Count = 0 Then Call Module2.LaporanCariData

ThisWorkbook.Sheets("Home").Range("Q1") = "Laporan"
Dim AppLaporan As Worksheet: Set AppLaporan = ThisWorkbook.Sheets("Laporan")
With AppLaporan
    .Activate
    .Range("G1").Select
    If Not .Range("G1") = "" And Not TxtRptTotal.Text = .Range("D35").Text Then Call Module2.LaporanView
End With
Call Module2.LaporanInputReset
End Sub

Private Sub MenuUmum_Click()
FormUmum.show vbModeless
Call Module3.MenuWarna
End Sub

Private Sub MenuNotaSales_MouseMove(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Lbl1.BackColor = &HC0&
Lbl_1.BackColor = &H80&
End Sub

Private Sub MenuNotaPindah_MouseMove(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Lbl2.BackColor = &HC0&
Lbl_2.BackColor = &H80&
End Sub

Private Sub MenuLaporan_MouseMove(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Lbl3.BackColor = &HC0&
Lbl_3.BackColor = &H80&
End Sub

Private Sub MenuUmum_MouseMove(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Lbl4.BackColor = &HC0&
Lbl_4.BackColor = &H80&
End Sub

Private Sub ImgFolder_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
If FrameBtn.Visible = False Then
    MsgBox "Tidak dapat melakukan aksi." & vbCrLf & "Selesaikan pekerjaan terlebih dahulu!", vbCritical, "Error"
Else
    FormFolder.show
End If
End Sub

Private Sub Lbl_DbKonsumen_Click()
If NotaNama.Locked = False Then
    MsgBox "Tidak dapat memanggil database konsumen" & vbCrLf & "saat data input konsumen aktif!", vbCritical, "Error"
Else
    Call Module3.dbKonsumen_Load
End If
End Sub

Private Sub Lbl_DbBahan_Click()
If InputBahan.Locked = False Then
    MsgBox "Tidak dapat memanggil database bahan" & vbCrLf & "saat data input bahan aktif!", vbCritical, "Error"
Else
    Call Module3.dbBahan_Load
End If
End Sub

Private Sub ImgTgl_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
'http://chagdali.free.fr/dcs/RunDll.htm
Shell "rundll32.exe shell32.dll,Control_RunDLL intl.cpl,,0", vbNormalFocus
End Sub

Private Sub resetTahun()
CbFilter = "Tanggal"
CbTahun = Format(Date, "yyyy")
CbBulan.ListIndex = Format(Date, "m") - 1
TxtCariData.value = CbBulan.ListIndex + 1 & "/1/" & CbTahun.value
TxtCariData2.value = Format(Application.EoMonth(CDate(TxtCariData.value), 0), "m/d/yyyy")
End Sub

Private Sub UserForm_QueryClose(Cancel As Integer, CloseMode As Integer)
If FrameBtn.Visible = False Then
    Cancel = True
    MsgBox "Tidak dapat keluar dari aplikasi." & vbNewLine & "Selesaikan pekerjaan terlebih dahulu!", vbCritical, "Error"
    Exit Sub
End If
Call Module3.FormNota_Tutup
End Sub
