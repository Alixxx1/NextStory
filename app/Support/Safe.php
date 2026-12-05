<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * مكان الفلوس في المشتريات ومرتجعاتها وسندات الموردين:
 * 'drawer' = درج الكاشير (بيتحسب من الحركات في Drawer::expected)، 'safe:ID' = خزنة/بنك (رصيدها safes.balance بيتحرك هنا + سطر في safe_transactions).
 * القيم القديمة (main-treasury/main_safe) والخارجية (الموقع) ما بتحركش حاجة.
 */
class Safe
{
    private const LEGACY = ['main-treasury' => 'الخزينة الرئيسية', 'main_safe' => 'الخزينة الرئيسية', 'cashier_drawer' => 'درج الكاشير'];

    /** الأماكن اللي ينفع الدفع/الاستلام منها: الدرج + كل خزنة/بنك مفعّل */
    public static function options(): array
    {
        $out = [['value' => 'drawer', 'label' => 'درج الكاشير']];
        if (Schema::hasTable('safes')) {
            foreach (DB::table('safes')->whereNull('deleted_at')->where('code', '!=', '001')->where('status', 'مفعل')->orderBy('code')->get(['id', 'name']) as $s) {
                $out[] = ['value' => 'safe:' . $s->id, 'label' => $s->name];
            }
        }
        return $out;
    }

    /** يرجّع المكان لو صحيح (drawer أو خزنة موجودة) وإلا null */
    public static function check(?string $src): ?string
    {
        $src = trim((string) $src);
        if ($src === 'drawer' || $src === 'cashier_drawer') return 'drawer';
        if (in_array($src, ['main-treasury', 'main_safe'], true)) $src = 'safe:' . DB::table('safes')->where('code', '002')->value('id');
        return collect(self::options())->firstWhere('value', $src) ? $src : null;
    }

    public static function label(?string $src): string
    {
        if ($src === 'drawer') return 'درج الكاشير';
        if (preg_match('/^safe:(\d+)$/', (string) $src, $m)) return (string) (DB::table('safes')->where('id', $m[1])->value('name') ?? 'خزنة محذوفة');
        return self::LEGACY[$src] ?? (string) $src;
    }

    /** يحرك رصيد الخزنة/البنك (موجب = داخل، سالب = خارج)؛ الدرج بيتحسب لوحده من الحركات */
    public static function move(?string $src, float $delta, string $statement): void
    {
        if (abs($delta) < 0.005 || !preg_match('/^safe:(\d+)$/', (string) $src, $m)) return;
        $safe = DB::table('safes')->where('id', $m[1])->lockForUpdate()->first();
        if (!$safe) return;
        $after = Money::egp(Money::p($safe->balance) + Money::p($delta));
        DB::table('safes')->where('id', $safe->id)->update(['balance' => $after, 'updated_at' => now()]);
        DB::table('safe_transactions')->insert([
            'uuid' => (string) Str::uuid(), 'safe_id' => $safe->id, 'tx_date' => now()->toDateString(), 'time_label' => now()->format('Y/m/d - h:iA'),
            'type' => $delta > 0 ? 'deposit' : 'withdraw', 'amount' => abs($delta), 'balance_before' => (float) $safe->balance, 'balance_after' => $after,
            'statement' => $statement, 'user_name' => PosAuth::name(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
