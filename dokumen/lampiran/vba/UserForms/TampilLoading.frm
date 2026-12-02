Option Explicit
'Public TujuanFormName As String
Public TeksLoading As String
Public durasiDetik As Double

Private Sub UserForm_Initialize()
    Call ModFungsi.hide_close(Me)
    DoEvents
    lbl_Progress.Width = 0
    lbl_Value.Caption = "0 %"
    lbl_Value1.Caption = ""
End Sub

Private Sub UserForm_Activate()
    Dim hWnd As LongPtr
    hWnd = FindWindow(vbNullString, Me.Caption)
    SetWindowPos hWnd, -1, 0, 0, 0, 0, &H1 Or &H2

    Dim t As Double: t = Timer
    Dim p As Single

    Do
        p = (Timer - t) / durasiDetik
        If p > 1 Then p = 1
        Progress TeksLoading, p * 100, False
        DoEvents
    Loop While p < 1

    Progress "Selesai", 100, True
End Sub

Public Function Progress(Name As String, Progress_Percentage As Single, Optional Unload_After_Completion As Boolean = True)
    On Error Resume Next
    If Not Me.Visible Then Me.show vbModeless
    DoEvents

    Dim Total_width As Single: Total_width = 260
    lbl_Progress.Width = (Total_width / 100) * Progress_Percentage
    lbl_Value1.Caption = Name
    lbl_Value.Caption = Format(Progress_Percentage, "0") & " %"

    If Unload_After_Completion And Progress_Percentage = 100 Then
'        Dim formTarget As Object
'        If Len(TujuanFormName) > 0 Then Set formTarget = VBA.UserForms.Add(TujuanFormName)
        Unload Me  'setelah persiapan
'        If Not formTarget Is Nothing Then
'            formTarget.show vbModal
'        End If
    End If
End Function

'Public Function Progress(Name As String, Progress_Percentage As Single, Optional Unload_After_Completion As Boolean = True)
'    On Error Resume Next
'    If Not Me.Visible Then Me.show vbModeless
'    DoEvents
'
'    Dim Total_width As Single: Total_width = 260
'    lbl_Progress.Width = (Total_width / 100) * Progress_Percentage
'    lbl_Value1.Caption = Name
'    lbl_Value.Caption = Format(Progress_Percentage, "0") & " %"
'
'    If Unload_After_Completion And Progress_Percentage = 100 Then
'        If Len(Dir(SuaraNotifikasi)) > 0 Then
'            PlaySound SuaraNotifikasi, 0, &H1 Or &H20000
'        End If
'
'        Dim formTarget As Object
'        If Len(TujuanFormName) > 0 Then
'            Set formTarget = VBA.UserForms.Add(TujuanFormName)
'        End If
'
'        Unload Me  'setelah persiapan
'
'        If Not formTarget Is Nothing Then
'            formTarget.show vbModal
'        End If
'    End If
'End Function
