<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** فلوس الكاشير سلّمها من الدرج أثناء الوردية: حسبة بينه وبين المدير بس (مش مصروف ولا في التقارير) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_handovers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shift_id')->index();
            $t->string('user_name', 100)->index();
            $t->decimal('amount', 14, 2);
            $t->string('received_by', 100)->nullable();
            $t->string('note', 300)->nullable();
            $t->text('history')->nullable(); // كل تعديل: المبلغ قبل وبعد ومين وإمتى
            $t->timestamps();
            $t->softDeletes();
            $t->string('deleted_by', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_handovers');
    }
};
