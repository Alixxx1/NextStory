<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/** شيل خلفية صورة الصنف: خدمة Python على نفس السيرفر (deploy/bg/cutout.py، النموذج محمّل مرة واحدة) ← JPEG مربع أبيض والصنف في النص */
class Cutout
{
    public static function make(string $raw, bool $keep = false): string
    {
        $r = rescue(fn () => Http::connectTimeout(3)->timeout(90)->withBody($raw, 'application/octet-stream')->post(rtrim(config('license.cutout_url'), '/') . ($keep ? '/?keep=1' : '/')), null, false);
        abort_unless($r, 503, 'خدمة شيل الخلفية مش شغالة دلوقتي، جرّب كمان شوية أو انشر الصورة زي ما هي.');
        abort_unless($r->successful(), 422, $r->status() === 422 ? ($r->body() ?: 'الصورة دي مش واضحة') : 'شيل الخلفية ما نجحش، صوّر تاني.');
        return $r->body();
    }
}
