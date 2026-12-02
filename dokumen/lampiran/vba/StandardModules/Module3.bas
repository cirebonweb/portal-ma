Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset
Dim CekFile As Object
Dim sql, CekDb As String
Dim ir As Integer

Sub CekServer()
Dim LokasiFile, LokasiServer As String
LokasiFile = Application.ThisWorkbook.Path
LokasiServer = "\\192.168.88.101"
If Left(LokasiFile, 16) = LokasiServer Then
    Dim strFile_Path As String
    strFile_Path = "\\192.168.88.101\Database\Printing\log.txt"
    Open strFile_Path For Append As #1
Write #1, Environ("COMPUTERNAME") & " :: " & Module3.GetIpLokal & " :: " & Format(Now(), "dd-mm-yyyy hh:mm:ss")
    Close #1
    MsgBox "Tidak dapat membuka aplikasi melalui jaringan server." + vbCrLf + "Copy paste file ini di lokal komputer.", vbCritical, "Error"
    ThisWorkbook.Close SaveChanges:=False
Else
    Call CekUpdate
End If
End Sub

Sub CekUpdate()
On Error GoTo Salah
Dim VersiLama As String: VersiLama = ThisWorkbook.Sheets("Master").Range("D1")
Dim VersiBaru As String

Set cn = db_umum()
rs.Open "SELECT LAST(Versi) AS vrs FROM tbl_update", cn, adOpenDynamic, adLockOptimistic, adCmdText
If rs.EOF = False Then VersiBaru = rs!vrs
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

If VersiLama >= VersiBaru Then Exit Sub
If MsgBox("Tersedia pembaharuan aplikasi nota." + vbCrLf + "Versi lama: " + VersiLama + vbCrLf + "Versi baru: " + VersiBaru + vbCrLf + "Klik tombol Yes untuk proses update.", vbQuestion + vbYesNo, "Konfirmasi Update") = vbNo Then Exit Sub

Dim FileServer As String: FileServer = "\\192.168.88.101\Database\"
If Dir(FileServer + "Aplikasi Nota.xlsm") = "" Then MsgBox "Tidak dapat mengakses file 'Aplikasi Nota.xlsm'!" + vbCrLf + "Periksa jaringan dan file yang berada di komputer server.", vbCritical, "Error Akses Server": Exit Sub

Dim FileLokal As String: FileLokal = Application.ThisWorkbook.Path
If Dir(FileLokal + "\Aplikasi Nota_lama.xlsm") <> "" Then Kill FileLokal + "\Aplikasi Nota_lama.xlsm"
ThisWorkbook.SaveAs FileLokal + "\Aplikasi Nota_lama.xlsm"
FileCopy FileServer + "Aplikasi Nota.xlsm", FileLokal + "\Aplikasi Nota.xlsm"
MsgBox "Update aplikasi nota berhasil.", vbInformation, "Informasi"

'Application.ScreenUpdating = False
'Workbooks.Open (FileLokal + "\Aplikasi Nota.xlsm")
'Application.ScreenUpdating = True
ThisWorkbook.Close SaveChanges:=False

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.CekUpdate"
End Sub

Public Function cek_db_nota() As String
CekDb = ThisWorkbook.Sheets("Master").Range("C1")
If Dir(CekDb) = "" Then cek_db_nota = "False" Else cek_db_nota = "True"
On Error GoTo 0
End Function

Public Function cek_db_laporan() As String
CekDb = ThisWorkbook.Sheets("Master").Range("C2")
If Dir(CekDb) = "" Then cek_db_laporan = "False" Else cek_db_laporan = "True"
On Error GoTo 0
End Function

Public Function cek_db_umum() As String
CekDb = ThisWorkbook.Sheets("Master").Range("C3")
If Dir(CekDb) = "" Then cek_db_umum = "False" Else cek_db_umum = "True"
On Error GoTo 0
End Function

Public Function cek_laporan() As String
Set cn = db_laporan()
rs.Open "SELECT Tanggal FROM laporan_data WHERE Tanggal = #" & Date & "#", cn, adOpenDynamic, adLockOptimistic, adCmdText
If rs.EOF = False Then
    cek_laporan = "True"
Else
    cek_laporan = "False"
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing
End Function

Public Function db_nota() As ADODB.Connection
'https://bookdown.org/moh_rosidi2610/panduan_access/query.html
Dim Nota As String: Nota = ThisWorkbook.Sheets("Master").Range("C1")
cn.Open "Provider=MSDASQL.1;DSN=MS Access Database;DBQ=" & Nota & ";HDR=yes"
Set db_nota = cn
On Error GoTo 0
End Function

Public Function db_laporan() As ADODB.Connection
Dim Laporan As String: Laporan = ThisWorkbook.Sheets("Master").Range("C2")
cn.Open "Provider=MSDASQL.1;DSN=MS Access Database;DBQ=" & Laporan & ";HDR=yes"
Set db_laporan = cn
On Error GoTo 0
End Function

