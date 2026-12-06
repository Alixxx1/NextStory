<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Support\Money;
use App\Support\PosAuth;
use App\Support\Sequence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * الطيارين وتسليم طلبات التوصيل لهم.
 * محاسبياً: الفاتورة اتسجلت نقدي بإجماليها، والطيار بيرجّع الصافي بعد عمولته،
 * فالعمولة بتتسجل مصروف من الدرج (مصروفات تشغيل ← التوصيل ← عمولة طيار) فيتظبط الدرج والأرباح تلقائياً.
 */
class DeliveryRunController extends Controller
{
    public function ridersPage()
    {
        return view('admin.riders');
    }

    public function riders()
    {
        $stats = DB::table('delivery_runs')->groupBy('rider_id')
            ->selectRaw('rider_id, count(*) runs, sum(orders_count) orders, sum(commission_total) commission, max(created_at) last_at')
            ->get()->keyBy('rider_id');

        return response()->json(['riders' => DB::table('delivery_riders')->orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn ($r) => $this->rider($r) + [
                'runs' => (int) ($stats[$r->id]->runs ?? 0),
                'orders' => (int) ($stats[$r->id]->orders ?? 0),
                'commission' => (float) ($stats[$r->id]->commission ?? 0),
                'lastAt' => $stats[$r->id]->last_at ?? null,
            ])]);
    }

    public function saveRider(Request $request)
    {
        $d = $request->validate([
            'id' => 'nullable|integer|exists:delivery_riders,id',
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'national_id' => 'nullable|string|max:20',
            'default_commission' => 'nullable|numeric|min:0|max:100000',
            'notes' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);
        $row = [
            'name' => trim($d['name']), 'phone' => trim($d['phone'] ?? ''), 'national_id' => trim($d['national_id'] ?? ''),
            'default_commission' => round((float) ($d['default_commission'] ?? 0), 2), 'notes' => trim($d['notes'] ?? ''),
            'is_active' => $d['is_active'] ?? true, 'updated_at' => now(),
        ];
        $dup = DB::table('delivery_riders')->where('name', $row['name'])->when($d['id'] ?? null, fn ($q, $id) => $q->where('id', '!=', $id))->exists();
        if ($dup) {
            return response()->json(['ok' => false, 'message' => 'في طيار مسجل بنفس الاسم.'], 422);
        }
        $id = $d['id'] ?? null;
        $id ? DB::table('delivery_riders')->where('id', $id)->update($row) : $id = DB::table('delivery_riders')->insertGetId($row + ['created_at' => now()]);

        return response()->json(['ok' => true, 'rider' => $this->rider(DB::table('delivery_riders')->find($id))]);
    }

    public function runs(Request $request)
    {
        $day = fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($k)) ? $request->query($k) : null;
        [$from, $to] = [$day('date') ?? $day('from'), $day('date') ?? $day('to')];
        $query = DB::table('delivery_runs')->when($request->integer('rider_id'), fn ($q, $id) => $q->where('rider_id', $id))
            ->when($request->query('shift') === 'open', fn ($q) => $q->where('shift_id', (int) DB::table('pos_shifts')->where('status', 'open')->max('id')))
            ->when($from, fn ($q) => $q->where('created_at', '>=', "{$from} 00:00:00"))->when($to, fn ($q) => $q->where('created_at', '<=', "{$to} 23:59:59"));
        // بحث برقم الطلب (أو كود الطيار المطبوع 99 + الرقم 8 خانات)
        $order = preg_replace('/\D/', '', strtr((string) $request->query('order'), ['٠' => 0, '١' => 1, '٢' => 2, '٣' => 3, '٤' => 4, '٥' => 5, '٦' => 6, '٧' => 7, '٨' => 8, '٩' => 9]));
        if (strlen($order) === 10 && str_starts_with($order, '99')) $order = ltrim(substr($order, 2), '0');
        if ($order !== '') $query->whereIn('id', DB::table('delivery_run_items')->where('order_no', $order)->select('run_id'));
        // الملخص من كل التسليمات (مش من الـ 500 المعروضين بس)
        $sums = 'count(*) runs, sum(orders_count) orders, sum(orders_total) total, sum(collect_total) collect, sum(commission_total) commission, sum(net_total) net';
        $row = fn ($r) => array_map('floatval', ['runs' => $r->runs, 'orders' => $r->orders, 'total' => $r->total, 'collect' => $r->collect, 'commission' => $r->commission, 'net' => $r->net]);
        $riders = (clone $query)->groupBy('rider_id')->selectRaw("rider_id, max(rider_name) name, max(rider_phone) phone, {$sums}")->orderByDesc('orders')->get();
        $days = (clone $query)->groupByRaw('date(created_at)')->selectRaw("date(created_at) day, {$sums}")->orderBy('day')->get();
        $list = $query->orderByDesc('id')->limit(500)->get();

        return response()->json([
            'runs' => $this->formatRuns($list), 'more' => $riders->sum('runs') > $list->count(),
            'summary' => $riders->map(fn ($r) => ['riderId' => (int) $r->rider_id, 'name' => $r->name, 'phone' => $r->phone] + $row($r)),
            'days' => $days->map(fn ($r) => ['day' => (string) $r->day] + $row($r)),
        ]);
    }

    /** التسليمات بطلباتها (للسجل ولكشف الطيار المطبوع) */
    private function formatRuns($runs): array
    {
        $items = DB::table('delivery_run_items as i')->join('sales_invoices as s', 's.id', '=', 'i.sales_invoice_id')
            ->whereIn('i.run_id', $runs->pluck('id'))->orderBy('i.id')->get(['i.run_id', 'i.order_no', 'i.amount', 'i.collect', 'i.commission', 's.customer_name', 's.customer_address'])
            ->groupBy('run_id');

        // رقم الطلعة لكل طيار في يومه (أول تسليم في اليوم = طلعة 1)
        $trip = [];
        if ($runs->isNotEmpty()) {
            $n = [];
            DB::table('delivery_runs')->whereIn('rider_id', $runs->pluck('rider_id')->unique())
                ->whereBetween('created_at', [substr((string) $runs->min('created_at'), 0, 10) . ' 00:00:00', substr((string) $runs->max('created_at'), 0, 10) . ' 23:59:59'])
                ->orderBy('id')->get(['id', 'rider_id', 'created_at'])->each(function ($x) use (&$n, &$trip) { $k = $x->rider_id . '|' . substr((string) $x->created_at, 0, 10); $trip[$x->id] = $n[$k] = ($n[$k] ?? 0) + 1; });
        }
        return $runs->map(fn ($r) => [
            'id' => (int) $r->id, 'runNo' => (int) $r->run_no, 'trip' => $trip[$r->id] ?? 1, 'riderName' => $r->rider_name, 'riderPhone' => $r->rider_phone,
            'ordersCount' => (int) $r->orders_count, 'ordersTotal' => (float) $r->orders_total, 'collectTotal' => (float) $r->collect_total,
            'commission' => (float) $r->commission_total, 'net' => (float) $r->net_total, 'notes' => $r->notes,
            'createdBy' => $r->created_by, 'createdAt' => (string) $r->created_at,
            'orders' => ($items[$r->id] ?? collect())->map(fn ($i) => [
                'orderNo' => $i->order_no, 'amount' => (float) $i->amount, 'collect' => (float) $i->collect, 'commission' => (float) $i->commission,
                'customerName' => $i->customer_name, 'customerAddress' => $i->customer_address,
            ])->values(),
        ])->values()->all();
    }

    /** طلبات التوصيل بتاعة النهارده اللي لسه ما اتسلمتش لطيار (للتسليم اليدوي بدون سكان) */
    public function pending()
    {
        $rows = DB::table('sales_invoices as s')->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->where('s.order_type', 'توصيل')->where('s.status', 'closed')->whereNull('s.cancelled_at')->whereNull('s.delivery_run_id')
            ->whereDate('s.created_at', now()->toDateString())->orderByDesc('s.id')->limit(200)
            ->get(['s.order_no', 's.customer_name', 's.customer_address', 's.customer_zone', 's.net_value', 's.created_at', 'c.code']);

        return response()->json(['orders' => $rows->map(fn ($r) => [
            'orderNo' => $r->order_no, 'customerName' => $r->customer_name, 'customerAddress' => $r->customer_address, 'zone' => $r->customer_zone,
            'customerCode' => (string) $r->code, 'total' => (float) $r->net_value, 'time' => substr((string) $r->created_at, 11, 5),
        ])->concat(($this->siteOrders()?->get() ?? collect())->map(fn ($s) => ['orderNo' => $s->order_no, 'customerName' => $s->name, 'customerAddress' => $s->address, 'zone' => $s->zone,
            'customerCode' => '', 'total' => (float) $s->total, 'time' => substr((string) $s->placed_at, 11, 5), 'site' => true]))->values()]);
    }

    /** طلبات الموقع اللي لسه ما خرجتش (فاتورتها بتتسجل وقت التسليم للطيار) */
    private function siteOrders()
    {
        return \App\Support\SiteOrders::on() ? DB::table('site_orders')->whereNull('invoice_id')->whereIn('status', ['new', 'seen', 'ready'])->whereNotNull('order_no')->orderByDesc('id')->limit(100) : null;
    }

    /** البحث عن طلب بالكود اللي اتعمله سكان (D44 أو 44) */
    public function order(Request $request)
    {
        $no = $this->orderNo((string) $request->query('code'));
        $inv = $no ? DB::table('sales_invoices')->where('order_no', $no)->where('status', 'closed')->orderByDesc('id')->first() : null;
        if (!$inv && $no && ($s = $this->siteOrders()?->where('order_no', $no)->first())) { // طلب الموقع: رقم سالب لحد ما الفاتورة تتسجل وقت الحفظ
            $zone = trim(explode(' - ', (string) $s->zone)[0]);
            return response()->json(['ok' => true, 'order' => ['id' => -$s->id, 'orderNo' => $s->order_no, 'customerCode' => '', 'customerName' => $s->name, 'customerPhone' => $s->phone,
                'customerAddress' => $s->address, 'total' => (float) $s->total, 'collect' => $s->pay_method === 'cash' ? (float) $s->total : 0.0, 'paymentType' => 'cash', 'zone' => $s->zone,
                'zoneCommission' => (float) ($zone !== '' ? DB::table('delivery_zones')->where('name', $zone)->value('rider_commission') : 0), 'site' => true]]);
        }
        if (!$inv) {
            return response()->json(['ok' => false, 'message' => "مفيش فاتورة برقم {$no}."], 404);
        }
        if ($error = $this->blocked($inv)) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }
        $code = $inv->customer_id ? DB::table('customers')->where('id', $inv->customer_id)->value('code') : '';
        $zoneCommission = $inv->customer_zone ? DB::table('delivery_zones')->where('name', $inv->customer_zone)->value('rider_commission') : null;

        return response()->json(['ok' => true, 'order' => [
            'id' => (int) $inv->id, 'orderNo' => $inv->order_no, 'customerCode' => (string) $code,
            'customerName' => $inv->customer_name, 'customerPhone' => $inv->customer_phone, 'customerAddress' => $inv->customer_address,
            'total' => (float) $inv->net_value, 'collect' => $this->collect($inv), 'paymentType' => $inv->payment_type,
            'zone' => $inv->customer_zone, 'zoneCommission' => (float) $zoneCommission,
        ]]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'rider_id' => 'required|integer|exists:delivery_riders,id',
            'orders' => 'required|array|min:1|max:100',
            'orders.*.id' => 'required|integer|distinct',
            'orders.*.commission' => 'nullable|numeric|min:0|max:100000',
            'notes' => 'nullable|string|max:500',
        ]);
        $shift = PosAuth::openShift();
        if (!$shift) {
            return response()->json(['ok' => false, 'message' => 'لازم تكون في وردية مفتوحة عشان تسلّم طلبات للطيار.'], 422);
        }

        return DB::transaction(function () use ($d, $shift) {
            $rider = DB::table('delivery_riders')->where('id', $d['rider_id'])->first();
            $commissions = collect($d['orders'])->mapWithKeys(fn ($o) => [$o['id'] => Money::p($o['commission'] ?? 0)]);
            $invoices = DB::table('sales_invoices')->whereIn('id', $commissions->keys()->filter(fn ($k) => $k > 0)->all())->lockForUpdate()->get()->keyBy('id');
            foreach ($invoices as $inv) if ($error = $this->blocked($inv)) return response()->json(['ok' => false, 'message' => "طلب {$inv->order_no}: {$error}"], 422);
            foreach ($commissions->filter(fn ($c, $k) => $k < 0) as $k => $c) { // طلب الموقع: الفاتورة بتتسجل دلوقتي (خصم المخزن + المبيعات)، ولو فشلت التسليم كله بيرجع
                $s = DB::table('site_orders')->find(-$k) ?? abort(422, 'طلب الموقع ده مش موجود.');
                [$res, $invId] = \App\Support\SiteOrders::invoice($s);
                abort_unless($res['ok'], 422, 'طلب ' . ($s->order_no ?: $s->code) . ': ' . ($res['message'] ?? 'تعذر تسجيل الفاتورة.'));
                $inv = DB::table('sales_invoices')->find($invId);
                if ($error = $this->blocked($inv)) abort(422, "طلب {$inv->order_no}: {$error}");
                $invoices[$inv->id] = $inv; $commissions[$inv->id] = $c; unset($commissions[$k]); $site = true;
            }

            [$totalP, $collectP, $commP] = [0, 0, 0];
            foreach ($commissions as $id => $c) {
                $inv = $invoices[$id] ?? null;
                if (!$inv || ($error = $this->blocked($inv))) {
                    return response()->json(['ok' => false, 'message' => $inv ? "طلب {$inv->order_no}: {$error}" : 'في طلب مش موجود.'], 422);
                }
                $totalP += Money::p($inv->net_value);
                $collectP += Money::p($this->collect($inv));
                $commP += $c;
            }

            $runNo = Sequence::next('delivery_run');
            $now = now();
            $expenseId = null;
            if ($commP > 0) {
                $orderNos = $invoices->pluck('order_no')->implode('، ');
                $expenseId = Expense::create([
                    'uuid' => (string) Str::uuid(), 'expense_date' => $now->toDateString(),
                    'account_name' => 'مصروفات تشغيل', 'department_name' => 'التوصيل', 'item_name' => 'عمولة طيار',
                    'description' => mb_substr("تسليم طيار #{$runNo} - {$rider->name} - طلبات: {$orderNos}", 0, 500),
                    'amount' => Money::egp($commP), 'source' => 'الدرج',
                    'shift_name' => 'وردية ' . $shift->shift_no, 'shift_open' => true,
                    'created_by' => PosAuth::name(), 'updated_by' => PosAuth::name(),
                    'created_time_label' => $now->format('Y/m/d h:iA'), 'updated_time_label' => $now->format('Y/m/d h:iA'),
                ])->id;
            }

            $runId = DB::table('delivery_runs')->insertGetId([
                'run_no' => $runNo, 'rider_id' => $rider->id, 'rider_name' => $rider->name, 'rider_phone' => $rider->phone,
                'shift_id' => $shift->id, 'orders_count' => $invoices->count(),
                'orders_total' => Money::egp($totalP), 'collect_total' => Money::egp($collectP),
                'commission_total' => Money::egp($commP), 'net_total' => Money::egp($collectP - $commP),
                'expense_id' => $expenseId, 'notes' => trim($d['notes'] ?? ''),
                'created_by' => PosAuth::name(), 'created_by_id' => PosAuth::id(), 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('delivery_run_items')->insert($invoices->map(fn ($inv) => [
                'run_id' => $runId, 'sales_invoice_id' => $inv->id, 'order_no' => $inv->order_no,
                'amount' => $inv->net_value, 'collect' => $this->collect($inv), 'commission' => Money::egp($commissions[$inv->id]),
            ])->values()->all());
            DB::table('sales_invoices')->whereIn('id', $invoices->keys())
                ->update(['delivery_run_id' => $runId, 'courier_name' => $rider->name, 'is_synced' => false, 'updated_at' => $now]);
            // وضع "واتساب وقت التسليم": رسالة لكل عميل فيها اسم الطيار ورقمه، وبين كل رسالة والتانية دقيقة لدقيقتين (عشان واتساب ما يعتبرهاش سبام)
            if (\App\Support\SystemSettings::get('whatsapp_send_on') === 'run') {
                \App\Models\SalesInvoice::with('items')->whereIn('id', $invoices->keys())->orderBy('id')->get()
                    ->each(fn ($inv, $k) => \App\Support\WhatsApp::queueInvoice($inv, $rider, $k ? random_int(60, 120) : 0));
            }

            !empty($site) && \App\Support\SiteOrders::later(); // "خرج مع الطيار" يوصل للعميل في الخلفية

            return response()->json(['ok' => true, 'runNo' => $runNo, 'net' => Money::egp($collectP - $commP), 'commission' => Money::egp($commP),
                'run' => $this->formatRuns(DB::table('delivery_runs')->where('id', $runId)->get())[0]]);
        });
    }

    private function blocked(object $inv): ?string
    {
        if ($inv->cancelled_at) return 'الفاتورة دي ملغية.';
        if ($inv->order_type !== 'توصيل') return 'الفاتورة دي مش توصيل.';
        if ($inv->delivery_run_id) {
            $rider = DB::table('delivery_runs')->where('id', $inv->delivery_run_id)->value('rider_name');
            return "الطلب ده اتسلّم قبل كده للطيار {$rider}.";
        }
        return null;
    }

    /** المبلغ اللي الطيار هيحصّله من العميل = المدفوع نقدي (الآجل والمحفظة مش بيتحصلوا كاش) */
    private function collect(object $inv): float
    {
        return $inv->payment_method === 'cash' ? (float) $inv->paid_amount : 0.0;
    }

    private function orderNo(string $code): string
    {
        $code = strtr(trim($code), array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), str_split('0123456789')));
        if (preg_match('/^99(\d{8})$/', $code, $m)) return ltrim($m[1], '0') ?: '0'; // كود الطيار الجديد: 99 + الرقم 8 خانات
        return preg_match('/^(?:D|d|ي|\]|\[)?[-\s]?(\d{1,12})$/u', $code, $m) ? ltrim($m[1], '0') ?: '0' : '';
    }

    private function rider(object $r): array
    {
        return [
            'id' => (int) $r->id, 'name' => $r->name, 'phone' => $r->phone, 'nationalId' => $r->national_id,
            'defaultCommission' => (float) $r->default_commission, 'notes' => $r->notes, 'isActive' => (bool) $r->is_active,
        ];
    }
}
