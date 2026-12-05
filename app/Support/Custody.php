<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** عهدة الكاشير في الوردية: بتتقفل مع الوردية، والوردية الجديدة بتاخد آخر رقم اتكتب لكل كاشير كاقتراح */
class Custody
{
    /** الوردية اللي العهدة بتتحسب عليها: المختارة، أو الوحيدة في اليوم */
    public static function shiftId(?object $shift, string $date): ?int
    {
        if ($shift) return (int) $shift->id;
        $ids = DB::table('pos_shifts')->whereDate('shift_date', $date)->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /** صفوف الوردية بالاسم، ولو مفتوحة: اللي ليه عهدة قبل كده ومالوش صف بياخد آخر رقم */
    public static function rows(int $shiftId, array $names): array
    {
        $open = DB::table('pos_shifts')->where('id', $shiftId)->value('status') === 'open';
        $rows = DB::table('shift_custody')->where('shift_id', $shiftId)->get()->keyBy('user_name');
        if ($open) {
            foreach (array_diff($names, $rows->keys()->all()) as $name) {
                $last = (float) DB::table('shift_custody')->where('user_name', $name)->where('shift_id', '<', $shiftId)->orderByDesc('shift_id')->value('amount');
                if ($last > 0) {
                    DB::table('shift_custody')->insertOrIgnore(['shift_id' => $shiftId, 'user_name' => $name, 'amount' => $last, 'created_at' => now(), 'updated_at' => now(),
                        'history' => json_encode([['at' => now()->format('Y-m-d H:i'), 'by' => 'تلقائي', 'what' => 'عهدة', 'to' => $last]], JSON_UNESCAPED_UNICODE)]);
                }
            }
            $rows = DB::table('shift_custody')->where('shift_id', $shiftId)->get()->keyBy('user_name');
        }

        return $rows->all();
    }

    public static function log(?string $history, string $what, $from, $to): string
    {
        $h = json_decode((string) $history, true) ?: [];
        $h[] = ['at' => now()->format('Y-m-d H:i'), 'by' => PosAuth::name(), 'what' => $what, 'from' => $from, 'to' => $to];

        return json_encode($h, JSON_UNESCAPED_UNICODE);
    }

    public static function total(int $shiftId): float
    {
        return (float) DB::table('shift_custody')->where('shift_id', $shiftId)->sum('amount');
    }
}