Public Function db_umum() As ADODB.Connection
Dim Umum As String: Umum = ThisWorkbook.Sheets("Master").Range("C3")
cn.Open "Provider=MSDASQL.1;DSN=MS Access Database;DBQ=" & Umum & ";HDR=yes"
Set db_umum = cn
On Error GoTo 0
End Function

Public Function GetIpLokal() As String
'https://myengineeringworld.net/2014/12/public-ip-mac-address-vba.html
Dim strComputer     As String
Dim objWMIService   As Object
Dim colItems        As Object
Dim objItem         As Object
Dim myIPAddress     As String
strComputer = "."
Set objWMIService = GetObject("winmgmts:\\" & strComputer & "\root\cimv2")
Set colItems = objWMIService.ExecQuery("SELECT IPAddress FROM Win32_NetworkAdapterConfiguration WHERE IPEnabled = True")
For Each objItem In colItems
    If Not IsNull(objItem.IPAddress) Then myIPAddress = Trim(objItem.IPAddress(0))
    Exit For
Next
GetIpLokal = myIPAddress
End Function

Sub dbBahan_Get()
'UserForm1.InputBahan_KeyDown Enter
'UserForm1.BtnInputAdd.Caption = "Add"
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT L,P,Harga,Rumus FROM tbl_bahan WHERE Bahan= '" & UserForm1.InputBahan & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    With UserForm1
        .RumusBahan = rs!Rumus.value
        .RumusBahan.BackColor = &HFFFFC0
        .InputLebar = rs!L.value
        .InputPanjang = rs!p.value
        .InputQty = 1
        .HargaDasar = rs!Harga.value
        .InputHarga = rs!Harga.value
    End With
Else
    With UserForm1
        .RumusBahan = 1
        .RumusBahan.BackColor = &HFFFFFF
        .InputLebar = 1
        .InputPanjang = 1
        .InputQty = 1
        .HargaDasar = 0
        .InputHarga = 0
    End With
End If
rs.Close: Set rs = Nothing

Dim IDNama As String: IDNama = UserForm1.NotaNama.ListIndex + 1
Dim IDBahan As String: IDBahan = UserForm1.InputBahan.ListIndex + 1
If Not IDNama = 0 And Not IDBahan = 0 Then
rs.CursorLocation = adUseClient
rs.Open "SELECT Harga FROM tbl_harga WHERE ID_Nama=" & IDNama & " AND ID_Bahan=" & IDBahan & "", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then UserForm1.InputHarga = rs!Harga.value Else UserForm1.InputHarga = UserForm1.InputHarga
End If
cn.Close: Set cn = Nothing

With UserForm1
If .RumusBahan = 0 Then Exit Sub
If .RumusBahan = 1 Then .InputLebar.SetFocus Else .InputQty.SetFocus
End With

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbBahan_Get"
End Sub

Sub dbBahan_GetRumus()
'UserForm1.BtnInputEdit.Caption = "Input"
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Harga, Rumus FROM tbl_bahan WHERE Bahan= '" & UserForm1.InputBahan & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    With UserForm1
        .HargaDasar = rs!Harga.value
        .RumusBahan = rs!Rumus.value
        .RumusBahan.BackColor = &HFFFFC0
    End With
Else
    With UserForm1
        .HargaDasar = 0
        .RumusBahan = 2
        .RumusBahan.BackColor = &HFFFFFF
    End With
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbBahan_GetRumus"
End Sub

Sub dbBahan_Change()
'belum ada
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Harga FROM tbl_bahan", cn, adOpenStatic, adLockReadOnly, adCmdText
If rs.EOF = False Then UserForm1.HargaDasar = rs!Harga Else UserForm1.HargaDasar = UserForm1.InputHarga
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbBahan_Change"
End Sub

Sub dbBahan_Load()
'Sub FormNota_Load()
'UserForm1.Lbl_DbBahan_Click
UserForm1.InputBahan.Clear

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Bahan FROM tbl_bahan", cn, adOpenStatic, adLockReadOnly, adCmdText
If rs.EOF = False Then
    While rs.EOF = False
        UserForm1.InputBahan.AddItem rs!Bahan
        rs.MoveNext
    Wend

    
    Call ModAnimasi.show_loading("Mengambil database umum nota bahan... ")
    
Else
    MsgBox "Database bahan kosong!", vbExclamation, "Peringatan"
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbBahan_Load"
End Sub

Sub dbKonsumen_Get()
'UserForm1.InputBahan_KeyDown Enter
'UserForm1.InputBahan_Change
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database konsumen!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Whatsapp, Kategori, Member FROM tbl_konsumen WHERE Nama= '" & UserForm1.NotaNama & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    With UserForm1
        .NotaWa = rs!Whatsapp.value
        .NotaKategori = rs!Kategori.value
        .NotaMember = IIf(IsNull(rs!Member), "Member", rs!Member)
        .NotaMember.SetFocus
    End With
