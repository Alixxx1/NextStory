<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // طابور رسايل واتساب (بدل localStorage): pending ← sending (عند الخدمة) ← sent / failed
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20)->default('invoice');   // invoice | test
            $t->string('order_no', 30)->nullable()->index();
            $t->string('to', 30);                           // أرقام دولية أو SELF (رقم المحل)
            $t->string('customer_name', 150)->nullable();
            $t->text('message');
            $t->boolean('owner_fallback')->default(false);
            $t->string('status', 12)->default('pending')->index();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 300)->nullable();
            $t->string('sent_to', 30)->nullable();
            $t->boolean('routed_owner')->default(false);
            $t->string('created_by', 120)->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
