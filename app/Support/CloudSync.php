<?php

namespace App\Support;

use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * ترحيل داتا الفرع لسحابة Cloud Pro: أول مرة كل التاريخ، وبعدها اللي اتعدّل بس (updated_at).
 * الرد بيرجّع سندات الموبايل المعلقة وملفات الجرد المعتمدة اللي تتطبق هنا مرة واحدة. فشل الإنترنت صامت.
 */
class CloudSync
{
    public static function enabled(): ?array
    {
        $l = License::payload();
        return config('license.server') && $l && ($l['tier'] ?? '') === 'cloud_pro' && !empty($l['sync_token']) ? $l : null;
    }

    private const MAX = 50000; // أقصى صفوف لكل جدول في المزامنة الواحدة (الرفع الأول الكبير بيكمل على كام دورة من غير ما يتقل على الجهاز)

    /**
     * كل جدول ليه مؤشر لوحده (cloud_sync_cursors): اللي اترفع بيتحفظ أول بأول، فلو النت فصل في النص بيكمل من مكانه.
     * كل صف معاه _u (وقت آخر تعديل) عشان المؤشر، والسيرفر بيتجاهله.
     */
    private static function batches(array $since): array
    {
        $upd = fn (string $k, $q, string $c = 'updated_at') => $q->when($since[$k] ?? null, fn ($x, $s) => $x->where($c, '>=', $s))->orderBy($c)->limit(self::MAX);
        $id = fn ($r) => ['local_id' => $r->id] + (array) $r;
        return [
            'invoices' => fn () => $upd('invoices', DB::table('sales_invoices'))->get(['id', 'order_no', 'customer_name', 'order_type', 'status', 'invoice_date', 'net_value', 'paid_amount', 'due_amount',
                'cost_total', 'profit_total', 'returns_value', 'created_by', 'payment_type', 'created_at as invoice_time', 'shift_id', 'deleted_at', 'updated_at as _u'])
                ->map(fn ($r) => array_diff_key($id($r), ['deleted_at' => 1]) + ['status' => $r->deleted_at ? 'cancelled' : $r->status]),
            'invoice_items' => fn () => $upd('invoice_items', DB::table('sales_invoice_items as l')->join('sales_invoices as i', 'i.id', '=', 'l.sales_invoice_id'), 'l.updated_at')
                ->get(['l.id', 'l.sales_invoice_id as invoice_local_id', 'l.item_id as item_local_id', 'l.name', 'l.barcode', DB::raw('l.qty * COALESCE(l.unit_factor, 1) as qty'),
                    DB::raw('l.returned_qty * COALESCE(l.unit_factor, 1) as returned_qty'), 'l.price', 'l.total', 'l.cost', 'i.invoice_date',
                    DB::raw('CASE WHEN i.deleted_at IS NULL THEN 0 ELSE 1 END as deleted'), 'l.updated_at as _u'])->map($id),
            'items' => function () use ($upd) {
                $cats = DB::table('categories')->pluck('name', 'id');
                return $upd('items', DB::table('items'))->get(['id', 'name', 'barcode', 'qty', 'min_stock', 'retail_price', 'avg_cost', 'last_buy_price', 'category_id', 'unit', 'sub_units', 'is_published_online', 'online_price', 'deleted_at', 'updated_at'])
                    ->map(fn ($r) => ['local_id' => $r->id, 'name' => $r->name, 'barcode' => $r->barcode, 'qty' => $r->qty, 'min_stock' => $r->min_stock, 'retail_price' => $r->retail_price,
                        'cost' => (float) ($r->avg_cost ?: $r->last_buy_price), 'category' => $cats[$r->category_id] ?? null, 'unit' => $r->unit, 'sub_units' => $r->sub_units, 'online' => (bool) $r->is_published_online, 'online_price' => $r->online_price,
                        'deleted' => (bool) $r->deleted_at, '_u' => $r->updated_at]);
            },
            'customers' => fn () => $upd('customers', DB::table('customers'))->get()->map(fn ($r) => ['kind' => 'customer', 'local_id' => $r->id, 'name' => $r->name, 'phone' => $r->phone1,
                'address' => (string) $r->addr1, 'zone' => (string) $r->primary_zone_name, 'deleted' => (bool) $r->deleted_at, 'balance' => ($r->balance_type === 'credit' ? -1 : 1) * (float) $r->balance, '_u' => $r->updated_at]),
            'suppliers' => fn () => $upd('suppliers', DB::table('suppliers'))->get()->map(fn ($r) => ['kind' => 'supplier', 'local_id' => $r->id, 'name' => $r->company ?: $r->contact, 'phone' => $r->phone,
                'deleted' => (bool) $r->deleted_at, 'balance' => ($r->balance_type === 'debit' ? -1 : 1) * (float) $r->balance, '_u' => $r->updated_at]),
            'expenses' => fn () => $upd('expenses', DB::table('expenses'))->get(['id', 'expense_date', 'account_name', 'item_name', 'amount', 'created_by', 'created_at as created_time', 'deleted_at', 'updated_at as _u'])
                ->map(fn ($r) => array_diff_key($id($r), ['deleted_at' => 1]) + ['deleted' => (bool) $r->deleted_at]),
            'returns' => fn () => $upd('returns', DB::table('sales_returns'))->get(['id', 'return_date', 'invoice_number', 'customer_name', 'total', 'cost_total', 'user_name', 'shift_id', 'deleted_at', 'updated_at as _u'])
                ->map(fn ($r) => array_diff_key($id($r), ['deleted_at' => 1]) + ['deleted' => (bool) $r->deleted_at]),
            'adjustments' => fn () => \Illuminate\Support\Facades\Schema::hasTable('stock_adjustments') ? $upd('adjustments', DB::table('stock_adjustments'))
                ->get(['id', 'adjustment_date', 'doc_code', 'deficit_cost', 'surplus_cost', 'created_at', 'deleted_at', 'updated_at'])
                ->map(fn ($r) => ['local_id' => $r->id, 'adjustment_date' => $r->adjustment_date, 'doc_code' => $r->doc_code, 'deficit_cost' => abs((float) $r->deficit_cost),
                    'surplus_cost' => (float) $r->surplus_cost, 'created_time' => $r->created_at, 'deleted' => (bool) $r->deleted_at, '_u' => $r->updated_at]) : collect(),
            // الورديات: الموقع بيعرض الأرقام بالوردية زي ملخص الوردية في المحل
            'shifts' => fn () => $upd('shifts', DB::table('pos_shifts'))->get(['id', 'shift_no', 'status', 'started_at', 'ended_at', 'started_by_name as started_by', 'ended_by_name as ended_by', 'updated_at as _u'])->map($id),
            // مناطق التوصيل (جدول صغير بيتمسح نهائي): كلها كل مرة
            'zones' => fn () => \Illuminate\Support\Facades\Schema::hasTable('delivery_zones') ? DB::table('delivery_zones')->get(['id', 'name', 'fee', 'updated_at'])
                ->map(fn ($r) => ['local_id' => $r->id, 'name' => $r->name, 'fee' => (float) $r->fee, '_u' => $r->updated_at]) : collect(),
            // الكاشيرات (للربط بمستخدمين الموقع): كلهم كل مرة، والمحذوف/الموقوف بيتشال
            'cashiers' => fn () => DB::table('pos_users')->get(['id', 'full_name', 'is_active', 'deleted_at'])
                ->map(fn ($r) => ['local_id' => $r->id, 'name' => $r->full_name, 'deleted' => !$r->is_active || $r->deleted_at, '_u' => null]),
            // الخزائن بأرقامها (عشان الإيداع/السحب/التحويل من الموقع): كلها كل مرة، والمحذوفة بتتشال
            'safes' => fn () => DB::table('safes')->get(['id', 'name', 'type', 'balance', 'status', 'deleted_at'])
                ->map(fn ($r) => ['local_id' => $r->id, 'name' => $r->name, 'type' => $r->type, 'balance' => (float) $r->balance, 'status' => $r->status, 'deleted' => (bool) $r->deleted_at, '_u' => null]),
            'cash' => function () {
                $cash = DB::table('safes')->whereNull('deleted_at')->get()->map(fn ($r) => ['name' => $r->name, 'balance' => (float) $r->balance]);
                if ($shift = PosAuth::openShift()) {
                    $cash->push(['name' => 'درج الكاشير (الوردية الحالية)', 'balance' => Drawer::expected($shift)]);
                }
                return $cash;
            },
        ];
    }

