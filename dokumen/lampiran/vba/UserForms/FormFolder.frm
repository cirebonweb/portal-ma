Option Explicit

Private Sub UserForm_Initialize()
Dim Wb As Workbook: Set Wb = ThisWorkbook
Dim AppMaster As Worksheet: Set AppMaster = Wb.Sheets("Master")

With AppMaster
    TxtNota = .Range("C1")
    TxtLaporan = .Range("C2")
    TxtUmum = .Range("C3")
    TxtTransfer = .Range("C4")
    TxtBackup = .Range("C5")
    TxtLaporanIsi = .Range("C6")
    TxtPass1 = .Range("C7")
    TxtPass2 = .Range("C7")
End With
End Sub

Private Sub CekInput()
If BtnSimpan.Enabled = True Then BtnSimpan.Enabled = False
If BtnCek.Enabled = False Then BtnCek.Enabled = True
End Sub

Private Sub TxtNota_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekNota = "Cek" Then CekNota = "Cek"
End Sub

Private Sub TxtLaporan_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekLaporan = "Cek" Then CekLaporan = "Cek"
End Sub

Private Sub TxtUmum_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekUmum = "Cek" Then CekUmum = "Cek"
End Sub

Private Sub TxtTransfer_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekTransfer = "Cek" Then CekTransfer = "Cek"
End Sub

Private Sub TxtBackup_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekBackup = "Cek" Then CekBackup = "Cek"
End Sub

Private Sub TxtPass1_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekKey = "Cek" Then CekKey = "Cek"
End Sub

Private Sub TxtPass2_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekKey = "Cek" Then CekKey = "Cek"
End Sub

Private Sub TxtLaporanIsi_KeyDown(ByVal KeyCode As MSForms.ReturnInteger, ByVal Shift As Integer)
CekInput
If Not CekLaporanIsi = "Cek" Then CekLaporanIsi = "Cek"
End Sub

Private Sub Image1_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim CekFile As Object
Dim CekDb As String

Set CekFile = CreateObject("Scripting.FileSystemObject")
CekDb = ThisWorkbook.Sheets("Master").Range("C1")

If CekFile.FileExists(CekDb) Then
    Shell "Explorer.exe /select," & CekDb, vbMaximizedFocus
Else
    MsgBox "Database nota tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
End If
End Sub

Private Sub Image2_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim CekFile As Object
Dim CekDb As String

Set CekFile = CreateObject("Scripting.FileSystemObject")
CekDb = ThisWorkbook.Sheets("Master").Range("C2")

If CekFile.FileExists(CekDb) Then
    Shell "Explorer.exe /select," & CekDb, vbMaximizedFocus
Else
    MsgBox "Database laporan tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
End If
End Sub

Private Sub Image3_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim CekFile As Object
Dim CekDb As String

Set CekFile = CreateObject("Scripting.FileSystemObject")
CekDb = ThisWorkbook.Sheets("Master").Range("C3")

If CekFile.FileExists(CekDb) Then
    Shell "Explorer.exe /select," & CekDb, vbMaximizedFocus
Else
    MsgBox "Database Umum tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
End If
End Sub

Private Sub Image4_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim Path, Folder As String
Path = ThisWorkbook.Sheets("Master").Range("C4")
Folder = Dir(Path, vbDirectory)

If Folder = vbNullString Then
    MsgBox "Folder tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
Else
    Shell "Explorer.exe /select," & Path, vbNormalFocus
End If
End Sub

Private Sub Image5_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim Path, Folder As String
Path = ThisWorkbook.Sheets("Master").Range("C5")
Folder = Dir(Path, vbDirectory)

If Folder = vbNullString Then
    MsgBox "Folder tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
Else
    Shell "Explorer.exe /select," & Path, vbNormalFocus
End If
End Sub

Private Sub Image6_MouseDown(ByVal Button As Integer, ByVal Shift As Integer, ByVal X As Single, ByVal Y As Single)
Dim Path, Folder As String
Path = ThisWorkbook.Sheets("Master").Range("C6")
Folder = Dir(Path, vbDirectory)

If Folder = vbNullString Then
    MsgBox "Folder tidak ditemukan atau jaringan bermasalah!", vbCritical, "Error"
Else
    Shell "Explorer.exe /select," & Path, vbNormalFocus
End If
End Sub

Private Sub CekNota_Change()
If CekNota = "Ok" Then
    CekNota.ForeColor = &HFF0000
    TxtNota.BackColor = &HFFFFFF
    Image1.Visible = True
ElseIf CekNota = "Cek" Then
    CekNota.ForeColor = &H8000&
    TxtNota.BackColor = &HF2FFF4
    Image1.Visible = False
Else
    CekNota.ForeColor = &HFF&
    TxtNota.BackColor = &HF0F0FF
    Image1.Visible = False
End If
End Sub

Private Sub CekLaporan_Change()
If CekLaporan = "Ok" Then
    CekLaporan.ForeColor = &HFF0000
    TxtLaporan.BackColor = &HFFFFFF
    Image2.Visible = True
ElseIf CekLaporan = "Cek" Then
    CekLaporan.ForeColor = &H8000&
    TxtLaporan.BackColor = &HF2FFF4
    Image2.Visible = False
Else
    CekLaporan.ForeColor = &HFF&
    TxtLaporan.BackColor = &HF0F0FF
    Image2.Visible = False
End If
End Sub

