<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * رسايل واتساب: لارافيل بيحط الرسالة في طابور whatsapp_messages ويسلّمها لخدمة واتساب المحلية،
 * والخدمة بتبعت واحدة واحدة وترجّع النتيجة على /api/whatsapp/report. المتصفح عمره ما بيكلم الخدمة مباشرة.
 */
class WhatsApp
{
    /** وضع "من برنامج واتساب": الرسالة بتستنى في الطابور والكاشير بيفتحها جاهزة في واتساب ويدوس إرسال (من غير خدمة ولا ربط QR بالبرنامج) */
    public static function appMode(): bool
    {
        return SystemSettings::get('whatsapp_mode', 'auto') === 'app';
    }

    public static function enabled(): bool
    {
        return strlen((string) config('whatsapp.token')) >= 24;
    }

    /** طلب للخدمة (مهلة قصيرة: السيرفر المحلي خيط واحد، ما ينفعش يستنى) */
    public static function bridge(string $method, string $path, array $data = [], float $timeout = 2.5): ?array
    {
        if (!self::enabled()) return null;
        try {
            $r = Http::withHeaders(['X-NS-Token' => config('whatsapp.token')])->timeout($timeout)->connectTimeout(1)
                ->{$method}(rtrim(config('whatsapp.url'), '/') . $path, $data);
            return $r->successful() ? $r->json() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** رقم مصري ← أرقام دولية (2010...)، أو null لو مش رقم صالح */
    public static function phone(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', strtr((string) $raw, ['٠' => 0, '١' => 1, '٢' => 2, '٣' => 3, '٤' => 4, '٥' => 5, '٦' => 6, '٧' => 7, '٨' => 8, '٩' => 9]));
        if (preg_match('/^01[0125]\d{8}$/', $d)) return '2' . $d;
        if (preg_match('/^201[0125]\d{8}$/', $d)) return $d;
        if (preg_match('/^1[0125]\d{8}$/', $d)) return '20' . $d;
        return null;
    }

    /** 25 / 12.5 (من غير .00) */
    public static function money($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }

    /** الكمية زي ما بنقولها: ربع كيلو، 1 ونص كيلو، 1/10 كيلو، ×3، 2 علبة (مش جرامات ولا 0.250) */
    public static function qty($q, ?string $type, ?string $unit): string
    {
        $q = (float) $q;
        if ($type === 'weight' || in_array($unit, ['كيلو', 'كجم', 'لتر'], true)) {
            $u = $unit === 'لتر' ? 'لتر' : 'كيلو';
            $whole = (int) floor($q + 1e-9);
            $f = round($q - $whole, 3);
            $named = ['0.125' => 'تمن', '0.25' => 'ربع', '0.5' => 'نص', '0.75' => 'تلت ارباع'][(string) $f] ?? null;
            if ($f == 0) return "{$whole} {$u}";
            if ($named) return ($whole ? "{$whole} و{$named}" : $named) . " {$u}";
            if (!$whole && abs($f * 10 - round($f * 10)) < 1e-6) return round($f * 10) . "/10 {$u}";
            return rtrim(rtrim(number_format($q, 3, '.', ''), '0'), '.') . " {$u}";
        }
        return $unit && $unit !== 'قطعة' ? ($q + 0) . " {$unit}" : '×' . ($q + 0);
    }

    /** خانات الرسالة: المفتاح ← اسمها اللي بيظهر في محرر الإعدادات */
    public const VARS = [
        'store' => 'المحل', 'order_no' => 'رقم الطلب', 'customer_name' => 'اسم العميل', 'customer_code' => 'كود العميل',
        'items' => 'الأصناف', 'extras' => 'التوصيل والخصم', 'total' => 'الإجمالي', 'address' => 'العنوان', 'notes' => 'الملاحظات',
        'minutes' => 'وقت التوصيل', 'pay_pref' => 'الدفع المفضّل', 'instapay' => 'إنستا باي', 'wallet' => 'المحفظة', 'rider_name' => 'اسم الطيار', 'rider_phone' => 'تليفون الطيار', 'group' => 'رابط الجروب',
    ];

    /** رابط الجروب بيتبعت في أول كام رسالة لكل عميل */
    public const GROUP_MAX = 5;

    public const DEFAULT_TEMPLATE = "*{store}* 🧾 طلب *#{order_no}*\nكود حضرتك عندنا: *{customer_code}*\n━━━━━━━━━━━━\n{items}\n━━━━━━━━━━━━\n{extras}\n💰 *الإجمالي: {total} ج*\n━━━━━━━━━━━━\n📍 {address}\n📝 {notes}\n🛵 الطيار: {rider_name} · {rider_phone}\n⏱️ هيوصلك خلال {minutes}\n💳 {pay_pref}\n🏦 إنستا باي: {instapay}\n📱 محفظة: {wallet}\n\nراجع العنوان والأوردر من فضلك وابعت رقم:\n1️⃣ البيانات مظبوطة\n2️⃣ في مشكلة في العنوان\n3️⃣ في مشكلة في الأصناف\n\n👥 انضم لجروب العروض: {group}\nشكراً لثقتك 🌿";

    /** الرسالة من القالب: أي سطر كل خاناته فاضية بيتشال (زي سطر الطيار وقت حفظ الفاتورة، أو الملاحظات لو مفيش) */
    public static function render(array $vars, ?string $template = null): string
    {
        $t = trim((string) ($template ?? SystemSettings::get('whatsapp_template'))) ?: self::DEFAULT_TEMPLATE;
        $re = '/\{(' . implode('|', array_keys(self::VARS)) . ')\}/u';
        $lines = [];
        foreach (preg_split('/\r?\n/', $t) as $line) {
            preg_match_all($re, $line, $m);
            if ($m[1] && !array_filter($m[1], fn ($k) => trim((string) ($vars[$k] ?? '')) !== '')) continue;
            $lines[] = preg_replace_callback($re, fn ($x) => (string) ($vars[$x[1]] ?? ''), $line);
        }
        return trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));
    }

