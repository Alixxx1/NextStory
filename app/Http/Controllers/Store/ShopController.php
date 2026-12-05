<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Support\Beacon;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** صفحات المتجر الإلكتروني للعميل: الرئيسية/القسم/البحث/الصنف/السلة/الطلب. الأسعار والإتاحة بتتحسب على السيرفر دايماً */
class ShopController extends Controller
{
    private function cards($q, int $limit = 48)
    {
        $set = WebShop::settings(WebShop::current());
        return $q->limit($limit)->get()->map(fn ($r) => WebShop::card($r, $set));
    }

    private const SORTS = ['new' => 'الأحدث', 'offers' => 'الخصومات الأول', 'low' => 'السعر: الأقل', 'high' => 'السعر: الأعلى', 'name' => 'الاسم'];
    private const PRICE = 'COALESCE(i.online_price, i.retail_price)';
    private const OFFER = 'i.online_price IS NOT NULL AND i.online_price < i.retail_price';

    public function home()
    {
        $shop = WebShop::current();
        $cats = WebShop::categories($shop);
        $rows = fn ($cat) => $this->cards(WebShop::items($shop)->where(DB::raw(WebShop::CAT), $cat)->orderByDesc('i.qty'), 5);
        return view('store.home', ['cats' => $cats,
            'offers' => $this->cards(WebShop::items($shop)->whereRaw(self::OFFER)->orderByRaw('(i.retail_price - i.online_price) / i.retail_price DESC'), 10),
            'featured' => $this->cards(WebShop::items($shop)->where('w.featured', true)->orderBy('i.name'), 6),
            'latest' => $this->cards(WebShop::items($shop)->orderByDesc('i.updated_at'), 10),
            'sections' => $cats->take(3)->map(fn ($c) => ['name' => $c->name, 'items' => $rows($c->name)])]);
    }

    /** الرئيسية وانت نازل: كل دفعة قسمين من الباقيين + "ممكن يعجبك" أو "لو عجبك X" (مشابه)، وفي الآخر الأقسام؛ 6 دفعات بالكتير */
    public function homeMore(Request $r)
    {
        $shop = WebShop::current(); $p = max(1, min(6, $r->integer('page', 1)));
        $cats = WebShop::categories($shop); $rest = $cats->slice(3)->values();
        $last = min(6, max(3, (int) ceil($rest->count() / 2)));
        $base = fn () => WebShop::items($shop)->where('i.qty', '>', 0);
        $blocks = $rest->slice(($p - 1) * 2, 2)->map(fn ($c) => ['title' => $c->name, 'link' => '/c/' . rawurlencode($c->name),
            'items' => $this->cards(WebShop::items($shop)->where(DB::raw(WebShop::CAT), $c->name)->orderByDesc('i.qty'), 10)])->values();
        if ($p % 2) $blocks->push(['title' => 'ممكن يعجبك', 'link' => '/products', 'items' => $this->cards($base()->whereNotNull('w.image')->inRandomOrder(), 10)]);
        elseif ($seed = $this->cards($base()->whereNotNull('w.image')->inRandomOrder(), 1)->first()) {
            $words = array_filter(explode(' ', WebShop::norm($seed['name'])), fn ($w) => mb_strlen($w) > 2);
            $like = $this->cards($base()->where(DB::raw(WebShop::CAT), $seed['category'])->where('i.local_id', '!=', $seed['id'])->inRandomOrder(), 40)
                ->sortByDesc(fn ($c) => count(array_intersect($words, explode(' ', WebShop::norm($c['name'])))))->take(9)->values();
            $blocks->push(['title' => 'لو عجبك ' . $seed['name'], 'link' => '/p/' . $seed['id'], 'items' => $like->prepend($seed)]);
        }
        $html = view('store._home_more', ['blocks' => $blocks->filter(fn ($b) => $b['items']->count()), 'cats' => $p === $last ? $cats : null])->render();
        return response($html)->header('X-Next', $p < $last ? (string) ($p + 1) : '');
    }

    /** اقتراحات وانت بتكتب: لحد 3 أقسام و8 أصناف */
    public function suggest(Request $r)
    {
        $shop = WebShop::current();
        $q = trim(mb_substr((string) $r->query('q', ''), 0, 60));
        if ($q === '') return response()->json(['cats' => [], 'items' => []]);
        $n = WebShop::norm($q);
        $cats = WebShop::categories($shop)->pluck('name')->filter(fn ($c) => str_contains(WebShop::norm((string) $c), $n))->take(3)->values();
        $items = $this->cards(WebShop::search(WebShop::items($shop), $q, true)->orderByDesc('i.qty'), 8);
        return response()->json(['cats' => $cats, 'items' => $items, 'similar' => $this->similar($shop, $items, $cats, 6)]);
    }

