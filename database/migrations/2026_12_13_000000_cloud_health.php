<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** لقطة يومية لصحة كل فرع (تحليل الفرع في موقع التاجر): بتقارن النهارده باللي قبله وتعرف إيه اللي اتعمل من الخطة */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cloud_health')) return;
        Schema::create('cloud_health', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->date('day');
            $t->unsignedTinyInteger('score')->default(0);
            foreach (['receivable', 'dead_value', 'stock', 'cash', 'payable'] as $c) $t->decimal($c, 16, 2)->default(0);
            $t->unsignedInteger('out')->default(0); $t->text('plan')->nullable(); $t->text('debtors')->nullable();
            $t->timestamps();
            $t->unique(['store_uuid', 'day']);
        });
    }

    public function down(): void { Schema::dropIfExists('cloud_health'); }
};
