Option Explicit
Dim url As String

Private Sub UserForm_Initialize()
Dim FileFolder, FileNama, FilePaste As String
Dim Wb As Workbook: Set Wb = ThisWorkbook
Dim AppMaster As Worksheet: Set AppMaster = Wb.Sheets("Master")

With UserForm1
    If .NotaBayarThn1.BackColor = &HFFFF& Then
        FileFolder = AppMaster.Range("C4") & .NotaBayarThn1 & "\"
        FileNama = "Nota " & .NotaNomor & " - Transfer 1.jpg"
    Else
        FileFolder = AppMaster.Range("C4") & .NotaBayarThn2 & "\"
        FileNama = "Nota " & .NotaNomor & " - Transfer 2.jpg"
    End If
End With

If Dir(FileFolder & FileNama) = "" Then
    ListView1.Visible = True
    Image1.PictureSizeMode = 1
    TxtGbr.Visible = False
    LblGbr.Visible = False
    Exit Sub
End If

TxtNama = FileNama
TxtPath = FileFolder & FileNama
Image1.Picture = LoadPicture(TxtPath)
TxtGbr.Visible = True
LblGbr.Visible = True
End Sub

Private Sub Image1_BeforeDragOver(ByVal Cancel As MSForms.ReturnBoolean, ByVal Data As MSForms.DataObject, ByVal X As Single, ByVal Y As Single, ByVal DragState As MSForms.fmDragState, ByVal Effect As MSForms.ReturnEffect, ByVal Shift As Integer)
ListView1.Visible = True
Image1.PictureSizeMode = 1
TxtGbr.Visible = False
LblGbr.Visible = False
End Sub

Private Sub Image1_DblClick(ByVal Cancel As MSForms.ReturnBoolean)
On Error GoTo Salah
CreateObject("WScript.Shell").Run ("""" & TxtPath & """")
Exit Sub
Salah: MsgBox "Gagal mengambil file." & vbNewLine & "File sudah dihapus atau ganti nama.", vbCritical, "Error"
End Sub

Private Sub ListView1_OLEDragDrop(Data As MSComctlLib.DataObject, Effect As Long, Button As Integer, Shift As Integer, X As Single, Y As Single)
On Error GoTo Salah
Dim FilePath, FileName As String
FilePath = Data.Files(1)
FileName = Dir(FilePath)

TxtNama = FileName
TxtPath = FilePath
Image1.Picture = LoadPicture(FilePath)
ListView1.Visible = False
BtnSimpan.Enabled = True

Exit Sub
Salah: MsgBox "Format ekstensi gambar harus .jpg", vbExclamation, "Peringatan"
TxtPath = "Null"
TxtNama = "Format ekstensi gambar: .jpg"
BtnSimpan.Enabled = False
End Sub

Private Sub BtnPNG_Click()
url = "https://convertio.co/png-jpg/"
ActiveWorkbook.FollowHyperlink Address:=url, NewWindow:=False, AddHistory:=True
End Sub

Private Sub BtnJPEG_Click()
url = "https://convertio.co/jpeg-jpg/"
ActiveWorkbook.FollowHyperlink Address:=url, NewWindow:=False, AddHistory:=True
End Sub

Private Sub BtnSimpan_Click()
Dim myFile As Object
Dim FileFolder, FileNama, FilePaste As String
Set myFile = CreateObject("Scripting.FileSystemObject")
Dim Wb As Workbook: Set Wb = ThisWorkbook
Dim AppMaster As Worksheet: Set AppMaster = Wb.Sheets("Master")

With UserForm1
    If .NotaBayarThn1.BackColor = &HFFFF& Then
        FileFolder = AppMaster.Range("C4") & .NotaBayarThn1 & "\"
        FileNama = "Nota " & .NotaNomor & " - Transfer 1.jpg"
    Else
        FileFolder = AppMaster.Range("C4") & .NotaBayarThn2 & "\"
        FileNama = "Nota " & .NotaNomor & " - Transfer 2.jpg"
    End If
End With

If Not myFile.FolderExists(FileFolder) Then
    myFile.CreateFolder (FileFolder)
End If

FilePaste = FileFolder & FileNama
'FilePaste = FileFolder & FileNama & "." & myFile.GetExtensionName(TxtPath)

If Not Dir(FilePaste) = "" Then
    If MsgBox("Timpa gambar yang sudah ada?", vbYesNo + vbQuestion, "Konfirmasi") = vbNo Then Exit Sub
End If

Call myFile.CopyFile(TxtPath, FilePaste, True)
TxtNama = myFile.GetFileName(FilePaste)
TxtPath = FilePaste
MsgBox "Bukti transfer: " & TxtNama & " berhasil disimpan", vbInformation, "Sukses"
BtnSimpan.Enabled = False
Unload Me
End Sub

Private Sub UserForm_QueryClose(Cancel As Integer, CloseMode As Integer)
With UserForm1
    If .NotaBayarThn1.BackColor = &HFFFF& Then
        .NotaBayarThn1.BackColor = &HFF00&
    Else
        .NotaBayarThn2.BackColor = &HFF00&
    End If
    .show
End With
End Sub

Private Sub UserForm_Deactivate()
    Unload Me
End Sub
