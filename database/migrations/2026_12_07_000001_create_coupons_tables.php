<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// كوبونات الخصم: دفعة (نسبة/مبلغ/يتحدد في المحل) ← أكواد عشوائية كل واحد يستخدم مرة واحدة مع حفظ الفاتورة
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_batches', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('type', 10); // percent | amount | open
            $t->decimal('value', 12, 2)->default(0);
            $t->decimal('max_discount', 12, 2)->default(0); // 0 = من غير حد
            $t->decimal('min_total', 12, 2)->default(0);
            $t->date('expires_at');
            $t->unsignedInteger('qty');
            $t->string('created_by', 100)->nullable();
            $t->timestamp('stopped_at')->nullable();
            $t->timestamps();
        });
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('coupon_batches')->cascadeOnDelete();
            $t->string('code', 20)->unique();
            $t->timestamp('used_at')->nullable();
            $t->foreignId('sales_invoice_id')->nullable()->index();
            $t->string('order_no', 30)->nullable();
            $t->decimal('discount', 12, 2)->nullable();
            $t->string('used_by', 100)->nullable();
            $t->index(['batch_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('coupon_batches');
    }
};
