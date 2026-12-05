<?php
// راوتر سيرفر PHP المدمج: سيرفر PHP بيبعت الملفات الثابتة من غير أي كاش، فكل صفحة كانت بتعيد تحميل الخطوط والـ CSS/JS
// واحد واحد (السيرفر بيخدم طلب واحد في المرة) والخط بيتغير قدام العين. هنا: الخطوط والصور بكاش، والـ CSS/JS بـ ETag
// (أو مدة NS_STATIC_CACHE ثانية، Electron بيحطها وبيمسح الكاش مع كل نسخة جديدة).
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$file = getcwd() . $uri;
if ($uri === '/' || !is_file($file)) {
    require_once getcwd() . '/index.php';
    return;
}
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = ['css' => 'text/css; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
    'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon', 'json' => 'application/json', 'html' => 'text/html; charset=UTF-8', 'mp3' => 'audio/mpeg', 'wasm' => 'application/wasm'];
if (!isset($types[$ext])) return false; // أي نوع تاني: زي الأول
$tag = '"' . dechex(filemtime($file)) . '-' . dechex(filesize($file)) . '"';
$age = in_array($ext, ['woff2', 'woff', 'ttf'], true) ? 31536000 : (in_array($ext, ['css', 'js', 'json', 'html'], true) ? (int) getenv('NS_STATIC_CACHE') : 86400);
header('Content-Type: ' . $types[$ext]);
header('Cache-Control: ' . ($age > 0 ? "public, max-age=$age" : 'no-cache'));
header('ETag: ' . $tag);
if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) {
    http_response_code(304);
    return true;
}
header('Content-Length: ' . filesize($file));
readfile($file);
return true;
