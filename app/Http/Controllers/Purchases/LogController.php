<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Support\PosAuth;
use App\Support\Safe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** سجلات يوم بيوم بنفس الشكل (أسهم + من/إلى + بحث + فلاتر + شريط إجماليات + عارض): فواتير المشتريات ومرتجعات الموردين ومرتجعات المبيعات */
class LogController extends Controller
{
    private const KINDS = [
        'purchases' => [
            'title' => 'سجل فواتير المشتريات', 'icon' => 'fa-file-invoice', 'perm' => 'purchases.manage', 'live' => 'purchases,suppliers', 'party' => 'المورد',
            'new' => ['/purchases/create', 'فاتورة مشتريات جديدة'], 'pays' => ['cash' => 'نقدي', 'credit' => 'آجل'],
            'cols' => [['no', 'رقم'], ['paper', 'فاتورة المورد'], ['time', 'الوقت'], ['party', 'المورد'], ['count', 'أصناف', 1], ['gross', 'الإجمالي', 1], ['discount', 'الخصم', 1], ['net', 'الصافي', 1], ['paid', 'المدفوع', 1], ['remain', 'المتبقي', 1], ['payLabel', 'الدفع'], ['place', 'اتدفع من'], ['user', 'المستخدم']],
            'sums' => [['gross', 'الإجمالي'], ['discount', 'الخصم'], ['net', 'الصافي'], ['paid', 'المدفوع'], ['remain', 'المتبقي (على الحساب)']],
        ],
        'supplier-returns' => [
            'title' => 'سجل مرتجعات الموردين', 'icon' => 'fa-truck-ramp-box', 'perm' => 'purchases.manage', 'live' => 'purchases,suppliers', 'party' => 'المورد',
            'new' => ['/returns/suppliers/create', 'مرتجع مورد جديد'], 'pays' => ['cash' => 'رجع نقدي', 'credit' => 'خصم من الحساب'],
            'cols' => [['no', 'رقم المرتجع'], ['paper', 'فواتير الشراء'], ['time', 'الوقت'], ['party', 'المورد'], ['count', 'أصناف', 1], ['net', 'القيمة', 1], ['paid', 'رجع نقدي', 1], ['remain', 'خصم من الحساب', 1], ['place', 'المكان'], ['user', 'المستخدم'], ['notes', 'السبب']],
            'sums' => [['net', 'إجمالي المرتجعات'], ['paid', 'رجع نقدي'], ['remain', 'خصم من حساب الموردين']],
        ],
        'sales-returns' => [
            'title' => 'سجل مرتجعات المبيعات', 'icon' => 'fa-rotate-left', 'perm' => 'returns.log', 'live' => 'returns', 'party' => 'العميل',
            'new' => null, 'pays' => ['cash' => 'رد نقدي', 'credit' => 'على الحساب'],
            'cols' => [['no', 'رقم المرتجع'], ['paper', 'الفاتورة'], ['time', 'الوقت'], ['party', 'العميل'], ['count', 'أصناف', 1], ['net', 'القيمة', 1], ['paid', 'رد نقدي', 1], ['remain', 'على حساب العميل', 1], ['user', 'المستخدم'], ['notes', 'ملاحظات']],
            'sums' => [['net', 'إجمالي المرتجعات'], ['paid', 'رد نقدي'], ['remain', 'على حساب العملاء']],
        ],
    ];

    public function page(Request $r)
    {
        $kind = $r->route('kind');
        return view('logs.index', ['kind' => $kind, 'cfg' => self::KINDS[$kind]]);
    }

