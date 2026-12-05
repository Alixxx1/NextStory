<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** عنوان العميل ومنطقته في الموقع: بيتملوا لوحدهم في فاتورة الموبايل */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cloud_parties', function (Blueprint $t) { $t->text('address')->nullable(); $t->string('zone', 100)->nullable(); });
    }

    public function down(): void
    {
        Schema::table('cloud_parties', fn (Blueprint $t) => $t->dropColumn(['address', 'zone']));
    }
};
