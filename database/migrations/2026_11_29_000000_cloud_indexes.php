<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** فهارس موقع التاجر: تقارير الفترة لكل فرع والجرد بيقروا بالفرع + التاريخ من غير ما يلفّوا على الجدول كله */
return new class extends Migration
{
    private const IDX = [
        'cloud_invoices' => ['store_uuid', 'invoice_date'], 'cloud_invoice_items' => ['store_uuid', 'invoice_date'], 'cloud_expenses' => ['store_uuid', 'expense_date'],
        'cloud_returns' => ['store_uuid', 'return_date'], 'cloud_adjustments' => ['store_uuid', 'adjustment_date'], 'cloud_parties' => ['store_uuid', 'kind', 'balance'],
        'cloud_count_lines' => ['count_id', 'updated_at'], 'cloud_vouchers' => ['store_uuid', 'status'],
    ];

    public function up(): void
    {
        foreach (self::IDX as $t => $cols) {
            Schema::table($t, fn (Blueprint $b) => $b->index($cols, $t . '_perf_idx'));
        }
    }

    public function down(): void
    {
        foreach (self::IDX as $t => $cols) {
            Schema::table($t, fn (Blueprint $b) => $b->dropIndex($t . '_perf_idx'));
        }
    }
};
