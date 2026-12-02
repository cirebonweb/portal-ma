Option Explicit
Dim Wb As Workbook
Dim AppLaporan As Worksheet

Private Sub UserForm_Initialize()
Set Wb = ThisWorkbook
Set AppLaporan = Wb.Sheets("Laporan")

With AppLaporan
.Activate
TxtDiserahkan = .Range("C38")
TxtDiterima = .Range("E38")
TxtDiketahui = .Range("H38")
End With
End Sub

Private Sub TxtDiserahkan_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtDiserahkan.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub TxtDiterima_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtDiterima.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub TxtDiketahui_KeyPress(ByVal KeyAscii As MSForms.ReturnInteger)
If TxtDiketahui.SelStart = 0 Then KeyAscii = Asc(UCase(Chr(KeyAscii)))
End Sub

Private Sub BtnSimpan_Click()
If TxtDiserahkan = "Null" Or TxtDiterima = "Null" Or TxtDiketahui = "Null" Or TxtDiserahkan = "" Or TxtDiterima = "" Or TxtDiketahui = "" Then
MsgBox "Semua kolom wajib diisi!", vbExclamation, "Peringatan"
Exit Sub
End If

Set Wb = ThisWorkbook
Set AppLaporan = Wb.Sheets("Laporan")

With AppLaporan
    .Range("C38") = TxtDiserahkan
    .Range("E38") = TxtDiterima
    .Range("H38") = TxtDiketahui
End With

With UserForm1
    .TxtRptDiserahkan.Text = Range("C38").Text
    .TxtRptDiterima.Text = Range("E38").Text
    .TxtRptDiketahui.Text = Range("H38").Text
End With

MsgBox "Berhasil memperbaharui data laporan.", vbInformation, "Sukses"
Unload Me
Call Module2.LaporanUpdate
Call Module2.LaporanCariData
End Sub

Private Sub UserForm_QueryClose(Cancel As Integer, CloseMode As Integer)
UserForm1.show
End Sub

Private Sub UserForm_Deactivate()
Unload Me
End Sub
