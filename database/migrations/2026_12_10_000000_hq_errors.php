<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** لوحة المالك ← أخطاء الفروع (بتوصل مع النبضة، نفس الخطأ = سطر بعدّاد) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hq_errors', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('store_id')->index(); $t->string('hash', 20); $t->string('kind', 20); $t->text('message'); $t->string('location', 200)->nullable();
            $t->string('version', 20)->nullable(); $t->unsignedInteger('hits')->default(1); $t->dateTime('first_at')->nullable(); $t->dateTime('last_at')->nullable()->index();
            $t->string('status', 10)->default('new')->index(); $t->timestamps();
            $t->unique(['store_id', 'hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hq_errors');
    }
};
