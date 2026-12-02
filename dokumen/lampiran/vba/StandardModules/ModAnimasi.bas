Option Explicit
Public TampilProgres As TampilProgres
Public timerID As LongPtr

Public Sub delay(Optional durasiDetik As Double = 0.7)
    Dim t As Double: t = Timer
    Do While Timer - t < durasiDetik
        DoEvents
    Loop
End Sub

'Call efek_scroll(inv, 52) 'Scroll ke A52
'Call efek_scroll(inv, 1, "C") 'Scroll ke C1
Public Sub efek_scroll(sheet As Worksheet, targetRow As Long, Optional colName As String = "A")
    Dim currentRow As Long
    sheet.Activate
    currentRow = ActiveWindow.ScrollRow

    If currentRow < targetRow Then
        Do While currentRow < targetRow
            currentRow = currentRow + 1
            ActiveWindow.ScrollRow = currentRow
            DoEvents
            Sleep 15 ' delay 10 milidetik
        Loop
    ElseIf currentRow > targetRow Then
        Do While currentRow > targetRow
            currentRow = currentRow - 1
            ActiveWindow.ScrollRow = currentRow
            DoEvents
            Sleep 15
        Loop
    End If

    sheet.Range(colName & targetRow).Select
End Sub

Public Sub show_loading(Optional Message As String = "Memproses data ...", Optional Duration As Double = 0.5)
    With TampilLoading
        .TeksLoading = Message
        .durasiDetik = Duration
        .show vbModal
    End With
End Sub

Public Sub show_progres(msg As String, Optional durasi As Double = 0.7)
    Set TampilProgres = New TampilProgres
    With TampilProgres
        .durationMin = durasi
        .lbl_Value1.Caption = msg
        .show vbModeless
        DoEvents
    End With
    timerID = SetTimer(0, 0, 25, AddressOf show_progres_timer)
End Sub

Public Sub show_progres_stop()
    On Error Resume Next
    If Not TampilProgres Is Nothing Then
        With TampilProgres
            .lbl_Progress.Width = 260
            .lbl_Value.Caption = "100 %"
            .lbl_Value1.Caption = "Selesai"
            .Repaint
        End With
    End If

    KillTimer 0, timerID
    Unload TampilProgres
    Set TampilProgres = Nothing
End Sub

Private Sub show_progres_timer( _
    ByVal hWnd As LongPtr, ByVal uMsg As Long, _
    ByVal idEvent As LongPtr, ByVal dwTime As Long)

    On Error Resume Next
    If TampilProgres Is Nothing Then Exit Sub

    Dim elapsed As Double: elapsed = Timer - TampilProgres.startTime
    Dim persen As Integer
    persen = WorksheetFunction.RoundUp((elapsed / TampilProgres.durationMin) * 100, 0)
    If persen > 100 Then persen = 100

    TampilProgres.lbl_Progress.Width = (persen / 100) * 260
    TampilProgres.lbl_Value.Caption = persen & " %"

    If persen = 100 Then
        Call show_progres_stop
    End If

    DoEvents
End Sub

'Call ModFungsi.geser_atas(TxtFilter, 630)
'Call ModFungsi.geser_atas(TxtFilter, 630, 3)
Public Sub geser_atas(ctrl As Control, targetTop As Single, Optional stepSize As Single = 25)
    Do While ctrl.Top <> targetTop
        ctrl.Top = ctrl.Top + Sgn(targetTop - ctrl.Top) * stepSize
        If Abs(ctrl.Top - targetTop) < stepSize Then ctrl.Top = targetTop
        DoEvents: Sleep 1
    Loop
End Sub

Public Sub geser_kiri(ctrl As Control, targetLeft As Single, Optional stepSize As Single = 25)
    Do While ctrl.Left <> targetLeft
        ctrl.Left = ctrl.Left + Sgn(targetLeft - ctrl.Left) * stepSize
        If Abs(ctrl.Left - targetLeft) < stepSize Then ctrl.Left = targetLeft
        DoEvents: Sleep 1
    Loop
End Sub

Public Sub geser_lebar(ctrl As Control, targetWidth As Single, Optional stepSize As Single = 25)
    Do While ctrl.Width <> targetWidth
        ctrl.Width = ctrl.Width + Sgn(targetWidth - ctrl.Width) * stepSize
        If Abs(ctrl.Width - targetWidth) < stepSize Then ctrl.Width = targetWidth
        DoEvents: Sleep 1
    Loop
End Sub

Public Sub geser_tinggi(ctrl As Control, targetHeight As Single, Optional stepSize As Single = 25)
    Do While ctrl.Height <> targetHeight
        ctrl.Height = ctrl.Height + Sgn(targetHeight - ctrl.Height) * stepSize
        If Abs(ctrl.Height - targetHeight) < stepSize Then ctrl.Height = targetHeight
        DoEvents: Sleep 1
    Loop
End Sub

'Public SuaraNotifikasi As String
'Public Sub show_loading_suara(Optional TargetForm As Object = Nothing, Optional Message As String = "Memproses ...", _
'    Optional Duration As Double = 1, Optional TipeProses As Variant)
'    Dim suara As String
'
'    Select Case LCase(TipeProses)
'        Case "pesan", "progressDialog"
'            suara = "C:\Windows\Media\Windows Background.wav"
'        Case "form", "progressBukaForm"
'            suara = "C:\Windows\Media\Windows Error.wav"
'        Case "data", "progressGetData"
'            suara = "C:\Windows\Media\Windows Ding.wav"
'        Case Else
'            suara = ""  'default
'    End Select
'
'    With TampilLoading
'        .TeksLoading = Message
'        .durasiDetik = Duration
'        .SuaraNotifikasi = suara
'        If TargetForm Is Nothing Then .TujuanFormName = vbNullString Else .TujuanFormName = TargetForm.Name
'        .show vbModal
'    End With
'End Sub

Private Sub show_loading_tes()
'Call ModAnimasi.show_loading("Menyiapkan form data ...", 1, "form")
'Call ModAnimasi.show_loading("Menyiapkan form input ...", 0.9, "form")
'Call ModAnimasi.show_loading("Mengakses data server ...", 1.5, "data")
Call ModAnimasi.show_loading
'Call ModAnimasi.show_loading("Menghapus data server ...", , "")
'PlaySound "C:\Windows\Media\Windows Background.wav", 0, &H1 Or &H20000
End Sub
