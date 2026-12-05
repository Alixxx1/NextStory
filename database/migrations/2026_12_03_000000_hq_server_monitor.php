<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** تحليل سيرفر المالك: عدّادات الطلبات بالساعة (مش صف لكل طلب) + عينة موارد كل 5 دقايق. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('hq_traffic', function (Blueprint $t) {
            $t->id();
            $t->dateTime('hour');
            $t->string('path', 120);
            $t->string('who', 20)->default(''); // s{store} | m{merchant} | ''
            $t->unsignedInteger('hits')->default(0);
            $t->unsignedInteger('e4')->default(0);
            $t->unsignedInteger('e5')->default(0);
            $t->unsignedInteger('slow')->default(0); // أبطأ من ثانية
            $t->unsignedBigInteger('ms')->default(0);
            $t->unique(['hour', 'path', 'who']);
        });
        Schema::create('hq_server_samples', function (Blueprint $t) {
            $t->id();
            $t->dateTime('at')->index();
            foreach (['cpu', 'load1'] as $c) $t->float($c)->nullable();
            foreach (['mem_total', 'mem_used', 'mem_cache', 'swap_used', 'disk_total', 'disk_used', 'db_bytes', 'backup_bytes', 'log_bytes', 'net_rx', 'net_tx'] as $c) $t->unsignedBigInteger($c)->nullable();
            foreach (['mysql_conn', 'mysql_max', 'fpm_active', 'fpm_total', 'fpm_max', 'fpm_queue', 'fpm_reached'] as $c) $t->unsignedInteger($c)->nullable();
            $t->text('procs')->nullable(); // {mysql,php,nginx,other} MB
            $t->text('raw')->nullable();   // عدّادات /proc للفرق مع العينة الجاية
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hq_traffic');
        Schema::dropIfExists('hq_server_samples');
    }
};
