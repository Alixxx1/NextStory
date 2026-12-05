@echo off
rem NextStore owner server (HQ portal + activation + merchant site /cloud) on port 8078 until hosting.
rem Separate database: database\hq.sqlite. Keep this window open.
cd /d "%~dp0public"
if not exist "%~dp0database\hq.sqlite" type nul > "%~dp0database\hq.sqlite"
set "DB_DATABASE=%~dp0database\hq.sqlite"
set "HQ_ENABLED=true"
set "APP_DEBUG=false"
set "APP_ENV=production"
set "LICENSE_ENFORCE=false"
set "SESSION_COOKIE=ns_hq_session"
php "%~dp0artisan" migrate --force
echo.
echo Owner portal:   http://%COMPUTERNAME%:8078/ns-hq-portal
echo Merchant site:  http://%COMPUTERNAME%:8078/cloud
ipconfig | findstr /R /C:"IPv4"
echo.
php -S 0.0.0.0:8078 -t "%~dp0public" "%~dp0vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
