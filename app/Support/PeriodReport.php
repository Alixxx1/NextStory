<?php

namespace App\Support;

use App\Http\Controllers\Reports\WorkReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * تقرير الفترة / الجرد المالي: كسبت ولا خسرت من يوم لحد يوم.
 * المخزن من دفتر حركات الأصناف بتكلفة كل حركة وقتها (المتوسط المرجح بيتحسب بالعكس من تكلفة النهارده)،
 * والنقدية والعملاء والموردين بتاريخ أي يوم، والأرباح من التقرير الشامل لنفس الفترة (نفس القواعد بالظبط).
 */
class PeriodReport
{
    public const FLOWS = ['pur', 'pur_ret', 'cogs', 'sal_ret', 'adj', 'other'];

    public static function build(?string $from = null, ?string $to = null): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
        $today = now()->toDateString();
        $first = substr((string) DB::table('item_movements')->min(DB::raw('COALESCE(moved_at, created_at)')), 0, 10) ?: $today;
        $from = $ok($from) ?: $first;
        $to = $ok($to) ?: $today;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $before = date('Y-m-d', strtotime("$from -1 day"));
        $days = [];
        for ($d = $from; $d <= $to && count($days) < 1500; $d = date('Y-m-d', strtotime("$d +1 day"))) {
            $days[] = $d;
        }

        $stock = self::stock($from, $to, $to >= $today);
        $cash = self::money(self::cashSources(), $from, $to, (float) DB::table('safes')->whereNull('deleted_at')->sum('opening_balance'));
        [$custSrc, $supSrc] = self::partySources();
        $cust = self::money($custSrc, $from, $to, (float) DB::table('customers')->whereNull('deleted_at')->sum('opening_balance'), 'customers', $before);
        $sup = self::money($supSrc, $from, $to, (float) DB::table('suppliers')->whereNull('deleted_at')->sum('opening_balance'), 'suppliers', $before);

        $cr = app(WorkReportController::class)->comprehensiveDataApi(new Request(['period' => 'custom', 'from' => $from, 'to' => $to]))->getData(true);
        $p = $cr['profits'];
        $safeTx = DB::table('safe_transactions as t')->join('safes as s', 's.id', '=', 't.safe_id')->whereIn('t.type', ['deposit', 'withdraw'])
            ->whereDate('t.tx_date', '>=', $from)->whereDate('t.tx_date', '<=', $to)->orderBy('t.id')->get(['t.tx_date', 't.type', 't.amount', 't.statement', 't.user_name', 's.name']);
        $deposits = (float) $safeTx->where('type', 'deposit')->sum('amount');
        $withdrawals = (float) $safeTx->where('type', 'withdraw')->sum('amount');

        $cap = fn ($k) => round($stock[$k] + $cash[$k] + $cust[$k] - $sup[$k], 2);
        $capStart = $cap('start');
        $capEnd = round($stock['actual'] + $cash['end'] + $cust['end'] - $sup['end'], 2);
        // تكلفة اتباعت من رصيد بالسالب (اتخصمت من الربح ومش من المخزن)، الخوارج (فلوس من غير تكلفة متسجلة)، وبضاعة دخلت/خرجت من غير فاتورة (رصيد افتتاحي/أوامر/تصنيع)
        $explained = round($p['netProfit'] + $deposits - $withdrawals - $cr['expenses']['capital'] + $stock['diff'] + $p['externalSales'] + $stock['other'], 2);

        // يوم بيوم: المخزن والنقدية والعملاء والموردين ورأس المال
        $run = ['s' => $stock['start'], 'c' => $cash['start'], 'r' => $cust['start'], 'p' => $sup['start']];
        $series = array_map(function ($d) use (&$run, $stock, $cash, $cust, $sup) {
            $run['s'] += $stock['days'][$d] ?? 0;
            $run['c'] += $cash['days'][$d] ?? 0;
            $run['r'] += $cust['days'][$d] ?? 0;
            $run['p'] += $sup['days'][$d] ?? 0;
            return [$d, round($run['s'], 2), round($run['c'], 2), round($run['r'], 2), round($run['p'], 2), round($run['s'] + $run['c'] + $run['r'] - $run['p'], 2)];
        }, $days);
        unset($stock['days'], $cash['days'], $cust['days'], $sup['days']);

