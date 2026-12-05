<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** المتجر الإلكتروني: صورة وترتيب لكل قسم (الأقسام نفسها أسماء من cloud_items) وشارة للصنف (جديد/الأكثر طلباً...) */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('web_categories')) Schema::create('web_categories', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->string('name', 120); $t->string('image', 255)->nullable(); $t->integer('sort')->default(0);
            $t->boolean('hidden')->default(false); $t->timestamps(); $t->unique(['store_uuid', 'name']);
        });
        if (!Schema::hasColumn('web_items', 'badge')) Schema::table('web_items', fn (Blueprint $t) => $t->string('badge', 30)->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('web_categories');
        Schema::table('web_items', fn (Blueprint $t) => $t->dropColumn('badge'));
    }
};