    /** فهرس البحث على التليفون: أسماء الأصناف المنشورة (لحد 6000) فالاقتراحات بتطلع مع كل حرف من غير ما تستنى السيرفر */
    public function searchIndex()
    {
        $shop = WebShop::current(); $set = WebShop::settings($shop);
        $items = WebShop::items($shop)->orderByDesc('i.qty')->limit(6000)->get()->map(fn ($r) => ['n' => WebShop::norm((string) $r->name), 'cat' => $r->category]
            + array_intersect_key($c = WebShop::card($r, $set), array_flip(['id', 'name', 'unit', 'weight', 'price', 'old', 'image'])) + ['ok' => $c['available']]);
        return response()->json(['items' => $items])->header('Cache-Control', 'private, max-age=300');
    }

    /** منتجات مشابهة: من أقسام اللي اتلقى (أو القسم المطابق) ومش منهم */
    private function similar(object $shop, $found, $cats, int $n)
    {
        $c = $found->pluck('category')->filter()->countBy()->sortDesc()->keys()->merge($cats)->unique()->take(3);
        return $c->isEmpty() ? collect() : $this->cards(WebShop::items($shop)->whereIn(DB::raw(WebShop::CAT), $c->all())
            ->whereNotIn('i.local_id', $found->pluck('id')->all())->where('i.qty', '>', 0)->inRandomOrder(), $n);
    }

    public function list(Request $r, ?string $category = null)
    {
        $shop = WebShop::current();
        $q = trim(mb_substr((string) $r->query('q', ''), 0, 60));
        $offers = $r->routeIs('store.offers');
        $sort = array_key_exists($s = (string) $r->query('sort'), self::SORTS) ? $s : ($offers ? 'offers' : 'new');
        $page = max(1, min(200, (int) $r->query('page', 1)));
        $base = WebShop::items($shop)->when($category !== null, fn ($x) => $x->where(DB::raw(WebShop::CAT), $category))->when($offers, fn ($x) => $x->whereRaw(self::OFFER))
            ->when($q !== '', fn ($x) => WebShop::search($x, $q, !$r->filled('sort')));
        $total = (clone $base)->count();
        $base = match ($sort) {
            'offers' => $base->orderByRaw('CASE WHEN ' . self::OFFER . ' THEN (i.retail_price - i.online_price) / i.retail_price ELSE 0 END DESC'),
            'low' => $base->orderByRaw(self::PRICE . ' ASC'), 'high' => $base->orderByRaw(self::PRICE . ' DESC'),
            'name' => $base->orderBy('i.name'), default => $base->orderByDesc('i.updated_at'),
        };
        $items = $this->cards($base->orderBy('i.local_id')->offset(($page - 1) * 48), 48);
        // التحميل مع السكرول: الصفحة اللي بعدها كروت بس
        if ($r->boolean('part')) return response(view('store._cards', ['items' => $items])->render())->header('X-Next', $page < ceil($total / 48) ? (string) ($page + 1) : '');
        return view('store.list', ['title' => $category ?? ($offers ? 'العروض والخصومات' : ($q !== '' ? "نتايج البحث عن \"$q\"" : 'كل المنتجات')), 'q' => $q, 'category' => $category,
            'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / 48), 'sort' => $sort, 'sorts' => self::SORTS,
            'items' => $items, 'cats' => WebShop::categories($shop),
            'similar' => $q !== '' && $page === 1 && $total < 24 ? $this->similar($shop, $items, collect(), 12) : collect()]);
    }

    public function item(int $id)
    {
        $shop = WebShop::current();
        $row = WebShop::items($shop)->where('i.local_id', $id)->first() ?? abort(404);
        $it = WebShop::card($row, WebShop::settings($shop));
        // المشابه: من نفس القسم، واللي بيشارك الصنف في كلمات اسمه الأول (كمون مطحون ← كمون حصى)، والمتوفر قبل الخلصان
        $words = array_filter(explode(' ', WebShop::norm($it['name'])), fn ($w) => mb_strlen($w) > 2);
        $more = $it['category'] ? $this->cards(WebShop::items($shop)->where(DB::raw(WebShop::CAT), $it['category'])->where('i.local_id', '!=', $id)->inRandomOrder(), 60)
            ->sortByDesc(fn ($c) => count(array_intersect($words, explode(' ', WebShop::norm($c['name'])))) * 10 + ($c['available'] ? 1 : 0))->take(8)->values() : collect();
        return view('store.item', ['it' => $it, 'more' => $more]);
    }

