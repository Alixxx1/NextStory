<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** سعر دايم لعميل في صنف/عبوة: بيتخزن كنسبة من السعر العادي وقتها (ratio) فبيتحرك مع أي تغيير في سعر البيع */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_prices', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id');
            $t->unsignedBigInteger('item_id');
            $t->decimal('factor', 12, 3)->default(1);          // 1 = الوحدة الأساسية، غيره = العبوة
            $t->string('tier', 20)->default('retail');
            $t->decimal('price', 14, 2);                         // السعر اللي اتحفظ
            $t->decimal('base_price', 14, 2)->default(0);        // السعر العادي وقت الحفظ
            $t->decimal('ratio', 12, 6)->nullable();             // price ÷ base_price
            $t->string('created_by', 120)->nullable();
            $t->timestamps();
            $t->unique(['customer_id', 'item_id', 'factor']);
            $t->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_prices');
    }
};
