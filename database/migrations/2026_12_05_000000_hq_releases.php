<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** الموقع العام: إصدارات البرنامج للتحميل (الملف في storage/app/releases) + إعدادات الموقع (رقم الواتساب). */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('hq_releases', function (Blueprint $t) {
            $t->id();
            $t->string('version', 30)->unique();
            $t->text('notes')->nullable();
            $t->string('file', 120);
            $t->unsignedBigInteger('size')->default(0);
            $t->string('sha256', 64)->nullable();
            $t->boolean('hidden')->default(false);
            $t->unsignedInteger('downloads')->default(0);
            $t->timestamps();
        });
        Schema::create('hq_settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hq_releases');
        Schema::dropIfExists('hq_settings');
    }
};
