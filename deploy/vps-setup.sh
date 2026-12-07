#!/usr/bin/env bash
# سيرفر المالك (لوحة المالك + موقع التاجر /cloud) على Ubuntu 24.04: Nginx + PHP 8.3 + MySQL + جدار حماية + نسخ احتياطي يومي.
# بيتشغل مرة واحدة كـ ubuntu (بـ sudo). الكود بيتنسخ لـ /var/www/nextstore قبله، والـ .env بيتعمل بعده.
set -euo pipefail
APP=/var/www/nextstore
DOMAIN=${DOMAIN:-nextstoreapp.com}
PORTAL=$(grep -s '^HQ_PORTAL_PATH=' $APP/.env | cut -d= -f2); PORTAL=${PORTAL:-ns-hq-portal}
# شهادة Let's Encrypt (certbot --webroot، بتتجدد لوحدها) ← 443 لـ Cloudflare Full (strict)
LE=/etc/letsencrypt/live/$DOMAIN
SSL=""; sudo test -f $LE/fullchain.pem && SSL="listen 443 ssl http2; listen [::]:443 ssl http2; ssl_certificate $LE/fullchain.pem; ssl_certificate_key $LE/privkey.pem; ssl_protocols TLSv1.2 TLSv1.3;"
# متاجر التجار <slug>.$DOMAIN: شهادة Cloudflare Origin لـ *.$DOMAIN لو موجودة (Full strict)، وإلا شهادة الدومين الأساسي (Cloudflare على Full للمتاجر)
WC=/etc/ssl/nextstore/wildcard
SSL_STORE=""; if sudo test -f $WC.pem; then SSL_STORE="listen 443 ssl http2; listen [::]:443 ssl http2; ssl_certificate $WC.pem; ssl_certificate_key $WC.key; ssl_protocols TLSv1.2 TLSv1.3;"; else SSL_STORE="$SSL"; fi
export DEBIAN_FRONTEND=noninteractive

sudo apt-get update -q
sudo apt-get -yq upgrade
sudo apt-get -yq install nginx mysql-server unzip ufw fail2ban unattended-upgrades certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
sudo dpkg-reconfigure -f noninteractive unattended-upgrades

# جدار الحماية: SSH + ويب بس
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw --force enable

# قاعدة البيانات: مستخدم لوحده بباسورد عشوائي (مش root)، محفوظ في ملف للمستخدم ubuntu بس
CRED=$HOME/.nextstore-db
if [ ! -f "$CRED" ]; then
  PASS=$(openssl rand -base64 30 | tr -dc 'A-Za-z0-9' | head -c 32)
  sudo mysql -e "CREATE DATABASE IF NOT EXISTS nextstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS 'nextstore'@'localhost' IDENTIFIED BY '$PASS';
    GRANT ALL PRIVILEGES ON nextstore.* TO 'nextstore'@'localhost'; FLUSH PRIVILEGES;"
  printf 'DB_PASSWORD=%s\n' "$PASS" > "$CRED" && chmod 600 "$CRED"
  printf '[mysqldump]\nuser=nextstore\npassword=%s\n' "$PASS" > "$HOME/.my.cnf" && chmod 600 "$HOME/.my.cnf"
fi

# PHP: رفع ملفات أكبر + OPcache
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 64M/; s/^post_max_size.*/post_max_size = 64M/' /etc/php/8.3/fpm/php.ini
# صفحة حالة PHP-FPM لتحليل السيرفر (hq:server-sample) — مفتوحة لـ 127.0.0.1 بس
sudo sed -i 's|^;\?pm.status_path.*|pm.status_path = /fpm-status|' /etc/php/8.3/fpm/pool.d/www.conf && sudo systemctl reload php8.3-fpm

# Nginx
sudo tee /etc/nginx/sites-available/nextstore >/dev/null <<NGX
server {
    listen 80 default_server;
    $SSL
    server_name $DOMAIN www.$DOMAIN _;
    root $APP/public;
    index index.php;
    client_max_body_size 64M; # الإصدارات بتترفع أجزاء 8MB
    absolute_redirect off; # ورا Cloudflare: التحويل نسبي فما يرجعش لـ http
    # السيرفر ده للموقع العام (/ والتحميل) ولوحة المالك وموقع التاجر وAPI المحلات بس؛ برنامج الكاشير (/login وغيره) مقفول هنا
    location = / { rewrite ^ /index.php last; }
    location ~ ^/(cloud|$PORTAL|api/hq|api/cloud|api/releases|download)(/|\$) { try_files \$uri /index.php?\$query_string; }
    location ~ ^/(css|js|vendor|brand)/ { try_files \$uri =404; expires 7d; }
    location ^~ /storage/web/ { alias $APP/storage/app/public/web/; expires 7d; add_header X-Content-Type-Options nosniff always; } # صور المتجر في موقع التاجر (/cloud/store)
    # ملفات الإصدارات برّه public: Laravel بيعدّ التحميل وNginx بيبعت الملف (RELEASES_X_ACCEL=true في .env)
    location ^~ /_releases/ { internal; alias $APP/storage/app/releases/; }
    # إشارة التغيير لكل فرع (Beacon): ملف ثابت بايتات، من غير Laravel ومن غير لوج (100 فرع × كل 20 ثانية)
    location ^~ /b/ { try_files \$uri =404; add_header Cache-Control "no-store" always; access_log off; }
    location = /fpm-status { allow 127.0.0.1; deny all; include fastcgi_params; fastcgi_param SCRIPT_NAME /fpm-status; fastcgi_param SCRIPT_FILENAME /fpm-status; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location = /favicon.ico { try_files \$uri =404; }
    location ^~ /.well-known/acme-challenge/ { allow all; }
    location = /index.php { internal; include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    error_page 404 /404.html; # صفحة 404 بشكل الموقع
    location = /404.html { internal; }
    location / { return 404; }
}
# المتجر الإلكتروني: كل الصفحات من Laravel (دومين المتجر ما بيفتحش غير صفحات المتجر)، والصور من الديسك على طول
server {
    listen 80;
    $SSL_STORE
    server_name *.$DOMAIN;
    root $APP/public;
    client_max_body_size 8M;
    absolute_redirect off;
    location ^~ /api/ { return 404; }
    location ~ ^/(css|js|vendor|brand)/ { try_files \$uri =404; expires 7d; }
    location ^~ /storage/web/ { alias $APP/storage/app/public/web/; expires 7d; add_header X-Content-Type-Options nosniff always; }
    location = /index.php { internal; include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location / { rewrite ^ /index.php last; }
}
NGX
sudo ln -sf /etc/nginx/sites-available/nextstore /etc/nginx/sites-enabled/nextstore
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

# شيل خلفية صور الأصناف (Python + rembg، 127.0.0.1:7071)
bash $APP/deploy/bg/install.sh

# مجدول لارافيل + نسخة احتياطية يومي (آخر 14 يوم) في /var/backups/nextstore
sudo mkdir -p /var/backups/nextstore && sudo chown ubuntu /var/backups/nextstore
( { crontab -l 2>/dev/null || true; } | { grep -v nextstore || true; } ; \
  echo "* * * * * cd $APP && php artisan schedule:run >/dev/null 2>&1 # nextstore"; \
  echo "30 3 * * * mysqldump --single-transaction --no-tablespaces nextstore | gzip > /var/backups/nextstore/db-\$(date +\\%F).sql.gz && find /var/backups/nextstore -name 'db-*' -mtime +14 -delete # nextstore" \
) | crontab -
echo "VPS ready."
