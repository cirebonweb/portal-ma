Option Explicit
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset
Dim sql As String
Dim ir As Integer

Sub NotaDisable()
'UserForm1.BtnNotaBaru_Click = Simpan Nota
'UserForm1.BtnNotaReset_Click = Reset

With UserForm1
    .NotaNama.Locked = True
    .NotaWa.Locked = True
    .NotaBarangStatus.Locked = True
    .NotaBarangTgl.Locked = True
    .NotaBayarMetod1.Locked = True
    .NotaBayarMetod2.Locked = True
    .NotaBayarJml1.Locked = True
    
    .NotaNama.ShowDropButtonWhen = 0
    .NotaBarangStatus.ShowDropButtonWhen = 0
    .NotaBayarMetod1.ShowDropButtonWhen = 0
    .NotaBayarMetod2.ShowDropButtonWhen = 0
    
    .LblNotaNama.BackColor = &HFFFFC0
    .LblNotaWa.BackColor = &HFFFFC0
    .NotaBarangStatus.BackColor = &HFFFFC0
    .NotaBarangTgl.BackColor = &HFFFFC0
    .NotaBayarTgl1.BackColor = &HFFFFC0
    .NotaBayarTgl2.BackColor = &HFFFFC0
    .NotaBayarMetod1.BackColor = &HFFFFC0
    .NotaBayarMetod2.BackColor = &HFFFFC0
    .NotaBayarJml1.BackColor = &HFFFFC0
    .NotaBayarJml2.BackColor = &HFFFFC0
    
    .ListBox1.MultiSelect = 1
    .ListBox1.Enabled = False

    .BtnInputAdd.Enabled = False
    .BtnDataBackup.Enabled = True
    .FrameBtn.Visible = True
    .FrameCariNota.Visible = True
    .MultiPage2.Visible = True
    
'    Dim i As Long
'    For i = 1 To UserForm1.ListView1.ListItems.Count
'        With UserForm1.ListView1.ListItems.item(i)
'            .Selected = True
'            .EnsureVisible
'        End With
'    Next i
End With
End Sub

Sub NotaEnable()
'UserForm1.BtnNotaBaru_Click = Nota Baru
'UserForm1.BtnNotaBaru_Click = Edit Nota
With UserForm1
    .NotaNama.Locked = False
    .NotaNama.ShowDropButtonWhen = 2
    .NotaWa.Locked = False
    .LblNotaNama.BackColor = &HFFFFFF
    .LblNotaWa.BackColor = &HFFFFFF
    
    .ListBox1.MultiSelect = 0
    .ListBox1.Enabled = True
    
    If .NotaBarangStatus = "Sudah" Then
        .NotaBarangStatus.Locked = True
        .NotaBarangStatus.ShowDropButtonWhen = 0
        .NotaBarangStatus.BackColor = &HFFFFC0
        .NotaBarangTgl.Locked = True
        .NotaBarangTgl.BackColor = &HFFFFC0
    Else
        .NotaBarangStatus.Locked = False
        .NotaBarangStatus.ShowDropButtonWhen = 2
        .NotaBarangStatus.BackColor = &HFFFFFF
        .NotaBarangTgl.Locked = False
        .NotaBarangTgl.BackColor = &HFFFFFF
    End If
    
    If .NotaBayarMetod1 = "" Then
        .NotaBayarMetod1.Locked = False
        .NotaBayarMetod1.ShowDropButtonWhen = 2
        .NotaBayarMetod1.BackColor = &HFFFFFF
    Else
        .NotaBayarMetod1.Locked = True
        .NotaBayarMetod1.ShowDropButtonWhen = 0
        .NotaBayarMetod1.BackColor = &HFFFFC0
    End If
    
    If .NotaStatus = "Belum Lunas" Then
        .NotaBayarMetod2.Locked = False
        .NotaBayarMetod2.ShowDropButtonWhen = 2
        .NotaBayarMetod2.BackColor = &HFFFFFF
    Else
        .NotaBayarMetod2.Locked = True
        .NotaBayarMetod2.ShowDropButtonWhen = 0
        .NotaBayarMetod2.BackColor = &HFFFFC0
    End If
    
    .BtnInputAdd.Enabled = True
    .BtnNotaReset.Enabled = False
    .BtnNotaPrint.Enabled = False
    .BtnNotaCancel.Enabled = False
    .BtnDataBackup.Enabled = False
    .FrameBtn.Visible = False
    .MultiPage2.Visible = False
    .FrameCariNota.Visible = False
End With
End Sub

Sub NotaInputEnable()
'UserForm1.BtnNotaBaru_Click = Nota Baru
'UserForm1.BtnInputAdd_Click = Add
'UserForm1.BtnInputEdit_Click = Edit
With UserForm1
    .NotaNama.Locked = True
    .NotaWa.Locked = True
    .NotaNama.ShowDropButtonWhen = 0
    .LblNotaNama.BackColor = &HFFFFC0
    .LblNotaWa.BackColor = &HFFFFC0
    
    .InputTema.Locked = False
    .InputBahan.Locked = False
    .InputLebar.Locked = False
    .InputPanjang.Locked = False
    .InputQty.Locked = False
    .InputHarga.Locked = False

    .LblInputTema.BackColor = &HFFFFFF
    .LblInputBahan.BackColor = &HFFFFFF
    'Lebar dan Panjang handle RumusBahan
    .LblInputQty.BackColor = &HFFFFFF
    .LblInputHarga.BackColor = &HFFFFFF
    
    .InputBahan.ShowDropButtonWhen = 2
    '.ListBox1.MultiSelect = 1
    '.ListBox1.Enabled = False
    
    .BtnInputDel.Enabled = False
    .BtnNotaReset.Enabled = True
    .BtnNotaReset.Caption = "Cancel"
    .BtnNotaBaru.Enabled = False
End With
End Sub

