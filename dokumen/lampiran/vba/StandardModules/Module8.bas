Sub Macro6()
Dim DatabaseFile As String
DatabaseFile = "db_umum.xlsm"
Dim CekExcel As Boolean
CekExcel = IsWorkBookOpen(DatabaseFile)
If CekExcel Then Exit Sub

ActiveWorkbook.UpdateLink Name:=ActiveWorkbook.LinkSources
Application.OnTime DateAdd("s", 10, Now), "Update_Links"

Dim AppHarga As Worksheet
Set AppHarga = ThisWorkbook.Sheets("Harga")
If AppHarga.Range("J2") = AppHarga.Range("H2") Then Exit Sub
AppHarga.Range("J2") = AppHarga.Range("H2")
MsgBox "Ada pembaharuan pada db_umum yang dirubah oleh " & Range("I2"), vbInformation, "Informasi"
End Sub

Sub Macro7()
Dim strFile_Path As String
strFile_Path = "D:\App Nota\log.txt"
Open strFile_Path For Append As #1
'Write #1, Environ("COMPUTERNAME"); Module3.GetIpLokal; Now()
Write #1, Environ("COMPUTERNAME") & " :: " & Module3.GetIpLokal & " :: " & Format(Now(), "dd-mm-yyyy hh:mm:ss")
Close #1

'Dim fso As Object: Set fso = CreateObject("Scripting.FileSystemObject")
'Dim strPath As String: strPath = "D:\App Nota\log.txt"
'Dim oFile As Object: Set oFile = fso.CreateTextFile(strPath)
'
'oFile.WriteLine "test2"
''oFile.WriteBlankLines (2)
'oFile.Close
'
'Set fso = Nothing
'Set oFile = Nothing
   
End Sub
