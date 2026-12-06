<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** الرصيد كان بيتراكم فيه كسور صغيرة (50.9999 بدل 51) من جمع الكسور: تقريب لـ 3 أرقام مرة واحدة */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('items')->whereRaw('qty <> ROUND(qty, 3)')->update(['qty' => DB::raw('ROUND(qty, 3)')]);
    }

    public function down(): void {}
};
