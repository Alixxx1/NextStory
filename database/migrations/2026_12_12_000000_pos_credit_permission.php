<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** صلاحية "البيع آجل" جديدة: متعلّمة لكل المستخدمين الموجودين (زي ما كانوا بيبيعوا آجل قبل كده)، والمدير يشيلها لو عايز */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_users')) return;
        foreach (DB::table('pos_users')->get(['id', 'permissions']) as $u) {
            $p = json_decode((string) $u->permissions, true) ?: [];
            if (in_array('*', $p, true) || in_array('pos.credit', $p, true)) continue;
            $p[] = 'pos.credit';
            DB::table('pos_users')->where('id', $u->id)->update(['permissions' => json_encode(array_values($p))]);
        }
    }

    public function down(): void {}
};
