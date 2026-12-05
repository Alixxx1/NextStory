<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** رقم طلب الموقع من ترقيم فواتير الفرع + تعديل العميل على طلبه قبل ما يخرج */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_orders') && !Schema::hasColumn('site_orders', 'order_no')) {
            Schema::table('site_orders', function (Blueprint $t) { $t->string('order_no', 30)->nullable(); $t->timestamp('cust_edit_at')->nullable(); });
        }
        if (Schema::hasTable('web_orders') && !Schema::hasColumn('web_orders', 'edited_at')) {
            Schema::table('web_orders', fn (Blueprint $t) => $t->timestamp('edited_at')->nullable());
        }
    }

    public function down(): void
    {
    }
};
