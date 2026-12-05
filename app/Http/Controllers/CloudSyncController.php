<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** استقبال المزامنة من فرع Cloud Pro + تسليم سندات الموبايل وملفات الجرد المعتمدة للفرع. */
class CloudSyncController extends Controller
{
    private const MAP = [
        'invoices' => ['cloud_invoices', ['store_uuid', 'local_id'], ['order_no', 'customer_name', 'order_type', 'status', 'invoice_date', 'net_value', 'paid_amount', 'due_amount',
            'cost_total', 'profit_total', 'returns_value', 'created_by', 'payment_type', 'invoice_time', 'shift_id']],
        'invoice_items' => ['cloud_invoice_items', ['store_uuid', 'local_id'], ['invoice_local_id', 'item_local_id', 'name', 'barcode', 'qty', 'returned_qty', 'price', 'total', 'cost', 'invoice_date', 'deleted']],
        'items' => ['cloud_items', ['store_uuid', 'local_id'], ['name', 'barcode', 'qty', 'min_stock', 'retail_price', 'cost', 'category', 'unit', 'sub_units', 'online', 'online_price']],
        'parties' => ['cloud_parties', ['store_uuid', 'kind', 'local_id'], ['name', 'phone', 'balance', 'address', 'zone']],
        'expenses' => ['cloud_expenses', ['store_uuid', 'local_id'], ['expense_date', 'account_name', 'item_name', 'amount', 'created_by', 'created_time', 'deleted']],
        'returns' => ['cloud_returns', ['store_uuid', 'local_id'], ['return_date', 'invoice_number', 'customer_name', 'total', 'cost_total', 'user_name', 'shift_id', 'deleted']],
        'shifts' => ['cloud_shifts', ['store_uuid', 'local_id'], ['shift_no', 'status', 'started_at', 'ended_at', 'started_by', 'ended_by']],
        'adjustments' => ['cloud_adjustments', ['store_uuid', 'local_id'], ['adjustment_date', 'doc_code', 'deficit_cost', 'surplus_cost', 'created_time', 'deleted']],
        'zones' => ['cloud_zones', ['store_uuid', 'local_id'], ['name', 'fee']],
        'cashiers' => ['cloud_cashiers', ['store_uuid', 'local_id'], ['name']],
        'cash' => ['cloud_cash', ['store_uuid', 'name'], ['balance']],
        'safes' => ['cloud_safes', ['store_uuid', 'local_id'], ['name', 'type', 'balance', 'status']],
    ];

    /**
     * قفل البيع وقت الجرد: الفرع بيسأل كل ~15 ثانية ويبلّغ بحالته (locked = الجرد اللي قافل بيه، override = اتفتح طوارئ من الجهاز).
     * بيرجّع الجرد اللي لازم يقفل بيه أو null (اتعتمد/اتلغى/اتفتح من الموقع).
     */
    public function lock(Request $r)
    {
        $s = $r->attributes->get('hq_store');
        if ($o = (int) $r->input('override')) {
            DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->where('id', $o)->update(['lock_state' => 'overridden', 'updated_at' => now()]);
        }
        $locked = (int) $r->input('locked') ?: null;
        if ($locked) {
            DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->where('id', $locked)->where('lock_state', 'waiting')->update(['lock_state' => 'locked', 'locked_at' => now(), 'updated_at' => now()]);
        }
        DB::table('hq_stores')->where('id', $s->id)->update(['sales_locked_count' => $locked, 'sales_lock_seen_at' => now()]);
        $c = DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->where('status', 'open')->where('lock_sales', true)->whereIn('lock_state', ['waiting', 'locked'])
            ->when($s->sales_unlock_at, fn ($q) => $q->where('created_at', '>', $s->sales_unlock_at))->first(['id', 'name']);
        return response()->json(['ok' => true, 'lock' => $c ? ['id' => $c->id, 'name' => $c->name] : null]);
    }

    /** برنامج الفرع ← المتجر الإلكتروني بتاعه (بتوكن المزامنة) */
    private function webShop(Request $r): object
    {
        $s = $r->attributes->get('hq_store');
        abort_unless(\App\Support\Hq::addon($s, 'website'), 403, 'اشتراك المتجر الإلكتروني مش مفعّل للفرع ده، كلّم NextStore.');
        return DB::table('web_shops')->where('store_uuid', $s->store_uuid)->first() ?? abort(404, 'المتجر الإلكتروني لسه ما اتعملش للفرع ده.');
    }

    public function webShopData(Request $r)
    {
        return response()->json($this->shopData($this->webShop($r)));
    }

