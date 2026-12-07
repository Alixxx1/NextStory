<?php

return [
    'enforce' => env('LICENSE_ENFORCE', true),
    // يتفعل على سيرفر المالك فقط: لوحة المالك + API التراخيص + السحابة والموبايل
    'hq_enabled' => env('HQ_ENABLED', false),
    // المتجر الإلكتروني: <slug>.STORE_DOMAIN، مقفول للكل (قريباً) لحد STORE_ENABLED=true، والمعاينة برابط من الموقع
    'store_domain' => env('STORE_DOMAIN', 'nextstoreapp.com'),
    'store_enabled' => env('STORE_ENABLED', false),
    // سر التوقيع والتشفير (AES-256 + HMAC): غيّره في .env على سيرفر المالك وعلى كل نسخة بنفس القيمة
    'secret' => env('LICENSE_SECRET', 'ns-license-secret-change-me-2026'),
    'portal' => env('HQ_PORTAL_PATH', 'ns-hq-portal'),
    // أداة المالك المحلية لربط صور/وصف أصناف متجر جاهز بأصناف فرع حقيقي بالباركود (مقفولة إلا بـ WEB_MATCH=true)
    'web_match' => env('WEB_MATCH', false),
    'serper_key' => env('SERPER_API_KEY'),
    'cutout_url' => env('CUTOUT_URL', 'http://127.0.0.1:7071'), // خدمة شيل الخلفية (deploy/bg/cutout.py)
    'web_match_store' => env('WEB_MATCH_STORE', 'taqwa-demo-0000-0000-000000000001'),
    // المفتاح العام (base64 لـ PEM) للتحقق من توقيع المالك؛ الخاص HQ_PRIVATE_KEY عند المالك فقط
    'public_key' => env('LICENSE_PUBLIC_KEY', 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQklqQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FROEFNSUlCQ2dLQ0FRRUEwUmtqa0Fma2Q3ZTY3QWlLS0dLbAo2d2psMHhmZmlBaWpoQUtwZ2xsejJ5K01neGhuQURTK1c1S2tER1l0dFlNWHRnK0JqRGROME5kUENlTlZadUZnClowVktPWTRKVExYcllZRlVUNFJhQU96cSsxSDRmWEU0bWJRNlJTMnhnVE5iYWpWY1JRcW5kV0FPRzBTTlZDdm0KbVVnY21GY1ZHblEvaFZvMG9Zb2JESzExd1BHNUttOVQrVDJtMDdMSEtQQTZKaENyajY3TDFYaGJGQjg0TnA4Swo2SFdyQ2Y5WG5MS3FHTlI4MW81WmFveFJEWWhseGMxTTdqdmNKTkFhd21uU2dtWnlmN3RtcWM2Yno2dHZ4blhCClV2di9IemJxdHpXOUkxSW4vekVTQ0FVVXlBMytscWdTOTg4SWRZK0lpa1h2cERrYWhZMjZpYlA1UzhvcnpoNUgKS1FJREFRQUIKLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg=='),
    'private_key' => env('HQ_PRIVATE_KEY'),
    'server' => env('LICENSE_SERVER_URL', ''),
    // على سيرفر المالك القديم وقت النقل للاستضافة: كل جهاز بياخد العنوان ده مع النبضة ويكمل عليه (https بس)
    'move_to' => env('LICENSE_MOVE_TO', ''),
    'heartbeat_hours' => 0.25,
    // تحليل سيرفر المالك: مواصفات الباقة الحالية واللي بعدها (7lm Host) + مكان النسخ الاحتياطي وصفحة حالة PHP-FPM
    'vps' => ['name' => env('HQ_VPS_NAME', 'VPS 4G Intel GL 2027'), 'ram_gb' => 4, 'cpu' => 2, 'disk_gb' => 40, 'net_mbps' => 500, 'price' => 400,
        'next' => env('HQ_VPS_NEXT', 'VPS 8G'), 'next_price' => 564],
    // تحميل الإصدارات: Nginx يبعت الملف بـ X-Accel-Redirect (location internal /_releases/) بدل PHP
    'releases_accel' => env('RELEASES_X_ACCEL', false),
    'backup_dir' => env('HQ_BACKUP_DIR', '/var/backups/nextstore'),
    'fpm_status' => env('HQ_FPM_STATUS', 'http://127.0.0.1/fpm-status?json'),
    'admin_email' => env('HQ_ADMIN_EMAIL', 'admin@nextstore.local'),
    'admin_username' => env('HQ_ADMIN_USERNAME', 'admin'),
    'admin_password' => env('HQ_ADMIN_PASSWORD', 'NextStore#2026'),
];
