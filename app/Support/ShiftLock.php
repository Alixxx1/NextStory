<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** أي مستند ورديته اتقفلت ما يتعدلش ولا يتمسح (الغلط بيتصلح بعملية جديدة في الوردية المفتوحة) */
class ShiftLock
{
    /** بالوردية نفسها لو متسجلة، وإلا بالوقت: اتعمل قبل ما وردية تتقفل */
    public static function closed($createdAt, $shiftId = null): bool
    {
        $a = request()->attributes; // كاش لطلب واحد بس (القوايم بتسأل لكل سطر)
        if (!$a->has('ns.shifts')) $a->set('ns.shifts', [DB::table('pos_shifts')->pluck('status', 'id')->all(), (string) DB::table('pos_shifts')->where('status', '!=', 'open')->max('ended_at')]);
        [$st, $last] = $a->get('ns.shifts');
        if (is_numeric($shiftId) && isset($st[(int) $shiftId])) return $st[(int) $shiftId] !== 'open';
        return $createdAt && $last !== '' && $last >= (string) $createdAt;
    }

    public static function guard($createdAt, $shiftId = null, string $what = 'العملية دي'): ?\Illuminate\Http\JsonResponse
    {
        return self::closed($createdAt, $shiftId)
            ? response()->json(['status' => 'error', 'message' => "{$what} اتسجلت في وردية اتقفلت، فما ينفعش تتعدل ولا تتمسح. صلّحها بعملية جديدة في الوردية المفتوحة (مرتجع أو تسوية أو سند)."], 422)
            : null;
    }
}
