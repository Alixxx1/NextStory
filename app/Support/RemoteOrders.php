<?php

namespace App\Support;

use App\Http\Controllers\POS\PosSalesController;
use App\Http\Controllers\Returns\SalesReturnController;
use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * فاتورة/مرتجع من موبايل التاجر بتتسجل هنا في الفرع بكود البرنامج نفسه (المخزن والترقيم والأرصدة والوردية)،
 * والأسعار من الفرع (السعر + العرض + سعر العبوة) مش من الموبايل. كل طلب مرة واحدة بس (remote_orders + requestId ثابت).
 */
class RemoteOrders
{
    /** كل عمليات الموقع (بيع/مرتجع/سند/مصروف) بتتسجل باسم مستخدم واحد "الموقع" منفصل عن الكاشيرات والمدير، واللي عملها في الملاحظة */
    public const USER = 'الموقع';

    /** "من الموقع: علي · موافقة محمد · ملاحظة" */
    public static function note(?string $by, ?string $approvedBy, ?string $note = null, int $max = 500): string
    {
        $by = trim((string) $by);
        return mb_substr(trim('من الموقع' . ($by !== '' ? ': ' . $by : '') . ($approvedBy && $approvedBy !== $by ? ' · موافقة ' . $approvedBy : '') . (trim((string) $note) !== '' ? ' · ' . trim($note) : '')), 0, $max);
    }

    /** الكاشير المربوط بمستخدم الموقع (لسه موجود ومفعّل) ← العملية بتتسجل باسمه وعلى حسابه في الوردية، وإلا باسم "الموقع" */
    public static function cashier($id): ?object
    {
        if (!is_numeric($id)) return null;
        $q = DB::table('pos_users')->where('is_active', true)->whereNull('deleted_at');
        return (int) $id > 0 ? $q->where('id', (int) $id)->first(['id', 'full_name'])
            : $q->whereIn('role', ['system_admin', 'branch_admin'])->orderByRaw("role = 'system_admin' desc")->orderBy('id')->first(['id', 'full_name']); // 0 = مدير الفرع
    }

    /**
     * العملية وعلامة "اتسجلت" في ترانزاكشن واحدة: لو الكهرباء قطعت في النص يا الاتنين يا ولا واحدة (فاتورة الشراء والمرتجع ما يتكرروش)
     * @return array{id:int,status:string,result:array}
     */
    public static function apply(array $o): array
    {
        return DB::transaction(fn () => self::applyOnce($o));
    }