Sub NotaInputDisable()
'UserForm1.BtnInputAdd_Click = Add
'UserForm1.BtnInputEdit_Click = Edit
'UserForm1.BtnInputdel_Click = Edit
'UserForm1.BtnNotaReset_Click = Cancel
'On Error Resume Next 'error pada ListBox1.Selected
With UserForm1
    .NotaNama.Locked = False
    .NotaWa.Locked = False
    .NotaNama.ShowDropButtonWhen = 2
    .LblNotaNama.BackColor = &HFFFFFF
    .LblNotaWa.BackColor = &HFFFFFF
    
    If .InputTema.Locked = False Then
        .InputTema.Locked = True
        .InputBahan.Locked = True
        .InputLebar.Locked = True
        .InputPanjang.Locked = True
        .InputQty.Locked = True
        .InputHarga.Locked = True
        
        .RumusBahan.BackColor = &HFFFFC0
        .LblInputTema.BackColor = &HFFFFC0
        .LblInputBahan.BackColor = &HFFFFC0
        .LblInputLebar.BackColor = &HFFFFC0
        .LblInputPanjang.BackColor = &HFFFFC0
        .LblInputQty.BackColor = &HFFFFC0
        .LblInputHarga.BackColor = &HFFFFC0
        .InputBahan.ShowDropButtonWhen = 0
    End If
    
    .RumusBahan = 0
    .InputTema = ""
    .InputBahan = ""
    .InputLebar = ""
    .InputPanjang = ""
    .InputQty = ""
    .InputHarga = ""
    .InputJumlah = ""
    .HargaDasar = ""
    .SimulasiJumlah = ""
    .NotaListIndex = ""
    
    If Not .ListBox1.ListIndex = -1 Then .ListBox1.Selected(.ListBox1.ListIndex) = False
    .ListBox1.MultiSelect = 0
    .ListBox1.Enabled = True
    
    .BtnInputAdd.Caption = "Add"
    .BtnInputEdit.Caption = "Edit"
    
    .BtnInputAdd.Enabled = True
    .BtnInputEdit.Enabled = False
    .BtnInputDel.Enabled = False
    .BtnNotaBaru.Enabled = True
    .BtnNotaBaru.SetFocus
    
    .NotaSubTotal.Text = Range("H20").Text
    .NotaDiskonRp.Text = Range("K5").Text
    .NotaDiskon.Text = Range("H21").Text
    .NotaTotal.Text = Range("H22").Text
    .NotaBayar.Text = Range("H23").Text
    .NotaSisa.Text = Range("H24").Text
End With
End Sub

Sub NotaResetBtn()
'UserForm1 BtnNotaCancel_Click()
'Sub NotaBaru

ThisWorkbook.Activate
With UserForm1
If .BtnNotaReset.Caption = "Cancel" Then
    .BtnNotaReset.Caption = "Batal"
    If .BtnNotaBaru.Caption = "Simpan Nota" Then .BtnNotaReset.Enabled = False Else .BtnNotaReset.Enabled = True
    Call NotaInputDisable
ElseIf .BtnNotaReset.Caption = "Batal" Then
    If .NotaBayarMetod1.Locked = False Then
        .NotaBayarMetod1 = ""
        .NotaBayarTgl1 = ""
        .NotaBayarThn1 = ""
        .NotaBayarJml1 = ""
    End If
    If .NotaBayarMetod2.Locked = False Then
        .NotaBayarMetod2 = ""
        .NotaBayarTgl2 = ""
        .NotaBayarThn2 = ""
        .NotaBayarJml2 = ""
    End If
    Call NotaDisable
    .BtnNotaReset.Enabled = True
    .BtnNotaPrint.Enabled = True
    .BtnNotaCancel.Enabled = True
    .BtnNotaBaru.Caption = "Edit Nota"
    .BtnNotaReset.Caption = "Reset"
Else 'If .BtnNotaReset.Caption = "Reset"
    Call NotaReset
    Call NotaDisable
End If
End With
End Sub

Sub NotaReset()
Dim AppNota As Worksheet
Set AppNota = ThisWorkbook.Sheets("Nota")

Application.ScreenUpdating = False
With AppNota
    .Range("K5").Formula = "=H20*K4/100"
    .Range("L4") = "" 'diskon2
    .Range("G4") = "" 'tanggal
    .Range("B9:H18").ClearContents
    .Range("C21:D23") = ""
    .Range("C26:C27") = ""
    .Range("K9:K10") = "" 'tema cek
    .Range("K1").Select
End With
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Membersihkan area nota... ")


With UserForm1
    .NotaNomor = ""
    .NotaTanggal = ""
    .NotaTanggalCek = ""
    If .NotaTanggalCek.Visible = True Then .NotaTanggalCek.Visible = False
    .NotaNama = ""
    .NotaWa = ""
    .NotaKategori = ""
    .NotaMember = ""
    
    .NotaSubTotal = 0
    .NotaDiskonPersen = 0 'AppNota.Range("K4")
    .NotaDiskonRp = 0
    .NotaDiskon = 0
    .NotaTotal = 0
    .NotaBayar = 0
    .NotaSisa = 0
    .CekTotal = 0
    .CekBayar = 0
    .CekSisa = 0
    .NotaStatus = ""
    AppNota.Range("K1") = ""
    
    .NotaBarangStatus = ""
    .NotaBarangTgl = ""
    
    .NotaBayarMetod1.value = ""
    .NotaBayarTgl1 = ""
    .NotaBayarThn1 = ""
    .NotaBayarJml1 = ""
    .BtnNotaTransfer1.Visible = False
    
    .NotaBayarMetod2.value = ""
    .NotaBayarTgl2 = ""
    .NotaBayarThn2 = ""
    .NotaBayarJml2 = ""
    .BtnNotaTransfer2.Visible = False
    
    .BtnNotaReset.Enabled = False
    .BtnNotaPrint.Enabled = False
    .BtnNotaCancel.Enabled = False
    .BtnNotaBaru.Caption = "Nota Baru"
    .BtnNotaBaru.SetFocus
End With
End Sub

Sub NotaStatus()
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
With AppNota
    If .Range("H20") = 0 Then 'subtotal
        .Range("K1") = "Null"
    Else
        If .Range("H23") > 0 Then 'bayar
            '.Range("K1").Formula = "=IF(H22<H23,""Kelebihan"",IF(H22=H23,""Lunas"",""Belum Lunas""))"
            If .Range("H22") < .Range("H23") Then
                .Range("K1") = "Kelebihan"
            ElseIf .Range("H22") = .Range("H23") Then
                .Range("K1") = "Lunas"
            Else
                .Range("K1") = "Belum Lunas"
            End If
        Else
            .Range("K1") = "Belum DP"
        End If
    End If
End With

With UserForm1
    If .MultiPage1.value = 0 Then
        .NotaStatus.Text = AppNota.Range("K1").Text
    Else
        .PdhStatus1.Text = AppNota.Range("K1").Text
    End If
End With
End Sub

Sub NotaStatusWarna()
With UserForm1
    If .NotaStatus.Text = "Belum DP" Or .NotaStatus.Text = "Belum Lunas" Then
        .NotaStatus.ForeColor = &HFFFFFF
        .LblNotaStatus.BackColor = &H99&
    ElseIf .NotaStatus.Text = "Lunas" Or .NotaStatus.Text = "" Then
        .NotaStatus.ForeColor = &H0&
        .LblNotaStatus.BackColor = &HFF00&
    Else 'If .NotaStatus.Text = "Kelebihan" Or .NotaStatus.Text = "Null" Then
        .NotaStatus.ForeColor = &HFFFFFF
        .LblNotaStatus.BackColor = &HC000C0
    End If
End With
End Sub

Sub NotaDatabase()
Dim i As Long
Dim NomorNota As String: NomorNota = UserForm1.ListView1.SelectedItem
Dim StatusNota As String: StatusNota = UserForm1.ListView1.SelectedItem.SubItems(8)
Dim BayarNota As String: BayarNota = UserForm1.ListView1.SelectedItem.SubItems(12)
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

