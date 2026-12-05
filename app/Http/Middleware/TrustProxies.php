<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

/**
 * سيرفر المالك ورا Cloudflare: الـ IP الحقيقي للزبون (للقفل بعد محاولات الدخول الغلط وحدود الطلبات) و https
 * بيتقروا من هيدرات Cloudflare بس لو الطلب جاي فعلاً من عناوين Cloudflare. الكاشير في المحل مش بيثق في أي بروكسي.
 */
class TrustProxies extends Middleware
{
    /** https://www.cloudflare.com/ips/ — أو TRUSTED_PROXIES في .env (مفصولة بفاصلة) لو اتغيرت */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    // FOR و PROTO بس: Host/Port من الزبون ممكن يتزوّروا ويعدّوا من Cloudflare
    protected $headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO;

    public function handle(Request $request, Closure $next)
    {
        if (config('license.hq_enabled')) {
            $env = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));
            $this->proxies = $env ?: self::CLOUDFLARE;
        }
        return parent::handle($request, $next);
    }
}
