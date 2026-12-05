<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** أداة المالك المحلية: ربط صور/وصف متجر جاهز بأصناف فرع حقيقي (بالباركود ثم الاسم) ومقفولة من غير WEB_MATCH */
class WebMatchTest extends TestCase
{
    public function test_owner_matches_ready_store_items_to_real_branch_and_copies_images(): void
    {
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.enforce' => false, 'license.hq_enabled' => true, 'cache.default' => 'array', 'license.web_match_store' => 'src', 'license.web_match' => false]);
        DB::purge('sqlite'); Artisan::call('migrate:fresh', ['--force' => true]); Storage::fake('public');
        $this->get('/ns-hq-portal'); // بيعمل حساب المالك الافتراضي
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        DB::table('hq_stores')->insert([['name' => 'جاهز', 'fingerprint' => 'f1', 'plan' => 'pro', 'expires_at' => now()->addYear(), 'store_uuid' => 'src', 'created_at' => now(), 'updated_at' => now()], ['name' => 'حقيقي', 'fingerprint' => 'f2', 'plan' => 'pro', 'expires_at' => now()->addYear(), 'store_uuid' => 'real', 'created_at' => now(), 'updated_at' => now()]]);
        $item = fn ($u, $id, $name, $bc) => ['store_uuid' => $u, 'local_id' => $id, 'name' => $name, 'barcode' => $bc, 'qty' => 1, 'retail_price' => 10, 'created_at' => now(), 'updated_at' => now()];
        DB::table('cloud_items')->insert([$item('src', 1, 'فلفل اسود', '000001'), $item('src', 2, 'جبنة رومى', null), $item('src', 3, 'حاجة غريبة', null),
            $item('real', 50, 'فلفل', '1'), $item('real', 60, 'جبنه رومي', '622')]);
        Storage::disk('public')->put('web/src/p/1.jpg', 'img');
        DB::table('web_items')->insert([['store_uuid' => 'src', 'local_id' => 1, 'image' => 'web/src/p/1.jpg', 'description' => 'وصف الفلفل'], ['store_uuid' => 'src', 'local_id' => 2, 'image' => null, 'description' => 'وصف الجبنة'], ['store_uuid' => 'src', 'local_id' => 3, 'image' => null, 'description' => null]]);

        $this->withSession($hq)->get('/ns-hq-portal/web-match')->assertNotFound(); // مقفولة افتراضياً
        config(['license.web_match' => true]);
        $rows = collect($this->withSession($hq)->getJson('/ns-hq-portal/web-match/data?to=real')->assertOk()->json('rows'))->keyBy('id');
        $this->assertSame([50, 'bc'], [$rows[1]['to'], $rows[1]['how']], 'الباركود من غير الأصفار اللي في الأول');
        $this->assertSame([60, 'name'], [$rows[2]['to'], $rows[2]['how']], 'ة = ه و ى = ي');
        $this->assertSame('none', $rows[3]['how']);

        $this->withSession($hq)->postJson('/ns-hq-portal/web-match', ['to' => 'real', 'pairs' => [['s' => 1, 'd' => 50], ['s' => 2, 'd' => 60], ['s' => 1, 'd' => 999]]])->assertOk()->assertJson(['saved' => 2]);
        $w = DB::table('web_items')->where('store_uuid', 'real')->get()->keyBy('local_id');
        $this->assertSame(['web/real/p/50.jpg', 'وصف الفلفل', 'وصف الجبنة'], [$w[50]->image, $w[50]->description, $w[60]->description]);
        Storage::disk('public')->assertExists('web/real/p/50.jpg');
        $this->assertSame(2, DB::table('web_items')->where('store_uuid', 'real')->where('published', true)->count(), 'ظاهر من الموقع (المزامنة ما بتلمسوش)');
        $this->flushSession(); $this->postJson('/ns-hq-portal/web-match', ['to' => 'real', 'pairs' => [['s' => 1, 'd' => 50]]])->assertStatus(302); // للمالك بس
    }
}
