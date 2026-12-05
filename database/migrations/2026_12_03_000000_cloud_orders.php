<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * بيع ومرتجع من الموبايل: الطلب بيتسجل على السيرفر (cloud_orders) ← الفرع بيسحبه ويسجله بكود البرنامج نفسه (remote_orders مرة واحدة)
 * ← رقم الفاتورة بيرجع للموبايل. مناطق التوصيل بتترفع (cloud_zones) عشان الموبايل يختار منها، والطباعة على الجهاز الرئيسي.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_orders', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40)->index(); $t->uuid('request_id')->unique(); $t->string('kind', 10); $t->string('status', 12)->default('pending');
            $t->longText('payload'); $t->text('result')->nullable(); $t->boolean('print')->default(false); $t->string('created_by', 120)->nullable(); $t->timestamps();
            $t->index(['store_uuid', 'status']);
        });
        Schema::create('cloud_zones', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->string('name', 120); $t->decimal('fee', 12, 2)->default(0); $t->timestamps();
            $t->unique(['store_uuid', 'local_id']);
        });
        Schema::create('remote_orders', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('remote_id')->unique(); $t->string('kind', 10); $t->string('status', 12); $t->text('result')->nullable();
            $t->unsignedBigInteger('invoice_id')->nullable(); $t->string('print_state', 12)->nullable(); $t->boolean('acked')->default(false); $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remote_orders');
        Schema::dropIfExists('cloud_zones');
        Schema::dropIfExists('cloud_orders');
    }
};