Else
    With UserForm1
        .NotaWa = ""
        .NotaKategori = "Retail"
        .NotaMember = "Non Member"
        .NotaWa.SetFocus
    End With
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbKonsumen_Get"
End Sub

Sub dbKonsumen_Load()
'Sub FormNota_Load()
'UserForm1.Lbl_DbKonsumen_Click()
UserForm1.NotaNama.Clear

On Error GoTo Salah
Set cn = db_umum()
rs.CursorLocation = adUseClient
rs.Open "SELECT Nama FROM tbl_konsumen", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    Do While Not rs.EOF
        UserForm1.NotaNama.AddItem rs!Nama
        rs.MoveNext
    Loop
    
    
    Call ModAnimasi.show_loading("Mengambil database umum nota konsumen... ")
    
Else
    MsgBox "Database konsumen kosong!", vbExclamation, "Peringatan"
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.dbKonsumen_Load"
End Sub

Sub dbTahun_Get() 'noted: belum terpakai
Dim AppMaster, AppHome As Worksheet
Set AppMaster = ThisWorkbook.Sheets("Master")
Set AppHome = ThisWorkbook.Sheets("Home")

If Not AppMaster.Range("A1") = "" Then
    If AppMaster.Cells(AppMaster.Rows.Count, "A").End(xlUp).Text = Format(Date, "yyyy") Then
        MsgBox "Database tahun " & Format(Date, "yyyy") & " sudah ada!", vbExclamation, "Peringatan"
        Exit Sub
    End If
End If

MsgBox "Database tahun " & Format(Date, "yyyy") & " belum ada!", vbExclamation, "Peringatan"

'With AppHome
'If Not .ListTahun = "" Or Not .ListBulan = "" Then
'    .Range("R3") = "Load"
'    .ListTahun.Clear
'    .ListBulan.Clear
'    .ListTahun = ""
'    .ListBulan = ""
'End If

'Dim i As Long
'i = .Cells(Rows.Count, "A").End(xlUp).Row
'.Range("A1:A" & i).ClearContents
'End With

On Error GoTo Salah
Set cn = db_nota()
rs.CursorLocation = adUseClient
rs.Open "SELECT YEAR(Tanggal) AS tahun FROM nota_data GROUP BY YEAR(Tanggal)", cn, adOpenStatic, adLockReadOnly, adCmdText
'Do While Not rs.EOF
'    Sheet1.ListTahun.AddItem rs!tahun
'    rs.MoveNext
'Loop
If Not rs.EOF Then
    Sheet1.Range("R5").CopyFromRecordset rs
Else
    MsgBox "Database tahun tidak ada atau masih kosong!", vbExclamation, "Peringatan"
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    Exit Sub
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

'With Sheet1
'    .ListTahun.ListFillRange = Range(Sheet1.Range("R5"), Sheet1.Cells(Rows.Count, "R").End(xlUp)).Address(, , , True)
'    .ListTahun.ListIndex = .ListTahun.ListCount - 1
'    '.ListBulan.list = Array("Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember")
'    .ListBulan.ListIndex = Format(Date, "m") - 1 'bulan sekarang
'End With

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Error " & Err.Number & vbNewLine & Err.Description, vbCritical, "Error"
End Sub

Sub Update_Link() 'noted: belum terpakai
On Error Resume Next

Dim Lokasi_dbUmum As String
Lokasi_dbUmum = ThisWorkbook.Sheets("Master").Range("C3")
If Dir(Lokasi_dbUmum) = "" Then
    MsgBox "Database file db_umum.xlsm tidak ditemukan!", vbCritical, "Error"
    Exit Sub
End If

Dim DatabaseFile As String
DatabaseFile = "db_umum.xlsm"
Dim CekExcel As Boolean
CekExcel = IsWorkBookOpen(DatabaseFile)
If CekExcel = True Then Exit Sub

ActiveWorkbook.UpdateLink Name:=ActiveWorkbook.LinkSources

Dim AppHarga As Worksheet
Set AppHarga = ThisWorkbook.Sheets("Harga")
If AppHarga.Range("J2") = AppHarga.Range("H2") Then Exit Sub
AppHarga.Range("J2") = AppHarga.Range("H2")
MsgBox "Ada perubahan pada db_umum yang diupdate oleh " & AppHarga.Range("I2"), vbInformation, "Informasi"
'Application.OnTime DateAdd("s", 10, Now), "Update_Link"
End Sub

Sub DbUmum_Formula() 'noted: belum terpakai
On Error Resume Next
Dim Wb1 As Workbook
Dim AppHarga As Worksheet
Dim CekExcel As Boolean

