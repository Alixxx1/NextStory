<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// المزامنة اللحظية بين الأجهزة بتسأل كل كام ثانية "إيه اللي اتغير بعد وقت كذا"
return new class extends Migration
{
    private array $tables = ['items', 'customers'];

    public function up(): void
    {
        foreach ($this->tables as $t) Schema::table($t, fn (Blueprint $b) => $b->index('updated_at'));
    }

    public function down(): void
    {
        foreach ($this->tables as $t) Schema::table($t, fn (Blueprint $b) => $b->dropIndex(['updated_at']));
    }
};
