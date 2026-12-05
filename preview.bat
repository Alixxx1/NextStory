@echo off
rem معاينة التعديلات من غير بناء نسخة: البرنامج على 8000 (من غير قفل ترخيص) + لوحة المالك على 8078
cd /d "%~dp0public"
php "%~dp0artisan" migrate --force
start "NextStore 8000" cmd /k "set "LICENSE_ENFORCE=false" && php -S 127.0.0.1:8000 ../server.php"
start "NextStore HQ 8078" cmd /k "set "HQ_ENABLED=true" && set "SESSION_COOKIE=ns_hq_session" && set "LICENSE_ENFORCE=false" && php -S 0.0.0.0:8078 ../server.php"
timeout /t 2 >nul
start "" http://127.0.0.1:8000/login
start "" http://127.0.0.1:8078/ns-hq-portal