Set Wb1 = ThisWorkbook
Set AppHarga = Wb1.Sheets("Harga")
CekExcel = IsWorkBookOpen("db_umum.xlsm")

If CekExcel Then
    With AppHarga
        If .Range("H2").Text = "#REF!" Then .Range("H2").Formula = "='[db_umum.xlsm]Harga'!$H$2"
        If .Range("J2").Text = "#REF!" Then .Range("I2").Formula = "='[db_umum.xlsm]Harga'!$I$2"
    End With
Else
    'Workbooks("db_umum.xlsm").Close SaveChanges:=False
    With AppHarga
        If .Range("H2").Text = "#REF!" Then .Range("H2").Formula = "='\\192.168.88.101\Database\Printing\Nota\[db_umum.xlsm]Harga'!$H$2"
        If .Range("J2").Text = "#REF!" Then .Range("I2").Formula = "='\\192.168.88.101\Database\Printing\Nota\[db_umum.xlsm]Harga'!$I$2"
    End With
End If
End Sub

Sub DbUmum_Update() 'noted: belum terpakai
Dim Wb1, Wb2 As Workbook
Dim AppHarga, AppKonsumen, UpdateHarga, UpdateKonsumen As Worksheet
Dim Lokasi_dbUmum As Range
Dim CekExcel As Boolean

Set Wb1 = ThisWorkbook
Set AppHarga = Wb1.Sheets("Harga")
Set AppKonsumen = Wb1.Sheets("Konsumen")
Set Lokasi_dbUmum = Wb1.Sheets("Master").Range("C3")
Workbooks.Open FileName:=Lokasi_dbUmum

CekExcel = IsWorkBookOpen("db_umum.xlsm")
If Not CekExcel Then
    MsgBox "file db_umum.xlsm tidak ditemukan!", vbCritical, "Error"
    Exit Sub
End If

Set Wb2 = Workbooks("db_umum.xlsm")
Set UpdateHarga = Wb2.Sheets("Harga")
Set UpdateKonsumen = Wb2.Sheets("Konsumen")

With AppHarga
    ThisWorkbook.Activate
    If .Range("H2") = .Range("I2") Then Exit Sub
    'If MsgBox("Ada pembaharuan pada db_umum yang dirubah oleh " & .Range("J2") & vbNewLine _
       & "Sinkron data dengan db_umum sekarang?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub

    UpdateHarga.Range("A1").CurrentRegion.AdvancedFilter Action:=xlFilterCopy, CriteriaRange:="", _
        CopyToRange:=AppHarga.Range("A1:E1"), Unique:=False
        
    UpdateKonsumen.Range("A1").CurrentRegion.AdvancedFilter Action:=xlFilterCopy, CriteriaRange:="", _
        CopyToRange:=AppKonsumen.Range("A1:Z1"), Unique:=False

    .Range("I2") = .Range("H2")
    MsgBox "Update Sukses!", vbInformation, "Informasi"
    Wb2.Close SaveChanges:=False
End With
End Sub

Sub FormFolder_Buka()
FormFolder.show vbModeless
End Sub

Sub FormUmum_Buka()
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

FormUmum.show vbModeless
End Sub

Sub FormSatuan_Buka()
If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

FormSatuan.show vbModeless
End Sub

Sub FormNota_Buka()
If cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
    Exit Sub
End If

If cek_db_laporan() = "False" Then
    MsgBox "Tidak dapat mengakses database laporan!", vbCritical, "Error"
    Exit Sub
End If

If cek_db_umum() = "False" Then
    MsgBox "Tidak dapat mengakses database umum!", vbCritical, "Error"
    Exit Sub
End If

UserForm1.show vbModeless
End Sub

Sub nota_clear()
On Error GoTo Salah
ThisWorkbook.Sheets("Home").Range("Q1") = "Nota Sales"

Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
Application.ScreenUpdating = False
With AppNota
    .Activate
    .Range("K1") = "" 'status
    .Range("K4") = 0 'diskon
    .Range("K9:K10") = "" 'tema cek
    '.Range("K5").Formula = "=H20*K4/100"
    .Range("G3:G6") = "" 'no, tgl, nama, wa

    .Range("B9:H18").ClearContents 'area isi
    .Range("C21:D23") = "" 'data pembayaran
    .Range("C26:C27") = "" 'data barang

    .Range("G32:G35") = "" 'no, tgl, nama, status
    .Range("G36") = 0 'diskon
    .Range("B38:H47").ClearContents 'area isi
    .Range("C50:D52") = "" 'data pembayaran
    .Range("K1").Select
End With
Application.ScreenUpdating = True

With ActiveWindow
    .ScrollRow = 1
    .ScrollColumn = 1
End With


Call ModAnimasi.show_loading("Membersihkan area nota... ")


Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.FormNota_Load"
    Unload UserForm1
