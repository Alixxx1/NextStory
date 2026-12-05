<?php

namespace App\Support;

/**
 * أخطاء الفرع بتتجمع هنا (ملف صغير، نفس الخطأ = سطر واحد بعدّاد) وبتتبعت لسيرفر المالك مع النبضة ← لوحة المالك "أخطاء الفروع".
 * مصادرها: أخطاء السيرفر (Handler) + أخطاء الصفحات (window.onerror) + مشاكل واتساب.
 */
class ErrorReport
{
    private static function file(): string
    {
        return storage_path('app/errors.json');
    }

    public static function record(string $kind, string $message, string $where = ''): void
    {
        if (config('license.hq_enabled') || trim($message) === '') return; // سيرفر المالك نفسه مش فرع
        try {
            $all = self::all();
            $key = substr(sha1($kind . '|' . preg_replace('/\d+/', '#', $message) . '|' . $where), 0, 16); // أرقام متغيرة (id/وقت) = نفس الخطأ
            $now = date('Y-m-d H:i:s');
            $all[$key] = ['k' => mb_substr($kind, 0, 20), 'm' => mb_substr($message, 0, 600), 'w' => mb_substr($where, 0, 200), 'n' => ($all[$key]['n'] ?? 0) + 1,
                'first' => $all[$key]['first'] ?? $now, 'last' => $now];
            uasort($all, fn ($a, $b) => strcmp($b['last'], $a['last']));
            file_put_contents(self::file(), json_encode(array_slice($all, 0, 50, true), JSON_UNESCAPED_UNICODE), LOCK_EX);
            isset($all[$key]['sent']) || self::nudge();
        } catch (\Throwable $e) {
        }
    }

    /** حاجة جديدة لسيرفر المالك (خطأ/اقتراح) ← النبضة الجاية تبقى بعد دقيقتين بالكتير (بدل ربع ساعة) */
    public static function nudge(): void
    {
        $hb = storage_path('app/heartbeat.at');
        if (is_file($hb) && (int) @file_get_contents($hb) > time() - 3600) {
            @file_put_contents($hb, min((int) file_get_contents($hb), time() - (int) (config('license.heartbeat_hours') * 3600) + 120));
        }
    }

    public static function all(): array
    {
        return json_decode((string) @file_get_contents(self::file()), true) ?: [];
    }

    /** اللي لسه ما اتبعتش (أو زاد عدده من آخر مرة) */
    public static function pending(): array
    {
        return array_values(array_map(fn ($k, $e) => ['h' => $k] + $e, array_keys($p = array_filter(self::all(), fn ($e) => ($e['sent'] ?? 0) < $e['n'])), $p));
    }

    public static function sent(array $list): void
    {
        $all = self::all();
        foreach ($list as $e) if (isset($all[$e['h']])) $all[$e['h']]['sent'] = $e['n'];
        @file_put_contents(self::file(), json_encode($all, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
