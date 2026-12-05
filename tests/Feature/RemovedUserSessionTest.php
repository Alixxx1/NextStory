<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/** مسح أو إيقاف المستخدم بيقفل جلسته في أول طلب، ومايقدرش يدخل تاني */
class RemovedUserSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \App\Http\Middleware\EnsureLicense::class]);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
    }

    private function user(string $name, string $role = 'system_admin'): int
    {
        return DB::table('pos_users')->insertGetId(['uuid' => (string) Str::uuid(), 'username' => $name, 'full_name' => $name, 'password' => Hash::make('pw-' . $name), 'role' => $role, 'role_label' => '-',
            'permissions' => '[]', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function login(string $name)
    {
        return $this->postJson('/api/auth/login', ['username' => $name, 'password' => 'pw-' . $name]);
    }

    /** @dataProvider removals */
    public function test_session_ends_on_next_request_everywhere_and_never_revives(array $off, array $on): void
    {
        $id = $this->user('mgr');
        $this->user('other');
        $this->login('mgr')->assertOk();
        $this->getJson('/api/pos/bootstrap')->assertOk();
        $this->postJson('/api/auth/authorize-manager', ['password' => 'x'])->assertStatus(422); // داخل (باسورد غلط بس)

        DB::table('pos_users')->where('id', $id)->update($off);
        $this->postJson('/api/auth/authorize-manager', ['password' => 'pw-other'])->assertStatus(401); // برّه pos.auth
        $this->assertNull(session('pos_user'));
        $this->get('/admin/backup/download')->assertStatus(401);
        $this->getJson('/api/pos/bootstrap')->assertStatus(401);
        $this->get('/pos/sales')->assertRedirect('/login');
        $this->get('/login')->assertOk(); // مفيش لفة تحويل
        $this->assertNotSame(200, $this->login('mgr')->status());
        $this->login('other')->assertOk(); // غيره مش متأثر

        $this->get('/logout');
        DB::table('pos_users')->where('id', $id)->update($on);
        $this->getJson('/api/pos/bootstrap')->assertStatus(401); // رجوع الحساب ما يرجّعش الجلسة القديمة
        $this->login('mgr')->assertOk();
    }

    public function removals(): array
    {
        return ['deleted' => [['deleted_at' => '2026-01-01 00:00:00'], ['deleted_at' => null]], 'stopped' => [['is_active' => 0], ['is_active' => 1]]];
    }

    public function test_stopped_manager_password_does_not_approve_anything(): void
    {
        $id = $this->user('mgr');
        $this->user('cashier', 'user');
        $this->login('cashier')->assertOk();
        DB::table('pos_users')->where('id', $id)->update(['is_active' => 0]);
        $this->postJson('/api/auth/authorize-manager', ['password' => 'pw-mgr'])->assertStatus(422);
        $this->postJson('/api/auth/close-shift', ['manager_password' => 'pw-mgr'])->assertStatus(422);
    }

    public function test_password_and_permission_changes_reach_open_sessions(): void
    {
        $id = $this->user('cashier', 'user');
        $this->login('cashier')->assertOk();
        $this->getJson('/api/employees/bootstrap')->assertStatus(403);
        DB::table('pos_users')->where('id', $id)->update(['permissions' => '["employees.manage"]']);
        $this->getJson('/api/employees/bootstrap')->assertOk(); // الصلاحية اتضافت من غير خروج
        DB::table('pos_users')->where('id', $id)->update(['permissions' => '[]']);
        $this->getJson('/api/employees/bootstrap')->assertStatus(403);
        $this->get('/employees/log')->assertStatus(403)->assertSee('محتاجة صلاحية');
        foreach (['/api/admin/safes/bootstrap', '/api/customers/contacts.vcf', '/api/purchases/bootstrap', '/api/suppliers/list'] as $url) $this->getJson($url)->assertStatus(403);

        DB::table('pos_users')->where('id', $id)->update(['password' => Hash::make('new')]);
        $this->getJson('/api/pos/bootstrap')->assertStatus(401);
    }

    public function test_users_permission_cannot_be_used_to_become_manager(): void
    {
        $mgr = $this->user('mgr');
        $id = $this->user('staff', 'user');
        DB::table('pos_users')->where('id', $id)->update(['permissions' => '["admin.users","pos.sales"]']);
        $this->login('staff')->assertOk();
        $save = fn (array $d) => $this->postJson('/api/admin/users/save', $d + ['username' => 'x' . random_int(1, 99999), 'fullName' => 'س', 'password' => 'p1', 'role' => 'user', 'permissions' => []]);
        $save(['id' => $id, 'username' => 'staff', 'role' => 'system_admin'])->assertStatus(403);
        $save(['id' => $id, 'username' => 'staff', 'permissions' => ['settings.manage']])->assertStatus(403);
        $save(['id' => $mgr, 'username' => 'mgr', 'role' => 'user'])->assertStatus(403);
        $save(['role' => 'branch_admin'])->assertStatus(403);
        $save(['permissions' => ['settings.manage']])->assertStatus(403);
        $save(['password' => ''])->assertStatus(422); // مفيش باسورد افتراضي 123
        $save(['permissions' => ['pos.sales', 'hack.all']])->assertStatus(403);
        $save(['permissions' => ['pos.sales']])->assertOk();
        $this->assertSame('["pos.sales"]', DB::table('pos_users')->orderByDesc('id')->value('permissions'));
        $this->postJson("/api/admin/users/{$mgr}/password", ['password' => 'z'])->assertStatus(403);
        $this->postJson("/api/admin/users/{$mgr}/toggle-delete")->assertStatus(403);

        $this->get('/logout');
        $this->login('mgr')->assertOk();
        $this->postJson("/api/admin/users/{$mgr}/toggle-delete")->assertStatus(422); // حسابه هو
        $this->postJson("/api/admin/users/{$mgr}/password", ['password' => 'mine'])->assertOk();
        $this->getJson('/api/pos/bootstrap')->assertOk(); // اللي غيّر باسورده بنفسه فاضل داخل
        $this->postJson("/api/admin/users/{$id}/password", ['password' => 'z'])->assertOk();
    }

    public function test_html_in_any_text_is_neutralised_before_saving(): void
    {
        $this->user('mgr');
        $this->postJson('/api/auth/login', ['username' => '<img src=x onerror=alert(1)>', 'password' => 'x']);
        $this->login('mgr')->assertOk();
        $this->postJson('/api/pos/customers/save', ['name' => '<img src=x>علي 5 < 7', 'phone1' => '01000000000', 'code' => '1', 'addresses' => [['fullAddress' => '</td><script>']]])->assertOk();
        $c = DB::table('customers')->where('phone1', '01000000000')->first();
        $this->assertSame('‹img src=x>علي 5 < 7', $c->name);
        $this->assertStringNotContainsString('<', $c->addr1 . $c->addresses);
        $this->postJson('/api/pos/customers/save', ['name' => 'تاني', 'phone1' => '02', 'code' => '1'])->assertOk(); // نفس الكود من جهاز تاني
        $this->assertSame(2, DB::table('customers')->distinct()->count('code'));
        $this->assertSame(0, DB::table('user_activity_logs')->where('description', 'like', '%<img%')->orWhere('user_name', 'like', '%<img%')->count());
        $this->postJson('/api/admin/users/save', ['username' => 'pw', 'fullName' => 'x', 'password' => '<b>1', 'role' => 'user'])->assertOk();
        $this->assertTrue(Hash::check('<b>1', DB::table('pos_users')->where('username', 'pw')->value('password'))); // الباسورد زي ما هو
    }
}
