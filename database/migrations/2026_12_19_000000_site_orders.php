<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** طلبات المتجر الإلكتروني في الفرع (نسخة من web_orders بتتعدل وتتأكد هنا) + رسائل المحل للعميل على صفحة الطلب */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('web_orders') && !Schema::hasColumn('web_orders', 'messages')) {
            Schema::table('web_orders', fn (Blueprint $t) => $t->text('messages')->nullable());
        }
        if (!Schema::hasTable('site_orders')) {
            Schema::create('site_orders', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('remote_id')->unique();
                $t->string('code', 20);
                $t->string('name'); $t->string('phone', 40); $t->string('address'); $t->string('zone')->nullable(); $t->string('note')->nullable();
                $t->text('items'); $t->text('original')->nullable();
                $t->decimal('subtotal', 12, 2); $t->decimal('delivery', 12, 2)->default(0); $t->decimal('total', 12, 2);
                $t->string('status', 12)->default('new')->index();
                $t->string('pay_method', 12)->default('cash'); $t->string('pay_status', 12)->default('none'); $t->text('pay_info')->nullable();
                $t->string('status_note')->nullable(); $t->text('messages')->nullable();
                $t->unsignedBigInteger('invoice_id')->nullable(); $t->string('invoice_no', 30)->nullable();
                $t->string('print_state', 12)->nullable()->index();
                $t->boolean('dirty')->default(false)->index();
                $t->timestamp('seen_at')->nullable(); $t->timestamp('placed_at')->nullable(); $t->timestamp('remote_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_orders');
    }
};
