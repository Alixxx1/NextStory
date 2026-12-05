<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * تحليل الفرع كمحلل مالي: صحة الفرع (0-100) + أين الفلوس (مخزون/ديون/نقدية) + راكد/سريع/هيخلص + خطة النهارده والأسبوع،
 * وكل زيارة بتتسجل لقطة يومية (cloud_health) فالخطة بتتغير على حسب اللي اتعمل (حصّل/اشترى/صفّى راكد) من آخر مرة.
 * المصدر: جداول cloud_* اللي الفرع بيرفعها (الأصناف والفواتير وتفاصيلها والأرصدة والنقدية والمصروفات).
 */
class BranchAnalysis
{
    public static function build(string $uuid): array
    {
        $today = now()->toDateString();
        $d30 = now()->subDays(30)->toDateString();
        $d60 = now()->subDays(60)->toDateString();

        // الأصناف (الأحدث بس لو نفس الصنف مكرر بنسخة قديمة)
        $items = DB::table('cloud_items')->where('store_uuid', $uuid)->orderByDesc('local_id')->get(['local_id', 'name', 'barcode', 'qty', 'cost', 'retail_price', 'min_stock', 'unit'])
            ->unique(fn ($i) => trim((string) $i->barcode) !== '' ? trim($i->barcode) . '|' . trim($i->name) : 'i' . $i->local_id)->keyBy('local_id');
        // حركة البيع لكل صنف: آخر 30 يوم (السرعة) وآخر 60 يوم (الراكد)
        $lines = DB::table('cloud_invoice_items')->where('store_uuid', $uuid)->where('deleted', false)->where('invoice_date', '>=', $d60)
            ->groupBy('item_local_id')->selectRaw('item_local_id i, SUM(CASE WHEN invoice_date >= ? THEN qty - returned_qty ELSE 0 END) q30, SUM(qty - returned_qty) q60, SUM(CASE WHEN invoice_date >= ? THEN total ELSE 0 END) r30', [$d30, $d30])
            ->get()->keyBy('i');
        $inv = DB::table('cloud_invoices')->where('store_uuid', $uuid)->where('invoice_date', '>=', $d30)->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'cancelled'))
            ->selectRaw('COALESCE(SUM(net_value),0) s, COALESCE(SUM(profit_total),0) p, COUNT(*) c, COALESCE(SUM(due_amount),0) due')->first();
        $exp = (float) DB::table('cloud_expenses')->where('store_uuid', $uuid)->where('deleted', false)->where('expense_date', '>=', $d30)->sum('amount');
        $cust = DB::table('cloud_parties')->where(['store_uuid' => $uuid, 'kind' => 'customer'])->where('balance', '>', 0)->orderByDesc('balance')->get(['local_id', 'name', 'phone', 'balance']);
        $payable = (float) DB::table('cloud_parties')->where(['store_uuid' => $uuid, 'kind' => 'supplier'])->where('balance', '>', 0)->sum('balance');
        $cash = (float) DB::table('cloud_cash')->where('store_uuid', $uuid)->sum('balance');

        // ===== المؤشرات =====
        $stock = round($items->sum(fn ($i) => max(0, $i->qty) * $i->cost), 2);
        $recv = round((float) $cust->sum('balance'), 2);
        $sales = (float) $inv->s; $profit = (float) $inv->p; $dailySales = $sales / 30; $dailyCogs = max(0, $sales - $profit) / 30;
        $assets = $stock + max(0, $cash) + $recv;
        $capital = round($assets - $payable, 2);
        $recvPct = $assets > 0 ? $recv / $assets * 100 : 0;
        $stockDays = $dailyCogs > 0 ? $stock / $dailyCogs : null;
        $margin = $sales > 0 ? $profit / $sales * 100 : null;
        $expPct = $sales > 0 ? $exp / $sales * 100 : null;
        $creditPct = $sales > 0 ? (float) $inv->due / $sales * 100 : 0;
        $dso = (float) $inv->due > 0 ? $recv / ((float) $inv->due / 30) : null; // أيام تحصيل تقريبية

        // الأصناف: راكد (عنده مخزون ومتباعش 60 يوم) / سريع وهيخلص (هيكفي أقل من أسبوع) / خلصان وبيتباع
        $dead = $fast = $out = $lowMargin = [];
        $revTotal = (float) $lines->sum('r30');
        foreach ($items as $id => $i) {
            $l = $lines[$id] ?? null; $v30 = $l ? max(0, (float) $l->q30) / 30 : 0; $q = (float) $i->qty;
            if ($q > 0 && (!$l || (float) $l->q60 <= 0)) $dead[] = ['n' => $i->name, 'q' => $q, 'v' => round($q * $i->cost, 2), 'u' => $i->unit];
            if ($v30 > 0) {
                $cover = $q > 0 ? $q / $v30 : 0;
                $need = max(0, ceil($v30 * 14 - max(0, $q))); // يكفي أسبوعين
                $row = ['n' => $i->name, 'q' => $q, 'cover' => round($cover, 1), 'need' => $need, 'cost' => round($need * $i->cost, 2), 'u' => $i->unit, 'rev' => round((float) $l->r30, 2)];
                if ($q <= 0) $out[] = $row; elseif ($cover < 7) $fast[] = $row;
            }
            if ($i->cost > 0 && $i->retail_price > 0 && $i->retail_price < $i->cost * 1.08 && $v30 > 0) $lowMargin[] = ['n' => $i->name, 'cost' => (float) $i->cost, 'price' => (float) $i->retail_price, 'm' => round(($i->retail_price / $i->cost - 1) * 100, 1)];
        }
        usort($dead, fn ($a, $b) => $b['v'] <=> $a['v']);
        usort($fast, fn ($a, $b) => $a['cover'] <=> $b['cover'] ?: $b['rev'] <=> $a['rev']);
        usort($out, fn ($a, $b) => $b['rev'] <=> $a['rev']);
        $deadValue = round(array_sum(array_column($dead, 'v')), 2);
        $deadPct = $stock > 0 ? $deadValue / $stock * 100 : 0;
        // تحليل ABC: كام صنف بيعملوا 80% من المبيعات
        $byRev = $lines->sortByDesc('r30')->values(); $acc = 0; $aCount = 0;
        foreach ($byRev as $r) { if ($revTotal <= 0 || $acc >= $revTotal * .8) break; $acc += (float) $r->r30; $aCount++; }

        // ===== الصحة (0-100): كل محور ليه وزن، والأسوأ بياخد أقل =====
        $part = fn ($v, $good, $bad) => $v === null ? .6 : max(0, min(1, ($bad - $v) / ($bad - $good))); // good → 1، bad → 0
        $axes = [
            ['k' => 'recv', 'n' => 'الديون عند العملاء', 'w' => 30, 's' => $part($recvPct, 15, 60), 'v' => round($recvPct, 1) . '% من أصولك'],
            ['k' => 'dead', 'n' => 'البضاعة الراكدة', 'w' => 20, 's' => $part($deadPct, 5, 40), 'v' => round($deadPct, 1) . '% من المخزون'],
            ['k' => 'avail', 'n' => 'توفر الأصناف المطلوبة', 'w' => 20, 's' => $part(count($out) + count($fast) * .5, 0, 15), 'v' => count($out) . ' خلصان · ' . count($fast) . ' هيخلص'],
            ['k' => 'margin', 'n' => 'هامش الربح', 'w' => 15, 's' => $margin === null ? .6 : $part(-$margin, -25, -5), 'v' => $margin === null ? '—' : round($margin, 1) . '%'],
            ['k' => 'cash', 'n' => 'السيولة مقابل الموردين', 'w' => 15, 's' => $payable <= 0 ? 1 : $part(-($cash / $payable), -1.2, -.2), 'v' => $payable > 0 ? 'النقدية تغطي ' . round($cash / $payable * 100) . '% من الموردين' : 'مفيش ديون للموردين'],
        ];
        $score = (int) round(array_sum(array_map(fn ($a) => $a['w'] * $a['s'], $axes)));
        foreach ($axes as &$a) $a['s'] = (int) round($a['s'] * 100);
        unset($a);

        // ===== التوصيات (مرتبة بالأهمية) =====
        $rec = [];
        $topDebt = $cust->take(10)->values();
        if ($recvPct > 30 && $recv > 0) {
            $target = round($recv * .2, 0);
            $rec[] = ['p' => 1, 'icon' => 'hand-holding-dollar', 'title' => 'الديون عند العملاء عالية (' . round($recvPct) . '% من أصولك)', 'impact' => $target,
                'why' => 'فلوسك متجمدة عند العملاء بدل ما تشتغل في بضاعة بتتباع. ' . ($dso ? 'التحصيل بياخد حوالي ' . round($dso) . ' يوم.' : ''),
                'do' => 'حصّل 20% (' . number_format($target) . ' ج) الأسبوع ده من أكبر ' . min(10, $topDebt->count()) . ' عملاء، وحط حد للآجل للعملاء اللي رصيدهم كبير، والبيع الجديد ليهم نقدي أو بمقدم.'];
        }
        if ($deadPct > 12 && $deadValue > 0) {
            $rec[] = ['p' => 2, 'icon' => 'box-archive', 'title' => count($dead) . ' صنف راكد بقيمة ' . number_format($deadValue) . ' ج', 'impact' => round($deadValue * .5),
                'why' => 'بضاعة ما اتباعش منها حاجة شهرين: فلوس واقفة على الرف.', 'do' => 'اعمل عرض (خصم 10-20% أو حزمة مع صنف سريع) على أكبر 10 أصناف، ووقف شرا أي صنف منهم لحد ما يخلص.'];
        }
        if ($out || $fast) {
            $budget = round(array_sum(array_column(array_slice(array_merge($out, $fast), 0, 15), 'cost')), 0);
            $rec[] = ['p' => $out ? 1 : 2, 'icon' => 'cart-plus', 'title' => (count($out) ? count($out) . ' صنف بيتباع وخلصان' : '') . (count($out) && count($fast) ? ' · ' : '') . (count($fast) ? count($fast) . ' صنف هيخلص خلال أسبوع' : ''), 'impact' => round(array_sum(array_column($out, 'rev')) / 4),
                'why' => 'الأصناف دي هي اللي بتجيب فلوس، وكل يوم وهي خلصانة مبيعات ضايعة.', 'do' => 'اطلب الكميات المقترحة (تكفي أسبوعين) بميزانية حوالي ' . number_format($budget) . ' ج.'];
        }
        if ($stockDays !== null && $stockDays > 90) $rec[] = ['p' => 2, 'icon' => 'warehouse', 'title' => 'المخزون كبير على البيع (' . round($stockDays) . ' يوم)', 'impact' => round(($stockDays - 60) * $dailyCogs),
            'why' => 'المخزون بيكفي أكتر من 3 شهور بيع.', 'do' => 'قلل المشتريات للأصناف البطيئة، واشتري الأصناف السريعة بس (' . $aCount . ' صنف بيعملوا 80% من مبيعاتك).'];
        if ($stockDays !== null && $stockDays < 12) $rec[] = ['p' => 2, 'icon' => 'warehouse', 'title' => 'المخزون قليل على البيع (' . round($stockDays) . ' يوم بس)', 'impact' => round(20 * $dailyCogs),
            'why' => 'أي تأخير من المورد هيوقف البيع.', 'do' => 'زوّد مخزون الأصناف السريعة (' . $aCount . ' صنف) لحد ما يكفي 3-4 أسابيع.'];
        if ($payable > 0 && $cash < $payable * .3) $rec[] = ['p' => 2, 'icon' => 'truck-field', 'title' => 'النقدية أقل بكتير من ديون الموردين', 'impact' => round($payable - $cash),
            'why' => 'عليك ' . number_format($payable) . ' ج للموردين والنقدية ' . number_format($cash) . ' ج.', 'do' => 'رتّب مواعيد دفع للموردين على الأسابيع الجاية، وأولوية التحصيل من العملاء قبل أي شرا جديد غير ضروري.'];
        if ($lowMargin) $rec[] = ['p' => 3, 'icon' => 'tags', 'title' => count($lowMargin) . ' صنف بيتباع بهامش ضعيف جداً', 'impact' => null,
            'why' => 'سعر البيع قريب من التكلفة (أقل من 8%).', 'do' => 'راجع أسعارهم: ' . implode('، ', array_slice(array_column($lowMargin, 'n'), 0, 5)) . '.'];
        if ($expPct !== null && $expPct > 15) $rec[] = ['p' => 3, 'icon' => 'receipt', 'title' => 'المصروفات ' . round($expPct) . '% من المبيعات', 'impact' => round($exp * .1),
            'why' => 'المصروفات بتاكل جزء كبير من الربح.', 'do' => 'راجع أكبر بنود المصروفات وحاول تقلل 10%.'];
        usort($rec, fn ($a, $b) => $a['p'] <=> $b['p']);

        // ===== خطة النهارده (حاجات محددة بالأسامي) وخطة الأسبوع (أرقام مستهدفة) =====
        $todayPlan = [];
        foreach ($topDebt->take(5) as $c) $todayPlan[] = ['k' => 'debt:' . $c->local_id, 'icon' => 'phone', 'text' => 'كلّم ' . $c->name . ($c->phone ? ' (' . $c->phone . ')' : '') . ' وحصّل جزء من ' . number_format($c->balance) . ' ج', 'v' => (float) $c->balance];
        foreach (array_slice(array_merge($out, $fast), 0, 5) as $f) $todayPlan[] = ['k' => 'buy:' . $f['n'], 'icon' => 'cart-plus', 'text' => 'اطلب ' . $f['need'] . ' ' . ($f['u'] ?: '') . ' من ' . $f['n'] . ($f['q'] <= 0 ? ' (خلصان)' : ' (يكفي ' . $f['cover'] . ' يوم)'), 'v' => $f['q']];
        foreach (array_slice($dead, 0, 3) as $x) $todayPlan[] = ['k' => 'dead:' . $x['n'], 'icon' => 'percent', 'text' => 'اعمل عرض على ' . $x['n'] . ' (راكد بقيمة ' . number_format($x['v']) . ' ج)', 'v' => $x['q']];
        $week = [
            ['n' => 'الديون عند العملاء', 'from' => $recv, 'to' => round($recv * .85), 'good' => 'down'],
            ['n' => 'قيمة البضاعة الراكدة', 'from' => $deadValue, 'to' => round($deadValue * .8), 'good' => 'down'],
            ['n' => 'أصناف بتتباع وخلصانة', 'from' => count($out), 'to' => 0, 'good' => 'down'],
            ['n' => 'صحة الفرع', 'from' => $score, 'to' => min(100, $score + 8), 'good' => 'up'],
        ];

        return ['score' => $score, 'axes' => $axes, 'recommendations' => $rec, 'today' => $todayPlan, 'week' => $week,
            'kpi' => ['capital' => $capital, 'stock' => $stock, 'cash' => round($cash, 2), 'receivable' => $recv, 'payable' => round($payable, 2), 'recv_pct' => round($recvPct, 1),
                'sales30' => round($sales, 2), 'profit30' => round($profit, 2), 'margin' => $margin === null ? null : round($margin, 1), 'expenses30' => round($exp, 2), 'exp_pct' => $expPct === null ? null : round($expPct, 1),
                'stock_days' => $stockDays === null ? null : round($stockDays), 'dso' => $dso === null ? null : round($dso), 'credit_pct' => round($creditPct, 1), 'orders30' => (int) $inv->c,
                'dead_value' => $deadValue, 'dead_pct' => round($deadPct, 1), 'a_items' => $aCount, 'items' => $items->count()],
            'mix' => ['stock' => $stock, 'cash' => max(0, round($cash, 2)), 'receivable' => $recv],
            'debtors' => $topDebt->map(fn ($c) => ['id' => $c->local_id, 'n' => $c->name, 'ph' => $c->phone, 'b' => (float) $c->balance])->all(),
            'reorder' => array_slice(array_merge($out, $fast), 0, 20), 'dead' => array_slice($dead, 0, 20), 'low_margin' => array_slice($lowMargin, 0, 10)];
    }

    /** لقطة النهارده (مرة في اليوم بتتحدث) + مقارنة بآخر لقطة قبل النهارده: اتغير إيه وإيه اللي اتعمل من الخطة */
    public static function progress(string $uuid, array $a): array
    {
        $today = now()->toDateString();
        $prev = DB::table('cloud_health')->where('store_uuid', $uuid)->where('day', '<', $today)->orderByDesc('day')->first();
        $snap = ['score' => $a['score'], 'receivable' => $a['kpi']['receivable'], 'dead_value' => $a['kpi']['dead_value'], 'stock' => $a['kpi']['stock'], 'cash' => $a['kpi']['cash'],
            'payable' => $a['kpi']['payable'], 'out' => count(array_filter($a['reorder'], fn ($r) => $r['q'] <= 0)), 'plan' => json_encode($a['today'], JSON_UNESCAPED_UNICODE),
            'debtors' => json_encode(array_column($a['debtors'], 'b', 'id')), 'updated_at' => now()];
        DB::table('cloud_health')->updateOrInsert(['store_uuid' => $uuid, 'day' => $today], $snap + ['created_at' => now()]);
        if (!$prev) return ['since' => null, 'changes' => [], 'done' => []];
        $ch = fn ($n, $from, $to, $goodDown) => ['n' => $n, 'from' => (float) $from, 'to' => (float) $to, 'delta' => round($to - $from, 2), 'good' => $goodDown ? $to <= $from : $to >= $from];
        $changes = [$ch('صحة الفرع', $prev->score, $a['score'], false), $ch('الديون عند العملاء', $prev->receivable, $a['kpi']['receivable'], true),
            $ch('البضاعة الراكدة', $prev->dead_value, $a['kpi']['dead_value'], true), $ch('النقدية', $prev->cash, $a['kpi']['cash'], false), $ch('عليك للموردين', $prev->payable, $a['kpi']['payable'], true)];
        // من خطة المرة اللي فاتت: عميل رصيده قلّ = اتحصّل، صنف كان خلصان/هيخلص ومخزونه زاد = اتشرى
        $done = [];
        $oldDebt = json_decode((string) $prev->debtors, true) ?: [];
        $nowDebt = array_column($a['debtors'], 'b', 'id');
        foreach (json_decode((string) $prev->plan, true) ?: [] as $t) {
            if (str_starts_with($t['k'], 'debt:')) {
                $id = substr($t['k'], 5); $was = (float) ($oldDebt[$id] ?? 0);
                $now = (float) ($nowDebt[$id] ?? DB::table('cloud_parties')->where(['store_uuid' => $uuid, 'kind' => 'customer', 'local_id' => $id])->value('balance') ?? 0);
                if ($now < $was - .5) $done[] = ['text' => $t['text'], 'result' => 'اتحصّل ' . number_format($was - $now) . ' ج'];
            } elseif (str_starts_with($t['k'], 'buy:')) {
                $q = DB::table('cloud_items')->where('store_uuid', $uuid)->where('name', substr($t['k'], 4))->orderByDesc('local_id')->value('qty');
                if ($q !== null && (float) $q > (float) $t['v'] + .0005) $done[] = ['text' => $t['text'], 'result' => 'المخزون بقى ' . (float) $q];
            } elseif (str_starts_with($t['k'], 'dead:')) {
                $q = DB::table('cloud_items')->where('store_uuid', $uuid)->where('name', substr($t['k'], 5))->orderByDesc('local_id')->value('qty');
                if ($q !== null && (float) $q < (float) $t['v'] - .0005) $done[] = ['text' => $t['text'], 'result' => 'اتباع منه ' . ((float) $t['v'] - (float) $q)];
            }
        }
        return ['since' => $prev->day, 'changes' => $changes, 'done' => $done];
    }
}
