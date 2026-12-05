<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Support\Custody;
use App\Support\PosAuth;
use App\Support\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** عهدة الكاشير وجرد الدرج عند الاستلام، وتقرير العجز والزيادة وتسويته من الراتب */
class CashCountController extends Controller
{
    private function guard()
    {
        return PosAuth::can('admin.shifts') ? null
            : response()->json(['message' => 'العهدة والجرد للمدير بس.', 'permission' => 'admin.shifts'], 403);
    }

    private function row(int $shiftId, string $user): object
    {
        DB::table('shift_custody')->insertOrIgnore(['shift_id' => $shiftId, 'user_name' => $user, 'amount' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('shift_custody')->where('shift_id', $shiftId)->where('user_name', $user)->first();
    }

    public function setCustody(Request $request)
    {
        if ($deny = $this->guard()) return $deny;
        $d = $request->validate(['shift_id' => 'required|integer|exists:pos_shifts,id', 'user' => 'required|string|max:100', 'amount' => 'required|numeric|min:0|max:10000000']);
        if (DB::table('pos_shifts')->where('id', $d['shift_id'])->value('status') !== 'open') {
            return response()->json(['message' => 'الوردية دي اتقفلت، العهدة بتتعدل في الوردية المفتوحة بس.'], 422);
        }
        $r = $this->row($d['shift_id'], $d['user']);
        $amount = round((float) $d['amount'], 2);
        DB::table('shift_custody')->where('id', $r->id)->update(['amount' => $amount, 'updated_at' => now(), 'history' => Custody::log($r->history, 'عهدة', (float) $r->amount, $amount)]);

        return response()->json(['ok' => true]);
    }

    public function count(Request $request, WorkReportController $reports)
    {
        if ($deny = $this->guard()) return $deny;
        $d = $request->validate(['shift_id' => 'required|integer|exists:pos_shifts,id', 'user' => 'required|string|max:100', 'counted' => 'required|numeric|min:0|max:10000000', 'note' => 'nullable|string|max:300']);
        $data = $reports->shiftSummaryDataApi(Request::create('/', 'GET', ['shift_id' => $d['shift_id']]))->getData(true);
        $c = collect($data['cashiers'] ?? [])->firstWhere('name', $d['user']);
        if (!$c) {
            return response()->json(['message' => 'المستخدم ده مالوش حركة في الوردية دي.'], 422);
        }
        $r = $this->row($d['shift_id'], $d['user']);
        if ($r->settled_at) {
            return response()->json(['message' => 'الجرد ده اتسوّى من الراتب، ما ينفعش يتعدل.'], 422);
        }
        $counted = round((float) $d['counted'], 2);
        $expected = round((float) $c['expectedDrawer'], 2);
        DB::table('shift_custody')->where('id', $r->id)->update([
            'expected' => $expected, 'counted' => $counted, 'diff' => round($counted - $expected, 2), 'note' => trim($d['note'] ?? ''),
            'counted_by' => PosAuth::name(), 'counted_at' => now(), 'updated_at' => now(),
            'history' => Custody::log($r->history, 'جرد', $r->counted === null ? null : (float) $r->counted, $counted),
        ]);
        if ($r->counted !== null && abs((float) $r->counted - $counted) > 0.004) {
            SecurityAlert::raise('cash_count_edited', "تعديل جرد درج {$d['user']}", ['من' => (float) $r->counted, 'إلى' => $counted, 'المفروض' => $expected], $counted, (string) $d['shift_id']);
        }

        return response()->json(['ok' => true, 'expected' => $expected, 'diff' => round($counted - $expected, 2)]);
    }

    public function view()
    {
        return view('reports.cash-counts');
    }

    public function list(Request $request)
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $user = $request->query('user', 'all');
        $rows = DB::table('shift_custody as c')->join('pos_shifts as s', 's.id', '=', 'c.shift_id')->whereNotNull('c.counted')
            ->whereBetween(DB::raw('date(c.counted_at)'), [$from, $to])->when($user !== 'all', fn ($q) => $q->where('c.user_name', $user))
            ->orderByDesc('c.counted_at')->limit(2000)
            ->get(['c.id', 'c.shift_id', 'c.user_name', 'c.amount', 'c.expected', 'c.counted', 'c.diff', 'c.counted_by', 'c.counted_at', 'c.note', 'c.settled_at', 'c.settled_employee', 's.shift_no', 's.shift_date']);

        $handovers = Schema::hasTable('cash_handovers') ? DB::table('cash_handovers as h')->join('pos_shifts as s', 's.id', '=', 'h.shift_id')
            ->whereBetween(DB::raw('date(h.created_at)'), [$from, $to])->when($user !== 'all', fn ($q) => $q->where('h.user_name', $user))
            ->orderByDesc('h.id')->limit(2000)->get(['h.id', 'h.shift_id', 'h.user_name', 'h.amount', 'h.received_by', 'h.note', 'h.history', 'h.created_at', 'h.deleted_at', 'h.deleted_by', 's.shift_no']) : collect();

        return response()->json([
            'rows' => $rows,
            'handovers' => $handovers,
            'users' => DB::table('shift_custody')->pluck('user_name')->merge($handovers->pluck('user_name'))->unique()->sort()->values(),
            'employees' => Schema::hasTable('employees') ? DB::table('employees')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    /** العجز يتخصم من راتب الموظف مرة واحدة (حركة خصم في شئون العاملين) */
    public function settle(Request $request, int $id)
    {
        if ($deny = $this->guard()) return $deny;
        $d = $request->validate(['employee_id' => 'required|integer']);

        return DB::transaction(function () use ($d, $id) {
            $r = DB::table('shift_custody as c')->join('pos_shifts as s', 's.id', '=', 'c.shift_id')->where('c.id', $id)->lockForUpdate()->first(['c.*', 's.shift_no']);
            $emp = Schema::hasTable('employees') ? DB::table('employees')->whereNull('deleted_at')->find($d['employee_id']) : null;
            if (!$r || $r->counted === null || (float) $r->diff >= 0) return response()->json(['message' => 'مفيش عجز يتخصم.'], 422);
            if ($r->settled_at) return response()->json(['message' => 'العجز ده اتخصم قبل كده.'], 422);
            if (!$emp) return response()->json(['message' => 'اختار الموظف.'], 422);
            $txId = DB::table('employee_transactions')->insertGetId([
                'uuid' => (string) \Illuminate\Support\Str::uuid(), 'employee_id' => $emp->id, 'transaction_date' => now()->toDateString(), 'type' => 'deduction_amount',
                'amount' => abs((float) $r->diff), 'source' => 'خصم عجز درج', 'reason' => "عجز درج وردية {$r->shift_no} (" . substr((string) $r->counted_at, 0, 10) . ')',
                'user_name' => PosAuth::name(), 'is_settled' => false, 'is_synced' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('shift_custody')->where('id', $id)->update(['settled_tx_id' => $txId, 'settled_employee' => $emp->name, 'settled_at' => now(),
                'history' => Custody::log($r->history, 'خصم من الراتب', null, $emp->name)]);

            return response()->json(['ok' => true]);
        });
    }
}
