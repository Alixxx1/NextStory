<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Item;
use App\Support\CustomerPrices;
use App\Support\PosAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** أسعار العميل الدايمة (من شاشة البيع): قراية أسعاره، حفظ سعر دايم، والأسعار اللي بقت أقل من التكلفة */
class CustomerPriceController extends Controller
{
    public function index(Request $r)
    {
        $id = (int) $r->query('customer');
        return response()->json(['enabled' => CustomerPrices::enabled(), 'prices' => $id && CustomerPrices::enabled() ? $this->prices($id) : []]);
    }

    public function save(Request $r)
    {
        abort_unless(CustomerPrices::enabled(), 422, 'ميزة السعر الخاص لكل عميل مقفولة من الإعدادات');
        $d = $r->validate(['customer_id' => 'required|integer', 'item_id' => 'required|integer', 'factor' => 'nullable|numeric|min:0.001|max:100000',
            'tier' => 'nullable|in:retail,semi_wholesale,wholesale', 'price' => 'required|numeric|min:0|max:100000000']);
        abort_unless(PosAuth::can('pos.edit_price'), 403, 'تثبيت سعر لعميل محتاج صلاحية تعديل السعر أو باسورد المدير');
        $c = Customer::findOrFail($d['customer_id']);
        $item = Item::findOrFail($d['item_id']);
        $f = round((float) ($d['factor'] ?? 1), 3);
        $tier = $d['tier'] ?? 'retail';
        $base = round(CustomerPrices::base($item, $f, $tier), 2);
        $price = round((float) $d['price'], 2);
        $prev = DB::table('customer_prices')->where(['customer_id' => $c->id, 'item_id' => $item->id])->whereRaw('ABS(factor - ?) < 0.0005', [$f])->first();
        DB::table('customer_prices')->updateOrInsert(['customer_id' => $c->id, 'item_id' => $item->id, 'factor' => $f],
            ['tier' => $tier, 'price' => $price, 'base_price' => $base, 'ratio' => $base > 0 ? round($price / $base, 6) : null, 'created_by' => PosAuth::name(), 'updated_at' => now()] + ($prev ? [] : ['created_at' => now()]));
        \App\Support\SecurityAlert::raise('customer_price', "سعر دايم لـ {$c->name}: {$item->name}", ['السعر العادي' => $base, 'سعره' => $price] + ($prev ? ['كان' => (float) $prev->price] : []), null, (string) $c->code, 'info');
        // نفس الصنف بوحدة تانية ليه سعر خاص برضه ← تنبيه للكاشير
        $others = DB::table('customer_prices')->where(['customer_id' => $c->id, 'item_id' => $item->id])->whereRaw('ABS(factor - ?) >= 0.0005', [$f])->pluck('factor')->map(fn ($x) => (float) $x)->all();
        return response()->json(['ok' => true, 'prices' => $this->prices($c->id), 'others' => $others]);
    }

    /** أسعار العميل من غير التكلفة لغير المسموح له (بيفضل له "أقل من التكلفة" بس) */
    private function prices(int $customerId): array
    {
        return array_map(fn ($p) => PosAuth::seesCost() ? $p : ['cost' => null] + $p, CustomerPrices::forCustomer($customerId));
    }

    /** السعر ده بخسارة؟ (تحذير للكاشير من غير ما يعرف التكلفة) */
    public function isLoss(Request $r)
    {
        $d = $r->validate(['item' => 'required|integer', 'factor' => 'nullable|numeric|min:0.001', 'price' => 'required|numeric|min:0']);
        $cost = ($item = Item::find($d['item'])) ? \App\Support\Stock::unitCost($item) * (float) ($d['factor'] ?? 1) : 0;
        return response()->json(['below' => $cost > 0 && $d['price'] < $cost]);
    }

    public function belowCost(Request $r)
    {
        if (!CustomerPrices::enabled() || !PosAuth::seesCost()) return response()->json(['rows' => []]);
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $r->query('items')))));
        return response()->json(['rows' => array_slice(CustomerPrices::belowCost($ids), 0, 100)]);
    }
}