Private Sub CekUmum_Change()
If CekUmum = "Ok" Then
    CekUmum.ForeColor = &HFF0000
    TxtUmum.BackColor = &HFFFFFF
    Image3.Visible = True
ElseIf CekUmum = "Cek" Then
    CekUmum.ForeColor = &H8000&
    TxtUmum.BackColor = &HF2FFF4
    Image3.Visible = False
Else
    CekUmum.ForeColor = &HFF&
    TxtUmum.BackColor = &HF0F0FF
    Image3.Visible = False
End If
End Sub

Private Sub CekTransfer_Change()
If CekTransfer = "Ok" Then
    CekTransfer.ForeColor = &HFF0000
    TxtTransfer.BackColor = &HFFFFFF
    Image4.Visible = True
ElseIf CekTransfer = "Cek" Then
    CekTransfer.ForeColor = &H8000&
    TxtTransfer.BackColor = &HF2FFF4
    Image4.Visible = False
Else
    CekTransfer.ForeColor = &HFF&
    TxtTransfer.BackColor = &HF0F0FF
    Image4.Visible = False
End If
End Sub

Private Sub CekBackup_Change()
If CekBackup = "Ok" Then
    CekBackup.ForeColor = &HFF0000
    TxtBackup.BackColor = &HFFFFFF
    Image5.Visible = True
ElseIf CekBackup = "Cek" Then
    CekBackup.ForeColor = &H8000&
    TxtBackup.BackColor = &HF2FFF4
    Image5.Visible = False
Else
    CekBackup.ForeColor = &HFF&
    TxtBackup.BackColor = &HF0F0FF
    Image5.Visible = False
End If
End Sub

Private Sub CekLaporanIsi_Change()
If CekLaporanIsi = "Ok" Then
    CekLaporanIsi.ForeColor = &HFF0000
    TxtLaporanIsi.BackColor = &HFFFFFF
    Image6.Visible = True
ElseIf CekLaporanIsi = "Cek" Then
    CekLaporanIsi.ForeColor = &H8000&
    TxtLaporanIsi.BackColor = &HF2FFF4
    Image6.Visible = False
Else
    CekLaporanIsi.ForeColor = &HFF&
    TxtLaporanIsi.BackColor = &HF0F0FF
    Image6.Visible = False
End If
End Sub

Private Sub CekKey_Change()
If CekKey = "Ok" Then
    CekKey.ForeColor = &HFF0000
    TxtPass1.BackColor = &HFFFFFF
    TxtPass2.BackColor = &HFFFFFF
ElseIf CekKey = "Cek" Then
    CekKey.ForeColor = &H8000&
    TxtPass1.BackColor = &HF2FFF4
    TxtPass2.BackColor = &HF2FFF4
Else
    CekKey.ForeColor = &HFF&
    TxtPass1.BackColor = &HF0F0FF
    TxtPass2.BackColor = &HF0F0FF
End If
End Sub

Private Sub BtnCek_Click()
If Not TxtNota = "" And Dir(TxtNota) <> "" Then CekNota = "Ok" Else CekNota = "Error"
If Not TxtLaporan = "" And Dir(TxtLaporan) <> "" Then CekLaporan = "Ok" Else CekLaporan = "Error"
If Not TxtUmum = "" And Dir(TxtUmum) <> "" Then CekUmum = "Ok" Else CekUmum = "Error"

Dim CekFolder As Object: Set CekFolder = CreateObject("Scripting.FileSystemObject")
If Not TxtTransfer = "" And CekFolder.FolderExists(TxtTransfer) Then CekTransfer = "Ok" Else CekTransfer = "Error"
If Not TxtBackup = "" And CekFolder.FolderExists(TxtBackup) Then CekBackup = "Ok" Else CekBackup = "Error"
If TxtPass1 = TxtPass2 Then CekKey = "Ok" Else CekKey = "Error"
If Not TxtLaporanIsi = "" And CekFolder.FolderExists(TxtLaporanIsi) Then CekLaporanIsi = "Ok" Else CekLaporanIsi = "Error"

Dim s As String: s = "Error"
If CekNota = s Or CekLaporan = s Or CekUmum = s Or CekTransfer = s Or CekBackup = s Or CekKey = s Or CekLaporanIsi = s Then Exit Sub
BtnCek.Enabled = False
BtnSimpan.Enabled = True

'Dim i As Integer
'For i = 1 To 2
'    If Controls("Cek" & i) = "Error" Then MsgBox "Error"
'Next i
End Sub

Private Sub BtnSimpan_Click()
Dim Wb As Workbook: Set Wb = ThisWorkbook
Dim AppMaster As Worksheet: Set AppMaster = Wb.Sheets("Master")

With AppMaster
    .Range("C1") = TxtNota
    .Range("C2") = TxtLaporan
    .Range("C3") = TxtUmum
    .Range("C4") = TxtTransfer
    .Range("C5") = TxtBackup
    .Range("C6") = TxtLaporanIsi
    .Range("C7") = TxtPass1
End With
Wb.Save
BtnSimpan.Enabled = False
MsgBox "Berhasil memperbaharui lokasi database!", vbInformation, "Sukses"
Unload Me
End Sub

Private Sub UserForm_Deactivate()
Unload Me
End Sub

Private Sub UserForm_QueryClose(Cancel As Integer, CloseMode As Integer)
If BtnSimpan.Enabled = True Then If MsgBox("Simpan perubahan lokasi database?", vbYesNo + vbQuestion, "Konfirmasi") = vbYes Then BtnSimpan_Click
End Sub
