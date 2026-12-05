<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

/** سيرفر المالك بس: كل طلب بيزوّد عدّاد ساعته (المسار + الفرع/التاجر) بعد ما الرد يتبعت (terminate) فمفيش تأخير على الزبون. */
class TrafficMeter
{
    public function handle($request, Closure $next)
    {
        return $next($request);
    }

    public function terminate($request, $response): void
    {
        if (!config('license.hq_enabled')) return;
        try {
            $uri = $request->route()?->uri() ?? 'غير موجود (404)';
            $portal = config('license.portal');
            $path = mb_substr(str_starts_with($uri, $portal) ? 'لوحة المالك' . substr($uri, strlen($portal)) : '/' . ltrim($uri, '/'), 0, 120);
            $a = $request->attributes;
            if ($a->get('web_shop')) $path = mb_substr('المتجر ' . $path, 0, 120);
            $who = ($w = $a->get('web_shop')) ? 'w' . $w->id : (($s = $a->get('hq_store')) ? 's' . $s->id : (($u = $a->get('cloud_user')) ? 'm' . $u->merchant_id : ''));
            $code = $response->getStatusCode();
            $ms = (int) round((microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : microtime(true))) * 1000);
            DB::table('hq_traffic')->upsert([['hour' => date('Y-m-d H:00:00'), 'path' => $path, 'who' => $who, 'hits' => 1, 'e4' => (int) ($code >= 400 && $code < 500),
                'e5' => (int) ($code >= 500), 'slow' => (int) ($ms > 1000), 'ms' => $ms]], ['hour', 'path', 'who'],
                ['hits' => DB::raw('hits + 1'), 'e4' => DB::raw('e4 + ' . (int) ($code >= 400 && $code < 500)), 'e5' => DB::raw('e5 + ' . (int) ($code >= 500)),
                 'slow' => DB::raw('slow + ' . (int) ($ms > 1000)), 'ms' => DB::raw('ms + ' . $ms)]);
        } catch (\Throwable $e) {
        }
    }
}
