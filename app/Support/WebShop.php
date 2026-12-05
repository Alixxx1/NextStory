<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** المتجر الإلكتروني لكل فرع: المتجر الحالي، إعداداته، وكتالوجه من cloud_items (الأصناف المعروضة أونلاين بس) */
class WebShop
{
    public const RESERVED = ['www', 'api', 'admin', 'cloud', 'mail', 'app', 'hq', 'shop', 'store', 'static', 'cdn', 'ns', 'nextstore', 'download', 'panel', 'portal'];
    public const DEFAULTS = ['min_order' => 0, 'delivery_note' => '', 'sell_out' => false, 'auto_print' => false, 'open' => true, 'banners' => [], 'color' => '#119744', 'about' => '', 'seo_names' => '', 'email' => '', 'weight_step' => 0.05, 'zones' => [], 'hours_on' => false, 'hours_from' => '10:00', 'hours_to' => '23:00',
        'pay' => ['cash' => true, 'instapay' => ['on' => false, 'to' => '', 'name' => ''], 'wallet' => ['on' => false, 'to' => '', 'name' => '']]];
    public const PAY = ['cash' => 'الدفع عند الاستلام', 'instapay' => 'إنستا باي', 'wallet' => 'فودافون كاش'];
    public const PAY_STATUS = ['pending' => 'التحويل بيتراجع', 'confirmed' => 'التحويل اتأكد', 'rejected' => 'التحويل ما اتأكدش'];
    public const STATUS = ['new' => 'وصل للمحل', 'seen' => 'المحل شاف الطلب', 'ready' => 'بيتجهّز', 'out' => 'خرج مع الطيار', 'done' => 'اتسلّم', 'cancelled' => 'اتلغى'];

    /** متجر الفرع على سيرفر المالك: بيتعمل أول ما اشتراك الموقع يتفعّل بعنوان مؤقت shop<id>، والمالك يغيّره من لوحة المالك ← المتاجر الإلكترونية */
    public static function provision(object $hq): object
    {
        if (!$hq->store_uuid) DB::table('hq_stores')->where('id', $hq->id)->update(['store_uuid' => (string) \Illuminate\Support\Str::uuid(), 'sync_api_token' => $hq->sync_api_token ?: \Illuminate\Support\Str::random(60)]);
        $hq = DB::table('hq_stores')->find($hq->id);
        if ($s = DB::table('web_shops')->where('store_uuid', $hq->store_uuid)->first()) return $s;
        $slug = 'shop' . $hq->id;
        while (DB::table('web_shops')->where('slug', $slug)->exists()) $slug = 'shop' . $hq->id . '-' . random_int(10, 99);
        $id = DB::table('web_shops')->insertGetId(['store_uuid' => $hq->store_uuid, 'slug' => $slug, 'name' => mb_substr($hq->name ?: 'متجر', 0, 120), 'phone' => $hq->phone, 'whatsapp' => $hq->phone,
            'address' => $hq->address, 'settings' => '{}', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        return DB::table('web_shops')->find($id);
    }

    /** عنوان المتجر: حروف إنجليزي صغيرة وأرقام و- (3–40)، مش محجوز ومش متاخد */
    public static function slugError(string $slug, int $except = 0): ?string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,38}[a-z0-9]$/', $slug) || str_contains($slug, '--')) return 'العنوان حروف إنجليزي صغيرة وأرقام وشرطة (-) بس، من 3 لـ 40 حرف.';
        if (in_array($slug, self::RESERVED, true)) return 'العنوان ده محجوز للنظام، اختار غيره.';
        return DB::table('web_shops')->where('slug', $slug)->where('id', '!=', $except)->exists() ? 'العنوان ده متاخد لمتجر تاني.' : null;
    }

    /** قسم الصنف على الموقع: قسم الموقع لو متحدد (من المكتبة) وإلا قسم الفرع */
    public const CAT = "COALESCE(NULLIF(w.category, ''), i.category)";

    public static function current(): object
    {
        return request()->attributes->get('web_shop') ?? abort(404);
    }

    public static function settings(object $shop): array
    {
        return (json_decode((string) $shop->settings, true) ?: []) + self::DEFAULTS;
    }

