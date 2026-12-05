<?php

namespace App\Http\Controllers;

use App\Support\Coupons;
use App\Support\PosAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** كوبونات الخصم في صفحة العروض: دفعات بأكواد، طباعتها، وإيقافها؛ والتحقق من الكود في شاشة البيع */
class CouponsController extends Controller
{
    public function list()
    {
        $today = now()->toDateString();
        $counts = DB::table('coupons')->selectRaw('batch_id, COUNT(*) n, SUM(CASE WHEN used_at IS NOT NULL THEN 1 ELSE 0 END) used, SUM(COALESCE(discount, 0)) disc')
            ->groupBy('batch_id')->get()->keyBy('batch_id');
        $batches = DB::table('coupon_batches')->orderByDesc('id')->limit(300)->get()->map(function ($b) use ($counts, $today) {
            $c = $counts[$b->id] ?? null;
            $used = (int) ($c->used ?? 0);
            $left = (int) ($c->n ?? 0) - $used;
            $dead = $b->stopped_at || $b->expires_at < $today;
            return ['id' => (int) $b->id, 'name' => $b->name, 'type' => $b->type, 'value' => (float) $b->value, 'maxDiscount' => (float) $b->max_discount,
                'minTotal' => (float) $b->min_total, 'expiresAt' => $b->expires_at, 'qty' => (int) $b->qty, 'createdBy' => $b->created_by,
                'createdAt' => substr((string) $b->created_at, 0, 10), 'label' => Coupons::label($b),
                'status' => $b->stopped_at ? 'stopped' : ($b->expires_at < $today ? 'ended' : 'active'),
                'used' => $used, 'unused' => $dead ? 0 : $left, 'expired' => $dead ? $left : 0, 'discountTotal' => (float) ($c->disc ?? 0)];
        });
        return response()->json(['batches' => $batches, 'today' => $today]);
    }

    public function save(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150', 'type' => 'required|in:percent,amount,open',
            'value' => 'nullable|numeric|min:0|max:1000000', 'max_discount' => 'nullable|numeric|min:0|max:1000000', 'min_total' => 'nullable|numeric|min:0|max:10000000',
            'expires_at' => 'required|date|after_or_equal:today', 'qty' => 'required|integer|min:1|max:500',
        ]);
        $v = (float) ($d['value'] ?? 0);
        if ($d['type'] !== 'open' && $v <= 0) return response()->json(['message' => 'اكتب قيمة الخصم.'], 422);
        if ($d['type'] === 'percent' && $v > 100) return response()->json(['message' => 'النسبة لازم تكون 100% أو أقل.'], 422);
        $id = DB::transaction(function () use ($d, $v) {
            $id = DB::table('coupon_batches')->insertGetId([
                'name' => trim($d['name']), 'type' => $d['type'], 'value' => $d['type'] === 'open' ? 0 : round($v, 2),
                'max_discount' => $d['type'] === 'amount' ? 0 : round((float) ($d['max_discount'] ?? 0), 2), 'min_total' => round((float) ($d['min_total'] ?? 0), 2),
                'expires_at' => substr($d['expires_at'], 0, 10), 'qty' => $d['qty'], 'created_by' => PosAuth::name(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            Coupons::generate($id, (int) $d['qty']);
            return $id;
        });
        return response()->json(['ok' => true, 'id' => $id]);
    }

    /** أكواد الدفعة (للطباعة والمراجعة) */
    public function codes(int $id)
    {
        $b = DB::table('coupon_batches')->find($id);
        abort_unless($b, 404);
        return response()->json(['batch' => Coupons::info((object) ['code' => ''], $b) + ['id' => $id],
            'codes' => DB::table('coupons')->where('batch_id', $id)->orderBy('id')->get(['code', 'used_at', 'order_no', 'discount', 'used_by'])]);
    }

    public function stop(int $id)
    {
        abort_unless(DB::table('coupon_batches')->where('id', $id)->exists(), 404);
        DB::table('coupon_batches')->where('id', $id)->update(['stopped_at' => now(), 'updated_at' => now()]);
        return response()->json(['ok' => true]);
    }

    /** شاشة البيع: الكود سليم؟ (الخصم الفعلي بيتحسب تاني وقت الحفظ) */
    public function check(Request $r)
    {
        $f = Coupons::find((string) $r->input('code'));
        if (isset($f['error'])) return response()->json(['message' => $f['error']], 422);
        return response()->json(['coupon' => Coupons::info($f['coupon'], $f['batch'])]);
    }
}
