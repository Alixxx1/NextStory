<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * اقتراحات ومشاكل من الفرع (نافذة "حول"): بتتحفظ في ملف صغير على الجهاز وبتتبعت لسيرفر المالك مع النبضة الموقّعة
 * (مفيش اتصال مباشر من المتصفح بره)، ولو مفيش نت بتستنى. ← لوحة المالك "اقتراحات الفروع".
 */
class Feedback
{
    public const TYPES = ['idea' => 'اقتراح ميزة', 'bug' => 'مشكلة'];

    private static function file(): string
    {
        return storage_path('app/feedback.json');
    }

    public static function all(): array
    {
        return json_decode((string) @file_get_contents(self::file()), true) ?: [];
    }

    private static function save(array $all): void
    {
        file_put_contents(self::file(), json_encode(array_values($all), JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** null = اتحفظت، أو سبب الرفض */
    public static function add(string $type, string $message, ?string $phone = null): ?string
    {
        $all = self::all();
        if (count(array_filter($all, fn ($f) => empty($f['sent']))) >= 20) return 'فيه رسايل كتير لسه ما اتبعتتش، استنى لما النت يرجع.';
        $clean = fn ($s, $n) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $s)), 0, $n); // من غير حروف تحكم
        $all[] = ['id' => (string) Str::uuid(), 't' => $type, 'm' => $clean($message, 2000), 'ph' => $clean($phone, 20), 'by' => $clean(PosAuth::name(), 80), 'at' => date('Y-m-d H:i:s'), 'sent' => false];
        self::save(array_slice($all, -60)); // آخر 60 بس على الجهاز
        ErrorReport::nudge();
        return null;
    }

    /** اللي لسه ما اتبعتش (10 في النبضة) */
    public static function pending(): array
    {
        return array_slice(array_values(array_map(fn ($f) => array_diff_key($f, ['sent' => 1]), array_filter(self::all(), fn ($f) => empty($f['sent'])))), 0, 10);
    }

    public static function sent(array $list): void
    {
        if (!$list) return;
        $ids = array_flip(array_column($list, 'id'));
        self::save(array_map(fn ($f) => isset($ids[$f['id']]) ? ['sent' => true] + $f : $f, self::all()));
    }
}
