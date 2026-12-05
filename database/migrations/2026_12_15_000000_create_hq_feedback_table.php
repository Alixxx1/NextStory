<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** اقتراحات ومشاكل الفروع (نافذة "حول" في البرنامج ← النبضة) ← لوحة المالك */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hq_feedback', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id')->index();
            $t->string('uid', 40);
            $t->string('type', 10)->default('idea');   // idea | bug
            $t->text('message');
            $t->string('by_name', 80)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('version', 20)->nullable();
            $t->string('status', 10)->default('new');  // new | seen | done
            $t->timestamp('sent_at')->nullable();      // وقت الكتابة في الفرع
            $t->timestamps();
            $t->unique(['store_id', 'uid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hq_feedback');
    }
};
