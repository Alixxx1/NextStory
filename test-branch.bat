@echo off
rem تجربة فرع تاني على نفس الجهاز: جهاز وهمي ببصمة مختلفة على 8088 بيبعت طلب تفعيل للوحة المالك (8078)
cd /d "%~dp0public"
set LICENSE_ENFORCE=true
set LICENSE_SERVER_URL=http://127.0.0.1:8078
set NS_DEVICE_FP=bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb2
start "" http://127.0.0.1:8088
php -S 127.0.0.1:8088 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
