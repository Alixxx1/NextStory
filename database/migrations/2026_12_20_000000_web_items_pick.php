<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// اختيار أصناف الموقع من موقع التاجر: picked = مختار (مسودة بتتحفظ مع كل دوسة)، published = ظاهر/مخفي من الموقع (null = زي علامة الفرع)
return new class extends Migration {
    public function up(): void
    {
        Schema::table('web_items', function (Blueprint $t) {
            if (!Schema::hasColumn('web_items', 'picked')) $t->boolean('picked')->default(false);
            if (!Schema::hasColumn('web_items', 'published')) $t->boolean('published')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('web_items', fn (Blueprint $t) => $t->dropColumn(['picked', 'published']));
    }
};
