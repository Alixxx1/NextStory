<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * موقع التاجر (Cloud Pro): دخول التاجر ومستخدميه، لوحة الفروع (كل فرع أو الكل)، المخزون المجمّع،
 * الأرصدة والتحصيل (سند معلق بيتعتمد في الفرع)، والجرد بالموبايل.
 */
class CloudPortalController extends Controller
{
    public const PERMS = ['reports' => 'المبيعات والتقارير', 'stock' => 'المخزون', 'balances' => 'أرصدة العملاء والموردين', 'collect' => 'التحصيل (سندات)',
        'counts' => 'الجرد (العدّ)', 'counts_manage' => 'إنشاء واعتماد الجرد', 'sell' => 'البيع والمرتجع من الموبايل', 'buy' => 'فواتير مشتريات من الموبايل', 'minstock' => 'تحديد الحد الأدنى للأصناف', 'adjust' => 'تسوية رصيد وحذف أصناف من الموقع (للمعتمد)', 'discount' => 'خصم على فاتورة الموبايل',
        'expense' => 'مصروفات من الموقع', 'items' => 'إضافة وتعديل الأصناف', 'safes' => 'الخزائن (إيداع وسحب وتحويل)', 'shift' => 'قفل الوردية من الموقع', 'approve' => 'اعتماد عمليات المستخدمين (تسجيل فوري)'];

    /** المستخدم الحالي (مفعّل)، محفوظ على الطلب نفسه (الكنترولر بيتعاد استخدامه بين الطلبات) */
    protected function me(): ?object
    {
        $a = request()->attributes;
        if ($a->has('cloud_user') || !($id = session('cloud_uid'))) return $a->get('cloud_user');
        $u = DB::table('cloud_users')->where('id', $id)->where('active', true)->first();
        if ($u && substr(sha1($u->password), 0, 16) !== session('cloud_pw')) { // الباسورد اتغير ← لازم دخول تاني
            $u = null;
        }
        if ($u) {
            $u->perms = $u->role === 'owner' ? array_keys(self::PERMS) : (json_decode((string) $u->permissions, true) ?: []);
            $u->only = $u->role === 'owner' ? null : json_decode((string) $u->stores, true);
            $u->links = json_decode((string) ($u->cashiers ?? ''), true) ?: []; // {فرع: كاشير في الفرع}
        }
        $a->set('cloud_user', $u);
        return $u;
    }

    private function txt(Request $r, string $k): string
    {
        return is_string($v = $r->query($k)) ? $v : '';
    }

    private function need(string $perm): object
    {
        $u = $this->me() ?? abort(response()->json(['message' => 'سجّل الدخول مرة أخرى'], 401));
        abort_unless(in_array($perm, $u->perms, true), 403, 'ليس لديك صلاحية');
        return $u;
    }

    /** فروع التاجر اللي المستخدم مسموح له بيها (Cloud Pro ساري بس) */
    protected function stores(?object $u = null): \Illuminate\Support\Collection
    {
        $u ??= $this->me();
        return DB::table('hq_stores')->where('merchant_id', $u->merchant_id)->where('tier', 'cloud_pro')->where('status', 'active')->whereNotNull('store_uuid')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->where(fn ($q) => $q->whereNull('cloud_until')->orWhere('cloud_until', '>', now()))
            ->when($u->only !== null, fn ($q) => $q->whereIn('id', (array) $u->only))->orderBy('id')
            ->get(['id', 'name', 'branch_name', 'store_uuid', 'last_sync_at', 'synced_until', 'last_seen_at', 'website', 'website_until']);
    }

