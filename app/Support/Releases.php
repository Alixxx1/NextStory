<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** إصدارات البرنامج على سيرفر المالك: الملفات في storage/app/releases (برّه public) والأحدث = أعلى رقم ظاهر. */
class Releases
{
    public static function dir(string $f = ''): string
    {
        return storage_path('app/releases' . ($f !== '' ? '/' . $f : ''));
    }

    /** الإصدارات من الأحدث للأقدم (ترتيب بالرقم مش بالتاريخ) */
    public static function all(bool $withHidden = false)
    {
        return DB::table('hq_releases')->when(!$withHidden, fn ($q) => $q->where('hidden', false))->get()
            ->sort(fn ($a, $b) => version_compare($b->version, $a->version))->values();
    }

    public static function latest(): ?object
    {
        return self::all()->first();
    }

    public static function find(?string $version): ?object
    {
        return $version ? DB::table('hq_releases')->where('version', $version)->where('hidden', false)->first() : self::latest();
    }

    public static function setting(string $k, ?string $v = null): ?string
    {
        if (func_num_args() > 1) {
            DB::table('hq_settings')->updateOrInsert(['key' => $k], ['value' => $v]);
        }
        return DB::table('hq_settings')->where('key', $k)->value('value');
    }

    public static function mb(int $bytes): string
    {
        return number_format($bytes / 1048576, $bytes >= 10485760 ? 0 : 1) . ' MB';
    }

    /** للـ API وللبرنامج بعدين: رقم الإصدار ولينك التحميل */
    public static function payload(?object $r): array
    {
        return $r ? ['version' => $r->version, 'date' => substr((string) $r->created_at, 0, 10), 'notes' => (string) $r->notes, 'size' => (int) $r->size,
            'sha256' => $r->sha256, 'url' => url('/download/' . $r->version)] : ['version' => null];
    }
}
