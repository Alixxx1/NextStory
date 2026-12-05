; قبل ما المسطّب يشيل النسخة القديمة: نشيل وصلة public\storage (junction) لوحدها (RMDir من غير /r مش بيدخل جواها)،
; وإلا مسح فولدر النسخة القديمة بيمشي وراها ويمسح لوجو المحل وصوره من بيانات المستخدم.
!macro customInit
  ; النسخة القديمة لسه شغالة (البرنامج/PHP/واتساب) ماسكة ملفات ← المسطّب كان بيطلّع Error/Retry في النص.
  ; ممنوع taskkill /T: التحديث من جوه البرنامج بيشغّل المسطّب كابن للبرنامج، فكان بيقفل نفسه معاه والتحديث ما بيكملش (1.0.28 لـ 1.0.30)
  ${If} ${Silent}
  ${AndIfNot} ${UAC_IsInnerInstance}
    ${GetParameters} $R8
    ClearErrors
    ${GetOptions} $R8 "--force-run" $R9
    ${IfNot} ${Errors} ; نسخة قديمة شغّلت المسطّب على طول (من غير نافذة تحديث) ← نافذة "جاري التحديث" من هنا
      InitPluginsDir
      File "/oname=$PLUGINSDIR\update-ui.ps1" "${PROJECT_DIR}\update-ui.ps1"
      ExecShell "open" "powershell.exe" `-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "$PLUGINSDIR\update-ui.ps1" -Version ${VERSION} -App "$INSTDIR\${APP_EXECUTABLE_FILENAME}"` SW_HIDE
      Sleep 2500 ; البرنامج القديم بيقفل نفسه وسيرفره
    ${EndIf}
  ${EndIf}
  nsExec::Exec 'taskkill /F /IM "${APP_EXECUTABLE_FILENAME}"'
  nsExec::Exec `powershell -NoProfile -NonInteractive -Command "Get-CimInstance Win32_Process | Where-Object { $$_.Name -ne 'powershell.exe' -and $$_.Name -notlike '*Setup*' -and $$_.Name -notlike 'Uninstall*' -and ($$_.ExecutablePath -like '*\${PRODUCT_FILENAME}\*' -or $$_.CommandLine -like '*${PRODUCT_FILENAME}\whatsapp*') } | ForEach-Object { Stop-Process -Id $$_.ProcessId -Force -ErrorAction SilentlyContinue }"`
  Sleep 1500
  RMDir "$INSTDIR\resources\laravel\public\storage"
  RMDir "$LOCALAPPDATA\Programs\${PRODUCT_FILENAME}\resources\laravel\public\storage"
  RMDir "$PROGRAMFILES64\${PRODUCT_FILENAME}\resources\laravel\public\storage"
!macroend
