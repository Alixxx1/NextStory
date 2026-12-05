<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** الصور المرشحة لأصناف الموقع (المرشحين + المقترحة + عدد مرات بحث الصور) */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('web_ai')) return;
        Schema::create('web_ai', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->text('candidates')->nullable(); $t->integer('best')->default(-1);
            $t->boolean('ok')->default(false); $t->unsignedInteger('searches')->default(0);
            $t->timestamps(); $t->unique(['store_uuid', 'local_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_ai');
    }
};
