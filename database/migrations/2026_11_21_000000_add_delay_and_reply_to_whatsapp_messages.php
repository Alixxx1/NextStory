<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// delay_sec: مهلة قبل الإرسال (رسايل التسليم للطيار ورا بعض)، reply: رد العميل (1 مظبوط / 2 العنوان / 3 الأصناف)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $t) {
            $t->unsignedSmallInteger('delay_sec')->default(0);
            $t->string('reply', 20)->nullable();
            $t->timestamp('replied_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->dropColumn(['delay_sec', 'reply', 'replied_at']));
    }
};