    public const SET = ['about', 'seo_names', 'email', 'color', 'min_order', 'open', 'sell_out', 'auto_print', 'weight_step', 'delivery_note', 'hours_on', 'hours_from', 'hours_to'];
    public const RULES = [
        'name' => 'required|string|min:2|max:120', 'phone' => 'nullable|string|max:40', 'whatsapp' => 'nullable|string|max:40', 'address' => 'nullable|string|max:255',
        'about' => 'nullable|string|max:600', 'seo_names' => 'nullable|string|max:200', 'email' => 'nullable|email|max:120', 'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'min_order' => 'nullable|numeric|min:0|max:100000',
        'open' => 'boolean', 'sell_out' => 'boolean', 'auto_print' => 'boolean', 'weight_step' => 'required|in:0.05,0.1,0.25', 'delivery_note' => 'nullable|string|max:200',
        'hours_on' => 'boolean', 'hours_from' => 'nullable|date_format:H:i', 'hours_to' => 'nullable|date_format:H:i',
        'zones' => 'array|max:100', 'zones.*.key' => ['required', 'regex:/^[bw][0-9]{1,13}$/'], 'zones.*.name' => 'nullable|string|max:80', 'zones.*.fee' => 'nullable|numeric|min:0|max:10000',
        'zones.*.on' => 'boolean', 'zones.*.places' => 'array|max:60', 'zones.*.places.*' => 'nullable|string|max:60',
        'banners' => 'array|max:8', 'banners.*.image' => 'required|string|max:255', 'banners.*.title' => 'nullable|string|max:80', 'banners.*.text' => 'nullable|string|max:150', 'banners.*.link' => 'nullable|string|max:255',
        'pay.cash' => 'boolean', 'pay.instapay.on' => 'boolean', 'pay.instapay.to' => 'nullable|string|max:60', 'pay.instapay.name' => 'nullable|string|max:80',
        'pay.wallet.on' => 'boolean', 'pay.wallet.to' => ['nullable', 'regex:/^01[0125][0-9]{8}$/'], 'pay.wallet.name' => 'nullable|string|max:80',
    ];
    public const MSG = ['pay.wallet.to.regex' => 'رقم المحفظة لازم 11 رقم يبدأ بـ 01.', 'color.regex' => 'اختار لون صحيح.', 'email.email' => 'اكتب إيميل صحيح.'];

    /** بيانات المتجر للتعديل (موقع التاجر أو برنامج الفرع) */
    public static function adminData(object $s): array
    {
        $set = self::settings($s);
        $pic = fn ($p) => $p ? '/storage/' . ltrim($p, '/') : null;
        return ['shop' => ['id' => $s->id, 'name' => $s->name, 'phone' => $s->phone, 'whatsapp' => $s->whatsapp, 'address' => $s->address, 'logo' => $pic($s->logo), 'active' => (bool) $s->active],
            'set' => array_intersect_key($set, array_flip(self::SET)), 'pay' => (array) $set['pay'] + self::DEFAULTS['pay'], 'banners' => array_map(fn ($b) => $b + ['url' => $pic($b['image'] ?? null)], $set['banners']),
            'zones' => self::zones($s, $set), 'url' => self::url($s), 'preview' => self::url($s, '/?preview=' . self::previewKey($s->slug)), 'cats' => self::categories($s, true)->pluck('name')];
    }

