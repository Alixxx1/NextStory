<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * كوبونات الخصم: الكود 77 + 14 رقم عشوائي (أرقام بس عشان قارئ الباركود ما يتلخبطش مع الكيبورد العربي).
 * قيمة الخصم بتتحسب هنا بس (السيرفر) والكوبون بيتعلّم مستخدم في نفس ترانزاكشن الفاتورة.
 */
class Coupons
{
    public const TYPES = ['percent' => 'نسبة', 'amount' => 'مبلغ', 'open' => 'يتحدد في المحل'];

    public static function clean(?string $code): string
    {
        return preg_replace('/\D/', '', strtr((string) $code, ['٠' => 0, '١' => 1, '٢' => 2, '٣' => 3, '٤' => 4, '٥' => 5, '٦' => 6, '٧' => 7, '٨' => 8, '٩' => 9]));
    }

    public static function isCode(string $code): bool
    {
        return (bool) preg_match('/^77\d{14}$/', $code);
    }

    public static function generate(int $batchId, int $qty): void
    {
        $made = 0;
        while ($made < $qty) {
            $code = '77';
            for ($i = 0; $i < 14; $i++) $code .= random_int(0, 9);
            if (DB::table('coupons')->where('code', $code)->exists()) continue;
            DB::table('coupons')->insert(['batch_id' => $batchId, 'code' => $code]);
            $made++;
        }
    }

    public static function label(object $b): string
    {
        $v = fn ($x) => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.');
        return match ($b->type) {
            'percent' => 'خصم ' . $v($b->value) . '%' . ((float) $b->max_discount > 0 ? ' بحد أقصى ' . $v($b->max_discount) . ' ج.م' : ''),
            'amount' => 'خصم ' . $v($b->value) . ' ج.م',
            default => 'خصم يتحدد في المحل' . ((float) $b->max_discount > 0 ? ' لحد ' . $v($b->max_discount) . ' ج.م' : ''),
        };
    }

    /** ['coupon','batch'] أو ['error'] — الكود الغلط بيتحسب محاولة (5 غلط ← قفل 10 دقايق للمستخدم) */
    public static function find(?string $raw): array
    {
        $guard = (string) (PosAuth::id() ?? 'guest');
        if ($msg = LoginGuard::blocked('coupon', $guard)) return ['error' => 'أكواد كوبونات غلط كتير. ' . $msg];
        $code = self::clean($raw);
        $c = self::isCode($code) ? DB::table('coupons')->where('code', $code)->first() : null;
        if (!$c) {
            LoginGuard::failed('coupon', $guard);
            if (LoginGuard::blocked('coupon', $guard)) {
                SecurityAlert::raise('coupon_guess', 'محاولات كوبونات غلط كتير (اتقفل 10 دقايق)', ['آخر كود' => mb_substr((string) $raw, 0, 30)], null, null, 'danger');
            }
            return ['error' => 'الكوبون ده مش متسجل في الفرع ده.'];
        }
        $b = DB::table('coupon_batches')->find($c->batch_id);
        if ($c->used_at) return ['error' => 'الكوبون ده اتستخدم قبل كده' . ($c->order_no ? " (فاتورة #{$c->order_no})" : '') . '.'];
        if ($b->stopped_at) return ['error' => 'الكوبون ده اتلغى.'];
        if ($b->expires_at < now()->toDateString()) return ['error' => "الكوبون ده انتهى يوم {$b->expires_at}."];
        return ['coupon' => $c, 'batch' => $b];
    }

    /** بيانات الكوبون لشاشة البيع (الحساب النهائي على السيرفر وقت الحفظ) */
    public static function info(object $c, object $b): array
    {
        return ['code' => $c->code, 'type' => $b->type, 'value' => (float) $b->value, 'maxDiscount' => (float) $b->max_discount,
            'minTotal' => (float) $b->min_total, 'expiresAt' => $b->expires_at, 'label' => self::label($b), 'name' => $b->name];
    }

    /** خصم الكوبون بالقروش على أصناف المحل، أو ['error'] */
    public static function discount(object $b, int $storeSubP, $entered = null): array
    {
        if ($storeSubP < Money::p($b->min_total)) return ['error' => 'الكوبون ده لفاتورة ' . (float) $b->min_total . ' ج.م أو أكتر (أصناف المحل).'];
        $cap = Money::p($b->max_discount);
        if ($b->type === 'open') {
            $p = Money::p($entered);
            if ($p <= 0) return ['error' => 'دخّل قيمة خصم الكوبون.'];
            if ($cap > 0 && $p > $cap) return ['error' => 'أقصى خصم للكوبون ده ' . Money::egp($cap) . ' ج.م.'];
        } else {
            $p = $b->type === 'percent' ? (int) round($storeSubP * min(100, (float) $b->value) / 100) : Money::p($b->value);
            if ($cap > 0) $p = min($p, $cap);
        }
        return ['p' => min($p, $storeSubP)];
    }

    /** تعليم الكوبون مستخدم (شرط ذري: لسه ما اتستخدمش) — جوه ترانزاكشن الفاتورة */
    public static function redeem(int $id, int $discountP, string $by): bool
    {
        return DB::table('coupons')->where('id', $id)->whereNull('used_at')
            ->update(['used_at' => now(), 'discount' => Money::egp($discountP), 'used_by' => mb_substr($by, 0, 100)]) === 1;
    }
}