    public function cart()
    {
        $shop = WebShop::current();
        return view('store.cart', ['dl' => WebShop::delivery(WebShop::settings($shop)), 'zones' => WebShop::zones($shop, null, true), 'pays' => WebShop::payMethods(WebShop::settings($shop))]);
    }

    /** أسعار السلة الحالية (السلة على تليفون العميل، والسعر من هنا دايماً) */
    public function prices(Request $r)
    {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $r->query('ids', '')))), 0, 100);
        return response()->json(['items' => $ids ? $this->cards(WebShop::items(WebShop::current())->whereIn('i.local_id', $ids), 100)->keyBy('id') : (object) []]);
    }

    public function checkout(Request $r)
    {
        $shop = WebShop::current();
        $set = WebShop::settings($shop);
        abort_if($r->filled('website'), 422, 'تعذر إرسال الطلب.'); // خانة مخفية: البوتات بس اللي بتملاها
        abort_unless($set['open'], 422, 'المتجر مش بيستقبل طلبات دلوقتي.');
        $d = $r->validate(['name' => 'required|string|min:2|max:80', 'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'], 'address' => 'required|string|min:5|max:250',
            'zone' => 'nullable|string|max:12', 'place' => 'nullable|string|max:60', 'pay' => 'nullable|string|max:10', 'payer' => ['nullable', 'regex:/^01[0125][0-9]{8}$/'], 'receipt' => 'nullable|string|max:4200000', 'note' => 'nullable|string|max:400', 'slot' => 'nullable|integer', 'items' => 'required|array|min:1|max:60', 'items.*.i' => 'required|integer', 'items.*.q' => 'required|numeric|min:0.05|max:1000'],
            ['phone.regex' => 'اكتب رقم موبايل صحيح (11 رقم يبدأ بـ 01).', 'payer.regex' => 'رقم اللي حوّلت منه لازم 11 رقم يبدأ بـ 01.', 'items.required' => 'السلة فاضية.']);
        abort_if(DB::table('web_orders')->where('phone', $d['phone'])->where('created_at', '>', now()->subDay())->count() >= 8, 429, 'طلبات كتير من نفس الرقم النهارده، كلّم المحل.');
        [$lines, $sub] = $this->lines($shop, $set, $d['items']);
        abort_if($sub < (float) $set['min_order'], 422, 'أقل طلب ' . (float) $set['min_order'] . ' جنيه.');
        $zones = collect(WebShop::zones($shop, $set, true));
        $zone = $zones->firstWhere('key', $d['zone'] ?? null);
        if ($zones->isNotEmpty() && !$zone) return response()->json(['message' => 'اختار منطقة التوصيل.', 'errors' => ['zone' => ['required']]], 422);
        if ($zone && $zone['places'] && !in_array($d['place'] ?? null, $zone['places'], true)) return response()->json(['message' => 'اختار المكان جوه ' . $zone['name'] . '.', 'errors' => ['place' => ['required']]], 422);
        $fee = round((float) ($zone['fee'] ?? 0), 2);
        $pays = WebShop::payMethods($set);
        $pay = $d['pay'] ?? array_key_first($pays);
        if (!isset($pays[$pay])) return response()->json(['message' => 'اختار طريقة الدفع.', 'errors' => ['pay' => ['required']]], 422);
        if ($pay !== 'cash' && empty($d['payer'])) return response()->json(['message' => 'اكتب الرقم اللي هتحوّل منه.', 'errors' => ['payer' => ['required']]], 422);
        $dl = WebShop::delivery($set); // برّه مواعيد التوصيل: العميل بيختار ساعة في اليوم الجاي
        if ($dl && !$dl['open'] && !isset($dl['slots'][$d['slot'] ?? -1])) return response()->json(['message' => "اختار الوقت اللي يناسبك {$dl['day']}.", 'errors' => ['slot' => ['required']]], 422);
        $when = $dl && !$dl['open'] ? "{$dl['day']} ({$dl['date']}) " . $dl['slots'][$d['slot']] : null;
        do { $code = Str::lower(Str::random(10)); } while (DB::table('web_orders')->where('code', $code)->exists());
        $receipt = $pay === 'cash' ? null : WebShop::saveReceipt((string) ($d['receipt'] ?? ''), $shop->store_uuid, $code);
        if ($pay !== 'cash' && !$receipt) return response()->json(['message' => 'ارفع صورة وصل التحويل.', 'errors' => ['receipt' => ['required']]], 422);
        DB::table('web_orders')->insert(['store_uuid' => $shop->store_uuid, 'code' => $code, 'name' => trim($d['name']), 'phone' => $d['phone'], 'address' => trim($d['address']),
            'zone' => $zone ? $zone['name'] . ($zone['places'] ? ' - ' . $d['place'] : '') : null, 'note' => trim((string) ($d['note'] ?? '')) ?: null, 'deliver_at' => $when, 'items' => json_encode($lines, JSON_UNESCAPED_UNICODE), 'subtotal' => round($sub, 2),
            'delivery' => $fee, 'total' => round($sub + $fee, 2), 'status' => 'new', 'pay_method' => $pay, 'pay_status' => $receipt ? 'pending' : 'none', 'pay_info' => $receipt ? json_encode(['payer' => $d['payer']]) : null, 'receipt' => $receipt, 'ip' => $r->ip(), 'created_at' => now(), 'updated_at' => now()]);
        Beacon::bump($shop->store_uuid);
        return response()->json(['code' => $code, 'url' => '/o/' . $code]);
    }

    /** أسعار وإتاحة السلة من السيرفر (الطلب أو الزيادة عليه) */
    private function lines(object $shop, array $set, array $items): array
    {
        $rows = WebShop::items($shop)->whereIn('i.local_id', collect($items)->pluck('i')->unique())->get()->keyBy('id');
        $lines = []; $sub = 0;
        foreach (collect($items)->groupBy('i') as $id => $g) {
            $row = $rows[$id] ?? null;
            $c = $row ? WebShop::card($row, $set) : null;
            if (!$c || !$c['available']) abort(response()->json(['message' => ($c['name'] ?? 'صنف') . ' مش متاح دلوقتي، شيله من السلة.', 'drop' => (int) $id], 422));
            $q = round((float) $g->sum('q'), $c['weight'] ? 3 : 0);
            if ($q <= 0) continue;
            $lines[] = ['i' => (int) $id, 'name' => $c['name'], 'unit' => $c['unit'], 'q' => $q, 'price' => $c['price'], 'total' => round($q * $c['price'], 2)];
            $sub += round($q * $c['price'], 2);
        }
        abort_if(!$lines, 422, 'السلة فاضية.');
        return [$lines, $sub];
    }

    /** العميل بيزوّد على طلبه طول ما المحل لسه ما سجّلش الفاتورة (ما خرجش): الزيادة سطور في آخر الطلب متعلّمة، والفرع بيطبعها وينبّه */
    public function add(Request $r, string $code)
    {
        $shop = WebShop::current();
        $o = DB::table('web_orders')->where('store_uuid', $shop->store_uuid)->where('code', $code)->first() ?? abort(404);
        abort_unless(WebShop::editable($o), 422, 'الطلب خرج خلاص ومش هينفع يتعدل، اعمل طلب جديد.');
        $d = $r->validate(['items' => 'required|array|min:1|max:60', 'items.*.i' => 'required|integer', 'items.*.q' => 'required|numeric|min:0.05|max:1000']);
        [$lines] = $this->lines($shop, WebShop::settings($shop), $d['items']);
        $c = Str::lower(Str::random(6));
        $all = array_merge(json_decode($o->items, true) ?: [], array_map(fn ($l) => $l + ['c' => $c], $lines));
        $sub = round(array_sum(array_column($all, 'total')), 2);
        DB::table('web_orders')->where('id', $o->id)->update(['items' => json_encode($all, JSON_UNESCAPED_UNICODE), 'subtotal' => $sub, 'total' => round($sub + (float) $o->delivery, 2), 'edited_at' => now(), 'updated_at' => now()]);
        Beacon::bump($shop->store_uuid);
        return response()->json(['url' => '/o/' . $o->code]);
    }

    /** تواصل مع الدعم: واتساب/اتصال، ومشكلة في طلب بتوصل للمحل على الطلب نفسه */
    public function support()
    {
        return view('store.support');
    }

    public function supportSend(Request $r)
    {
        $shop = WebShop::current();
        abort_if($r->filled('website'), 422, 'تعذر الإرسال.');
        $d = $r->validate(['order' => 'required|string|max:20', 'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'], 'message' => 'required|string|min:3|max:600'],
            ['phone.regex' => 'اكتب نفس رقم الموبايل اللي طلبت بيه.', 'message.min' => 'اكتب المشكلة.']);
        $n = trim($d['order']);
        $o = DB::table('web_orders')->where('store_uuid', $shop->store_uuid)->where('phone', $d['phone'])->where(fn ($q) => $q->where('branch_no', $n)->orWhere('code', strtolower($n)))->first();
        abort_unless($o, 422, 'مش لاقيين طلب بالرقم ده على الموبايل ده.');
        $m = json_decode((string) ($o->messages ?? ''), true) ?: [];
        abort_if(collect($m)->where('from', 'c')->filter(fn ($x) => $x['at'] >= now()->subDay()->format('Y-m-d H:i'))->count() >= 5, 429, 'بعت رسايل كتير، المحل هيرد عليك.');
        $m[] = ['t' => trim($d['message']), 'at' => now()->format('Y-m-d H:i'), 'from' => 'c'];
        DB::table('web_orders')->where('id', $o->id)->update(['messages' => json_encode(array_slice($m, -30), JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        Beacon::bump($shop->store_uuid);
        return response()->json(['message' => 'رسالتك وصلت للمحل، هيرد عليك في صفحة طلبك أو على الموبايل.', 'url' => '/o/' . $o->code]);
    }

    public function order(string $code)
    {
        $o = DB::table('web_orders')->where('store_uuid', WebShop::current()->store_uuid)->where('code', $code)->first() ?? abort(404);
        $o->items = json_decode($o->items, true) ?: [];
        return view('store.order', ['o' => $o]);
    }

    /** طلباتي السابقة: الأكواد محفوظة على جهاز العميل (مفيش حسابات)، والحالة والأصناف من هنا */
    public function orders()
    {
        return view('store.orders');
    }

    public function ordersLookup(Request $r)
    {
        $d = $r->validate(['codes' => 'required|array|max:30', 'codes.*' => ['string', 'regex:/^[a-z0-9]{10}$/']]);
        return response()->json(['orders' => DB::table('web_orders')->where('store_uuid', WebShop::current()->store_uuid)->whereIn('code', $d['codes'])->orderByDesc('id')->get()
            ->map(fn ($o) => ['code' => $o->code, 'no' => WebShop::number($o), 'at' => (string) $o->created_at, 'status' => $o->status, 'label' => WebShop::STATUS[$o->status] ?? $o->status,
                'total' => (float) $o->total, 'items' => array_map(fn ($l) => ['i' => (int) $l['i'], 'q' => (float) $l['q'], 'name' => $l['name']], json_decode($o->items, true) ?: [])])]);
    }

    /** لجوجل: كل الصفحات مسموحة ما عدا السلة والطلبات، والمعاينة مقفولة */
    public function robots()
    {
        $shop = WebShop::current();
        $body = request()->attributes->get('web_live') ? "User-agent: *\nAllow: /\nDisallow: /cart\nDisallow: /o/\nDisallow: /orders\nDisallow: /suggest\n\nSitemap: " . WebShop::url($shop, '/sitemap.xml') . "\n" : "User-agent: *\nDisallow: /\n";
        return response($body)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** خريطة الموقع: الرئيسية والعروض والأقسام وكل الأصناف المنشورة (لحد 20 ألف) */
    public function sitemap()
    {
        $shop = WebShop::current();
        abort_unless(request()->attributes->get('web_live'), 404);
        $u = fn ($p) => htmlspecialchars(WebShop::url($shop, $p), ENT_XML1);
        $x = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (['/', '/offers', '/products'] as $p) $x .= "<url><loc>{$u($p)}</loc></url>";
        foreach (WebShop::categories($shop) as $c) $x .= '<url><loc>' . $u('/c/' . rawurlencode($c->name)) . '</loc></url>';
        foreach (WebShop::items($shop)->limit(20000)->pluck('id') as $id) $x .= "<url><loc>{$u('/p/' . $id)}</loc></url>";
        return response($x . '</urlset>')->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** تسطيب المتجر على الموبايل كأنه أبلكيشن (إضافة للشاشة الرئيسية) بأيقونة المحل */
    public function manifest()
    {
        $shop = WebShop::current();
        $icon = \App\Support\WebBrand::url($shop, 'icon');
        return response()->json(array_filter(['name' => $shop->name, 'short_name' => Str::limit($shop->name, 24, ''), 'lang' => 'ar', 'dir' => 'rtl', 'start_url' => '/', 'scope' => '/', 'display' => 'standalone',
            'background_color' => '#ffffff', 'theme_color' => WebShop::color(WebShop::settings($shop)),
            'icons' => $icon ? [['src' => $icon, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'], ['src' => $icon, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']] : null]),
            200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function notFound()
    {
        abort(404);
    }
}
