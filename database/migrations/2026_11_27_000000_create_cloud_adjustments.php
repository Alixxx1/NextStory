<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** محاضر التسوية (عجز/زيادة الجرد بالتكلفة) في السحابة عشان صافي الربح الحقيقي في موقع التاجر */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_adjustments', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->date('adjustment_date')->nullable()->index(); $t->string('doc_code', 40)->nullable();
            $t->decimal('deficit_cost', 14, 2)->default(0); $t->decimal('surplus_cost', 14, 2)->default(0); $t->boolean('deleted')->default(false); $t->timestamps();
            $t->unique(['store_uuid', 'local_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_adjustments');
    }
};