    public function rows(Request $r, string $kind)
    {
        if ($deny = $this->deny($kind)) return $deny;
        $from = $r->query('from') ?: now()->toDateString();
        $to = max($from, $r->query('to') ?: $from);
        $range = [$from, $to];
        $time = fn ($m) => $m->created_at ? $m->created_at->format('h:i A') : '';
        // بالوردية: كل اللي اتسجل من فتحها لقفلها (open = المفتوحة وإلا آخر وردية)
        $sh = $r->filled('shift') ? ($r->query('shift') === 'open'
            ? (DB::table('pos_shifts')->where('status', 'open')->orderByDesc('id')->first() ?? DB::table('pos_shifts')->orderByDesc('id')->first())
            : DB::table('pos_shifts')->find((int) $r->query('shift'))) : null;
        $win = $sh ? [(string) $sh->started_at, (string) ($sh->ended_at ?: now())] : null;
        $in = fn ($q, string $col) => $win ? $q->whereBetween('created_at', $win) : $q->whereBetween($col, $range);

        $rows = match ($kind) {
            'purchases' => PurchaseInvoice::withTrashed()->with('items:id,purchase_invoice_id,name,barcode,discount', 'supplier:id,is_system')->where(fn ($q) => $in($q, 'invoice_date'))->orderByDesc('id')->get()
                ->map(function ($p) use ($time) {
                    $disc = round((float) $p->invoice_discount + (float) $p->items->sum('discount'), 2);
                    return ['id' => $p->id, 'no' => $p->code, 'paper' => $p->paper_number, 'date' => $p->invoice_date?->format('Y-m-d'), 'time' => $time($p),
                        'party' => $p->supplier_name, 'partyId' => $p->supplier_id, 'cashParty' => (bool) $p->supplier?->is_system, 'count' => (int) ($p->product_count ?: $p->items->count()),
                        'gross' => round((float) $p->total + $disc, 2), 'discount' => $disc, 'net' => (float) $p->total, 'paid' => (float) $p->paid, 'remain' => (float) $p->remaining,
                        'pay' => $p->payment_type ?: 'cash', 'place' => (float) $p->paid > 0 ? Safe::label($p->source) : '—', 'user' => $p->user_name, 'deleted' => $p->trashed(),
                        'q' => $p->items->map(fn ($i) => "{$i->name} {$i->barcode}")->implode(' ')];
                }),
            'supplier-returns' => PurchaseReturn::withTrashed()->with('items:id,purchase_return_id,name,barcode')->where(fn ($q) => $in($q, 'return_date'))->orderByDesc('id')->get()
                ->map(fn ($x) => ['id' => $x->id, 'no' => $x->return_number, 'paper' => $x->invoice_code, 'date' => $x->return_date?->format('Y-m-d'), 'time' => $time($x),
                    'party' => $x->supplier_name, 'partyId' => $x->supplier_id, 'count' => (int) ($x->item_count ?: $x->items->count()), 'net' => (float) $x->total,
                    'paid' => (float) $x->cash_refund, 'remain' => (float) $x->account_deduction, 'pay' => (float) $x->cash_refund > 0 ? 'cash' : 'credit',
                    'place' => (float) $x->cash_refund > 0 ? Safe::label($x->source) : 'حساب المورد', 'user' => $x->user_name, 'notes' => $x->notes, 'deleted' => $x->trashed(),
                    'q' => $x->items->map(fn ($i) => "{$i->name} {$i->barcode}")->implode(' ')]),
            'sales-returns' => SalesReturn::withTrashed()->with('items:id,sales_return_id,name,barcode')->where(fn ($q) => $in($q, 'return_date'))->orderByDesc('id')->get()
                ->map(fn ($x) => ['id' => $x->id, 'no' => $x->return_number, 'paper' => $x->invoice_number, 'date' => $x->return_date?->format('Y-m-d'), 'time' => $time($x),
                    'party' => $x->customer_name ?: 'عميل نقدي', 'partyId' => $x->customer_id ?: 0, 'count' => (int) ($x->item_count ?: $x->items->count()), 'net' => (float) $x->total,
                    'paid' => (float) $x->cash_refund, 'remain' => (float) $x->account_credit, 'pay' => (float) $x->cash_refund > 0 ? 'cash' : 'credit',
                    'user' => $x->user_name, 'notes' => $x->notes ?: ($x->return_type === 'full' ? 'مرتجع كلي' : 'مرتجع جزئي'), 'deleted' => $x->trashed(),
                    'q' => $x->customer_phone . ' ' . $x->items->map(fn ($i) => "{$i->name} {$i->barcode}")->implode(' ')]),
        };

        $pays = self::KINDS[$kind]['pays'];
        $id = fn ($v) => $v ? (int) $v : null;
        $shift = $sh ? ['id' => (int) $sh->id, 'no' => (int) $sh->shift_no, 'from' => substr((string) $sh->started_at, 0, 16), 'to' => $sh->ended_at ? substr((string) $sh->ended_at, 0, 16) : null,
            'prev' => $id(DB::table('pos_shifts')->where('id', '<', $sh->id)->max('id')), 'next' => $id(DB::table('pos_shifts')->where('id', '>', $sh->id)->min('id'))] : null;
        return response()->json(['from' => $from, 'to' => $to, 'shift' => $shift, 'rows' => $rows->map(fn ($x) => $x + ['payLabel' => $pays[$x['pay']] ?? ''])->values()]);
    }