    private static function applyOnce(array $o): array
    {
        $id = (int) $o['id'];
        if ($done = DB::table('remote_orders')->where('remote_id', $id)->first()) { // اتسجل قبل كده: نفس النتيجة
            return ['id' => $id, 'status' => $done->status, 'result' => json_decode((string) $done->result, true) ?: []];
        }
        $p = (array) ($o['payload'] ?? []);
        if (($o['kind'] ?? '') === 'minstock') { // الحد الأدنى للأصناف: تعديل مباشر من غير وردية
            $n = 0;
            foreach ((array) ($p['items'] ?? []) as $x) $n += DB::table('items')->where('id', (int) ($x['i'] ?? 0))->update(['min_stock' => max(0, round((float) ($x['m'] ?? 0), 3)), 'updated_at' => now()]);
            $res = ['ok' => true, 'number' => '', 'total' => 0, 'count' => $n];
            DB::table('remote_orders')->insertOrIgnore(['remote_id' => $id, 'kind' => 'minstock', 'status' => 'done', 'result' => json_encode($res), 'created_by' => mb_substr((string) ($o['created_by'] ?? ''), 0, 60), 'created_at' => now(), 'updated_at' => now()]);
            return ['id' => $id, 'status' => 'done', 'result' => $res];
        }
        if (($o['kind'] ?? '') === 'adjust') return self::adjustApply($id, $p, $o); // تسوية رصيد/حذف صنف: من غير وردية
        if (in_array($o['kind'] ?? '', ['item', 'safe', 'shift', 'cat'], true)) return self::manageApply($id, $p, $o); // إدارة الفرع من الموقع: من غير وردية
        $shift = DB::table('pos_shifts')->where('status', 'open')->orderByDesc('id')->first();
        if (!$shift) return ['id' => $id, 'status' => 'retry', 'result' => ['message' => 'مفيش وردية مفتوحة في الفرع، الطلب هيتسجل أول ما وردية تتفتح.']];

        // جلسة باسم مستخدم الموبايل على الوردية المفتوحة (عشان الوردية والصلاحيات والاسم في الفاتورة)
        $who = mb_substr((string) ($o['created_by'] ?? 'التاجر'), 0, 60);
        $k = self::cashier($p['cashier'] ?? null);
        session(['pos_user' => ['id' => $k->id ?? 0, 'full_name' => $k->full_name ?? self::USER, 'role' => 'user', 'shift_id' => $shift->id, 'safe_name' => 'الدرج',
            'permissions' => array_values(array_filter(['pos.sales', 'pos.returns', 'pos.credit', !empty($p['allow_discount']) ? 'pos.discount' : null]))]]);
        try {
            [$res, $invoiceId] = $o['kind'] === 'return' ? self::saleReturn($p, $o) : ($o['kind'] === 'purchase' ? self::purchase($p, $o) : self::sale($p, $id, $o));
        } catch (\Illuminate\Validation\ValidationException $e) {
            $res = ['ok' => false, 'message' => collect($e->errors())->flatten()->first() ?: 'بيانات الطلب غير صحيحة.']; $invoiceId = null;
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'message' => $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException ? ($e->getMessage() ?: 'تعذر التسجيل') : 'تعذر التسجيل في الفرع.'];
            report($e); $invoiceId = null;
        } finally {
            session()->forget('pos_user');
        }
        $status = $res['ok'] ? 'done' : 'failed';
        DB::table('remote_orders')->insertOrIgnore(['remote_id' => $id, 'kind' => $o['kind'], 'status' => $status, 'result' => json_encode($res, JSON_UNESCAPED_UNICODE),
            'invoice_id' => $invoiceId, 'created_by' => $who, 'approved_by' => mb_substr((string) ($o['approved_by'] ?? ''), 0, 120) ?: null, 'print_state' => $res['ok'] && !empty($o['print']) ? 'pending' : null, 'created_at' => now(), 'updated_at' => now()]);
        $res['ok'] && SecurityAlert::raise('remote_order', ($o['kind'] === 'return' ? 'مرتجع' : ($o['kind'] === 'purchase' ? 'فاتورة شراء' : 'فاتورة')) . " من الموقع ({$who})", ['الرقم' => $res['number'] ?? '-'], (float) ($res['total'] ?? 0), (string) ($res['number'] ?? ''), 'info');
        return ['id' => $id, 'status' => $status, 'result' => $res];
    }

    private static function call(string $url, array $data, callable $fn): array
    {
        $req = Request::create($url, 'POST', $data, [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $req->setLaravelSession(session()->driver());
        app()->instance('request', $req);
        $r = $fn($req);
        return [$r->status(), $r->getData(true)];
    }

    /** الصنف برقمه بشرط إن اسمه أو باركوده لسه هو (بعد استيراد/تصفير الرقم ممكن يبقى لصنف تاني)، وإلا بالباركود/العبوة ثم الاسم */
    private static function item(array $l): ?Item
    {
        [$name, $bar] = [trim((string) ($l['name'] ?? '')), trim((string) ($l['barcode'] ?? ''))];
        $i = Item::find((int) ($l['item'] ?? 0));
        $same = $i && (($name === '' && $bar === '') || $i->name === $name || ($bar !== '' && ((string) $i->barcode === $bar || $i->packByBarcode($bar))));
        if ($same) return $i;
        $other = ($bar !== '' ? Item::where('barcode', $bar)->first() ?? Item::whereNotNull('sub_units')->get()->first(fn ($x) => $x->packByBarcode($bar)) : null)
            ?? ($name !== '' ? Item::where('name', $name)->first() : null);
        return $other ?? ($bar === '' ? $i : null); // صنف من غير باركود واسمه اتعدّل في الفرع ← رقمه هو المرجع
    }

    /** الفاتورة: الأسعار من الفرع، والإجمالي بنفس حساب الكاشير */
    /** طلب المتجر الإلكتروني ← فاتورة توصيل في الفرع بأسعار الموقع (اللي العميل وافق عليها)، باسم "الموقع" على الوردية المفتوحة، مرة واحدة بنفس requestId */
    public static function siteSale(array $p, string $key, string $by, ?string $number = null): array
    {
        $shift = DB::table('pos_shifts')->where('status', 'open')->orderByDesc('id')->first();
        if (!$shift) return [['ok' => false, 'message' => 'مفيش وردية مفتوحة، افتح وردية الأول.'], null];
        $me = session('pos_user'); // الكاشير اللي داس "تسجيل الفاتورة" بيرجع زي ما هو بعدها
        session(['pos_user' => ['id' => 0, 'full_name' => self::USER, 'role' => 'user', 'shift_id' => $shift->id, 'safe_name' => 'الدرج', 'permissions' => ['pos.sales', 'pos.credit']]]);
        app()->instance('ns.site_prices', true);
        $number && app()->instance('ns.site_order_no', $number);
        try {
            return self::sale($p + ['site' => true], $key, ['created_by' => $by]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return [['ok' => false, 'message' => collect($e->errors())->flatten()->first() ?: 'بيانات الطلب غير صحيحة.'], null];
        } finally {
            $me ? session(['pos_user' => $me]) : session()->forget('pos_user'); app()->forgetInstance('ns.site_prices'); app()->forgetInstance('ns.site_order_no');
        }
    }

    private static function sale(array $p, int|string $id, array $o): array
    {
        $items = []; $storeP = 0; $extP = 0;
        foreach ((array) ($p['lines'] ?? []) as $l) {
            $qty = round((float) ($l['qty'] ?? 0), 3);
            if ($qty <= 0) continue;
            if (!empty($l['external'])) { // خوارج: اسم وسعر من الموبايل
                $price = round((float) ($l['price'] ?? 0), 2); $lp = Money::line($qty, $price); $extP += $lp;
                $items[] = ['itemId' => null, 'name' => mb_substr((string) ($l['name'] ?? 'خوارج'), 0, 200), 'barcode' => '', 'buyPrice' => $price, 'price' => $price, 'quantity' => $qty,
                    'quantityType' => 'piece', 'total' => Money::egp($lp), 'isExternal' => true];
                continue;
            }
            $item = self::item($l);
            if (!$item) return [['ok' => false, 'message' => 'صنف غير موجود في الفرع: ' . ($l['name'] ?? '')], null];
            $pack = $item->packByBarcode($l['barcode'] ?? null);
            $factor = $pack ? (float) $pack['factor'] : 1;
            $price = $pack && (float) ($pack['price'] ?? 0) > 0 ? Offers::apply($item->id, (float) $pack['price'], true) : Offers::apply($item->id, (float) $item->retail_price) * $factor;
            if (!empty($p['site']) && isset($l['price'])) $price = (float) $l['price']; // طلب الموقع: بسعر الموقع
            $price = round($price, 2); $lp = Money::line($qty, $price); $storeP += $lp;
            $items[] = ['itemId' => $item->id, 'name' => $pack ? $item->name . ' (' . $pack['name'] . ')' : $item->name, 'barcode' => $pack ? $l['barcode'] : (string) $item->barcode,
                'buyPrice' => 0, 'price' => $price, 'quantity' => $qty, 'quantityType' => in_array($item->unit, ['كيلو', 'لتر']) && !$pack ? 'weight' : 'piece', 'total' => Money::egp($lp), 'isExternal' => false];
        }
        if (!$items) return [['ok' => false, 'message' => 'الفاتورة فاضية.'], null];
        $discP = min(Money::p($p['discount'] ?? 0), $storeP);
        $delivery = !empty($p['delivery']);
        $feeP = $delivery ? Money::p($p['fee'] ?? 0) : 0;
        $totalP = Money::roundInvoice($storeP - $discP + $extP + $feeP);
        $c = !empty($p['customer']) ? DB::table('customers')->whereNull('deleted_at')->find((int) $p['customer']) : null;
        $credit = $c && ($p['payment'] ?? 'cash') === 'credit';
        [$code, $out] = self::call('/api/pos/invoices/store', [
            'requestId' => \Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL, "nextstore-remote-order-$id")->toString(), // ثابت لنفس الطلب = مفيش تكرار
            'customerId' => $c?->id, 'customerName' => $c->name ?? ($p['name'] ?? 'عميل نقدي'), 'customerPhone' => $c->phone1 ?? ($p['phone'] ?? ''), 'customerAddress' => mb_substr((string) (($p['address'] ?? '') ?: ($c->addr1 ?? '')), 0, 2000), // استلام كمان: عنوان العميل في الفاتورة
            'customerZone' => $delivery ? mb_substr((string) ($p['zone'] ?? ''), 0, 100) : '', 'fulfillment' => $delivery ? 'توصيل' : 'استلام', 'priceTier' => 'retail',
            'paymentType' => $credit ? 'credit' : 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => Money::egp($storeP), 'storeNetTotal' => Money::egp($storeP - $discP),
            'externalSubTotal' => Money::egp($extP), 'discount' => Money::egp($discP), 'deliveryFee' => Money::egp($feeP), 'total' => Money::egp($totalP),
            'paidAmount' => $credit ? 0 : Money::egp($totalP), 'dueAmount' => $credit ? Money::egp($totalP) : 0, 'notes' => self::note($o['created_by'] ?? null, $o['approved_by'] ?? null, $p['notes'] ?? null), 'items' => $items,
        ], fn ($r) => app(PosSalesController::class)->storeInvoice($r));
        if ($code >= 300 || ($out['status'] ?? '') === 'error' || empty($out['invoiceNumber'])) return [['ok' => false, 'message' => $out['message'] ?? 'الفرع رفض الفاتورة.'], null];
        $inv = DB::table('sales_invoices')->where('order_no', (string) $out['invoiceNumber'])->first(['id', 'net_value']);
        return [['ok' => true, 'number' => (string) $out['invoiceNumber'], 'total' => (float) ($inv->net_value ?? Money::egp($totalP))], $inv->id ?? null];
    }

    /**
     * إدارة الفرع من الموقع (المالك/المعتمد بس): صنف جديد أو تعديل صنف، خزنة جديدة أو إيداع/سحب/تحويل، وقفل الوردية.
     * بيتنفذ بكود البرنامج نفسه (saveItem / saveSafeApi / safeTransactionApi / closeOpenShift) باسم "الموقع: فلان" ويتسجل تنبيه أمني.
     */
    private static function manageApply(int $id, array $p, array $o): array
    {
        $by = 'الموقع: ' . mb_substr((string) ($o['created_by'] ?? 'المالك'), 0, 40);
        session(['pos_user' => ['id' => 0, 'full_name' => $by, 'role' => 'system_admin', 'permissions' => ['*']]]);
        try {
            $res = DB::transaction(fn () => match ($o['kind']) { 'item' => self::itemOp($p, $by), 'safe' => self::safeOp($p, $by), 'cat' => self::catOp($p, $by), default => self::shiftOp($p, $by) });
        } catch (\Illuminate\Validation\ValidationException $e) {
            $res = ['ok' => false, 'message' => collect($e->errors())->flatten()->first() ?: 'بيانات غير صحيحة.'];
        } catch (\Throwable $e) {
            report($e); $res = ['ok' => false, 'message' => 'تعذر التسجيل في الفرع.'];
        } finally {
            session()->forget('pos_user');
        }
        DB::table('remote_orders')->insertOrIgnore(['remote_id' => $id, 'kind' => $o['kind'], 'status' => $res['ok'] ? 'done' : 'failed', 'result' => json_encode($res, JSON_UNESCAPED_UNICODE), 'created_by' => mb_substr((string) ($o['created_by'] ?? ''), 0, 60), 'created_at' => now(), 'updated_at' => now()]);
        return ['id' => $id, 'status' => $res['ok'] ? 'done' : 'failed', 'result' => $res];
    }

    /** القسم بالاسم (أو قسم جديد بنفس الاسم) */
    private static function category(string $name): \App\Models\Category
    {
        $name = mb_substr(trim($name), 0, 120);
        return \App\Models\Category::where('name', $name)->first() ?? \App\Models\Category::create(['name' => $name]);
    }

    /** تغيير اسم قسم من الموقع (لو الاسم الجديد موجود الأصناف بتتنقل له)، والأصناف بتتعلّم متغيرة عشان المزامنة ترفع الاسم الجديد */
    private static function catOp(array $p, string $by): array
    {
        $from = trim((string) ($p['from'] ?? '')); $to = mb_substr(trim((string) ($p['to'] ?? '')), 0, 120);
        if ($from === '' || $to === '') return ['ok' => false, 'message' => 'اسم القسم ناقص.'];
        $old = \App\Models\Category::where('name', $from)->get();
        if ($old->isEmpty()) return ['ok' => false, 'message' => "القسم «{$from}» مش موجود في الفرع."];
        $same = \App\Models\Category::where('name', $to)->whereNotIn('id', $old->pluck('id'))->first();
        if ($same) { Item::whereIn('category_id', $old->pluck('id'))->update(['category_id' => $same->id, 'updated_at' => now()]); $old->each->delete(); }
        else { $old->each(fn ($c) => $c->update(['name' => $to])); Item::whereIn('category_id', $old->pluck('id'))->update(['updated_at' => now()]); }
        SecurityAlert::raise('item_edit_site', "تغيير اسم قسم من الموقع: {$from} ← {$to}", ['بواسطة' => $by], null, null, 'info');
        return ['ok' => true, 'number' => '', 'total' => 0, 'message' => 'اتغيّر اسم القسم.'];
    }

    private static function itemOp(array $p, string $by): array
    {
        $name = trim((string) ($p['name'] ?? '')); $bar = trim((string) ($p['barcode'] ?? ''));
        $item = !empty($p['item']) ? (Item::find((int) $p['item']) ?? null) : null;
        if (!empty($p['item']) && !$item) return ['ok' => false, 'message' => 'الصنف غير موجود في الفرع (اتحذف أو الرقم اتغير).'];
        $taken = $bar !== '' && Item::where(fn ($q) => $q->where('barcode', $bar)->orWhereNotNull('sub_units'))->when($item, fn ($q) => $q->where('id', '!=', $item->id))->get()
            ->contains(fn ($x) => (string) $x->barcode === $bar || $x->packByBarcode($bar));
        if ($taken) {
            return ['ok' => false, 'message' => "الباركود {$bar} متسجل لصنف تاني في الفرع."];
        }
        if ($item) { // تعديل: الخانات اللي اتبعتت بس، والباقي (العبوات/الضريبة/المتجر...) زي ما هو
            $old = $item->only(['name', 'barcode', 'retail_price', 'last_buy_price', 'min_stock', 'unit', 'category_id']);
            if (trim((string) ($p['category'] ?? '')) !== '') $item->category_id = self::category($p['category'])->id; // من 1.0.37
            $item->fill(array_filter(['name' => $name ?: null, 'barcode' => array_key_exists('barcode', $p) ? $bar : null, 'unit' => $p['unit'] ?? null,
                'retail_price' => isset($p['price']) ? round((float) $p['price'], 3) : null, 'last_buy_price' => isset($p['cost']) ? round((float) $p['cost'], 3) : null,
                'min_stock' => isset($p['min']) ? round((float) $p['min'], 3) : null], fn ($v) => $v !== null))->save();
            $chg = collect($item->only(array_keys($old)))->filter(fn ($v, $k) => (string) $v !== (string) $old[$k])->map(fn ($v, $k) => $old[$k] . ' ← ' . $v)->all();
            SecurityAlert::raise('item_edit_site', 'تعديل صنف من الموقع: ' . $item->name, $chg + ['بواسطة' => $by], null, (string) $item->barcode, 'info');
            return ['ok' => true, 'number' => (string) $item->id, 'total' => 0, 'message' => 'اتعدّل الصنف.'];
        }
        $cost = round((float) ($p['cost'] ?? 0), 3);
        if ($name === '') return ['ok' => false, 'message' => 'اكتب اسم الصنف.'];
        [$st, $d] = self::call('/api/inventory/items/save', ['itemType' => 'صنف مخزني', 'categoryId' => null, 'name' => $name, 'unit' => $p['unit'] ?? 'قطعة', 'barcode' => $bar, 'lastBuyPrice' => $cost,
            'retailPrice' => round((float) ($p['price'] ?? 0), 3), 'minStock' => round((float) ($p['min'] ?? 0), 3)], fn ($r) => app(\App\Http\Controllers\Inventory\InventoryItemController::class)->saveItem($r));
        if ($st >= 400 || empty($d['item']['id'])) return ['ok' => false, 'message' => $d['message'] ?? 'تعذر تسجيل الصنف.'];
        SecurityAlert::raise('item_add_site', 'صنف جديد من الموقع: ' . $name, ['السعر' => $p['price'] ?? 0, 'بواسطة' => $by], null, $bar, 'info');
        return ['ok' => true, 'number' => (string) $d['item']['id'], 'total' => 0, 'message' => 'اتسجّل الصنف.'];
    }

    private static function safeOp(array $p, string $by): array
    {
        $ctl = app(\App\Http\Controllers\Admin\AdminAuthController::class);
        if (($p['action'] ?? '') === 'add') {
            $name = trim((string) ($p['name'] ?? ''));
            if (DB::table('safes')->whereNull('deleted_at')->where('name', $name)->exists()) return ['ok' => false, 'message' => "فيه خزنة اسمها \"{$name}\" في الفرع."];
            self::call('/api/admin/safes/save', ['name' => $name, 'type' => $p['type'] ?? 'خزينة', 'description' => 'من الموقع (' . $by . ')', 'paymentMethodAr' => $p['type'] ?? 'خزينة'], fn ($r) => $ctl->saveSafeApi($r));
            SecurityAlert::raise('safe_add_site', 'خزنة جديدة من الموقع: ' . $name, ['بواسطة' => $by], null, '', 'info');
            return ['ok' => true, 'number' => '', 'total' => 0, 'message' => 'اتضافت الخزنة.'];
        }
        $type = (string) ($p['type'] ?? ''); $amount = round((float) ($p['amount'] ?? 0), 3);
        $safe = DB::table('safes')->whereNull('deleted_at')->find((int) ($p['safe'] ?? 0));
        $to = $type === 'transfer' ? DB::table('safes')->whereNull('deleted_at')->find((int) ($p['to'] ?? 0)) : null;
        if (!$safe || ($type === 'transfer' && (!$to || $to->id === $safe->id))) return ['ok' => false, 'message' => 'الخزنة غير موجودة في الفرع.'];
        if ($type !== 'deposit' && (float) $safe->balance + 0.0005 < $amount) return ['ok' => false, 'message' => 'رصيد "' . $safe->name . '" (' . round((float) $safe->balance, 2) . ') أقل من المبلغ.'];
        [$st, $d] = self::call('/api/admin/safes/transaction', ['safe_id' => $safe->id, 'to_safe_id' => $to->id ?? null, 'type' => $type, 'amount' => $amount, 'statement' => trim(($p['note'] ?? '') . ' (من الموقع)')], fn ($r) => $ctl->safeTransactionApi($r));
        if ($st >= 400) return ['ok' => false, 'message' => $d['message'] ?? 'تعذر التسجيل.'];
        $lbl = ['deposit' => 'إيداع في', 'withdraw' => 'سحب من', 'transfer' => 'تحويل من'][$type] ?? $type;
        SecurityAlert::raise('safe_tx_site', "{$lbl} {$safe->name}" . ($to ? " إلى {$to->name}" : '') . ' من الموقع', ['بواسطة' => $by], $amount, '', 'warning');
        return ['ok' => true, 'number' => '', 'total' => $amount, 'message' => 'اتسجّلت الحركة.'];
    }

    private static function shiftOp(array $p, string $by): array
    {
        $open = DB::table('pos_shifts')->where('status', 'open')->orderByDesc('id')->first();
        if (!$open) return ['ok' => false, 'message' => 'مفيش وردية مفتوحة في الفرع.'];
        if (!empty($p['shift']) && (int) $p['shift'] !== (int) $open->id) return ['ok' => false, 'message' => 'الوردية اتقفلت واتفتحت وردية جديدة، حدّث الصفحة.'];
        $counted = isset($p['counted']) && $p['counted'] !== '' ? round((float) $p['counted'], 3) : null;
        $r = \App\Http\Controllers\Admin\AdminAuthController::closeOpenShift(null, $by, $counted, trim((string) ($p['note'] ?? '')), 'الموقع');
        \App\Http\Controllers\Admin\AdminAuthController::logActivity($by, 'إغلاق الوردية', 'نجحت', 'تقفيل الوردية من الموقع، المفروض في الدرج: ' . number_format($r['expected'], 2), '');
        SecurityAlert::raise('shift_close_site', 'الوردية ' . $r['no'] . ' اتقفلت من الموقع', ['المفروض في الدرج' => round($r['expected'], 2), 'اللي اتعدّ' => round($r['counted'], 2), 'بواسطة' => $by], round($r['counted'] - $r['expected'], 2), (string) $r['no'], 'warning');
        return ['ok' => true, 'number' => (string) $r['no'], 'total' => round($r['expected'], 2), 'message' => 'اتقفلت الوردية ' . $r['no'] . ' (المفروض في الدرج ' . round($r['expected'], 2) . ').'];
    }

    /**
     * تسوية رصيد لحظية أو حذف صنف من الموبايل (المالك/المعتمد بس). الأمان من التضارب:
     * - التسوية بتتحسب بالفرق عن الرصيد اللي المالك شافه (seen) وتتطبق على الرصيد الحالي، فأي بيع/شراء/طلب موقع حصل في الأثناء ما بيضيعش
     * - بتتسجل محضر تسوية JRD (زيادة/عجز بالتكلفة) فبتدخل في التقرير الشامل، وحركة مخزن بالمرجع
     * - الحذف مرفوض لو الرصيد مش صفر (سوّي الأول)، وبيكون حذف ناعم (الفواتير القديمة بتفضل)
     */
    private static function adjustApply(int $id, array $p, array $o): array
    {
        $by = 'الموقع: ' . mb_substr((string) ($o['created_by'] ?? 'المالك'), 0, 40);
        session(['pos_user' => ['id' => 0, 'full_name' => $by, 'role' => 'system_admin', 'permissions' => ['*']]]);
        try {
            $res = DB::transaction(function () use ($p, $by) {
                $item = Item::lockForUpdate()->find((int) ($p['item'] ?? 0));
                if (!$item) return ['ok' => false, 'message' => 'الصنف غير موجود في الفرع (اتحذف أو الرقم اتغير).'];
                $cur = round((float) $item->qty, 3);
                if (($p['action'] ?? '') === 'delete') {
                    if (abs($cur) > 0.0005) return ['ok' => false, 'message' => "رصيد الصنف دلوقتي {$cur} مش صفر، سوّي الرصيد لصفر الأول وبعدين احذفه."];
                    $item->delete();
                    SecurityAlert::raise('item_deleted', 'حذف صنف من الموقع: ' . $item->name, ['بواسطة' => $by], null, (string) $item->barcode, 'warning');
                    return ['ok' => true, 'number' => '', 'total' => 0, 'message' => 'اتحذف الصنف.'];
                }
                $target = round((float) ($p['qty'] ?? 0), 3); $seen = round((float) ($p['seen'] ?? $cur), 3);
                if ($target < 0 || $target > 10000000) return ['ok' => false, 'message' => 'الرصيد لازم يكون من صفر لحد 10 مليون.'];
                $diff = round($target - $seen, 3); // الفرق عن اللي شافه، يتطبق على الرصيد الحالي
                if (abs($diff) < 0.0005) return ['ok' => true, 'number' => '', 'total' => 0, 'message' => 'الرصيد زي ما هو.', 'qty' => $cur];
                app(\App\Http\Controllers\Inventory\InventorySubController::class)->ensureAdjustmentsTableSchema();
                $doc = 'JRD-' . (100 + Sequence::next('stock_adjustment'));
                $cost = round((float) ($item->avg_cost ?: $item->last_buy_price), 3);
                Stock::move($item, $diff, 'تسوية رصيد من الموقع (' . ($diff > 0 ? 'زيادة' : 'عجز') . ')', $doc, 'الموقع', $cost, $by);
                $new = round($cur + $diff, 3); $k = $diff > 0 ? 's' : 'd';
                StockAdjustment::create(['doc_code' => $doc, 'adjustment_date' => now()->toDateString(), 'registered_time_label' => now()->format('Y/m/d h:iA'), 'mode' => 'تسوية',
                    'statement' => 'تسوية رصيد من الموقع: ' . $item->name, 'items_count' => 1, 'net_value' => round($diff * $cost, 3),
                    'surplus_qty' => $diff > 0 ? $diff : 0, 'surplus_cost' => $diff > 0 ? round($diff * $cost, 3) : 0, 'surplus_sale' => $diff > 0 ? round($diff * (float) $item->retail_price, 3) : 0,
                    'deficit_qty' => $diff < 0 ? $diff : 0, 'deficit_cost' => $diff < 0 ? round($diff * $cost, 3) : 0, 'deficit_sale' => $diff < 0 ? round($diff * (float) $item->retail_price, 3) : 0,
                    'shift' => now()->hour < 16 ? 'الوردية الصباحية' : 'الوردية المسائية', 'user_name' => $by, 'is_synced' => false,
                    'rows' => [['productId' => (string) $item->id, 'categoryName' => 'عام', 'name' => $item->name, 'unit' => $item->unit ?: '', 'barcode' => $item->barcode ?? '', 'oldBalance' => $cur, 'newBalance' => $new,
                        'qtyDiff' => $diff, 'valueDiff' => round($diff * $cost, 3), 'statusLabel' => $diff > 0 ? 'زيادة' : 'عجز', 'notes' => 'تسوية من الموقع (شاف ' . $seen . ' وكتب ' . $target . ')', 'buyPriceAtAdj' => $cost,
                        'currentBuyPrice' => (float) $item->last_buy_price, 'retailPrice' => (float) $item->retail_price]]]);
                SecurityAlert::raise('stock_adjust_site', 'تسوية رصيد من الموقع: ' . $item->name, ['كان' => $cur, 'بقى' => $new, 'بواسطة' => $by], abs($diff * $cost), $doc, 'warning');
                $moved = round($cur - $seen, 3);
                return ['ok' => true, 'number' => $doc, 'total' => 0, 'qty' => $new, 'message' => $moved ? "اتسوّى الرصيد (كان فيه حركة " . ($moved > 0 ? '+' : '') . "{$moved} بعد ما فتحت الصنف وأتحسبت)" : 'اتسوّى الرصيد.'];
            });
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'message' => 'تعذر التسجيل في الفرع.'];
        } finally {
            session()->forget('pos_user');
        }
        DB::table('remote_orders')->insertOrIgnore(['remote_id' => $id, 'kind' => 'adjust', 'status' => $res['ok'] ? 'done' : 'failed', 'result' => json_encode($res, JSON_UNESCAPED_UNICODE), 'created_by' => mb_substr((string) ($o['created_by'] ?? ''), 0, 60), 'created_at' => now(), 'updated_at' => now()]);
        return ['id' => $id, 'status' => $res['ok'] ? 'done' : 'failed', 'result' => $res];
    }

    /** فاتورة مشتريات من الموقع: بنفس كود شاشة المشتريات (المخزن + متوسط التكلفة + حساب المورد)، والدفع من درج الفرع */
    private static function purchase(array $p, array $o): array
    {
        $sup = \App\Models\Supplier::find((int) ($p['supplier'] ?? 0));
        if (!$sup) return [['ok' => false, 'message' => 'المورد غير موجود في الفرع.'], null];
        $cats = DB::table('categories')->pluck('name', 'id');
        $rows = [];
        foreach ((array) ($p['lines'] ?? []) as $l) {
            $qty = round((float) ($l['qty'] ?? 0), 3);
            if ($qty <= 0) continue;
            $item = self::item($l);
            if (!$item) return [['ok' => false, 'message' => 'صنف غير موجود في الفرع: ' . ($l['name'] ?? '')], null];
            $sell = (float) ($l['sell'] ?? 0) > 0 ? round((float) $l['sell'], 2) : (float) $item->retail_price;
            $rows[] = ['product' => ['id' => $item->id, 'name' => $item->name, 'category' => $cats[$item->category_id] ?? 'عام', 'barcode' => (string) $item->barcode, 'unit' => $item->unit ?: 'قطعة',
                'quantityType' => in_array($item->unit, ['كيلو', 'لتر']) ? 'weight' : 'piece', 'description' => ''], 'quantity' => $qty, 'cost' => round((float) ($l['cost'] ?? 0), 4), 'discount' => 0, 'sell' => $sell, 'originalSell' => (float) $item->retail_price];
        }
        if (!$rows) return [['ok' => false, 'message' => 'الفاتورة فاضية.'], null];
        $sub = array_sum(array_map(fn ($r) => $r['quantity'] * $r['cost'], $rows));
        $disc = min(max(0, (float) ($p['discount'] ?? 0)), $sub);
        $total = round($sub - $disc, 2);
        $credit = (($p['payment'] ?? 'credit') === 'credit') && !$sup->is_system;
        [$code, $out] = self::call('/api/purchases/save', [
            'paperNumber' => (($p['paper'] ?? '') !== '') ? (string) $p['paper'] : null, 'date' => now()->toDateString(), 'supplierId' => (string) $sup->id, 'supplier' => $sup->company ?: $sup->contact,
            'paymentType' => $credit ? 'credit' : 'cash', 'paymentMethod' => 'cash', 'source' => 'drawer', 'invoiceDiscount' => round($disc, 2), 'invoiceExtra' => 0,
            'paid' => $credit ? min($total, max(0, (float) ($p['paid'] ?? 0))) : $total, 'items' => $rows,
        ], fn ($r) => app(\App\Http\Controllers\Purchases\PurchaseController::class)->saveInvoice($r));
        if ($code >= 300 || ($out['status'] ?? '') !== 'success') return [['ok' => false, 'message' => $out['message'] ?? 'الفرع رفض فاتورة الشراء.'], null];
        $inv = $out['invoice'] ?? [];
        return [['ok' => true, 'number' => (string) ($inv['code'] ?? ''), 'total' => (float) ($inv['total'] ?? $total)], null];
    }

    /** المرتجع على فاتورة: سطور الفاتورة نفسها بالكميات */
    private static function saleReturn(array $p, array $o): array
    {
        $lines = collect((array) ($p['lines'] ?? []))->filter(fn ($l) => (float) ($l['qty'] ?? 0) > 0)->map(fn ($l) => ['id' => (int) $l['line'], 'quantity' => round((float) $l['qty'], 3)])->values()->all();
        if (!$lines) return [['ok' => false, 'message' => 'اختار الأصناف المرتجعة.'], null];
        [$code, $out] = self::call('/api/returns/partial/save', ['invoiceNumber' => (string) ($p['invoice'] ?? ''), 'returnId' => 'new', 'notes' => self::note($o['created_by'] ?? null, $o['approved_by'] ?? null, $p['notes'] ?? null, 300), 'items' => $lines],
            fn ($r) => app(SalesReturnController::class)->savePartialReturn($r));
        if ($code >= 300 || ($out['status'] ?? '') !== 'success' || empty($out['returnId'])) return [['ok' => false, 'message' => $out['message'] ?? 'الفرع رفض المرتجع.'], null];
        $ret = DB::table('sales_returns')->where('return_number', $out['returnId'])->first(['total', 'sales_invoice_id']);
        return [['ok' => true, 'number' => (string) $out['returnId'], 'invoice' => (string) $p['invoice'], 'total' => (float) ($ret->total ?? 0)], $ret->sales_invoice_id ?? null];
    }
}