    /** حفظ بيانات المتجر بعد التحقق (RULES): البانرات اللي اترفعت قبل كده بس، والمناطق تعديل على مناطق الفرع أو مناطق للموقع بس. بدون banners = البانرات زي ما هي */
    public static function saveSettings(object $s, array $d): void
    {
        $set = self::settings($s);
        $old = collect($set['banners'])->keyBy('image');
        $zones = collect($d['zones'] ?? [])->map(fn ($z) => ['key' => $z['key'], 'on' => (bool) ($z['on'] ?? true), 'fee' => isset($z['fee']) ? round((float) $z['fee'], 2) : null,
            'places' => collect($z['places'] ?? [])->map(fn ($p) => trim((string) $p))->filter()->unique()->values()->all()] + ($z['key'][0] === 'w' ? ['name' => trim((string) ($z['name'] ?? ''))] : []))
            ->reject(fn ($z) => $z['key'][0] === 'w' && $z['name'] === '')->values()->all();
        $banners = array_key_exists('banners', $d) ? collect($d['banners'] ?? [])->filter(fn ($b) => $old->has($b['image']))
            ->map(fn ($b) => ['image' => $b['image'], 'title' => $b['title'] ?? null, 'text' => $b['text'] ?? null, 'link' => str_starts_with((string) ($b['link'] ?? ''), '/') && !str_starts_with($b['link'], '//') ? $b['link'] : null])->values() : collect($set['banners']);
        $old->keys()->diff($banners->pluck('image'))->each(fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->delete($p));
        $new = array_intersect_key($d, array_flip(self::SET)) + ['open' => false, 'sell_out' => false, 'auto_print' => false];
        $new['min_order'] = (float) ($new['min_order'] ?? 0); $new['weight_step'] = (float) $new['weight_step'];
        DB::table('web_shops')->where('id', $s->id)->update(['name' => $d['name'], 'phone' => $d['phone'] ?? null, 'whatsapp' => $d['whatsapp'] ?? null, 'address' => $d['address'] ?? null,
            'settings' => json_encode(array_merge($set, $new, ['zones' => $zones, 'banners' => $banners->all(), 'pay' => isset($d['pay']) ? array_replace_recursive(self::DEFAULTS['pay'], $d['pay']) : $set['pay']]), JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    /** تأكيد/رفض التحويل: البيانات المهمة في الطلب والصورة بتتمسح */
    public static function payDecide(object $o, bool $ok, array $d, string $by): void
    {
        $info = ($ok ? ['amount' => round((float) $d['amount'], 2), 'ref' => $d['ref'] ?? null, 'sender' => $d['sender'] ?? null] : ['reason' => $d['reason']]) + ['by' => $by, 'at' => now()->format('Y-m-d H:i')] + array_filter(['payer' => json_decode((string) $o->pay_info, true)['payer'] ?? null]); // رقم العميل اللي حوّل منه بيفضل
        DB::table('web_orders')->where('id', $o->id)->update(['pay_status' => $ok ? 'confirmed' : 'rejected', 'pay_info' => json_encode($info, JSON_UNESCAPED_UNICODE), 'receipt' => null, 'updated_at' => now()]
            + ($ok ? [] : ['status_note' => 'التحويل ما اتأكدش: ' . $d['reason']]));
        if ($o->receipt) \Illuminate\Support\Facades\Storage::disk('local')->delete($o->receipt);
    }

    /** العميل يقدر يزوّد طول ما الطلب ما خرجش (الفاتورة لسه ما اتسجلتش) */
    public static function editable(object $o): bool
    {
        return in_array($o->status, ['new', 'seen', 'ready'], true);
    }

    /** رقم الطلب للعميل: رقم فاتورة الفرع (مكمّل لترقيم الكاشير) أول ما الفرع يستلمه */
    public static function number(object $o): string
    {
        return (string) ($o->branch_no ?: strtoupper($o->code));
    }

    /** مواعيد التوصيل: null لو مش متحددة، وإلا مفتوح دلوقتي ولا لأ، واليوم الجاي (النهارده قبل الفتح/بكرا) وساعاته اللي العميل يختار منها */
    public static function delivery(array $set, ?\Carbon\Carbon $now = null): ?array
    {
        if (empty($set['hours_on'])) return null;
        $m = fn ($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $now ??= now(); $n = $now->hour * 60 + $now->minute;
        $f = $m($set['hours_from'] ?: '10:00'); $t = $m($set['hours_to'] ?: '23:00'); $end = $t <= $f ? $t + 1440 : $t; // بعد نص الليل
        $open = $n >= $f && $n < $end || $n + 1440 < $end;
        $day = $n < $f ? $now->copy() : $now->copy()->addDay();
        $hm = fn ($x) => ($h = intdiv($x, 60) % 24) % 12 ?: 12;
        $lbl = fn ($x) => $hm($x) . ($x % 60 ? ':' . str_pad($x % 60, 2, '0', STR_PAD_LEFT) : '');
        $per = fn ($x) => ($h = intdiv($x, 60) % 24) < 5 ? 'بالليل' : ($h < 12 ? 'الصبح' : ($h < 15 ? 'الضهر' : ($h < 18 ? 'العصر' : 'بالليل')));
        $slots = [];
        for ($s = $f; $s < $end; $s += 60) $slots[$s] = $lbl($s) . ' – ' . $lbl(min($s + 60, $end)) . ' ' . $per($s);
        $dayName = ['الأحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'][$day->dayOfWeek] . ' ' . $day->format('j/n');
        return ['open' => $open, 'text' => 'من ' . $lbl($f) . ' ' . $per($f) . ' لحد ' . $lbl($end) . ' ' . $per($end - 1), 'day' => $n < $f ? 'النهارده' : 'بكرا', 'date' => $dayName, 'slots' => $slots];
    }

    /** طلب الموقع زي ما بيروح للفرع */
    public static function forBranch(object $o): array
    {
        return ['id' => (int) $o->id, 'code' => strtoupper($o->code), 'name' => $o->name, 'phone' => $o->phone, 'address' => $o->address, 'zone' => $o->zone,
            'note' => trim((($o->deliver_at ?? null) ? '⏰ ميعاد التوصيل: ' . $o->deliver_at . "
" : '') . $o->note) ?: null, 'deliver_at' => $o->deliver_at ?? null, // الفرع 1.0.36 بيشوفه في الملاحظة
            'items' => json_decode($o->items, true) ?: [], 'subtotal' => (float) $o->subtotal, 'delivery' => (float) $o->delivery, 'total' => (float) $o->total, 'status' => $o->status,
            'pay_method' => $o->pay_method, 'pay_status' => $o->pay_status, 'pay_info' => json_decode((string) $o->pay_info, true), 'receipt' => (bool) $o->receipt, 'status_note' => $o->status_note,
            'messages' => json_decode((string) ($o->messages ?? ''), true) ?: [], 'branch_no' => $o->branch_no, 'edited_at' => $o->edited_at ?? null, 'at' => (string) $o->created_at, 'u' => (string) $o->updated_at];
    }

    /** تعديل الفرع على طلب الموقع (الحالة، الأصناف بعد التعديل، ملاحظة، رسالة للعميل، رقم الفاتورة، مراجعة التحويل). الطلب المقفول ما يتغيرش غير رقم الفاتورة والرسايل */
    public static function branchUpdate(string $uuid, array $u, string $by = 'المحل'): ?array
    {
        $o = DB::table('web_orders')->where('store_uuid', $uuid)->where('id', (int) ($u['id'] ?? 0))->first();
        if (!$o) return null;
        $set = ['updated_at' => now()];
        if (!in_array($o->status, ['done', 'cancelled'], true)) {
            if (isset(self::STATUS[$u['status'] ?? ''])) $set['status'] = $u['status'];
            if (isset($u['items']) && is_array($u['items'])) {
                $items = collect($u['items'])->filter(fn ($l) => is_array($l) && (float) ($l['q'] ?? 0) > 0)->take(200)->map(fn ($l) => ['i' => (int) ($l['i'] ?? 0), 'name' => mb_substr((string) ($l['name'] ?? ''), 0, 200),
                    'unit' => mb_substr((string) ($l['unit'] ?? ''), 0, 20), 'q' => round((float) $l['q'], 3), 'price' => round((float) ($l['price'] ?? 0), 2), 'total' => round((float) $l['q'] * (float) ($l['price'] ?? 0), 2)]
                    + (preg_match('/^[a-z0-9]{6}$/', (string) ($l['c'] ?? '')) ? ['c' => $l['c']] : []))->values()->all();
                // زيادة العميل اللي الفرع لسه ما شافهاش (حصلت وهو بيعدّل) ما تضيعش
                $known = array_flip(array_filter(array_map('strval', (array) ($u['known'] ?? []))));
                foreach (json_decode($o->items, true) ?: [] as $l) if (!empty($l['c']) && !isset($known[$l['c']])) $items[] = $l;
                $sub = round(array_sum(array_column($items, 'total')), 2);
                $set += ['items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'subtotal' => $sub, 'total' => round($sub + (float) $o->delivery, 2)];
            }
            if (array_key_exists('note', $u)) $set['status_note'] = mb_substr(trim((string) $u['note']), 0, 255) ?: null;
        }
        if (!empty($u['branch_no'])) $set['branch_no'] = mb_substr((string) $u['branch_no'], 0, 30);
        if (trim((string) ($u['message'] ?? '')) !== '') {
            $m = json_decode((string) ($o->messages ?? ''), true) ?: [];
            $m[] = ['t' => mb_substr(trim((string) $u['message']), 0, 1000), 'at' => now()->format('Y-m-d H:i')];
            $set['messages'] = json_encode(array_slice($m, -30), JSON_UNESCAPED_UNICODE);
        }
        DB::table('web_orders')->where('id', $o->id)->update($set);
        $p = (array) ($u['pay'] ?? []);
        if ($o->pay_status === 'pending' && in_array($p['do'] ?? '', ['confirm', 'reject'], true) && ($p['do'] === 'reject' ? trim((string) ($p['reason'] ?? '')) !== '' : (float) ($p['amount'] ?? 0) > 0)) {
            self::payDecide($o, $p['do'] === 'confirm', array_map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 150) : null, $p), $by);
        }
        return self::forBranch(DB::table('web_orders')->find($o->id));
    }

    /** مناطق التوصيل: مناطق الفرع (cloud_zones) زي ما هي افتراضياً، والموقع بيعدّل عليها لوحده (إيقاف/سعر/أماكن جوه المنطقة) أو يضيف مناطق للموقع بس */
    public static function zones(object $shop, ?array $set = null, bool $onlyOn = false): array
    {
        $over = collect(($set ?? self::settings($shop))['zones'] ?? [])->filter(fn ($z) => is_array($z) && isset($z['key']))->keyBy('key');
        $list = DB::table('cloud_zones')->where('store_uuid', $shop->store_uuid)->orderBy('name')->get()->map(function ($z) use ($over) {
            $o = $over['b' . $z->local_id] ?? [];
            return ['key' => 'b' . $z->local_id, 'name' => $z->name, 'branch' => true, 'branch_fee' => (float) $z->fee,
                'fee' => isset($o['fee']) && is_numeric($o['fee']) ? (float) $o['fee'] : (float) $z->fee, 'places' => array_values($o['places'] ?? []), 'on' => (bool) ($o['on'] ?? true)];
        })->concat($over->filter(fn ($z) => str_starts_with($z['key'], 'w') && !empty($z['name']))->map(fn ($z) => ['key' => $z['key'], 'name' => $z['name'], 'branch' => false,
            'branch_fee' => null, 'fee' => (float) ($z['fee'] ?? 0), 'places' => array_values($z['places'] ?? []), 'on' => (bool) ($z['on'] ?? true)])->values());
        return $list->filter(fn ($z) => !$onlyOn || $z['on'])->values()->all();
    }

    /** طرق الدفع المفتوحة: نقدي + التحويلات اللي ليها رقم */
    public static function payMethods(array $set): array
    {
        $p = (array) $set['pay'] + self::DEFAULTS['pay'];
        $out = !empty($p['cash']) ? ['cash' => ['label' => self::PAY['cash']]] : [];
        foreach (['instapay', 'wallet'] as $k) {
            if (!empty($p[$k]['on']) && trim((string) ($p[$k]['to'] ?? '')) !== '') $out[$k] = ['label' => self::PAY[$k], 'to' => trim($p[$k]['to']), 'name' => trim((string) ($p[$k]['name'] ?? ''))];
        }
        return $out ?: ['cash' => ['label' => self::PAY['cash']]];
    }

    /** صورة وصل التحويل (data URL من تليفون العميل بعد التصغير) ← JPEG جديدة في storage/app/receipts (مش عام)؛ أي حاجة مش صورة بترجع null */
    public static function saveReceipt(string $data, string $uuid, string $code): ?string
    {
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,#', $data, $m)) return null;
        $raw = base64_decode(substr($data, strlen($m[0])), true);
        if (!$raw || strlen($raw) > 3_000_000 || !($im = @imagecreatefromstring($raw))) return null;
        [$w, $h] = [imagesx($im), imagesy($im)];
        if ($w < 50 || $h < 50) return null;
        $k = min(1, 1600 / max($w, $h));
        if ($k < 1) $im = imagescale($im, (int) ($w * $k), (int) ($h * $k));
        $path = "receipts/$uuid/$code.jpg";
        ob_start(); imagejpeg($im, null, 80); \Illuminate\Support\Facades\Storage::disk('local')->put($path, ob_get_clean());
        return $path;
    }

    /** رابط معاينة المتجر قبل ما يتفتح للناس (بيدّيه موقع التاجر للمالك) */
    public static function previewKey(string $slug): string
    {
        return substr(hash_hmac('sha256', 'store-preview|' . $slug, (string) config('app.key')), 0, 24);
    }

    public static function url(object $shop, string $path = '/'): string
    {
        return (request()->secure() ? 'https://' : 'http://') . $shop->slug . '.' . config('license.store_domain') . (request()->getPort() && !in_array(request()->getPort(), [80, 443]) ? ':' . request()->getPort() : '') . $path;
    }

    /** الكمية للعرض: ربع/نص كيلو، 125 جرام، 3 قطعة */
    public static function qty(float $q, ?string $unit): string
    {
        $unit = $unit ?: 'قطعة'; $q = round($q, 3);
        if (!in_array($unit, ['كيلو', 'لتر'], true)) return rtrim(rtrim(number_format($q, 3, '.', ''), '0'), '.') . ' ' . $unit;
        $n = ['0.25' => "ربع $unit", '0.5' => "نص $unit", '0.75' => "تلت ارباع $unit", '1' => $unit, '1.5' => "$unit ونص"][(string) $q] ?? null;
        return $n ?: ($q < 1 ? round($q * 1000) . ($unit === 'لتر' ? ' مل' : ' جرام') : (float) $q . " $unit");
    }

    /** لون المتجر (hex بس عشان بيتحط في CSS) */
    public static function color(array $set): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $set['color']) ? $set['color'] : self::DEFAULTS['color'];
    }

    /** الأقسام = أسماء أقسام الأصناف المعروضة، والصورة والترتيب والإخفاء من web_categories */
    /** $all: للتاجر (كل الأقسام)، وللناس الأقسام اللي ليها صورة بس (لو فيه قسم واحد على الأقل ليه صورة، عشان المتجر الجديد ما يبقاش فاضي) */
    public static function categories(object $shop, bool $all = false)
    {
        $cat = self::CAT;
        return self::items($shop)->leftJoin('web_categories as c', fn ($j) => $j->on('c.store_uuid', '=', 'i.store_uuid')->on('c.name', '=', DB::raw($cat)))
            ->whereRaw("$cat IS NOT NULL AND $cat != ''")->where(fn ($w) => $w->whereNull('c.hidden')->orWhere('c.hidden', false))
            ->select(DB::raw("$cat as name, COUNT(*) as n, MAX(c.image) as image, MIN(COALESCE(c.sort, 9999)) as sort")) // select مش selectRaw: MySQL بيرفض أعمدة items() مع GROUP BY
            ->groupBy(DB::raw($cat))->orderBy('sort')->orderByDesc('n')->get()
            ->map(fn ($c) => (object) ['name' => $c->name, 'n' => (int) $c->n, 'image' => $c->image ? '/storage/' . ltrim($c->image, '/') : null])
            ->pipe(fn ($l) => $all || !$l->contains('image', '!=', null) ? $l : $l->whereNotNull('image')->values());
    }

    /** البحث بالعربي: أ إ آ ٱ = ا، ة = ه، ى ئ = ي، ؤ = و، من غير تشكيل ولا مدّ، وكل كلمة لازم تكون في الاسم (أو الباركود بالظبط) */
    public const AR = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ـ' => ''];

    public static function norm(string $s): string
    {
        return mb_strtolower(strtr(preg_replace('/[\x{064B}-\x{0652}\x{0670}]/u', '', $s), self::AR));
    }

    /** $rank: اللي اسمه بيبدأ بأول كلمة يطلع الأول */
    public static function search($query, string $q, bool $rank = false)
    {
        $col = 'i.name';
        foreach (self::AR as $a => $b) $col = "REPLACE($col, '$a', '$b')";
        $words = array_values(array_filter(preg_split('/\s+/u', self::norm($q))));
        if (!$words) return $query;
        $esc = fn ($w) => str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $w);
        $query->where(fn ($x) => $x->where(function ($a) use ($words, $col, $esc) { foreach ($words as $w) $a->whereRaw("LOWER($col) LIKE ? ESCAPE '!'", ['%' . $esc($w) . '%']); })->orWhere('i.barcode', trim($q)));
        return $rank ? $query->orderByRaw("CASE WHEN LOWER($col) LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$esc($words[0]) . '%']) : $query;
    }

    public static function items(object $shop)
    {
        return DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $shop->store_uuid)->where(fn ($q) => $q->where('w.published', true)->orWhere(fn ($x) => $x->whereNull('w.published')->where('i.online', true)))
            ->select('i.local_id as id', 'i.name', 'i.barcode', 'i.qty', 'i.unit', DB::raw(self::CAT . ' as category'), 'i.retail_price', 'i.online_price', 'w.image', 'w.description', 'w.featured', 'w.badge');
    }

    /** الصنف للعرض: السعر = سعر الموقع لو متحدد وإلا القطاعي، والقديم بيظهر مشطوب لو سعر الموقع أقل */
    public static function card(object $r, array $set): array
    {
        $price = (float) ($r->online_price ?: $r->retail_price);
        return ['id' => (int) $r->id, 'name' => $r->name, 'unit' => $r->unit ?: 'قطعة', 'category' => $r->category, 'price' => round($price, 2),
            'old' => ($old = $r->online_price && $r->online_price < $r->retail_price ? round((float) $r->retail_price, 2) : null),
            'off' => $old ? (int) round(100 - $price / $old * 100) : 0, 'image' => $r->image ? '/storage/' . ltrim($r->image, '/') : null,
            'description' => $r->description, 'badge' => $r->badge ?? null, 'featured' => (bool) ($r->featured ?? false), 'available' => $set['sell_out'] || (float) $r->qty > 0, 'weight' => $w = in_array($r->unit, ['كيلو', 'لتر'], true),
            'min' => $m = $w ? max(0.05, (float) $set['weight_step']) : null, 'show' => $w ? self::showQty($price, $m) : null];
    }

    /** اقتراحات آخر الصفحة (عشان الزبون يفضل يتنقّل): أقوى العروض + أصناف متوفرة بصورة من أقسام تانية + الأقسام التانية، من غير اللي ظاهر في الصفحة */
    public static function more(object $shop, array $skip = [], ?string $cat = null): array
    {
        $set = self::settings($shop); $card = fn ($r) => self::card($r, $set);
        $offers = self::items($shop)->whereRaw('i.online_price IS NOT NULL AND i.online_price < i.retail_price')->whereNotIn('i.local_id', $skip)
            ->orderByRaw('(i.retail_price - i.online_price) / i.retail_price DESC')->limit(8)->get()->map($card);
        $picks = self::items($shop)->where('i.qty', '>', 0)->whereNotNull('w.image')->whereNotIn('i.local_id', array_merge($skip, $offers->pluck('id')->all()))
            ->when($cat !== null, fn ($q) => $q->where(DB::raw(self::CAT), '!=', $cat))->inRandomOrder()->limit(8)->get()->map($card);
        return ['offers' => $offers, 'picks' => $picks, 'cats' => self::categories($shop)->reject(fn ($c) => $c->name === $cat)->take(8)->values()];
    }

    /** الوزن اللي بيتعرض على الكارت: أكبر وزن سعره 30 جنيه بالكتير (الرخيص بيظهر بالكيلو)، وإلا أقل كمية */
    public static function showQty(float $price, float $min): float
    {
        foreach ([1, 0.5, 0.25, 0.125, 0.1] as $q) if ($q >= $min && $price * $q <= 30) return $q;
        return $min;
    }
}
