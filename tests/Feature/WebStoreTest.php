<?php

namespace Tests\Feature;

use App\Support\RemoteOrders;
use App\Support\WebShop;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** المتجر الإلكتروني: مقفول "قريباً" لحد ما يتفتح، المعاينة، العزل بين المتاجر، والأسعار من السيرفر */
class WebStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.hq_enabled' => true, 'license.store_enabled' => false, 'cache.default' => 'array']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['shopa' => 'sa', 'shopb' => 'sb'] as $slug => $uuid) {
            DB::table('hq_stores')->insert(['name' => $slug, 'fingerprint' => $uuid, 'plan' => 'yearly', 'store_uuid' => $uuid, 'website' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('web_shops')->insert(['store_uuid' => $uuid, 'slug' => $slug, 'name' => "متجر $slug", 'settings' => json_encode(['min_order' => 20]), 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $items = [[1, 'رز', 40, null, 10, true, 'قطعة'], [2, 'بن', 500, 450, 3, true, 'كيلو'], [3, 'سري', 99, null, 5, false, 'قطعة'], [4, 'خلصان', 10, null, 0, true, 'قطعة']];
        foreach ($items as [$id, $name, $price, $online, $qty, $show, $unit]) {
            DB::table('cloud_items')->insert(['store_uuid' => 'sa', 'local_id' => $id, 'name' => $name, 'qty' => $qty, 'retail_price' => $price, 'online_price' => $online, 'online' => $show, 'unit' => $unit, 'category' => 'بقالة', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('cloud_items')->insert(['store_uuid' => 'sb', 'local_id' => 1, 'name' => 'صنف متجر تاني', 'qty' => 5, 'retail_price' => 1, 'online' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_zones')->insert(['store_uuid' => 'sa', 'local_id' => 7, 'name' => 'المعادي', 'fee' => 15, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function shop(string $slug, string $path = '/'): string
    {
        return "http://shop$slug.nextstoreapp.com$path";
    }

    public function test_store_stays_coming_soon_until_opened_and_preview_link_works(): void
    {
        $this->get($this->shop('a'))->assertOk()->assertSee('قريباً')->assertDontSee('رز');
        $this->get($this->shop('a', '/?preview=wrong'))->assertSee('قريباً');
        $this->get($this->shop('a', '/?preview=' . WebShop::previewKey('shopa')))->assertOk()->assertSee('رز')->assertSee('معاينة')->assertCookie('ns_store_preview');
        $this->get($this->shop('nope'))->assertNotFound();

        config(['license.store_enabled' => true]);
        $this->get($this->shop('a'))->assertSee('رز')->assertDontSee('معاينة');
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['website_until' => now()->subDay()]); // اشتراك المتجر خلص
        $this->get($this->shop('a'))->assertSee('قريباً');
    }

    public function test_store_domain_never_opens_the_cashier_app_and_shops_are_isolated(): void
    {
        config(['license.store_enabled' => true]);
        foreach (['/login', '/pos/sales', '/api/inventory/items', '/cloud', '/ali-panel-7391', '/inventory/items'] as $p) {
            $this->get($this->shop('a', $p))->assertNotFound();
        }
        $this->post($this->shop('a', '/api/auth/login'), ['username' => 'admin', 'password' => '1234'])->assertNotFound();
        $this->get($this->shop('a', '/p/3'))->assertNotFound(); // صنف مش معروض أونلاين
        $this->get($this->shop('b'))->assertSee('صنف متجر تاني')->assertDontSee('رز');
        $this->get($this->shop('a', '/products?q=%25'))->assertOk()->assertDontSee('صنف متجر تاني');
        $this->getJson($this->shop('a', '/cart/prices?ids=1,2,3'))->assertJsonPath('items.2.price', 450)->assertJsonPath('items.2.old', 500)->assertJsonMissingPath('items.3');
    }

    public function test_checkout_uses_server_prices_and_rejects_bad_orders(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $post = fn (array $b) => $this->postJson($this->shop('a', '/checkout'), $b + ['name' => 'محمد', 'phone' => '01012345678', 'address' => 'شارع 9 عمارة 4', 'zone' => 'b7']);

        $post(['items' => [['i' => 1, 'q' => 1, 'price' => 0.01]], 'phone' => '123'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $post(['items' => [['i' => 3, 'q' => 1]]])->assertStatus(422)->assertJsonPath('drop', 3); // مش معروض
        $post(['items' => [['i' => 4, 'q' => 1]]])->assertStatus(422)->assertJsonPath('drop', 4); // خلصان
        $post(['items' => [['i' => 1, 'q' => 0.4]]])->assertStatus(422); // أقل من الحد الأدنى (والقطعة بتتقرّب)
        $post(['items' => [['i' => 1, 'q' => 1]], 'website' => 'bot'])->assertStatus(422);
        $post(['items' => [['i' => 1, 'q' => 1]], 'zone' => null])->assertStatus(422)->assertJsonValidationErrors('zone'); // المحل عنده مناطق ← لازم يختار
        $post(['items' => [['i' => 1, 'q' => 1]], 'zone' => 'b99'])->assertStatus(422); // منطقة مش موجودة

        $code = $post(['items' => [['i' => 1, 'q' => 2, 'price' => 1], ['i' => 2, 'q' => 0.25], ['i' => 1, 'q' => 1]], 'note' => '<script>x</script>'])->assertOk()->json('code');
        $o = DB::table('web_orders')->where('code', $code)->first();
        $this->assertSame(['sa', 232.5, 15.0, 247.5], [$o->store_uuid, (float) $o->subtotal, (float) $o->delivery, (float) $o->total], 'رز 3×40 + بن ربع × 450 + توصيل');
        $this->assertCount(2, json_decode($o->items, true), 'نفس الصنف مرتين بيتجمع');
        $this->get($this->shop('a', "/o/$code"))->assertOk()->assertSee('247.50')->assertDontSee('<script>x</script>', false);
        $this->get($this->shop('b', "/o/$code"))->assertNotFound(); // طلب متجر من متجر تاني

        // المناطق من الفرع افتراضياً، والموقع بيعدّل سعرها ويحط أماكن جواها أو يقفلها
        DB::table('web_shops')->where('store_uuid', 'sa')->update(['settings' => json_encode(['zones' => [['key' => 'b7', 'fee' => 20, 'places' => ['ل', 'ع'], 'on' => true]]])]);
        $post(['items' => [['i' => 1, 'q' => 1]], 'place' => 'x'])->assertStatus(422)->assertJsonValidationErrors('place');
        $o = DB::table('web_orders')->where('code', $post(['items' => [['i' => 1, 'q' => 1]], 'place' => 'ع'])->assertOk()->json('code'))->first();
        $this->assertSame(['المعادي - ع', 20.0], [$o->zone, (float) $o->delivery]);
        DB::table('web_shops')->where('store_uuid', 'sa')->update(['settings' => json_encode(['zones' => [['key' => 'b7', 'on' => false]]])]);
        $post(['items' => [['i' => 1, 'q' => 1]], 'zone' => null])->assertOk(); // مفيش مناطق شغالة على الموقع ← من غير منطقة

        for ($i = 0; $i < 5; $i++) $post(['items' => [['i' => 1, 'q' => 1]]]);
        $post(['items' => [['i' => 1, 'q' => 1]]])->assertStatus(429); // 8 طلبات في اليوم لنفس الرقم
    }

    /** موقع التاجر ← المتجر: المالك بيعدّل البيانات والمناطق (من الفرع + أماكن) وحالة الطلب، والمستخدم العادي والمتجر التاني ممنوعين */
    public function test_owner_picks_branch_items_prepares_and_publishes_them(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1']);
        $shown = fn () => WebShop::items(DB::table('web_shops')->where('store_uuid', 'sa')->first())->pluck('id')->map(fn ($i) => (int) $i)->sort()->values()->all();

        config(['license.web_match' => false]);
        $this->get('/cloud/store/pick')->assertNotFound();
        $this->getJson('/cloud/api/store/pick')->assertNotFound();
        config(['license.web_match' => true]);
        $this->get('/cloud/store/pick')->assertOk();
        $this->getJson('/cloud/api/store/pick?q=سري')->assertOk()->assertJsonPath('rows.0.id', 3)->assertJsonPath('rows.0.on', false)->assertJsonPath('stats.on', 3);

        $this->postJson('/cloud/api/store/pick', ['ids' => [3, 999], 'on' => true])->assertOk()->assertJsonPath('n', 1); // 999 مش صنف الفرع
        $this->postJson('/cloud/api/store/pick', ['all' => true, 'on' => true, 'f' => 'on'])->assertOk()->assertJsonPath('n', 3);
        $this->getJson('/cloud/api/store/ready')->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', 3);
        $this->assertSame([1, 2, 4], $shown(), 'المختار ما بيظهرش غير بعد النشر');

        $this->postJson('/cloud/api/store/items', ['ids' => [3], 'do' => 'desc', 'description' => 'وصف <b>جديد</b>'])->assertOk();
        $this->postJson('/cloud/api/store/items', ['ids' => [3], 'do' => 'publish'])->assertOk();
        $this->postJson('/cloud/api/store/items', ['ids' => [1], 'do' => 'unpublish'])->assertOk();
        $this->assertSame([2, 3, 4], $shown(), 'النشر والشيل من الموقع بيغلبوا علامة الفرع');
        $this->assertStringContainsString('جديد', DB::table('web_items')->where('local_id', 3)->value('description'));
        $this->getJson('/cloud/api/store/ready')->assertJsonCount(0, 'rows');
        $this->getJson('/cloud/api/store/pick?f=picked')->assertJsonPath('total', 3); // 1 اتشال من المختار مع الشيل
    }

    public function test_image_search_suggests_library_and_open_food_facts_images_then_owner_chooses_one(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        \Illuminate\Support\Facades\Storage::fake('public');
        $png = function () { $i = imagecreatetruecolor(300, 300); ob_start(); imagepng($i); return ob_get_clean(); };
        \Illuminate\Support\Facades\Storage::disk('public')->put('web/sb/p/9.png', $png());
        \Illuminate\Support\Facades\Http::fake(['world.openfoodfacts.org/*' => \Illuminate\Support\Facades\Http::response(['product' => ['image_front_url' => 'https://img.test/a.jpg', 'product_name' => 'Tea']]), 'img.test/*' => \Illuminate\Support\Facades\Http::response($png()), '*' => \Illuminate\Support\Facades\Http::response('', 404)]);
        config(['license.web_match' => true, 'license.serper_key' => null]);
        DB::table('cloud_items')->where('store_uuid', 'sa')->where('local_id', 3)->update(['barcode' => '06221234567890']);
        DB::table('cloud_items')->insert(['store_uuid' => 'sb', 'local_id' => 9, 'name' => 'شاي', 'barcode' => '6221234567890', 'qty' => 1, 'retail_price' => 5, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('web_items')->insert(['store_uuid' => 'sb', 'local_id' => 9, 'image' => 'web/sb/p/9.png', 'created_at' => now(), 'updated_at' => now()]);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1']);

        $this->postJson('/cloud/api/store/ai', ['id' => 3, 'auto' => true])->assertOk()
            ->assertJsonPath('ai.cands.0.src', 'مكتبتنا')->assertJsonPath('ai.cands.1.src', 'Open Food Facts')->assertJsonPath('ai.best', 0)
            ->assertJsonPath('usage.items', 1)->assertJsonPath('applied', fn ($u) => str_starts_with((string) $u, '/storage/web/sa/p/3-')); // نفس الباركود = بتتحط على طول
        $url = $this->postJson('/cloud/api/store/ai/choose', ['id' => 3, 'n' => 1])->assertOk()->json('url');
        $img = DB::table('web_items')->where('store_uuid', 'sa')->where('local_id', 3)->value('image');
        $this->assertSame('/storage/' . $img, $url);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($img);
        $this->postJson('/cloud/api/store/ai/choose', ['id' => 3, 'n' => 5])->assertNotFound();
        $this->getJson('/cloud/api/store/ready')->assertOk()->assertJsonPath('usage.search', false);
    }

    public function test_merchant_manages_store_settings_zones_and_orders(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active']);
        foreach (['boss' => 'owner', 'clerk' => 'user'] as $n => $role) {
            DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => $n, 'username' => $n, 'password' => bcrypt('secret1'), 'role' => $role, 'permissions' => '["sell"]', 'created_at' => now(), 'updated_at' => now()]);
        }
        $order = DB::table('web_orders')->insertGetId(['store_uuid' => 'sa', 'code' => 'abcdefgh12', 'name' => 'عميل', 'phone' => '01012345678', 'address' => 'x', 'items' => '[]', 'subtotal' => 10, 'total' => 10, 'created_at' => now(), 'updated_at' => now()]);
        $other = DB::table('web_orders')->insertGetId(['store_uuid' => 'sb', 'code' => 'zzzzzzzz12', 'name' => 'غريب', 'phone' => '01012345678', 'address' => 'x', 'items' => '[]', 'subtotal' => 10, 'total' => 10, 'created_at' => now(), 'updated_at' => now()]);

        $this->post('/cloud/login', ['username' => 'clerk', 'password' => 'secret1']);
        $this->getJson('/cloud/api/store')->assertStatus(403);
        $this->flushSession();
        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1'])->assertRedirect('/cloud');
        $this->getJson('/cloud/api/store')->assertOk()->assertJsonPath('zones.0.key', 'b7')->assertJsonPath('zones.0.fee', 15)->assertJsonPath('set.weight_step', 0.05);
        $this->postJson('/cloud/api/store', ['name' => 'متجري', 'color' => 'red', 'weight_step' => 0.05])->assertStatus(422)->assertJsonValidationErrors('color');
        $this->postJson('/cloud/api/store', ['name' => 'متجري', 'color' => '#123456', 'weight_step' => 0.1, 'open' => true, 'min_order' => 30,
            'zones' => [['key' => 'b7', 'on' => true, 'fee' => null, 'places' => ['ل', ' ع ', 'ل', '']], ['key' => 'w1', 'name' => 'زايد', 'fee' => 40, 'on' => true, 'places' => []], ['key' => 'w2', 'name' => '', 'fee' => 5]],
            'banners' => [['image' => 'web/hack.png', 'link' => 'https://evil.com']]])->assertOk();
        $z = WebShop::zones(DB::table('web_shops')->where('store_uuid', 'sa')->first());
        $this->assertSame([['b7', 15.0, ['ل', 'ع']], ['w1', 40.0, []]], array_map(fn ($x) => [$x['key'], $x['fee'], $x['places']], $z), 'سعر الفرع لو ما اتغيرش + الأماكن من غير تكرار + المنطقة من غير اسم بتتشال');
        $set = WebShop::settings(DB::table('web_shops')->where('store_uuid', 'sa')->first());
        $this->assertSame([[], 0.1, 30.0], [$set['banners'], (float) $set['weight_step'], (float) $set['min_order']], 'صورة بانر ما اترفعتش هنا ما تتقبلش');

        $this->getJson('/cloud/api/store/orders')->assertOk()->assertJsonCount(1, 'orders')->assertJsonPath('new', 1);
        $this->postJson("/cloud/api/store/orders/$other", ['status' => 'seen'])->assertStatus(422); // طلب متجر تاني
        $this->postJson("/cloud/api/store/orders/$order", ['status' => 'cancelled', 'note' => 'خلص'])->assertOk();
        $this->postJson("/cloud/api/store/orders/$order", ['status' => 'seen'])->assertStatus(422); // اتقفل
        $this->assertSame(['cancelled', 'new'], [DB::table('web_orders')->find($order)->status, DB::table('web_orders')->find($other)->status]);
    }

    /** التصنيفات من موقع التاجر: القسم من غير صورة مستخبي، تغيير قسم/وحدة صنف واسم القسم بيبان في الموقع على طول ويوصل الكاشير بعملية حسب نسخته */
    public function test_merchant_fixes_item_categories_units_and_renames_category_down_to_the_cashier(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active', 'app_version' => '1.0.36']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_items')->where('store_uuid', 'sa')->where('local_id', 4)->update(['category' => 'منظفات']);
        DB::table('web_categories')->insert(['store_uuid' => 'sa', 'name' => 'بقالة', 'image' => 'web/sa/c/x.jpg', 'created_at' => now(), 'updated_at' => now()]);
        $shop = DB::table('web_shops')->where('store_uuid', 'sa')->first();
        $this->assertSame(['بقالة'], WebShop::categories($shop)->pluck('name')->all(), 'القسم من غير صورة ما يظهرش في الموقع');
        $this->assertCount(2, WebShop::categories($shop, true));

        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1']);
        $this->getJson('/cloud/api/store/cats')->assertOk()->assertJsonCount(2, 'cats');
        $this->getJson('/cloud/api/store/cats/items?cat=' . urlencode('بقالة'))->assertOk()->assertJsonCount(3, 'items');
        $this->postJson('/cloud/api/store/cats/item', ['item' => 1, 'category' => 'منظفات', 'unit' => 'كيلو'])->assertOk()->assertSee('1.0.37');
        $this->assertSame('منظفات', DB::table('web_items')->where('store_uuid', 'sa')->where('local_id', 1)->value('category'));
        $this->assertSame(['item' => 1, 'unit' => 'كيلو'], json_decode(DB::table('cloud_orders')->where('kind', 'item')->value('payload'), true), 'فرع 1.0.36 بياخد الوحدة بس');
        $this->postJson('/cloud/api/store/cats/item', ['item' => 99, 'unit' => 'كيلو'])->assertStatus(404);

        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['app_version' => '1.0.37']);
        $this->postJson('/cloud/api/store/cats/rename', ['from' => 'بقالة', 'to' => 'بقالة وتموين'])->assertOk();
        $this->assertSame(['بقالة وتموين'], WebShop::categories($shop)->pluck('name')->all(), 'الصورة بتمشي مع الاسم الجديد');
        $this->postJson('/cloud/api/store/cats/image', ['cat' => 'منظفات', 'file' => \Illuminate\Http\UploadedFile::fake()->image('c.jpg')])->assertOk();
        $this->assertCount(2, WebShop::categories($shop), 'القسم ظهر بعد الصورة');

        // الكاشير: نفس العمليات على أصناف الفرع
        $item = \App\Models\Item::create(['name' => 'رز', 'category_id' => \App\Models\Category::create(['name' => 'بقالة'])->id, 'unit' => 'قطعة', 'retail_price' => 40]);
        foreach (DB::table('cloud_orders')->orderBy('id')->get() as $op) {
            RemoteOrders::apply(['id' => $op->id, 'kind' => $op->kind, 'payload' => ['item' => $item->id] + json_decode($op->payload, true), 'created_by' => 'boss']);
        }
        $this->assertSame(['بقالة وتموين', 'كيلو'], [$item->fresh()->category->name, $item->fresh()->unit]);
        $this->assertStringContainsString('اتبعت للكاشير', $this->postJson('/cloud/api/store/cats/item', ['item' => 1, 'category' => 'خضار'])->assertOk()->json('message'));
        $op = DB::table('cloud_orders')->orderByDesc('id')->first();
        RemoteOrders::apply(['id' => $op->id, 'kind' => 'item', 'payload' => ['item' => $item->id] + json_decode($op->payload, true), 'created_by' => 'boss']);
        $this->assertSame('خضار', $item->fresh()->category->name, 'قسم جديد بيتعمل في الفرع');
    }

    /** الفرع بيدير تصنيفات الموقع من برنامجه بتوكن المزامنة (نفس عمليات موقع التاجر)، والفرع اللي من غير موقع ما يوصلش */
    public function test_branch_manages_site_categories_with_its_sync_token(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa', 'app_version' => '1.0.37']);
        DB::table('hq_stores')->where('store_uuid', 'sb')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sb', 'website' => false]);
        $api = fn ($tok, $m, $p, $d = []) => $this->withToken($tok)->json($m, 'http://localhost/api/cloud/web/' . $p, $d);
        $api('tok-sa', 'GET', 'cats')->assertOk()->assertJsonCount(1, 'cats');
        $api('tok-sa', 'GET', 'cat-items?cat=' . urlencode('بقالة'))->assertOk()->assertJsonCount(4, 'items');
        $api('tok-sa', 'POST', 'item-fix', ['item' => 1, 'category' => 'منظفات', 'by' => 'كاشير'])->assertOk();
        $this->assertSame('منظفات', DB::table('web_items')->where('store_uuid', 'sa')->where('local_id', 1)->value('category'));
        $api('tok-sa', 'POST', 'cat-image', ['cat' => 'منظفات', 'file' => \Illuminate\Http\UploadedFile::fake()->image('c.jpg')])->assertOk();
        $this->assertNotNull(DB::table('web_categories')->where('store_uuid', 'sa')->where('name', 'منظفات')->value('image'));
        $api('tok-sb', 'GET', 'cats')->assertStatus(403);
        $api('bad', 'GET', 'cats')->assertStatus(401);
    }

    /** صفحة المنتجات: من غير قفل WEB_MATCH، فلاتر، و"ربط" = صورة + نشر، و"شيله"؛ ونفس الشيء من الفرع بتوكنه */
    public function test_products_page_links_item_with_photo_and_unlinks_it(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        \Illuminate\Support\Facades\Storage::fake('public');
        config(['license.web_match' => false]);
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1']);
        $shown = fn () => WebShop::items(DB::table('web_shops')->where('store_uuid', 'sa')->first())->pluck('id')->map(fn ($i) => (int) $i)->sort()->values()->all();

        $this->get('/cloud/store/products')->assertOk();
        $this->getJson('/cloud/api/store/products?f=off')->assertOk()->assertJsonPath('rows.0.id', 3)->assertJsonPath('stats.off', 1);
        $this->postJson('/cloud/api/store/products/link', ['id' => 3])->assertStatus(422); // من غير صورة لازم يصوّره
        $url = $this->post('/cloud/api/store/products/link', ['id' => 3, 'file' => \Illuminate\Http\UploadedFile::fake()->image('p.jpg', 800, 800)], ['Accept' => 'application/json'])->assertOk()->json('url');
        $this->assertStringStartsWith('/storage/web/', $url);
        $this->assertSame([1, 2, 3, 4], $shown());
        $this->postJson('/cloud/api/store/products/update', ['ids' => [3], 'do' => 'unpublish'])->assertOk();
        $this->assertSame([1, 2, 4], $shown());
        $this->getJson('/cloud/api/store/products?f=img')->assertJsonPath('total', 1);

        // الفرع: ربط تاني بالصورة اللي موجودة
        $this->withToken('tok-sa')->postJson('http://localhost/api/cloud/web/products-link', ['id' => 3])->assertOk();
        $this->assertSame([1, 2, 3, 4], $shown());
        $this->withToken('tok-sa')->getJson('http://localhost/api/cloud/web/products?f=on')->assertOk()->assertJsonPath('total', 4);
    }

    /** توحيد الأقسام: الموقع بيدي الفرع قسم كل صنف، والفرع بيعمل الناقص وينقل الأصناف مرة واحدة من غير ما يلمس الباقي */
    public function test_branch_takes_site_categories_for_its_items_once(): void
    {
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        DB::table('web_items')->updateOrInsert(['store_uuid' => 'sa', 'local_id' => 1], ['category' => 'أرز ومكرونة']);
        DB::table('web_items')->updateOrInsert(['store_uuid' => 'sa', 'local_id' => 2], ['category' => 'بقالة']);
        $map = $this->withToken('tok-sa')->getJson('http://localhost/api/cloud/web/cat-map')->assertOk()->json('map');
        $this->assertEqualsCanonicalizing([[1, 'أرز ومكرونة'], [2, 'بقالة']], $map);

        $grocery = \App\Models\Category::create(['name' => 'بقالة']);
        foreach ([1 => null, 2 => $grocery->id, 3 => $grocery->id] as $id => $cat)
            DB::table('items')->insert(['id' => $id, 'uuid' => "u$id", 'name' => "صنف $id", 'qty' => 5, 'retail_price' => 10, 'category_id' => $cat, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame([1, 1], \App\Support\SiteOrders::unifyCats($map), 'صنف 1 اتنقل لقسم جديد، وصنف 2 في قسمه أصلاً');
        $rice = \App\Models\Category::where('name', 'أرز ومكرونة')->value('id');
        $this->assertEquals([$rice, $grocery->id, $grocery->id], DB::table('items')->orderBy('id')->pluck('category_id')->all());
        $this->assertEquals(5, DB::table('items')->where('id', 1)->value('qty'));
        $this->assertSame([0, 0], \App\Support\SiteOrders::unifyCats($map), 'المرة التانية ما بتعملش حاجة');
        $this->withToken('bad')->getJson('http://localhost/api/cloud/web/cat-map')->assertStatus(401);
    }

    /** مواعيد التوصيل: برّه المواعيد العميل بيختار ساعة النهارده (قبل الفتح) أو بكرا، والميعاد بيوصل للفرع في الملاحظة */
    public function test_order_outside_delivery_hours_picks_a_time_for_the_next_opening(): void
    {
        $set = ['hours_on' => true, 'hours_from' => '10:00', 'hours_to' => '23:00'];
        $at = fn ($t) => WebShop::delivery($set, \Carbon\Carbon::parse("2026-12-05 $t"));
        $this->assertNull(WebShop::delivery(['hours_on' => false] + $set));
        $this->assertTrue($at('15:00')['open']);
        $this->assertSame(['بكرا', 13, '10 – 11 الصبح', '10 الصبح لحد 11 بالليل'], [$at('23:30')['day'], count($at('23:30')['slots']), $at('23:30')['slots'][600], substr($at('23:30')['text'], strlen('من '))]);
        $this->assertSame(['النهارده', false], [$at('07:00')['day'], $at('07:00')['open']]);
        $late = ['hours_from' => '14:00', 'hours_to' => '02:00'] + $set; // بعد نص الليل
        $this->assertTrue(WebShop::delivery($late, \Carbon\Carbon::parse('2026-12-05 01:30'))['open']);
        $this->assertSame('النهارده', WebShop::delivery($late, \Carbon\Carbon::parse('2026-12-05 03:00'))['day']);

        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('web_shops')->where('store_uuid', 'sa')->update(['settings' => json_encode($set)]);
        \Carbon\Carbon::setTestNow('2026-12-05 23:30');
        $post = fn (array $b) => $this->postJson($this->shop('a', '/checkout'), $b + ['name' => 'محمد', 'phone' => '01012345678', 'address' => 'شارع 9 عمارة 4', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 1]]]);
        $this->get($this->shop('a', '/cart'))->assertSee('هيوصل')->assertSee('بكرا');
        $post([])->assertStatus(422)->assertJsonValidationErrors('slot');
        $post(['slot' => 555])->assertStatus(422);
        $post(['slot' => 1080, 'note' => 'الدور التالت'])->assertOk();
        $o = DB::table('web_orders')->latest('id')->first();
        $this->assertSame('بكرا (الأحد 6/12) 6 – 7 بالليل', $o->deliver_at);
        $this->assertSame("⏰ ميعاد التوصيل: بكرا (الأحد 6/12) 6 – 7 بالليل\nالدور التالت", WebShop::forBranch($o)['note']);
        \Carbon\Carbon::setTestNow('2026-12-06 12:00');
        $post([])->assertOk(); // جوه المواعيد: من غير اختيار
        $this->assertNull(DB::table('web_orders')->latest('id')->value('deliver_at'));
        \Carbon\Carbon::setTestNow();
    }

    /** الدفع بالتحويل: صورة الوصل إجبارية وبتتحفظ برّه الفولدر العام، التاجر بيشوفها ويأكد، والصورة بتتمسح ويفضل المبلغ ورقم العملية */
    public function test_transfer_payment_receipt_is_reviewed_then_deleted(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('web_shops')->where('store_uuid', 'sa')->update(['settings' => json_encode(['pay' => ['cash' => true, 'wallet' => ['on' => true, 'to' => '01011112222', 'name' => 'المحل']]])]);
        $im = imagecreatetruecolor(300, 200); ob_start(); imagepng($im); $png = 'data:image/png;base64,' . base64_encode(ob_get_clean());
        $post = fn (array $b) => $this->postJson($this->shop('a', '/checkout'), $b + ['name' => 'محمد', 'phone' => '01012345678', 'address' => 'شارع 9 عمارة 4', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 1]]]);

        $post(['pay' => 'instapay', 'receipt' => $png])->assertStatus(422)->assertJsonValidationErrors('pay'); // إنستا باي مش مفعّل
        $post(['pay' => 'wallet', 'receipt' => $png])->assertStatus(422)->assertJsonValidationErrors('payer'); // لازم الرقم اللي حوّل منه
        $post(['pay' => 'wallet', 'payer' => '0101'])->assertStatus(422)->assertJsonValidationErrors('payer');
        $post(['pay' => 'wallet', 'payer' => '01012345678'])->assertStatus(422)->assertJsonValidationErrors('receipt');
        $post(['pay' => 'wallet', 'payer' => '01012345678', 'receipt' => 'data:image/png;base64,' . base64_encode('<?php echo 1;')])->assertStatus(422)->assertJsonValidationErrors('receipt'); // مش صورة
        $code = $post(['pay' => 'wallet', 'payer' => '01012345678', 'receipt' => $png])->assertOk()->json('code');
        $o = DB::table('web_orders')->where('code', $code)->first();
        $this->assertSame(['wallet', 'pending'], [$o->pay_method, $o->pay_status]);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($o->receipt);
        $this->assertStringStartsWith('receipts/sa/', $o->receipt);
        $this->get($this->shop('a', "/o/$code"))->assertSee('فودافون كاش')->assertSee('التحويل بيتراجع');

        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);
        $this->post('http://localhost/cloud/login', ['username' => 'boss', 'password' => 'secret1']);
        $this->get("http://localhost/cloud/api/store/orders/{$o->id}/receipt")->assertOk();
        $this->postJson("http://localhost/cloud/api/store/orders/{$o->id}/pay", ['do' => 'confirm'])->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson("http://localhost/cloud/api/store/orders/{$o->id}/pay", ['do' => 'confirm', 'amount' => 55, 'ref' => 'TX99'])->assertOk();
        $this->postJson("http://localhost/cloud/api/store/orders/{$o->id}/pay", ['do' => 'reject', 'reason' => 'x'])->assertStatus(422); // اتراجع خلاص
        $o2 = DB::table('web_orders')->find($o->id);
        $this->assertSame(['confirmed', null, 55, 'TX99'], [$o2->pay_status, $o2->receipt, json_decode($o2->pay_info, true)['amount'], json_decode($o2->pay_info, true)['ref']]);
        $this->assertSame('01012345678', json_decode($o2->pay_info, true)['payer']); // رقم العميل بيفضل بعد التأكيد
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($o->receipt);
        $this->get("http://localhost/cloud/api/store/orders/{$o->id}/receipt")->assertNotFound();

        // وصل محدش راجعه بيتمسح بعد 14 يوم
        $old = $post(['pay' => 'wallet', 'payer' => '01012345678', 'receipt' => $png, 'phone' => '01099998888'])->assertOk()->json('code');
        DB::table('web_orders')->where('code', $old)->update(['created_at' => now()->subDays(15)]);
        $path = DB::table('web_orders')->where('code', $old)->value('receipt');
        $this->artisan('store:receipts-clean')->assertSuccessful();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($path);
        $this->assertNull(DB::table('web_orders')->where('code', $old)->value('receipt'));
    }

    /** الفرع ← الموقع: الطلب بينزل مع المزامنة، التعديل والرسالة بيطلعوا للعميل، والفاتورة بأسعار الموقع وبتخصم من المخزن مرة واحدة */
    public function test_branch_receives_site_order_edits_it_messages_customer_and_invoices_once(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        $code = $this->postJson($this->shop('a', '/checkout'), ['name' => 'منى', 'phone' => '01012345678', 'address' => 'شارع 9', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 2], ['i' => 2, 'q' => 0.5]]])->assertOk()->json('code');
        $hq = fn ($m, $u, $b = []) => $this->withToken('tok-sa')->json($m, 'http://localhost/api' . $u, $b);

        $rows = $hq('POST', '/cloud/sync', ['web_since' => '2000-01-01'])->assertOk()->json('web_orders');
        $this->assertCount(1, $rows);
        $this->assertSame([], $hq('POST', '/cloud/sync', ['web_since' => $rows[0]['u']])->json('web_orders'), 'اللي نزل قبل كده ما ينزلش تاني');
        $this->assertSame([], $this->withToken('tok-sa')->postJson('http://localhost/api/cloud/sync', [])->json('web_orders'), 'نسخة فرع قديمة (من غير web_since) ما بتاخدش حاجة جديدة');
        \App\Support\SiteOrders::pull($rows);
        $so = DB::table('site_orders')->first();
        $this->assertSame([strtoupper($code), 'new', 320.0], [$so->code, $so->status, (float) $so->total], 'رز 2×40 + بن نص × 450 + توصيل 15');

        // البن خلص ← اتشال، والرز بقى 3، ورسالة للعميل
        $o = $hq('POST', '/cloud/web/order', ['id' => $rows[0]['id'], 'status' => 'ready', 'items' => [['i' => 1, 'name' => 'رز', 'unit' => 'قطعة', 'q' => 3, 'price' => 40]], 'message' => "البن خلص\nاتشال من الطلب"])->assertOk()->json('order');
        $this->assertSame(['ready', 120.0, 135.0, 1], [$o['status'], (float) $o['subtotal'], (float) $o['total'], count($o['messages'])]);
        $this->get($this->shop('a', '/o/' . $code))->assertOk()->assertSee('رسالة من المحل')->assertSee('البن خلص');
        $hq('POST', '/cloud/web/order', ['id' => 999999, 'status' => 'done'])->assertNotFound();
        $this->withToken('tok-sb')->postJson('http://localhost/api/cloud/web/order', ['id' => $rows[0]['id'], 'status' => 'cancelled'])->assertStatus(401); // متجر تاني ما يلمسش الطلب

        // الفاتورة في الفرع: بسعر الموقع (45 مش 40) وتخصم من المخزن، ومرة واحدة بس
        DB::table('items')->insert(['id' => 1, 'uuid' => 'u1', 'name' => 'رز', 'qty' => 10, 'retail_price' => 40, 'unit' => 'قطعة', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('pos_shifts')->insert(['uuid' => 's1', 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now(), 'started_time_label' => '10:00', 'started_by_name' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
        $p = ['lines' => [['item' => 1, 'name' => 'رز', 'qty' => 3, 'price' => 45]], 'name' => 'منى', 'phone' => '01012345678', 'delivery' => true, 'zone' => 'المعادي', 'fee' => 15];
        [$res] = \App\Support\RemoteOrders::siteSale($p, 'site-1', 'admin');
        $this->assertTrue($res['ok'], $res['message'] ?? '');
        [$again] = \App\Support\RemoteOrders::siteSale($p, 'site-1', 'admin');
        $this->assertSame(1, DB::table('sales_invoices')->count(), 'نفس الطلب ما يتسجلش فاتورتين');
        $this->assertSame([150.0, 7.0], [(float) DB::table('sales_invoices')->value('net_value'), (float) DB::table('items')->where('id', 1)->value('qty')]);
        $this->assertSame('منى', DB::table('sales_invoices')->value('customer_name'));
    }

    /** إلغاء طلب الموقع من الفرع: السبب بيوصل صفحة العميل ورسالة واتساب بتستنى في الطابور (وضع برنامج واتساب) */
    public function test_cancelling_site_order_queues_whatsapp_for_customer(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        \App\Support\SystemSettings::putMany(['whatsapp_mode' => 'app']);
        $this->postJson($this->shop('a', '/checkout'), ['name' => 'منى', 'phone' => '01012345678', 'address' => 'شارع 9', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 2]]])->assertOk();
        \App\Support\SiteOrders::pull($this->withToken('tok-sa')->postJson('http://localhost/api/cloud/sync', ['web_since' => '2000-01-01'])->json('web_orders'));
        $so = DB::table('site_orders')->first();
        $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'سارة', 'role' => 'branch_admin', 'permissions' => ['*']]])
            ->postJson('/api/site/orders/' . $so->id, ['status' => 'cancelled', 'note' => 'الرز خلص'])->assertOk();
        $m = DB::table('whatsapp_messages')->where('kind', 'site_cancel')->first();
        $this->assertSame('201012345678', $m->to);
        $this->assertStringContainsString('الرز خلص', $m->message);
    }

    public function test_printed_site_order_is_received_and_rider_scan_invoices_it_once(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        DB::table('sequences')->updateOrInsert(['key' => 'sales_invoice'], ['value' => 3000]);
        \App\Support\SystemSettings::putMany(['site_on_arrival' => 'print']);
        $this->postJson($this->shop('a', '/checkout'), ['name' => 'منى', 'phone' => '01012345678', 'address' => 'شارع 9', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 2]]])->assertOk();
        \App\Support\SiteOrders::pull($this->withToken('tok-sa')->postJson('http://localhost/api/cloud/sync', ['web_since' => '2000-01-01'])->json('web_orders'));
        $so = DB::table('site_orders')->first();
        $this->assertSame(['3001', 'pending', 'new'], [$so->order_no, $so->print_state, $so->status]);
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => 's1', 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(), 'started_at' => now(), 'started_time_label' => '10:00', 'started_by_name' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('items')->insert(['id' => 1, 'uuid' => 'u1', 'name' => 'رز', 'qty' => 10, 'retail_price' => 40, 'unit' => 'قطعة', 'created_at' => now(), 'updated_at' => now()]);
        $user = fn () => $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'سارة', 'role' => 'branch_admin', 'permissions' => ['*'], 'shift_id' => $shift]]);

        // الورقة اتطبعت لوحدها = المحل استلم الطلب وبيتجهّز، وعليها باركود الطيار
        $jobs = $user()->postJson('/api/pos/print-jobs/claim')->assertOk()->json('jobs');
        $this->assertSame('9900003001', $jobs[0]['prints'][0][0]['dispatchCode']);
        $so = DB::table('site_orders')->first();
        $this->assertSame(['ready', true], [$so->status, (bool) $so->dirty]);
        $this->assertNotNull($so->seen_at);

        // في قايمة التسليم للطيار، والسكان بيلاقيه، والحفظ بيسجل الفاتورة (خصم المخزن) والطلب يخرج
        $this->assertSame(true, collect($user()->getJson('/api/pos/dispatch/pending')->json('orders'))->firstWhere('orderNo', '3001')['site'] ?? null);
        $this->assertSame(-$so->id, $user()->getJson('/api/pos/dispatch/order?code=9900003001')->assertOk()->json('order.id'));
        $rider = $user()->postJson('/api/pos/riders/save', ['name' => 'وليد', 'default_commission' => 5])->assertOk()->json('rider.id');
        $user()->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => [['id' => -$so->id, 'commission' => 5]]])->assertOk();
        $inv = DB::table('sales_invoices')->first();
        $so = DB::table('site_orders')->first();
        $this->assertSame(['3001', 'توصيل', 8.0], [$inv->order_no, $inv->order_type, (float) DB::table('items')->where('id', 1)->value('qty')]);
        $this->assertSame(['out', '3001', (int) $inv->id], [$so->status, $so->invoice_no, (int) $so->invoice_id]);
        $this->assertNotNull($inv->delivery_run_id);
        $user()->getJson('/api/pos/dispatch/order?code=9900003001')->assertStatus(422); // اتسلّم قبل كده
        $this->assertNull(collect($user()->getJson('/api/pos/dispatch/pending')->json('orders'))->firstWhere('orderNo', '3001'));
        $this->assertSame(1, DB::table('sales_invoices')->count());
    }

    public function test_site_order_takes_next_invoice_number_and_customer_can_add_until_it_leaves(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        DB::table('sequences')->updateOrInsert(['key' => 'sales_invoice'], ['value' => 2000]);
        $code = $this->postJson($this->shop('a', '/checkout'), ['name' => 'منى', 'phone' => '01012345678', 'address' => 'شارع 9', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 2]]])->assertOk()->json('code');
        $hq = fn ($m, $u, $b = []) => $this->withToken('tok-sa')->json($m, 'http://localhost/api' . $u, $b);
        $sync = fn () => \App\Support\SiteOrders::pull($hq('POST', '/cloud/sync', ['web_since' => '2000-01-01'])->json('web_orders'));

        $sync();
        $so = DB::table('site_orders')->first();
        $this->assertSame('2001', $so->order_no, 'طلب الموقع = الفاتورة الجاية في الكاشير');
        $this->assertSame(2002, \App\Support\Sequence::next('sales_invoice'), 'الرقم اتحجز فالفاتورة اللي بعده 2002');
        $hq('POST', '/cloud/web/order', \App\Support\SiteOrders::updates()[0])->assertOk();
        $this->get($this->shop('a', '/o/' . $code))->assertSee('2001')->assertSee('زوّد على طلبك');

        // العميل بيزوّد ← سطور متعلّمة + تنبيه + ورقة، والفرع لو بعت أصناف قديمة الزيادة ما تضيعش
        $this->postJson($this->shop('a', "/o/$code/add"), ['items' => [['i' => 2, 'q' => 0.5]]])->assertOk();
        $sync();
        $so = DB::table('site_orders')->first();
        $items = json_decode($so->items, true);
        $this->assertSame([2, 'pending'], [count($items), $so->print_state]);
        $this->assertNotEmpty($items[1]['c']);
        $this->assertNotNull($so->cust_edit_at);
        $this->assertSame(true, collect(\App\Support\SiteOrders::fresh())->firstWhere('no', '2001')['edit'] ?? null);
        $this->postJson($this->shop('a', "/o/$code/add"), ['items' => [['i' => 1, 'q' => 1]]])->assertOk(); // زيادة تانية لسه ما نزلتش للفرع
        $o = $hq('POST', '/cloud/web/order', ['id' => $so->remote_id, 'status' => 'seen', 'items' => $items, 'known' => array_column($items, 'c')])->assertOk()->json('order');
        $this->assertCount(3, $o['items'], 'الفرع بعت قبل ما يشوف الزيادة التانية فهي فضلت');

        // خرج مع الطيار ← ممنوع يزوّد
        $hq('POST', '/cloud/web/order', ['id' => $so->remote_id, 'status' => 'out'])->assertOk();
        $this->postJson($this->shop('a', "/o/$code/add"), ['items' => [['i' => 1, 'q' => 1]]])->assertStatus(422);

        // الدعم: برقم الطلب والتليفون نفسه بس
        $this->postJson($this->shop('a', '/support'), ['order' => '2001', 'phone' => '01000000000', 'message' => 'فين الطلب'])->assertStatus(422);
        $this->postJson($this->shop('a', '/support'), ['order' => '2001', 'phone' => '01012345678', 'message' => 'فين الطلب'])->assertOk();
        $this->assertSame('c', json_decode(DB::table('web_orders')->value('messages'), true)[0]['from']);
    }

    public function test_search_ignores_alef_taa_yaa_forms_and_suggests_while_typing(): void
    {
        config(['license.store_enabled' => true]);
        foreach ([[10, 'جبنة رومي أبيض'], [11, 'حبة البركة إيراني'], [12, 'عسل 100% طبيعى'], [13, 'زيت أبيض']] as [$id, $name]) {
            DB::table('cloud_items')->insert(['store_uuid' => 'sa', 'local_id' => $id, 'name' => $name, 'qty' => 5, 'retail_price' => 10, 'online' => true, 'category' => 'ألبان', 'created_at' => now(), 'updated_at' => now()]);
        }
        $names = fn ($q) => collect($this->getJson($this->shop('a', '/suggest?q=' . urlencode($q)))->assertOk()->json('items'))->pluck('name')->all();
        $this->assertSame(['جبنة رومي أبيض'], $names('جبنه ابيض'), 'ة = ه و أ = ا، والكلمتين في أي مكان');
        $this->assertSame(['حبة البركة إيراني'], $names('حبه البركه ايراني'));
        $this->assertSame(['عسل 100% طبيعى'], $names('طبيعي'), 'ى = ي');
        $this->assertSame([], $names('100_'), '% و _ حروف عادية مش wildcard');
        $this->assertSame('زيت أبيض', $names('زيت')[0], 'اللي بيبدأ بالكلمة الأول');
        $this->assertEqualsCanonicalizing(['زيت أبيض', 'جبنة رومي أبيض'], $names('ابيض'));
        $this->assertSame(['ألبان'], $this->getJson($this->shop('a', '/suggest?q=البان'))->json('cats'));
        $this->assertSame([], $names('سري'), 'الصنف المخفي ما يظهرش');
        $this->get($this->shop('a', '/products?q=' . urlencode('جبنه')))->assertOk()->assertSee('جبنة رومي أبيض')->assertSee('ممكن يعجبك كمان');
        $sim = collect($this->getJson($this->shop('a', '/suggest?q=' . urlencode('جبنه')))->json('similar'))->pluck('name');
        $this->assertCount(3, $sim, 'مشابه من نفس القسم'); $this->assertNotContains('جبنة رومي أبيض', $sim, 'من غير اللي اتلقى');
    }

    public function test_previous_orders_show_only_this_shops_codes(): void
    {
        config(['license.store_enabled' => true]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $code = $this->postJson($this->shop('a', '/checkout'), ['name' => 'منى', 'phone' => '01012345678', 'address' => 'شارع 9', 'zone' => 'b7', 'items' => [['i' => 1, 'q' => 2]]])->assertOk()->json('code');
        $this->get($this->shop('a', '/orders'))->assertOk()->assertSee('طلباتي السابقة');
        $o = $this->postJson($this->shop('a', '/orders/lookup'), ['codes' => [$code, 'zzzzzzzzzz']])->assertOk()->json('orders');
        $this->assertEquals([1, 'new', 1, 2], [count($o), $o[0]['status'], $o[0]['items'][0]['i'], $o[0]['items'][0]['q']]);
        $this->assertSame([], $this->postJson($this->shop('b', '/orders/lookup'), ['codes' => [$code]])->json('orders'), 'كود متجر تاني ما يرجّعش حاجة');
        $this->postJson($this->shop('a', '/orders/lookup'), ['codes' => ["x' OR 1"]])->assertStatus(422);
        $this->postJson($this->shop('a', '/orders/lookup'), ['codes' => array_fill(0, 31, $code)])->assertStatus(422);
    }

    public function test_owner_activates_website_edits_unique_subdomain_sees_stats_and_copies_a_look(): void
    {
        \App\Support\Hq::seed();
        \Illuminate\Support\Facades\Storage::fake('public');
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];
        $p = 'http://localhost/' . config('license.portal'); // بعد طلب على دومين المتجر الاختبار بيفضل على نفس الدومين
        $id = DB::table('hq_stores')->insertGetId(['name' => 'التقوى', 'fingerprint' => 'fp3', 'plan' => 'yearly', 'tier' => 'cloud_pro', 'store_uuid' => 'sc', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->withSession($hq)->post("$p/stores/$id", ['do' => 'website', 'months' => 1])->assertSessionHas('ok', fn ($m) => str_contains($m, "shop$id."));
        $shop = DB::table('web_shops')->where('store_uuid', 'sc')->first();
        $this->assertSame("shop$id", $shop->slug);
        $this->withSession($hq)->post("$p/stores/$id", ['do' => 'website', 'months' => 1]);
        $this->assertSame(1, DB::table('web_shops')->where('store_uuid', 'sc')->count()); // التجديد ما بيعملش متجر تاني

        foreach (['shopa' => 'متاخد', 'www' => 'محجوز', 'Bad Slug' => 'حروف', 'a' => 'حروف'] as $bad => $why) {
            $this->withSession($hq)->post("$p/shops/{$shop->id}", ['do' => 'slug', 'slug' => $bad])->assertSessionHas('err', fn ($m) => str_contains($m, $why));
        }
        $this->withSession($hq)->post("$p/shops/{$shop->id}", ['do' => 'slug', 'slug' => 'altaqwa'])->assertSessionHas('ok');
        config(['license.store_enabled' => true]);
        $this->get('http://altaqwa.nextstoreapp.com/')->assertOk()->assertSee('المتجر بيتجهّز'); // متجر فاضي = الشكل المرسوم
        DB::table('web_orders')->insert(['store_uuid' => 'sc', 'code' => 'abcdefghij', 'name' => 'x', 'phone' => '01000000000', 'address' => 'xxxxx', 'items' => '[]', 'subtotal' => 50, 'total' => 50, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);
        $this->withSession($hq)->get("$p/shops")->assertOk()->assertSee('altaqwa')->assertSee('?preview=' . WebShop::previewKey('altaqwa'), false)
            ->assertViewHas('shops', fn ($rows) => $rows->firstWhere('s.slug', 'altaqwa')->today === 1);

        // نسخ الشكل: اللوجو والبانر والأقسام، والأصناف بالباركود من المكتبة، والمناطق بتاعة المتجر نفسه ما تتلمسش
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        foreach (['web/sa/logo.png', 'web/sa/b/0.png', 'web/sa/c/x.png', 'web/sa/p/1.png'] as $f) $disk->put($f, 'img');
        DB::table('web_shops')->where('store_uuid', 'sa')->update(['logo' => 'web/sa/logo.png', 'settings' => json_encode(['color' => '#016f2b', 'banners' => [['image' => 'web/sa/b/0.png', 'title' => 'خصم']], 'zones' => [['key' => 'b7', 'on' => false]]])]);
        DB::table('web_shops')->where('store_uuid', 'sc')->update(['settings' => json_encode(['zones' => [['key' => 'b1', 'on' => true, 'fee' => 9]]])]);
        DB::table('web_categories')->insert(['store_uuid' => 'sa', 'name' => 'بقالة', 'image' => 'web/sa/c/x.png', 'sort' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_items')->where('store_uuid', 'sa')->where('local_id', 1)->update(['barcode' => '000149']);
        DB::table('web_items')->insert(['store_uuid' => 'sa', 'local_id' => 1, 'image' => 'web/sa/p/1.png', 'description' => 'رز مصري', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('cloud_items')->insert(['store_uuid' => 'sc', 'local_id' => 50, 'name' => 'رز فرط', 'barcode' => '149', 'qty' => 3, 'retail_price' => 30, 'category' => 'بقالة', 'created_at' => now(), 'updated_at' => now()]);
        $src = DB::table('web_shops')->where('store_uuid', 'sa')->value('id');
        $this->withSession($hq)->post("$p/shops/{$shop->id}", ['do' => 'copy', 'from' => $src])->assertSessionHas('ok', fn ($m) => str_contains($m, '1 بانر') && str_contains($m, '1 صنف'));
        $c = DB::table('web_shops')->find($shop->id); $set = WebShop::settings($c);
        $this->assertSame('#016f2b', $set['color']);
        $this->assertSame('b1', $set['zones'][0]['key']);
        $disk->assertExists([$c->logo, $set['banners'][0]['image'], DB::table('web_categories')->where('store_uuid', 'sc')->value('image')]);
        $w = DB::table('web_items')->where('store_uuid', 'sc')->where('local_id', 50)->first();
        $this->assertSame('رز مصري', $w->description); $this->assertEquals(1, $w->published);
        $this->assertSame('بقالة', $w->category); // قسم المكتبة على الموقع، وقسم الفرع زي ما هو
        DB::table('cloud_items')->where('store_uuid', 'sc')->where('local_id', 50)->update(['category' => 'سايب']);
        $this->get('http://altaqwa.nextstoreapp.com/')->assertSee('رز فرط')->assertSee('خصم')->assertSee('/c/' . rawurlencode('بقالة'), false)->assertDontSee('/c/' . rawurlencode('سايب'), false);
        $this->get('http://altaqwa.nextstoreapp.com/c/' . rawurlencode('بقالة'))->assertSee('رز فرط');

        $this->flushSession();
        $this->post("$p/shops/{$shop->id}", ['do' => 'slug', 'slug' => 'hack'])->assertRedirect(); // من غير دخول المالك
        $this->assertSame('altaqwa', DB::table('web_shops')->find($shop->id)->slug);
    }

    public function test_store_is_shareable_and_searchable_with_logo_icon_sitemap_and_cheap_weights_shown_bigger(): void
    {
        config(['license.store_enabled' => true]); \Illuminate\Support\Facades\Storage::fake('public');
        $logo = imagecreatetruecolor(600, 150); imagefill($logo, 0, 0, imagecolorallocate($logo, 255, 255, 255));
        imagefilledellipse($logo, 520, 75, 140, 140, imagecolorallocate($logo, 0, 120, 40)); imagefilledrectangle($logo, 40, 60, 400, 100, imagecolorallocate($logo, 150, 140, 20));
        ob_start(); imagepng($logo); \Illuminate\Support\Facades\Storage::disk('public')->put('web/sa/logo.png', ob_get_clean());
        DB::table('web_shops')->where('slug', 'shopa')->update(['logo' => 'web/sa/logo.png', 'settings' => json_encode(['seo_names' => 'عطارة أولاد الشيخ، عطارة التقوى'])]);
        DB::table('cloud_items')->insert(['store_uuid' => 'sa', 'local_id' => 9, 'name' => 'ملح', 'qty' => 9, 'retail_price' => 20, 'online' => true, 'unit' => 'كيلو', 'category' => 'بقالة', 'created_at' => now(), 'updated_at' => now()]);

        $home = $this->get($this->shop('a'))->assertOk()->assertSee('og:image', false)->assertSee('"@type":"Store"', false)->assertSee('عطارة أولاد الشيخ', false)
            ->assertSee('/manifest.webmanifest', false)->assertDontSee('noindex', false)->getContent();
        preg_match('#rel="icon" type="image/png" href="([^"]+)"#', $home, $m);
        $icon = imagecreatefromstring(\Illuminate\Support\Facades\Storage::disk('public')->get(substr($m[1], strlen('/storage/'))));
        $this->assertSame([512, 512], [imagesx($icon), imagesy($icon)]);
        $this->assertSame(0, (imagecolorat($icon, 256, 256) >> 16) & 255); // الأيقونة = الدايرة الخضرا بس (مش الكلام)

        $this->get($this->shop('a', '/p/2'))->assertSee('og:type" content="product', false)->assertSee('"@type":"Product"', false);
        $this->get($this->shop('a', '/robots.txt'))->assertSee('Sitemap: http://shopa.nextstoreapp.com/sitemap.xml')->assertSee('Disallow: /cart');
        $this->get($this->shop('a', '/sitemap.xml'))->assertSee('/p/1')->assertSee('/p/2')->assertDontSee('/p/3');
        $ix = $this->getJson($this->shop('a', '/search-index'))->assertOk()->json('items');
        $this->assertEqualsCanonicalizing(['رز', 'بن', 'خلصان', 'ملح'], array_column($ix, 'name')); // المنشور بس (مش "سري")
        $this->assertSame('بقالة', $ix[0]['cat']);
        $this->getJson($this->shop('a', '/manifest.webmanifest'))->assertJsonPath('name', 'متجر shopa')->assertJsonPath('display', 'standalone');
        $this->assertSame([1.0, 0.25, 0.05], [WebShop::showQty(20, .05), WebShop::showQty(100, .05), WebShop::showQty(1000, .05)]);
        $this->get($this->shop('a', '/products'))->assertSee('20.00 <i>ج.م</i></b><em>كيلو', false);
        config(['license.store_enabled' => false]);
        $this->get($this->shop('a', '/?preview=' . WebShop::previewKey('shopa')))->assertSee('noindex', false);
    }

    /** شيل الخلفية: الصورة بتروح لخدمة Python وبترجع معاينة (ولو الخدمة واقفة رسالة واضحة)، والصور المقترحة اللي اتجابت قبل كده ما بتتدوّرش تاني */
    public function test_products_cutout_preview_and_saved_suggestions(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        \Illuminate\Support\Facades\Storage::fake('public');
        $mid = DB::table('hq_merchants')->insertGetId(['name' => 'تاجر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('hq_stores')->where('store_uuid', 'sa')->update(['merchant_id' => $mid, 'tier' => 'cloud_pro', 'status' => 'active', 'sync_api_token' => 'tok-sa']);
        DB::table('cloud_users')->insert(['merchant_id' => $mid, 'name' => 'boss', 'username' => 'boss', 'password' => bcrypt('secret1'), 'role' => 'owner', 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->post('/cloud/login', ['username' => 'boss', 'password' => 'secret1']);
        $file = fn () => \Illuminate\Http\UploadedFile::fake()->image('p.jpg', 900, 600);

        $mode = 'ok'; // الخدمة: شغالة ← مش لاقية منتج ← ممنوع تتكلم (البحث)
        \Illuminate\Support\Facades\Http::fake(function ($req) use (&$mode) {
            if ($mode === 'none') throw new \RuntimeException('ما ينفعش يدوّر تاني');
            if ($mode === 'empty') return \Illuminate\Support\Facades\Http::response('ما لقيتش منتج واضح في الصورة', 422);
            return \Illuminate\Support\Facades\Http::response(str_contains($req->url(), 'keep=1') ? 'KEEP' : 'JPEGBYTES', 200);
        });
        $this->post('/cloud/api/store/products/cutout', ['file' => $file()], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('image', 'data:image/jpeg;base64,' . base64_encode('JPEGBYTES'));
        $this->post('/cloud/api/store/products/cutout', ['file' => $file(), 'keep' => 1], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('image', 'data:image/jpeg;base64,' . base64_encode('KEEP'));
        $this->withToken('tok-sa')->post('http://localhost/api/cloud/web/products-cutout', ['file' => $file()], ['Accept' => 'application/json'])->assertOk(); // الفرع

        $mode = 'empty';
        $this->post('/cloud/api/store/products/cutout', ['file' => $file()], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonPath('message', 'ما لقيتش منتج واضح في الصورة');

        DB::table('web_ai')->insert(['store_uuid' => 'sa', 'local_id' => 3, 'candidates' => json_encode([['src' => 'مكتبتنا', 'title' => 'x']]), 'best' => 0, 'ok' => 1, 'searches' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $mode = 'none';
        $this->postJson('/cloud/api/store/products/ai', ['id' => 3])->assertOk()->assertJsonCount(1, 'ai.cands');
        $this->assertSame(1, (int) DB::table('web_ai')->where('local_id', 3)->value('searches'));
    }
}
