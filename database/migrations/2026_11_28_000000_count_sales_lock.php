<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** قفل البيع في الفرع أثناء الجرد: حالة القفل في ملف الجرد + اللي الفرع بلّغ بيه + فتح الكل من الموقع */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cloud_counts', function (Blueprint $t) {
            $t->boolean('lock_sales')->default(false);
            $t->string('lock_state', 12)->default('none'); // none | waiting | locked | overridden
            $t->dateTime('locked_at')->nullable();
        });
        Schema::table('hq_stores', function (Blueprint $t) {
            $t->unsignedBigInteger('sales_locked_count')->nullable(); // الجرد اللي الفرع قافل البيع بسببه (آخر بلاغ)
            $t->dateTime('sales_lock_seen_at')->nullable();
            $t->dateTime('sales_unlock_at')->nullable(); // "فتح البيع في كل الأجهزة" من الموقع
        });
    }

    public function down(): void
    {
        Schema::table('cloud_counts', fn (Blueprint $t) => $t->dropColumn(['lock_sales', 'lock_state', 'locked_at']));
        Schema::table('hq_stores', fn (Blueprint $t) => $t->dropColumn(['sales_locked_count', 'sales_lock_seen_at', 'sales_unlock_at']));
    }
};