End Sub

Sub FormNota_Tutup()
Dim AppLaporan, AppNota, AppHome As Worksheet
Set AppLaporan = ThisWorkbook.Sheets("Laporan")
Set AppNota = ThisWorkbook.Sheets("Nota")
Set AppHome = ThisWorkbook.Sheets("Home")

Application.ScreenUpdating = False
With AppLaporan
    .Range("G1") = ""
    .Range("B3:J31").ClearContents
    .Range("C38") = ""
    .Range("E38") = ""
    .Range("H38") = ""
End With

With AppNota
    .Range("K1") = "" 'status
    .Range("K4") = 0 'diskon
    .Range("K9:K10") = "" 'tema cek
    .Range("K5").Formula = "=H20*K4/100"
    .Range("G3:G6") = "" 'no, tgl, nama, wa

    .Range("B9:H18").ClearContents 'area isi
    .Range("C21:D23") = "" 'data pembayaran
    .Range("C26:C27") = "" 'data barang

    .Range("G32:G35") = "" 'no, tgl, nama, status
    .Range("G36") = 0 'diskon
    .Range("B38:H47").ClearContents 'area isi
    .Range("C50:D52") = "" 'data pembayaran
End With

With AppHome
    .Activate
    .Range("Q1") = ""
    .Range("R3").Select
End With
Application.ScreenUpdating = True

'
'Call ModAnimasi.show_loading("Menyimpan aplikasi nota... ")
'
'
'ThisWorkbook.Save
End Sub

Sub PrintNotaStat()
Dim ngeprint As Boolean
ngeprint = Application.Dialogs(xlDialogPrint).show

'If batal = False Then
'    'MsgBox "batal"
'    Exit Sub
'End If
'MsgBox "batal"
'PrintNota.PageSetup.PrintArea = ""

'ActiveSheet.PrintPreview
'Application.CommandBars("Format Object").Visible = False
'Application.CommandBars.ExecuteMso ("PrintPreviewAndPrint")
End Sub

Sub PrintNotaStatData()
ThisWorkbook.Sheets("Stat Nota").Activate
Dim ngeprint As Boolean
ngeprint = Application.Dialogs(xlDialogPrint).show
ThisWorkbook.Sheets("Home").Activate
'ThisWorkbook.PrintPreview
End Sub

Sub StatNotaHari()
'Dim CbTahun, CbBulan As ComboBox
'Set CbTahun = ThisWorkbook.Sheets("Home").ListTahun
'Set CbBulan = ThisWorkbook.Sheets("Home").ListBulan
'
'If CbTahun = "" Or CbTahun.Visible = False Then
'    Call MsgBox("Tahun database tidak boleh kosong!", vbCritical, "Error")
'    Range("R3").Select
'    Exit Sub
'End If
'
'If CbBulan = "" Or CbBulan.Visible = False Then
'    Call MsgBox("Bulan database tidak boleh kosong!", vbCritical, "Error")
'    Range("R3").Select
'    Exit Sub
'End If

If cek_db_nota() = "False" Then
    Call MsgBox("Tidak dapat mengakses database nota!", vbCritical, "Error")
    Range("R3").Select
    Exit Sub
End If

Dim tahun, Bulan, tgl1, tgl2 As String
Dim StatNota As Worksheet
Dim i As Long

tahun = ThisWorkbook.Sheets("Home").ListTahun
Bulan = ThisWorkbook.Sheets("Home").ListBulan.ListIndex + 1
tgl1 = Bulan & "/1/" & tahun
tgl2 = Format(Application.EoMonth(CDate(tgl1), 0), "m/d/yyyy")
Set StatNota = ThisWorkbook.Sheets("Stat Nota")
'i = StatNota.Cells(Rows.Count, "L").End(xlUp).Row

Dim MyChart As Chart: Set MyChart = Sheet1.Shapes("Chart Hari").Chart
Application.ScreenUpdating = False
MyChart.ChartTitle.Text = "Statistik Harian Bulan " & ThisWorkbook.Sheets("Home").ListBulan & " " & tahun & vbCrLf & " "
Range("R3").Select
With ActiveWindow
    .ScrollRow = 1
    .ScrollColumn = 1
End With
Application.ScreenUpdating = True

With StatNota
    .Range("I3:K33").ClearContents 'data penjualan harian dalam satu bulan
    .Range("A3:A33").ClearContents 'generate tanggal harian dalam satu bulan
    .Range("A3") = tgl1
    .Range("B38:C40") = 0
    .Range("B31:C33") = 0
    .Range("B51:B53") = 0
    '.Range("A3").AutoFill Destination:=.Range("A3:A33"), Type:=xlFillDays
    '.Range("L2:M" & i).ClearContents 'bahan
End With

