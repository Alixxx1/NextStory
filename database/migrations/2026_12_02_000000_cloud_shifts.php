<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** موقع التاجر بالوردية زي المحل: الورديات + ربط الفواتير والمرتجعات بالوردية + وقت المصروفات والتسويات (بتتحسب بنافذة وقت الوردية) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_shifts', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->unsignedInteger('shift_no')->nullable(); $t->string('status', 12)->nullable();
            $t->dateTime('started_at')->nullable(); $t->dateTime('ended_at')->nullable(); $t->string('started_by', 120)->nullable(); $t->string('ended_by', 120)->nullable();
            $t->timestamps(); $t->unique(['store_uuid', 'local_id']); $t->index(['store_uuid', 'started_at']);
        });
        Schema::table('cloud_invoices', fn (Blueprint $t) => $t->unsignedBigInteger('shift_id')->nullable()->index());
        Schema::table('cloud_returns', fn (Blueprint $t) => $t->unsignedBigInteger('shift_id')->nullable());
        Schema::table('cloud_expenses', fn (Blueprint $t) => $t->dateTime('created_time')->nullable());
        Schema::table('cloud_adjustments', fn (Blueprint $t) => $t->dateTime('created_time')->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_shifts');
        Schema::table('cloud_invoices', fn (Blueprint $t) => $t->dropColumn('shift_id'));
        Schema::table('cloud_returns', fn (Blueprint $t) => $t->dropColumn('shift_id'));
        Schema::table('cloud_expenses', fn (Blueprint $t) => $t->dropColumn('created_time'));
        Schema::table('cloud_adjustments', fn (Blueprint $t) => $t->dropColumn('created_time'));
    }
};