    /**
     * تقرير كل الفروع: كل فرع بأرقامه لوحده (من غير دمج أصناف) + الإجمالي. الأرصدة والمخزون والنقدية = دلوقتي، والمبيعات والمصروفات والربح = الفترة.
     * صافي الربح = ربح المبيعات − المصروفات − عجز الجرد + زيادة الجرد (زي الرئيسية والتقرير الشامل في المحل)
     */
    public function branchesReport(Request $r)
    {
        $u = $this->need('reports');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('from')) ? $r->query('from') : '2000-01-01';
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('to')) ? $r->query('to') : now()->toDateString();
        $rows = $this->stores($u)->map(function ($s) use ($from, $to) {
            $w = fn ($t, $c) => DB::table($t)->where('store_uuid', $s->store_uuid)->whereBetween($c, [$from, $to . ' 23:59:59']);
            $inv = $w('cloud_invoices', 'invoice_date')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'cancelled'))->selectRaw('COALESCE(SUM(net_value),0) s, COALESCE(SUM(profit_total),0) p, COUNT(*) c')->first();
            $adj = $w('cloud_adjustments', 'adjustment_date')->where('deleted', false)->selectRaw('COALESCE(SUM(deficit_cost),0) d, COALESCE(SUM(surplus_cost),0) s')->first();
            $items = DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->orderByDesc('local_id')->get(['local_id', 'name', 'barcode', 'qty', 'cost'])
                ->unique(fn ($i) => trim((string) $i->barcode) !== '' ? trim($i->barcode) . '|' . trim($i->name) : 'i' . $i->local_id); // المكرر القديم ما يتحسبش
            $party = fn ($k, $sign) => (float) DB::table('cloud_parties')->where(['store_uuid' => $s->store_uuid, 'kind' => $k])->where('balance', $sign > 0 ? '>' : '<', 0)->sum('balance');
            $x = ['id' => $s->id, 'name' => $s->branch_name ?: $s->name, 'synced_until' => $s->synced_until ?: $s->last_sync_at,
                'stock_value' => round($items->sum(fn ($i) => max(0, $i->qty) * $i->cost), 2), 'items' => $items->count(), 'out' => $items->filter(fn ($i) => $i->qty <= 0)->count(),
                'receivable' => round($party('customer', 1), 2), 'customer_credit' => round(-$party('customer', -1), 2), 'payable' => round($party('supplier', 1), 2), 'supplier_credit' => round(-$party('supplier', -1), 2),
                'cash' => round((float) DB::table('cloud_cash')->where('store_uuid', $s->store_uuid)->sum('balance'), 2),
                'sales' => round((float) $inv->s, 2), 'orders' => (int) $inv->c, 'profit' => round((float) $inv->p, 2),
                'returns' => round((float) $w('cloud_returns', 'return_date')->where('deleted', false)->sum('total'), 2),
                'expenses' => round((float) $w('cloud_expenses', 'expense_date')->where('deleted', false)->sum('amount'), 2),
                'shortage' => round(abs((float) $adj->d), 2), 'surplus' => round((float) $adj->s, 2)];
            $x['net'] = round($x['profit'] - $x['expenses'] - $x['shortage'] + $x['surplus'], 2);
            $x['worth'] = round($x['stock_value'] + $x['cash'] + $x['receivable'] - $x['payable'] - $x['customer_credit'] + $x['supplier_credit'], 2); // رأس المال: مخزون + نقدية + ليك − عليك
            return $x;
        })->values();
        $total = collect(['stock_value', 'items', 'out', 'receivable', 'customer_credit', 'payable', 'supplier_credit', 'cash', 'sales', 'orders', 'profit', 'returns', 'expenses', 'shortage', 'surplus', 'net', 'worth'])
            ->mapWithKeys(fn ($k) => [$k => round($rows->sum($k), 2)]);
        return response()->json(['from' => $from, 'to' => $to, 'branches' => $rows, 'total' => $total]);
    }

    /** تحليل الفرع: صفحة لوحدها (المالك/التقارير) لفرع واحد */
    public function analysisPage()
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless(in_array('reports', $u->perms, true), 403);
        return view('cloud.analysis', ['stores' => $this->stores($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name])->values()]);
    }

    public function analysis(Request $r)
    {
        $u = $this->need('reports');
        $s = $this->stores($u)->firstWhere('id', (int) $r->query('store')) ?? $this->stores($u)->first() ?? abort(404, 'لا يوجد فرع');
        $a = \App\Support\BranchAnalysis::build($s->store_uuid);
        return response()->json($a + ['progress' => \App\Support\BranchAnalysis::progress($s->store_uuid, $a), 'store' => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name, 'synced_until' => $s->synced_until ?: $s->last_sync_at]]);
    }

    /** الفرع المختار أو كل الفروع ← قائمة store_uuid */
    private function uuids(Request $r): array
    {
        $s = $this->stores();
        $id = (int) $r->query('store', 0);
        return ($id ? $s->where('id', $id) : $s)->pluck('store_uuid')->all() ?: ['-'];
    }

    public function index()
    {
        $u = $this->me();
        $stores = $u ? $this->stores($u) : collect();
        return view('cloud.app', ['u' => $u, 'stores' => $stores, 'perms' => self::PERMS, 'website' => $stores->contains(fn ($s) => \App\Support\Hq::addon((object) ((array) $s + ['status' => 'active']), 'website')),
            'merchant' => $u ? DB::table('hq_merchants')->find($u->merchant_id) : null]);
    }

    public function login(Request $r)
    {
        $name = trim((string) $r->input('username'));
        if ($blocked = \App\Support\LoginGuard::blocked('cloud', $name)) {
            return back()->with('err', $blocked)->withInput($r->only('username'));
        }
        $u = DB::table('cloud_users')->where('username', $name)->where('active', true)->first();
        if (!$u || !Hash::check((string) $r->input('password'), $u->password)) {
            \App\Support\LoginGuard::failed('cloud', $name);
            return back()->with('err', 'اسم المستخدم أو الباسورد غلط.')->withInput($r->only('username'));
        }
        \App\Support\LoginGuard::passed('cloud', $name);
        $r->session()->regenerate();
        session(['cloud_uid' => $u->id, 'cloud_pw' => substr(sha1($u->password), 0, 16)]);
        DB::table('cloud_users')->where('id', $u->id)->update(['last_login_at' => now()]);
        return redirect('/cloud');
    }

    public function logout(Request $r)
    {
        $r->session()->forget(['cloud_uid', 'cloud_pw']);
        $r->session()->regenerate();
        return redirect('/cloud');
    }

    public function password(Request $r)
    {
        $u = $this->me() ?? abort(401);
        $d = $r->validate(['current' => 'required|string', 'username' => 'required|string|min:3|max:60|unique:cloud_users,username,' . $u->id, 'password' => 'nullable|string|min:6|max:100']);
        abort_unless(Hash::check($d['current'], $u->password), 422, 'كلمة المرور الحالية غير صحيحة');
        DB::table('cloud_users')->where('id', $u->id)->update(['username' => $d['username'], 'updated_at' => now()] + (!empty($d['password']) ? ['password' => Hash::make($d['password'])] : []));
        session(['cloud_pw' => substr(sha1((string) DB::table('cloud_users')->where('id', $u->id)->value('password')), 0, 16)]); // الجلسة دي تفضل، والباقيين يخرجوا
        return response()->json(['ok' => true]);
    }

    /**
     * الورديات اللي هتتعرض: وردية بعينها (?shift=ID)، أو الوردية الحالية لكل فرع (المفتوحة، ولو مفيش = آخر وردية اتقفلت).
     * @return \Illuminate\Support\Collection<object> كل وردية معاها store_uuid واسم الفرع وقبلها/بعدها
     */
    private function shifts(Request $r): \Illuminate\Support\Collection
    {
        $names = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $q = fn () => DB::table('cloud_shifts')->whereIn('store_uuid', $names->keys());
        $id = (int) $r->query('shift');
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('day')) ? $r->query('day') : null; // يوم الشغل = كل الورديات اللي اتفتحت فيه (وردية بعد نص الليل تبع يومها)
        $list = $id ? $q()->where('id', $id)->get()
            : ($day ? $q()->whereIn('store_uuid', $this->uuids($r))->whereBetween('started_at', [$day . ' 00:00:00', $day . ' 23:59:59'])->orderBy('started_at')->get() : collect($this->uuids($r))->map(fn ($u) => $q()->where('store_uuid', $u)->orderByRaw("status = 'open' desc")->orderByDesc('started_at')->first())->filter());
        return $list->map(function ($s) use ($q, $names) {
            $s->branch = $names[$s->store_uuid] ?? '';
            $s->prev = $q()->where('store_uuid', $s->store_uuid)->where('started_at', '<', $s->started_at)->orderByDesc('started_at')->value('id');
            $s->next = $q()->where('store_uuid', $s->store_uuid)->where('started_at', '>', $s->started_at)->orderBy('started_at')->value('id');
            return $s;
        })->values();
    }

    /** الورديات السابقة للاختيار (آخر 60 للفروع المختارة) */
    public function shiftList(Request $r)
    {
        $this->need('reports');
        $names = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        return response()->json(['rows' => DB::table('cloud_shifts')->whereIn('store_uuid', array_intersect($this->uuids($r), $names->keys()->all()))->orderByDesc('started_at')->limit(60)
            ->get(['id', 'store_uuid', 'shift_no', 'status', 'started_at', 'ended_at', 'started_by', 'ended_by'])
            ->map(fn ($s) => ['id' => (int) $s->id, 'no' => (int) $s->shift_no, 'branch' => $names[$s->store_uuid] ?? '', 'open' => $s->status === 'open', 'started_at' => $s->started_at,
                'ended_at' => $s->ended_at, 'started_by' => $s->started_by, 'ended_by' => $s->ended_by])]);
    }

    /** الرئيسية: بالوردية (زي ملخص الوردية في المحل) أو بفترة من/لحد + كل فرع لوحده + أكتر الأصناف + النقدية */
    public function summary(Request $r)
    {
        $this->need('reports');
        $shiftMode = $r->query('mode') === 'shift';
        $shifts = $shiftMode ? $this->shifts($r) : collect();
        $date = fn ($k, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->txt($r, $k)) ? $this->txt($r, $k) : $def;
        $from = $date('from', now()->toDateString());
        $to = $date('to', $from);
        $u = $shiftMode ? ($shifts->pluck('store_uuid')->all() ?: ['-']) : $this->uuids($r);
        // الفواتير والمرتجعات بالوردية نفسها، والمصروفات والتسويات بنافذة وقت الوردية (نفس حساب المحل)
        $scope = fn ($q, string $p, string $date, ?string $shiftCol, ?string $timeCol) => $shiftMode
            ? $q->where(fn ($w) => $shifts->each(fn ($s) => $w->orWhere(fn ($x) => $x->where("{$p}store_uuid", $s->store_uuid)
                ->when($shiftCol, fn ($y) => $y->where("{$p}$shiftCol", $s->local_id), fn ($y) => $y->whereBetween("{$p}$timeCol", [$s->started_at, $s->ended_at ?: now()])))))
            : $q->whereIn("{$p}store_uuid", $u)->whereBetween("{$p}$date", [$from, $to]);
        $live = fn ($q, $p = '') => $q->where(fn ($w) => $w->whereNull("{$p}status")->orWhere("{$p}status", '!=', 'cancelled'));
        $byStore = $live($scope(DB::table('cloud_invoices'), '', 'invoice_date', 'shift_id', null))->groupBy('store_uuid')->selectRaw('store_uuid, SUM(net_value) s, COUNT(*) c, SUM(profit_total) p')->get()->keyBy('store_uuid');
        $exp = $scope(DB::table('cloud_expenses')->where('deleted', false), '', 'expense_date', null, 'created_time')->groupBy('store_uuid')->selectRaw('store_uuid, SUM(amount) a')->pluck('a', 'store_uuid');
        $ret = $scope(DB::table('cloud_returns')->where('deleted', false), '', 'return_date', 'shift_id', null)->groupBy('store_uuid')->selectRaw('store_uuid, SUM(total) t')->pluck('t', 'store_uuid');
        $adj = $scope(DB::table('cloud_adjustments')->where('deleted', false), '', 'adjustment_date', null, 'created_time')->groupBy('store_uuid')
            ->selectRaw('store_uuid, SUM(deficit_cost) d, SUM(surplus_cost) s')->get()->keyBy('store_uuid');
        $branches = $this->stores()->whereIn('store_uuid', $u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name, 'sales' => (float) ($byStore[$s->store_uuid]->s ?? 0),
            'orders' => (int) ($byStore[$s->store_uuid]->c ?? 0), 'profit' => (float) ($byStore[$s->store_uuid]->p ?? 0), 'expenses' => (float) ($exp[$s->store_uuid] ?? 0),
            'returns' => (float) ($ret[$s->store_uuid] ?? 0), 'shortage' => (float) ($adj[$s->store_uuid]->d ?? 0), 'surplus' => (float) ($adj[$s->store_uuid]->s ?? 0), 'synced_until' => $s->synced_until, 'last_seen' => $s->last_seen_at,
            'stale' => !$s->last_seen_at || strtotime($s->last_seen_at) < time() - 3600])->values();
        $top = $live($scope(DB::table('cloud_invoice_items as l')->join('cloud_invoices as i', fn ($j) => $j->on('i.store_uuid', '=', 'l.store_uuid')->on('i.local_id', '=', 'l.invoice_local_id'))
            ->where('l.deleted', false), 'i.', 'invoice_date', 'shift_id', null), 'i.')
            ->groupBy('l.name')->selectRaw('l.name, SUM(l.qty - l.returned_qty) q, SUM(l.total) t')->orderByDesc('t')->limit(10)->get();
        $sum = fn ($k) => round($branches->sum($k), 2);
        return response()->json(['mode' => $shiftMode ? 'shift' : 'range', 'from' => $from, 'to' => $to,
            'shifts' => $shifts->map(fn ($s) => ['id' => (int) $s->id, 'no' => (int) $s->shift_no, 'branch' => $s->branch, 'open' => $s->status === 'open', 'started_at' => $s->started_at,
                'ended_at' => $s->ended_at, 'started_by' => $s->started_by, 'ended_by' => $s->ended_by, 'prev' => $s->prev ? (int) $s->prev : null, 'next' => $s->next ? (int) $s->next : null]),
            'sales' => $sum('sales'), 'orders' => $branches->sum('orders'), 'profit' => $sum('profit'), 'expenses' => $sum('expenses'),
            'returns' => $sum('returns'), 'shortage' => $sum('shortage'), 'surplus' => $sum('surplus'), 'before_count' => round($sum('profit') - $sum('expenses'), 2),
            // صافي الربح الحقيقي = ربح المبيعات − المصروفات − عجز الجرد + زيادة الجرد
            'net' => round($sum('profit') - $sum('expenses') - $sum('shortage') + $sum('surplus'), 2), 'branches' => $branches, 'top' => $top,
            'stock_value' => round((float) DB::table('cloud_items')->whereIn('store_uuid', $u)->where('qty', '>', 0)->sum(DB::raw('qty * cost')), 2),
            'cash' => DB::table('cloud_cash')->whereIn('store_uuid', $u)->get(['store_uuid', 'name', 'balance']),
            'receivable' => (float) DB::table('cloud_parties')->whereIn('store_uuid', $u)->where('kind', 'customer')->where('balance', '>', 0)->sum('balance'),
            'payable' => (float) DB::table('cloud_parties')->whereIn('store_uuid', $u)->where('kind', 'supplier')->where('balance', '>', 0)->sum('balance')]);
    }

    /** المخزون: نفس الباركود + نفس الاسم بالظبط في أكتر من فرع = سطر واحد بالإجمالي، غير كده كل صنف لوحده */
    public function stock(Request $r)
    {
        $u = $this->need('stock');
        $boss = $this->approver($u) || in_array('reports', $u->perms, true); // القيمة بالتكلفة مش لكل حد بيشوف المخزون
        $names = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $q = trim($this->txt($r, 'q'));
        $rows = DB::table('cloud_items')->whereIn('store_uuid', $this->uuids($r))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('barcode', $q)))
            ->when($r->query('short'), fn ($x) => $x->where('min_stock', '>', 0)->whereColumn('qty', '<=', 'min_stock'))
            ->orderBy('name')->limit(100000)->get(['id', 'local_id', 'store_uuid', 'name', 'barcode', 'qty', 'min_stock', 'cost', 'retail_price', 'unit']);
        // نفس الباركود + الاسم مكرر جوه نفس الفرع (نسخة قديمة اتمسحت من الفرع) ← الأحدث بس، عشان ما يتجمعش ولا الرصيد يتضاعف
        $rows = $rows->sortByDesc('local_id')->unique(fn ($i) => $i->store_uuid . '|' . (trim((string) $i->barcode) !== '' ? trim($i->barcode) . '|' . trim($i->name) : 'i' . $i->local_id))->sortBy('name')->values();
        $sid = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => $s->id]);
        $out = $rows->groupBy(fn ($i) => trim((string) $i->barcode) !== '' ? trim($i->barcode) . '|' . trim($i->name) : 'i' . $i->id)->map(fn ($g) => [
            'i' => $g->count() === 1 ? (int) $g[0]->local_id : null, 'store' => $g->count() === 1 ? ($sid[$g[0]->store_uuid] ?? null) : null,
            'locs' => $g->map(fn ($i) => ['i' => (int) $i->local_id, 'store' => $sid[$i->store_uuid] ?? null, 'b' => $names[$i->store_uuid] ?? '', 'q' => (float) $i->qty])->values(),
            'name' => $g[0]->name, 'barcode' => $g[0]->barcode, 'unit' => $g[0]->unit, 'qty' => round($g->sum('qty'), 3), 'price' => (float) $g[0]->retail_price,
            'value' => $boss ? round($g->sum(fn ($i) => $i->qty * $i->cost), 2) : null, 'short' => $g->contains(fn ($i) => $i->min_stock > 0 && $i->qty <= $i->min_stock),
            'branches' => $g->map(fn ($i) => ['n' => $names[$i->store_uuid] ?? '', 'q' => (float) $i->qty])->values()])->values();
        return response()->json(['rows' => $out->take(400), 'total' => $out->count(), 'value' => $boss ? round($rows->sum(fn ($i) => max(0, $i->qty) * $i->cost), 2) : null]);
    }

    /** حالة المخزون لفرع واحد (للضبط): ok/low/out/nomin + العدادات، والأصناف مرتبة الأخطر الأول */
    public function minStock(Request $r)
    {
        $u = $this->need('stock');
        $s = $this->stores($u)->firstWhere('id', (int) $r->query('store')) ?? ($this->stores($u)->count() === 1 ? $this->stores($u)->first() : abort(422, 'اختر الفرع'));
        $q = trim($this->txt($r, 'q')); $f = $this->txt($r, 'f');
        $all = DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->orderByDesc('local_id')->get(['local_id', 'name', 'barcode', 'qty', 'min_stock', 'unit'])
            ->unique(fn ($i) => trim((string) $i->barcode) !== '' ? trim($i->barcode) . '|' . trim($i->name) : 'i' . $i->local_id)->values(); // المكرر القديم (اتمسح من الفرع) ما يظهرش
        $st = fn ($i) => $i->qty <= 0 ? 'out' : ($i->min_stock > 0 && $i->qty <= $i->min_stock ? 'low' : 'ok');
        $cnt = ['total' => $all->count(), 'out' => $all->filter(fn ($i) => $st($i) === 'out')->count(), 'low' => $all->filter(fn ($i) => $st($i) === 'low')->count(), 'nomin' => $all->filter(fn ($i) => !($i->min_stock > 0))->count()];
        $rows = $all->when($q !== '', fn ($c) => $c->filter(fn ($i) => mb_stripos($i->name, $q) !== false || $i->barcode === $q))
            ->when(in_array($f, ['out', 'low', 'ok'], true), fn ($c) => $c->filter(fn ($i) => $st($i) === $f))->when($f === 'nomin', fn ($c) => $c->filter(fn ($i) => !($i->min_stock > 0)))
            ->when($f === 'short', fn ($c) => $c->filter(fn ($i) => $st($i) !== 'ok'))
            ->sortBy([fn ($a, $b) => ['out' => 0, 'low' => 1, 'ok' => 2][$st($a)] <=> ['out' => 0, 'low' => 1, 'ok' => 2][$st($b)], fn ($a, $b) => strcmp($a->name, $b->name)])->values();
        return response()->json(['count' => $cnt, 'total' => $rows->count(), 'store' => $s->id, 'rows' => $rows->take(300)->map(fn ($i) => ['i' => (int) $i->local_id, 'n' => $i->name, 'b' => $i->barcode, 'q' => (float) $i->qty, 'm' => (float) $i->min_stock, 'u' => $i->unit, 's' => $st($i)])->values()]);
    }

    /** حفظ الحد الأدنى لأصناف كتير مرة واحدة: بيتبعت للفرع (يتسجل في الأصناف) ويتحدث هنا فوراً */
    public function minStockSave(Request $r)
    {
        $u = $this->need('minstock');
        $d = $r->validate(['store' => 'required|integer', 'items' => 'required|array|min:1|max:500', 'items.*.i' => 'required|integer', 'items.*.m' => 'required|numeric|min:0|max:100000000']);
        $s = $this->sellStore($r, $u);
        $this->needVersion($s, 'minstock', 'تحديد الحد الأدنى من الموقع');
        $mine = DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->whereIn('local_id', array_column($d['items'], 'i'))->pluck('local_id')->map(fn ($i) => (int) $i)->flip(); // أصناف الفرع ده بس
        $items = collect($d['items'])->filter(fn ($x) => isset($mine[(int) $x['i']]))->map(fn ($x) => ['i' => (int) $x['i'], 'm' => round((float) $x['m'], 3)])->values();
        abort_if($items->isEmpty(), 422, 'لا توجد أصناف صالحة للحفظ');
        foreach ($items as $x) DB::table('cloud_items')->where(['store_uuid' => $s->store_uuid, 'local_id' => $x['i']])->update(['min_stock' => $x['m']]);
        DB::table('cloud_orders')->insert(['store_uuid' => $s->store_uuid, 'request_id' => (string) \Illuminate\Support\Str::uuid(), 'kind' => 'minstock', 'payload' => json_encode(['items' => $items], JSON_UNESCAPED_UNICODE),
            'print' => false, 'created_by' => $u->name, 'status' => 'pending', 'approved_by' => $u->name, 'created_at' => now(), 'updated_at' => now()]);
        \App\Support\Beacon::bump($s->store_uuid);
        return response()->json(['ok' => true, 'saved' => $items->count()]);
    }

    /** تسوية رصيد لحظية أو حذف صنف من الموبايل: للمالك/المعتمد بس، والفرع بيطبّقها بالفرق عن اللي شافه (من غير جرد ولا قفل) */
    public function itemAdjust(Request $r)
    {
        $u = $this->need('adjust');
        abort_unless($this->approver($u), 403, 'التسوية والحذف للمالك أو اللي عنده صلاحية الاعتماد');
        $d = $r->validate(['store' => 'required|integer', 'item' => 'required|integer', 'action' => 'required|in:set,delete', 'qty' => 'required_if:action,set|nullable|numeric|min:0|max:10000000', 'seen' => 'nullable|numeric', 'request_id' => 'required|uuid']);
        $s = $this->sellStore($r, $u);
        $this->needVersion($s, 'adjust', 'التسوية والحذف من الموقع');
        $it = DB::table('cloud_items')->where(['store_uuid' => $s->store_uuid, 'local_id' => $d['item']])->first() ?? abort(422, 'الصنف غير موجود (حدّث الصفحة)');
        abort_if(DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->where('status', 'open')->exists(), 422, 'يوجد جرد مفتوح للفرع، اعتمده أو ألغِه الأول');
        abort_if($d['action'] === 'delete' && abs((float) $it->qty) > 0.0005, 422, 'رصيد الصنف مش صفر، سوّي الرصيد لصفر الأول');
        $pl = ['item' => (int) $d['item'], 'action' => $d['action'], 'name' => mb_substr($it->name, 0, 200)] + ($d['action'] === 'set' ? ['qty' => round((float) $d['qty'], 3), 'seen' => round((float) ($d['seen'] ?? $it->qty), 3)] : []);
        DB::table('cloud_orders')->insertOrIgnore(['store_uuid' => $s->store_uuid, 'request_id' => $d['request_id'], 'kind' => 'adjust', 'payload' => json_encode($pl, JSON_UNESCAPED_UNICODE), 'print' => false,
            'created_by' => $u->name, 'status' => 'pending', 'approved_by' => $u->name, 'created_at' => now(), 'updated_at' => now()]);
        \App\Support\Beacon::bump($s->store_uuid);
        return $this->orderStatus(DB::table('cloud_orders')->where('request_id', $d['request_id'])->value('id'));
    }

    /** خزائن الفرع + الدرج + الوردية المفتوحة (للخزائن وقفل الوردية من الموبايل) */
    public function safes(Request $r)
    {
        $u = $this->me() ?? abort(401);
        abort_unless(array_intersect(['safes', 'shift'], $u->perms), 403, 'ليس لديك صلاحية');
        $s = $this->sellStore($r, $u);
        $shift = DB::table('cloud_shifts')->where('store_uuid', $s->store_uuid)->where('status', 'open')->orderByDesc('local_id')->first(['local_id as id', 'shift_no as no', 'started_at', 'started_by']);
        return response()->json(['safes' => DB::table('cloud_safes')->where('store_uuid', $s->store_uuid)->orderBy('local_id')->get(['local_id as id', 'name', 'type', 'balance', 'status']),
            'drawer' => DB::table('cloud_cash')->where('store_uuid', $s->store_uuid)->where('name', 'like', 'درج الكاشير%')->value('balance'), 'shift' => $shift,
            'synced' => DB::table('hq_stores')->where('id', $s->id)->value('synced_until')]);
    }

    /** إدارة الفرع من الموبايل (للمالك/المعتمد): صنف جديد/تعديل، خزنة جديدة/حركة، قفل الوردية ← الفرع بينفذها بكود البرنامج */
    public function branchOp(Request $r)
    {
        $kind = (string) $r->input('kind');
        abort_unless(in_array($kind, ['item', 'safe', 'shift'], true), 422);
        $u = $this->need(['item' => 'items', 'safe' => 'safes', 'shift' => 'shift'][$kind]);
        abort_unless($this->approver($u), 403, 'العملية دي للمالك أو اللي عنده صلاحية الاعتماد');
        $s = $this->sellStore($r, $u);
        $this->needVersion($s, $kind, ['item' => 'إضافة وتعديل الأصناف', 'safe' => 'الخزائن', 'shift' => 'قفل الوردية'][$kind] . ' من الموقع');
        $d = $r->validate(['request_id' => 'required|uuid'] + match ($kind) {
            'item' => ['item' => 'nullable|integer', 'name' => 'required|string|max:200', 'barcode' => 'nullable|string|max:60', 'unit' => 'required|string|max:30',
                'price' => 'required|numeric|min:0|max:10000000', 'cost' => 'nullable|numeric|min:0|max:10000000', 'min' => 'nullable|numeric|min:0|max:10000000'],
            'safe' => ['action' => 'required|in:add,tx', 'name' => 'required_if:action,add|nullable|string|max:80', 'type' => 'required|string|max:20', 'safe' => 'required_if:action,tx|nullable|integer',
                'to' => 'nullable|integer', 'amount' => 'required_if:action,tx|nullable|numeric|min:0.01|max:100000000', 'note' => 'nullable|string|max:200'],
            default => ['shift' => 'required|integer', 'counted' => 'nullable|numeric|min:0|max:100000000', 'note' => 'nullable|string|max:200'],
        });
        if ($kind === 'item' && ($bar = trim((string) ($d['barcode'] ?? ''))) !== '') {
            abort_if(DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->where('barcode', $bar)->when($d['item'] ?? null, fn ($q, $i) => $q->where('local_id', '!=', $i))->exists(), 422, "الباركود {$bar} متسجل لصنف تاني");
        }
        if ($kind === 'safe' && $d['action'] === 'tx') abort_unless(in_array($d['type'], ['deposit', 'withdraw', 'transfer'], true) && ($d['type'] !== 'transfer' || !empty($d['to'])), 422, 'اختار الخزنة اللي هتحوّل لها');
        $pl = collect($d)->except('request_id')->map(fn ($v) => is_string($v) ? mb_substr(strip_tags($v), 0, 200) : $v)->all();
        DB::table('cloud_orders')->insertOrIgnore(['store_uuid' => $s->store_uuid, 'request_id' => $d['request_id'], 'kind' => $kind, 'payload' => json_encode($pl, JSON_UNESCAPED_UNICODE), 'print' => false,
            'created_by' => $u->name, 'status' => 'pending', 'approved_by' => $u->name, 'created_at' => now(), 'updated_at' => now()]);
        \App\Support\Beacon::bump($s->store_uuid);
        return $this->orderStatus(DB::table('cloud_orders')->where('request_id', $d['request_id'])->value('id'));
    }

    public function parties(Request $r)
    {
        $u = $this->need('balances');
        $names = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => [$s->id, $s->branch_name ?: $s->name]]);
        $q = trim($this->txt($r, 'q'));
        return response()->json(['rows' => DB::table('cloud_parties')->whereIn('store_uuid', $this->uuids($r))->where('kind', $r->query('kind') === 'supplier' ? 'supplier' : 'customer')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "$q%")))
            ->when(!$q, fn ($x) => $x->where('balance', '!=', 0))->orderByDesc(DB::raw('ABS(balance)'))->limit(300)->get(['store_uuid', 'kind', 'local_id', 'name', 'phone', 'balance'])
            ->map(fn ($p) => ['store' => $names[$p->store_uuid][0] ?? 0, 'branch' => $names[$p->store_uuid][1] ?? '', 'kind' => $p->kind, 'id' => $p->local_id, 'name' => $p->name, 'phone' => $p->phone, 'balance' => (float) $p->balance]),
            'vouchers' => DB::table('cloud_vouchers')->whereIn('store_uuid', $this->uuids($r))->when(!in_array('counts_manage', $u->perms) && $u->role !== 'owner', fn ($x) => $x->where('created_by', $u->name))
                ->orderByDesc('id')->limit(30)->get(['type', 'party_name', 'amount', 'status', 'created_by', 'approved_by', 'reject_reason', 'created_at'])]);
    }

    /** سند قبض/صرف من الموبايل ← بيتعتمد في الفرع (Maker-Checker) */
    /** الكاشير المربوط بالمستخدم في الفرع ده (لو موجود لسه في الفرع): فواتيره وسنداته من التليفون بتتسجل على حسابه في الوردية */
    private function cashierFor(object $u, object $s): ?int
    {
        $id = (int) ($u->links[$s->id] ?? 0);
        if ($id && DB::table('cloud_cashiers')->where('store_uuid', $s->store_uuid)->where('local_id', $id)->exists()) return $id;
        return $this->approver($u) ? 0 : null; // المالك/المدير من غير ربط ← 0 = مدير الفرع في الجهاز (تلقائي)
    }

    /** المالك أو اللي ليه صلاحية "اعتماد عمليات المستخدمين": عملياته بتتسجل في الفرع على طول */
    protected function approver(object $u): bool
    {
        return $u->role === 'owner' || in_array('approve', $u->perms, true);
    }

    /** سند قبض/صرف لعميل أو مورد، أو مصروف: المدير ← الفرع على طول، المستخدم العادي ← "بانتظار موافقة المدير" */
    public function voucher(Request $r)
    {
        $expense = $r->input('type') === 'expense';
        $u = $this->need($expense ? 'expense' : 'collect');
        $d = $r->validate(['store' => 'required|integer', 'type' => 'required|in:receipt,payment,expense', 'party_kind' => $expense ? 'nullable' : 'required|in:customer,supplier',
            'party_id' => $expense ? 'nullable' : 'required|integer', 'item' => $expense ? 'required|string|max:120' : 'nullable', 'amount' => 'required|numeric|gt:0|max:100000000', 'note' => 'nullable|string|max:500']);
        $s = $this->stores()->firstWhere('id', $d['store']) ?? abort(403);
        if ($expense) {
            [$kind, $pid, $name] = ['expense', 0, trim($d['item'])];
        } else {
            $p = DB::table('cloud_parties')->where(['store_uuid' => $s->store_uuid, 'kind' => $d['party_kind'], 'local_id' => $d['party_id']])->first() ?? abort(422, 'الطرف غير موجود');
            [$kind, $pid, $name] = [$d['party_kind'], $d['party_id'], $p->name];
        }
        // ضغطة مكررة (حتى لو الاتنين وصلوا في نفس اللحظة) = مرة واحدة؛ مصروفين مختلفين بنفس المبلغ ورا بعض بيتسجلوا الاتنين
        abort_unless(\Illuminate\Support\Facades\Cache::add('cloudv:' . sha1(json_encode([$s->store_uuid, $u->id, $d['type'], $kind, $pid, $name, (float) $d['amount'], $d['note'] ?? ''])), 1, 20), 409, 'نفس العملية اتسجلت من ثواني. لو عايز تكررها استنى نص دقيقة.');
        $auto = $this->approver($u);
        DB::table('cloud_vouchers')->insert(['store_uuid' => $s->store_uuid, 'type' => $d['type'], 'party_kind' => $kind, 'party_id' => $pid, 'party_name' => $name,
            'amount' => $d['amount'], 'note' => $d['note'] ?? null, 'created_by' => $u->name, 'status' => $auto ? 'pending' : 'review', 'auto' => $auto,
            'approved_by' => $auto ? $u->name : null, 'cashier_id' => $this->cashierFor($u, $s), 'created_at' => now(), 'updated_at' => now()]);
        $auto && \App\Support\Beacon::bump($s->store_uuid);
        return response()->json(['ok' => true, 'status' => $auto ? 'pending' : 'review',
            'message' => $auto ? 'تم الإرسال للفرع وسيُسجَّل خلال ثوانٍ' : 'تم الإرسال للمدير للموافقة، وسيُسجَّل في الفرع بعد موافقته']);
    }

    /** الطلبات اللي مستنية موافقة المدير (سندات/مصروفات/مرتجعات/آجل/خصم من مستخدمين عاديين) */
    public function approvals()
    {
        $u = $this->need('approve');
        $uuids = $this->stores($u)->pluck('store_uuid');
        $names = $this->stores($u)->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $v = DB::table('cloud_vouchers')->whereIn('store_uuid', $uuids)->where('status', 'review')->orderBy('id')->limit(200)->get()
            ->map(fn ($x) => ['t' => 'voucher', 'id' => $x->id, 'kind' => $x->type, 'name' => $x->party_name, 'party' => $x->party_kind, 'amount' => (float) $x->amount, 'note' => $x->note,
                'by' => $x->created_by, 'at' => (string) $x->created_at, 'branch' => $names[$x->store_uuid] ?? '']);
        $o = DB::table('cloud_orders')->whereIn('store_uuid', $uuids)->where('status', 'review')->orderBy('id')->limit(200)->get()->map(function ($x) use ($names) {
            $p = json_decode($x->payload, true) ?: [];
            return ['t' => 'order', 'id' => $x->id, 'kind' => $x->kind, 'name' => $x->kind === 'return' ? 'مرتجع على فاتورة ' . ($p['invoice'] ?? '') : ($x->kind === 'purchase' ? 'فاتورة شراء ' . (($p['payment'] ?? '') === 'credit' ? 'آجل' : 'نقدي') : 'فاتورة ' . (($p['payment'] ?? '') === 'credit' ? 'آجل' : 'بخصم')),
                'amount' => $x->kind === 'purchase' ? round(collect($p['lines'] ?? [])->sum(fn ($l) => (float) ($l['qty'] ?? 0) * (float) ($l['cost'] ?? 0)) - (float) ($p['discount'] ?? 0), 2) : null,
                'party' => $x->kind === 'purchase' ? DB::table('cloud_parties')->where(['store_uuid' => $x->store_uuid, 'kind' => 'supplier', 'local_id' => (int) ($p['supplier'] ?? 0)])->value('name') : null,
                'lines' => collect($p['lines'] ?? [])->map(fn ($l) => trim(($l['name'] ?? '') . ' × ' . ($l['qty'] ?? '')))->take(12)->implode('، '), 'discount' => (float) ($p['discount'] ?? 0),
                'note' => $p['notes'] ?? null, 'by' => $x->created_by, 'at' => (string) $x->created_at, 'branch' => $names[$x->store_uuid] ?? ''];
        });
        return response()->json(['rows' => $v->concat($o)->sortBy('at')->values()]);
    }

    public function approvalDecide(Request $r)
    {
        $u = $this->need('approve');
        $d = $r->validate(['t' => 'required|in:voucher,order', 'id' => 'required|integer', 'do' => 'required|in:approve,reject', 'reason' => 'nullable|string|max:300']);
        $table = $d['t'] === 'voucher' ? 'cloud_vouchers' : 'cloud_orders';
        $row = DB::table($table)->whereIn('store_uuid', $this->stores($u)->pluck('store_uuid'))->where('id', $d['id'])->first() ?? abort(404);
        abort_unless($row->status === 'review', 422, 'تم البت في هذا الطلب من قبل');
        $ok = $d['do'] === 'approve';
        DB::table($table)->where('id', $row->id)->where('status', 'review')->update(['status' => $ok ? 'pending' : 'rejected', 'approved_by' => $u->name,
            'reject_reason' => $ok ? null : (trim($d['reason'] ?? '') ?: 'بدون سبب'), 'updated_at' => now()] + ($d['t'] === 'voucher' ? ['auto' => $ok] : []));
        $ok && \App\Support\Beacon::bump($row->store_uuid);
        return response()->json(['ok' => true]);
    }

    private function dayParam(Request $r): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('day')) ? $r->query('day') : now()->toDateString();
    }

    /** سجل عمليات الموقع في يوم: المدير يشوف الكل (مين عمل إيه ومين وافق)، والمستخدم يشوف عملياته هو بس */
    public function activity(Request $r)
    {
        $u = $this->me() ?? abort(401);
        $day = $this->dayParam($r);
        $names = $this->stores($u)->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $w = fn ($t) => DB::table($t)->whereIn('store_uuid', array_intersect($this->uuids($r), $names->keys()->all()))
            ->whereBetween('created_at', [$day . ' 00:00:00', $day . ' 23:59:59'])->when(!$this->approver($u), fn ($q) => $q->where('created_by', $u->name))->orderByDesc('id')->limit(300);
        $state = fn ($s) => ['review' => 'review', 'pending' => 'sending', 'sent' => 'sending', 'approved' => 'done', 'applied' => 'done', 'done' => 'done'][$s] ?? $s;
        $v = $w('cloud_vouchers')->get()->map(fn ($x) => ['op' => $x->type === 'expense' ? 'مصروف' : ($x->type === 'receipt' ? 'تحصيل من' : 'صرف لـ'), 'name' => $x->party_name,
            'amount' => (float) $x->amount, 'by' => $x->created_by, 'ok_by' => $x->approved_by, 'state' => $state($x->status), 'reason' => $x->reject_reason, 'note' => $x->note,
            'at' => (string) $x->created_at, 'branch' => $names[$x->store_uuid] ?? '']);
        $o = $w('cloud_orders')->whereNotIn('kind', ['minstock', 'adjust'])->get()->map(function ($x) use ($state, $names) {
            $p = json_decode($x->payload, true) ?: []; $res = json_decode((string) $x->result, true) ?: [];
            return ['op' => $x->kind === 'return' ? 'مرتجع' : ($x->kind === 'purchase' ? 'فاتورة شراء' : 'فاتورة بيع'), 'name' => ($res['number'] ?? null) ? '#' . $res['number'] : ($x->kind === 'return' ? 'على فاتورة ' . ($p['invoice'] ?? '') : (($p['payment'] ?? '') === 'credit' ? 'آجل' : 'نقدي')),
                'amount' => (float) ($res['total'] ?? 0), 'by' => $x->created_by, 'ok_by' => $x->approved_by, 'state' => $state($x->status),
                'reason' => $x->status === 'rejected' ? $x->reject_reason : ($x->status === 'failed' ? ($res['message'] ?? null) : null),
                'note' => collect($p['lines'] ?? [])->map(fn ($l) => trim(($l['name'] ?? '') . ' × ' . ($l['qty'] ?? '')))->take(8)->implode('، '), 'at' => (string) $x->created_at, 'branch' => $names[$x->store_uuid] ?? ''];
        });
        return response()->json(['day' => $day, 'rows' => $v->concat($o)->sortByDesc('at')->values()]);
    }

    /** أرشيف مبيعات اليوم (الفواتير اللي اترفعت من الفرع)؛ الربح والتكلفة للمدير بس */
    public function invoices(Request $r)
    {
        $u = $this->me() ?? abort(401);
        abort_unless(array_intersect(['reports', 'sell'], $u->perms), 403, 'ليس لديك صلاحية');
        $day = $this->dayParam($r);
        $boss = $this->approver($u);
        $names = $this->stores($u)->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $ids = $this->stores($u)->pluck('id', 'store_uuid');
        $rows = DB::table('cloud_invoices')->whereIn('store_uuid', array_intersect($this->uuids($r), $names->keys()->all()))->where('invoice_date', $day)->orderByDesc('invoice_time')->orderByDesc('local_id')->limit(1000)->get();
        $live = $rows->where('status', '!=', 'cancelled');
        return response()->json(['day' => $day, 'boss' => $boss, 'count' => $live->count(), 'sales' => round($live->sum('net_value'), 2), 'profit' => $boss ? round($live->sum('profit_total'), 2) : null,
            'rows' => $rows->map(fn ($i) => ['id' => $i->id, 'no' => $i->order_no, 'customer' => $i->customer_name, 'type' => $i->order_type, 'pay' => $i->payment_type, 'by' => $i->created_by,
                'time' => $i->invoice_time, 'total' => (float) $i->net_value, 'due' => (float) $i->due_amount, 'cancelled' => $i->status === 'cancelled',
                'returned' => (float) $i->returns_value, 'profit' => $boss ? (float) $i->profit_total : null, 'branch' => $names[$i->store_uuid] ?? '', 'store' => $ids[$i->store_uuid] ?? 0])->values()]);
    }

    public function invoiceLines(int $id)
    {
        $u = $this->me() ?? abort(401);
        abort_unless(array_intersect(['reports', 'sell'], $u->perms), 403);
        $i = DB::table('cloud_invoices')->whereIn('store_uuid', $this->stores($u)->pluck('store_uuid'))->find($id) ?? abort(404);
        $boss = $this->approver($u);
        return response()->json(['lines' => DB::table('cloud_invoice_items')->where('store_uuid', $i->store_uuid)->where('invoice_local_id', $i->local_id)->where('deleted', false)
            ->get(['name', 'qty', 'returned_qty', 'price', 'total', 'cost'])->map(fn ($l) => ['name' => $l->name, 'qty' => (float) $l->qty, 'ret' => (float) $l->returned_qty, 'price' => (float) $l->price,
                'total' => (float) $l->total] + ($boss ? ['profit' => round(($l->price - $l->cost) * ($l->qty - $l->returned_qty), 2)] : []))]);
    }

    // ================= المستخدمين (صاحب الحساب بس) =================
    private function owner(): object
    {
        $u = $this->me() ?? abort(401);
        abort_unless($u->role === 'owner', 403);
        return $u;
    }

    public function users()
    {
        $o = $this->owner();
        return response()->json(['rows' => DB::table('cloud_users')->where('merchant_id', $o->merchant_id)->orderByRaw("role = 'owner' desc")->orderBy('name')
            ->get(['id', 'name', 'username', 'role', 'permissions', 'stores', 'active', 'last_login_at', 'cashiers'])
            ->map(fn ($x) => ['perms' => json_decode((string) $x->permissions, true) ?: [], 'stores' => json_decode((string) $x->stores, true), 'links' => json_decode((string) $x->cashiers, true) ?: (object) []] + (array) $x),
            // كاشيرات كل فرع (للربط)
            'cashiers' => $this->stores($o)->mapWithKeys(fn ($s) => [$s->id => DB::table('cloud_cashiers')->where('store_uuid', $s->store_uuid)->orderBy('name')->get(['local_id as id', 'name'])])]);
    }

    public function userSave(Request $r, int $id = 0)
    {
        $o = $this->owner();
        $d = $r->validate(['name' => 'required|string|max:120', 'username' => 'required|string|min:3|max:60|unique:cloud_users,username' . ($id ? ",$id" : ''),
            'password' => ($id ? 'nullable' : 'required') . '|string|min:6|max:100', 'perms' => 'array', 'perms.*' => 'in:' . implode(',', array_keys(self::PERMS)),
            'stores' => 'nullable|array', 'stores.*' => 'integer', 'active' => 'boolean', 'links' => 'nullable|array', 'links.*' => 'nullable|integer']);
        abort_if(DB::table('cloud_users')->where('merchant_id', $o->merchant_id)->where('name', $d['name'])->where('id', '!=', $id)->exists(), 422, 'فيه مستخدم بنفس الاسم، غيّر الاسم (العمليات بتتسجل بيه)');
        $mine = $this->stores($o)->keyBy('id');
        $links = collect($d['links'] ?? [])->filter(fn ($c, $sid) => $c && isset($mine[$sid]) && DB::table('cloud_cashiers')->where('store_uuid', $mine[$sid]->store_uuid)->where('local_id', $c)->exists())
            ->map(fn ($c) => (int) $c)->all();
        $row = ['name' => $d['name'], 'username' => $d['username'], 'permissions' => json_encode(array_values($d['perms'] ?? [])),
            'stores' => isset($d['stores']) ? json_encode(array_values(array_intersect($d['stores'], $this->stores($o)->pluck('id')->all()))) : null,
            'active' => $d['active'] ?? true, 'cashiers' => $links ? json_encode($links) : null, 'updated_at' => now()] + (!empty($d['password']) ? ['password' => Hash::make($d['password'])] : []);
        if ($id) {
            $t = DB::table('cloud_users')->where('id', $id)->where('merchant_id', $o->merchant_id)->first() ?? abort(404);
            abort_if($t->role === 'owner', 422, 'يُعدّل حساب صاحب المحل من "حسابي"');
            DB::table('cloud_users')->where('id', $id)->update($row);
        } else {
            DB::table('cloud_users')->insert($row + ['merchant_id' => $o->merchant_id, 'role' => 'user', 'created_at' => now()]);
        }
        return response()->json(['ok' => true]);
    }

    // ================= الجرد =================
    private function count(int $id, object $u): object
    {
        $c = DB::table('cloud_counts')->where('id', $id)->where('merchant_id', $u->merchant_id)->first() ?? abort(404);
        abort_unless($this->stores($u)->contains('store_uuid', $c->store_uuid), 403);
        $c->manage = in_array('counts_manage', $u->perms, true);
        abort_unless($c->manage || $c->status === 'open', 403, 'تم إغلاق هذا الجرد');
        return $c;
    }

    public function counts(Request $r)
    {
        $u = $this->need('counts');
        $manage = in_array('counts_manage', $u->perms, true);
        $names = $this->stores()->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]);
        $rows = DB::table('cloud_counts')->where('merchant_id', $u->merchant_id)->whereIn('store_uuid', $names->keys())->when(!$manage, fn ($q) => $q->where('status', 'open'))
            ->orderByRaw("status = 'open' desc")->orderByDesc('id')->limit(100)->get();
        $prog = DB::table('cloud_count_lines')->whereIn('count_id', $rows->pluck('id'))->groupBy('count_id')->selectRaw('count_id, COUNT(*) t, COUNT(counted) d')->get()->keyBy('count_id');
        $locks = $manage ? DB::table('hq_stores')->whereIn('id', $this->stores()->pluck('id'))->get(['id', 'name', 'branch_name', 'sales_locked_count', 'sales_lock_seen_at'])
            ->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name, 'locked' => (bool) $s->sales_locked_count, 'seen' => $s->sales_lock_seen_at])->values() : [];
        return response()->json(['manage' => $manage, 'locks' => $locks, 'rows' => $rows->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'branch' => $names[$c->store_uuid] ?? '', 'blind' => (bool) $c->blind,
            'lock' => $c->lock_sales ? $c->lock_state : null,
            'status' => $c->status, 'by' => $c->created_by, 'at' => $c->created_at, 'total' => (int) ($prog[$c->id]->t ?? 0), 'done' => (int) ($prog[$c->id]->d ?? 0),
            'result' => json_decode((string) $c->result, true)])]);
    }

    public function countCreate(Request $r)
    {
        $u = $this->need('counts_manage');
        $d = $r->validate(['store' => 'required|integer', 'name' => 'nullable|string|max:120', 'blind' => 'boolean', 'lock' => 'boolean']);
        $s = $this->stores()->firstWhere('id', $d['store']) ?? abort(403);
        abort_if(DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->where('status', 'open')->exists(), 422, 'يوجد جرد مفتوح لهذا الفرع، اعتمده أو ألغِه أولاً');
        abort_unless(DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->exists(), 422, 'لم تُرفع أصناف الفرع بعد');
        $id = DB::transaction(function () use ($d, $s, $u) {
            $id = DB::table('cloud_counts')->insertGetId(['merchant_id' => $u->merchant_id, 'store_uuid' => $s->store_uuid, 'name' => trim((string) ($d['name'] ?? '')) ?: 'جرد ' . now()->format('d/m/Y'),
                'blind' => $d['blind'] ?? false, 'lock_sales' => $d['lock'] ?? false, 'lock_state' => !empty($d['lock']) ? 'waiting' : 'none',
                'status' => 'open', 'created_by' => $u->name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->orderBy('id')->select(['local_id', 'name', 'barcode', 'qty', 'cost'])
                ->chunk(500, fn ($ch) => DB::table('cloud_count_lines')->insert($ch->map(fn ($i) => ['count_id' => $id, 'item_local_id' => $i->local_id, 'name' => $i->name, 'barcode' => $i->barcode,
                    'expected' => $i->qty, 'cost' => $i->cost, 'created_at' => now(), 'updated_at' => now()])->all()));
            return $id;
        });
        empty($d['lock']) || \App\Support\Beacon::bump($s->store_uuid); // قفل البيع: الفرع يقفل خلال ثواني
        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function countPage(int $id)
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless(in_array('counts', $u->perms, true), 403);
        $c = $this->count($id, $u);
        return view('cloud.count', ['c' => $c, 'u' => $u, 'branch' => $this->stores($u)->firstWhere('store_uuid', $c->store_uuid)]);
    }

    /** كل أصناف الجرد مرة واحدة للتليفون (البحث والسكان بيحصلوا على التليفون نفسه) */
    public function countItems(int $id)
    {
        $u = $this->need('counts');
        $c = $this->count($id, $u);
        $show = $c->manage || !$c->blind;
        $packs = DB::table('cloud_items')->where('store_uuid', $c->store_uuid)->whereNotNull('sub_units')->pluck('sub_units', 'local_id');
        $lines = DB::table('cloud_count_lines')->where('count_id', $id)->get();
        return response()->json(['now' => now()->toDateTimeString(), 'show' => $show, 'status' => $c->status, 'manage' => $c->manage, 'me' => $u->id, 'waiting' => $this->waiting($c),
            'units' => DB::table('cloud_items')->where('store_uuid', $c->store_uuid)->pluck('unit', 'local_id'),
            'rows' => $lines->map(fn ($l) => $this->line($l, $u, $show) + ['n' => $l->name, 'b' => $l->barcode,
                'p' => collect(json_decode((string) ($packs[$l->item_local_id] ?? ''), true) ?: [])->map(fn ($p) => ['n' => $p['name'] ?? '', 'f' => (float) ($p['factor'] ?? 1), 'b' => (string) ($p['barcode'] ?? '')])
                    ->filter(fn ($p) => $p['f'] > 0)->values()])]);
    }

    private function line(object $l, object $u, bool $show): array
    {
        $lockedByOther = $l->lock_user && $l->lock_user != $u->id && $l->lock_until && strtotime($l->lock_until) > time();
        return ['i' => (int) $l->item_local_id, 'e' => $show ? (float) $l->expected : null, 'c' => $l->counted === null ? null : (float) $l->counted, 'by' => $l->counted_by,
            'at' => $l->counted_at, 'h' => json_decode((string) $l->history, true) ?: [], 'lk' => $lockedByOther];
    }

    /** اللي اتغير من آخر مرة (كل كام ثانية): العدّ + الأقفال */
    public function countChanges(Request $r, int $id)
    {
        $u = $this->need('counts');
        $c = $this->count($id, $u);
        $show = $c->manage || !$c->blind;
        $since = date('Y-m-d H:i:s', strtotime($this->txt($r, 'since')) ?: time() - 60);
        return response()->json(['now' => now()->toDateTimeString(), 'status' => $c->status, 'waiting' => $this->waiting($c),
            'rows' => DB::table('cloud_count_lines')->where('count_id', $id)->where('updated_at', '>=', $since)->get()->map(fn ($l) => $this->line($l, $u, $show))]);
    }

    /** فتح صنف للعدّ: بيتقفل على المستخدم ده دقيقتين (بيتجدد وهو فاتحه)، ومحدش تاني يشوفه */
    public function countLock(Request $r, int $id)
    {
        $u = $this->need('counts');
        $c = $this->count($id, $u);
        abort_unless($c->status === 'open', 422, 'تم إغلاق الجرد');
        abort_if($this->waiting($c), 423, 'في انتظار تأكيد قفل البيع في الفرع، سيبدأ العدّ فور التأكيد');
        $item = (int) $r->input('item');
        $q = DB::table('cloud_count_lines')->where('count_id', $id)->where('item_local_id', $item);
        if ($r->boolean('release')) {
            (clone $q)->where('lock_user', $u->id)->update(['lock_user' => null, 'lock_until' => null, 'updated_at' => now()]);
            return response()->json(['ok' => true]);
        }
        $ok = (clone $q)->where(fn ($w) => $w->whereNull('lock_user')->orWhere('lock_user', $u->id)->orWhere('lock_until', '<', now()))
            ->update(['lock_user' => $u->id, 'lock_until' => now()->addMinutes(2), 'updated_at' => now()]);
        return $ok ? response()->json(['ok' => true]) : response()->json(['ok' => false, 'message' => 'مستخدم آخر يعدّ هذا الصنف الآن'], 409);
    }

    public function countSave(Request $r, int $id)
    {
        $u = $this->need('counts');
        $c = $this->count($id, $u);
        abort_unless($c->status === 'open', 422, 'تم إغلاق الجرد، لا يمكن التعديل');
        abort_if($this->waiting($c), 423, 'في انتظار تأكيد قفل البيع في الفرع، سيبدأ العدّ فور التأكيد');
        $d = $r->validate(['item' => 'required|integer', 'counted' => 'required|numeric|min:0|max:1000000', 'force' => 'boolean']);
        return DB::transaction(function () use ($d, $u, $c, $id) {
            $l = DB::table('cloud_count_lines')->where('count_id', $id)->where('item_local_id', $d['item'])->lockForUpdate()->first() ?? abort(404);
            if ($l->lock_user && $l->lock_user != $u->id && strtotime((string) $l->lock_until) > time()) {
                return response()->json(['ok' => false, 'message' => 'مستخدم آخر يعدّ هذا الصنف الآن'], 409);
            }
            $n = round((float) $d['counted'], 3);
            if ($l->counted !== null && (float) $l->counted == $n && $l->counted_by === $u->name) { // نفس الحفظ اتبعت تاني
                return response()->json(['ok' => true, 'row' => $this->line($l, $u, $c->manage || !$c->blind)]);
            }
            $exp = (float) (DB::table('cloud_items')->where('store_uuid', $c->store_uuid)->where('local_id', $d['item'])->value('qty') ?? $l->expected);
            if (empty($d['force']) && abs($n - $exp) > max(20, abs($exp) * 2)) { // رقم بعيد جداً عن المتسجل (صفر زيادة مثلاً)
                return response()->json(['ok' => false, 'confirm' => true, 'message' => 'هذا الرقم بعيد جداً عن المسجل، هل أنت متأكد؟'], 422);
            }
            $h = json_decode((string) $l->history, true) ?: [];
            $h[] = ['from' => $l->counted === null ? null : (float) $l->counted, 'to' => $n, 'by' => $u->name, 'at' => now()->format('Y-m-d H:i')];
            DB::table('cloud_count_lines')->where('id', $l->id)->update(['counted' => $n, 'expected' => $exp, 'counted_by' => $u->name, 'counted_at' => now(), 'history' => json_encode($h, JSON_UNESCAPED_UNICODE),
                'lock_user' => null, 'lock_until' => null, 'updated_at' => now()]);
            return response()->json(['ok' => true, 'row' => $this->line(DB::table('cloud_count_lines')->find($l->id), $u, $c->manage || !$c->blind)]);
        });
    }

    /** "لم يُعدّ" ← صفر: كل صنف لسه ما اتعدّش (ومش مفتوح عند حد تاني) بيتسجل صفر، مرة واحدة وبسجل التعديلات */
    public function countZeroRest(int $id)
    {
        $u = $this->need('counts_manage');
        $c = $this->count($id, $u);
        abort_unless($c->status === 'open', 422, 'تم إغلاق الجرد، لا يمكن التعديل');
        abort_if($this->waiting($c), 423, 'في انتظار تأكيد قفل البيع في الفرع');
        $ids = DB::transaction(function () use ($id, $u, $c) {
            $lines = DB::table('cloud_count_lines')->where('count_id', $id)->whereNull('counted')
                ->where(fn ($q) => $q->whereNull('lock_user')->orWhere('lock_user', $u->id)->orWhere('lock_until', '<', now()))->lockForUpdate()->get();
            $qty = DB::table('cloud_items')->where('store_uuid', $c->store_uuid)->whereIn('local_id', $lines->pluck('item_local_id'))->pluck('qty', 'local_id');
            foreach ($lines as $l) {
                DB::table('cloud_count_lines')->where('id', $l->id)->whereNull('counted')->update(['counted' => 0, 'expected' => (float) ($qty[$l->item_local_id] ?? $l->expected), 'counted_by' => $u->name,
                    'counted_at' => now(), 'history' => json_encode([['from' => null, 'to' => 0, 'by' => $u->name . ' (تصفير اللي لم يُعدّ)', 'at' => now()->format('Y-m-d H:i')]], JSON_UNESCAPED_UNICODE),
                    'lock_user' => null, 'lock_until' => null, 'updated_at' => now()]);
            }
            return $lines->pluck('id');
        });
        $show = $c->manage || !$c->blind;
        return response()->json(['ok' => true, 'count' => $ids->count(), 'rows' => DB::table('cloud_count_lines')->whereIn('id', $ids)->get()->map(fn ($l) => $this->line($l, $u, $show))]);
    }

    /** جرد بقفل والفرع لسه ما أكدش إنه قفل البيع ← ممنوع العدّ */
    private function waiting(object $c): bool
    {
        return $c->lock_sales && $c->lock_state === 'waiting' && $c->status === 'open';
    }

    /** "فتح البيع في كل الأجهزة" لفرع: لو الجرد اتعتمد والفرع لسه قافل (أو أي مشكلة)، بيتفتح أول ما الجهاز يتصل */
    public function unlockStore(int $id)
    {
        $u = $this->need('counts_manage');
        $s = $this->stores($u)->firstWhere('id', $id) ?? abort(403);
        DB::table('hq_stores')->where('id', $s->id)->update(['sales_unlock_at' => now()]);
        DB::table('cloud_counts')->where('store_uuid', $s->store_uuid)->whereIn('lock_state', ['waiting', 'locked'])->update(['lock_state' => 'overridden', 'updated_at' => now()]);
        \App\Support\Beacon::bump($s->store_uuid);
        return response()->json(['ok' => true]);
    }

    /** نتيجة الجرد للمدير: العجز والزيادة بالتكلفة (الأصناف اللي ما اتعدتش مش بتتغير) */
    public function countReport(int $id)
    {
        $u = $this->need('counts_manage');
        $c = $this->count($id, $u);
        $lines = DB::table('cloud_count_lines')->where('count_id', $id)->whereNotNull('counted')->get();
        $rows = $lines->map(fn ($l) => ['name' => $l->name, 'barcode' => $l->barcode, 'expected' => (float) $l->expected, 'counted' => (float) $l->counted, 'diff' => round($l->counted - $l->expected, 3),
            'value' => round(($l->counted - $l->expected) * $l->cost, 2), 'by' => $l->counted_by, 'h' => json_decode((string) $l->history, true) ?: []])->sortBy('value')->values();
        return response()->json(['name' => $c->name, 'status' => $c->status, 'total' => DB::table('cloud_count_lines')->where('count_id', $id)->count(), 'counted' => $lines->count(),
            'short' => round($rows->where('value', '<', 0)->sum('value'), 2), 'over' => round($rows->where('value', '>', 0)->sum('value'), 2),
            'rows' => $rows->filter(fn ($x) => $x['diff'] != 0 || count($x['h']) > 1)->values(), 'result' => json_decode((string) $c->result, true)]);
    }

    /** اعتماد (بينزل للفرع في المزامنة الجاية ويتطبق مرة واحدة) أو إلغاء */
    public function countAction(Request $r, int $id)
    {
        $u = $this->need('counts_manage');
        $c = $this->count($id, $u);
        abort_unless($c->status === 'open', 422, 'تم إغلاق هذا الجرد من قبل');
        $do = $r->validate(['do' => 'required|in:approve,cancel'])['do'];
        if ($do === 'approve') {
            abort_unless(DB::table('cloud_count_lines')->where('count_id', $id)->whereNotNull('counted')->exists(), 422, 'لم يتم عدّ أي صنف');
            $rep = $this->countReport($id)->getData(true);
            DB::table('cloud_counts')->where('id', $id)->where('status', 'open')->update(['status' => 'approved', 'approved_by' => $u->name, 'approved_at' => now(),
                'result' => json_encode(['short' => $rep['short'], 'over' => $rep['over'], 'counted' => $rep['counted']], JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        } else {
            DB::table('cloud_counts')->where('id', $id)->update(['status' => 'cancelled', 'approved_by' => $u->name, 'updated_at' => now()]);
        }
        DB::table('cloud_count_lines')->where('count_id', $id)->update(['lock_user' => null, 'lock_until' => null]);
        \App\Support\Beacon::bump($c->store_uuid);
        return response()->json(['ok' => true]);
    }

    // ===== البيع والمرتجع من الموبايل: الطلب بيتسجل هنا ← الفرع بيسحبه (Beacon) ويسجله بكود البرنامج ← الرقم بيرجع =====
    /** أقل نسخة برنامج في الفرع لكل ميزة بتتبعت للفرع (فرع قديم ما يفهمهاش ← رسالة واضحة بدل "الفرع رفض") */
    public const MIN_VERSION = ['purchase' => '1.0.25', 'minstock' => '1.0.25', 'adjust' => '1.0.25', 'item' => '1.0.35', 'safe' => '1.0.35', 'shift' => '1.0.35', 'cat' => '1.0.37'];

    private function needVersion(object $s, string $feature, string $label): void
    {
        $v = DB::table('hq_stores')->where('id', $s->id)->value('app_version');
        $min = self::MIN_VERSION[$feature];
        abort_if($v && version_compare($v, $min, '<'), 422, "$label محتاجة تحديث برنامج الفرع لنسخة $min أو أحدث (الفرع دلوقتي على $v). حدّثه من الإعدادات ← تحديث النظام.");
    }

    private function sellStore(Request $r, object $u): object
    {
        return $this->stores($u)->firstWhere('id', (int) $r->input('store')) ?? abort(403, 'الفرع غير متاح');
    }

    public function buyPage()
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless(in_array('buy', $u->perms, true), 403);
        return view('cloud.buy', ['u' => $u, 'approver' => $this->approver($u), 'stores' => $this->stores($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name])->values()]);
    }

    public function sellPage()
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless(in_array('sell', $u->perms, true), 403);
        return view('cloud.sell', ['u' => $u, 'stores' => $this->stores($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name])->values()]);
    }

    /** أصناف الفرع وعملاؤه ومناطقه (الأسعار تقريبية، الفرع بيحسب بأسعاره وقت التسجيل) */
    public function sellData(Request $r)
    {
        $u = $this->me() ?? abort(401);
        abort_unless(array_intersect(['sell', 'buy'], $u->perms), 403, 'ليس لديك صلاحية');
        $s = $this->sellStore($r, $u);
        $w = fn ($t) => DB::table($t)->where('store_uuid', $s->store_uuid);
        $cost = in_array('buy', $u->perms, true) || $this->approver($u); // التكلفة للشراء والمدير بس، مش لكل بياع
        return response()->json([
            'items' => $w('cloud_items')->orderByDesc('local_id')->get(array_merge(['local_id as i', 'name as n', 'barcode as b', 'retail_price as p', 'unit as u', 'sub_units as su'], $cost ? ['cost as c'] : []))
                ->unique(fn ($x) => (string) $x->b !== '' ? 'b' . $x->b : 'i' . $x->i)->values(), // نفس الباركود مكرر (استيراد/تصفير قديم) ← الأحدث بس
            'customers' => $w('cloud_parties')->where('kind', 'customer')->get(['local_id as i', 'name as n', 'phone as ph', 'balance as bl', 'address as ad', 'zone as z']),
            'zones' => $w('cloud_zones')->orderBy('name')->get(['name as n', 'fee as f']),
            'suppliers' => !in_array('buy', $u->perms, true) ? [] : $w('cloud_parties')->where('kind', 'supplier')->orderBy('name')->get(['local_id as i', 'name as n', 'phone as ph', 'balance as bl']),
            'online' => $s->last_sync_at && strtotime($s->last_sync_at) > time() - 900, 'last' => $s->last_sync_at,
        ]);
    }

    public function sellInvoice(Request $r)
    {
        $s = $this->sellStore($r, $this->need('sell'));
        $inv = DB::table('cloud_invoices')->where('store_uuid', $s->store_uuid)->where('order_no', trim($this->txt($r, 'no')))->first() ?? abort(404, 'رقم الفاتورة غير موجود');
        abort_if($inv->status === 'cancelled', 422, 'الفاتورة ملغاة');
        return response()->json(['no' => $inv->order_no, 'customer' => $inv->customer_name, 'total' => (float) $inv->net_value, 'date' => $inv->invoice_date,
            'lines' => DB::table('cloud_invoice_items as l')->leftJoin('cloud_items as i', fn ($j) => $j->on('i.store_uuid', '=', 'l.store_uuid')->on('i.local_id', '=', 'l.item_local_id'))
                ->where('l.store_uuid', $s->store_uuid)->where('l.invoice_local_id', $inv->local_id)->where('l.deleted', false)
                ->get(['l.local_id as id', 'l.name', 'l.qty', 'l.returned_qty as ret', 'l.price', 'l.total', 'i.unit'])]);
    }

    public function orderCreate(Request $r)
    {
        $u = $this->need($r->input('kind') === 'purchase' ? 'buy' : 'sell');
        abort_if(strlen((string) $r->getContent()) > 200000, 413, 'الفاتورة كبيرة جداً');
        $d = $r->validate(['store' => 'required|integer', 'kind' => 'required|in:sale,return,purchase', 'request_id' => 'required|uuid', 'print' => 'boolean', 'payload' => 'required|array',
            'payload.lines' => 'required|array|min:1|max:300', 'payload.lines.*' => 'array', 'payload.discount' => 'nullable|numeric|min:0|max:10000000',
            'payload.lines.*.qty' => 'nullable|numeric|min:0|max:100000', 'payload.lines.*.price' => 'nullable|numeric|min:0|max:10000000']);
        $s = $this->sellStore($r, $u);
        $d['kind'] === 'purchase' && $this->needVersion($s, 'purchase', 'فواتير الشراء من الموبايل');
        abort_if($d['kind'] !== 'purchase' && !empty($d['payload']['discount']) && !in_array('discount', $u->perms, true), 403, 'ليس لديك صلاحية الخصم');
        // الطلب بيتبني من المفاتيح المعروفة بس (مفيش حقول زيادة ولا أنواع غريبة توصل للفرع)، ورسوم التوصيل من مناطق الفرع مش من التليفون
        $in = (array) $r->input('payload');
        $str = fn ($v, $n) => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $n);
        $num = fn ($v) => is_numeric($v) ? round((float) $v, 3) : 0;
        $delivery = !empty($in['delivery']) && $d['kind'] === 'sale';
        $zone = $delivery ? $str($in['zone'] ?? '', 100) : '';
        $pl = ['allow_discount' => in_array('discount', $u->perms, true), 'customer' => is_numeric($in['customer'] ?? null) ? (int) $in['customer'] : null,
            'payment' => ($in['payment'] ?? '') === 'credit' ? 'credit' : 'cash', 'delivery' => $delivery, 'zone' => $zone, 'address' => $d['kind'] === 'sale' ? $str($in['address'] ?? '', 500) : '',
            'fee' => $delivery ? (float) DB::table('cloud_zones')->where('store_uuid', $s->store_uuid)->where('name', $zone)->value('fee') : 0,
            'discount' => max(0, $num($in['discount'] ?? 0)), 'notes' => $str($in['notes'] ?? '', 200), 'invoice' => $str($in['invoice'] ?? '', 30),
            'lines' => collect($in['lines'])->map(fn ($l) => array_filter(['item' => is_numeric($l['item'] ?? null) ? (int) $l['item'] : null, 'line' => is_numeric($l['line'] ?? null) ? (int) $l['line'] : null,
                'barcode' => isset($l['barcode']) ? $str($l['barcode'], 64) : null, 'name' => $str($l['name'] ?? '', 200), 'qty' => $num($l['qty'] ?? 0), 'external' => !empty($l['external']),
                'price' => isset($l['price']) ? max(0, round((float) $num($l['price']), 2)) : null], fn ($v) => $v !== null))->values()->all()];
        abort_if($delivery && $zone === '', 422, 'اختر منطقة التوصيل');
        if ($d['kind'] === 'purchase') { // فاتورة مشتريات: مورد + أصناف بسعر الشراء والبيع (الفرع بيسجلها ويحسبها على المورد)
            abort_unless(is_numeric($in['supplier'] ?? null), 422, 'اختر المورد');
            $tot = 0;
            $pl = ['supplier' => (int) $in['supplier'], 'payment' => (($in['payment'] ?? '') === 'cash') ? 'cash' : 'credit', 'paid' => min(1000000000, max(0, $num($in['paid'] ?? 0))), 'discount' => min(1000000000, max(0, $num($in['discount'] ?? 0))),
                'notes' => $str($in['notes'] ?? '', 200), 'paper' => preg_replace('/\D/', '', $str($in['paper'] ?? '', 20)) ?: '', 'lines' => collect($in['lines'])->map(fn ($l) => ['item' => is_numeric($l['item'] ?? null) ? (int) $l['item'] : null,
                    'barcode' => $str($l['barcode'] ?? '', 64), 'name' => $str($l['name'] ?? '', 200), 'qty' => $num($l['qty'] ?? 0), 'cost' => min(10000000, max(0, round((float) ($l['cost'] ?? 0), 4))), 'sell' => min(10000000, max(0, round((float) ($l['sell'] ?? 0), 2)))])->filter(fn ($l) => $l['qty'] > 0)->values()->all()];
            abort_if(!$pl['lines'], 422, 'الفاتورة فاضية');
        }
        $pl['cashier'] = $this->cashierFor($u, $s);
        // البيع (نقدي/آجل، والخصم بصلاحيته) بيمشي على طول زي الكاشير وبأسعار الفرع؛ المرتجع من مستخدم عادي محتاج موافقة المدير
        $auto = $this->approver($u) || $d['kind'] === 'sale'; // المشتريات والمرتجع من مستخدم عادي بموافقة المدير
        DB::table('cloud_orders')->insertOrIgnore(['store_uuid' => $s->store_uuid, 'request_id' => $d['request_id'], 'kind' => $d['kind'], 'payload' => json_encode($pl, JSON_UNESCAPED_UNICODE),
            'print' => $d['print'] ?? false, 'created_by' => $u->name, 'status' => $auto ? 'pending' : 'review', 'approved_by' => $auto && $this->approver($u) ? $u->name : null,
            'created_at' => now(), 'updated_at' => now()]); // نفس الطلب مرتين = مرة واحدة
        $auto && \App\Support\Beacon::bump($s->store_uuid);
        return $this->orderStatus(DB::table('cloud_orders')->where('request_id', $d['request_id'])->value('id'));
    }

    public function orderStatus($id)
    {
        $u = $this->me() ?? abort(response()->json(['message' => 'سجّل الدخول مرة أخرى'], 401));
        abort_unless(array_intersect(['sell', 'buy', 'adjust', 'items', 'safes', 'shift'], $u->perms), 403, 'ليس لديك صلاحية'); // اللي عمل العملية يتابع حالتها
        $o = DB::table('cloud_orders')->whereIn('store_uuid', $this->stores($u)->pluck('store_uuid'))->when(!$this->approver($u), fn ($q) => $q->where('created_by', $u->name))->find((int) $id) ?? abort(404);
        return response()->json(['id' => $o->id, 'kind' => $o->kind, 'status' => $o->status, 'approved_by' => $o->approved_by,
            'result' => json_decode((string) $o->result, true) ?: ($o->status === 'rejected' ? ['message' => 'رفض المدير: ' . $o->reject_reason] : null)]);
    }
}
