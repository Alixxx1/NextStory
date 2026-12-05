<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * طلبات المتجر الإلكتروني في الفرع: بتنزل مع المزامنة (web_orders ← site_orders) وبتتعدل وتتأكد هنا،
 * وأي تعديل بيتبعت للموقع على طول (العميل يشوفه في صفحة طلبه)، ولو النت فصل بيفضل dirty ويتبعت مع المزامنة الجاية.
 */
class SiteOrders
{
    public const STATUS = WebShop::STATUS;

    public static function on(): bool
    {
        return Schema::hasTable('site_orders');
    }

    /** آخر تعديل وصل من الموقع (المزامنة بتجيب اللي بعده بس) */
    public static function since(): string
    {
        return (string) (DB::table('site_orders')->max('remote_at') ?: '2000-01-01');
    }

    /** الطلبات اللي جت من الموقع: الجديد بيتسجل (وبيتطبع للتجهيز لو مفعّل)، والقديم بيتحدث إلا لو فيه تعديل هنا لسه ما اتبعتش */
    public static function pull(array $rows): void
    {
        $print = json_decode((string) DB::table('system_settings')->where('setting_key', 'site_on_arrival')->value('setting_value')) === 'print'; // من الداتابيز على طول (المراقب شغال 10 دقايق بكاش قديم)
        foreach ($rows as $o) {
            if (!is_array($o) || empty($o['id'])) continue;
            $cur = DB::table('site_orders')->where('remote_id', (int) $o['id'])->first();
            $j = fn ($v) => $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE);
            $d = ['code' => mb_substr((string) $o['code'], 0, 20), 'name' => mb_substr((string) $o['name'], 0, 190), 'phone' => mb_substr((string) $o['phone'], 0, 40), 'address' => mb_substr((string) $o['address'], 0, 250),
                'zone' => $o['zone'] ?? null, 'note' => $o['note'] ?? null, 'delivery' => (float) $o['delivery'], 'pay_method' => (string) ($o['pay_method'] ?? 'cash'), 'pay_status' => (string) ($o['pay_status'] ?? 'none'),
                'pay_info' => $j(['info' => $o['pay_info'] ?? null, 'receipt' => !empty($o['receipt'])]), 'messages' => $j($o['messages'] ?? []), 'remote_at' => $o['u'] ?? now(), 'updated_at' => now()];
            if (!$cur) { // رقم الطلب = رقم الفاتورة الجاية في الكاشير (مكمّل للترقيم) وبيتحجز دلوقتي
                $no = $o['branch_no'] ?? null ?: (string) Sequence::next('sales_invoice');
                DB::table('site_orders')->insert($d + ['remote_id' => (int) $o['id'], 'order_no' => $no, 'items' => $j($o['items']), 'original' => $j($o['items']), 'subtotal' => (float) $o['subtotal'], 'total' => (float) $o['total'],
                    'status' => $o['status'], 'status_note' => $o['status_note'] ?? null, 'placed_at' => $o['at'] ?? now(), 'print_state' => $print && $o['status'] === 'new' ? 'pending' : null, 'dirty' => empty($o['branch_no']), 'created_at' => now()]);
                continue;
            }
            // زيادة من العميل (سطور c جديدة) أو رسالة منه ← تنبيه + ورقة تجهيز بالزيادة متعلّمة
            $orig = json_decode((string) $cur->original, true) ?: [];
            $seen = array_flip(array_filter(array_column($orig, 'c')));
            $added = array_values(array_filter((array) $o['items'], fn ($l) => !empty($l['c']) && !isset($seen[$l['c']])));
            $cMsgs = fn ($m) => count(array_filter((array) $m, fn ($x) => ($x['from'] ?? '') === 'c'));
            $alert = $added || $cMsgs($o['messages'] ?? []) > $cMsgs(json_decode((string) $cur->messages, true));
            $d += $alert ? ['cust_edit_at' => now(), 'seen_at' => null] : [];
            if ($added) {
                $d['original'] = $j(array_merge($orig, $added));
                $d += ['print_state' => 'pending'];
            }
            if (!$cur->dirty) {
                DB::table('site_orders')->where('id', $cur->id)->update($d + ($cur->invoice_id ? [] : ['items' => $j($o['items']), 'subtotal' => (float) $o['subtotal'], 'total' => (float) $o['total']])
                    + ['status' => $o['status'], 'status_note' => $o['status_note'] ?? null]);
            } elseif ($added && !$cur->invoice_id) { // الفرع بيعدّل ولسه ما بعتش: الزيادة تتضاف على تعديله
                $items = array_merge(json_decode($cur->items, true) ?: [], $added);
                $sub = round(array_sum(array_column($items, 'total')), 2);
                DB::table('site_orders')->where('id', $cur->id)->update($d + ['items' => $j($items), 'subtotal' => $sub, 'total' => round($sub + (float) $cur->delivery, 2)]);
            } else {
                DB::table('site_orders')->where('id', $cur->id)->update(array_intersect_key($d, array_flip(['messages', 'cust_edit_at', 'seen_at', 'pay_status', 'pay_info', 'remote_at'])));
            }
        }
    }

    /** تعديلات الفرع اللي لسه ما وصلتش للموقع */
    public static function updates(): array
    {
        return DB::table('site_orders')->where('dirty', true)->limit(100)->get()->map(fn ($s) => self::payload($s))->all();
    }

    public static function pushed(array $ids): void
    {
        $ids && DB::table('site_orders')->whereIn('remote_id', $ids)->update(['dirty' => false]);
    }

    private static function payload(object $s): array
    {
        return ['id' => (int) $s->remote_id, 'status' => $s->status, 'items' => json_decode($s->items, true) ?: [], 'note' => $s->status_note, 'branch_no' => $s->order_no ?? $s->invoice_no,
            'known' => array_values(array_filter(array_column(json_decode((string) $s->original, true) ?: [], 'c')))];
    }

    /** طلب على سيرفر المالك بتوكن الفرع */
    public static function hq(string $method, string $path, array $data = [])
    {
        $l = CloudSync::enabled() ?? abort(422, 'الفرع مش مربوط بالموقع (محتاج Cloud Pro).');
        $h = Http::withToken($l['sync_token'])->acceptJson()->connectTimeout(6)->timeout(25);
        $url = rtrim(config('license.server'), '/') . '/api/cloud/web' . $path;
        return $method === 'get' ? $h->get($url, $data) : $h->post($url, $data);
    }

    /** حفظ التعديل هنا وبعته للموقع على طول (+ رسالة للعميل / مراجعة تحويل). النت فاصل ← بيتبعت بعدين، والرسالة ومراجعة التحويل محتاجين نت */
    public static function push(object $s, array $extra = []): array
    {
        DB::table('site_orders')->where('id', $s->id)->update(['dirty' => true, 'updated_at' => now()]);
        try {
            $r = self::hq('post', '/order', self::payload(DB::table('site_orders')->find($s->id)) + $extra + ['by' => PosAuth::name()]);
            if (!$r->successful()) return ['ok' => false, 'message' => $r->json('message') ?: 'الموقع رفض التعديل.'];
            $o = $r->json('order');
            DB::table('site_orders')->where('id', $s->id)->update(['dirty' => false, 'messages' => json_encode($o['messages'] ?? [], JSON_UNESCAPED_UNICODE), 'pay_status' => $o['pay_status'],
                'pay_info' => json_encode(['info' => $o['pay_info'] ?? null, 'receipt' => !empty($o['receipt'])], JSON_UNESCAPED_UNICODE)]); // remote_at من المزامنة بس (وإلا طلبات اتغيرت قبله ما تنزلش)
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'offline' => true, 'message' => 'النت مقطوع: التعديل اتحفظ هنا وهيتبعت للموقع أول ما النت يرجع.'];
        }
    }

    /** الإشعار في شاشة البيع: الطلبات الجديدة اللي محدش فتحها */
    public static function fresh(): array
    {
        if (!self::on()) return [];
        return DB::table('site_orders')->where(fn ($q) => $q->where('status', 'new')->orWhereNotNull('cust_edit_at'))->whereNull('seen_at')->whereNotIn('status', ['done', 'cancelled'])->orderByDesc('id')->limit(5)
            ->get(['id', 'code', 'order_no', 'name', 'total', 'zone', 'cust_edit_at'])
            ->map(fn ($o) => ['id' => $o->id, 'no' => $o->order_no ?: $o->code, 'name' => $o->name, 'total' => (float) $o->total, 'zone' => $o->zone, 'edit' => (bool) $o->cust_edit_at])->all();
    }

    /** ورقة التجهيز (قبل الفاتورة): بنفس قالب الرسيت */
    public static function slip(object $s): array
    {
        $items = collect(json_decode($s->items, true) ?: [])->map(fn ($l) => ['name' => (!empty($l['c']) ? '(زيادة من العميل) ' : '') . $l['name'], 'unit' => $l['unit'] ?: 'قطعة', 'price' => (float) $l['price'], 'quantity' => (float) $l['q'], 'total' => (float) $l['total']])->all();
        return ['number' => $s->order_no ?: $s->code, 'date' => (string) $s->placed_at, 'cashier' => RemoteOrders::USER, 'customerName' => $s->name, 'customerPhone' => $s->phone,
            'customerAddress' => trim($s->address . ($s->zone ? ' — ' . $s->zone : '')), 'items' => $items, 'subtotal' => (float) $s->subtotal, 'deliveryFee' => (float) $s->delivery,
            'total' => (float) $s->total, 'paid' => null, 'due' => 0, 'customerBalanceBefore' => null, 'customerBalanceAfter' => null,
            'extraRows' => [['الدفع', WebShop::PAY[$s->pay_method] ?? 'عند الاستلام']]];
    }
}
