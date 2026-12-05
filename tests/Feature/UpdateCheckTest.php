<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** إشعار التحديث: المدير بس، والمقارنة بنسخة الجهاز، ولو السيرفر مش متاح رسالة واضحة من غير ما حاجة تقع */
class UpdateCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.server' => 'https://hq.test']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        Cache::flush();
        @unlink(storage_path('app/update-latest.json')); // النتيجة المحفوظة من اختبار قبله
    }

    public function test_update_check_compares_device_version_and_is_manager_only(): void
    {
        Http::fake(['hq.test/api/releases/latest' => Http::response(['version' => '1.0.40', 'notes' => "- حاجة\n- حاجة تانية", 'size' => 120000000, 'sha256' => str_repeat('a', 64), 'url' => 'https://hq.test/download/1.0.40'])]);
        $admin = ['pos_user' => ['id' => 1, 'role' => 'system_admin', 'permissions' => ['*']]];
        $this->withSession($admin)->getJson('/api/system/update/check?device=1.0.27')->assertOk()->assertJson(['ok' => true, 'newer' => true, 'current' => '1.0.27', 'latest' => ['version' => '1.0.40']]);
        $this->withSession($admin)->getJson('/api/system/update/check?device=1.0.40')->assertJson(['newer' => false]);
        $this->withSession(['pos_user' => ['id' => 2, 'role' => 'user', 'permissions' => ['pos.sales']]])->getJson('/api/system/update/check')->assertForbidden();
    }

    public function test_update_check_survives_server_down(): void
    {
        Http::fake(['hq.test/*' => Http::response('', 500)]);
        $this->withSession(['pos_user' => ['id' => 1, 'role' => 'system_admin', 'permissions' => ['*']]])
            ->getJson('/api/system/update/check?fresh=1')->assertOk()->assertJson(['ok' => false, 'reachable' => false, 'newer' => false]);
    }

    /** السيرفر شغال بس مفيش إصدار منشور: مش "اتأكد من الإنترنت"، والفشل ما بيتحفظش */
    public function test_update_check_no_release_is_not_a_connection_error(): void
    {
        $admin = ['pos_user' => ['id' => 1, 'role' => 'system_admin', 'permissions' => ['*']]];
        Http::fake(['hq.test/*' => Http::sequence()->push('', 500)->push(['version' => null])]);
        $this->withSession($admin)->getJson('/api/system/update/check')->assertJson(['reachable' => false]);
        $this->withSession($admin)->getJson('/api/system/update/check')->assertJson(['ok' => false, 'reachable' => true, 'message' => 'مفيش نسخة جديدة منشورة لسه.']);
    }
}
