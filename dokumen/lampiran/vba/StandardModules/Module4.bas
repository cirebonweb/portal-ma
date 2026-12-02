Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Private Sub SumSubTotal()
Dim sql, tahun, Bulan, tgl1, tgl2 As String

tahun = ThisWorkbook.Sheets("Home").ListTahun
Bulan = ThisWorkbook.Sheets("Home").ListBulan.ListIndex + 1
tgl1 = Bulan & "/1/" & tahun
tgl2 = Format(Application.EoMonth(CDate(tgl1), 0), "m/d/yyyy")
sql = "SELECT MIN(Net_Total) AS Rendah, MAX(Net_Total) AS Tinggi, ROUND(AVG(Net_Total), 0) AS Rata FROM nota_data" _
    & " WHERE YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & Bulan & "'"

Set cn = Module3.db_nota()
rs.CursorLocation = adUseClient
rs.Open sql, cn, adOpenStatic, adLockReadOnly

Dim StatNota As Worksheet
Set StatNota = ThisWorkbook.Sheets("Stat Nota")

If Not rs.EOF Then
    Range("I6") = rs!Rendah
    Range("I7") = rs!Tinggi
    Range("I8") = rs!Rata
End If
rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing
End Sub

Sub test111()
'MsgBox "" & IIf(IsEmpty(UserForm1.InputLebar), "Null", "'" & CDbl(UserForm1.InputLebar) & "'") & ","
'Dim Lebar As String
'If UserForm1.InputLebar = "" Then Lebar = "Null" Else Lebar = CDbl(UserForm1.InputLebar)
'MsgBox Lebar
'
'sql = "INSERT INTO nota_isi (Nota,Tema,Bahan,L,P,Qty,Harga,Subtotal) VALUES " _
'    & "('" & UserForm1.NotaNomor & "','" & UserForm1.InputTema & "','" & UserForm1.InputBahan & "'," _
'    & "'" & Lebar & "'," _
'    & "'" & CDbl(UserForm1.InputQty) & "','" & CDbl(UserForm1.InputHarga) & "','" & CDbl(UserForm1.InputJumlah) & "')"
'MsgBox sql
'Dim i As Long
'With Sheets("Stat Nota")
'    i = .Cells(Rows.Count, "A").End(xlUp).Row
'    .Range("A1:E" & i).Select
'    .Names.Add Name:="AreaPivotNota", RefersTo:=Selection
'End With

'Sheets("Stat Nota").Range("A1:F" & Sheets("Stat Nota").Range("A" & Rows.Count).End(xlUp).Row).Selection
Dim Stat As Worksheet
Dim tahun, Bulan, tgl1, tgl2 As String
Dim i As Long
Dim Days As Date

Set Stat = Worksheets("Data")
tahun = Sheet1.ListTahun
Bulan = Sheet1.ListBulan.ListIndex + 1
tgl1 = Bulan & "/1/" & tahun
tgl2 = Format(Application.EoMonth(CDate(tgl1), 0), "m/d/yyyy")

Stat.Range("A3") = tgl1
Days = Int(CDate(tgl2) - CDate(tgl1))

i = 3
Do
i = i + 1
Stat.Cells(i, 1) = Stat.Cells(i - 1, 1) + 1
Loop While i < 3 + Days
    
'Dim FirstDate As Date
'Dim LastDate As Date
'Dim NextDate As Date
'Dim i As Long
'Dim Stat As Worksheet
'Set Stat = ThisWorkbook.Sheets("Nota Pindah")
'
'FirstDate = #12/1/2020#
'LastDate = #12/31/2020#
'NextDate = FirstDate
'
'Application.ScreenUpdating = False
'With Stat
'i = .Cells(Rows.Count, "C").End(xlUp).Row
'.Range("C2:C" & i).ClearContents
'.Range("C2").Select
'End With
'
'Do Until NextDate > LastDate
'    'ActiveCell.value = NextDate
'    'ActiveCell.Offset(1, 0).Select
'    Stat.Range("C2").Cells.value = NextDate
'    Stat.Range("C2").Cells.Offset(1, 0).Select
'    NextDate = NextDate + 1
'Loop
'Application.ScreenUpdating = False
End Sub

Sub Bulan()
UserForm1.CbBulan.list = Array("January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December")
'MsgBox UserForm1.CbBulan.ListIndex
End Sub

Sub tahun()
Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

'Set cn = Module3.db_nota
'UserForm1.CbTahun.RowSource = "SELECT YEAR(Tanggal) AS Tahun FROM nota_data GROUP BY YEAR(Tanggal)"
'Exit Sub

'Dim cn As New ADODB.Connection
'Dim rs As New ADODB.Recordset

Set cn = Module3.db_nota

