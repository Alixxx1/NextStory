<?php

namespace App\Support;

use App\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * سعر دايم لعميل: بيتحفظ كنسبة من سعر البيع العادي وقت الحفظ، فلما السعر العادي يتغير (مشتريات/مخزن)
 * سعر العميل بيتحرك بنفس النسبة لوحده (500 ← 520 = +4%، فأحمد 480 ← 499.20). كل وحدة/عبوة ليها سعرها لوحدها.
 */
class CustomerPrices
{
    public static function enabled(): bool
    {
        return (bool) SystemSettings::get('customer_prices_enabled', false);
    }

    /** السعر العادي للوحدة دي دلوقتي (العبوة بسعرها الخاص لو ليها، وإلا سعر الفئة × المعامل) */
    public static function base(object $item, float $factor, string $tier = 'retail'): float
    {
        if (abs($factor - 1) > 0.0005) {
            $pack = collect(is_array($item->sub_units) ? $item->sub_units : (json_decode((string) $item->sub_units, true) ?: []))
                ->first(fn ($u) => abs((float) ($u['factor'] ?? 0) - $factor) < 0.0005 && (float) ($u['price'] ?? 0) > 0);
            if ($pack) return (float) $pack['price'];
        }
        $t = (float) ($tier === 'semi_wholesale' ? $item->semi_wholesale_price : ($tier === 'wholesale' ? $item->wholesale_price : 0));
        return ($t > 0 ? $t : (float) $item->retail_price) * $factor;
    }

    /** السعر الحالي من السطر المحفوظ + السعر العادي دلوقتي */
    public static function effective(object $row, float $baseNow): float
    {
        return $row->ratio !== null && $baseNow > 0 ? round($baseNow * (float) $row->ratio, 2) : (float) $row->price;
    }

    /** أسعار العميل كلها بالسعر الحالي والتكلفة (للبيع: مفتاح item|factor) */
    public static function forCustomer(int $customerId): array
    {
        $rows = DB::table('customer_prices')->where('customer_id', $customerId)->get();
        $items = Item::withTrashed()->whereIn('id', $rows->pluck('item_id'))->get()->keyBy('id');
        return $rows->filter(fn ($r) => isset($items[$r->item_id]))->map(function ($r) use ($items) {
            $it = $items[$r->item_id];
            $f = (float) $r->factor;
            $price = self::effective($r, self::base($it, $f, $r->tier));
            $cost = round(Stock::unitCost($it) * $f, 2);
            return ['item_id' => (int) $r->item_id, 'factor' => $f, 'price' => $price, 'normal' => round(self::base($it, $f, $r->tier), 2), 'cost' => $cost, 'below' => $cost > 0 && $price < $cost, 'name' => $it->name];
        })->values()->all();
    }

    /** السعر الخاص الحالي لصنف/عبوة (للسيرفر وقت حفظ الفاتورة)، أو null */
    public static function find(?int $customerId, Item $item, float $factor): ?float
    {
        if (!$customerId || !self::enabled()) return null;
        $r = DB::table('customer_prices')->where(['customer_id' => $customerId, 'item_id' => $item->id])->whereRaw('ABS(factor - ?) < 0.0005', [$factor])->first();
        return $r ? self::effective($r, self::base($item, $factor, $r->tier)) : null;
    }

    /** العملاء اللي سعرهم الخاص بقى أقل من التكلفة (كل الأصناف أو أصناف معينة) */
    public static function belowCost(array $itemIds = []): array
    {
        $q = DB::table('customer_prices as p')->join('customers as c', 'c.id', '=', 'p.customer_id')->select('p.*', 'c.name as customer');
        $itemIds && $q->whereIn('p.item_id', $itemIds);
        $rows = $q->get();
        $items = Item::withTrashed()->whereIn('id', $rows->pluck('item_id')->unique())->get()->keyBy('id');
        return $rows->map(function ($r) use ($items) {
            $it = $items[$r->item_id] ?? null;
            if (!$it) return null;
            $f = (float) $r->factor;
            $price = self::effective($r, self::base($it, $f, $r->tier));
            $cost = round(Stock::unitCost($it) * $f, 2);
            return $cost > 0 && $price < $cost ? ['customer' => $r->customer, 'item' => $it->name . ($f != 1 ? ' (×' . rtrim(rtrim(number_format($f, 3, '.', ''), '0'), '.') . ')' : ''), 'price' => $price, 'cost' => $cost] : null;
        })->filter()->values()->all();
    }
}
