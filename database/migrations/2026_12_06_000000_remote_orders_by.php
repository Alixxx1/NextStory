<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** سجل عمليات الموقع في الفرع: مين عمل الفاتورة/المرتجع من الموقع ومين وافق. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('remote_orders', function (Blueprint $t) {
            $t->string('created_by', 120)->nullable(); $t->string('approved_by', 120)->nullable(); $t->index('created_at');
        });
        Schema::table('remote_vouchers', fn (Blueprint $t) => $t->index('created_at'));
    }

    public function down(): void
    {
        Schema::table('remote_orders', function (Blueprint $t) { $t->dropIndex(['created_at']); $t->dropColumn(['created_by', 'approved_by']); });
        Schema::table('remote_vouchers', fn (Blueprint $t) => $t->dropIndex(['created_at']));
    }
};