    /** الفرع بيعرض اللوجو من سيرفر المالك نفسه (مش دومين المتجر اللي ممكن يكون لسه مقفول) */
    private function shopData(object $s): array
    {
        $d = \App\Support\WebShop::adminData($s);
        $d['shop']['logo'] = $d['shop']['logo'] ? url($d['shop']['logo']) : null;
        return $d;
    }

    public function webShopSave(Request $r)
    {
        $s = $this->webShop($r);
        \App\Support\WebShop::saveSettings($s, $r->validate(\App\Support\WebShop::RULES, \App\Support\WebShop::MSG));
        \App\Support\Beacon::bump($s->store_uuid);
        return response()->json(['message' => 'اتحفظ على الموقع'] + $this->shopData(DB::table('web_shops')->find($s->id)));
    }

    public function webOrder(Request $r)
    {
        $s = $this->webShop($r);
        $o = \App\Support\WebShop::branchUpdate($s->store_uuid, (array) $r->all(), mb_substr((string) $r->input('by', 'المحل'), 0, 60)) ?? abort(404, 'الطلب مش موجود على الموقع.');
        return response()->json(['ok' => true, 'order' => $o]);
    }

    public function webReceipt(Request $r, int $id)
    {
        $s = $this->webShop($r);
        $o = DB::table('web_orders')->where('store_uuid', $s->store_uuid)->where('id', $id)->first();
        abort_unless($o && $o->receipt && \Illuminate\Support\Facades\Storage::disk('local')->exists($o->receipt), 404, 'الصورة اتمسحت');
        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($o->receipt), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    public function sync(Request $r)
    {
        $s = $r->attributes->get('hq_store');
        $u = $s->store_uuid;
        $counts = [];
        foreach (array_keys(self::MAP) as $key) {
            abort_if(count((array) $r->input($key, [])) > 2000, 413, 'الدفعة كبيرة');
        }
        foreach (self::MAP as $key => [$table, $keys, $cols]) {
            // صف فيه قيمة مش بسيطة (array/object) = داتا متلاعب فيها ← يتشال
            $rows = collect($r->input($key, []))->filter(fn ($x) => is_array($x) && !array_filter($x, fn ($v) => !is_scalar($v) && $v !== null));
            if (!in_array('deleted', $cols, true)) { // الأصناف/العملاء المحذوفين بيتشالوا من السحابة
                $gone = $rows->filter(fn ($x) => !empty($x['deleted']));
                foreach ($gone->groupBy(fn ($x) => $x['kind'] ?? '') as $kind => $g) {
                    DB::table($table)->where('store_uuid', $u)->when($kind !== '', fn ($q) => $q->where('kind', $kind))->whereIn('local_id', $g->pluck('local_id'))->delete();
                }
                $rows = $rows->reject(fn ($x) => !empty($x['deleted']));
            }
            $rows = $rows->map(fn ($x) => array_merge(['store_uuid' => $u], array_map(fn ($v) => is_string($v) ? mb_substr($v, 0, 1000) : $v,
                array_intersect_key($x, array_flip(array_merge($keys, $cols)))), ['created_at' => now(), 'updated_at' => now()]))
                ->filter(fn ($x) => in_array('name', $keys, true) || (isset($x['local_id']) && is_numeric($x['local_id'])))->values();
            foreach ($rows->chunk(300) as $chunk) {
                // الأعمدة اللي جات بس (نسخة فرع قديمة ما بتبعتش عمود جديد ← ما يتمسحش)
                DB::table($table)->upsert($chunk->all(), $keys, array_merge(array_values(array_intersect($cols, array_keys($chunk->first()))), ['updated_at']));
            }
            $counts[$key] = $rows->count();
        }
        // الفرع بيبعت الأرقام الموجودة فعلاً ← أي صنف/عميل/مورد في السحابة مش فيها اتمسح من الفرع نهائياً فيتشال (ومنها نتجنب أصناف قديمة بأرقام ما بقتش موجودة)
        foreach (['items' => ['cloud_items', null], 'customer' => ['cloud_parties', 'customer'], 'supplier' => ['cloud_parties', 'supplier']] as $k => [$t, $kind]) {
            $alive = $r->input("alive.$k");
            if (!is_array($alive) || !$alive || count($alive) > 200000) continue;
            $alive = array_flip(array_map('intval', $alive));
            $stale = DB::table($t)->where('store_uuid', $u)->when($kind, fn ($q) => $q->where('kind', $kind))->pluck('local_id')->filter(fn ($i) => !isset($alive[(int) $i]))->values();
            foreach ($stale->chunk(500) as $c) DB::table($t)->where('store_uuid', $u)->when($kind, fn ($q) => $q->where('kind', $kind))->whereIn('local_id', $c)->delete();
        }
        foreach ((array) $r->input('acks', []) as $a) {
            if (in_array($a['status'] ?? '', ['approved', 'rejected'])) {
                DB::table('cloud_vouchers')->where('store_uuid', $u)->where('id', (int) ($a['id'] ?? 0))->update(['status' => $a['status'], 'updated_at' => now()]);
            }
        }
        foreach ((array) $r->input('count_acks', []) as $a) {
            DB::table('cloud_counts')->where('store_uuid', $u)->where('id', (int) ($a['id'] ?? 0))->where('status', 'approved')
                ->update(['status' => 'applied', 'applied_at' => now(), 'result' => json_encode(['doc' => $a['doc'] ?? null], JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        foreach ((array) $r->input('order_acks', []) as $a) { // فاتورة/مرتجع الموبايل اتسجل في الفرع (أو اترفض بسبب)
            if (in_array($a['status'] ?? '', ['done', 'failed'], true) && is_array($a['result'] ?? null)) {
                DB::table('cloud_orders')->where('store_uuid', $u)->where('id', (int) ($a['id'] ?? 0))->whereIn('status', ['pending', 'sent'])
                    ->update(['status' => $a['status'], 'result' => json_encode(array_map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 300) : null, $a['result']), JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }
        foreach (array_slice((array) $r->input('web_updates', []), 0, 100) as $wu) { // تعديلات الفرع على طلبات الموقع اللي ما وصلتش على طول (النت فصل)
            is_array($wu) && \App\Support\WebShop::branchUpdate($u, $wu);
        }
        DB::table('hq_stores')->where('id', $s->id)->update(['last_sync_at' => now()] + ($r->filled('until') ? ['synced_until' => substr((string) $r->input('until'), 0, 19)] : []));
        $vouchers = DB::table('cloud_vouchers')->where('store_uuid', $u)->whereIn('status', ['pending', 'sent'])->get(['id', 'type', 'party_kind', 'party_id', 'party_name', 'amount', 'note', 'created_by', 'auto', 'approved_by', 'cashier_id']);
        DB::table('cloud_vouchers')->whereIn('id', $vouchers->pluck('id'))->where('status', 'pending')->update(['status' => 'sent', 'updated_at' => now()]);
        $countRows = DB::table('cloud_counts')->where('store_uuid', $u)->where('status', 'approved')->get();
        $lines = DB::table('cloud_count_lines')->whereIn('count_id', $countRows->pluck('id'))->whereNotNull('counted')->get()->groupBy('count_id');
        $counts_out = $countRows->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'approved_by' => $c->approved_by,
            'lines' => ($lines[$c->id] ?? collect())->map(fn ($l) => ['item' => $l->item_local_id, 'counted' => (float) $l->counted, 'at' => $l->counted_at, 'by' => $l->counted_by])->values()])->values();
        $orders = DB::table('cloud_orders')->where('store_uuid', $u)->whereIn('status', ['pending', 'sent'])->orderBy('id')->limit(50)->get();
        DB::table('cloud_orders')->whereIn('id', $orders->pluck('id'))->where('status', 'pending')->update(['status' => 'sent', 'updated_at' => now()]);
        $orders = $orders->map(fn ($o) => ['id' => $o->id, 'kind' => $o->kind, 'print' => (bool) $o->print, 'created_by' => $o->created_by, 'approved_by' => $o->approved_by, 'payload' => json_decode($o->payload, true)])->values();
        $have = ['items' => DB::table('cloud_items')->where('store_uuid', $u)->count(), 'customer' => DB::table('cloud_parties')->where(['store_uuid' => $u, 'kind' => 'customer'])->count(), 'supplier' => DB::table('cloud_parties')->where(['store_uuid' => $u, 'kind' => 'supplier'])->count()];
        $web = $r->has('web_since') && \Illuminate\Support\Facades\Schema::hasTable('web_orders') // طلبات المتجر الإلكتروني الجديدة/اللي اتغيرت من آخر مرة (نسخة 1.0.36+ بس بتبعت web_since)
            ? DB::table('web_orders')->where('store_uuid', $u)->where('updated_at', '>', (string) $r->input('web_since') ?: '2000-01-01')->orderBy('updated_at')->limit(100)->get()->map(fn ($o) => \App\Support\WebShop::forBranch($o))->values() : [];
        return response()->json(['ok' => true, 'web_orders' => $web, 'have' => $have, 'counts' => $counts, 'vouchers' => $vouchers, 'counts_out' => $counts_out, 'orders' => $orders]);
    }
}
