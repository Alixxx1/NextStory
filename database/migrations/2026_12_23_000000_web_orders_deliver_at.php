<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ميعاد التوصيل اللي العميل اختاره لو طلب برّه مواعيد التوصيل
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('web_orders') && !Schema::hasColumn('web_orders', 'deliver_at')) Schema::table('web_orders', fn (Blueprint $t) => $t->string('deliver_at', 80)->nullable());
    }

    public function down(): void
    {
        if (Schema::hasColumn('web_orders', 'deliver_at')) Schema::table('web_orders', fn (Blueprint $t) => $t->dropColumn('deliver_at'));
    }
};
