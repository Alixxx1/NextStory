<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Support\PosAuth;
use App\Support\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** تسليم نقدية من درج الكاشير للمدير أثناء الوردية: بيقلل المفروض في درجه بس، ومش بيدخل مصروفات ولا تقارير */
class CashHandoverController extends Controller
{
    /** تسليمات المستخدم الحالي في الوردية المفتوحة + ملخص حسابه في الوردية (نفس أرقام ملخص الوردية) */
    public function index(\App\Http\Controllers\Reports\WorkReportController $reports)
    {
        $shift = PosAuth::openShift();
        $name = PosAuth::name();
        $rows = $shift ? DB::table('cash_handovers')->where('shift_id', $shift->id)->where('user_name', $name)
            ->orderByDesc('id')->get(['id', 'amount', 'received_by', 'note', 'history', 'created_at', 'deleted_at', 'deleted_by']) : collect();
        $summary = $shift ? collect($reports->shiftSummaryDataApi(Request::create('/', 'GET', ['shift_id' => $shift->id]))->getData(true)['cashiers'] ?? [])->firstWhere('name', $name) : null;

        return response()->json(['rows' => $rows, 'total' => round((float) $rows->whereNull('deleted_at')->sum('amount'), 2), 'summary' => $summary,
            'shift' => $shift ? ['no' => $shift->shift_no, 'from' => substr((string) $shift->started_at, 0, 16)] : null, 'user' => $name]);
    }

    /** تعديل المبلغ (مثلاً اتعدّ غلط): القيمة القديمة بتفضل في السجل */
    public function update(Request $request, int $id)
    {
        $d = $request->validate(['amount' => 'required|numeric|min:1|max:10000000', 'note' => 'nullable|string|max:300']);
        if (!$r = $this->editable($id)) {
            return response()->json(['message' => 'ما ينفعش تعدّل التسليم ده.'], 403);
        }
        $amount = round((float) $d['amount'], 2);
        DB::table('cash_handovers')->where('id', $id)->update(['amount' => $amount, 'note' => trim($d['note'] ?? '') ?: $r->note, 'updated_at' => now(),
            'history' => \App\Support\Custody::log($r->history, 'تعديل', (float) $r->amount, $amount)]);
        SecurityAlert::raise('cash_handover_edited', "تعديل تسليم نقدية {$r->user_name}", ['من' => (float) $r->amount, 'إلى' => $amount], $amount, (string) $r->shift_id, 'warning');

        return response()->json(['ok' => true]);
    }

    /** صاحب التسليم في نفس الوردية المفتوحة، أو المدير */
    private function editable(int $id): ?object
    {
        $r = DB::table('cash_handovers')->whereNull('deleted_at')->find($id);
        $shift = PosAuth::openShift();

        return $r && !\App\Support\ShiftLock::closed($r->created_at, $r->shift_id) && (PosAuth::isManager() ||($shift && $r->shift_id == $shift->id && $r->user_name === PosAuth::name())) ? $r : null;
    }

    public function store(Request $request)
    {
        $d = $request->validate(['amount' => 'required|numeric|min:1|max:10000000', 'received_by' => 'nullable|string|max:100', 'note' => 'nullable|string|max:300']);
        if (!$shift = PosAuth::openShift()) {
            return response()->json(['message' => 'مفيش وردية مفتوحة.'], 422);
        }
        $row = ['shift_id' => $shift->id, 'user_name' => PosAuth::name(), 'amount' => round((float) $d['amount'], 2),
            'received_by' => trim($d['received_by'] ?? '') ?: null, 'note' => trim($d['note'] ?? '') ?: null, 'created_at' => now(), 'updated_at' => now()];
        $row['history'] = \App\Support\Custody::log(null, 'تسليم', null, $row['amount']);
        $id = DB::table('cash_handovers')->insertGetId($row);
        SecurityAlert::raise('cash_handover', "{$row['user_name']} سلّم نقدية من الدرج", array_filter(['استلمها' => $row['received_by'], 'ملاحظة' => $row['note']]), $row['amount'], (string) $shift->shift_no, 'info');

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /** المسح: صاحب التسليم في نفس الوردية المفتوحة، أو المدير */
    public function destroy(int $id)
    {
        if (!$r = $this->editable($id)) {
            return response()->json(['message' => 'ما ينفعش تمسح التسليم ده.'], 403);
        }
        DB::table('cash_handovers')->where('id', $id)->update(['deleted_at' => now(), 'deleted_by' => PosAuth::name(), 'history' => \App\Support\Custody::log($r->history, 'مسح', (float) $r->amount, 0)]);
        SecurityAlert::raise('cash_handover_deleted', "مسح تسليم نقدية {$r->user_name}", ['اتعمل' => substr((string) $r->created_at, 0, 16)], (float) $r->amount, (string) $r->shift_id, 'warning');

        return response()->json(['ok' => true]);
    }

    /** إجمالي التسليمات لكل كاشير في وردية */
    public static function byUser(int $shiftId): array
    {
        return DB::table('cash_handovers')->whereNull('deleted_at')->where('shift_id', $shiftId)->groupBy('user_name')
            ->selectRaw('user_name, SUM(amount) as total')->pluck('total', 'user_name')->map(fn ($v) => round((float) $v, 2))->all();
    }
}
