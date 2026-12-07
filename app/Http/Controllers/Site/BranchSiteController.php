<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Controllers\POS\RemotePrintController;
use App\Support\CloudSync;
use App\Support\PosAuth;
use App\Support\RemoteOrders;
use App\Support\SecurityAlert;
use App\Support\SiteOrders;
use App\Support\WhatsApp;
use App\Support\SystemSettings;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * برنامج الفرع ← "الموقع": طلبات المتجر الإلكتروني (فتح/تعديل/رسالة للعميل/تأكيد/فاتورة وطباعة) وبيانات الموقع ومناطق التوصيل والدفع.
 * الطلبات نسخة محلية (site_orders) بتتعدل هنا وتتبعت للموقع، والإعدادات بتتقري وتتحفظ على سيرفر المالك مباشرة.
 */
class BranchSiteController extends Controller
{
    private const TABS = ['new' => ['new', 'seen'], 'open' => ['ready', 'out'], 'done' => ['done'], 'cancelled' => ['cancelled']];

    public function page()
    {
        return view('site.branch', ['linked' => (bool) CloudSync::enabled(), 'shop' => SystemSettings::get('shop_name', '')]);
    }

    public function orders(Request $r)
    {
        $tab = self::TABS[$r->query('tab')] ?? null;
        $counts = DB::table('site_orders')->groupBy('status')->pluck(DB::raw('count(*)'), 'status');
        $today = DB::table('site_orders')->whereDate('placed_at', now()->toDateString())->where('status', '!=', 'cancelled');
        return response()->json(['stats' => ['today' => (clone $today)->count(), 'today_total' => (float) (clone $today)->sum('total'), 'new' => (int) ($counts['new'] ?? 0) + (int) ($counts['seen'] ?? 0),
            'ready' => (int) ($counts['ready'] ?? 0), 'out' => (int) ($counts['out'] ?? 0)], 'counts' => collect(self::TABS)->map(fn ($s) => $s === ['done'] || $s === ['cancelled'] ? null : (int) collect($s)->sum(fn ($x) => $counts[$x] ?? 0)),
            'orders' => DB::table('site_orders')->when($tab, fn ($q) => $q->whereIn('status', $tab))->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', '%' . $r->q . '%')->orWhere('order_no', $r->q)->orWhere('name', 'like', '%' . $r->q . '%')->orWhere('phone', 'like', '%' . $r->q . '%')))
                ->orderByDesc('placed_at')->limit(200)->get()->map(fn ($o) => ['id' => $o->id, 'code' => $o->code, 'no' => $o->order_no ?: $o->code, 'edit' => (bool) $o->cust_edit_at, 'name' => $o->name, 'phone' => $o->phone, 'zone' => $o->zone, 'total' => (float) $o->total,
                    'status' => $o->status, 'status_label' => WebShop::STATUS[$o->status] ?? $o->status, 'pay' => WebShop::PAY[$o->pay_method] ?? '', 'pay_status' => $o->pay_status, 'invoice_no' => $o->invoice_no,
                    'unseen' => !$o->seen_at, 'dirty' => (bool) $o->dirty, 'at' => $o->placed_at])]);
    }

    private function find(int $id): object
    {
        return DB::table('site_orders')->find($id) ?? abort(404, 'الطلب مش موجود');
    }

