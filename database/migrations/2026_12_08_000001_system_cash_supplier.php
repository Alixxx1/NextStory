<?php

use App\Models\Supplier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// مورد نقدي ثابت للنظام (is_system) بكود 000: لو المحل عامل "مورد نقدي" بإيده بيتبنّى هو، والفواتير والمرتجعات اللي من غير مورد بتتربط بيه
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('suppliers', 'is_system')) {
            Schema::table('suppliers', fn (Blueprint $t) => $t->boolean('is_system')->default(false));
        }
        $id = Supplier::cash()->id;
        foreach (['purchase_invoices', 'purchase_returns'] as $t) {
            DB::table($t)->whereNull('supplier_id')->update(['supplier_id' => $id]);
        }
        DB::table('purchase_returns')->where('source', 'cashier_drawer')->update(['source' => 'drawer']); // كانت بتتسجل باسم غلط فما كانتش بتدخل الدرج
    }

    public function down(): void
    {
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn('is_system'));
    }
};
