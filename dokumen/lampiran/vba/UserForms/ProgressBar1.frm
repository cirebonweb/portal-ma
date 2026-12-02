Option Explicit

Private Sub UserForm_Initialize()
Call Module5.SystemButtonSettings(Me, False)
End Sub

Function Progress(Name As String, Progress_Percentage As Single, Optional Unload_After_Completion As Boolean = True)
On Error Resume Next
show False
VBA.DoEvents
Dim Total_width, Current_W As Single
Total_width = 260
Current_W = (Total_width / 100) * Progress_Percentage
lbl_Progress.Width = Current_W
lbl_Value1.Caption = Name
lbl_Value.Caption = Format(Progress_Percentage, "0") & " %"
If Unload_After_Completion = True And Progress_Percentage = 100 Then Unload Me
End Function