rs.Open "SELECT YEAR(Tanggal) AS tahun FROM nota_data GROUP BY YEAR(Tanggal)", cn
Do While Not rs.EOF
    UserForm1.CbTahun.AddItem rs!tahun
    rs.MoveNext
Loop

rs.Close: Set rs = Nothing
cn.Close: Set cn = Nothing
'SELECT YEAR(Tanggal) AS Tahun FROM nota_data GROUP BY YEAR(Tanggal);
End Sub

Sub Dynamic_Field_Number()
'Techniques to find and set the Field based on the column name.
  
Dim lo As ListObject
Dim a, b, c As Long
  
  'Set reference to the first Table on the sheet
  Set lo = Sheets("Stat Nota").ListObjects(1)
  
  'Set filter field
  b = lo.ListColumns("Tanggal").Index
  c = lo.ListColumns("Nama").Index
  
  'Use Match function for regular ranges
  'iCol = WorksheetFunction.Match("Product", Sheet1.Range("B3:G3"), 0)

  'Use the variable for the Field parameter value
    lo.Range.AutoFilter _
          Field:=b, _
          Criteria1:=">=1/1/2020", _
          Operator:=xlAnd, _
          Criteria2:="<=1/31/2020"
  'lo.Range.AutoFilter _
          Field:=iCol, _
          Criteria1:=">=1/1/2020", _
          Operator:=xlAnd, _
          Criteria2:="<=1/2/2020"
          
  lo.Range.AutoFilter Field:=c ', Criteria1:="*adis*"

End Sub

Sub gantinama()
Dim myFile As Object
Dim FileCopy, FilePaste As String
Set myFile = CreateObject("Scripting.FileSystemObject")
FileCopy = Application.GetOpenFilename("Format file (*.jpg;*.jpeg;*.png), *.jpg;*.jpeg;*.png", , "Pilih foto bukti transfer..", , False)

FilePaste = "C:\Users\PC Mesin\Pictures\Saved Pictures\Example File Renamed" & "." & myFile.GetExtensionName(FileCopy)
'Call myFile.CopyFile(FileCopy, FilePaste, True)

'FileCopy = Left(FileBuka, InStr(FileBuka, ".") - 1)
'MsgBox myFile.GetExtensionName(FileBuka)
'filePath = "C:\Users\PC Mesin\Pictures\a50e5e839949d2f19271d83c12bd0abc.jpg"
End Sub

Sub Macro1()
UserForm1.ListView1.ListItems(3).Checked = True
'MsgBox CDate(UserForm1.NotaTanggal)
'MsgBox CDate(UserForm1.NotaTanggalCek)
'UserForm1.ListBox1.Selected(2) = True
'If UserForm1.ListView2.ListItems.Count = 0 Then MsgBox "null"
End Sub

Sub macro2()
With ActiveSheet
    .Range("C21").value = "8/30/2023"
    .Range("C22").value = "Cash"
    .Range("C23").value = "200000"
    
'    .Range("D21").value = "8/17/2023"
'    .Range("D22").value = "Transfer"
'    .Range("D23").value = "50000"
End With
End Sub

Sub macro3()
Dim AppNota As Worksheet
Dim Nota1_sisa As String
Dim Nota1_tgl1, Nota1_mtd1, Nota1_byr1 As Range
Dim Nota1_tgl2, Nota1_mtd2, Nota1_byr2 As Range
Dim Nota2_tgl1, Nota2_mtd1, Nota2_byr1 As Range
Dim Nota2_tgl2, Nota2_mtd2, Nota2_byr2 As Range
Dim Lebihan, CekMinus As Double

Set AppNota = ThisWorkbook.Sheets("Nota Pindah")
With AppNota
    Nota1_sisa = .Range("H24").value
    
    Set Nota1_tgl1 = .Range("C21")
    Set Nota1_mtd1 = .Range("C22")
    Set Nota1_byr1 = .Range("C23")
    
    Set Nota1_tgl2 = .Range("D21")
    Set Nota1_mtd2 = .Range("D22")
    Set Nota1_byr2 = .Range("D23")
    
    Set Nota2_tgl1 = .Range("C47")
    Set Nota2_mtd1 = .Range("C48")
    Set Nota2_byr1 = .Range("C49")
    
    Set Nota2_tgl2 = .Range("D47")
    Set Nota2_mtd2 = .Range("D48")
    Set Nota2_byr2 = .Range("D49")
End With

'If Nota1_sisa < 0 And Not IsEmpty(Nota1_byr2) Then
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
End If

'If Nota1_sisa < 0 And Not IsEmpty(Nota1_byr1) Then
If Not IsEmpty(Nota1_byr1) Then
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

End Sub
