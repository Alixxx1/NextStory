<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** رابط جروب واتساب: عدد المرات اللي اتبعت فيها لكل عميل (أول 5 رسايل بس) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasColumn('customers', 'wa_group_sent') || Schema::table('customers', fn (Blueprint $t) => $t->unsignedSmallInteger('wa_group_sent')->default(0));
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn('wa_group_sent'));
    }
};
