#!/usr/bin/env bash
# بعد أي رفع كود على سيرفر المالك: migrate + كاش، وكل أوامر artisan بمستخدم www-data عشان ملفات الكاش تبقى بتاعته
# (مرة view:cache اتعمل بـ ubuntu فـ www-data ما قدرش يكتب فوقه ← 500). الاستخدام: bash ~/post-deploy.sh [--no-migrate]
set -euo pipefail
cd /var/www/nextstore
find app resources routes config database public -type f \( -name '*.php' -o -name '*.css' -o -name '*.js' \) -exec sed -i 's/\r$//' {} + 2>/dev/null || true
sudo chown ubuntu:www-data .env && sudo chmod 640 .env # www-data لازم يقرا .env وإلا config:cache بيتعمل بالقيم الافتراضية
mkdir -p public/b # إشارات الفروع (Beacon) بيكتبها www-data
sudo chown -R ubuntu:www-data storage bootstrap/cache public/b
sudo chmod -R ug+rwX storage bootstrap/cache public/b && sudo find storage bootstrap/cache public/b -type d -exec chmod g+s {} +
A() { sudo -u www-data php artisan "$@"; }
[ "${1:-}" = "--no-migrate" ] || A migrate --force
A optimize:clear >/dev/null && A config:cache >/dev/null && A view:cache >/dev/null
sudo systemctl reload php8.3-fpm
echo "deployed: $(curl -s -o /dev/null -w '%{http_code}' -m 15 -H 'Host: nextstoreapp.com' http://127.0.0.1/cloud) /cloud"
