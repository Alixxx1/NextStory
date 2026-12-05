<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** لفّة على كل صفحات البرنامج (GET من غير باراميترات) كمدير: مفيش صفحة بترجع 500 ولا روابط القايمة الرئيسية بتودي لصفحة مش موجودة */
class AllPagesSmokeTest extends TestCase
{
    public function test_every_page_opens_for_the_manager(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'opening_cash' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $shift]]);

        $skip = '#^(cloud|api/(cloud|hq|v1|whatsapp|releases)|download|storage|logout|license|_|sanctum|b/)|backup/download|/export|' . preg_quote(trim(config('license.portal'), '/'), '#') . '#';
        $bad = [];
        foreach (Route::getRoutes() as $r) {
            $uri = $r->uri();
            if (!in_array('GET', $r->methods(), true) || str_contains($uri, '{') || preg_match($skip, $uri)) continue;
            $res = $this->get('/' . ltrim($uri, '/'));
            if ($res->status() >= 500) $bad[] = "$uri → {$res->status()}: " . Str::limit(strip_tags((string) ($res->exception?->getMessage() ?? '')), 160);
        }
        $this->assertSame([], $bad, implode("\n", $bad));

        // كل رابط داخلي في القايمة الرئيسية (master) ليه صفحة
        $html = (string) $this->get('/pos/archive')->getContent();
        preg_match_all('#href="(/[a-z][^"\#?]*)"#', $html, $m);
        $missing = collect($m[1])->unique()->reject(fn ($u) => preg_match('#^/(storage|vendor|css|js|brand|cloud|download)#', $u))
            ->filter(fn ($u) => $this->get($u)->status() === 404)->values()->all();
        $this->assertSame([], $missing, 'روابط في القايمة من غير صفحة: ' . implode(', ', $missing));
    }

    public function test_not_found_page_matches_the_site_on_owner_server(): void
    {
        config(['license.hq_enabled' => true]);
        $this->get('/cloud/no-such-page')->assertNotFound()->assertSee('الصفحة دي مش موجودة')->assertSee('دخول التجار');
        config(['license.hq_enabled' => false]);
        $this->get('/no-such-page-here')->assertNotFound()->assertDontSee('دخول التجار');
    }
}
