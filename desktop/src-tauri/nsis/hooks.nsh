!macro NSIS_HOOK_PREINSTALL
  ; Stop any running SCMS FST app or lingering php.exe inside $INSTDIR so DLLs are never locked.
  nsExec::ExecToLog 'powershell.exe -NoProfile -WindowStyle Hidden -Command "Get-CimInstance Win32_Process -Filter \"Name=''php.exe'' OR Name=''scms-fst-desktop.exe''\" | Where-Object { $$_.ExecutablePath -like ''$INSTDIR*'' } | ForEach-Object { Stop-Process -Id $$_.ProcessId -Force -ErrorAction SilentlyContinue }"'
  Sleep 500
!macroend

!macro NSIS_HOOK_PREUNINSTALL
  nsExec::ExecToLog 'powershell.exe -NoProfile -WindowStyle Hidden -Command "Get-CimInstance Win32_Process -Filter \"Name=''php.exe'' OR Name=''scms-fst-desktop.exe''\" | Where-Object { $$_.ExecutablePath -like ''$INSTDIR*'' } | ForEach-Object { Stop-Process -Id $$_.ProcessId -Force -ErrorAction SilentlyContinue }"'
  Sleep 500
!macroend