'Generate tanggal harian dalam satu bulan
Dim Days As Date
Days = Int(CDate(tgl2) - CDate(tgl1))
i = 3
Do
i = i + 1
StatNota.Cells(i, 1) = StatNota.Cells(i - 1, 1) + 1
Loop While i < 3 + Days

'get database harian dari nota_data
On Error GoTo Salah
Set cn = db_nota()
rs.CursorLocation = adUseClient
rs.Open "SELECT MAX(Tanggal) AS tgl, SUM(Net_Total), COUNT(Nota) FROM nota_data WHERE " _
    & "Tanggal BETWEEN #" & tgl1 & "# AND #" & tgl2 & "# " _
    & "GROUP BY DAY(Tanggal)", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    StatNota.Range("I3").CopyFromRecordset rs
End If
rs.Close: Set rs = Nothing

'jika database kosong
Dim CbTahun, CbBulan As ComboBox
Set CbTahun = ThisWorkbook.Sheets("Home").ListTahun
Set CbBulan = ThisWorkbook.Sheets("Home").ListBulan
If StatNota.Range("I3") = "" Then
    MsgBox "Database Bulan " & CbBulan.Text & " " & CbTahun.Text & " masih kosong!", vbCritical, "Error"
    Range("R3").Select
    cn.Close: Set cn = Nothing
    Exit Sub
End If

'Total & Nota = area Belum DP
rs.CursorLocation = adUseClient
rs.Open "SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota FROM nota_data" & " WHERE Status = 'Belum DP'" _
    & " AND YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & Bulan & "'", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then
    With StatNota
        .Range("B38") = IIf(IsNull(rs!Total), "0", rs!Total)
        .Range("C38") = IIf(IsNull(rs!Nota), "0", rs!Nota)
    End With
End If
rs.Close: Set rs = Nothing

'Total & Nota = area Belum Lunas
rs.CursorLocation = adUseClient
rs.Open "SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota FROM nota_data" & " WHERE Status = 'Belum Lunas'" _
    & " AND YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & Bulan & "'", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then
    With StatNota
        .Range("B39") = IIf(IsNull(rs!Total), "0", rs!Total)
        .Range("C39") = IIf(IsNull(rs!Nota), "0", rs!Nota)
    End With
End If
rs.Close: Set rs = Nothing

'Nota Hapus
rs.CursorLocation = adUseClient
rs.Open "SELECT COUNT(Status) AS Nota FROM nota_data" & " WHERE Status = 'Hapus'" _
    & " AND YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & Bulan & "'", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then
    StatNota.Range("C40") = IIf(IsNull(rs!Nota), "0", rs!Nota)
End If
rs.Close: Set rs = Nothing

'Rata-rata penjualan per nota
rs.CursorLocation = adUseClient
rs.Open "SELECT MIN(Net_Total) AS Rendah, MAX(Net_Total) AS Tinggi, ROUND(AVG(Net_Total), 0) AS Rata FROM nota_data" & "" _
    & " WHERE YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & Bulan & "'", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then
    With StatNota
        .Range("B51") = IIf(IsNull(rs!Rendah), "0", rs!Rendah)
        .Range("B52") = IIf(IsNull(rs!Tinggi), "0", rs!Tinggi)
        .Range("B53") = IIf(IsNull(rs!Rata), "0", rs!Rata)
    End With
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Generate statistik per hari ... ")


Application.ScreenUpdating = False
With StatNota
If .Range("A31") = "" Then
    .Range("B31:C31") = ""
Else
    .Range("B31").Formula = "=SUMIFS(J3:J33,I3:I33,"">=""&A31,I3:I33,""<=""&A31)"
    .Range("C31").Formula = "=SUMIFS(K3:K33,I3:I33,"">=""&A31,I3:I33,""<=""&A31)"
End If

If .Range("A32") = "" Then
    .Range("B32:C32") = ""
Else
    .Range("B32").Formula = "=SUMIFS(J3:J33,I3:I33,"">=""&A32,I3:I33,""<=""&A32)"
    .Range("C32").Formula = "=SUMIFS(K3:K33,I3:I33,"">=""&A32,I3:I33,""<=""&A32)"
End If

If .Range("A33") = "" Then
    .Range("B33:C33") = ""
Else
    .Range("B33").Formula = "=SUMIFS(J3:J33,I3:I33,"">=""&A33,I3:I33,""<=""&A33)"
    .Range("C33").Formula = "=SUMIFS(K3:K33,I3:I33,"">=""&A33,I3:I33,""<=""&A33)"
End If
End With
Application.ScreenUpdating = True

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.StatNotaHari"
End Sub

Sub StatNotaBulan()
If cek_db_nota() = "False" Then
    Call MsgBox("Tidak dapat mengakses database nota!", vbCritical, "Error")
    Exit Sub
End If

