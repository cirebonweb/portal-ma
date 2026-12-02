
Option Explicit
Public startTime As Double
Public durationMin As Double
Private formClosed As Boolean

Private Sub UserForm_Initialize()
    Call ModFungsi.hide_close(Me)
    DoEvents
    lbl_Progress.Width = 0
    lbl_Value.Caption = "0 %"
    lbl_Value1.Caption = ""
End Sub

Private Sub UserForm_Activate()
    Me.lbl_Progress.Width = 0
    Me.lbl_Value.Caption = "0 %"
    If durationMin <= 0 Then durationMin = 0.5
    startTime = Timer
End Sub

Public Sub UpdateProgress()
    If formClosed Then Exit Sub

    Dim elapsed As Double
    elapsed = Timer - startTime
    Dim persen As Integer
    persen = IIf(elapsed < durationMin, (elapsed / durationMin) * 100, 100)

    Dim maxWidth As Single
    maxWidth = 260 ' <- Ganti dengan ukuran sebenarnya lebar maksimum

    lbl_Progress.Width = (persen / 100) * maxWidth
    lbl_Value.Caption = persen & " %"
End Sub

Public Sub ForceClose2()
    On Error Resume Next
    KillTimer 0, timerID
    Unload Me
End Sub