    public static function invoiceMessage(object $inv, $items, ?object $rider = null, string $group = ''): string
    {
        $s = SystemSettings::all();
        $min = max(1, (int) ($s['whatsapp_estimated_minutes'] ?? 10));
        return self::render([
            'store' => $s['whatsapp_store_name'] ?: ($s['shop_name'] ?? 'NextStore'),
            'order_no' => $inv->order_no,
            'customer_name' => $inv->customer_name ?? '',
            'customer_code' => !empty($inv->customer_id) ? DB::table('customers')->where('id', $inv->customer_id)->value('code') : '',
            'items' => collect($items)->map(fn ($i) => '▫️ ' . trim($i->name) . ' · ' . self::qty($i->qty, $i->quantity_type, $i->unit) . ' · *' . self::money($i->total) . '*')->implode("\n"),
            'extras' => implode('  |  ', array_filter([
                $inv->service_fee > 0 ? 'التوصيل ' . self::money($inv->service_fee) : null,
                $inv->invoice_discount > 0 ? 'خصم ' . self::money($inv->invoice_discount) : null,
            ])),
            'total' => self::money($inv->net_value),
            'address' => trim(($inv->customer_address ?? '') . (($inv->customer_zone ?? '') ? " ({$inv->customer_zone})" : '')),
            'notes' => trim((string) ($inv->notes ?? '')),
            'minutes' => $min . ($min >= 3 && $min <= 10 ? ' دقايق' : ' دقيقة'),
        ] + self::payVars($s) + [
            'rider_name' => $rider->name ?? '',
            'rider_phone' => $rider->phone ?? '',
            'group' => $group,
        ]);
    }

    /** إنستا باي والمحفظة (الرقم + الاسم، كل واحد سطر) وجملة الدفع المفضّل؛ الفاضي سطره بيتشال */
    public static function payVars(array $s): array
    {
        $fmt = fn ($n, $name) => trim($n) === '' ? '' : trim($n) . (trim((string) $name) !== '' ? ' (' . trim($name) . ')' : '');
        $ip = $fmt((string) ($s['whatsapp_instapay_number'] ?? ''), $s['whatsapp_instapay_name'] ?? '');
        $wl = $fmt((string) ($s['whatsapp_wallet_number'] ?? ''), $s['whatsapp_wallet_name'] ?? '');
        $pref = $s['whatsapp_pay_pref'] ?? 'instapay';
        $first = ['instapay' => $ip ? 'إنستا باي' : null, 'wallet' => $wl ? 'المحفظة' : null][$pref] ?? null;
        $other = $first === 'إنستا باي' ? ($wl ? 'المحفظة' : null) : ($first ? ($ip ? 'إنستا باي' : null) : null);
        $note = !$ip && !$wl ? '' : ($first ? "الدفع المفضّل *{$first}*" . ($other ? "، ولو مش متاح {$other}" : '') . '، أو حاسب الطيار كاش.'
            : 'تقدر تحوّل ' . implode(' أو ', array_filter([$ip ? 'إنستا باي' : null, $wl ? 'محفظة' : null])) . '، أو حاسب الطيار كاش.');
        return ['pay_pref' => $note, 'instapay' => $ip, 'wallet' => $wl];
    }

