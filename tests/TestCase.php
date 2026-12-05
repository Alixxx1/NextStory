<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** جلسة كاشير في الاختبار لازم يكون ليها مستخدم شغال في الداتابيز (DropRemovedPosUser بيراجعه كل طلب) */
    public function withSession(array $data)
    {
        $u = $data['pos_user'] ?? null;
        if (!empty($u['id']) && Schema::hasTable('pos_users') && !DB::table('pos_users')->where('id', $u['id'])->exists()) {
            DB::table('pos_users')->insert(['id' => $u['id'], 'uuid' => (string) Str::uuid(), 'username' => 'test-' . $u['id'], 'full_name' => $u['full_name'] ?? 'اختبار', 'password' => '!',
                'role' => 'user', 'role_label' => 'مستخدم', 'permissions' => '[]', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        return parent::withSession($data);
    }
}
