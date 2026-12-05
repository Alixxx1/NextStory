<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** قسم الصنف على الموقع بس (بيغلب قسم الفرع): الصنف المربوط بالمكتبة بياخد قسمها */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('web_items', 'category')) Schema::table('web_items', fn (Blueprint $t) => $t->string('category', 120)->nullable());
    }

    public function down(): void
    {
        if (Schema::hasColumn('web_items', 'category')) Schema::table('web_items', fn (Blueprint $t) => $t->dropColumn('category'));
    }
};
