<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * عمليات موقع التاجر: المالك/اللي ليه صلاحية الاعتماد ← بتتسجل في الفرع على طول (auto)، والمستخدم العادي ← "بانتظار موافقة المدير" (review)
 * على الموقع لحد ما يوافق أو يرفض بسبب. مين عمل ومين وافق بيتسجلوا. المصروف من الموقع بيمشي في نفس قناة السندات (type = expense).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cloud_vouchers', function (Blueprint $t) {
            $t->boolean('auto')->default(false); $t->string('approved_by', 120)->nullable(); $t->string('reject_reason', 300)->nullable();
        });
        Schema::table('cloud_orders', function (Blueprint $t) {
            $t->string('approved_by', 120)->nullable(); $t->string('reject_reason', 300)->nullable();
        });
        Schema::table('remote_vouchers', function (Blueprint $t) {
            $t->string('approved_by', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cloud_vouchers', fn (Blueprint $t) => $t->dropColumn(['auto', 'approved_by', 'reject_reason']));
        Schema::table('cloud_orders', fn (Blueprint $t) => $t->dropColumn(['approved_by', 'reject_reason']));
        Schema::table('remote_vouchers', fn (Blueprint $t) => $t->dropColumn('approved_by'));
    }
};
