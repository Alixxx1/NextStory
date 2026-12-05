<?php

// خدمة واتساب المحلية (electron-app/whatsapp-bridge.js). Electron بيبعت القيم دي مع كل تشغيل.
return [
    'url' => env('WA_BRIDGE_URL', 'http://127.0.0.1:4895'),
    'token' => env('WA_BRIDGE_TOKEN', ''),
    // العنوان اللي الخدمة بترجّع عليه نتيجة كل رسالة (نفس الجهاز)
    'self_url' => env('NS_SELF_URL', env('APP_URL', 'http://127.0.0.1:8000')),
];
