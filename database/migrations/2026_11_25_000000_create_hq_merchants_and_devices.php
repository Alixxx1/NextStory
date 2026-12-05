<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** لوحة المالك: التاجر ← فروعه (كل فرع ترخيص) ← أجهزة كل فرع (الرئيسي + التابعين) */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hq_merchants')) {
            Schema::create('hq_merchants', function (Blueprint $t) {
                $t->id();
                $t->string('name', 150);
                $t->string('phone', 40)->nullable()->index();
                $t->string('note', 500)->nullable();
                $t->timestamps();
            });
        }
        Schema::table('hq_stores', function (Blueprint $t) {
            if (!Schema::hasColumn('hq_stores', 'merchant_id')) $t->unsignedBigInteger('merchant_id')->nullable()->index();
            if (!Schema::hasColumn('hq_stores', 'branch_name')) $t->string('branch_name', 150)->nullable();
            if (!Schema::hasColumn('hq_stores', 'app_version')) $t->string('app_version', 20)->nullable();
            if (!Schema::hasColumn('hq_stores', 'synced_until')) $t->dateTime('synced_until')->nullable();
        });
        if (!Schema::hasTable('hq_devices')) {
            Schema::create('hq_devices', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('store_id')->index();
                $t->string('device_key', 80);
                $t->string('role', 10)->default('client');
                $t->string('name', 150)->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('version', 20)->nullable();
                $t->dateTime('last_seen_at')->nullable();
                $t->timestamps();
                $t->unique(['store_id', 'device_key']);
            });
        }
        // المتاجر القديمة: تاجر لكل رقم تليفون
        foreach (DB::table('hq_stores')->whereNull('merchant_id')->orderBy('id')->get() as $s) {
            $m = $s->phone ? DB::table('hq_merchants')->where('phone', $s->phone)->value('id') : null;
            $m ??= DB::table('hq_merchants')->insertGetId(['name' => $s->owner ?: $s->name, 'phone' => $s->phone, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('hq_stores')->where('id', $s->id)->update(['merchant_id' => $m, 'branch_name' => $s->branch_name ?: $s->name]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hq_devices');
        Schema::table('hq_stores', fn (Blueprint $t) => $t->dropColumn(['merchant_id', 'branch_name', 'app_version', 'synced_until']));
        Schema::dropIfExists('hq_merchants');
    }
};
