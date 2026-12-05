<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** عهدة كل كاشير في الوردية + جرد الدرج عند الاستلام (العجز/الزيادة وتسويته من الراتب) */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shift_custody')) return;
        Schema::create('shift_custody', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shift_id')->index();
            $t->string('user_name', 100);
            $t->decimal('amount', 14, 2)->default(0);
            $t->decimal('expected', 14, 2)->nullable();
            $t->decimal('counted', 14, 2)->nullable();
            $t->decimal('diff', 14, 2)->nullable();
            $t->string('counted_by', 100)->nullable();
            $t->timestamp('counted_at')->nullable()->index();
            $t->string('note', 300)->nullable();
            $t->text('history')->nullable();
            $t->unsignedBigInteger('settled_tx_id')->nullable();
            $t->string('settled_employee', 150)->nullable();
            $t->timestamp('settled_at')->nullable();
            $t->timestamps();
            $t->unique(['shift_id', 'user_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_custody');
    }
};