    /** الطلب بأصنافه ورصيد كل صنف في الفرع دلوقتي (اللي خلص بيبان)، وأول فتحة ← "المحل شاف الطلب" للعميل */
    public function show(int $id)
    {
        $o = $this->find($id);
        if (!$o->seen_at) {
            DB::table('site_orders')->where('id', $id)->update(['seen_at' => now()] + ($o->status === 'new' ? ['status' => 'seen'] : []));
            $o->status === 'new' && SiteOrders::push(DB::table('site_orders')->find($id));
            $o = $this->find($id);
        }
        $lines = json_decode($o->items, true) ?: [];
        $stock = DB::table('items')->whereIn('id', array_column($lines, 'i'))->pluck('qty', 'id');
        $pay = json_decode((string) $o->pay_info, true) ?: [];
        return response()->json(['order' => ['id' => $o->id, 'code' => $o->code, 'no' => $o->order_no ?: $o->code, 'cust_edit_at' => $o->cust_edit_at, 'name' => $o->name, 'phone' => $o->phone, 'address' => $o->address, 'zone' => $o->zone, 'note' => $o->note,
            'items' => array_map(fn ($l) => $l + ['stock' => isset($stock[$l['i']]) ? (float) $stock[$l['i']] : null], $lines), 'original' => json_decode((string) $o->original, true) ?: [],
            'subtotal' => (float) $o->subtotal, 'delivery' => (float) $o->delivery, 'total' => (float) $o->total, 'status' => $o->status, 'status_label' => WebShop::STATUS[$o->status] ?? $o->status,
            'pay_method' => $o->pay_method, 'pay' => WebShop::PAY[$o->pay_method] ?? '', 'pay_status' => $o->pay_status, 'pay_info' => $pay['info'] ?? null, 'receipt' => !empty($pay['receipt']),
            'status_note' => $o->status_note, 'messages' => json_decode((string) $o->messages, true) ?: [], 'invoice_no' => $o->invoice_no, 'dirty' => (bool) $o->dirty, 'at' => $o->placed_at],
            'shop' => SystemSettings::get('shop_name', '')]);
    }

