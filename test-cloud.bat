@echo off
rem تجربة Cloud Pro كاملة لوكال: لوحة المالك + موقع التاجر على الشبكة (8078) والبرنامج بترخيص بيرفع عليهم (8000)
rem من الموبايل على نفس الواي فاي: http://IP-الجهاز:8078/cloud  (الـ IP بيظهر تحت)
cd /d "%~dp0public"
php "%~dp0artisan" migrate --force
start "NextStore HQ + Cloud 8078" cmd /k "set "HQ_ENABLED=true" && set "SESSION_COOKIE=ns_hq_session" && set "LICENSE_ENFORCE=false" && php -S 0.0.0.0:8078 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
start "NextStore Branch 8000" cmd /k "set "LICENSE_ENFORCE=true" && set "LICENSE_SERVER_URL=http://127.0.0.1:8078" && php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
timeout /t 2 >nul
start "" http://127.0.0.1:8078/ns-hq-portal
start "" http://127.0.0.1:8000/login
echo.
echo عنوان الجهاز على الشبكة (افتحه من الموبايل وبعده :8078/cloud):
ipconfig | findstr /R /C:"IPv4"
pause