Dim CbTahun As ComboBox: Set CbTahun = ThisWorkbook.Sheets("Home").ListTahun
If CbTahun = "" Or CbTahun.Visible = False Then
    MsgBox "Tahun database tidak boleh kosong!", vbCritical, "Error"
    Range("R3").Select
    Exit Sub
End If

Dim tahun As String: tahun = ThisWorkbook.Sheets("Home").ListTahun
Dim StatNota As Worksheet: Set StatNota = ThisWorkbook.Sheets("Stat Nota")

With StatNota
    .Range("F3:F14") = "" 'total = data penjualan tahun (per bulan)
    .Range("G3:G14") = 0 'jml nota = data penjualan tahun (per bulan)
    .Range("M3:O14").ClearContents 'data = belum dp per bulan
    .Range("M18:O29").ClearContents 'data = belum lunas per bulan
End With

On Error GoTo Salah
Set cn = db_nota()
'data penjualan per bulan dalam satu tahun
rs.CursorLocation = adUseClient
rs.Open "SELECT SUM(Net_Total), COUNT(Nota) FROM nota_data" _
    & " WHERE YEAR(Tanggal) = " & tahun & "" _
    & " GROUP BY Month(Tanggal)", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then StatNota.Range("F3").CopyFromRecordset rs
rs.Close: Set rs = Nothing

'jika database kosong
If StatNota.Range("F3") = "" Then
    MsgBox "Database Tahun " & ThisWorkbook.Sheets("Home").ListTahun & " masih kosong!", vbCritical, "Error"
    Range("R3").Select
    cn.Close: Set cn = Nothing
    Exit Sub
End If

'belum dp per bulan dalam satu tahun
rs.CursorLocation = adUseClient
rs.Open "SELECT Month(Tanggal), SUM(Net_Total), COUNT(Nota) FROM nota_data" _
    & " WHERE YEAR(Tanggal) = '" & tahun & "' AND Status = 'Belum DP'" _
    & " GROUP BY Month(Tanggal)", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then StatNota.Range("M3").CopyFromRecordset rs
rs.Close: Set rs = Nothing

'belum lunas per bulan dalam satu tahun
rs.CursorLocation = adUseClient
rs.Open "SELECT Month(Tanggal), SUM(Net_Total), COUNT(Nota) FROM nota_data" _
    & " WHERE YEAR(Tanggal) = '" & tahun & "' AND Status = 'Belum Lunas'" _
    & " GROUP BY Month(Tanggal)", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then StatNota.Range("M18").CopyFromRecordset rs
rs.Close: Set rs = Nothing

'Nota & Total = area Belum DP
'rs.CursorLocation = adUseClient
'rs.Open "SELECT SUM(Sisa) AS Total, COUNT(Status) AS Nota FROM nota_data" & " WHERE Status = 'Belum DP'" _
'    & " AND YEAR(Tanggal) = '" & tahun & "'", cn, adOpenStatic, adLockReadOnly, adCmdText
'If Not rs.EOF Then
'    With StatNota
'        .Range("F18") = IIf(IsNull(rs!Total), "0", rs!Total)
'        .Range("G18") = IIf(IsNull(rs!Nota), "0", rs!Nota)
'    End With
'End If
'rs.Close: Set rs = Nothing

'Nota Hapus
rs.CursorLocation = adUseClient
rs.Open "SELECT COUNT(Status) AS Nota FROM nota_data" & " WHERE Status = 'Hapus'" _
    & " AND YEAR(Tanggal) = '" & tahun & "'", cn, adOpenStatic, adLockReadOnly
If Not rs.EOF Then
    With StatNota
        .Range("G49") = IIf(IsNull(rs!Nota), "0", rs!Nota)
    End With
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Generate statistik per bulan ... ")


Dim MyChart As Chart: Set MyChart = Sheet1.Shapes("Chart Bulan").Chart
Application.ScreenUpdating = False
MyChart.ChartTitle.Text = "Statistik Bulanan Tahun " & ThisWorkbook.Sheets("Home").ListTahun
'Range("Q41").Select
'ActiveWindow.ScrollRow = 40
Application.ScreenUpdating = True

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.StatNotaBulan"
End Sub

Sub RekapLaporanIsi()
If ThisWorkbook.Sheets("Stat Nota").Range("C37") = "0" Then
    MsgBox "Tidak dapat generate isi laporan." + vbNewLine + "Database masih kosong!", vbCritical, "Error"
    Exit Sub
End If

Dim Path As String: Path = ThisWorkbook.Sheets("Master").Range("C6")
Dim Folder As String: Folder = Dir(Path, vbDirectory)
If Folder = vbNullString Then MsgBox "Folder tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error": Exit Sub

