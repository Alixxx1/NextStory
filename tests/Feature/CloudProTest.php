<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Models\Item;
use App\Support\CloudSync;
use App\Support\Hq;
use App\Support\License;
use App\Support\Stock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** موقع التاجر (Cloud Pro): رفع الداتا، المخزون المجمّع، المستخدمين والصلاحيات، الجرد بالموبايل، وترخيص لكل جهاز */
class CloudProTest extends TestCase
{
    private object $store;
    private ?string $failOn = null; // محاكاة انقطاع النت وهو بيرفع جدول معين

    protected function setUp(): void
    {
        parent::setUp();
        $dir = sys_get_temp_dir() . '/ns-cloud-' . Str::random(8);
        mkdir("$dir/app", 0777, true);
        $this->app->useStoragePath($dir);
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.enforce' => true, 'license.server' => 'https://hq.test', 'license.hq_enabled' => true, 'cache.default' => 'array']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $priv = file_get_contents(__DIR__ . '/../fixtures/test_rsa.pem');
        config(['license.private_key' => base64_encode($priv), 'license.public_key' => base64_encode(openssl_pkey_get_details(openssl_pkey_get_private($priv))['key'])]);
        putenv('NS_DEVICE_FP');
        License::forget();
        Http::fake(['hq.test/*' => fn ($r) => $this->failOn && isset($r->data()[$this->failOn]) ? Http::response([], 500) : Http::response($this->call('POST', parse_url($r->url(), PHP_URL_PATH), [], [], [],
            ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '127.0.0.1'] + ($r->hasHeader('Authorization') ? ['HTTP_AUTHORIZATION' => $r->header('Authorization')[0]] : []),
            json_encode($r->data()))->json())]);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'علي', 'phone' => '010', 'created_at' => now(), 'updated_at' => now()]);
        $s = Hq::upsertStore(['store_name' => 'حدائق الأهرام', 'fingerprint' => License::fingerprint(), 'merchant_id' => $mid, 'branch_name' => 'حدائق الأهرام'], 'yearly', 'cloud_pro');
        $this->assertTrue(License::activate(Hq::code($s))[0]);
        $this->store = Hq::store($s->id);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'علي', 'username' => 'ali', 'password' => bcrypt('secret1'), 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        putenv('NS_DEVICE_FP');
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function item(string $name, string $barcode, float $qty, float $cost = 20): int
    {
        return DB::table('items')->insertGetId(['uuid' => Str::uuid(), 'name' => $name, 'barcode' => $barcode, 'qty' => $qty, 'avg_cost' => $cost, 'retail_price' => $cost * 1.5,
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(string $user, string $pass = 'secret1'): self
    {
        $this->flushSession();
        $this->post('/cloud/login', ['username' => $user, 'password' => $pass])->assertRedirect('/cloud');
        return $this;
    }

    public function test_full_history_upload_and_branches_stock_merge(): void
    {
        $this->item('سكر', '111', 10);
        $inv = DB::table('sales_invoices')->insertGetId(['uuid' => Str::uuid(), 'order_no' => '1', 'status' => 'closed', 'invoice_date' => '2026-01-05', 'net_value' => 300, 'profit_total' => 60,
            'paid_amount' => 300, 'due_amount' => 0, 'created_at' => '2026-01-05 10:00:00', 'updated_at' => '2026-01-05 10:00:00']);
        DB::table('sales_invoice_items')->insert(['sales_invoice_id' => $inv, 'item_id' => 1, 'name' => 'سكر', 'qty' => 10, 'price' => 30, 'total' => 300, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('expenses')->insert(['uuid' => Str::uuid(), 'expense_date' => '2026-01-05', 'item_name' => 'كهربا', 'amount' => 50, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertTrue(CloudSync::push()[0]);

        // فرع تاني لنفس التاجر: نفس الباركود ونفس الاسم = سطر واحد، نفس الباركود باسم مختلف = سطر لوحده
        $b = DB::table('hq_stores')->insertGetId(['name' => 'المعادي', 'branch_name' => 'المعادي', 'merchant_id' => $this->store->merchant_id, 'fingerprint' => str_repeat('c', 64), 'plan' => 'yearly',
            'tier' => 'cloud_pro', 'status' => 'active', 'store_uuid' => 'uuid-b', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[1, 'سكر', 4], [2, 'سكر ناعم', 3]] as [$id, $name, $q]) {
            DB::table('cloud_items')->insert(['store_uuid' => 'uuid-b', 'local_id' => $id, 'name' => $name, 'barcode' => '111', 'qty' => $q, 'cost' => 20, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->as('ali');
        $rows = collect($this->getJson('/cloud/api/stock')->assertOk()->json('rows'))->keyBy('name');
        $this->assertEquals(14, $rows['سكر']['qty']);
        $this->assertCount(2, $rows['سكر']['branches']);
        $this->assertEquals(3, $rows['سكر ناعم']['qty']);
        $this->assertEquals(10, $this->getJson("/cloud/api/stock?store=$b")->json('rows.0.qty') + 6); // فرع واحد بس (4)

        $sum = $this->getJson('/cloud/api/summary?from=2026-01-01&to=2026-01-31&store=' . $this->store->id)->assertOk();
        $sum->assertJsonPath('sales', 300)->assertJsonPath('profit', 60)->assertJsonPath('expenses', 50)->assertJsonPath('net', 10)->assertJsonPath('top.0.name', 'سكر');
        $this->assertNotNull(DB::table('hq_stores')->find($this->store->id)->synced_until);

        // الصنف المحذوف بيتشال من السحابة
        DB::table('items')->where('barcode', '111')->update(['deleted_at' => now(), 'updated_at' => now()]);
        $this->assertTrue(CloudSync::push()[0]);
        $this->assertFalse(DB::table('cloud_items')->where('store_uuid', $this->store->store_uuid)->exists());
    }

    public function test_users_permissions_and_branch_scope(): void
    {
        $this->as('ali')->postJson('/cloud/api/users', ['name' => 'محمد', 'username' => 'moh', 'password' => '123456', 'perms' => ['counts']])->assertOk();
        $this->postJson('/cloud/api/users', ['name' => 'تاني', 'username' => 'moh', 'password' => '123456'])->assertStatus(422); // اليوزر متكرر
        $this->as('moh', '123456');
        $this->getJson('/cloud/api/summary')->assertStatus(403);
        $this->getJson('/cloud/api/users')->assertStatus(403);
        $this->postJson('/cloud/api/counts', ['store' => $this->store->id])->assertStatus(403); // العدّ بس، مش الإنشاء
        $this->getJson('/cloud/api/counts')->assertOk()->assertJsonPath('manage', false);
        // تغيير الباسورد محتاج الحالي
        $this->postJson('/cloud/api/password', ['current' => 'bad', 'username' => 'moh'])->assertStatus(422);
        $this->postJson('/cloud/api/password', ['current' => '123456', 'username' => 'moh2', 'password' => 'newpass'])->assertOk();
        $this->as('moh2', 'newpass');
    }

    public function test_mobile_stocktake_locks_history_blind_and_delta_apply(): void
    {
        $sugar = $this->item('سكر', '111', 10);
        $rice = $this->item('رز', '222', 5);
        DB::table('items')->where('id', $rice)->update(['sub_units' => json_encode([['name' => 'كرتونة', 'factor' => 10, 'barcode' => '2229', 'price' => 0]])]);
        $this->assertTrue(CloudSync::push()[0]);
        $this->as('ali')->postJson('/cloud/api/users', ['name' => 'محمد', 'username' => 'moh', 'password' => '123456', 'perms' => ['counts']])->assertOk();
        $id = $this->postJson('/cloud/api/counts', ['store' => $this->store->id, 'name' => 'جرد يوليو', 'blind' => true])->assertOk()->json('id');
        $this->postJson('/cloud/api/counts', ['store' => $this->store->id])->assertStatus(422); // جرد مفتوح واحد للفرع
        $this->assertEquals(10, collect($this->getJson("/cloud/api/counts/$id/items")->json('rows'))->firstWhere('i', $sugar)['e']); // المدير شايف المتسجل

        // العامل: جرد أعمى + عبوات الصنف
        $this->as('moh', '123456');
        $rows = collect($this->getJson("/cloud/api/counts/$id/items")->assertOk()->json('rows'))->keyBy('i');
        $this->assertNull($rows[$sugar]['e']);
        $this->assertSame('2229', $rows[$rice]['p'][0]['b']);
        $this->postJson("/cloud/api/counts/$id/lock", ['item' => $sugar])->assertOk();

        // المدير مش هيقدر يفتح نفس الصنف وهو مقفول
        $this->as('ali')->postJson("/cloud/api/counts/$id/lock", ['item' => $sugar])->assertStatus(409);
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $sugar, 'counted' => 9])->assertStatus(409);
        $this->assertTrue(collect($this->getJson("/cloud/api/counts/$id/changes?since=2000-01-01")->json('rows'))->firstWhere('i', $sugar)['lk']);

        $this->as('moh', '123456')->postJson("/cloud/api/counts/$id/save", ['item' => $sugar, 'counted' => 7])->assertOk()->assertJsonPath('row.c', 7);
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $rice, 'counted' => 900])->assertStatus(422)->assertJsonPath('confirm', true); // رقم بعيد
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $rice, 'counted' => 5])->assertOk();

        // اتعدّ تاني ← سجل من كذا لكذا
        Carbon::setTestNow(now()->addMinute());
        $this->as('ali')->postJson("/cloud/api/counts/$id/save", ['item' => $sugar, 'counted' => 8])->assertOk();
        $line = DB::table('cloud_count_lines')->where('count_id', $id)->where('item_local_id', $sugar)->first();
        $h = json_decode($line->history, true);
        $this->assertCount(2, $h);
        $this->assertEquals([7, 8, 'علي'], [$h[1]['from'], $h[1]['to'], $h[1]['by']]);
        $rep = $this->getJson("/cloud/api/counts/$id/report")->assertOk();
        $rep->assertJsonPath('short', -40)->assertJsonPath('counted', 2);

        // بيع في الفرع بعد العدّ (المحل فاتح) ← الفرق بيتحسب على الرصيد وقت العدّ
        Carbon::setTestNow(now()->addMinutes(5));
        DB::transaction(fn () => Stock::move(Item::find($sugar), -3, 'بيع', 'INV-1', 'عميل', 30, 'كاشير'));
        $this->assertEquals(7, (float) Item::find($sugar)->qty);

        $this->postJson("/cloud/api/counts/$id/action", ['do' => 'approve'])->assertOk();
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $sugar, 'counted' => 1])->assertStatus(422); // اتقفل
        $this->as('moh', '123456')->getJson('/cloud/api/counts')->assertJsonCount(0, 'rows'); // المقفول للمدير بس
        $this->getJson("/cloud/api/counts/$id/items")->assertStatus(403);

        $this->assertTrue(CloudSync::push()[0]);
        $this->assertEquals(5, (float) Item::find($sugar)->qty); // 8 اتعدّوا − 3 اتباعوا بعد العدّ
        $this->assertEquals(5, (float) Item::find($rice)->qty);
        $adj = DB::table('stock_adjustments')->where('mode', 'جرد')->first();
        $this->assertEquals(-2, (float) $adj->deficit_qty);
        $this->assertTrue(CloudSync::push()[0]); // تأكيد الاستلام + مفيش تطبيق مرتين
        $this->assertEquals(5, (float) Item::find($sugar)->qty);
        $this->assertSame(1, DB::table('stock_adjustments')->count());
        $this->assertSame('applied', DB::table('cloud_counts')->find($id)->status);

        // صافي الربح الحقيقي = ربح المبيعات − المصروفات − عجز الجرد + زيادة الجرد (في التقرير الشامل وموقع التاجر)
        $p = $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'سارة', 'role' => 'branch_admin', 'permissions' => ['*'], 'shift_id' => 1]])
            ->getJson('/api/reports/comprehensive-data')->assertOk()->json('profits');
        $this->assertEquals(40, $p['countShortage']);
        $this->assertEquals(round($p['profitBeforeCount'] - 40, 3), $p['netProfit']);
        $c = $this->as('ali')->getJson('/cloud/api/summary')->assertOk();
        $this->assertEquals(40, $c->json('shortage'));
        $this->assertEquals(round($c->json('before_count') - 40, 2), $c->json('net'));
    }

    public function test_count_with_sales_lock_blocks_branch_until_approved_with_emergency_and_remote_unlock(): void
    {
        $item = $this->item('سكر', '111', 10);
        $this->assertTrue(CloudSync::push()[0]);
        $mgr = ['pos_user' => ['id' => 1, 'full_name' => 'المدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => 1]];
        $id = $this->as('ali')->postJson('/cloud/api/counts', ['store' => $this->store->id, 'lock' => true])->assertOk()->json('id');

        // قبل ما الفرع يأكد القفل: ممنوع العدّ
        $this->getJson("/cloud/api/counts/$id/items")->assertJsonPath('waiting', true);
        $this->postJson("/cloud/api/counts/$id/lock", ['item' => $item])->assertStatus(423);

        // الفرع بيسأل ← بيقفل ويأكد، والعمليات بتترفض والقراية عادي
        \App\Support\CountLock::check();
        $this->assertSame($id, \App\Support\CountLock::current()['id']);
        $this->assertSame('locked', DB::table('cloud_counts')->find($id)->lock_state);
        $this->withSession($mgr)->postJson('/api/customers/1/vip')->assertStatus(423)->assertJsonPath('count_lock', true);
        $this->getJson('/api/security/pending')->assertOk()->assertJsonPath('count_lock.id', $id);
        $this->as('ali')->getJson('/cloud/api/counts')->assertJsonPath('locks.0.locked', true);
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $item, 'counted' => 9])->assertOk();

        // الاعتماد ← الفرع بيفتح لوحده
        $this->postJson("/cloud/api/counts/$id/action", ['do' => 'approve'])->assertOk();
        \App\Support\CountLock::check();
        $this->assertNull(\App\Support\CountLock::current());

        // جرد تاني: النت فصل بعد الاعتماد ← فتح للطوارئ من الجهاز بباسورد المدير (وما يرجعش يقفل لنفس الجرد)
        $id2 = $this->as('ali')->postJson('/cloud/api/counts', ['store' => $this->store->id, 'lock' => true])->assertOk()->json('id');
        \App\Support\CountLock::check();
        $this->assertNotNull(\App\Support\CountLock::current());
        $pass = 'Mgr#' . Str::random(6);
        DB::table('pos_users')->where('role', 'system_admin')->update(['password' => bcrypt($pass)]);
        $this->withSession($mgr)->postJson('/api/count-lock/override', ['password' => 'bad'])->assertStatus(422);
        $this->withSession($mgr)->postJson('/api/count-lock/override', ['password' => $pass])->assertOk();
        $this->assertNull(\App\Support\CountLock::current());
        $this->assertTrue(DB::table('security_alerts')->where('type', 'count_lock_override')->exists());
        \App\Support\CountLock::check();
        $this->assertNull(\App\Support\CountLock::current());
        $this->assertSame('overridden', DB::table('cloud_counts')->find($id2)->lock_state);
        $this->postJson("/cloud/api/counts/$id2/action", ['do' => 'cancel'])->assertOk();

        // جرد تالت: "فتح البيع في كل الأجهزة" من الموقع
        $id3 = $this->postJson('/cloud/api/counts', ['store' => $this->store->id, 'lock' => true])->assertOk()->json('id');
        \App\Support\CountLock::check();
        $this->assertNotNull(\App\Support\CountLock::current());
        $this->postJson('/cloud/api/stores/' . $this->store->id . '/unlock')->assertOk();
        \App\Support\CountLock::check();
        $this->assertNull(\App\Support\CountLock::current());
        $this->assertSame('overridden', DB::table('cloud_counts')->find($id3)->lock_state);
    }

    public function test_security_brute_force_sessions_isolation_headers_and_sync_limits(): void
    {
        // تخمين الباسورد: 5 محاولات غلط ← قفل حتى بالباسورد الصح
        foreach (range(1, 5) as $i) $this->post('/cloud/login', ['username' => 'ali', 'password' => "x$i"])->assertSessionHas('err');
        $this->post('/cloud/login', ['username' => 'ali', 'password' => 'secret1'])->assertSessionHas('err');
        $this->assertNull(session('cloud_uid'));
        \Illuminate\Support\Facades\RateLimiter::clear('login:cloud:' . sha1('ali|127.0.0.1'));
        foreach (range(1, 5) as $i) $this->post('/ns-hq-portal/login', ['login' => 'admin', 'password' => "x$i"]);
        $this->post('/ns-hq-portal/login', ['login' => 'admin', 'password' => 'NextStore#2026'])->assertSessionHas('err');
        foreach (range(1, 5) as $i) $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => "x$i"]);
        $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => 'anything'])->assertStatus(429);

        // الجلسة بتتلغي لو الباسورد اتغير من مكان تاني أو الحساب اتوقف
        $this->as('ali')->getJson('/cloud/api/summary')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        DB::table('cloud_users')->where('username', 'ali')->update(['password' => bcrypt('changed1')]);
        $this->getJson('/cloud/api/summary')->assertStatus(401);
        $this->as('ali', 'changed1')->postJson('/cloud/api/users', ['name' => 'م', 'username' => 'moh', 'password' => '123456', 'perms' => ['counts']])->assertOk();
        $this->as('moh', '123456');
        DB::table('cloud_users')->where('username', 'moh')->update(['active' => false]);
        $this->getJson('/cloud/api/counts')->assertStatus(401);

        // تاجر تاني: ما يشوفش ولا يلمس داتا التاجر ده (فرع/جرد/سند/مستخدم)
        $m2 = DB::table('hq_merchants')->insertGetId(['name' => 'غريب', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_users')->insert(['merchant_id' => $m2, 'name' => 'غريب', 'username' => 'evil', 'password' => bcrypt('secret1'), 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);
        $this->item('سكر', '111', 10);
        $this->assertTrue(CloudSync::push()[0]);
        $cid = $this->as('ali', 'changed1')->postJson('/cloud/api/counts', ['store' => $this->store->id])->assertOk()->json('id');
        $this->as('evil');
        $this->getJson('/cloud/api/stock')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/cloud/api/counts/$cid/items")->assertNotFound();
        $this->postJson("/cloud/api/counts/$cid/save", ['item' => 1, 'counted' => 0])->assertNotFound();
        $this->postJson('/cloud/api/counts', ['store' => $this->store->id])->assertForbidden();
        $this->postJson('/cloud/api/stores/' . $this->store->id . '/unlock')->assertForbidden();
        $this->postJson('/cloud/api/voucher', ['store' => $this->store->id, 'type' => 'receipt', 'party_kind' => 'customer', 'party_id' => 1, 'amount' => 5])->assertForbidden();
        $uid = DB::table('cloud_users')->where('username', 'moh')->value('id');
        $this->postJson("/cloud/api/users/$uid", ['name' => 'x', 'username' => 'moh', 'perms' => []])->assertNotFound();

        // المزامنة: توكن غلط، دفعة ضخمة، وخانات فيها arrays
        $this->postJson('/api/cloud/sync', ['items' => []], ['Authorization' => 'Bearer bad'])->assertStatus(401);
        $tok = ['Authorization' => 'Bearer ' . $this->store->sync_api_token];
        $this->postJson('/api/cloud/sync', ['items' => array_fill(0, 2001, ['local_id' => 1, 'name' => 'x'])], $tok)->assertStatus(413);
        $this->postJson('/api/cloud/sync', ['items' => [['local_id' => 99, 'name' => ['<script>'], 'qty' => 1], ['local_id' => 'abc', 'name' => 'x']]], $tok)->assertOk();
        $this->assertFalse(DB::table('cloud_items')->where('local_id', 99)->exists());
        $this->assertFalse(DB::table('cloud_items')->where('name', 'x')->exists());
    }

    public function test_sync_resumes_from_last_finished_table_after_failure(): void
    {
        $this->item('سكر', '111', 10);
        DB::table('expenses')->insert(['uuid' => Str::uuid(), 'expense_date' => now()->toDateString(), 'item_name' => 'كهربا', 'amount' => 50, 'created_at' => now(), 'updated_at' => now()]);
        $this->failOn = 'expenses';
        $this->assertFalse(CloudSync::push()[0]); // النت وقع وهو بيرفع المصروفات
        $cur = json_decode(\App\Support\SystemSettings::get('cloud_sync_cursors'), true);
        $this->assertArrayHasKey('items', $cur); // الأصناف اترفعت واتحفظ مكانها
        $this->assertNull($cur['expenses'] ?? null); // ما اتحفظش مكان للمصروفات
        $this->assertTrue(DB::table('cloud_items')->exists());
        $this->failOn = null;
        $this->assertTrue(CloudSync::push()[0]);
        $this->assertTrue(DB::table('cloud_expenses')->exists());
    }

    public function test_rotate_sync_key_and_detect_one_license_on_two_devices(): void
    {
        Hq::seed();
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        // تغيير مفتاح المزامنة: القديم بيترفض، والجهاز بياخد الجديد لوحده ويكمّل
        $old = $this->store->sync_api_token;
        $this->withSession($hq)->post('/ns-hq-portal/stores/' . $this->store->id, ['do' => 'rotate'])->assertSessionHas('ok');
        $this->assertNotSame($old, Hq::store($this->store->id)->sync_api_token);
        $this->postJson('/api/cloud/sync', ['items' => []], ['Authorization' => "Bearer $old"])->assertStatus(401);
        CloudSync::push(); // لو لسه بالقديم: 401 ← نبضة فورية بالمفتاح الجديد
        $this->assertSame(Hq::store($this->store->id)->sync_api_token, License::payload()['sync_token']);
        $this->assertTrue(CloudSync::push()[0]);

        // ترخيص تابع واحد شغال من جهازين (IP مختلف) في نفس الوقت ← تنبيه أمني + علامة في لوحة المالك
        $fp = str_repeat('d', 64);
        DB::table('hq_devices')->insert(['store_id' => $this->store->id, 'device_key' => "fp:$fp", 'role' => 'client', 'name' => 'كاشير 2', 'fingerprint' => $fp, 'plan' => 'yearly',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        \App\Support\DeviceLicense::save($fp, Hq::deviceCode(DB::table('hq_devices')->where('fingerprint', $fp)->first(), Hq::store($this->store->id)));
        foreach ([1, 2, 3] as $i) {
            \Illuminate\Support\Facades\Cache::forever('ns.lan', ['192.168.1.20' => ['ip' => '192.168.1.20', 'fp' => $fp, 'user' => '', 'at' => time() - 61],
                '192.168.1.21' => ['ip' => '192.168.1.21', 'fp' => $fp, 'user' => '', 'at' => time() - 20]]);
            $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])->withHeaders(['X-NS-Device' => $fp])->get('/login')->assertOk();
        }
        $this->assertTrue(DB::table('security_alerts')->where('type', 'device_duplicate')->exists());
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->assertTrue(License::heartbeat());
        $this->assertStringContainsString('192.168.1.21', (string) DB::table('hq_devices')->where('fingerprint', $fp)->value('dup_ips'));
        $this->withSession($hq)->get('/ns-hq-portal/merchants')->assertOk()->assertSee('شغال من أكتر من جهاز');
    }

    public function test_new_device_installs_as_main_and_owner_attaches_it_as_cashier(): void
    {
        // جهاز جديد خالص بيفتح رئيسي ويطلب تفعيل من نفسه
        putenv('NS_DEVICE_FP=' . ($new = str_repeat('a', 63) . 'b'));
        License::forget();
        @unlink(storage_path('app/license.dat'));
        $this->post('/license/request', ['store_name' => 'عطارة', 'owner' => 'كاشير 3', 'phone' => '010'])->assertRedirect('/license/activate');
        $req = DB::table('hq_requests')->where('fingerprint', $new)->first();
        $this->assertSame('main', $req->role);
        Hq::seed();
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        $this->withSession($hq)->get('/ns-hq-portal/requests')->assertOk()->assertSee('كاشير تابع لـ');
        // المالك يختاره كاشير تابع للفرع ← مفيش فرع جديد
        $this->withSession($hq)->post("/ns-hq-portal/requests/{$req->id}/approve", ['plan' => 'lifetime', 'attach' => $this->store->id])->assertSessionHas('ok');
        $this->assertSame(1, DB::table('hq_stores')->count());
        $this->assertSame('client', DB::table('hq_devices')->where('fingerprint', $new)->value('role'));
        // الجهاز بيستلم ترخيص تابع ← شاشة "اربطه بالجهاز الرئيسي" (ما يشتغلش محل لوحده)
        $this->postJson('/license/check')->assertJsonPath('state', 'approved');
        $this->get('/login')->assertRedirect('/license/device');
        $this->get('/license/device')->assertOk()->assertSee('اربطه بالجهاز الرئيسي')->assertSee('خلّي الجهاز ده هو الرئيسي');
        // "خلّي الجهاز ده هو الرئيسي" محتاج باسورد مدير
        $this->post('/license/become-main', ['password' => 'bad'])->assertSessionHas('err');
        DB::table('pos_users')->where('role', 'system_admin')->update(['password' => bcrypt('Mgr#2026x')]);
        $this->post('/license/become-main', ['password' => 'Mgr#2026x'])->assertRedirect('/login');
        $this->assertSame($new, DB::table('hq_stores')->find($this->store->id)->fingerprint);
        $this->get('/login')->assertOk();
    }

    public function test_owner_server_behind_cloudflare_reads_real_client_ip_and_ignores_spoofing(): void
    {
        $cf = ['REMOTE_ADDR' => '172.70.1.1', 'HTTP_X_FORWARDED_FOR' => '41.33.5.6', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        // جاي من Cloudflare: القفل بيتحسب على IP الزبون الحقيقي، وزبون تاني ورا نفس Cloudflare ما يتقفلش
        foreach (range(1, 5) as $i) $this->withServerVariables($cf)->post('/cloud/login', ['username' => 'ali', 'password' => "x$i"]);
        $this->assertTrue(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts('login:cloud:' . sha1('ali|41.33.5.6'), 5));
        $this->withServerVariables(['HTTP_X_FORWARDED_FOR' => '41.33.9.9'] + $cf)->post('/cloud/login', ['username' => 'ali', 'password' => 'secret1'])->assertRedirect('/cloud');
        $this->get('/cloud')->assertHeader('Strict-Transport-Security'); // https من Cloudflare
        // حد بيكلم السيرفر مباشرة ويزوّر X-Forwarded-For ← بيتحسب على الـ IP الحقيقي بتاعه
        $this->flushSession();
        $spoof = ['REMOTE_ADDR' => '5.5.5.5', 'HTTP_X_FORWARDED_FOR' => '41.33.5.6'];
        $this->withServerVariables($spoof)->post('/cloud/login', ['username' => 'ali', 'password' => 'bad'])->assertSessionHas('err');
        $this->assertSame(1, \Illuminate\Support\Facades\RateLimiter::attempts('login:cloud:' . sha1('ali|5.5.5.5')));
    }

    public function test_cloud_pro_and_website_are_separate_subscriptions_that_never_lock_the_cashier(): void
    {
        Hq::seed();
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        DB::table('hq_stores')->where('id', $this->store->id)->update(['plan' => 'lifetime', 'expires_at' => null, 'cloud_until' => now()->subDay()]);
        $this->assertTrue(License::heartbeat());
        // Cloud Pro خلص: الكاشير شغال عادي، والمزامنة والموقع وقفوا
        $this->assertTrue(License::state()['ok']);
        $this->assertNull(CloudSync::enabled());
        $this->postJson('/api/cloud/sync', [], ['Authorization' => 'Bearer ' . $this->store->sync_api_token])->assertStatus(401);
        $this->as('ali')->getJson('/cloud/api/summary')->assertOk()->assertJsonCount(0, 'branches');
        // تجديد شهر من لوحة المالك ← يرجع لوحده مع النبضة
        $this->withSession($hq)->post('/ns-hq-portal/stores/' . $this->store->id, ['do' => 'cloud', 'months' => 1])->assertSessionHas('ok');
        $this->assertTrue(License::heartbeat());
        $this->assertNotNull(CloudSync::enabled());
        $this->assertTrue(CloudSync::push()[0]);
        // المتجر الإلكتروني اشتراك لوحده ← تبويب في موقع التاجر
        $this->as('ali')->get('/cloud')->assertSee('...(false ?', false);
        $this->withSession($hq)->post('/ns-hq-portal/stores/' . $this->store->id, ['do' => 'website', 'months' => 12])->assertSessionHas('ok');
        $this->as('ali')->get('/cloud')->assertOk()->assertSee('...(true ?', false);
        $this->withSession($hq)->get('/ns-hq-portal/stores')->assertOk()->assertSee('Cloud Pro ✓')->assertSee('الموقع ✓');
        // إلغاء Cloud Pro
        $this->withSession($hq)->post('/ns-hq-portal/stores/' . $this->store->id, ['do' => 'cloud', 'months' => 0])->assertSessionHas('ok');
        $this->assertSame('local_pos', Hq::store($this->store->id)->tier);
    }

    public function test_merchant_home_by_shift_matches_the_shop_across_midnight(): void
    {
        // وردية 1 من 11 بالليل لـ 1 الصبح (يومين)، ووردية 2 مفتوحة
        $s1 = DB::table('pos_shifts')->insertGetId(['uuid' => Str::uuid(), 'shift_no' => 1, 'status' => 'closed', 'shift_date' => '2026-03-01', 'started_at' => '2026-03-01 23:00:00',
            'ended_at' => '2026-03-02 01:00:00', 'started_by_name' => 'عمر', 'ended_by_name' => 'عمر', 'started_time_label' => '-', 'created_at' => now(), 'updated_at' => now()]);
        $s2 = DB::table('pos_shifts')->insertGetId(['uuid' => Str::uuid(), 'shift_no' => 2, 'status' => 'open', 'shift_date' => '2026-03-02', 'started_at' => '2026-03-02 09:00:00',
            'started_by_name' => 'سارة', 'started_time_label' => '-', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[$s1, '2026-03-01', 100, '2026-03-01 23:30:00'], [$s1, '2026-03-02', 50, '2026-03-02 00:30:00'], [$s2, '2026-03-02', 30, '2026-03-02 10:00:00']] as $i => [$sh, $d, $v, $t]) {
            DB::table('sales_invoices')->insert(['uuid' => Str::uuid(), 'order_no' => (string) ($i + 1), 'status' => 'closed', 'invoice_date' => $d, 'net_value' => $v, 'profit_total' => $v / 10,
                'paid_amount' => $v, 'due_amount' => 0, 'shift_id' => $sh, 'created_at' => $t, 'updated_at' => $t]);
        }
        DB::table('expenses')->insert(['uuid' => Str::uuid(), 'expense_date' => '2026-03-02', 'item_name' => 'كهربا', 'amount' => 7, 'created_at' => '2026-03-02 00:45:00', 'updated_at' => now()]);
        $this->assertTrue(CloudSync::push()[0]);
        $this->as('ali');
        $cur = $this->getJson('/cloud/api/summary?mode=shift')->assertOk();
        $cur->assertJsonPath('shifts.0.no', 2)->assertJsonPath('shifts.0.open', true)->assertJsonPath('sales', 30)->assertJsonPath('expenses', 0);
        $prev = $this->getJson('/cloud/api/summary?mode=shift&shift=' . $cur->json('shifts.0.prev'))->assertOk();
        $prev->assertJsonPath('shifts.0.no', 1)->assertJsonPath('sales', 150)->assertJsonPath('expenses', 7)->assertJsonPath('orders', 2); // الوردية كلها رغم إنها يومين
        $this->assertSame($cur->json('shifts.0.id'), $prev->json('shifts.0.next'));
        $this->getJson('/cloud/api/summary?from=2026-03-02&to=2026-03-02')->assertJsonPath('sales', 80); // بالتاريخ: نص وردية 1 + وردية 2
        // يوم الشغل: كل الورديات اللي اتفتحت في اليوم (وردية الليل اللي قفلت بعد 12 تبع يومها) + قايمة الورديات السابقة
        $this->getJson('/cloud/api/summary?mode=shift&day=2026-03-01')->assertJsonCount(1, 'shifts')->assertJsonPath('sales', 150)->assertJsonPath('expenses', 7);
        $this->getJson('/cloud/api/summary?mode=shift&day=2026-03-02')->assertJsonCount(1, 'shifts')->assertJsonPath('sales', 30);
        $this->getJson('/cloud/api/shifts')->assertJsonCount(2, 'rows')->assertJsonPath('rows.0.no', 2);
        // تاجر تاني ما يشوفش ورديات المحل ده
        $m2 = DB::table('hq_merchants')->insertGetId(['name' => 'غريب', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_users')->insert(['merchant_id' => $m2, 'name' => 'غريب', 'username' => 'evil', 'password' => bcrypt('secret1'), 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);
        $this->as('evil')->getJson('/cloud/api/summary?mode=shift&shift=' . $cur->json('shifts.0.id'))->assertJsonCount(0, 'shifts')->assertJsonPath('sales', 0);
        $this->getJson('/cloud/api/shifts')->assertJsonCount(0, 'rows');
        $this->getJson('/cloud/api/summary?mode=shift&day=2026-03-01')->assertJsonCount(0, 'shifts')->assertJsonPath('sales', 0);
    }

    public function test_every_device_needs_its_own_license_and_roles_can_swap(): void
    {
        $main = License::fingerprint();
        $cashier = str_repeat('d', 64);
        $lan = ['REMOTE_ADDR' => '192.168.1.20'];

        // جهاز على الشبكة من غير برنامج NextStore ← مقفول
        $this->withServerVariables($lan)->get('/login')->assertRedirect('/license/client');
        $this->get('/license/client')->assertOk()->assertSee('لازم يفتح من برنامج NextStore');
        // كاشير تابع ببصمته: طلب تفعيل بيروح للمالك عن طريق الرئيسي
        $h = ['X-NS-Device' => $cashier];
        $this->withHeaders($h)->get('/login')->assertRedirect('/license/client');
        $this->withHeaders($h)->post('/license/client/request', ['name' => 'كاشير 2'])->assertRedirect('/license/client');
        $req = DB::table('hq_requests')->where('fingerprint', $cashier)->first();
        $this->assertSame(['client', $main], [$req->role, $req->parent_fp]);
        $this->withHeaders($h)->postJson('/license/client/check')->assertJsonPath('state', 'pending');

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withSession(['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)])->get('/ns-hq-portal/requests')->assertOk()->assertSee('جهاز تابع')->assertSee('كاشير تابع لفرع: حدائق الأهرام');
        $this->withSession(['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)])->post('/ns-hq-portal/requests/' . $req->id . '/approve', ['plan' => 'yearly', 'tier' => 'local_pos'])->assertSessionHas('ok');
        $this->assertSame('client', DB::table('hq_devices')->where('fingerprint', $cashier)->value('role'));
        $this->get('/ns-hq-portal/merchants')->assertOk()->assertSee('كاشير 2')->assertSee('حساب الموقع');
        $this->withServerVariables($lan)->withHeaders($h)->postJson('/license/client/check')->assertJsonPath('state', 'approved');
        $this->withHeaders($h)->get('/login')->assertOk();
        $this->withHeaders(['X-NS-Device' => str_repeat('e', 64)])->getJson('/api/orders/last')->assertStatus(403)->assertJsonPath('license', 'client'); // جهاز تالت

        // إيقاف الجهاز من اللوحة بيوصله مع نبضة الرئيسي
        DB::table('hq_devices')->where('fingerprint', $cashier)->update(['status' => 'suspended']);
        $this->assertTrue(License::heartbeat());
        $this->withHeaders($h)->get('/login')->assertRedirect('/license/client');
        DB::table('hq_devices')->where('fingerprint', $cashier)->update(['status' => 'active']);
        $this->assertTrue(License::heartbeat());
        $this->withHeaders($h)->get('/login')->assertOk();

        // النقل للاستضافة: السيرفر القديم بيبلّغ كل جهاز بالعنوان الجديد مع النبضة
        config(['license.move_to' => 'https://nextstore.example']);
        $this->assertTrue(License::heartbeat());
        $this->assertSame('https://nextstore.example', file_get_contents(storage_path('app/license.server')));
        config(['license.move_to' => '']);

        // الكاشير اتشغّل رئيسي من غير ما حد يطلب ← ترخيص تابع (يطلب يتربط)، والرئيسي ما يتغيرش
        $this->assertSame('client', License::verify(Hq::codeFor($cashier, 'main'))['role']);
        $this->assertSame($main, DB::table('hq_stores')->find($this->store->id)->fingerprint);
        // تبديل صريح (بباسورد المدير على الجهاز): ياخد ترخيص الفرع والرئيسي القديم يبقى تابع
        $this->assertNotNull(Hq::codeFor($cashier, 'main', true));
        $this->assertSame($cashier, DB::table('hq_stores')->find($this->store->id)->fingerprint);
        $this->assertSame('client', DB::table('hq_devices')->where('fingerprint', $main)->value('role'));
        $this->assertTrue(License::heartbeat()); // الرئيسي القديم لسه شغال رئيسي ← بيتقفل كرئيسي
        $this->assertSame('role', License::state()['reason']);
    }

    /** الإشارة بتتغير بس مع حدث، والفرع بيشوف التغيير مرة واحدة؛ والرفع بالحدث مش بالساعة */
    public function test_beacon_signals_branch_only_on_events_and_sync_runs_on_change(): void
    {
        $l = License::payload();
        $this->assertFalse(\App\Support\Beacon::changed($l), 'مفيش حدث لسه');
        \App\Support\Beacon::bump($this->store->store_uuid);
        $this->assertTrue(\App\Support\Beacon::changed($l));
        $this->assertFalse(\App\Support\Beacon::changed($l), 'نفس الحدث ما يتسحبش مرتين');
        \App\Support\Beacon::bump('another-store-uuid');
        $this->assertFalse(\App\Support\Beacon::changed($l), 'حدث فرع تاني ما يأثرش');

        $at = storage_path('app/cloudsync.at');
        file_put_contents($at, time());
        $this->assertFalse(CloudSync::due(), 'لسه رافع من ثواني');
        file_put_contents($at, time() - 40);
        DB::table('items')->update(['updated_at' => now()->subMinutes(5)]);
        foreach (['sales_invoices', 'sales_returns', 'customers', 'suppliers', 'expenses', 'pos_shifts', 'stock_adjustments', 'safes'] as $t) \Illuminate\Support\Facades\Schema::hasTable($t) && DB::table($t)->update(['updated_at' => now()->subMinutes(5)]);
        $this->assertFalse(CloudSync::due(), 'مفيش تغيير = مفيش رفع');
        DB::table('items')->insert(['uuid' => (string) Str::uuid(), 'name' => 'صنف جديد', 'qty' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertTrue(CloudSync::due(), 'صنف اتعدّل = رفع');
        file_put_contents($at, time() - 700);
        DB::table('items')->update(['updated_at' => now()->subMinutes(20)]);
        $this->assertTrue(CloudSync::due(), 'أمان كل 10 دقايق');
    }

    /** فاتورة ومرتجع من الموبايل: بيتسجلوا في الفرع بكود البرنامج (المخزن/الترقيم/الوردية/رصيد العميل) مرة واحدة، والرقم بيرجع للموبايل */
    public function test_mobile_sale_and_return_are_recorded_in_branch_once(): void
    {
        $sugar = $this->item('سكر', '111', 10, 20); // سعر البيع 30
        DB::table('items')->where('id', $sugar)->update(['sub_units' => json_encode([['name' => 'كرتونة', 'factor' => 4, 'barcode' => '999', 'price' => 110]])]);
        $cust = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'C1', 'name' => 'حسن', 'phone1' => '0101', 'balance' => 0, 'balance_type' => 'debit', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('delivery_zones')->insert(['uuid' => (string) Str::uuid(), 'name' => 'المعادي', 'fee' => 15, 'created_at' => now(), 'updated_at' => now()]);
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 7, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now()->subHour(),
            'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();

        $this->as('ali');
        $store = $this->store->id;
        $data = $this->getJson("/cloud/api/sell/data?store=$store")->assertOk()->json();
        $this->assertSame('سكر', collect($data['items'])->firstWhere('i', $sugar)['n']);
        $this->assertSame('المعادي', $data['zones'][0]['n']);

        $rid = (string) Str::uuid();
        $body = ['store' => $store, 'kind' => 'sale', 'request_id' => $rid, 'print' => true, 'payload' => ['customer' => $cust, 'payment' => 'credit', 'delivery' => true, 'zone' => 'المعادي',
            'fee' => 15, 'address' => 'شارع 9', 'lines' => [['item' => $sugar, 'qty' => 2, 'name' => 'سكر'], ['item' => $sugar, 'barcode' => '999', 'qty' => 1, 'name' => 'كرتونة سكر'],
            ['external' => true, 'name' => 'كيس', 'price' => 5, 'qty' => 1]]]];
        $o = $this->postJson('/cloud/api/orders', $body)->assertOk()->json();
        $this->assertSame('pending', $o['status']);
        $this->postJson('/cloud/api/orders', $body)->assertOk()->assertJson(['id' => $o['id']]); // ضغطة مكررة = نفس الطلب
        $this->assertSame(1, DB::table('cloud_orders')->count());

        CloudSync::push(); // الفرع: الإشارة اتغيرت ← سحب وتسجيل ← الرد
        CloudSync::push();
        $done = $this->getJson("/cloud/api/orders/{$o['id']}")->assertOk()->json();
        $this->assertSame('done', $done['status'], json_encode($done));
        $inv = DB::table('sales_invoices')->where('order_no', $done['result']['number'])->first();
        $this->assertSame($shift, (int) $inv->shift_id, 'على الوردية المفتوحة');
        $this->assertEquals(30 * 2 + 110 + 5 + 15, (float) $inv->net_value, 'أسعار الفرع + الكرتونة + خوارج + التوصيل');
        $this->assertSame('توصيل', $inv->order_type);
        $this->assertEquals(10 - 2 - 4, (float) DB::table('items')->where('id', $sugar)->value('qty'), 'المخزن بالقطعة والكرتونة × 4');
        $this->assertEquals((float) $inv->net_value, (float) DB::table('customers')->where('id', $cust)->value('balance'), 'آجل على العميل');
        $this->assertSame('pending', DB::table('remote_orders')->where('remote_id', $o['id'])->value('print_state'), 'مستني الطباعة على الرئيسي');

        // الطباعة على الجهاز الرئيسي: الحجز مرة واحدة بس، وبيانات الرسيت بنفس قالب البرنامج
        $pos = ['pos_user' => ['id' => 1, 'full_name' => 'كاشير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $shift]];
        $this->withSession($pos)->getJson('/api/security/pending')->assertJson(['print' => 1]);
        $jobs = $this->withSession($pos)->postJson('/api/pos/print-jobs/claim')->assertOk()->json('jobs');
        $this->assertCount(1, $jobs);
        $this->assertSame($inv->order_no, $jobs[0]['prints'][0][0]['number']);
        $this->assertSame('99' . str_pad($inv->order_no, 8, '0', STR_PAD_LEFT), $jobs[0]['prints'][0][0]['dispatchCode'], 'كود الطيار للتوصيل');
        $this->assertCount(0, $this->withSession($pos)->postJson('/api/pos/print-jobs/claim')->json('jobs'), 'نافذة تانية ما تطبعش نفس الفاتورة');
        $this->withSession($pos)->postJson("/api/pos/print-jobs/{$jobs[0]['id']}/done")->assertOk();
        $this->withSession($pos)->getJson('/api/security/pending')->assertJson(['print' => 0]);
        $this->withSession($pos)->withServerVariables(['REMOTE_ADDR' => '192.168.0.50'])->postJson('/api/pos/print-jobs/claim')->assertForbidden(); // جهاز تابع ما يطبعش

        CloudSync::push(); // نفس الطلب ما يتسجلش تاني
        $this->assertSame(1, DB::table('sales_invoices')->count());

        // مرتجع قطعة واحدة على نفس الفاتورة
        CloudSync::push();
        $lines = $this->getJson("/cloud/api/sell/invoice?store=$store&no={$inv->order_no}")->assertOk()->json('lines');
        $line = collect($lines)->first(fn ($l) => $l['name'] === 'سكر');
        $r = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'return', 'request_id' => (string) Str::uuid(), 'print' => true, 'payload' => ['invoice' => $inv->order_no, 'lines' => [['line' => $line['id'], 'qty' => 1]]]])->json();
        CloudSync::quick(); // الإشارة اتغيرت ← سحب سريع بيسجل ويرد في نفس اللحظة
        $ret = $this->getJson("/cloud/api/orders/{$r['id']}")->json();
        $this->assertSame('done', $ret['status'], json_encode($ret));
        $this->assertEquals(5, (float) DB::table('items')->where('id', $sugar)->value('qty'), 'المرتجع رجّع قطعة');
        // "تسجيل وطباعة": إيصال المرتجع الأول وبعده الفاتورة بعد المرتجع
        $jobs = $this->withSession($pos)->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->postJson('/api/pos/print-jobs/claim')->assertOk()->json('jobs');
        $this->assertSame(['إيصال مرتجع', 'الفاتورة بعد المرتجع'], array_map(fn ($p) => $p[1]['titleText'], $jobs[0]['prints']));
        $this->assertSame([1.0, 'الإجمالي بعد المرتجع'], [(float) $jobs[0]['prints'][0][0]['items'][0]['quantity'], $jobs[0]['prints'][1][0]['totalLabel']]);

        // من غير صلاحية البيع ممنوع، وخصم من غير صلاحية الخصم ممنوع
        DB::table('cloud_users')->insert(['merchant_id' => DB::table('cloud_users')->value('merchant_id'), 'name' => 'مندوب', 'username' => 'rep', 'password' => bcrypt('secret1'), 'role' => 'user',
            'permissions' => json_encode(['sell']), 'created_at' => now(), 'updated_at' => now()]);
        $this->as('rep')->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['discount' => 5, 'lines' => [['item' => $sugar, 'qty' => 1]]]])->assertForbidden();
    }

    /** عمليات الموقع: المدير ← الفرع على طول، المستخدم ← موافقة المالك؛ باسم اللي عملها "(من الموقع)" وخارج درج الكاشير */
    public function test_site_operations_need_owner_approval_for_users_and_stay_out_of_the_drawer(): void
    {
        $cust = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'C9', 'name' => 'سعيد', 'phone1' => '0109', 'balance' => 500, 'balance_type' => 'debit',
            'opening_balance' => 500, 'created_at' => now(), 'updated_at' => now()]);
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 3, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now()->subHour(),
            'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        $drawer = fn () => \App\Support\Drawer::expected(DB::table('pos_shifts')->find($shift));
        $before = $drawer();
        $store = $this->store->id;

        // المالك: تحصيل 100 ← يتسجل في الفرع على طول باسمه (من الموقع) وخارج الدرج
        $this->as('ali')->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'receipt', 'party_kind' => 'customer', 'party_id' => $cust, 'amount' => 100])->assertJson(['status' => 'pending']);
        CloudSync::push();
        $this->assertEquals(400, (float) DB::table('customers')->where('id', $cust)->value('balance'), 'التحصيل نزل على حساب العميل من غير اعتماد في الفرع');
        $tx = DB::table('customer_transactions')->latest('id')->first();
        $this->assertSame(DB::table('pos_users')->where('role', 'system_admin')->value('full_name'), $tx->user_name, 'المالك من غير ربط ← باسم مدير الفرع');
        $this->assertStringContainsString('من الموقع: علي', $tx->note);
        $this->assertSame('الموقع', $tx->payment_method);
        $this->assertEquals($before, $drawer(), 'الفلوس مع المحصّل مش في درج الكاشير');
        $this->assertSame('approved', DB::table('remote_vouchers')->value('status'));

        // مستخدم عادي (محصّل): بيستنى موافقة المالك، ولا بيوصل للفرع قبلها
        DB::table('cloud_users')->insert(['merchant_id' => DB::table('cloud_users')->value('merchant_id'), 'name' => 'محمود', 'username' => 'mahmoud', 'password' => bcrypt('secret1'),
            'role' => 'user', 'permissions' => json_encode(['collect', 'expense']), 'created_at' => now(), 'updated_at' => now()]);
        $this->as('mahmoud')->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'receipt', 'party_kind' => 'customer', 'party_id' => $cust, 'amount' => 50])->assertJson(['status' => 'review']);
        $this->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'expense', 'item' => 'بنزين', 'amount' => 30])->assertJson(['status' => 'review']);
        $this->getJson('/cloud/api/approvals')->assertForbidden();
        CloudSync::push();
        $this->assertEquals(400, (float) DB::table('customers')->where('id', $cust)->value('balance'), 'قبل الموافقة ما يتسجلش');

        $rows = $this->as('ali')->getJson('/cloud/api/approvals')->assertOk()->json('rows');
        $this->assertCount(2, $rows);
        $col = collect($rows)->firstWhere('kind', 'receipt'); $exp = collect($rows)->firstWhere('kind', 'expense');
        $this->postJson('/cloud/api/approvals', ['t' => 'voucher', 'id' => $col['id'], 'do' => 'approve'])->assertOk();
        $this->postJson('/cloud/api/approvals', ['t' => 'voucher', 'id' => $col['id'], 'do' => 'approve'])->assertStatus(422); // مرة واحدة
        $this->postJson('/cloud/api/approvals', ['t' => 'voucher', 'id' => $exp['id'], 'do' => 'approve'])->assertOk();
        CloudSync::push();
        $this->assertEquals(350, (float) DB::table('customers')->where('id', $cust)->value('balance'));
        $tx = DB::table('customer_transactions')->latest('id')->first();
        $this->assertSame('الموقع', $tx->user_name);
        $this->assertStringContainsString('من الموقع: محمود', $tx->note);
        $this->assertStringContainsString('موافقة علي', $tx->note);
        $e = DB::table('expenses')->latest('id')->first();
        $this->assertSame(['بنزين', 'الموقع', 'الموقع'], [$e->item_name, $e->source, $e->created_by]);
        $this->assertEquals($before, $drawer(), 'المصروف من الموقع مش من الدرج');

        // الرفض بسبب: ما يتسجلش أبداً
        $this->as('mahmoud')->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'receipt', 'party_kind' => 'customer', 'party_id' => $cust, 'amount' => 70]);
        $id = DB::table('cloud_vouchers')->where('status', 'review')->value('id');
        $this->as('ali')->postJson('/cloud/api/approvals', ['t' => 'voucher', 'id' => $id, 'do' => 'reject', 'reason' => 'المبلغ غلط'])->assertOk();
        CloudSync::push();
        $this->assertEquals(350, (float) DB::table('customers')->where('id', $cust)->value('balance'));
        $this->assertSame(['rejected', 'المبلغ غلط'], [DB::table('cloud_vouchers')->find($id)->status, DB::table('cloud_vouchers')->find($id)->reject_reason]);

        // الطلبات من مستخدم عادي: البيع (نقدي أو آجل) على طول، والمرتجع محتاج موافقة
        DB::table('cloud_users')->where('username', 'mahmoud')->update(['permissions' => json_encode(['sell'])]);
        $item = $this->item('شاي', '222', 10);
        $this->as('mahmoud');
        $cash = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['lines' => [['item' => $item, 'qty' => 1]]]])->json();
        $credit = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['customer' => $cust, 'payment' => 'credit', 'lines' => [['item' => $item, 'qty' => 1]]]])->json();
        $ret = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'return', 'request_id' => (string) Str::uuid(), 'payload' => ['invoice' => '1', 'lines' => [['line' => 1, 'qty' => 1]]]])->json();
        $this->assertSame(['pending', 'pending', 'review'], [$cash['status'], $credit['status'], $ret['status']]);
        DB::table('cloud_orders')->where('id', $ret['id'])->delete();

        // الطلب بيتنضف: حقول زيادة بتتشال، ورسوم التوصيل من مناطق الفرع مش من التليفون
        DB::table('cloud_zones')->insert(['store_uuid' => DB::table('hq_stores')->find($store)->store_uuid, 'local_id' => 999, 'name' => 'المعادي', 'fee' => 15, 'created_at' => now(), 'updated_at' => now()]);
        $o = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['delivery' => true, 'zone' => 'المعادي', 'fee' => 1,
            'evil' => '<script>', 'lines' => [['item' => $item, 'qty' => 1, 'hack' => ['x' => 1]]]]])->assertOk()->json();
        $pl = json_decode(DB::table('cloud_orders')->find($o['id'])->payload, true);
        $this->assertSame([15.0, false, false], [(float) $pl['fee'], isset($pl['evil']), isset($pl['lines'][0]['hack'])]);
        $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['lines' => [['item' => $item, 'qty' => -5]]]])->assertStatus(422);

        // الفرع: الفاتورة باسم "الموقع" واللي عملها في الملاحظة، وبتظهر في سجل عمليات الموقع
        CloudSync::push();
        $inv = DB::table('sales_invoices')->where('created_by', 'الموقع')->first();
        $this->assertNotNull($inv, 'فاتورة الموقع باسم المستخدم "الموقع"');
        $this->assertStringContainsString('من الموقع: محمود', (string) $inv->notes);
        $this->assertTrue(DB::table('remote_orders')->where('created_by', 'محمود')->exists());

        // سجل الموقع: المدير يشوف عمليات الكل باسم اللي عملها ومين وافق، والمستخدم يشوف بتاعه بس؛ أرشيف المبيعات: الربح للمدير بس
        $log = collect($this->as('ali')->getJson('/cloud/api/activity')->assertOk()->json('rows'));
        $this->assertTrue($log->contains(fn ($r) => $r['op'] === 'تحصيل من' && $r['by'] === 'محمود' && $r['ok_by'] === 'علي' && $r['state'] === 'done'));
        $this->assertTrue($log->contains(fn ($r) => $r['op'] === 'فاتورة بيع' && $r['by'] === 'محمود' && $r['state'] === 'done' && $r['amount'] > 0));
        $this->assertTrue($log->contains(fn ($r) => $r['state'] === 'rejected' && $r['reason'] === 'المبلغ غلط'));
        $this->assertSame(['محمود'], collect($this->as('mahmoud')->getJson('/cloud/api/activity')->json('rows'))->pluck('by')->unique()->values()->all());
        $su = DB::table('hq_stores')->find($store)->store_uuid; $inv = '2026-03-05';
        DB::table('cloud_invoices')->insert(['store_uuid' => $su, 'local_id' => 7001, 'order_no' => '501', 'invoice_date' => $inv, 'net_value' => 100, 'profit_total' => 30, 'created_by' => 'الموقع', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_invoice_items')->insert(['store_uuid' => $su, 'local_id' => 1, 'invoice_local_id' => 7001, 'name' => 'شاي', 'qty' => 2, 'price' => 50, 'total' => 100, 'cost' => 35, 'created_at' => now(), 'updated_at' => now()]);
        $boss = $this->as('ali')->getJson('/cloud/api/invoices?day=' . $inv)->assertOk()->json();
        $this->assertTrue($boss['boss'] && $boss['count'] > 0 && $boss['profit'] !== null);
        $this->assertArrayHasKey('profit', $this->getJson('/cloud/api/invoices/' . $boss['rows'][0]['id'])->assertOk()->json('lines.0'));
        $emp = $this->as('mahmoud')->getJson('/cloud/api/invoices?day=' . $inv)->assertOk()->json();
        $this->assertSame([false, null, null], [$emp['boss'], $emp['profit'], $emp['rows'][0]['profit']]);
        $this->assertArrayNotHasKey('profit', $this->getJson('/cloud/api/invoices/' . $boss['rows'][0]['id'])->assertOk()->json('lines.0'));

        // سجل عمليات الموقع في الفرع (بالتاريخ) + صفحة العروض صفحة كاملة بزرار خروج
        $pos = $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $shift]]);
        $pos->get('/admin/remote-vouchers')->assertOk()->assertSee('عمليات الموقع')->assertSee('محمود')->assertSee('فاتورة بيع')->assertSee('بنزين');
        $pos->get('/admin/remote-vouchers?from=2020-01-01')->assertOk()->assertSee('مفيش عمليات من الموقع');
        $pos->get('/sales/offers')->assertOk()->assertSee('btn-exit-offers', false);
    }

    /** مستخدم الموقع مربوط بكاشير: فاتورته وتحصيله من التليفون باسم الكاشير وفي درجه، وعنوان العميل ومنطقته بيوصلوا للموبايل */
    public function test_site_user_linked_to_cashier_records_under_his_name_and_drawer(): void
    {
        $sugar = $this->item('سكر', '111', 10, 20);
        $omar = DB::table('pos_users')->insertGetId(['uuid' => (string) Str::uuid(), 'username' => 'omar', 'full_name' => 'عمر', 'password' => bcrypt('x'), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $cust = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'C1', 'name' => 'حسن', 'phone1' => '0101', 'addr1' => 'شارع 9', 'primary_zone_name' => 'المعادي',
            'balance' => 100, 'balance_type' => 'debit', 'opening_balance' => 100, 'created_at' => now(), 'updated_at' => now()]);
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 4, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now()->subHour(),
            'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        $store = $this->store->id;
        $drawer = fn () => \App\Support\Drawer::expected(DB::table('pos_shifts')->find($shift));

        // المالك بيربط "محمود" بكاشير الفرع "عمر" (والكاشيرات اترفعوا من الفرع)
        DB::table('cloud_users')->insert(['merchant_id' => DB::table('cloud_users')->value('merchant_id'), 'name' => 'محمود', 'username' => 'mahmoud', 'password' => bcrypt('secret1'), 'role' => 'user',
            'permissions' => json_encode(['sell']), 'created_at' => now(), 'updated_at' => now()]);
        $this->as('ali');
        $list = $this->getJson('/cloud/api/users')->assertOk()->json();
        $this->assertContains('عمر', collect($list['cashiers'][$store])->pluck('name')->all());
        $m = collect($list['rows'])->firstWhere('username', 'mahmoud');
        $this->postJson('/cloud/api/users/' . $m['id'], ['name' => $m['name'], 'username' => 'mahmoud', 'perms' => ['sell', 'collect'], 'links' => [$store => $omar, 999 => 5]])->assertOk();
        $this->assertSame([$store => $omar], json_decode(DB::table('cloud_users')->find($m['id'])->cashiers, true), 'فرع مش بتاعه بيتشال');

        $this->as('mahmoud');
        $c = collect($this->getJson("/cloud/api/sell/data?store=$store")->json('customers'))->firstWhere('i', $cust);
        $this->assertSame(['شارع 9', 'المعادي'], [$c['ad'], $c['z']], 'عنوان العميل ومنطقته');
        $before = $drawer();
        $o = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['customer' => $cust, 'cashier' => 1, 'lines' => [['item' => $sugar, 'qty' => 2]]]])->json();
        $this->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'receipt', 'party_kind' => 'customer', 'party_id' => $cust, 'amount' => 40])->assertOk();
        DB::table('cloud_vouchers')->update(['status' => 'pending', 'auto' => true]); // موافقة المدير
        CloudSync::quick();

        $inv = DB::table('sales_invoices')->latest('id')->first();
        $this->assertSame(['عمر', 'شارع 9'], [$inv->created_by, $inv->customer_address], 'باسم الكاشير المربوط (مش اللي التليفون بعته) وعنوان العميل في الاستلام');
        $this->assertStringContainsString('من الموقع: محمود', (string) $inv->notes);
        $tx = DB::table('customer_transactions')->latest('id')->first();
        $this->assertSame(['عمر', 'cash'], [$tx->user_name, $tx->payment_method]);
        $this->assertEquals($before + 60 + 40, $drawer(), 'الفاتورة والتحصيل في درج عمر');
        $this->assertSame('done', $this->getJson("/cloud/api/orders/{$o['id']}")->json('status'));
    }

    /** الجرد بالموبايل ← "لم يُعدّ": صفر لكل صنف أو صفّر الكل (مدير الجرد بس)، والمفتوح عند حد تاني ما يتلمسش */
    public function test_count_zero_rest_marks_uncounted_items_zero(): void
    {
        $a = $this->item('سكر', '111', 10); $b = $this->item('رز', '222', 5); $c = $this->item('ملح', '333', 4);
        CloudSync::push();
        $this->as('ali')->postJson('/cloud/api/users', ['name' => 'محمد', 'username' => 'moh', 'password' => '123456', 'perms' => ['counts']])->assertOk();
        $id = $this->postJson('/cloud/api/counts', ['store' => $this->store->id, 'name' => 'جرد'])->assertOk()->json('id');
        $this->postJson("/cloud/api/counts/$id/save", ['item' => $a, 'counted' => 10])->assertOk();
        $this->as('moh', '123456')->postJson("/cloud/api/counts/$id/lock", ['item' => $b])->assertOk(); // محمد فاتح الرز
        $this->postJson("/cloud/api/counts/$id/zero-rest")->assertForbidden(); // العامل ما يصفّرش الكل
        $r = $this->as('ali')->postJson("/cloud/api/counts/$id/zero-rest")->assertOk()->json();
        $this->assertSame(1, $r['count'], 'الملح بس (الرز مفتوح عند محمد والسكر اتعدّ)');
        $line = fn ($i) => DB::table('cloud_count_lines')->where('count_id', $id)->where('item_local_id', $i)->first();
        $this->assertEquals([10, null, 0], [(float) $line($a)->counted, $line($b)->counted, (float) $line($c)->counted]);
        $this->postJson("/cloud/api/counts/$id/zero-rest")->assertOk()->assertJsonPath('count', 0); // مرة تانية ما تغيّرش حاجة
    }

    /** الرئيسي من غير نت: التابع بيطلب ويستلم ترخيصه من السيرفر بنفسه (ns:client-license) ويسلّمه للرئيسي اللي بيتحقق من التوقيع والبصمة والتبعية */
    public function test_cashier_fetches_its_own_license_when_main_is_offline(): void
    {
        $main = License::fingerprint();
        $cashier = str_repeat('f', 64);
        $run = function (array $p) { $o = new \Symfony\Component\Console\Output\BufferedOutput; \Illuminate\Support\Facades\Artisan::call('ns:client-license', $p, $o); return json_decode(trim($o->fetch()), true); };
        $this->assertTrue($run(['action' => 'request', '--fp' => $cashier, '--parent' => $main, '--name' => 'كاشير 3', '--store' => 'محل'])['ok']);
        $this->assertSame(['client', $main], [DB::table('hq_requests')->where('fingerprint', $cashier)->value('role'), DB::table('hq_requests')->where('fingerprint', $cashier)->value('parent_fp')]);
        $req = DB::table('hq_requests')->where('fingerprint', $cashier)->value('id');
        $this->withSession(['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)])->post('/ns-hq-portal/requests/' . $req . '/approve', ['plan' => 'yearly', 'tier' => 'local_pos'])->assertSessionHas('ok');
        $out = $run(['action' => 'claim', '--fp' => $cashier]);
        $this->assertSame('approved', $out['state']);

        $h = ['X-NS-Device' => $cashier];
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20']);
        $this->withHeaders($h)->get('/login')->assertRedirect('/license/client');
        $this->withHeaders(['X-NS-Device' => str_repeat('e', 64)])->postJson('/license/client/install', ['code' => $out['code']])->assertStatus(422); // ترخيص جهاز تاني
        $this->withHeaders($h)->postJson('/license/client/install', ['code' => 'مزوّر'])->assertStatus(422);
        $this->withHeaders($h)->postJson('/license/client/install', ['code' => $out['code']])->assertOk()->assertJsonPath('ok', true);
        $this->withHeaders($h)->get('/login')->assertOk();
        $this->withHeaders($h)->get('/license/client')->assertRedirect('/login');
    }

    /** حذف تاجر من لوحة المالك: بتأكيد الاسم، وبيشيل فروعه وأجهزته وطلباته وداتا الموقع وحساباته، والجهاز بعدها السيرفر مش عارفه */
    public function test_owner_deletes_merchant_with_everything(): void
    {
        $this->item('سكر', '111', 5);
        CloudSync::push();
        DB::table('hq_requests')->insert(['store_name' => 'x', 'owner' => 'y', 'phone' => '1', 'fingerprint' => License::fingerprint(), 'role' => 'main', 'status' => 'approved', 'plan_key' => 'monthly', 'created_at' => now(), 'updated_at' => now()]);
        $mid = $this->store->merchant_id; $uuid = $this->store->store_uuid;
        $this->assertTrue(DB::table('cloud_items')->where('store_uuid', $uuid)->exists());
        $hq = $this->withSession(['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)]);
        $hq->get('/ns-hq-portal/merchants')->assertOk()->assertSee('حذف التاجر نهائياً');
        $hq->post("/ns-hq-portal/merchants/$mid/delete", ['confirm' => 'غلط'])->assertSessionHas('err');
        $this->assertTrue(DB::table('hq_merchants')->where('id', $mid)->exists());
        $hq->post("/ns-hq-portal/merchants/$mid/delete", ['confirm' => 'علي'])->assertSessionHas('ok');
        $this->assertSame([0, 0, 0, 0, 0], [DB::table('hq_merchants')->count(), DB::table('hq_stores')->count(), DB::table('cloud_items')->where('store_uuid', $uuid)->count(),
            DB::table('cloud_users')->where('merchant_id', $mid)->count(), DB::table('hq_requests')->where('fingerprint', License::fingerprint())->count()]);
        // نبضة الجهاز بعد الحذف ← رد موقّع "revoked" ← الترخيص المحلي بيتشال والجهاز بيرجع لصفحة التفعيل
        @mkdir(storage_path('app/devices'), 0777, true); file_put_contents(storage_path('app/devices/' . str_repeat('d', 64) . '.lic'), 'x');
        $this->assertFalse(License::heartbeat());
        $this->assertNull(License::payload());
        $this->assertSame([], glob(storage_path('app/devices/*')));
        $this->assertSame('none', License::state()['reason']);
    }

    /** فاتورة شراء من الموبايل: بتتسجل في الفرع مرة واحدة (مخزن + متوسط تكلفة + حساب المورد) والدفع خارج الدرج */
    public function test_mobile_purchase_is_recorded_in_branch_once_and_charged_to_supplier(): void
    {
        $sugar = $this->item("سكر", "111", 10, 20);
        $sup = DB::table("suppliers")->insertGetId(["uuid" => (string) Str::uuid(), "code" => "S1", "company" => "النوبي", "contact" => "النوبي", "phone" => "0100", "balance" => 0, "balance_type" => "credit", "created_at" => now(), "updated_at" => now()]);
        DB::table("pos_shifts")->insert(["uuid" => (string) Str::uuid(), "shift_no" => 3, "status" => "open", "shift_date" => now()->toDateString(), "started_at" => now()->subHour(), "started_time_label" => "-", "started_by_name" => "مدير", "created_at" => now(), "updated_at" => now()]);
        CloudSync::push();
        $this->as("ali");
        $store = $this->store->id;
        $d = $this->getJson("/cloud/api/sell/data?store=$store")->assertOk()->json();
        $this->assertSame("النوبي", collect($d["suppliers"])->firstWhere("i", $sup)["n"]);
        $this->assertEquals(20, collect($d["items"])->firstWhere("i", $sugar)["c"]);
        $body = ["store" => $store, "kind" => "purchase", "request_id" => (string) Str::uuid(), "payload" => ["supplier" => $sup, "payment" => "credit", "paid" => 100, "discount" => 0, "paper" => "55",
            "lines" => [["item" => $sugar, "qty" => 10, "cost" => 30, "sell" => 45, "name" => "سكر"]]]];
        $o = $this->postJson("/cloud/api/orders", $body)->assertOk()->json();
        $this->postJson("/cloud/api/orders", $body)->assertOk()->assertJson(["id" => $o["id"]]);
        CloudSync::push(); CloudSync::push();
        $done = $this->getJson("/cloud/api/orders/{$o["id"]}")->assertOk()->json();
        $this->assertSame("done", $done["status"], json_encode($done));
        $this->assertEquals(300, $done["result"]["total"]);
        $this->assertEquals(20, (float) DB::table("items")->where("id", $sugar)->value("qty"), "المخزن زاد");
        $this->assertEquals(25, (float) DB::table("items")->where("id", $sugar)->value("avg_cost"), "متوسط مرجّح (10×20+10×30)/20");
        $this->assertEquals(45, (float) DB::table("items")->where("id", $sugar)->value("retail_price"));
        $this->assertEquals(200, (float) DB::table("suppliers")->where("id", $sup)->value("balance"), "الباقي على المورد (علينا)");
        $this->assertSame(1, DB::table("purchase_invoices")->count());
        $this->assertSame("drawer", DB::table("purchase_invoices")->value("source"));
        CloudSync::push();
        $this->assertSame(1, DB::table("purchase_invoices")->count(), "نفس الطلب مرة واحدة");
    }

    /** الحد الأدنى من الموبايل: حالة البطارية، وحفظ كذا صنف مرة واحدة بيوصل الفرع ويرجع بالمزامنة */
    public function test_mobile_min_stock_battery_and_bulk_save_reach_branch(): void
    {
        $a = $this->item('سكر', '111', 3, 20); $b = $this->item('رز', '222', 50, 20); $c = $this->item('زيت', '333', 0, 20);
        DB::table('items')->where('id', $a)->update(['min_stock' => 5]);
        CloudSync::push();
        $this->as('ali');
        $store = $this->store->id;
        $d = $this->getJson("/cloud/api/minstock?store=$store")->assertOk()->json();
        $st = collect($d['rows'])->pluck('s', 'i');
        $this->assertSame('low', $st[$a], 'تحت الحد = أصفر'); $this->assertSame('ok', $st[$b]); $this->assertSame('out', $st[$c], 'خلص = أحمر');
        $this->assertSame(['total' => 3, 'out' => 1, 'low' => 1, 'nomin' => 2], $d['count']);
        $this->assertSame($c, $d['rows'][0]['i'], 'الأخطر الأول');
        $this->assertCount(2, $this->getJson("/cloud/api/minstock?store=$store&f=nomin")->json('rows'));

        $this->postJson('/cloud/api/minstock', ['store' => $store, 'items' => [['i' => $b, 'm' => 60], ['i' => $c, 'm' => 4]]])->assertOk()->assertJson(['saved' => 2]);
        $this->assertSame('low', collect($this->getJson("/cloud/api/minstock?store=$store")->json('rows'))->pluck('s', 'i')[$b], 'اتحدّث هنا فوراً: 50 تحت 60');
        CloudSync::push(); CloudSync::push();
        $this->assertEquals(60, (float) DB::table('items')->where('id', $b)->value('min_stock'), 'وصل الفرع');
        $this->assertEquals(4, (float) DB::table('items')->where('id', $c)->value('min_stock'));
        $this->assertSame('done', DB::table('cloud_orders')->where('kind', 'minstock')->value('status'));
        $this->assertCount(0, collect($this->getJson("/cloud/api/activity?store=$store")->json('rows') ?? [])->where('op', 'فاتورة بيع'), 'مش بيظهر في سجل العمليات كفاتورة');
    }

    /** أي صنف/عميل ناقص في السحابة (لأي سبب) بيتصلّح لوحده: العدد بيتراجع كل مزامنة ولو اختلف الجدول يترفع كله */
    public function test_sync_self_heals_when_cloud_is_missing_rows(): void
    {
        $ids = [$this->item('سكر', '111', 3), $this->item('رز', '222', 5), $this->item('زيت', '333', 1)];
        $cust = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'C9', 'name' => 'حسن', 'phone1' => '0101', 'balance' => 0, 'balance_type' => 'debit', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        $uuid = $this->store->store_uuid;
        $this->assertSame(3, DB::table('cloud_items')->where('store_uuid', $uuid)->count());
        DB::table('cloud_items')->where('store_uuid', $uuid)->where('local_id', $ids[1])->delete();
        DB::table('cloud_parties')->where('store_uuid', $uuid)->where('local_id', $cust)->delete();
        CloudSync::push(); // اكتشف إن العدد ناقص
        CloudSync::push(); // رفع الجدول كله
        $this->assertSame(3, DB::table('cloud_items')->where('store_uuid', $uuid)->count(), 'الصنف الناقص رجع');
        $this->assertSame(1, DB::table('cloud_parties')->where('store_uuid', $uuid)->where('kind', 'customer')->count(), 'العميل الناقص رجع');
    }

    /** تسوية رصيد/حذف صنف من الموبايل: بالفرق عن اللي شافه (البيع في الأثناء ما بيضيعش)، ومحضر JRD، والحذف بشرط الرصيد صفر */
    public function test_mobile_item_adjust_and_delete_are_safe_against_concurrent_movements(): void
    {
        $neg = $this->item('سكر', '111', -3, 20); $ok = $this->item('رز', '222', 5, 20);
        CloudSync::push();
        $this->as('ali');
        $store = $this->store->id;
        $call = fn (array $b) => $this->postJson('/cloud/api/item-adjust', $b + ['store' => $store, 'request_id' => (string) Str::uuid()]);

        $call(['item' => $ok, 'action' => 'delete'])->assertStatus(422); // الرصيد مش صفر
        // المالك شاف -3 وعايز يصفّره، وبعدها اتباعت 2 من الصنف قبل ما الفرع يطبّق
        $o = $call(['item' => $neg, 'action' => 'set', 'qty' => 0, 'seen' => -3])->assertOk()->json();
        \App\Support\Stock::move(\App\Models\Item::find($neg), -2, 'بيع', 'X', 'عميل');
        CloudSync::push(); CloudSync::push();
        $done = $this->getJson("/cloud/api/orders/{$o['id']}")->assertOk()->json();
        $this->assertSame('done', $done['status'], json_encode($done));
        $this->assertEquals(-2, (float) DB::table('items')->where('id', $neg)->value('qty'), 'الفرق +3 اتطبق على الرصيد الحالي (-5): البيع ما ضاعش');
        $this->assertSame(1, DB::table('stock_adjustments')->count(), 'محضر تسوية');
        $this->assertEquals(60, (float) DB::table('stock_adjustments')->value('surplus_cost'), 'زيادة 3 × تكلفة 20');
        $this->assertSame(1, DB::table('security_alerts')->where('type', 'stock_adjust_site')->count());

        // صفر ← حذف ناعم، والصنف الغلط/الرقم القديم ما يوقعش
        $o2 = $call(['item' => $ok, 'action' => 'set', 'qty' => 0, 'seen' => 5])->assertOk()->json();
        CloudSync::push(); CloudSync::push();
        $this->assertSame('done', $this->getJson("/cloud/api/orders/{$o2['id']}")->json('status'));
        $this->assertEquals(0, (float) DB::table('items')->where('id', $ok)->value('qty'));
        CloudSync::push();
        $del = $call(['item' => $ok, 'action' => 'delete'])->assertOk()->json();
        CloudSync::push(); CloudSync::push();
        $this->assertSame('done', $this->getJson("/cloud/api/orders/{$del['id']}")->json('status'));
        $this->assertNotNull(DB::table('items')->where('id', $ok)->value('deleted_at'), 'حذف ناعم');
        $call(['item' => $neg, 'action' => 'set', 'qty' => -1])->assertStatus(422); // مفيش رصيد بالسالب

        // مستخدم عادي بصلاحية بس من غير اعتماد ما يعدّلش
        DB::table('cloud_users')->where('username', 'ali')->update(['role' => 'user', 'permissions' => json_encode(['adjust'])]);
        $this->as('ali');
        $call(['item' => $neg, 'action' => 'set', 'qty' => 0, 'seen' => -2])->assertForbidden();
    }

    /** إدارة الفرع من الموبايل: صنف جديد/تعديل، خزنة جديدة وحركاتها، وقفل الوردية — كل عملية مرة واحدة، والكاشير اللي ورديته اتقفلت بيطلع */
    public function test_site_manages_branch_items_safes_and_closes_shift_once(): void
    {
        $rice = $this->item('رز', '222', 5, 20);
        $safe = DB::table('safes')->insertGetId(['uuid' => Str::uuid(), 'code' => '009', 'name' => 'خزنة المحل', 'type' => 'خزينة', 'balance' => 100, 'status' => 'مفعل', 'created_at' => now(), 'updated_at' => now()]);
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => Str::uuid(), 'shift_no' => 7, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now(), 'started_time_label' => '-', 'started_by_name' => 'كاشير', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push(); DB::table('hq_stores')->update(['app_version' => '1.0.35']); // الميزة محتاجة 1.0.35
        $this->as('ali');
        $store = $this->store->id;
        $op = function (array $b) use ($store) {
            $o = $this->postJson('/cloud/api/branch-op', $b + ['store' => $store, 'request_id' => (string) Str::uuid()])->assertOk()->json();
            CloudSync::push(); CloudSync::push();
            return $this->getJson("/cloud/api/orders/{$o['id']}")->assertOk()->json();
        };

        $this->postJson('/cloud/api/branch-op', ['kind' => 'item', 'store' => $store, 'name' => 'تاني', 'barcode' => '222', 'unit' => 'قطعة', 'price' => 5, 'request_id' => (string) Str::uuid()])->assertStatus(422); // باركود متسجل
        $r = $op(['kind' => 'item', 'name' => 'سكر', 'barcode' => '333', 'unit' => 'كيلو', 'price' => 30, 'cost' => 25, 'min' => 4]);
        $this->assertSame('done', $r['status'], json_encode($r));
        $sugar = DB::table('items')->where('barcode', '333')->first();
        $this->assertSame(['سكر', 'كيلو', 30.0, 25.0, 0.0], [$sugar->name, $sugar->unit, (float) $sugar->retail_price, (float) $sugar->last_buy_price, (float) $sugar->qty]);
        $r = $op(['kind' => 'item', 'item' => $rice, 'name' => 'رز مصري', 'barcode' => '222', 'unit' => 'قطعة', 'price' => 40]);
        $this->assertSame('done', $r['status'], json_encode($r));
        $this->assertSame(['رز مصري', 40.0, 5.0], [DB::table('items')->where('id', $rice)->value('name'), (float) DB::table('items')->where('id', $rice)->value('retail_price'), (float) DB::table('items')->where('id', $rice)->value('qty')]);

        $this->assertSame('done', $op(['kind' => 'safe', 'action' => 'add', 'name' => 'بنك مصر', 'type' => 'بنك'])['status']);
        $bank = DB::table('safes')->where('name', 'بنك مصر')->value('id');
        $this->assertSame('failed', $op(['kind' => 'safe', 'action' => 'tx', 'type' => 'withdraw', 'safe' => $safe, 'amount' => 500])['status'], 'الرصيد مش كفاية');
        $this->assertSame('done', $op(['kind' => 'safe', 'action' => 'tx', 'type' => 'transfer', 'safe' => $safe, 'to' => $bank, 'amount' => 60, 'note' => 'إيداع البنك'])['status']);
        $this->assertSame([40.0, 60.0], [(float) DB::table('safes')->where('id', $safe)->value('balance'), (float) DB::table('safes')->where('id', $bank)->value('balance')]);
        $this->assertSame(2, collect($this->getJson('/cloud/api/safes?store=' . $store)->assertOk()->json('safes'))->whereIn('name', ['خزنة المحل', 'بنك مصر'])->count());

        // كاشير فاتح على الوردية ← المالك يقفلها من الموقع ← الكاشير بيطلع في أول طلب
        $cashier = DB::table('pos_users')->first();
        $sess = ['pos_user' => ['id' => $cashier->id, 'full_name' => $cashier->full_name, 'role' => $cashier->role, 'permissions' => ['*'], 'shift_id' => $shift, 'pw' => AdminAuthController::pwStamp($cashier->password)]];
        $this->withSession($sess)->get('/api/pos/live')->assertOk();
        $r = $op(['kind' => 'shift', 'shift' => $shift, 'counted' => 0, 'note' => 'من الموبايل']);
        $this->assertSame('done', $r['status'], json_encode($r));
        $this->assertSame('closed', DB::table('pos_shifts')->where('id', $shift)->value('status'));
        $this->assertSame('failed', $op(['kind' => 'shift', 'shift' => $shift])['status'], 'مفيش وردية مفتوحة');
        $this->assertSame(1, DB::table('remote_orders')->where('kind', 'shift')->where('status', 'done')->count());
        $this->withSession($sess)->get('/api/pos/live')->assertStatus(401);

        DB::table('cloud_users')->where('username', 'ali')->update(['role' => 'user', 'permissions' => json_encode(['items', 'safes', 'shift'])]);
        $this->as('ali');
        $this->postJson('/cloud/api/branch-op', ['kind' => 'safe', 'action' => 'add', 'name' => 'x', 'type' => 'خزينة', 'store' => $store, 'request_id' => (string) Str::uuid()])->assertForbidden();
    }

    /** نفس الصنف (باركود + اسم) مكرر جوه نفس الفرع (نسخة قديمة) ← الموقع بيعرض الأحدث بس وبرصيده، وينفع يتعدّل */
    public function test_stock_list_ignores_stale_duplicate_rows_inside_one_branch(): void
    {
        $new = $this->item('سكر', '111', 7);
        CloudSync::push();
        DB::table('cloud_items')->insert(['store_uuid' => $this->store->store_uuid, 'local_id' => $new - 1000, 'name' => 'سكر', 'barcode' => '111', 'qty' => 40, 'min_stock' => 0, 'cost' => 20, 'retail_price' => 30, 'created_at' => now(), 'updated_at' => now()]);
        $this->as('ali');
        $row = collect($this->getJson('/cloud/api/stock')->assertOk()->json('rows'))->firstWhere('name', 'سكر');
        $this->assertEquals(7, $row['qty'], 'الأحدث بس مش 47');
        $this->assertSame($new, $row['i'], 'وفيه رقم الصنف عشان التسوية');
        $this->assertCount(1, $this->getJson('/cloud/api/minstock?store=' . $this->store->id)->json('rows'));
    }

    /** تقرير كل الفروع: كل فرع بأرقامه (مخزون بالتكلفة من غير المكرر القديم، أرصدة، ربح الفترة) + الإجمالي */
    public function test_branches_report_shows_each_branch_and_total(): void
    {
        $a = $this->item('سكر', '111', 10, 20); $this->item('رز', '222', -2, 50);
        DB::table('customers')->insert(['uuid' => (string) Str::uuid(), 'code' => 'C1', 'name' => 'حسن', 'phone1' => '1', 'balance' => 300, 'balance_type' => 'debit', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        DB::table('cloud_items')->insert(['store_uuid' => $this->store->store_uuid, 'local_id' => $a - 1000, 'name' => 'سكر', 'barcode' => '111', 'qty' => 99, 'cost' => 20, 'min_stock' => 0, 'retail_price' => 30, 'created_at' => now(), 'updated_at' => now()]);
        $this->as('ali');
        $d = $this->getJson('/cloud/api/branches-report?from=' . now()->toDateString())->assertOk()->json();
        $b = $d['branches'][0];
        $this->assertEquals(200, $b['stock_value'], '10 × 20 بس (السالب صفر، والمكرر القديم مش محسوب)');
        $this->assertSame(2, $b['items']); $this->assertSame(1, $b['out']);
        $this->assertEquals(300, $b['receivable']);
        $this->assertEquals($b['stock_value'], $d['total']['stock_value']);
        $this->getJson('/cloud/api/branches-report?from=bad')->assertOk(); // تاريخ غلط ← من البداية
    }

    /** فرع على نسخة قديمة ما بيوصلوش أوامر جديدة مش فاهمها: رسالة واضحة بالنسخة المطلوبة بدل "الفرع رفض" */
    public function test_site_features_are_blocked_for_old_branch_versions_with_clear_message(): void
    {
        $a = $this->item("سكر", "111", 3);
        CloudSync::push();
        DB::table("hq_stores")->where("id", $this->store->id)->update(["app_version" => "1.0.22"]);
        $this->as("ali");
        $this->postJson("/cloud/api/minstock", ["store" => $this->store->id, "items" => [["i" => $a, "m" => 5]]])->assertStatus(422)->assertJsonFragment(["message" => "تحديد الحد الأدنى من الموقع محتاجة تحديث برنامج الفرع لنسخة 1.0.25 أو أحدث (الفرع دلوقتي على 1.0.22). حدّثه من الإعدادات ← تحديث النظام."]);
        $this->assertSame(0, DB::table("cloud_orders")->count(), "ما اتبعتش للفرع");
        DB::table("hq_stores")->where("id", $this->store->id)->update(["app_version" => "1.0.25"]);
        $this->postJson("/cloud/api/minstock", ["store" => $this->store->id, "items" => [["i" => $a, "m" => 5]]])->assertOk();
    }

    /** تحليل الفرع: يكتشف الديون العالية والراكد والسريع الخلصان، ويعمل خطة، وتاني يوم يعرف إن العميل دفع */
    public function test_branch_analysis_finds_problems_builds_plan_and_tracks_progress(): void
    {
        $fast = $this->item('سكر', '111', 0, 20); $dead = $this->item('بخور', '222', 50, 40); $this->item('رز', '333', 30, 10);
        $c = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'C1', 'name' => 'حسن', 'phone1' => '0101', 'balance' => 5000, 'balance_type' => 'debit', 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        $u = $this->store->store_uuid;
        // بيع السكر آخر 30 يوم (اتباع وخلص)
        DB::table('cloud_invoices')->insert(['store_uuid' => $u, 'local_id' => 1, 'order_no' => '1', 'net_value' => 600, 'profit_total' => 120, 'due_amount' => 0, 'status' => 'closed', 'invoice_date' => now()->subDays(3)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_invoice_items')->insert(['store_uuid' => $u, 'local_id' => 1, 'invoice_local_id' => 1, 'item_local_id' => $fast, 'name' => 'سكر', 'qty' => 30, 'returned_qty' => 0, 'price' => 20, 'total' => 600, 'cost' => 16, 'invoice_date' => now()->subDays(3)->toDateString(), 'deleted' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->as('ali');
        $d = $this->getJson('/cloud/api/analysis?store=' . $this->store->id)->assertOk()->json();
        $this->assertGreaterThan(30, $d['kpi']['recv_pct'], 'الديون نسبة كبيرة من الأصول');
        $this->assertSame('بخور', $d['dead'][0]['n'], 'الراكد');
        $this->assertSame('سكر', $d['reorder'][0]['n'], 'سريع وخلصان ← اشتري');
        $this->assertGreaterThan(0, $d['reorder'][0]['need']);
        $this->assertContains('hand-holding-dollar', array_column($d['recommendations'], 'icon'));
        $this->assertStringContainsString('حسن', $d['today'][0]['text']);
        $this->assertNull($d['progress']['since'], 'أول زيارة');
        $this->assertLessThan(75, $d['score']);
        // تاني يوم: العميل دفع 2000
        DB::table('cloud_health')->update(['day' => now()->subDay()->toDateString()]);
        DB::table('cloud_parties')->where(['store_uuid' => $u, 'local_id' => $c])->update(['balance' => 3000]);
        $p = $this->getJson('/cloud/api/analysis?store=' . $this->store->id)->assertOk()->json('progress');
        $this->assertNotNull($p['since']);
        $this->assertStringContainsString('اتحصّل 2,000', collect($p['done'])->pluck('result')->implode(' '));
        $this->assertTrue(collect($p['changes'])->firstWhere('n', 'الديون عند العملاء')['good']);
        $this->get('/cloud/analysis')->assertOk()->assertSee('تحليل الفرع');
    }

    /** مراجعة الموقع: مصروفين بنفس المبلغ ما يضيعش واحد منهم، التكلفة والموردين مش لأي مستخدم، ومتابعة الطلب لصاحبه، وصنف رقمه اتغير ما يتباعش مكانه صنف تاني */
    public function test_site_review_no_lost_expenses_no_cost_leak_and_right_item_after_renumber(): void
    {
        $sugar = $this->item('سكر', '111', 10, 20);
        $tea = $this->item('شاي', '222', 10, 20);
        DB::table('pos_shifts')->insert(['uuid' => (string) Str::uuid(), 'shift_no' => 7, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now()->subHour(),
            'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        $sup = DB::table('suppliers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => 'S1', 'company' => 'شركة', 'contact' => 'شركة', 'balance' => 900, 'balance_type' => 'credit', 'opening_balance' => 900, 'created_at' => now(), 'updated_at' => now()]);
        CloudSync::push();
        $store = $this->store->id;

        $this->as('ali');
        $x = fn ($item) => $this->postJson('/cloud/api/voucher', ['store' => $store, 'type' => 'expense', 'item' => $item, 'amount' => 10]);
        $x('شاي العمال')->assertOk();
        $x('بنزين')->assertOk(); // نفس المبلغ ورا بعض ← الاتنين
        $x('بنزين')->assertStatus(409); // ضغطة مكررة
        $this->assertSame(2, DB::table('cloud_vouchers')->count());

        $mid = DB::table('cloud_users')->value('merchant_id');
        foreach (['بياع' => ['sell', 'stock'], 'مشتري' => ['buy', 'sell']] as $n => $p) {
            DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => $n, 'username' => 'u' . count($p) . $p[0], 'password' => bcrypt('secret1'), 'role' => 'user', 'permissions' => json_encode($p), 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->as('u2sell')->getJson('/cloud/api/stock')->assertOk()->assertJsonPath('value', null)->assertJsonPath('rows.0.value', null);
        $d = $this->getJson("/cloud/api/sell/data?store=$store")->assertOk()->json();
        $this->assertSame([], $d['suppliers']);
        $this->assertArrayNotHasKey('c', $d['items'][0]);
        $this->getJson('/cloud/api/stock?q[]=x')->assertOk(); // باراميتر غريب ما يوقعش الصفحة
        $o = $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'sale', 'request_id' => (string) Str::uuid(), 'payload' => ['lines' => [['item' => $sugar, 'barcode' => '111', 'name' => 'سكر', 'qty' => 1]]]])->assertOk()->json();

        // خصم المورد مش محتاج صلاحية خصم البيع، والموافقة باسمها الصح وإجماليها، ومحدش يتابع طلب غيره
        $this->as('u2buy')->getJson("/cloud/api/orders/{$o['id']}")->assertNotFound();
        $this->assertNotEmpty($this->getJson("/cloud/api/sell/data?store=$store")->json('suppliers'));
        $this->postJson('/cloud/api/orders', ['store' => $store, 'kind' => 'purchase', 'request_id' => (string) Str::uuid(), 'payload' => ['supplier' => $sup, 'payment' => 'credit', 'discount' => 5, 'paper' => ['x'],
            'lines' => [['item' => $tea, 'barcode' => '222', 'name' => 'شاي', 'qty' => 2, 'cost' => 20, 'sell' => 30]]]])->assertOk()->assertJson(['status' => 'review']);
        $row = collect($this->as('ali')->getJson('/cloud/api/approvals')->json('rows'))->firstWhere('kind', 'purchase');
        $this->assertSame(['فاتورة شراء آجل', 35, 'شركة'], [$row['name'], (int) $row['amount'], $row['party']]);
        $this->postJson('/cloud/api/users', ['name' => 'بياع', 'username' => 'newone', 'password' => 'secret1', 'perms' => ['sell']])->assertStatus(422); // نفس الاسم

        // بعد تصفير/استيراد: رقم السكر القديم بقى لصنف تاني ← يتباع السكر بالباركود مش الصنف التاني
        DB::table('items')->where('id', $sugar)->update(['name' => 'صابون', 'barcode' => '333']);
        $new = $this->item('سكر', '111', 10, 20);
        CloudSync::push();
        CloudSync::push();
        $this->assertSame('done', DB::table('cloud_orders')->where('id', $o['id'])->value('status'));
        $this->assertEquals(9, (float) DB::table('items')->where('id', $new)->value('qty'));
        $this->assertEquals(10, (float) DB::table('items')->where('id', $sugar)->value('qty'));
    }
}
