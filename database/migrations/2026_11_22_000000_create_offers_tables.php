<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// العروض: نسبة خصم على كل الأصناف أو سعر خاص لكل صنف، من تاريخ لتاريخ؛ والتجديد بيعمل عرض جديد فالسجل كامل
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('mode', 10)->default('percent'); // percent | price
            $t->decimal('percent', 5, 2)->default(0);
            $t->date('starts_at');
            $t->date('ends_at');
            $t->foreignId('renewed_from')->nullable();
            $t->timestamp('stopped_at')->nullable();
            $t->string('created_by', 100)->nullable();
            $t->timestamps();
            $t->index(['starts_at', 'ends_at']);
        });
        Schema::create('offer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
            $t->foreignId('item_id');
            $t->decimal('offer_price', 12, 2)->nullable();
            $t->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_items');
        Schema::dropIfExists('offers');
    }
};
