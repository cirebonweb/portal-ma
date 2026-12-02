Option Explicit

'If Not ModFungsi.get_akses("form_DataInvoice") Then Exit Sub
Public Function get_akses(ByVal info As String) As Boolean
    Dim Ws As Worksheet: Set Ws = ThisWorkbook.Sheets("Login")
    Dim nilai As Variant

    Select Case LCase(info)
        Case "form_lokasi_db": nilai = Ws.Range("B1").value
        Case "form_user_list": nilai = Ws.Range("B2").value
        Case "form_user_akses": nilai = Ws.Range("B3").value
        Case "form_user_log": nilai = Ws.Range("B4").value
        Case "form_kas_kode": nilai = Ws.Range("B5").value
        Case "form_kas_biaya": nilai = Ws.Range("B6").value
        Case "sheet_kas_utama": nilai = Ws.Range("B7").value
        Case "sheet_kas_advertising": nilai = Ws.Range("B8").value
        Case "sheet_kas_printing": nilai = Ws.Range("B9").value
        Case "form_data_konsumen": nilai = Ws.Range("B10").value
        Case "form_data_invoice": nilai = Ws.Range("B11").value
        Case "form_master_invoice": nilai = Ws.Range("B12").value
        Case Else: nilai = "False"
    End Select

    If Trim(nilai) = "True" Then
        get_akses = True
    Else
        MsgBox "Anda tidak memiliki akses ke fitur ini!", vbCritical, "Akses Ditolak"
        get_akses = False
    End If
End Function

'ModFungsi.get_profil("id")
Public Function get_profil(ByVal info As String) As String
    Dim Ws As Worksheet: Set Ws = ThisWorkbook.Sheets("Profil")
    Select Case LCase(info)
        Case "id": get_profil = Ws.Range("C4").value
        Case "nama": get_profil = Ws.Range("C5").value
        Case "wa": get_profil = Ws.Range("C6").value
        Case Else: get_profil = ""
    End Select
End Function

Public Function get_sheet(ByVal info As String) As Worksheet
    Dim sheetMap As Object: Set sheetMap = CreateObject("Scripting.Dictionary")
    
    sheetMap.Add "profil", "Profil"
    sheetMap.Add "invoice", "Invoice"
    sheetMap.Add "invoice_2", "Invoice 2"
    sheetMap.Add "login", "Login"
    sheetMap.Add "kas_utama", "Kas Utama"
    sheetMap.Add "kas_advertising", "Kas Advertising"
    sheetMap.Add "kas_printng", "Kas Printng"
    sheetMap.Add "master", "Master"
    sheetMap.Add "data_laba_lugi", "Data Laba Rugi"
    sheetMap.Add "data_kas", "Data Kas"
    sheetMap.Add "data_kasbon", "Data Kasbon"
    
    Dim key As String: key = Trim(LCase(info))
    If sheetMap.Exists(key) Then
        Set get_sheet = ThisWorkbook.Sheets(sheetMap(key))
    Else
        Set get_sheet = Nothing
        MsgBox "Nama sheet tidak ditemukan!", vbCritical, "Fungsi Get Sheet"
    End If
End Function

Public Sub hide_close(frm As Object)
    Dim hWnd As LongPtr
    Dim lStyle As LongPtr

    ' Ambil handle window berdasarkan caption/nama userform
    hWnd = FindWindow("ThunderDFrame", vbNullString)
    If hWnd = 0 Then Exit Sub

    ' Ambil style window saat ini
    lStyle = GetWindowLong(hWnd, GWL_STYLE)
    lStyle = lStyle And Not WS_SYSMENU

    ' Terapkan style baru ke window
    Call SetWindowLong(hWnd, GWL_STYLE, lStyle)
    Call DrawMenuBar(hWnd)
End Sub

Public Sub hide_title(frm As Object)
    #If VBA7 Then
        Dim lStyle As LongPtr, lFrmHandle As LongPtr
    #Else
        Dim lStyle As Long, lFrmHandle As Long
    #End If
    lFrmHandle = FindWindow("ThunderDFrame", frm.Caption)
    lStyle = GetWindowLong(lFrmHandle, GWL_STYLE)
    lStyle = lStyle And Not WS_CAPTION
    SetWindowLong lFrmHandle, GWL_STYLE, lStyle
    DrawMenuBar lFrmHandle
End Sub

'ModFungsi.terbilang(123)
Public Function terbilang(ByVal angka As Currency) As String
    If angka = 0 Then
        terbilang = "Nol Rupiah"
    ElseIf angka < 0 Then
        terbilang = "Minus " & terbilang_mod(Abs(angka)) & " Rupiah"
    Else
        terbilang = terbilang_mod(angka) & " Rupiah"
    End If
End Function

' Fungsi internal yang membaca angka ke teks
Private Function terbilang_mod(ByVal angka As Currency) As String
    Dim hasil As String
    Dim sisa As Currency

    If angka >= 1000000000000# Then
        sisa = angka Mod 1000000000000#
        hasil = terbilang_mod(angka \ 1000000000000#) & " Triliun"
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 1000000000 Then
        sisa = angka Mod 1000000000
        hasil = terbilang_mod(angka \ 1000000000) & " Miliar"
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 1000000 Then
        sisa = angka Mod 1000000
        hasil = terbilang_mod(angka \ 1000000) & " Juta"
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 1000 Then
        sisa = angka Mod 1000
        If angka \ 1000 = 1 Then
            hasil = "Seribu"
        Else
            hasil = terbilang_mod(angka \ 1000) & " Ribu"
        End If
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 100 Then
        sisa = angka Mod 100
        If angka \ 100 = 1 Then
            hasil = "Seratus"
        Else
            hasil = terbilang_mod(angka \ 100) & " Ratus"
        End If
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 20 Then
        sisa = angka Mod 10
        hasil = terbilang_mod(angka \ 10) & " Puluh"
        If sisa > 0 Then hasil = hasil & " " & terbilang_mod(sisa)

    ElseIf angka >= 12 Then
        hasil = terbilang_mod(angka Mod 10) & " Belas"

    ElseIf angka = 11 Then
        hasil = "Sebelas"
    ElseIf angka = 10 Then
        hasil = "Sepuluh"
    Else
        hasil = Split("Nol Satu Dua Tiga Empat Lima Enam Tujuh Delapan Sembilan", " ")(angka)
    End If

    terbilang_mod = Trim(hasil)
End Function

'Public Sub log_invoice(logConn As ADODB.Connection, _
'                        idInv As Long, _
'                        logInfo As String, _
'                        keterangan As String, _
'                        sebelum As Variant, _
'                        sesudah As Variant)
'
'    If Trim(CStr(sebelum)) <> Trim(CStr(sesudah)) Then
'        Dim logAdminID As String: logAdminID = ThisWorkbook.Sheets("Profil").Range("C4").value
'
'        Dim sql As String
'        sql = "INSERT INTO log_invoice (id_inv, log_info, log_ket, log_sebelum, log_sesudah, log_admin) VALUES " & _
'              "(" & idInv & ", '" & Replace(logInfo, "'", "''") & "', '" & Replace(keterangan, "'", "''") & "', '" & Replace(sebelum, "'", "''") & "', '" & Replace(sesudah, "'", "''") & "', '" & Replace(logAdminID, "'", "''") & "')"
'        logConn.Execute sql
'    End If
'End Sub



