<?php

namespace App\Http\Middleware;

use Closure;

/** هيدرات أمان لكل الصفحات: منع فتح الموقع جوه iframe من موقع تاني، ومنع تخمين نوع الملفات، ومن غير تسريب الروابط */
class SecurityHeaders
{
    public function handle($request, Closure $next)
    {
        $res = $next($request);
        $h = $res->headers;
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $request->isSecure() && $h->set('Strict-Transport-Security', 'max-age=31536000');
        return $res;
    }
}
