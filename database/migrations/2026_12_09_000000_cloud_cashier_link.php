<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ربط مستخدم الموقع بكاشير في الفرع: فواتيره وسنداته من التليفون تتسجل على حسابه في الوردية */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('cloud_cashiers') || Schema::create('cloud_cashiers', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->string('name', 120); $t->timestamps();
            $t->unique(['store_uuid', 'local_id']);
        });
        Schema::table('cloud_users', fn (Blueprint $t) => $t->text('cashiers')->nullable());
        Schema::table('cloud_vouchers', fn (Blueprint $t) => $t->unsignedBigInteger('cashier_id')->nullable());
        Schema::table('remote_vouchers', fn (Blueprint $t) => $t->unsignedBigInteger('cashier_id')->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_cashiers');
        Schema::table('cloud_users', fn (Blueprint $t) => $t->dropColumn('cashiers'));
        Schema::table('cloud_vouchers', fn (Blueprint $t) => $t->dropColumn('cashier_id'));
        Schema::table('remote_vouchers', fn (Blueprint $t) => $t->dropColumn('cashier_id'));
    }
};
