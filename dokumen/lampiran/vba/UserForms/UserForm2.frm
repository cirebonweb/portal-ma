'option compare database
Option Explicit

Private Sub CommandButton1_Click()

MsgBox "berhasil disimpan"
End Sub

Private Sub ListView1_DblClick()
If ListView1.SelectedItem.Index <= 0 Then Exit Sub
TextBox1 = ListView1.SelectedItem
TextBox2 = ListView1.SelectedItem.SubItems(1)
TextBox3 = ListView1.SelectedItem.SubItems(2)
TextBox4 = ListView1.SelectedItem.SubItems(3)

'MsgBox "SELECT * FROM nota_isi WHERE Nota = " & ListView1.SelectedItem
'Range("G3") = ListView1.SelectedItem
'Range("G4") = ListView1.SelectedItem.SubItems(1)
'Range("G5") = ListView1.SelectedItem.SubItems(2)
'Range("M13") = CDbl(TextBox4)
End Sub

Private Sub UserForm_Initialize()
With ListView1.ColumnHeaders
    .Clear
    .Add , , "Nota", 30, lvwColumnLeft
    .Add , , "Tanggal", 55, lvwColumnCenter
    .Add , , "Nama", 100, lvwColumnLeft
    .Add , , "Sub Total", 60, lvwColumnRight
    .Add , , "Diskon", 40, lvwColumnCenter '5
    .Add , , "Net Total", 60, lvwColumnRight
    .Add , , "Bayar", 60, lvwColumnRight
    .Add , , "Sisa", 60, lvwColumnRight
    .Add , , "Status", 60, lvwColumnCenter
    .Add , , "Tanggal-1", 55, lvwColumnCenter '10
    .Add , , "Metode-1", 55, lvwColumnCenter
    .Add , , "Jumlah-1", 55, lvwColumnRight
    .Add , , "Tanggal-2", 55, lvwColumnCenter
    .Add , , "Metode-2", 55, lvwColumnCenter
    .Add , , "Jumlah-2", 55, lvwColumnRight '15
    .Add , , "Barang", 55, lvwColumnCenter
    .Add , , "Tgl. Ambil", 55, lvwColumnCenter
End With

Dim cn As New ADODB.Connection
Dim rs As New ADODB.Recordset

Set cn = Module3.db_nota
rs.Open "select * from nota_data", cn, adOpenDynamic, adLockOptimistic
ListView1.ListItems.Clear

Dim list As ListItem
Do While Not rs.EOF
    Set list = ListView1.ListItems.Add(, , rs!Nota)
    list.SubItems(1) = rs!Tanggal
    list.SubItems(2) = rs!Nama
    list.SubItems(3) = Format(rs!SubTotal, "#,##0")
    list.SubItems(4) = rs!Diskon
    list.SubItems(5) = rs!Net_Total
    list.SubItems(6) = rs!Bayar
    list.SubItems(7) = rs!sisa
    list.SubItems(8) = IIf(IsNull(rs!Status), "Null", rs!Status)
    list.SubItems(9) = IIf(IsNull(rs!Tanggal_1), "", rs!Tanggal_1)
    list.SubItems(10) = IIf(IsNull(rs!Metode_1), "", rs!Metode_1)
    list.SubItems(11) = IIf(IsNull(rs!Jumlah_1), "", rs!Jumlah_1)
    list.SubItems(12) = IIf(IsNull(rs!Tanggal_2), "", rs!Tanggal_2)
    list.SubItems(13) = IIf(IsNull(rs!Metode_2), "", rs!Metode_2)
    list.SubItems(14) = IIf(IsNull(rs!Jumlah_2), "", rs!Jumlah_2)
    list.SubItems(15) = IIf(IsNull(rs!Barang), "", rs!Barang)
    list.SubItems(16) = IIf(IsNull(rs!Tgl_Ambil), "", rs!Tgl_Ambil)
    rs.MoveNext
Loop

rs.Close: cn.Close
Set rs = Nothing: Set cn = Nothing

End Sub
