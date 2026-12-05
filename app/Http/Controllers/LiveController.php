<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** "حاجة اتغيرت؟" لكل الأجهزة: بصمة صغيرة لكل جدول (آخر تعديل + العدد + آخر رقم)، والصفحة تعيد تحميل بياناتها بس لما البصمة تتغير */
class LiveController extends Controller
{
    private const TABLES = [
        'orders' => 'sales_invoices', 'suspended' => 'suspended_invoices', 'returns' => 'sales_returns', 'customers' => 'customers',
        'items' => 'items', 'suppliers' => 'suppliers', 'purchases' => 'purchase_invoices', 'expenses' => 'expenses', 'runs' => 'delivery_runs',
    ];

    public function stamp(Request $r)
    {
        $out = [];
        foreach (array_intersect_key(self::TABLES, array_flip(explode(',', (string) $r->query('t')))) as $key => $table) {
            $row = DB::table($table)->selectRaw('max(updated_at) u, count(*) c, max(id) i')->first();
            $out[$key] = "{$row->u}|{$row->c}|{$row->i}";
        }
        return response()->json($out);
    }
}