    /** تعديل الطلب (الأصناف قبل الفاتورة بس) + الحالة + ملاحظة/رسالة للعميل + مراجعة التحويل ← الموقع على طول */
    public function update(Request $r, int $id)
    {
        $o = $this->find($id);
        $d = $r->validate(['items' => 'nullable|array|max:200', 'items.*.i' => 'required|integer', 'items.*.name' => 'required|string|max:200', 'items.*.unit' => 'nullable|string|max:20',
            'items.*.q' => 'required|numeric|min:0.001|max:100000', 'items.*.price' => 'required|numeric|min:0|max:1000000', 'status' => 'nullable|in:ready,out,done,cancelled',
            'note' => 'nullable|string|max:255', 'message' => 'nullable|string|max:1000', 'pay' => 'nullable|array', 'pay.do' => 'nullable|in:confirm,reject',
            'pay.amount' => 'nullable|numeric|min:0|max:1000000', 'pay.ref' => 'nullable|string|max:60', 'pay.sender' => 'nullable|string|max:80', 'pay.reason' => 'nullable|string|max:150'],
            ['items.*.q.min' => 'الكمية لازم تكون أكبر من صفر (لو الصنف خلص امسحه).']);
        abort_if(in_array($o->status, ['done', 'cancelled'], true) && (isset($d['items']) || isset($d['status'])), 422, 'الطلب ده اتقفل.');
        abort_if(isset($d['items']) && $o->invoice_id, 422, 'الفاتورة اتسجلت خلاص، التعديل بعد كده بالمرتجع.');
        abort_if(($d['status'] ?? '') === 'cancelled' && $o->invoice_id, 422, 'الطلب ليه فاتورة، الإلغاء بمرتجع الفاتورة.');
        abort_if(($d['status'] ?? '') === 'cancelled' && trim((string) ($d['note'] ?? '')) === '', 422, 'اكتب سبب الإلغاء (العميل هيشوفه).');
        abort_if(in_array($d['status'] ?? '', ['out', 'done'], true) && !$o->invoice_id, 422, 'سجّل الفاتورة الأول.');
        $set = ['updated_at' => now()];
        if (isset($d['items'])) {
            abort_if(!$d['items'], 422, 'الطلب فاضي، لو كله خلص الغي الطلب.');
            $items = array_map(fn ($l) => ['i' => (int) $l['i'], 'name' => $l['name'], 'unit' => $l['unit'] ?? 'قطعة', 'q' => round((float) $l['q'], 3), 'price' => round((float) $l['price'], 2), 'total' => round($l['q'] * $l['price'], 2)], $d['items']);
            $sub = round(array_sum(array_column($items, 'total')), 2);
            $set += ['items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'subtotal' => $sub, 'total' => round($sub + (float) $o->delivery, 2)];
        }
        if (isset($d['status'])) $set['status'] = $d['status'];
        if (!$o->seen_at && isset($d['status'])) $set['seen_at'] = now(); // استلام من القايمة من غير ما يتفتح
        if (array_key_exists('note', $d)) $set['status_note'] = $d['note'];
        DB::table('site_orders')->where('id', $id)->update($set);
        $res = SiteOrders::push(DB::table('site_orders')->find($id), array_filter(['message' => $d['message'] ?? null, 'pay' => $d['pay'] ?? null]));
        if (($d['status'] ?? '') === 'cancelled') {
            SecurityAlert::raise('site_order_cancel', 'إلغاء طلب من الموقع ' . $o->code, ['السبب' => $d['note']], (float) $o->total, $o->code, 'info');
            WhatsApp::siteCancel($o, (string) $d['note']);
        }
        abort_if(!$res['ok'] && empty($res['offline']), 422, $res['message'] ?? '');
        return response()->json(['ok' => true, 'message' => $res['ok'] ? 'اتحفظ واتبعت للموقع' : $res['message']] + $this->show($id)->getData(true));
    }

    /** تسجيل الفاتورة (خصم من المخزن بأسعار الموقع) ← "خرج مع الطيار" للعميل، ومرة واحدة بس */
    public function invoice(int $id)
    {
        $o = $this->find($id);
        abort_if($o->invoice_id, 422, 'الفاتورة اتسجلت قبل كده (' . $o->invoice_no . ').');
        [$res, $invoiceId] = SiteOrders::invoice($o);
        abort_unless($res['ok'], 422, $res['message'] ?? 'تعذر تسجيل الفاتورة.');
        $push = SiteOrders::push(DB::table('site_orders')->find($id));
        return response()->json(['ok' => true, 'message' => 'اتسجلت الفاتورة ' . $res['number'] . ($push['ok'] ? '' : ' · ' . $push['message']), 'receipt' => RemotePrintController::receipt((int) $invoiceId),
            'settings' => SystemSettings::all()] + $this->show($id)->getData(true));
    }

    /** طباعة: الفاتورة لو اتسجلت، وإلا ورقة تجهيز */
    public function print(int $id)
    {
        $o = $this->find($id);
        request()->boolean('receive') && SiteOrders::receive($id) && SiteOrders::push($this->find($id)); // "استلام وطباعة"
        $o = $this->find($id);
        return response()->json(['receipt' => $o->invoice_id ? RemotePrintController::receipt((int) $o->invoice_id) : SiteOrders::slip($o),
            'title' => $o->invoice_id ? 'طلب من الموقع' : 'طلب من الموقع - تجهيز', 'settings' => SystemSettings::all()] + (request()->boolean('receive') ? $this->show($id)->getData(true) : []));
    }

    public function receipt(int $id)
    {
        $o = $this->find($id);
        $r = SiteOrders::hq('get', '/receipt/' . $o->remote_id);
        abort_unless($r->successful(), 404, 'الصورة اتمسحت أو النت مقطوع');
        return response($r->body(), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    /** أصناف الفرع للإضافة (بديل لصنف خلص) */
    public function items(Request $r)
    {
        $q = trim((string) $r->query('q'));
        if ($q === '') return response()->json([]);
        return response()->json(DB::table('items')->whereNull('deleted_at')->where(fn ($w) => $w->where('name', 'like', '%' . $q . '%')->orWhere('barcode', $q))
            ->orderByRaw('name = ? desc, name like ? desc', [$q, $q . '%'])->limit(20)->get(['id', 'name', 'unit', 'qty', 'retail_price', 'online_price'])
            ->map(fn ($i) => ['i' => $i->id, 'name' => $i->name, 'unit' => $i->unit ?: 'قطعة', 'price' => (float) ($i->online_price ?: $i->retail_price), 'stock' => (float) $i->qty]));
    }

    /** سحب فوري من الموقع (زرار "تحديث") */
    public function refresh()
    {
        return response()->json(['ok' => CloudSync::quick()]);
    }

    public function settings()
    {
        $r = rescue(fn () => SiteOrders::hq('get', '/shop'), null, false);
        abort_unless($r && $r->successful(), 422, $r ? ($r->json('message') ?: 'الموقع رفض الطلب.') : 'مش قادر أوصل للموقع، اتأكد من النت.');
        return response()->json($r->json() + ['on_arrival' => SystemSettings::get('site_on_arrival', 'notify'), 'base' => rtrim((string) config('license.server'), '/')]);
    }

    /** التصنيفات وصورها واللوجو والبانرات: نفس إدارة موقع التاجر على سيرفر المالك */
    public function web(Request $r, string $op)
    {
        abort_unless(in_array($op, ['cats', 'cat-items', 'item-fix', 'cat-rename', 'cat-image', 'upload', 'products', 'products-link', 'products-update', 'products-cutout', 'products-ai', 'products-ai-choose'], true), 404);
        $get = $r->isMethod('get');
        $res = rescue(fn () => SiteOrders::hq($get ? 'get' : 'post', '/' . $op, ($get ? $r->query() : $r->except('file')) + ['by' => PosAuth::name()], $r->file('file')), null, false);
        abort_unless($res, 422, 'مش قادر أوصل للموقع، اتأكد من النت.');
        abort_unless($res->successful(), 422, collect($res->json('errors'))->flatten()->first() ?: ($res->json('message') ?: 'الموقع رفض الطلب.'));
        if ($op === 'item-fix' && $r->filled('category')) SiteOrders::unifyCats([[(int) $r->input('item'), (string) $r->input('category')]]); // إحنا الكاشير: القسم بيتغير هنا على طول
        return response()->json($res->json());
    }

    /** توحيد أقسام الكاشير على أقسام الموقع: كل صنف بياخد قسمه في الموقع (القسم بيتعمل لو مش موجود). auto = أول مرة بس */
    public function unify(Request $r)
    {
        $flag = 'site-cats-unified.json';
        if ($r->boolean('auto') && \Illuminate\Support\Facades\Storage::exists($flag)) return response()->json(['skipped' => true]);
        $res = rescue(fn () => SiteOrders::hq('get', '/cat-map', []), null, false);
        abort_unless($res && $res->successful(), 422, $res ? ($res->json('message') ?: 'الموقع رفض الطلب.') : 'مش قادر أوصل للموقع، اتأكد من النت.');
        [$moved, $made] = SiteOrders::unifyCats($res->json('map') ?? []);
        \Illuminate\Support\Facades\Storage::put($flag, json_encode(['at' => now()->toDateTimeString(), 'moved' => $moved, 'made' => $made, 'by' => PosAuth::name()]));
        if ($moved || $made) \App\Support\SecurityAlert::raise('item_edit_site', 'توحيد أقسام الكاشير مع الموقع', ['أصناف اتنقلت' => $moved, 'أقسام جديدة' => $made, 'بواسطة' => PosAuth::name()], null, null, 'info');
        return response()->json(['moved' => $moved, 'made' => $made, 'message' => $moved || $made ? "اتوحّدت الأقسام: {$moved} صنف اتنقل" . ($made ? " و{$made} قسم جديد اتعمل في الكاشير" : '') : 'أقسام الكاشير زي الموقع بالظبط']);
    }

    public function saveSettings(Request $r)
    {
        if ($r->has('on_arrival')) SystemSettings::putMany(['site_on_arrival' => $r->input('on_arrival') === 'print' ? 'print' : 'notify']);
        if (!$r->has('name')) return response()->json(['message' => 'اتحفظ']);
        $res = rescue(fn () => SiteOrders::hq('post', '/shop', $r->except(['on_arrival'])), null, false); // البانرات بتتبعت بس من صفحة الشكل
        abort_unless($res, 422, 'مش قادر أوصل للموقع، اتأكد من النت.');
        abort_unless($res->successful(), 422, collect($res->json('errors'))->flatten()->first() ?: ($res->json('message') ?: 'الموقع رفض الحفظ.'));
        return response()->json($res->json() + ['on_arrival' => SystemSettings::get('site_on_arrival', 'notify')]);
    }
}
