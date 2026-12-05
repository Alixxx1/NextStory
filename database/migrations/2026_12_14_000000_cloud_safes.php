<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** خزائن الفرع في موقع التاجر (عرض + إيداع/سحب/تحويل/إضافة خزنة من الموبايل بتتنفذ في الفرع) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('cloud_safes') || Schema::create('cloud_safes', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->string('name', 120); $t->string('type', 40)->nullable();
            $t->decimal('balance', 16, 3)->default(0); $t->string('status', 20)->nullable(); $t->timestamps();
            $t->unique(['store_uuid', 'local_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_safes');
    }
};
