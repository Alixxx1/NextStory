<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** تحليل سيرفر المالك: عدّادات الطلبات بالساعة، عينة الموارد، والتوصيات في لوحة المالك */
class ServerMonitorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.enforce' => false, 'license.hq_enabled' => true, 'cache.default' => 'array']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    public function test_traffic_is_aggregated_per_hour_and_page_shows_recommendations(): void
    {
        foreach (range(1, 3) as $i) $this->get('/cloud')->assertOk();
        $this->postJson('/api/cloud/sync', [], ['Authorization' => 'Bearer bad'])->assertStatus(401);
        $rows = DB::table('hq_traffic')->get()->keyBy('path');
        $this->assertSame(3, (int) $rows['/cloud']->hits);
        $this->assertSame(1, (int) $rows['/api/cloud/sync']->e4);
        $this->assertCount(2, $rows); // صف واحد لكل مسار في الساعة مش صف لكل طلب

        // 3 أيام رام 90% + المزامنة 90% من الطلبات + فرع طلباته أضعاف الباقيين
        $gb = 1024 ** 3;
        foreach (range(0, 71) as $h) DB::table('hq_server_samples')->insert(['at' => now()->subHours($h), 'cpu' => 20, 'load1' => .3, 'mem_total' => 4 * $gb, 'mem_used' => 3.6 * $gb,
            'disk_total' => 40 * $gb, 'disk_used' => 10 * $gb, 'db_bytes' => $gb, 'backup_bytes' => 5 * $gb, 'log_bytes' => 0, 'procs' => '{"mysql":500,"php":200,"nginx":10,"other":300}']);
        foreach (['s1' => 2000, 's2' => 100, 's3' => 120, 's4' => 90] as $w => $n) DB::table('hq_traffic')->insert(['hour' => now()->subHours(2)->format('Y-m-d H:00:00'), 'path' => '/api/cloud/sync', 'who' => $w, 'hits' => $n, 'ms' => $n * 50]);
        DB::table('hq_stores')->insert(['id' => 1, 'name' => 'فرع الزحمة', 'fingerprint' => str_repeat('a', 64), 'plan' => 'yearly', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/ns-hq-portal/server')->assertRedirect(); // للمالك بس
        $this->get('/ns-hq-portal'); // Hq::seed
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        $this->withSession($hq)->get('/ns-hq-portal/server?d=7')->assertOk()
            ->assertSee('الرامات فوق 80% بقالها 3 أيام')->assertSee('المزامنة')->assertSee('فرع طلباته مش طبيعية: فرع الزحمة')
            ->assertSee('النسخ الاحتياطي واكلة الديسك')->assertSee('مزامنة الفروع')->assertSee('ch-cpu');

        Artisan::call('hq:server-sample');
        $this->assertSame(73, DB::table('hq_server_samples')->count());
        DB::table('hq_traffic')->insert(['hour' => now()->subDays(100)->format('Y-m-d H:00:00'), 'path' => '/old', 'who' => '', 'hits' => 1]);
        Artisan::call('hq:server-sample', ['--prune' => true]);
        $this->assertSame(0, DB::table('hq_traffic')->where('path', '/old')->count());
    }
}