        return [
            'range' => ['from' => $from, 'to' => $to, 'first' => $first, 'today' => $today, 'live' => $to >= $today],
            'stock' => $stock,
            'profit' => $p + ['netSales' => $cr['sales']['netSales'], 'grossSales' => $cr['sales']['grossSales'], 'salesReturns' => $cr['sales']['returns'], 'capitalExpenses' => $cr['expenses']['capital']],
            'cash' => $cash,
            'customers' => $cust,
            'suppliers' => $sup,
            'capital' => [
                'start' => $capStart, 'end' => $capEnd, 'change' => round($capEnd - $capStart, 2),
                'profit' => $p['netProfit'], 'deposits' => round($deposits, 2), 'withdrawals' => round($withdrawals, 2), 'capitalExpenses' => $cr['expenses']['capital'],
                'stockDiff' => $stock['diff'], 'external' => round($p['externalSales'], 2), 'goods' => $stock['other'], 'explained' => $explained, 'unexplained' => round($capEnd - $capStart - $explained, 2),
            ],
            'series' => $series,
            'plDays' => self::plDays($from, $to),
            'expenses' => DB::table('expenses')->whereNull('deleted_at')->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
                ->selectRaw('account_name a, department_name d, SUM(amount) v, COUNT(*) n')->groupBy('account_name', 'department_name')->orderByDesc('v')->get(),
            'safeTx' => $safeTx,
        ];
    }

    /** بند الحركة في معادلة المخزن حسب نوعها (الأدق الأول) */
    private static function cat(string $type): string
    {
        foreach (['other' => ['استيراد', 'افتتاحي'], 'pur_ret' => ['مرتجع مشتريات'], 'pur' => ['مشتريات'], 'sal_ret' => ['مرتجع مبيعات'], 'cogs' => ['مبيعات'], 'adj' => ['تسوية', 'جرد', 'تصفير']] as $k => $words) {
            foreach ($words as $w) {
                if (str_contains($type, $w)) {
                    return $k;
                }
            }
        }
        return 'other';
    }

    /** المخزن: أول المدة + بنود الحركة = آخر المدة، لكل صنف وللكل، والتغير اليومي في القيمة */
    private static function stock(string $from, string $to, bool $live): array
    {
        $start = "$from 00:00:00";
        $end = "$to 23:59:59";
        $items = DB::table('items')->get(['id', 'name', 'qty', 'avg_cost', 'last_buy_price', 'deleted_at'])->keyBy('id');
        $tot = array_fill_keys(['start', 'end', 'res', ...self::FLOWS], 0.0);
        $rows = $days = $memo = [];
        $seen = [];
        $flush = function ($id, array $moves) use ($items, $start, $end, &$tot, &$rows, &$days, &$memo, &$seen) {
            if (!($it = $items[$id] ?? null)) {
                return;
            }
            $seen[$id] = true;
            $val = fn ($q, $a) => max(0, $q) * $a;
            $q = (float) $it->qty;
            $a = (float) $it->avg_cost > 0 ? (float) $it->avg_cost : (float) $it->last_buy_price;
            // للخلف من رصيد وتكلفة النهارده: الكمية والتكلفة قبل كل حركة (عكس المتوسط المرجح عند الشراء والدمج)
            for ($i = count($moves) - 1; $i >= 0; $i--) {
                $m = $moves[$i];
                $d = $m->in_qty - $m->out_qty;
                $m->qa = $q;
                $m->aa = $a;
                $m->cat = $memo[$m->type] ??= self::cat($m->type);
                $m->w = $m->cat === 'pur' || str_contains($m->type, 'دمج صنف');
                $q -= $d;
                $q0 = max(0, $q);
                if ($m->w && $q0 > 0.0005) {
                    $a = max(0, ($a * ($q0 + $d) - $d * $m->price) / $q0);
                }
                $m->qb = $q;
                $m->ab = $a;
            }
            $r = ['sq' => $q, 'start' => $val($q, $a), 'eq' => $q, 'end' => $val($q, $a), 'res' => 0.0] + array_fill_keys(self::FLOWS, 0.0);
            foreach ($moves as $m) {
                if ($m->t > $end) {
                    break;
                }
                $va = $val($m->qa, $m->aa);
                if ($m->t < $start) {
                    [$r['sq'], $r['start']] = [$m->qa, $va];
                } else {
                    // الشراء بسعره والباقي بالتكلفة وقت الحركة؛ الفرق (رصيد بالسالب/تقريب/تكلفة اتغيرت يدوي) بيروح لـ res
                    $flow = ($m->in_qty - $m->out_qty) * ($m->w ? $m->price : $m->ab);
                    $r[$m->cat] += $flow;
                    $r['res'] += $va - $val($m->qb, $m->ab) - $flow;
                    $day = substr($m->t, 0, 10);
                    $days[$day] = ($days[$day] ?? 0) + $va - $val($m->qb, $m->ab);
                }
                [$r['eq'], $r['end']] = [$m->qa, $va];
            }
            foreach ($tot as $k => $_) {
                $tot[$k] += $r[$k];
            }
            if (abs($r['start']) + abs($r['end']) + array_sum(array_map('abs', array_intersect_key($r, array_flip(self::FLOWS)))) > 0.004) {
                $rows[] = [$it->name . ($it->deleted_at ? ' (محذوف)' : ''), round($r['sq'], 3), round($r['start'], 2), ...array_map(fn ($k) => round($r[$k], 2), self::FLOWS), round($r['res'], 2), round($r['eq'], 3), round($r['end'], 2)];
            }
        };

        $cur = null;
        $buf = [];
        foreach (DB::table('item_movements')->selectRaw('item_id, type, in_qty, out_qty, price, COALESCE(moved_at, created_at) as t')->orderBy('item_id')->orderBy('id')->cursor() as $m) {
            if ($m->item_id != $cur) {
                $cur !== null && $flush($cur, $buf);
                [$cur, $buf] = [$m->item_id, []];
            }
            [$m->in_qty, $m->out_qty, $m->price, $m->t] = [(float) $m->in_qty, (float) $m->out_qty, (float) $m->price, (string) $m->t];
            $buf[] = $m;
        }
        $cur !== null && $flush($cur, $buf);
        foreach ($items as $id => $_) {
            isset($seen[$id]) || $flush($id, []);
        }

        $computed = $tot['start'] + array_sum(array_intersect_key($tot, array_flip(self::FLOWS)));
        // لو الفترة لحد النهارده: الفعلي = الكمية × التكلفة دلوقتي (نفس رقم التقرير الشامل)، وإلا الدفتر يوم النهاية
        $actual = $live ? (float) DB::table('items')->whereNull('deleted_at')->where('qty', '>', 0)
            ->selectRaw('COALESCE(SUM(qty * (CASE WHEN avg_cost > 0 THEN avg_cost ELSE last_buy_price END)), 0) v')->value('v') : $tot['end'];
        usort($rows, fn ($x, $y) => $y[11] <=> $x[11]);

        return array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $tot) + [
            'computed' => round($computed, 2), 'actual' => round($actual, 2), 'diff' => round($actual - $computed, 2),
            'items' => $rows, 'days' => $days,
        ];
    }

    /** مصادر النقدية: [العنوان، الاستعلام، القيمة بإشارتها، عمود التاريخ] */
    private static function cashSources(): array
    {
        $t = fn ($table) => fn () => DB::table($table)->whereNull('deleted_at');
        return [
            'sales' => ['المحصّل في فواتير البيع', $t('sales_invoices'), 'paid_amount', 'invoice_date'],
            'sales_ret' => ['المردود للعملاء في المرتجعات', fn () => self::salesReturns(), '-r.cash_refund', 'r.return_date'],
            'cust' => ['سندات العملاء (قبض − صرف)', $t('customer_transactions'), "CASE type WHEN 'payment' THEN amount WHEN 'refund' THEN -amount ELSE 0 END", 'transaction_date'],
            'pur' => ['المدفوع في فواتير الشراء', $t('purchase_invoices'), '-paid', 'invoice_date'],
            'pur_ret' => ['المسترد نقداً من مرتجعات الشراء', $t('purchase_returns'), 'cash_refund', 'return_date'],
            'sup' => ['سندات الموردين (دفع − تحصيل)', $t('supplier_transactions'), "CASE WHEN type = 'payment' THEN -amount WHEN type IN ('collection', 'refund') THEN amount ELSE 0 END", 'transaction_date'],
            'exp' => ['المصروفات', $t('expenses'), '-amount', 'expense_date'],
            'dep' => ['إيداع في الخزائن', fn () => DB::table('safe_transactions')->where('type', 'deposit'), 'amount', 'tx_date'],
            'wd' => ['سحب من الخزائن', fn () => DB::table('safe_transactions')->where('type', 'withdraw'), '-amount', 'tx_date'],
        ];
    }

    /** حساب العميل/المورد بنفس معادلة recalculate (موجب = عليه / علينا) */
    private static function partySources(): array
    {
        $t = fn ($table) => fn () => DB::table("$table as x")->whereNull('x.deleted_at');
        return [[
            'inv' => ['فواتير البيع (الباقي)', $t('sales_invoices'), 'x.net_value - x.paid_amount', 'x.invoice_date', 'x.customer_id'],
            'ret' => ['المرتجعات على الحساب', fn () => self::salesReturns(), '-(r.total - r.cash_refund)', 'r.return_date', 'r.customer_id'],
            'tx' => ['سندات وتسويات', $t('customer_transactions'), "CASE x.type WHEN 'refund' THEN x.amount WHEN 'payment' THEN -x.amount WHEN 'settlement' THEN -x.amount ELSE 0 END", 'x.transaction_date', 'x.customer_id'],
        ], [
            'inv' => ['فواتير الشراء (الباقي)', $t('purchase_invoices'), 'x.total - x.paid', 'x.invoice_date', 'x.supplier_id'],
            'ret' => ['المرتجعات على الحساب', $t('purchase_returns'), '-x.account_deduction', 'x.return_date', 'x.supplier_id'],
            'tx' => ['سندات وتسويات', $t('supplier_transactions'), "CASE WHEN x.type = 'payment' THEN -x.amount WHEN x.type IN ('collection', 'refund') THEN x.amount WHEN x.type = 'settlement' THEN (CASE WHEN x.direction = 'debit' THEN -x.amount ELSE x.amount END) ELSE 0 END", 'x.transaction_date', 'x.supplier_id'],
        ]];
    }

    private static function salesReturns()
    {
        return DB::table('sales_returns as r')->join('sales_invoices as si', 'si.id', '=', 'r.sales_invoice_id')->whereNull('r.deleted_at')->whereNull('si.deleted_at');
    }

    /** رصيد بتاريخ: أول المدة + كل مصدر قبل البداية، وحركة الفترة لكل مصدر، والتغير اليومي؛ ومع $party رصيد كل طرف أول وآخر الفترة */
    private static function money(array $src, string $from, string $to, float $opening, ?string $party = null, ?string $before = null): array
    {
        $q = function (array $s, string $key, ?string $until = null) use ($party) {
            $query = $s[1]()->selectRaw("$key as k, SUM({$s[2]}) as v")->groupByRaw($key);
            $party && $query->join("$party as pp", 'pp.id', '=', $s[4])->whereNull('pp.deleted_at');
            $until && $query->whereDate($s[3], '<=', $until);
            return $query->pluck('v', 'k');
        };
        $out = ['start' => $opening, 'parts' => [], 'days' => []];
        foreach ($src as $k => $s) {
            $in = 0.0;
            foreach ($q($s, "DATE({$s[3]})") as $day => $v) {
                $day = substr((string) $day, 0, 10);
                if ($day < $from) {
                    $out['start'] += $v;
                } elseif ($day <= $to) {
                    $in += $v;
                    $out['days'][$day] = ($out['days'][$day] ?? 0) + $v;
                }
            }
            $out['parts'][] = [$k, $s[0], round($in, 2)];
        }
        $out['end'] = round($out['start'] + array_sum(array_column($out['parts'], 2)), 2);
        $out['start'] = round($out['start'], 2);
        if ($party) {
            $bal = fn ($until) => collect($src)->reduce(function ($acc, $s) use ($q, $until) {
                foreach ($q($s, $s[4], $until) as $id => $v) {
                    $acc[$id] = ($acc[$id] ?? 0) + $v;
                }
                return $acc;
            }, DB::table($party)->whereNull('deleted_at')->pluck('opening_balance', 'id')->map(fn ($v) => (float) $v)->all());
            [$s, $e] = [$bal($before), $bal($to)];
            $names = DB::table($party)->whereNull('deleted_at')->selectRaw('id, ' . ($party === 'suppliers' ? "COALESCE(NULLIF(company, ''), contact)" : 'name') . ' as n')->pluck('n', 'id');
            $out['list'] = collect($e)->map(fn ($v, $id) => [$names[$id] ?? "#$id", round($s[$id] ?? 0, 2), round($v, 2)])
                ->filter(fn ($r) => abs($r[1]) + abs($r[2]) > 0.004)->sortByDesc(fn ($r) => abs($r[2]))->values()->take(500);
        }
        return $out;
    }

    /** الأرباح يوم بيوم (بنفس قواعد التقرير الشامل، مجموعها = صافي الربح) */
    private static function plDays(string $from, string $to): array
    {
        $g = fn ($query, $col, $sel) => $query->whereDate($col, '>=', $from)->whereDate($col, '<=', $to)->selectRaw("DATE($col) d, $sel")->groupByRaw("DATE($col)")->get()->keyBy(fn ($r) => substr($r->d, 0, 10));
        $s = $g(DB::table('sales_invoices')->whereNull('deleted_at'), 'invoice_date', 'SUM(net_value) v, SUM(profit_total) p, SUM(service_fee) f');
        $r = $g(self::salesReturns(), 'r.return_date', 'SUM(r.total) v');
        $e = $g(DB::table('expenses')->whereNull('deleted_at')->where('account_name', 'not like', '%تأسيس%'), 'expense_date', 'SUM(amount) v');
        $a = \Illuminate\Support\Facades\Schema::hasTable('stock_adjustments') // الجدول بيتعمل مع أول تسوية بس
            ? $g(DB::table('stock_adjustments')->whereNull('deleted_at'), 'adjustment_date', 'SUM(deficit_cost) df, SUM(surplus_cost) sp') : collect();
        $days = collect([$s, $r, $e, $a])->flatMap(fn ($c) => $c->keys())->unique()->sort()->values();
        return $days->map(function ($d) use ($s, $r, $e, $a) {
            $row = [$d, (float) ($s[$d]->v ?? 0), (float) ($r[$d]->v ?? 0), (float) ($s[$d]->p ?? 0), (float) ($s[$d]->f ?? 0), (float) ($e[$d]->v ?? 0), abs((float) ($a[$d]->df ?? 0)), (float) ($a[$d]->sp ?? 0)];
            $row[] = $row[3] + $row[4] - $row[5] - $row[6] + $row[7];
            return array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $row);
        })->all();
    }
}