    /** يرفع دفعة ويستلم سندات الموبايل وملفات الجرد المعتمدة */
    private static function send(array $l, array $p): array
    {
        $r = Http::withToken($l['sync_token'])->connectTimeout(6)->timeout(60)->post(rtrim(config('license.server'), '/') . '/api/cloud/sync', $p)->throw()->json();
        foreach ($r['vouchers'] ?? [] as $v) {
            DB::table('remote_vouchers')->insertOrIgnore(['remote_id' => $v['id'], 'type' => $v['type'], 'party_kind' => $v['party_kind'], 'party_id' => $v['party_id'],
                'party_name' => $v['party_name'], 'amount' => $v['amount'], 'note' => $v['note'], 'created_by' => $v['created_by'] ?? null, 'approved_by' => $v['approved_by'] ?? null,
                'cashier_id' => is_numeric($v['cashier_id'] ?? null) ? (int) $v['cashier_id'] : null, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            !empty($v['auto']) && rescue(fn () => \App\Http\Controllers\RemoteVoucherController::applyApproved((int) $v['id'])); // معتمد من الموقع ← يتسجل على طول (واللي يفشل ما يوقفش الباقي)
        }
        foreach ($r['counts_out'] ?? [] as $c) {
            rescue(fn () => self::applyCount($c));
        }
        !empty($r['web_orders']) && rescue(fn () => SiteOrders::pull($r['web_orders'])); // طلبات المتجر الإلكتروني
        foreach ($r['orders'] ?? [] as $o) { // فاتورة/مرتجع من الموبايل ← يتسجل هنا مرة واحدة
            rescue(fn () => RemoteOrders::apply($o));
        }
        if (!isset($p['order_acks']) && (!empty($r['orders']) || !empty($r['vouchers']) || !empty($r['counts_out']))) { // الرد على طول حتى لو الرفع لسه شغال
            $a = self::acks();
            self::send($l, $a);
            self::acked($a);
        }
        return $r;
    }

    /** الجداول اللي لو اتغيرت يبقى فيه حاجة تترفع */
    private const WATCH = ['sales_invoices', 'sales_returns', 'items', 'customers', 'suppliers', 'expenses', 'pos_shifts', 'stock_adjustments', 'safes'];

    /** الرفع بالحدث مش بالساعة: فيه تغيير من آخر رفع (وفات 30 ثانية) أو 10 دقايق من غير رفع (أمان) */
    public static function due(): bool
    {
        $at = (int) @file_get_contents(storage_path('app/cloudsync.at'));
        if (time() - $at >= 600) return true;
        if (time() - $at < 30) return false;
        $since = date('Y-m-d H:i:s', $at - 5);
        foreach (self::WATCH as $t) {
            if (\Illuminate\Support\Facades\Schema::hasTable($t) && DB::table($t)->where('updated_at', '>=', $since)->exists()) return true;
        }
        return false;
    }

    /** أرقام الأصناف والعملاء والموردين الموجودة فعلاً: اللي اتمسح نهائي (تصفير/استيراد من جديد) مش بيتبعت كمحذوف فالسحابة بتشيله بالقايمة دي */
    private static function alive(): array
    {
        $ids = fn (string $t) => DB::table($t)->whereNull('deleted_at')->pluck('id')->map(fn ($i) => (int) $i)->all();
        return ['items' => $ids('items'), 'customer' => $ids('customers'), 'supplier' => $ids('suppliers')];
    }

    /** الردود المستنية تتبعت للسيرفر: سندات/جرد/فواتير الموبايل اللي اتسجلت هنا */
    private static function acks(): array
    {
        return ['acks' => DB::table('remote_vouchers')->where('acked', false)->whereIn('status', ['approved', 'rejected'])->get(['remote_id', 'status'])->map(fn ($v) => ['id' => $v->remote_id, 'status' => $v->status])->all(),
            'count_acks' => DB::table('remote_counts')->where('acked', false)->get(['remote_id', 'doc_code'])->map(fn ($c) => ['id' => $c->remote_id, 'doc' => $c->doc_code])->all(),
            'order_acks' => DB::table('remote_orders')->where('acked', false)->get(['remote_id', 'status', 'result'])->map(fn ($o) => ['id' => $o->remote_id, 'status' => $o->status, 'result' => json_decode((string) $o->result, true)])->all()]
            + (SiteOrders::on() ? ['web_since' => SiteOrders::since(), 'web_updates' => SiteOrders::updates()] : []);
    }

    private static function acked(array $a): void
    {
        DB::table('remote_orders')->whereIn('remote_id', array_column($a['order_acks'], 'id'))->update(['acked' => true]);
        DB::table('remote_vouchers')->whereIn('remote_id', array_column($a['acks'], 'id'))->update(['acked' => true]);
        DB::table('remote_counts')->whereIn('remote_id', array_column($a['count_acks'], 'id'))->update(['acked' => true]);
        SiteOrders::pushed(array_column($a['web_updates'] ?? [], 'id'));
    }

    /**
     * سحب سريع لما الإشارة تتغير: طلب واحد يجيب فواتير/سندات/جرد الموبايل ويسجلها، وطلب تاني يرد بالنتيجة (الرقم للموبايل في ثانيتين)،
     * من غير رفع الجداول (الرفع الكامل بيحصل بعدها بالحدث).
     */
    public static function quick(): bool
    {
        if (!($l = self::enabled())) return false;
        $fh = fopen(storage_path('app/cloudsync.lock'), 'c');
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) return false;
        try {
            for ($i = 0; $i < 2; $i++) {
                $a = self::acks();
                self::send($l, $a);
                self::acked($a);
            }
            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('cloud quick: ' . $e->getMessage());
            return false;
        } finally {
            flock($fh, LOCK_UN);
        }
    }

    /** @return array{0:bool,1:string} */
    public static function push(): array
    {
        if (!($l = self::enabled())) {
            return [false, 'المزامنة السحابية غير مفعلة (تحتاج باقة Cloud Pro).'];
        }
        $fh = fopen(storage_path('app/cloudsync.lock'), 'c'); // مزامنة واحدة في نفس الوقت (الخلفية كل 15 ثانية والرفع الأول ممكن ياخد أكتر)
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
            return [false, 'فيه مزامنة شغالة دلوقتي.'];
        }
        @file_put_contents(storage_path('app/cloudsync.at'), time());
        try {
            $started = now()->subMinute()->toDateTimeString();
            $old = SystemSettings::get('cloud_last_sync');
            $cursors = json_decode((string) SystemSettings::get('cloud_sync_cursors'), true) ?: [];
            $more = false;
            $v = (int) ($cursors['_v'] ?? 1);
            if ($v < 2) { // 1.0.12: الوردية اتضافت للفواتير والمرتجعات والمصروفات والتسويات
                $cursors = array_diff_key($cursors, array_flip(['invoices', 'expenses', 'returns', 'adjustments', 'shifts']));
                $cursors += array_fill_keys(['invoices', 'expenses', 'returns', 'adjustments', 'shifts'], null);
            }
            if ($v < 3) $cursors['customers'] = null; // 1.0.15: عنوان العميل ومنطقته ← العملاء يترفعوا كلهم مرة
            if ($v < 4) $cursors['items'] = null; // 1.0.36: عرض الصنف على المتجر وسعره ← الأصناف تترفع كلها مرة
            $cursors['_v'] = 4;
            $since = [];
            foreach (['invoices', 'invoice_items', 'items', 'customers', 'suppliers', 'expenses', 'returns', 'adjustments', 'shifts', 'zones'] as $k) {
                $since[$k] = array_key_exists($k, $cursors) ? $cursors[$k] : $old; // جدول جديد = من الأول
            }
            foreach (self::batches($since) as $key => $load) {
                $rows = $load();
                $wire = in_array($key, ['customers', 'suppliers'], true) ? 'parties' : $key;
                foreach ($rows->chunk(1000) as $c) {
                    self::send($l, [$wire => $c->values()->all()]);
                }
                if ($key === 'cash') continue;
                // الجدول خلص ← المؤشر يتحفظ فوراً؛ لو وصل للحد، يكمل من آخر صف في الدورة الجاية
                $full = $rows->count() >= self::MAX;
                $more = $more || $full;
                $cursors[$key] = $full ? (string) $rows->last()['_u'] : $started;
                SystemSettings::putMany(['cloud_sync_cursors' => json_encode($cursors)]);
                unset($rows);
            }
            $a = self::acks();
            $alive = $more ? null : self::alive();
            $r = self::send($l, $a + ($more ? [] : ['until' => now()->toDateTimeString(), 'alive' => $alive])); // "الداتا لحد" بس لما كله يخلص (ومعاها أرقام الموجود فعلاً عشان السحابة تشيل اللي اتمسح نهائي)
            // مراجعة العدد: لو اللي عند السحابة غير اللي في الفرع (صنف/عميل/مورد ناقص لأي سبب) ← الجدول ده يترفع كله من الأول في الدورة الجاية (بيصلّح نفسه)
            if ($alive && is_array($r['have'] ?? null)) {
                foreach (['items' => 'items', 'customer' => 'customers', 'supplier' => 'suppliers'] as $k => $cur) {
                    if (isset($r['have'][$k]) && (int) $r['have'][$k] !== count($alive[$k])) $cursors[$cur] = null;
                }
                SystemSettings::putMany(['cloud_sync_cursors' => json_encode($cursors)]);
            }
            self::acked($a);
            SystemSettings::putMany(['cloud_last_sync' => $started]);
            return [true, $more ? 'اترفع جزء، والباقي في المزامنة الجاية.' : 'تمت المزامنة السحابية.'];
        } catch (\Throwable $e) {
            if ($e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 401) {
                License::heartbeat(); // المالك غيّر مفتاح المزامنة: الجديد بييجي مع الترخيص
            }
            \Illuminate\Support\Facades\Log::warning('cloud sync: ' . $e->getMessage());
            return [false, 'تعذرت المزامنة (الإنترنت أو السيرفر).'];
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /**
     * جرد معتمد من الموبايل ← محضر تسوية هنا. الفرق = اللي اتعدّ − رصيد الصنف وقت العدّ
     * (الرصيد الحالي ناقص الحركات اللي حصلت بعد العدّ)، فالبيع أثناء الجرد ما يبوظش الرصيد.
     */
    public static function applyCount(array $c): void
    {
        app(\App\Http\Controllers\Inventory\InventorySubController::class)->ensureAdjustmentsTableSchema(); // الجدول بيتعمل أول ما شاشة التسوية تتفتح
        DB::transaction(function () use ($c) {
            if (!DB::table('remote_counts')->insertOrIgnore(['remote_id' => (int) $c['id'], 'name' => mb_substr((string) $c['name'], 0, 120), 'created_at' => now(), 'updated_at' => now()])) {
                return; // اتطبق قبل كده
            }
            $doc = 'JRD-' . (100 + Sequence::next('stock_adjustment'));
            $rows = [];
            $t = ['sq' => 0, 'sc' => 0, 'ss' => 0, 'dq' => 0, 'dc' => 0, 'ds' => 0];
            $by = 'جرد: ' . ($c['approved_by'] ?? 'المدير');
            foreach ($c['lines'] ?? [] as $ln) {
                $item = Item::lockForUpdate()->find((int) $ln['item']);
                if (!$item || !isset($ln['counted'])) continue;
                $after = (float) DB::table('item_movements')->where('item_id', $item->id)->where('moved_at', '>', $ln['at'])->sum(DB::raw('in_qty - out_qty'));
                $atCount = round((float) $item->qty - $after, 3);
                $diff = round((float) $ln['counted'] - $atCount, 3);
                if (abs($diff) < 0.0005) continue;
                $cost = round((float) ($item->avg_cost ?: $item->last_buy_price), 3);
                $before = (float) $item->qty;
                Stock::move($item, $diff, 'تسوية جرد (' . ($diff > 0 ? 'زيادة' : 'عجز') . ')', $doc, $c['name'], $cost, $by);
                $k = $diff > 0 ? 's' : 'd';
                $t[$k . 'q'] += $diff; $t[$k . 'c'] += $diff * $cost; $t[$k . 's'] += $diff * (float) $item->retail_price;
                $rows[] = ['productId' => (string) $item->id, 'categoryName' => 'عام', 'name' => $item->name, 'unit' => $item->unit ?: '', 'barcode' => $item->barcode ?? '',
                    'oldBalance' => $before, 'newBalance' => round($before + $diff, 3), 'qtyDiff' => $diff, 'valueDiff' => round($diff * $cost, 3),
                    'statusLabel' => $diff > 0 ? 'زيادة' : 'عجز', 'notes' => 'اتعدّ ' . $ln['counted'] . ' (' . ($ln['by'] ?? '') . ')', 'buyPriceAtAdj' => $cost,
                    'currentBuyPrice' => (float) $item->last_buy_price, 'retailPrice' => (float) $item->retail_price];
            }
            if ($rows) {
                StockAdjustment::create(['doc_code' => $doc, 'adjustment_date' => now()->toDateString(), 'registered_time_label' => now()->format('Y/m/d h:iA'), 'mode' => 'جرد',
                    'statement' => 'جرد بالموبايل: ' . $c['name'], 'items_count' => count($rows), 'net_value' => round($t['sc'] + $t['dc'], 3),
                    'surplus_qty' => $t['sq'], 'surplus_cost' => round($t['sc'], 3), 'surplus_sale' => round($t['ss'], 3), 'deficit_qty' => $t['dq'], 'deficit_cost' => round($t['dc'], 3),
                    'deficit_sale' => round($t['ds'], 3), 'shift' => now()->hour < 16 ? 'الوردية الصباحية' : 'الوردية المسائية', 'user_name' => $by, 'rows' => $rows, 'is_synced' => false]);
            }
            DB::table('remote_counts')->where('remote_id', (int) $c['id'])->update(['doc_code' => $rows ? $doc : '-']);
        });
    }
}