    public function show(string $kind, int $id)
    {
        if ($deny = $this->deny($kind)) return $deny;
        $f = fn ($v) => number_format((float) $v, 2);
        $dt = fn ($m) => $m->created_at ? $m->created_at->format('Y/m/d h:i A') : '';

        if ($kind === 'purchases') {
            $p = PurchaseInvoice::withTrashed()->with('items', 'supplier')->findOrFail($id);
            $sup = $p->supplier;
            $lineDisc = (float) $p->items->sum('discount');
            return response()->json([
                'title' => "فاتورة مشتريات #{$p->code}", 'deleted' => $p->trashed(),
                'info' => [['المورد', $p->supplier_name], ['فاتورة المورد', $p->paper_number], ['تاريخ الفاتورة', $p->invoice_date?->format('Y/m/d')], ['اتسجلت', $dt($p)], ['المستخدم', $p->user_name],
                    ['الدفع', $p->payment_type === 'credit' ? 'آجل' : 'نقدي'], ['اتدفع من', (float) $p->paid > 0 ? Safe::label($p->source) : 'ما اتدفعش حاجة']],
                'cols' => ['الصنف', 'الكمية', 'سعر الشراء', 'الخصم', 'الإجمالي', 'سعر البيع', 'اترجع'],
                'lines' => $p->items->map(fn ($i) => [$i->name, $this->qty($i->quantity) . ' ' . $i->unit, $f($i->cost), $f($i->discount), $f($i->total), $f($i->sell_price), (float) $i->returned_qty ? $this->qty($i->returned_qty) : ''])->all(),
                'totals' => array_values(array_filter([['الإجمالي', $f((float) $p->sub_total + $lineDisc)], $lineDisc ? ['خصم الأصناف', $f($lineDisc)] : null, (float) $p->invoice_discount ? ['خصم الفاتورة', $f($p->invoice_discount)] : null,
                    (float) $p->invoice_extra ? ['مصاريف إضافية', $f($p->invoice_extra)] : null, ['الصافي', $f($p->total), 'b'], ['المدفوع', $f($p->paid)], ['المتبقي على الحساب', $f($p->remaining), 'r'],
                    (float) $p->returns_value ? ['مرتجعات عليها', $f($p->returns_value)] : null])),
                'effect' => $sup?->is_system ? 'مورد نقدي: الفاتورة اتدفعت كلها ومفيش أثر على أي حساب.' : $this->supEffect($sup, (float) $p->remaining, 'اتضاف على حساب المورد'),
                'actions' => array_filter(['return' => $p->trashed() ? null : '/returns/suppliers/create?supplier=' . $p->supplier_id . '&invoice=' . urlencode($p->paper_number ?: $p->code),
                    'edit' => !$p->trashed() && !($shut = \App\Support\ShiftLock::closed($p->created_at, $p->shift_id)) ? '/purchases/create?edit=' . $p->id : null, 'delete' => $p->trashed() || $shut ? null : '/api/purchases/' . $p->id]),
            ]);
        }

        if ($kind === 'supplier-returns') {
            $x = PurchaseReturn::withTrashed()->with('items')->findOrFail($id);
            return response()->json([
                'title' => "مرتجع مورد {$x->return_number}", 'deleted' => $x->trashed(),
                'info' => [['المورد', $x->supplier_name], ['فواتير الشراء', $x->invoice_code], ['التاريخ', $x->return_date?->format('Y/m/d')], ['اتسجل', $dt($x)], ['المستخدم', $x->user_name],
                    ['التسوية', (float) $x->cash_refund > 0 ? 'رجع نقدي في ' . Safe::label($x->source) : 'خصم من حساب المورد'], ['السبب', $x->notes]],
                'cols' => ['الصنف', 'الباركود', 'الكمية', 'التكلفة', 'الإجمالي'],
                'lines' => $x->items->map(fn ($i) => [$i->name, $i->barcode, $this->qty($i->quantity), $f($i->cost), $f($i->total)])->all(),
                'totals' => [['قيمة المرتجع', $f($x->total), 'b'], ['رجع نقدي', $f($x->cash_refund)], ['خصم من الحساب', $f($x->account_deduction), 'r']],
                'effect' => $this->supEffect(Supplier::withTrashed()->find($x->supplier_id), -(float) $x->account_deduction, 'اتخصم من حساب المورد'),
                'actions' => array_filter(['delete' => $x->trashed() || \App\Support\ShiftLock::closed($x->created_at) ? null : '/api/purchases/returns/' . $x->id]),
            ]);
        }

        $x = SalesReturn::withTrashed()->with('items')->findOrFail($id);
        return response()->json([
            'title' => "مرتجع مبيعات {$x->return_number}", 'deleted' => $x->trashed(),
            'info' => [['العميل', trim(($x->customer_name ?: 'عميل نقدي') . ' ' . $x->customer_phone)], ['الفاتورة', $x->invoice_number], ['تاريخ الفاتورة', $x->original_date?->format('Y/m/d')],
                ['اتسجل', $dt($x)], ['المستخدم', $x->user_name], ['النوع', $x->return_type === 'full' ? 'مرتجع كلي' : 'مرتجع جزئي']],
            'cols' => ['الصنف', 'الباركود', 'الكمية', 'السعر', 'الإجمالي'],
            'lines' => $x->items->map(fn ($i) => [$i->name, $i->barcode, $this->qty($i->quantity), $f($i->price), $f($i->total)])->all(),
            'totals' => [['قيمة المرتجع', $f($x->total), 'b'], ['رد نقدي من الدرج', $f($x->cash_refund)], ['على حساب العميل', $f($x->account_credit), 'r']],
            'effect' => (float) $x->account_credit ? 'اتخصم ' . $f($x->account_credit) . ' من حساب العميل.' : 'اترد للعميل نقدي من الدرج.',
            'actions' => array_filter(['open' => $x->trashed() ? null : '/pos/returns/partial?invoice=' . urlencode($x->invoice_number) . '&return_id=' . urlencode($x->return_number),
                'again' => $x->trashed() ? null : '/pos/returns/partial?invoice=' . urlencode($x->invoice_number) . '&return_id=new', 'delete' => $x->trashed() || \App\Support\ShiftLock::closed($x->created_at, $x->shift_id) ? null : '/api/returns/' . urlencode($x->return_number)]),
        ]);
    }

    private function deny(string $kind)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        return PosAuth::can(self::KINDS[$kind]['perm']) ? null : response()->json(['message' => 'ليس لديك صلاحية فتح هذا السجل.'], 403);
    }

    private function qty($q): string
    {
        return rtrim(rtrim(number_format((float) $q, 3, '.', ''), '0'), '.');
    }

    /** أثر العملية على حساب المورد + رصيده دلوقتي (موجب = علينا) */
    private function supEffect(?Supplier $s, float $delta, string $what): string
    {
        if (!$s) return '';
        $bal = ($s->balance_type === 'debit' ? -1 : 1) * (float) $s->balance;
        $now = 'رصيده دلوقتي: ' . number_format(abs($bal), 2) . ($bal > 0.004 ? ' علينا' : ($bal < -0.004 ? ' لنا عنده' : ' (خالص)'));
        return (abs($delta) > 0.004 ? "{$what} " . number_format(abs($delta), 2) . ' — ' : 'مفيش أثر على حساب المورد — ') . $now;
    }
}
