<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** العروض الشغالة النهارده: مصدر واحد لسعر العرض في السيرفر وشاشة البيع (العرض بينزّل السعر بس، عمره ما يعلّيه) */
class Offers
{
    private static ?array $active = null;

    /** item_id ← ['name', 'percent', 'price'] للعروض الشغالة النهارده */
    public static function active(): array
    {
        if (self::$active !== null) return self::$active;
        if (!Schema::hasTable('offers')) return self::$active = [];
        $today = now()->toDateString();
        return self::$active = DB::table('offer_items as i')->join('offers as o', 'o.id', '=', 'i.offer_id')
            ->whereNull('o.stopped_at')->where('o.starts_at', '<=', $today)->where('o.ends_at', '>=', $today)
            ->get(['i.item_id', 'i.offer_price', 'o.mode', 'o.percent', 'o.name'])
            ->mapWithKeys(fn ($r) => [(int) $r->item_id => ['name' => $r->name,
                'percent' => $r->mode === 'percent' ? (float) $r->percent : 0, 'price' => $r->mode === 'price' ? (float) $r->offer_price : null]])
            ->all();
    }

    public static function forget(): void { self::$active = null; }

    /** سعر بعد العرض: النسبة على القطعة والعبوة، والسعر الخاص على القطعة بس */
    public static function apply(int $itemId, float $base, bool $isPack = false): float
    {
        $o = self::active()[$itemId] ?? null;
        if (!$o || $base <= 0) return $base;
        if ($o['percent'] > 0) return round($base * (1 - min(100, $o['percent']) / 100), 2);
        return !$isPack && $o['price'] !== null && $o['price'] > 0 ? min($base, $o['price']) : $base;
    }
}
