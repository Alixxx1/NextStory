<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** الجهاز الرئيسي بيفتكر الأجهزة التابعة اللي بتكلمه على الشبكة (IP + آخر مستخدم + الوقت) عشان النبضة تبلّغ بيها لوحة المالك */
class TrackLanDevice
{
    public function handle(Request $request, Closure $next)
    {
        $ip = (string) $request->ip();
        if ($ip !== '' && !in_array($ip, ['127.0.0.1', '::1'], true)) {
            $list = Cache::get('ns.lan', []);
            if (time() - ($list[$ip]['at'] ?? 0) > 60) {
                $list[$ip] = ['ip' => $ip, 'user' => $request->hasSession() ? (string) ($request->session()->get('pos_user')['full_name'] ?? ($list[$ip]['user'] ?? '')) : '', 'fp' => \App\Support\DeviceLicense::fp($request), 'at' => time()];
                Cache::forever('ns.lan', array_slice(array_filter($list, fn ($d) => time() - $d['at'] < 7 * 86400), -30, null, true));
                $this->duplicate($list, $ip);
            }
        }
        return $next($request);
    }

    /**
     * نفس البصمة شغالة من IP تاني في آخر دقيقة ونص = جهازين بترخيص واحد. بيتحسب مرة كل دقيقة،
     * ولازم يتكرر 3 مرات (تغيير IP مرة واحدة من الراوتر ما يعملش تنبيه).
     */
    private function duplicate(array $list, string $ip): void
    {
        $fp = $list[$ip]['fp'] ?? null;
        if (!$fp) return;
        $ips = array_keys(array_filter($list, fn ($d) => ($d['fp'] ?? null) === $fp && time() - $d['at'] < 90));
        $dup = Cache::get('ns.lan.dup', []);
        if (count($ips) < 2) {
            unset($dup[$fp]);
        } else {
            $hits = ($dup[$fp]['hits'] ?? 0) + 1;
            $dup[$fp] = ['ips' => implode(', ', $ips), 'hits' => $hits, 'at' => time()];
            $hits === 3 && \App\Support\SecurityAlert::raise('device_duplicate', 'نفس ترخيص جهاز الكاشير شغال من أكتر من جهاز', ['الأجهزة' => $dup[$fp]['ips']], null, null, 'danger');
        }
        Cache::forever('ns.lan.dup', $dup);
    }
}