    /** فاتورة توصيل ← رسالة في الطابور. وضع "التسليم للطيار": ما بتتبعتش وقت الحفظ، بتتبعت من DeliveryRunController */
    public static function queueInvoice($invoice, ?object $rider = null, int $delaySec = 0): void
    {
        $s = SystemSettings::all();
        if ($invoice->order_type !== 'توصيل' || empty($s['whatsapp_delivery_enabled'])) return;
        if (!$rider && ($s['whatsapp_send_on'] ?? 'save') === 'run') return;
        $to = self::phone($invoice->customer_phone);
        $owner = !empty($s['whatsapp_owner_alert']);
        if (!$to && !$owner) return;
        $msg = self::invoiceMessage($invoice, $invoice->items, $rider, $to ? self::groupFor($invoice->customer_id ?? null) : '');
        if (!$to) $msg = "⚠️ *رقم العميل غلط أو مش موجود*\n👤 {$invoice->customer_name} · " . ($invoice->customer_phone ?: 'من غير رقم') . "\n\n" . $msg;
        self::push(['kind' => 'invoice', 'order_no' => $invoice->order_no, 'to' => $to ?: 'SELF', 'customer_name' => $invoice->customer_name, 'message' => $msg, 'owner_fallback' => $owner, 'delay_sec' => $delaySec]);
    }

    /** طلب الموقع اتلغى: رسالة للعميل بالسبب (العميل بيشوفه كمان في صفحة طلبه) */
    public static function siteCancel(object $o, string $reason): void
    {
        $s = SystemSettings::all();
        if (!($to = self::phone($o->phone)) || (!self::enabled() && !self::appMode())) return;
        $store = $s['whatsapp_store_name'] ?: ($s['shop_name'] ?? 'NextStore');
        self::push(['kind' => 'site_cancel', 'order_no' => $o->order_no ?? $o->code, 'to' => $to, 'customer_name' => $o->name,
            'message' => "*{$store}*
أهلاً {$o->name}، للأسف طلبك من الموقع رقم " . ($o->order_no ?? $o->code) . " اتلغى.
السبب: {$reason}
لو عندك أي سؤال ابعتلنا هنا."]);
    }

    /** رابط الجروب لو العميل لسه ما خدهوش 5 مرات (والعدّاد بيزيد ذرياً) */
    public static function groupFor($customerId): string
    {
        $link = trim((string) SystemSettings::get('whatsapp_group_link'));
        $tpl = trim((string) SystemSettings::get('whatsapp_template')) ?: self::DEFAULT_TEMPLATE;
        if ($link === '' || !$customerId || !str_contains($tpl, '{group}')) return '';
        return DB::table('customers')->where('id', $customerId)->where('wa_group_sent', '<', self::GROUP_MAX)->increment('wa_group_sent') ? $link : '';
    }

    public static function push(array $row): int
    {
        $id = DB::table('whatsapp_messages')->insertGetId($row + ['status' => 'pending', 'created_by' => PosAuth::name(), 'created_at' => now(), 'updated_at' => now()]);
        DB::afterCommit(fn () => self::dispatch());
        return $id;
    }

    /** تسليم المعلق للخدمة (الإرسال الفعلي بيحصل عندها في الخلفية) */
    public static function dispatch(): int
    {
        if (!self::enabled() || self::appMode()) return 0;
        // اتسلمت للخدمة ومفيش رد من 5 دقايق (الخدمة اتقفلت مثلاً) ← ترجع للطابور
        DB::table('whatsapp_messages')->where('status', 'sending')->where('dispatched_at', '<', now()->subMinutes(5))->update(['status' => 'pending']);
        $rows = DB::table('whatsapp_messages')->where('status', 'pending')->where('attempts', '<', 5)->orderBy('id')->limit(30)->get();
        if ($rows->isEmpty()) return 0;
        $r = self::bridge('post', '/jobs', ['callback' => rtrim(config('whatsapp.self_url'), '/') . '/api/whatsapp/report',
            'jobs' => $rows->map(fn ($m) => ['id' => $m->id, 'to' => $m->to, 'message' => $m->message, 'invoice' => $m->order_no, 'name' => $m->customer_name, 'ownerFallback' => (bool) $m->owner_fallback, 'gap' => (int) ($m->delay_sec ?? 0) * 1000])->all()]);
        if (!$r) return 0;
        DB::table('whatsapp_messages')->whereIn('id', $rows->pluck('id'))->update(['status' => 'sending', 'dispatched_at' => now(), 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);
        return $rows->count();
    }
}
