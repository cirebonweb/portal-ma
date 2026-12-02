Sub Macro4()
'ActiveWindow.ScrollRow = 1
'ActiveWindow.ScrollRow = 40
Dim StatNota As Worksheet
Set StatNota = ThisWorkbook.Sheets("Stat Nota")
With StatNota
    If .Range("A31") = "" Then .Range("B31") = "" Else .Range("B31") = .Range("H31")
    If .Range("A32") = "" Then .Range("B32") = "" Else .Range("B32") = .Range("H32")
    If .Range("A33") = "" Then .Range("B33") = "" Else .Range("B33") = .Range("H33")
End With
'StatNota.Range("F2:F32").ClearContents
'StatNota.Range("F2") = "1/1/2023"
'StatNota.Range("F2").AutoFill Destination:=StatNota.Range("F2:F32"), Type:=xlFillDays
'StatNota.Range("F40") = "1/1/2021"
'Selection.AutoFill Destination:=StatNota.Range("F40:F51"), Type:=xlFillMonths
End Sub

Sub closing()
Dim cn As ADODB.Connection
Dim rs As ADODB.Recordset
Set cn = Module3.db_umum

If Not rs Is Nothing Then If rs.State = adStateOpen Then rs.Close
Set rs = Nothing

If Not cn Is Nothing Then If cn.State = adStateOpen Then cn.Close
Set cn = Nothing
End Sub

Sub Kode()
Range("B31").Formula = "=SUMIFS($J$3:$J$33,$I$3:$I$33,"""">=""""&A31,$I$3:$I$33,""""<=""""&A31)"
'Range("I2") = Now
'MsgBox Range("C21")
'With UserForm1.ListView1
'    .SetFocus
'    .HideSelection = False
'    .SelectedItem = .FindItem(UserForm1.ListIndex1)
'End With

'rs.CursorLocation = adUseClient
'rs.Open sql, cn, adOpenStatic, adLockReadOnly
'rs.Open sql, cn, adOpenDynamic, adLockOptimistic, adCmdText
'IIf(IsNull(rs!Total), "", rs!Total)

'#Total Nota
'rs.CursorLocation = adUseClient
'rs.Open "SELECT COUNT(Status) AS Total FROM nota_data" _
'    & " WHERE YEAR(Tanggal) = '" & tahun & "' AND MONTH(Tanggal) = '" & bulan & "'", cn, adOpenStatic, adLockReadOnly
'If Not rs.EOF Then
'    StatNota.Range("J1") = IIf(IsNull(rs!Total), "0", rs!Total)
'End If
'rs.Close: Set rs = Nothing

'#get database next cell
'If rs.EOF = False Then
'    Application.ScreenUpdating = False
'    With AppLaporan
'        .Activate
'        .Range("B3:J31").ClearContents
'        .Range("B3").Select
'    End With
'
'    rs.MoveFirst
'    Do While Not rs.EOF
'        For i = 0 To rs.Fields.Count - 1
'            ActiveCell.value = rs.Fields(i).value
'            ActiveCell.Offset(0, 1).Activate
'        Next i
'            ActiveCell.Offset(1, -i).Activate
'        rs.MoveNext
'    Loop
'    Application.ScreenUpdating = True
'Else
'    AppLaporan.Range("B3:J31").ClearContents
'End If
'rs.Close: Set rs = Nothing

'.Range("A1:E" & i).Select
'.Names.Add Name:="AreaPivotNota", RefersTo:=Selection

'.Range("F40") = "1/1/" & tahun
'.Range("F40").AutoFill Destination:=StatNota.Range("F40:F51"), Type:=xlFillMonths 'xlFillDays

'Dim Days
'Days = Int(CDate(tgl2) - CDate(tgl1))
'Dim b As Long
'b = 2
'Do
'b = b + 1
'StatNota.Cells(b, 6) = StatNota.Cells(b - 1, 6) + 1
'Loop While b < 2 + Days
End Sub