'validasi
If UserForm1.MultiPage1.value = 1 Then 'nota pindah
    If StatusNota = "Lunas" Then
        MsgBox "Tidak dapat mengambil nota lunas!", vbExclamation, "Peringatan"
        Exit Sub
    End If
    
    If Range("G3") = "" Then
        If NomorNota = Range("G32") Then
            MsgBox "Nomor nota pertama tidak boleh sama dengan nota kedua!", vbExclamation, "Peringatan"
            Exit Sub
        End If
    Else
        If NomorNota = Range("G3") Then
            MsgBox "Nomor nota kedua tidak boleh sama dengan nota pertama!", vbExclamation, "Peringatan"
            Exit Sub
        End If
        
        If Not BayarNota = "" Then
            MsgBox "Tidak dapat melakukan aksi." & vbNewLine & "Data pembayaran Nota-2 sudah penuh!", vbExclamation, "Peringatan"
            Exit Sub
        End If
    End If
Else 'nota sales
    If Not Range("G3") = "" And NomorNota = Range("G3") Then
        MsgBox "Database nomor nota: " & Range("G3") & vbNewLine & "Sudah ada di Form Nota!", vbExclamation, "Peringatan"
        Exit Sub
    End If
End If

'awal nota isi
If Module3.cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Set cn = Module3.db_nota()
rs.CursorLocation = adUseClient
rs.Open "SELECT Tema,Bahan,L,P,Qty,Harga,Subtotal FROM nota_isi WHERE Nota = " & NomorNota, cn, adOpenDynamic, adLockReadOnly, adCmdText

If StatusNota = "Hapus" Then
    MsgBox "Alasan penghapusan nota:" & vbNewLine & rs!Tema, vbInformation, "Informasi"
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    Exit Sub
End If

If rs.EOF = False Then
    Application.ScreenUpdating = False
    If UserForm1.MultiPage1.value = 0 Or UserForm1.MultiPage1.value = 1 And UserForm1.PdhNomor1.value = "" Then
        Range("B9:H18").ClearContents
        Range("B9").CopyFromRecordset rs
    Else
        Range("B38:H47").ClearContents
        Range("B38").CopyFromRecordset rs
    End If
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
'akhir nota isi

'awal nota data
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM nota_data WHERE Nota = " & NomorNota, cn, adOpenStatic, adLockReadOnly, adCmdText

With UserForm1
    If .MultiPage1.value = 0 Then 'form nota sales
        .NotaDiskonPersen = rs!Diskon.value
        .NotaNomor = rs!Nota.value 'Range("G3")
        .NotaTanggal = rs!Tanggal.value 'Range("G4")
        .NotaTanggalCek = rs!Tanggal.value 'Range("G4")
        .NotaNama = rs!Nama.value 'Range("G5")

        .NotaBayarTgl1 = rs!Tanggal_1.value 'Range("C21")
        .NotaBayarMetod1 = rs!Metode_1.value 'Range("C22")
        .NotaBayarJml1 = rs!Jumlah_1.value 'Range("C23")
        .NotaBayarTgl2 = rs!Tanggal_2.value 'Range("D21")
        .NotaBayarMetod2 = rs!Metode_2.value 'Range("D22")
        .NotaBayarJml2 = rs!Jumlah_2.value 'Range("D23")
        .NotaBarangStatus = rs!Barang.value 'Range("C26")
        .NotaBarangTgl = rs!Tgl_Ambil.value 'Range("C27")
        
        'refresh form
        .NotaSubTotal.Text = Range("H20").Text
        .NotaDiskonRp.Text = Range("K5").Text
        .NotaDiskon.Text = Range("H21").Text
        .NotaTotal.Text = Range("H22").Text
        .NotaBayar.Text = Range("H23").Text
        .NotaSisa.Text = Range("H24").Text
        
        .CekTotal = .NotaTotal
        .CekBayar = .NotaBayar
        .CekSisa = .NotaSisa
        
        .NotaBayarMetod2.ShowDropButtonWhen = 0
        .NotaBayarJml2.Locked = True
        .NotaBayarMetod2.BackColor = &HFFFFC0
        .NotaBayarJml2.BackColor = &HFFFFC0

        If .NotaStatus.value = "Hapus" Then
            .BtnNotaBaru.Enabled = False
            .BtnNotaPrint.Enabled = False
            .BtnNotaCancel.Enabled = False
            .BtnNotaCancel.Enabled = False
        Else
            .BtnNotaBaru.Caption = "Edit Nota"
            .BtnNotaBaru.Enabled = True
            .BtnNotaBaru.SetFocus
            .BtnNotaReset.Enabled = True
            .BtnNotaPrint.Enabled = True
            .BtnNotaCancel.Enabled = True
        End If
        
        MsgBox "Berhasil mengambil database nota: " & .NotaNomor & " - " & .NotaNama & ".", vbInformation, "Sukses"
        If .NotaStatus = "" Then Call NotaStatus
    ElseIf .MultiPage1.value = 1 Then 'form nota pindah
        If .PdhNomor1 = "" Then
            'Range("K5").Formula = "=H20*L4/100"
            Range("K4") = rs!Diskon.value
            Range("G3") = rs!Nota.value
            Range("G4") = rs!Tanggal.value
            Range("G5") = rs!Nama.value
            Range("K1") = rs!Status.value
            
            Range("C21") = rs!Tanggal_1.value
            Range("C22") = rs!Metode_1.value
            Range("C23") = rs!Jumlah_1.value
            Range("D21") = rs!Tanggal_2.value
            Range("D22") = rs!Metode_2.value
            Range("D23") = rs!Jumlah_2.value
            
            .PdhNomor1 = Range("G3")
            .PdhTanggal1 = Range("G4")
            .PdhNama1 = Range("G5")
            .PdhStatus1.Text = Range("K1").Text
            
            .PdhTgl11.Text = Range("C21").Text
            .PdhMtd11.Text = Range("C22").Text
            .PdhJml11.Text = Range("C23").Text
            .PdhTgl12.Text = Range("D21").Text
            .PdhMtd12.Text = Range("D22").Text
            .PdhJml12.Text = Range("D23").Text
            
            .PdhSubTotal1.Text = Range("H20").Text
            .PdhDiskon1.Text = Range("H21").Text
            .PdhNetTotal1.Text = Range("H22").Text
            .PdhBayar1.Text = Range("H23").Text
            .PdhSisa1.Text = Range("H24").Text
            
            MsgBox "Berhasil mengambil database nota: " & Range("G3") & " - " & Range("G5") & ".", vbInformation, "Sukses"
            If .NotaStatus = "" Then Call NotaStatus
        Else
            Range("G32") = rs!Nota.value
            Range("G33") = rs!Tanggal.value
            Range("G34") = rs!Nama.value
            Range("G35") = rs!Status.value
            
            Range("C50") = IIf(IsNull(rs!Tanggal_1.value), "", rs!Tanggal_1.value)
            Range("C51") = IIf(IsNull(rs!Metode_1.value), "", rs!Metode_1.value)
            Range("C52") = IIf(IsNull(rs!Jumlah_1.value), "", rs!Jumlah_1.value)
            Range("D50") = IIf(IsNull(rs!Tanggal_2.value), "", rs!Tanggal_2.value)
            Range("D51") = IIf(IsNull(rs!Metode_2.value), "", rs!Metode_2.value)
            Range("D52") = IIf(IsNull(rs!Jumlah_2.value), "", rs!Jumlah_2.value)
            
            .PdhNomor2 = Range("G32")
            .PdhTanggal2 = Range("G33")
            .PdhNama2 = Range("G34")
            .PdhStatus2.Text = Range("G35").Text

            .PdhTgl21.Text = Range("C50").Text
            .PdhMtd21.Text = Range("C51").Text
            .PdhJml21.Text = Range("C52").Text
            .PdhTgl22.Text = Range("D50").Text
            .PdhMtd22.Text = Range("D51").Text
            .PdhJml22.Text = Range("D52").Text
            
            .PdhSubTotal2.Text = Range("H49").Text
            .PdhDiskon2.Text = Range("H50").Text
            .PdhNetTotal2.Text = Range("H51").Text
            .PdhBayar2.Text = Range("H52").Text
            .PdhSisa2.Text = Range("H53").Text
            
            MsgBox "Berhasil mengambil database nota: " & Range("G32") & " - " & Range("G34") & ".", vbInformation, "Sukses"
            If .NotaStatus = "" Then Call PindahStatus
        End If
    End If
