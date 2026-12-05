<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Customers\ShowController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Models\CustomerTransaction;
use App\Models\SupplierTransaction;
use App\Support\CloudSync;
use App\Support\PosAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** سندات قبض/صرف ومصروفات جاية من موقع التاجر: المعتمد من الموقع بيتسجل على طول (الصفحة سجل)، والقديم بس بيستنى اعتماد هنا. */
class RemoteVoucherController extends Controller
{
    /** سجل عمليات الموقع (سندات/مصروفات/فواتير/مرتجعات) بيوم أو فترة، والقديم اللي لسه مستني اعتماد فوق */
    public function index(Request $r)
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('from')) ? $r->query('from') : now()->toDateString();
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('to')) && $r->query('to') >= $from ? $r->query('to') : $from;
        $in = fn ($q) => $q->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
        $vt = ['receipt' => 'سند قبض', 'payment' => 'سند صرف'];
        $rows = $in(DB::table('remote_vouchers'))->get()->map(fn ($v) => ['at' => (string) $v->created_at, 'op' => $v->party_kind === 'expense' ? 'مصروف' : $vt[$v->type] ?? $v->type,
                'what' => $v->party_kind === 'expense' ? $v->party_name : ($v->party_kind === 'customer' ? 'عميل: ' : 'مورد: ') . $v->party_name, 'amount' => (float) $v->amount, 'by' => $v->created_by,
                'ok_by' => $v->approved_by, 'state' => $v->status, 'note' => $v->note, 'id' => $v->id])
            ->concat($in(DB::table('remote_orders'))->get()->map(function ($o) {
                $res = json_decode((string) $o->result, true) ?: [];
                return ['at' => (string) $o->created_at, 'op' => $o->kind === 'return' ? 'مرتجع بيع' : 'فاتورة بيع', 'amount' => (float) ($res['total'] ?? 0), 'by' => $o->created_by, 'ok_by' => $o->approved_by,
                    'what' => !empty($res['number']) ? ($o->kind === 'return' ? 'مرتجع ' . $res['number'] . ' على فاتورة ' . ($res['invoice'] ?? '') : 'فاتورة ' . $res['number']) : '—',
                    'state' => $o->status === 'done' ? 'approved' : 'failed', 'note' => $o->status === 'done' ? '' : ($res['message'] ?? ''), 'id' => null];
            }))->sortByDesc('at')->values();
        return view('admin.remote_vouchers', ['rows' => $rows, 'from' => $from, 'to' => $to, 'cloud' => (bool) CloudSync::enabled(),
            'pending' => DB::table('remote_vouchers')->where('status', 'pending')->orderBy('id')->get()]);
    }

    public function sync()
    {
        [$ok, $msg] = CloudSync::push();
        return back()->with($ok ? 'ok' : 'err', $msg);
    }

    /** الصفحة مفتوحة: هات السندات الجديدة من الموقع دلوقتي في الخلفية (من غير ما الكاشير يستنى) */
    public function pull()
    {
        if (CloudSync::enabled() && !app()->runningUnitTests()) {
            @unlink(storage_path('app/cloudsync.at'));
            \App\Http\Middleware\EnsureLicense::spawnTick(true);
        }
        return response()->json(['ok' => true]);
    }

    /** بصمة خفيفة للقايمة: الصفحة بتتحدث لوحدها أول ما سند جديد ينزل أو يتعتمد من جهاز تاني */
    public function state()
    {
        $q = DB::table('remote_vouchers');
        return response()->json(['sig' => (clone $q)->count() . '-' . (clone $q)->where('status', 'pending')->count() . '-' . (clone $q)->max('updated_at') . '-' . DB::table('remote_orders')->max('id')]);
    }

    /** سند قديم (قبل الاعتماد من الموقع) لسه مستني اعتماد هنا */
    public function decide(Request $r, int $id)
    {
        $approve = $r->input('do') === 'approve';
        DB::transaction(function () use ($id, $approve) {
            $v = DB::table('remote_vouchers')->where('id', $id)->where('status', 'pending')->lockForUpdate()->first();
            abort_unless($v, 404);
            $approve && self::post($v, PosAuth::name());
            DB::table('remote_vouchers')->where('id', $id)->update(['status' => $approve ? 'approved' : 'rejected', 'acked' => false, 'decided_by' => PosAuth::name(), 'updated_at' => now()]);
        });
        CloudSync::push();
        return back()->with('ok', $approve ? 'تم اعتماد السند وتسجيله.' : 'تم رفض السند.');
    }

    /** سند/مصروف معتمد من الموقع (المالك أو بموافقته): بيتسجل هنا على طول مرة واحدة، والصفحة دي سجل بس */
    public static function applyApproved(int $remoteId): void
    {
        DB::transaction(function () use ($remoteId) {
            $v = DB::table('remote_vouchers')->where('remote_id', $remoteId)->where('status', 'pending')->lockForUpdate()->first();
            if (!$v) return;
            self::post($v, $v->approved_by ?: $v->created_by);
            DB::table('remote_vouchers')->where('id', $v->id)->update(['status' => 'approved', 'acked' => false, 'decided_by' => ($v->approved_by ?: $v->created_by) . ' (من الموقع)', 'updated_at' => now()]);
        });
    }

    /**
     * عملية من الموقع: باسم المستخدم "الموقع" واللي عملها ومين وافق في الملاحظة، و"خارج الدرج": الفلوس مع المحصّل/المالك مش في درج الكاشير،
     * فبتأثر على رصيد العميل/المورد (والمصروف على الربح) من غير ما تزوّد أو تنقّص "المفروض في الدرج".
     */
    private static function post(object $v, string $approvedBy): void
    {
        // مربوط بكاشير ← باسمه وفي درجه (الفلوس معاه)، وإلا "الموقع" وخارج الدرج
        $k = \App\Support\RemoteOrders::cashier($v->cashier_id ?? null);
        $by = $k->full_name ?? \App\Support\RemoteOrders::USER;
        $k = (int) ($v->cashier_id ?? 0) > 0 ? $k : null; // المالك/المدير من غير ربط: باسم مدير الفرع بس الفلوس معاه برّه الدرج (وإلا الكاشير يطلع عليه عجز)
        $note = \App\Support\RemoteOrders::note($v->created_by, $approvedBy, $v->note);
        $label = now()->format('Y-m-d h:iA');
        if ($v->party_kind === 'expense') {
            \App\Models\Expense::create(['uuid' => (string) Str::uuid(), 'expense_date' => now()->toDateString(), 'account_name' => 'مصروفات تشغيل', 'department_name' => 'من الموقع',
                'item_name' => $v->party_name, 'description' => $note, 'amount' => round((float) $v->amount, 2), 'source' => $k ? 'الدرج' : 'الموقع', 'shift_name' => 'من الموقع', 'shift_open' => true,
                'created_by' => $by, 'updated_by' => $by, 'created_time_label' => $label, 'updated_time_label' => $label, 'is_synced' => false]);
            return;
        }
        $common = ['transaction_date' => now()->toDateString(), 'amount' => $v->amount, 'ref_no' => 'RMT-' . $v->remote_id, 'note' => $note,
            'user_name' => $by, 'is_synced' => false, 'shift' => 'من الموقع'];
        if ($v->party_kind === 'customer') {
            CustomerTransaction::create($common + ['uuid' => (string) Str::uuid(), 'customer_id' => $v->party_id, 'type' => $v->type === 'receipt' ? 'payment' : 'refund',
                'payment_method' => $k ? 'cash' : 'الموقع', 'safe_name' => $k ? 'الدرج' : 'خارج الدرج (الموقع)', 'representative' => $v->created_by]);
            app(ShowController::class)->recalculateAndSyncCustomerBalance($v->party_id);
        } else {
            SupplierTransaction::create($common + ['supplier_id' => $v->party_id, 'type' => $v->type === 'payment' ? 'payment' : 'collection', 'payment_method' => $k ? 'cash' : 'الموقع', 'source' => $k ? 'drawer' : 'web']);
            app(SupplierController::class)->recalculateSupplierBalance($v->party_id);
        }
    }
}
