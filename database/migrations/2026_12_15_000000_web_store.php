<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** المتجر الإلكتروني (سيرفر المالك): متجر لكل فرع على <slug>.nextstoreapp.com، الأصناف من cloud_items والطلبات web_orders */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('web_shops', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40)->unique(); $t->string('slug', 40)->unique(); $t->string('name', 120);
            $t->string('phone', 40)->nullable(); $t->string('whatsapp', 40)->nullable(); $t->string('address', 255)->nullable();
            $t->string('logo', 255)->nullable(); $t->text('settings')->nullable(); $t->boolean('active')->default(false); $t->timestamps();
        });
        Schema::create('web_items', function (Blueprint $t) { // بيانات العرض اللي بتتعمل على الموقع بس (المزامنة ما بتلمسهاش)
            $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $t->string('image', 255)->nullable(); $t->text('description')->nullable();
            $t->boolean('featured')->default(false); $t->timestamps(); $t->unique(['store_uuid', 'local_id']);
        });
        Schema::create('web_orders', function (Blueprint $t) {
            $t->id(); $t->string('store_uuid', 40); $t->string('code', 16)->unique(); $t->string('name', 120); $t->string('phone', 20); $t->string('address', 255);
            $t->string('zone', 120)->nullable(); $t->string('note', 500)->nullable(); $t->text('items'); $t->decimal('subtotal', 14, 2); $t->decimal('delivery', 12, 2)->default(0);
            $t->decimal('total', 14, 2); $t->string('status', 20)->default('new'); $t->string('branch_no', 30)->nullable(); $t->string('status_note', 255)->nullable();
            $t->string('ip', 45)->nullable(); $t->timestamps(); $t->index(['store_uuid', 'status']); $t->index(['phone', 'created_at']);
        });
        Schema::table('cloud_items', function (Blueprint $t) {
            if (!Schema::hasColumn('cloud_items', 'online')) $t->boolean('online')->default(false);
            if (!Schema::hasColumn('cloud_items', 'online_price')) $t->decimal('online_price', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_shops'); Schema::dropIfExists('web_items'); Schema::dropIfExists('web_orders');
        Schema::table('cloud_items', fn (Blueprint $t) => $t->dropColumn(['online', 'online_price']));
    }
};
