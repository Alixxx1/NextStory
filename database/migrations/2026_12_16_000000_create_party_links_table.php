<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** عميل ومورد = نفس الشخص: ربط واحد لواحد، والحسابين بيفضلوا زي ما هم والصافي بيتحسب منهم */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('party_links', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id')->unique();
            $t->unsignedBigInteger('supplier_id')->unique();
            $t->string('created_by', 120)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_links');
    }
};
