<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * إشارة تغيير صغيرة لكل فرع بدل السؤال المستمر: ملف ثابت على سيرفر المالك (public/b/<اسم من توكن الفرع>) Nginx بيخدمه من غير Laravel،
 * وبيتغير بس لما يحصل حدث للفرع (سند/فاتورة موبايل/طباعة/جرد). الفرع بيقراه كل 20 ثانية (بايتات) ولما يتغير بس بيسحب التفاصيل.
 */
class Beacon
{
    public static function name(string $token): string
    {
        return substr(hash('sha256', 'ns-beacon|' . $token), 0, 32);
    }

    private static function dir(): string
    {
        return app()->runningUnitTests() ? storage_path('app/beacon-hq') : public_path('b');
    }

    /** سيرفر المالك: حصل حاجة للفرع ده */
    public static function bump(?string $storeUuid): void
    {
        $token = $storeUuid ? DB::table('hq_stores')->where('store_uuid', $storeUuid)->value('sync_api_token') : null;
        if (!$token) return;
        is_dir(self::dir()) || @mkdir(self::dir(), 0775, true);
        @file_put_contents(self::dir() . '/' . self::name($token), microtime(true) . '-' . random_int(1000, 9999));
    }

    /** سيرفر المالك: قيمة الإشارة الحالية (للاختبارات والتشخيص) */
    public static function value(string $token): ?string
    {
        $f = self::dir() . '/' . self::name($token);
        return is_file($f) ? (string) file_get_contents($f) : null;
    }

    private static function file(string $n): string
    {
        return storage_path("app/$n");
    }

    /** الفرع: كل 20 ثانية (لو المراقب اللحظي مش شغال) */
    public static function due(): bool
    {
        $f = self::file('beacon.check');
        return !is_file($f) || time() - (int) @file_get_contents($f) >= 20;
    }

    /** الفرع: المراقب اللحظي (ns:tick --watch) شغال؟ بيكتب علامته كل لفة */
    public static function watching(): bool
    {
        $f = self::file('watch.at');
        return is_file($f) && time() - (int) @file_get_contents($f) < 15;
    }

    public static function watchTouch(): void
    {
        @file_put_contents(self::file('watch.at'), time());
    }

    private static ?\GuzzleHttp\Client $http = null;

    /** الفرع: الإشارة اتغيرت من آخر مرة؟ (من غير نت أو لسه مفيش إشارة = لأ) */
    public static function changed(array $l): bool
    {
        @file_put_contents(self::file('beacon.check'), time());
        try {
            $url = rtrim(config('license.server'), '/') . '/b/' . self::name($l['sync_token']);
            // نفس الاتصال بيتعاد استخدامه (keep-alive) فالسؤال كل ثانيتين خفيف جداً
            self::$http ??= new \GuzzleHttp\Client(['connect_timeout' => 6, 'timeout' => 10, 'http_errors' => false, 'headers' => ['Cache-Control' => 'no-cache']]);
            $r = app()->runningUnitTests() ? null : self::$http->get($url);
            $v = app()->runningUnitTests() ? self::value($l['sync_token']) : ($r->getStatusCode() === 200 ? trim((string) $r->getBody()) : null);
        } catch (\Throwable $e) {
            return false;
        }
        if ($v === null || $v === '' || $v === (string) @file_get_contents(self::file('beacon.seen'))) return false;
        @file_put_contents(self::file('beacon.seen'), $v);
        return true;
    }
}
