<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** دفع طلبات المتجر: نقدي عند الاستلام أو تحويل (إنستا باي/محفظة) بصورة وصل بتتمسح بعد التأكيد ويفضل منها البيانات المهمة بس */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('web_orders', function (Blueprint $t) {
            if (!Schema::hasColumn('web_orders', 'pay_method')) {
                $t->string('pay_method', 10)->default('cash'); $t->string('pay_status', 10)->default('none'); // none/pending/confirmed/rejected
                $t->string('receipt', 255)->nullable(); $t->text('pay_info')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('web_orders', fn (Blueprint $t) => $t->dropColumn(['pay_method', 'pay_status', 'receipt', 'pay_info']));
    }
};