End With

rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module1.NotaDatabase"
End Sub

Sub NotaKirimWa()
ThisWorkbook.Sheets("Nota").Activate
Range("A1:H24").Select
Selection.Copy

Dim url, nomor, wa As String
nomor = Range("G6")
wa = Replace(nomor, "-", "", Start:=1)
wa = Replace(wa, "0", "62", , 1)

url = "https://web.whatsapp.com/send?phone=" & wa & "&text=Nota: " & vbCrLf & Range("G3") & "%0ANama: " & vbCrLf & Range("G5") & "%0AStatus: " & Range("K1")
ActiveWorkbook.FollowHyperlink Address:=url, NewWindow:=False, AddHistory:=True

Application.Wait (Now + TimeValue("00:00:10"))
Call SendKeys("^v")
Call SendKeys("{ENTER}", True)
Application.Wait (Now + TimeValue("00:00:05"))
Call SendKeys("{ENTER}", True)

Application.CutCopyMode = False
Range("G2").Select
End Sub

Sub NotaUpdate()
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate
On Error GoTo Salah
Set cn = Module3.db_nota()
sql = "UPDATE nota_data SET" _
    & " Nama='" & AppNota.Range("G5") & "', Subtotal='" & AppNota.Range("H20") & "', Diskon='" & AppNota.Range("K4") & "'," _
    & " Net_Total='" & AppNota.Range("H22") & "', Bayar='" & AppNota.Range("H23") & "', Sisa='" & AppNota.Range("H24") & "', Status='" & AppNota.Range("K1") & "'," _
    & " Tanggal_1=" & IIf(IsEmpty(AppNota.Range("C21")), "Null", "#" & AppNota.Range("C21") & "#") & "," _
    & " Metode_1=" & IIf(IsEmpty(AppNota.Range("C22")), "Null", "'" & AppNota.Range("C22") & "'") & "," _
    & " Jumlah_1=" & IIf(IsEmpty(AppNota.Range("C23")), "Null", "'" & AppNota.Range("C23") & "'") & "," _
    & " Tanggal_2=" & IIf(IsEmpty(AppNota.Range("D21")), "Null", "#" & AppNota.Range("D21") & "#") & "," _
    & " Metode_2=" & IIf(IsEmpty(AppNota.Range("D22")), "Null", "'" & AppNota.Range("D22") & "'") & "," _
    & " Jumlah_2=" & IIf(IsEmpty(AppNota.Range("D23")), "Null", "'" & AppNota.Range("D23") & "'") & "," _
    & " Barang=" & IIf(IsEmpty(AppNota.Range("C26")), "Null", "'" & AppNota.Range("C26") & "'") & "," _
    & " Tgl_Ambil=" & IIf(IsEmpty(AppNota.Range("C27")), "Null", "#" & AppNota.Range("C27") & "#") & "" _
    & " WHERE Nota=" & AppNota.Range("G3") & ""
cn.Execute (sql)
cn.Close: Set cn = Nothing


Call ModAnimasi.show_loading("Update database nota " & AppNota.Range("G3"))


Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module1.NotaUpdate"
End Sub

Sub NotaBaru()
If Module3.cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database!", vbCritical, "Error"
    Exit Sub
End If

On Error GoTo Salah
Dim AppNota As Worksheet
Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