Dim tahun As String: tahun = ThisWorkbook.Sheets("Home").ListTahun
Dim Bulan As String: Bulan = ThisWorkbook.Sheets("Home").ListBulan.ListIndex + 1
Dim CbBulan As ComboBox: Set CbBulan = ThisWorkbook.Sheets("Home").ListBulan
Dim CbTahun As ComboBox: Set CbTahun = ThisWorkbook.Sheets("Home").ListTahun

If MsgBox("Generate isi laporan bulan " + CbBulan + " " + CbTahun + " ?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
Dim LokasiFile As String: LokasiFile = ThisWorkbook.Sheets("Master").Range("C6")
Dim NamaFile As String: NamaFile = "Rincian Nota - " & tahun & " (" & Bulan & ") " & CbBulan

If Dir(LokasiFile & NamaFile & ".xlsx") <> "" Then
    If MsgBox(NamaFile & ".xlsx sudah dibuat." & vbNewLine & "Timpa file yang sudah ada?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then
        Exit Sub
    Else
        Kill LokasiFile & NamaFile & ".xlsx"
    End If
End If

Dim AppLaporan As Worksheet: Set AppLaporan = ThisWorkbook.Sheets("Rincian Laporan")
Dim i As Long: i = AppLaporan.Cells(Rows.Count, "A").End(xlUp).Row
AppLaporan.Range("A3:C" & i).ClearContents

On Error GoTo Salah
Set cn = db_laporan()
rs.CursorLocation = adUseClient
rs.Open "SELECT Nota, Nama, Pemasukan FROM laporan_isi WHERE " _
    & "YEAR(Tanggal)='" & tahun & "' AND MONTH(Tanggal)='" & Bulan & "'  AND Satuan='Nota' ", cn, adOpenStatic, adLockReadOnly, adCmdText
If Not rs.EOF Then
    Application.ScreenUpdating = False
    AppLaporan.Range("A1") = "Rekap Rincian Laporan Bulan " & CbBulan & " " & CbTahun
    AppLaporan.Range("A3").CopyFromRecordset rs
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

MsgBox "Berhasil mengambil rincian laporan " & CbBulan & " " & CbTahun & vbCrLf _
    & "Total database: " & AppLaporan.Range("A3:A" & i).Rows.Count, vbInformation, "Sukses"


Call ModAnimasi.show_loading("Generate rincian laporan... ")


Dim Wb As Workbook: Set Wb = Workbooks.Add
Application.ScreenUpdating = False
AppLaporan.Copy Before:=Wb.Sheets(1)
With Wb
    .SaveAs FileName:=LokasiFile & NamaFile, FileFormat:=xlOpenXMLWorkbook, CreateBackup:=False
    .Close False
End With
Application.ScreenUpdating = True
    
Shell "Explorer.exe /select," & LokasiFile & NamaFile & ".xlsx", vbMaximizedFocus

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module3.RekapLaporanIsi"
End Sub

Function IsWorkBookOpen(Name As String) As Boolean 'noted: belum terpakai
'Update_Link
'DbUmum_Formula
'DbUmum_Update
Dim xWb As Workbook
On Error Resume Next
Set xWb = Application.Workbooks.item(Name)
IsWorkBookOpen = (Not xWb Is Nothing)
End Function

Sub AfterPrint()
'Module2.PrintLaporanDB
UserForm1.show
If UserForm1.MultiPage2.value = 0 Then
    ThisWorkbook.Sheets("Nota").Activate
ElseIf UserForm1.MultiPage2.value = 1 Then
    ThisWorkbook.Sheets("Laporan").Activate
End If
End Sub

Sub MenuWarna()
With UserForm1
If .MultiPage1.value = 0 Then
    .Lbl1.BackColor = &HC0&
    .Lbl_1.BackColor = &H80&
    .Lbl2.BackColor = &HFF0000
    .Lbl_2.BackColor = &HAA0000
    .Lbl3.BackColor = &HFF0000
    .Lbl_3.BackColor = &HAA0000
    .Lbl4.BackColor = &HFF0000
    .Lbl_4.BackColor = &HAA0000
ElseIf .MultiPage1.value = 1 Then
    .Lbl1.BackColor = &HFF0000
    .Lbl_1.BackColor = &HAA0000
    .Lbl2.BackColor = &HC0&
    .Lbl_2.BackColor = &H80&
    .Lbl3.BackColor = &HFF0000
    .Lbl_3.BackColor = &HAA0000
    .Lbl4.BackColor = &HFF0000
    .Lbl_4.BackColor = &HAA0000
ElseIf .MultiPage1.value = 2 Then
    .Lbl1.BackColor = &HFF0000
    .Lbl_1.BackColor = &HAA0000
    .Lbl2.BackColor = &HFF0000
    .Lbl_2.BackColor = &HAA0000
    .Lbl3.BackColor = &HC0&
    .Lbl_3.BackColor = &H80&
    .Lbl4.BackColor = &HFF0000
    .Lbl_4.BackColor = &HAA0000
End If
End With
End Sub
