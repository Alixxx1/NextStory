<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * الباقات منفصلة: ترخيص البرنامج (expires_at، غالباً مدى الحياة) غير اشتراك Cloud Pro الشهري (cloud_until)
 * وغير المتجر الإلكتروني (website_until). خلصان Cloud Pro بيوقف المزامنة والموقع بس، والكاشير يفضل شغال.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hq_stores', function (Blueprint $t) {
            $t->dateTime('cloud_until')->nullable();
            $t->boolean('website')->default(false);
            $t->dateTime('website_until')->nullable();
        });
        DB::table('hq_stores')->where('tier', 'cloud_pro')->update(['cloud_until' => DB::raw('expires_at')]); // زي ما كانت لحد دلوقتي
    }

    public function down(): void
    {
        Schema::table('hq_stores', fn (Blueprint $t) => $t->dropColumn(['cloud_until', 'website', 'website_until']));
    }
};