If UserForm1.BtnNotaBaru.Caption = "Nota Baru" Then
    If MsgBox("Buat Nota Baru?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
    
    Set cn = Module3.db_nota()
    cn.Execute "INSERT INTO nota_data " & "(Nama) VALUES " & "('Nama Konsumen')"
    
    
    Call ModAnimasi.show_loading("Membuat nota baru... ")
    
    
    rs.CursorLocation = adUseClient
    rs.Open "SELECT Last(Nota) AS nomor FROM nota_data", cn, adOpenStatic, adLockReadOnly, adCmdText
    If Not rs.EOF Then
        With UserForm1
            .NotaNomor = rs!nomor.value
            .NotaTanggal = Date
            .NotaTanggalCek = Date
            .NotaNama = "Nama Konsumen"
            .NotaBarangStatus = "Belum"
            .BtnNotaBaru.Caption = "Simpan Nota"
            .BtnNotaReset.Enabled = False
        End With
    End If
    rs.Close: Set rs = Nothing
    cn.Close: Set cn = Nothing
    
    
    Call ModAnimasi.show_loading("Menyiapkan nota baru... ")
    
    
    Call NotaEnable
    UserForm1.NotaNama.SetFocus
    
ElseIf UserForm1.BtnNotaBaru.Caption = "Edit Nota" Then
    Call NotaEnable
    With UserForm1
        .BtnNotaBaru.Caption = "Update Nota"
        .BtnNotaReset.Caption = "Batal"
        .BtnNotaReset.Enabled = True
        If .BtnNotaBaru.Caption = "Update Nota" And Not .NotaTanggal = .NotaTanggalCek Then _
        .NotaTanggal.value = CDate(.NotaTanggalCek)
        If .NotaTanggalCek.Visible = True Then .NotaTanggalCek.Visible = False
    End With
Else 'Simpan Nota & Update Nota
    If AppNota.Range("G5") = "" Then
       MsgBox "Nama konsumen tidak boleh kosong!", vbCritical, "Error"
       Exit Sub
    End If

    If AppNota.Range("B9") = "" Or AppNota.Range("H20") = 0 Then
       MsgBox "Isi tidak boleh kosong atau null!", vbCritical, "Error"
       Exit Sub
    End If
    
    If AppNota.Range("K1") = "Null" Then
       MsgBox "Sub Total nota tidak boleh kosong!", vbCritical, "Error"
       Exit Sub
    End If

    If AppNota.Range("K1") = "Kelebihan" Then
       MsgBox "Tidak dapat meyimpan nota." + vbNewLine + "Status nota kelebihan!", vbCritical, "Error"
       Exit Sub
    End If

    If UserForm1.NotaTotal = UserForm1.CekTotal And UserForm1.NotaSisa = UserForm1.CekSisa Then
        ThisWorkbook.Activate
        If MsgBox("Tidak ada perubahan pada jumlah nota." & vbNewLine & _
        "Tetap lanjutkan penyimpanan nota?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then
            Exit Sub
        End If
    End If
    
    'cek pembayaran ke-1
    If UserForm1.BtnNotaRekapDel1.Visible = True Then
        If UserForm1.NotaBayarJml1 = "0" Then
            MsgBox "Jumlah pembayaran ke-1 tidak boleh kosong!", vbCritical, "Error"
            Exit Sub
        End If
        
        Set cn = Module3.db_laporan()
        rs.CursorLocation = adUseClient
        rs.Open "SELECT Tanggal FROM laporan_data WHERE Tanggal=#" & AppNota.Range("C21") & "#", cn, adOpenStatic, adLockReadOnly, adCmdText
        If rs.EOF = True Then
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            MsgBox "Database laporan tanggal " & AppNota.Range("C21").Text & " tidak ditemukan!" & vbNewLine _
                & "Buka kembali form untuk generate laporan!" & vbCritical, "Error"
            Call Module2.LaporanRekapDel1
            Exit Sub
        End If
        rs.Close: Set rs = Nothing
        cn.Close: Set cn = Nothing
        
        If MsgBox("Rekap pembayaran nota ke-1?" & vbNewLine & "Pastikan sudah menerima uang sebesar Rp. " & UserForm1.NotaBayarJml1.Text _
        & vbNewLine & "Data tidak dapat diedit ketika klik tombol 'Yes'", _
        vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
              
        Call Module2.LaporanRekap1 '*loading
    End If

    'cek pembayaran ke-2
    If UserForm1.BtnNotaRekapDel2.Visible = True Then
        If UserForm1.NotaBayarJml2 = "0" Then
            MsgBox "Jumlah pembayaran ke-2 tidak boleh kosong!", vbCritical, "Error"
            Exit Sub
        End If
        
        Set cn = Module3.db_laporan()
        rs.CursorLocation = adUseClient
        rs.Open "SELECT Tanggal FROM laporan_data WHERE Tanggal=#" & AppNota.Range("D21") & "#", cn, adOpenStatic, adLockReadOnly, adCmdText
        If rs.EOF = True Then
            rs.Close: Set rs = Nothing
            cn.Close: Set cn = Nothing
            MsgBox "Database laporan tanggal " & Format(Range("D21"), "dd mmm yyyy") & " tidak ditemukan!", vbCritical, "Error"
            Call Module2.LaporanRekapDel2
            Exit Sub
        End If
        rs.Close: Set rs = Nothing
        cn.Close: Set cn = Nothing
        
        If MsgBox("Rekap pembayaran nota ke-2?" & vbNewLine & "Pastikan sudah menerima uang sebesar Rp. " & UserForm1.NotaBayarJml2.Text _
        & vbNewLine & "Data tidak dapat diedit ketika klik tombol 'Yes'", _
        vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub

        Call Module2.LaporanRekap2 '*loading
    End If

    Call NotaUpdate '*loading
    Call NotaDisable
    With UserForm1
        .BtnNotaBaru.Caption = "Edit Nota"
        .BtnNotaReset.Caption = "Reset"
        .BtnNotaReset.Enabled = True
        .BtnNotaPrint.Enabled = True
        .BtnNotaCancel.Enabled = True
    End With
    Call NotaCariData '*loading
End If

Exit Sub
Salah:
If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
Set rs = Nothing
If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
Set cn = Nothing
If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module1.NotaBaru"
Exit Sub
End Sub

Sub NotaCariData()
'UserForm1.
''.BtnNotaCancel_Click
''.BtnDataCari_Click
''.BtnDataReset_Click
''.BtnPdhSimpan_Click
'Sub NotaBaru

If Module3.cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
    Exit Sub
End If

UserForm1.ListView1.ListItems.Clear
With UserForm1.ListView1.ColumnHeaders
    .Clear
    .Add , , "Nota", 33, lvwColumnLeft
    .Add , , "Tanggal", 60, lvwColumnCenter
    .Add , , "Nama", 135, lvwColumnLeft
    .Add , , "Sub Total", 65, lvwColumnRight
    .Add , , "Diskon", 40, lvwColumnCenter '5
    .Add , , "Net Total", 65, lvwColumnRight
    .Add , , "Bayar", 65, lvwColumnRight
    .Add , , "Sisa", 65, lvwColumnRight
    .Add , , "Status", 60, lvwColumnLeft
    .Add , , "Tanggal-1", 60, lvwColumnCenter '10
    .Add , , "Metode-1", 50, lvwColumnLeft
    .Add , , "Jumlah-1", 60, lvwColumnRight
    .Add , , "Tanggal-2", 60, lvwColumnCenter
    .Add , , "Metode-2", 50, lvwColumnLeft
    .Add , , "Jumlah-2", 60, lvwColumnRight '15
    .Add , , "Barang", 45, lvwColumnLeft
    .Add , , "Tgl. Ambil", 60, lvwColumnCenter
End With

'
'Call ModAnimasi.show_loading("Pencarian database nota... ")
'
Call ModAnimasi.show_loading

On Error GoTo Salah
With UserForm1
    If .CbFilter = "Tanggal" Then
        sql = " BETWEEN #" & .TxtCariData & "# AND #" & .TxtCariData2 & "#"
    ElseIf .CbFilter = "Nama" Then
        sql = " LIKE '%" & .TxtCariData & "%'"
    ElseIf .TxtCariData = "Belum All" Then
        sql = " LIKE 'Belum%'"
    ElseIf .CbFilter = "Nota" Then
        sql = " = " & .TxtCariData & ""
    Else
        sql = " = '" & .TxtCariData & "'" 'status, barang
    End If
End With

Set cn = Module3.db_nota
rs.CursorLocation = adUseClient
rs.Open "SELECT * FROM nota_data WHERE YEAR(Tanggal)='" & UserForm1.CbTahun & "' AND " & UserForm1.CbFilter & sql, cn, adOpenStatic, adLockReadOnly, adCmdText

Dim list As ListItem
Do While Not rs.EOF
    Set list = UserForm1.ListView1.ListItems.Add(, , rs!Nota)
    list.SubItems(1) = Format(rs!Tanggal, "dd.mm.yyyy") 'rs!Tanggal
    list.SubItems(2) = rs!Nama
    list.SubItems(3) = Format(rs!SubTotal, "#,##0")
    list.SubItems(4) = Format(rs!Diskon, "#,##0")
    list.SubItems(5) = Format(rs!Net_Total, "#,##0")
    list.SubItems(6) = Format(rs!Bayar, "#,##0")
    list.SubItems(7) = Format(rs!sisa, "#,##0")
    list.SubItems(8) = IIf(IsNull(rs!Status), "Null", rs!Status)
    list.SubItems(9) = IIf(IsNull(rs!Tanggal_1), "", rs!Tanggal_1)
    list.SubItems(10) = IIf(IsNull(rs!Metode_1), "", rs!Metode_1)
    list.SubItems(11) = IIf(IsNull(rs!Jumlah_1), "", Format(rs!Jumlah_1, "#,##0"))
    list.SubItems(12) = IIf(IsNull(rs!Tanggal_2), "", rs!Tanggal_2)
    list.SubItems(13) = IIf(IsNull(rs!Metode_2), "", rs!Metode_2)
    list.SubItems(14) = IIf(IsNull(rs!Jumlah_2), "", Format(rs!Jumlah_2, "#,##0"))
    list.SubItems(15) = IIf(IsNull(rs!Barang), "", rs!Barang)
    list.SubItems(16) = IIf(IsNull(rs!Tgl_Ambil), "", rs!Tgl_Ambil)
    rs.MoveNext
Loop
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

If UserForm1.ListView1.ListItems.Count = 0 Then
    MsgBox "Database pencarian nota tidak ada atau masih kosong!", vbExclamation, "Peringatan"
    Exit Sub
End If

Dim item As ListItem
Dim c As Long

For c = 1 To UserForm1.ListView1.ListItems.Count
    Set item = UserForm1.ListView1.ListItems.item(c)
    If item.SubItems(8) <> "Lunas" Then
        With UserForm1.ListView1.ListItems.item(c)
            .ForeColor = &HD0&
            .ListSubItems(1).ForeColor = &HD0&
            .ListSubItems(2).ForeColor = &HD0&
            .ListSubItems(3).ForeColor = &HD0&
            .ListSubItems(4).ForeColor = &HD0&
            .ListSubItems(5).ForeColor = &HD0&
            .ListSubItems(6).ForeColor = &HD0&
            .ListSubItems(7).ForeColor = &HD0&
            .ListSubItems(8).ForeColor = &HD0&
        End With
    End If
    
    If item.SubItems(8) = "Hapus" Then
        With UserForm1.ListView1.ListItems.item(c)
            .ForeColor = vbBlue
            .ListSubItems(1).ForeColor = vbBlue
            .ListSubItems(2).ForeColor = vbBlue
            .ListSubItems(3).ForeColor = vbBlue
            .ListSubItems(4).ForeColor = vbBlue
            .ListSubItems(5).ForeColor = vbBlue
            .ListSubItems(6).ForeColor = vbBlue
            .ListSubItems(7).ForeColor = vbBlue
            .ListSubItems(8).ForeColor = vbBlue
        End With
    End If
    
    With UserForm1.ListView1.ListItems.item(c)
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
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module1.NotaCariData"
End Sub

Sub PindahReset1()
Dim AppNota As Worksheet
Set AppNota = ThisWorkbook.Sheets("Nota")
Application.ScreenUpdating = False
With AppNota
    .Range("K1") = ""
    .Range("G3:G6") = ""
    .Range("B9:H18").ClearContents
    .Range("C21:D23") = ""
    .Range("C26:C27") = ""
    .Range("K9:K10") = ""
    .Range("K1").Select
End With
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Membersihkan area nota ke-1... ")


With UserForm1
    .PdhNomor1 = ""
    .PdhStatus1 = ""
    .PdhTanggal1 = ""
    .PdhNama1 = ""
    .PdhTahun1 = "Null"
    .PdhSubTotal1 = 0
    .PdhDiskon1 = 0
    .PdhNetTotal1 = 0
    .PdhBayar1 = 0
    .PdhSisa1 = 0
    .PdhTgl11 = ""
    .PdhMtd11 = ""
    .PdhJml11 = ""
    .PdhTgl12 = ""
    .PdhMtd12 = ""
    .PdhJml12 = ""
    .LbNota1.Enabled = False
    .BtnPdhReset1.Enabled = False
    .BtnPdhSimpan.Enabled = False
End With
End Sub

Sub PindahReset2()
Dim AppNota As Worksheet
Set AppNota = ThisWorkbook.Sheets("Nota")
Application.ScreenUpdating = False
With AppNota
    .Range("G32:G35") = ""
    .Range("B38:H47").ClearContents
    .Range("C50:D52") = ""
End With
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Membersihkan area nota ke-2... ")


With UserForm1
    .PdhNomor2 = ""
    .PdhStatus2 = ""
    .PdhTanggal2 = ""
    .PdhNama2 = ""
    .PdhTahun2 = "Null"
    .PdhSubTotal2 = 0
    .PdhDiskon2 = 0
    .PdhNetTotal2 = 0
    .PdhBayar2 = 0
    .PdhSisa2 = 0
    .PdhTgl21 = ""
    .PdhMtd21 = ""
    .PdhJml21 = ""
    .PdhTgl22 = ""
    .PdhMtd22 = ""
    .PdhJml22 = ""
    .LbNota1.Enabled = False
    .BtnPdhReset2.Enabled = False
    .BtnPdhSimpan.Enabled = False
End With
End Sub

Sub PindahIsi()
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

If UserForm1.LbNota1.value = "" Then
MsgBox "Tidak dapat seleksi area kosong", vbCritical, "Error"
Exit Sub
End If

If AppNota.Range("G32") = "" Then
MsgBox "Tidak dapat melakukan aksi." & vbNewLine & "Nomor Nota-2 tidak boleh kosong!", vbExclamation, "Peringatan"
Exit Sub
End If

If AppNota.Range("B10") = "" Then
MsgBox "Tidak dapat melakukan aksi." & vbNewLine & "Nota-1 isi tidak boleh kosong!", vbExclamation, "Peringatan"
Exit Sub
End If

If Not AppNota.Range("B47") = "" Then
MsgBox "Tidak dapat melakukan aksi." & vbNewLine & "Nota-2 isi sudah penuh!", vbExclamation, "Peringatan"
Exit Sub
End If

Dim NotaSisa As Double: NotaSisa = AppNota.Range("H24") - UserForm1.LbNota1.Column(6)
If NotaSisa < 0 Then
MsgBox "Tidak dapat melakukan aksi." + vbCrLf + "Sisa pada Nota-1 minus.", vbExclamation, "Peringatan"
Exit Sub
End If

Dim minValue As Single: minValue = WorksheetFunction.Min(Range("H9:H18"))
Dim minSisa As Double: minSisa = AppNota.Range("H24") - minValue
If minValue > minSisa Then
MsgBox "Tidak dapat melakukan aksi." + vbCrLf + "Minimal sisa pada nota-1 adalah Rp. " + Format(minValue, "#,##0") + vbCrLf + "Tambah Rp. " + Format(minSisa, "#,##0") + " lagi untuk pindah isi nota.", vbExclamation, "Peringatan"
Exit Sub
End If

AppNota.Range("K10") = UserForm1.LbNota1.Column(0)
If AppNota.Range("K12").value > 0 Then
    MsgBox "Tema/judul tidak boleh sama! Gunakan angka atau huruf dibelakang tema/judul!", vbExclamation, "Peringatan!"
    With AppNota
        .Range("K1").Select
        .Range("K10") = ""
    End With
    With UserForm1.LbNota1
        .Selected(.ListIndex) = False
    End With
    Exit Sub
End If

On Error GoTo Salah
Set cn = Module3.db_nota()
cn.Execute "UPDATE nota_isi SET Nota='" & AppNota.Range("G32") & "' WHERE Nota=" & AppNota.Range("G3") & " AND Tema='" & UserForm1.LbNota1.Column(0) & "'"
cn.Close: Set cn = Nothing

Dim say
Application.ScreenUpdating = False
Range("B9:H18").Find(What:=UserForm1.LbNota1.value, LookIn:=xlValues, LookAt:=xlWhole).Activate
say = ActiveCell.Row
Range("B" & say & ":H" & say).Copy
Range("B38:B47").Find("").Select
ActiveCell.PasteSpecial xlPasteValues

Range("B" & say & ":H" & say).ClearContents
Range("B9", Range("B9:H18")).Sort Key1:=Range("H9"), Order1:=xlAscending, Header:=xlNo
Range("K1").Select
Application.ScreenUpdating = True


Call ModAnimasi.show_loading("Memindahkan isi nota ")


'If AppNota.Range("H24") < 0 Then Call PindahBayar
Call NotaStatus 'Status nota-1
Call PindahStatus 'Status nota-2
Call PindahView

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Error Module1.PindahIsi"
End Sub

Sub PindahBayar()
Dim Nota1_sisa As String
Dim Nota1_tgl1, Nota1_mtd1, Nota1_byr1 As Range
Dim Nota1_tgl2, Nota1_mtd2, Nota1_byr2 As Range
Dim Nota2_tgl1, Nota2_mtd1, Nota2_byr1 As Range
Dim Nota2_tgl2, Nota2_mtd2, Nota2_byr2 As Range
Dim Lebihan, CekMinus As Double
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")

With AppNota
Nota1_sisa = .Range("H24").value

Set Nota1_tgl1 = .Range("C21")
Set Nota1_mtd1 = .Range("C22")
Set Nota1_byr1 = .Range("C23")

Set Nota1_tgl2 = .Range("D21")
Set Nota1_mtd2 = .Range("D22")
Set Nota1_byr2 = .Range("D23")

Set Nota2_tgl1 = .Range("C50")
Set Nota2_mtd1 = .Range("C51")
Set Nota2_byr1 = .Range("C52")

Set Nota2_tgl2 = .Range("D50")
Set Nota2_mtd2 = .Range("D51")
Set Nota2_byr2 = .Range("D52")
End With

If Not IsEmpty(Nota1_byr2) Then
    Lebihan = Nota1_sisa * -1
    CekMinus = CDbl(Nota1_byr2) - Lebihan
    
    If Not CekMinus <= 0 Then
        Nota1_byr2 = CDbl(Nota1_byr2) - Lebihan
        If IsEmpty(Nota2_byr1) Then
            Nota2_tgl1.value = Nota1_tgl2.value
            Nota2_mtd1.value = Nota1_mtd2.value
            Nota2_byr1 = Lebihan
        ElseIf Not IsEmpty(Nota2_byr1) And Nota1_tgl2 = Nota2_tgl1 Then
            Nota2_byr1 = CDbl(Nota2_byr1) + Lebihan
        ElseIf IsEmpty(Nota2_byr2) Then
            Nota2_tgl2.value = Nota1_tgl2.value
            Nota2_mtd2.value = Nota1_mtd2.value
            Nota2_byr2 = Lebihan
        Else
            Nota2_byr2 = CDbl(Nota2_byr2) + Lebihan
        End If
    Else
        Nota1_byr2 = CDbl(Nota1_byr2) - Lebihan
        Nota1_byr1 = CDbl(Nota1_byr1) + CDbl(Nota1_byr2)
        
        If IsEmpty(Nota2_byr1) Then
            Nota2_tgl1.value = Nota1_tgl2.value
            Nota2_mtd1.value = Nota1_mtd2.value
            Nota2_byr1 = Nota1_byr2 * -1
        ElseIf Not IsEmpty(Nota2_byr1) And Nota1_tgl2 = Nota2_tgl1 Then
            Nota2_byr1 = CDbl(Nota2_byr1) - CDbl(Nota1_byr2)
        ElseIf IsEmpty(Nota2_byr2) Then
            Nota2_tgl2.value = Nota1_tgl2.value
            Nota2_mtd2.value = Nota1_mtd2.value
            Nota2_byr2 = Nota1_byr2 * -1
        Else
            Nota2_byr2 = CDbl(Nota2_byr2) - CDbl(Nota1_byr2)
        End If
    End If
    
    If Nota1_byr2 <= 0 Then
        Nota1_tgl2.value = ""
        Nota1_mtd2.value = ""
        Nota1_byr2.value = ""
    End If
Else 'If Not IsEmpty(Nota1_byr1) Then
    Lebihan = Nota1_sisa * -1
    Nota1_byr1 = CDbl(Nota1_byr1) - Lebihan
    
    If IsEmpty(Nota2_byr1) Then
        Nota2_tgl1.value = Nota1_tgl1.value
        Nota2_mtd1.value = Nota1_mtd1.value
        Nota2_byr1 = Lebihan
    ElseIf Not IsEmpty(Nota2_byr1) And Nota1_tgl1 = Nota2_tgl1 Then
        Nota2_byr1 = CDbl(Nota2_byr1) + Lebihan
    ElseIf IsEmpty(Nota2_byr2) Then
        Nota2_tgl2.value = Nota1_tgl1.value
        Nota2_mtd2.value = Nota1_mtd1.value
        Nota2_byr2 = Lebihan
    Else
        Nota2_byr2 = CDbl(Nota2_byr2) + Lebihan
    End If
End If


Call ModAnimasi.show_loading("Kalkulasi data transaksi nota... ")

End Sub

Sub PindahStatus()
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
With AppNota
    If .Range("H49") = 0 Then 'subtotal
        .Range("G35") = "Null"
    Else
        If .Range("H52") > 0 Then 'bayar
            If .Range("H51") < .Range("H52") Then
                .Range("G35") = "Kelebihan"
            ElseIf .Range("H51") = .Range("H52") Then
                .Range("G35") = "Lunas"
            Else
                .Range("G35") = "Belum Lunas"
            End If
        Else
            .Range("G35") = "Belum DP"
        End If
    End If
    UserForm1.PdhStatus2.Text = .Range("G35").Text
End With
End Sub

Sub PindahView()

Call ModAnimasi.show_loading("Refresh form nota pindah... ")


With UserForm1
    .PdhSubTotal1.Text = Range("H20").Text
    .PdhDiskon1.Text = Range("H21").Text
    .PdhNetTotal1.Text = Range("H22").Text
    .PdhBayar1.Text = Range("H23").Text
    .PdhSisa1.Text = Range("H24").Text
    .PdhTgl11.Text = Range("C21").Text
    .PdhMtd11.Text = Range("C22").Text
    .PdhJml11.Text = Range("C23").Text
    .PdhTgl12.Text = Range("D21").Text
    .PdhMtd12.Text = Range("D22").Text
    .PdhJml12.Text = Range("D23").Text
    
    .PdhSubTotal2.Text = Range("H49").Text
    .PdhDiskon2.Text = Range("H50").Text
    .PdhNetTotal2.Text = Range("H51").Text
    .PdhBayar2.Text = Range("H52").Text
    .PdhSisa2.Text = Range("H53").Text
    .PdhTgl21.Text = Range("C50").Text
    .PdhMtd21.Text = Range("C51").Text
    .PdhJml21.Text = Range("C52").Text
    .PdhTgl22.Text = Range("D50").Text
    .PdhMtd22.Text = Range("D51").Text
    .PdhJml22.Text = Range("D52").Text
    If Not .LbNota1.ListIndex = -1 Then .LbNota1.Selected(.LbNota1.ListIndex) = False
    If .BtnPdhReset1.Enabled = True Then .BtnPdhReset1.Enabled = False
    If .BtnPdhReset2.Enabled = True Then .BtnPdhReset2.Enabled = False
    If .BtnPdhSimpan.Enabled = False Then .BtnPdhSimpan.Enabled = True
    If .BtnPdhCancel.Enabled = True Then .BtnPdhCancel.Enabled = False
    If .MultiPage2.Visible = True Then .MultiPage2.Visible = False
    If .FrameCariNota.Visible = True Then .FrameCariNota.Visible = False
    .BtnPdhSimpan.SetFocus
End With
End Sub

Sub PindahNota()
'UserForm1.BtnPdhSimpan_Click
Dim AppNota As Worksheet: Set AppNota = ThisWorkbook.Sheets("Nota")
AppNota.Activate

Range("G3:G5").value = Range("G32:G34").value
Range("B9:H18").value = Range("B38:H47").value
Range("C21:D23").value = Range("C50:D52").value
Range("K1").value = Range("G35").value
Range("K4").value = Range("G36").value

With UserForm1
    .PdhNomor1 = Range("G3")
    .PdhTanggal1 = Range("G4")
    .PdhNama1 = Range("G5")
    .PdhStatus1.Text = Range("K1").Text
    .PdhSubTotal1.Text = Range("H20").Text
    .PdhDiskon1.Text = Range("H21").Text
    .PdhNetTotal1.Text = Range("H22").Text
    .PdhBayar1.Text = Range("H23").Text
    .PdhSisa1.Text = Range("H24").Text
    .PdhTgl11.Text = Range("C21").Text
    .PdhMtd11.Text = Range("C22").Text
    .PdhJml11.Text = Range("C23").Text
    .PdhTgl12.Text = Range("D21").Text
    .PdhMtd12.Text = Range("D22").Text
    .PdhJml12.Text = Range("D23").Text
End With


Call ModAnimasi.show_loading("Menyiapkan penyimpanan nota ke-2... ")

End Sub

Sub PrintNotaDB()
If Module3.cek_db_nota() = "False" Then
    MsgBox "Tidak dapat mengakses database nota!", vbCritical, "Error"
    Exit Sub
End If

If UserForm1.ListView1.ListItems.Count = 0 Then
    MsgBox "Database nota tidak ada atau masih kosong!", vbExclamation, "Peringatan"
    Exit Sub
End If

Dim db, query As String
Dim i As Long
Dim PrintNota As Worksheet
db = ThisWorkbook.Sheets("Master").Range("C1").Text
Set PrintNota = ThisWorkbook.Sheets("Print Nota")

On Error GoTo Salah
With UserForm1
    If .CbFilter = "Tanggal" Then
        sql = " BETWEEN #" & .TxtCariData & "# AND #" & .TxtCariData2 & "#"
    ElseIf .CbFilter = "Nama" Then
        sql = " LIKE '%" & .TxtCariData & "%'"
    ElseIf .TxtCariData = "Belum All" Then
        sql = " LIKE 'Belum%'"
    ElseIf .CbFilter = "Nota" Then
        sql = " = " & .TxtCariData & ""
    Else
        sql = " = '" & .TxtCariData & "'" 'status, barang
    End If
End With

query = "SELECT Nota,Tanggal,Nama,Subtotal,Diskon,Net_Total,Bayar,Sisa,Status FROM nota_data " _
    & " WHERE YEAR(Tanggal) = '" & UserForm1.CbTahun & "' AND " & UserForm1.CbFilter & sql & ""
    
Set cn = Module3.db_nota()
rs.CursorLocation = adUseClient
rs.Open query, cn, adOpenDynamic, adLockReadOnly, adCmdText

If Not rs.EOF Then
    Application.ScreenUpdating = False
    With PrintNota
        .Activate
        i = .Cells(Rows.Count, "A").End(xlUp).Row
        .Range("A2:I" & i).ClearContents
        .Range("A2").CopyFromRecordset rs
        .Columns("B").NumberFormat = "dd mmm yyyy"
    End With
    Application.ScreenUpdating = True
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing

With PrintNota.PageSetup
    .LeftFooter = ""
    .CenterFooter = ""
    .RightFooter = ""
End With


Call ModAnimasi.show_loading("Generate database print nota... ")


Application.PrintCommunication = False
With PrintNota.PageSetup
    .PrintArea = PrintNota.Range("A1:I" & PrintNota.Range("A" & Rows.Count).End(xlUp).Row).Address
    .FitToPagesWide = 1
    .FitToPagesTall = False
    .LeftFooter = "Dicetak oleh " & Environ("COMPUTERNAME") & vbLf & Format(Date, "dd-mm-yyyy") & Format(Time, " hh:mm:ss")
    .CenterFooter = "Lokasi file database " & vbLf & db
    .RightFooter = "Arsip database nota " & vbLf & "&P dari total &N halaman"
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
PrintNota.PageSetup.PrintArea = ""

Exit Sub
Salah:
    If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
    Set rs = Nothing
    If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
    Set cn = Nothing
    If Err <> 0 Then MsgBox "Kode Error: " & Err.Number & vbNewLine & Err.Description, vbCritical, "Module1.PrintNotaDB"
End Sub
