<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// رسوم التوصيل اللي رجعت مع المرتجع (بتتطرح من ربح الفاتورة لأن إيراد التوصيل = service_fee)
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('sales_returns', 'delivery_refund')) {
            Schema::table('sales_returns', fn (Blueprint $t) => $t->decimal('delivery_refund', 12, 2)->default(0));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales_returns', 'delivery_refund')) Schema::table('sales_returns', fn (Blueprint $t) => $t->dropColumn('delivery_refund'));
    }
};
