<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** نفس بصمة جهاز تابع شغالة من أكتر من جهاز (IP) في نفس الوقت = ترخيص واحد على جهازين */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hq_devices', function (Blueprint $t) {
            $t->string('dup_ips', 200)->nullable();
            $t->dateTime('dup_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hq_devices', fn (Blueprint $t) => $t->dropColumn(['dup_ips', 'dup_at']));
    }
};
