<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        DB::table('items')->insert(['uuid' => (string) Str::uuid(), 'name' => 'أرز', 'barcode' => '111', 'qty' => 10, 'last_buy_price' => 40, 'avg_cost' => 40, 'retail_price' => 50, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function asManager(): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'branch_admin', 'permissions' => ['inventory.items', 'inventory.categories']]]);
    }

    public function test_import_adds_new_items_and_stock_at_cost_and_updates_existing_by_barcode(): void
    {
        $rows = [['name' => 'سكر', 'barcode' => '222', 'category' => 'بقالة', 'unit' => 'كيلو', 'qty' => 20, 'buy_price' => 30, 'retail_price' => 36]];
        for ($i = 1; $i <= 30; $i++) {
            $rows[] = ['name' => "صنف {$i}", 'qty' => 2, 'buy_price' => 5, 'retail_price' => 7];
        }
        $rows[] = ['name' => 'أرز ممتاز', 'barcode' => '111', 'qty' => 10, 'buy_price' => 46, 'retail_price' => 55];

        $this->asManager()->postJson('/api/inventory/import-items/process', ['rows' => $rows, 'qtyMode' => 'add', 'batch' => '1'])
            ->assertOk()->assertJson(['created' => 31, 'updated' => 1]);

        $sugar = DB::table('items')->where('barcode', '222')->first();
        $this->assertSame(20.0, (float) $sugar->qty);
        $this->assertSame(30.0, (float) $sugar->avg_cost);
        $this->assertSame('بقالة', DB::table('categories')->where('id', $sugar->category_id)->value('name'));
        $this->assertSame(0, (int) $sugar->is_published_online);
        $this->assertSame(1, DB::table('item_movements')->where('item_id', $sugar->id)->where('ref_no', 'IMP-1')->where('in_qty', 20)->count());

        $rice = DB::table('items')->where('barcode', '111')->first();
        $this->assertSame('أرز ممتاز', $rice->name);
        $this->assertSame(20.0, (float) $rice->qty);
        $this->assertSame(43.0, (float) $rice->avg_cost); // (10×40 + 10×46) / 20
        $this->assertSame(55.0, (float) $rice->retail_price);

        // صنف من غير باركود بياخد باركود تلقائي، والاستيراد التاني بنفس الاسم يحدّث مش يكرر
        $this->assertSame(1, DB::table('items')->where('name', 'صنف 1')->count());
        $this->asManager()->postJson('/api/inventory/import-items/process', ['rows' => [['name' => 'صنف 1', 'qty' => 5], ['name' => 'بدون اسم', 'qty' => 1], ['name' => 'بدون اسم', 'qty' => 2]], 'qtyMode' => 'set'])->assertOk()->assertJson(['created' => 3, 'updated' => 0]);
        $this->assertSame(2, DB::table('items')->where('name', 'صنف 1')->count()); // كل سطر من غير باركود صنف لوحده (مفيش دمج بالاسم)
        $this->assertSame(2, DB::table('items')->where('name', 'بدون اسم')->count());
    }

    public function test_bulk_set_category_moves_selected_items(): void
    {
        $cat = DB::table('categories')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '050', 'name' => 'منظفات', 'created_at' => now(), 'updated_at' => now()]);
        $ids = DB::table('items')->pluck('id')->all();
        $this->asManager()->postJson('/api/inventory/items/set-category', ['ids' => $ids, 'categoryId' => $cat])->assertOk()->assertJson(['updated' => count($ids)]);
        $this->assertSame(count($ids), DB::table('items')->where('category_id', $cat)->count());
        $this->asManager()->get('/inventory/categories/assign')->assertOk()->assertSee('توزيع الأصناف على التصنيفات');
        $this->asManager()->get('/inventory/import-items')->assertOk();
    }

    /** الكمية بتدخل زي ما هي في الملف (سالب/صفر)، والباركود اللي متسجل عبوة لصنف تاني ما بيوقعش السطر (بيتسجل بباركود جديد) */
    public function test_import_keeps_negative_quantities_and_never_drops_rows(): void
    {
        DB::table('items')->where('barcode', '111')->update(['sub_units' => json_encode([['name' => 'كرتونة', 'factor' => 10, 'barcode' => '999', 'price' => 0]])]);
        $r = $this->asManager()->postJson('/api/inventory/import-items/process', ['qtyMode' => 'add', 'rows' => [
            ['name' => 'كمون', 'barcode' => '333', 'qty' => -4, 'buy_price' => 10],
            ['name' => 'فلفل', 'barcode' => '444', 'qty' => 0],
            ['name' => 'شطة', 'barcode' => '999', 'qty' => 3],
        ]])->assertOk()->json();
        $this->assertSame(3, $r['created']);
        $this->assertEquals(-4, (float) DB::table('items')->where('barcode', '333')->value('qty'));
        $this->assertEquals(0, (float) DB::table('items')->where('barcode', '444')->value('qty'));
        $chili = DB::table('items')->where('name', 'شطة')->first();
        $this->assertNotSame('999', $chili->barcode, 'باركود العبوة بتاع صنف تاني ما يتكررش');
        $this->assertEquals(3, (float) $chili->qty);
    }

    /** كل سطر في ملف العملاء بيبقى عميل: الأسماء المتكررة والكود المتكرر في الملف ما بيدمجوش */
    public function test_customer_import_keeps_every_row(): void
    {
        $rows = [['code' => '001', 'name' => 'أحمد'], ['code' => '002', 'name' => 'أحمد'], ['name' => 'أحمد'], ['name' => 'أحمد', 'phone' => '0100'], ['code' => '001', 'name' => 'محمود'], ['name' => 'بدون اسم', 'phone' => '011']];
        $this->asManager()->postJson('/api/tools/import-customers-process', ['rows' => $rows])->assertOk()->assertJson(['count' => 6]);
        $this->assertSame(6, DB::table('customers')->count());
        $this->assertSame(6, DB::table('customers')->distinct()->count('code'));
        $this->asManager()->postJson('/api/tools/import-customers-process', ['rows' => [['code' => '002', 'name' => 'أحمد الجديد', 'phone' => '0155']]])->assertOk();
        $this->assertSame(6, DB::table('customers')->count()); // نفس الكود ← تحديث مش تكرار
        DB::table('customers')->where('code', '002')->update(['balance' => 77, 'balance_type' => 'debit']);
        $this->asManager()->postJson('/api/tools/import-customers-process', ['rows' => [['code' => '002', 'name' => 'أحمد', 'balance' => 5]]])->assertOk();
        $this->assertEquals(77, DB::table('customers')->where('code', '002')->value('balance')); // إعادة الاستيراد ما بتغيّرش رصيد عميل موجود
    }

    public function test_supplier_import_keeps_every_row_and_cash_supplier_once(): void
    {
        $rows = [['code' => '001', 'name' => 'نوبي'], ['code' => '002', 'name' => 'نوبي'], ['name' => 'نوبي'], ['name' => 'مورد نقدي']];
        $before = DB::table('suppliers')->count();
        $this->asManager()->postJson('/api/tools/import-suppliers-process', ['rows' => $rows])->assertOk();
        $this->assertSame($before + 3, DB::table('suppliers')->count()); // التلاتة نوبي، والنقدي ما اتكررش
        $this->assertSame(1, DB::table('suppliers')->where('is_system', true)->count());
    }

    public function test_manual_customer_balance_edit_is_a_settlement_and_keeps_history(): void
    {
        $id = DB::table("customers")->insertGetId(["uuid" => (string) Str::uuid(), "code" => "900", "name" => "عميل", "phone1" => "1", "opening_balance" => -500, "balance" => 500, "balance_type" => "credit", "created_at" => now(), "updated_at" => now()]);
        $r = $this->withSession(["pos_user" => ["id" => 1, "full_name" => "مدير", "role" => "branch_admin", "permissions" => ["customers.manage"]]])
            ->postJson("/api/customers/$id/set-balance", ["side" => "debit", "amount" => 500])->assertOk()->json();
        $this->assertSame("debit", $r["balanceType"]);
        $this->assertEquals(500, $r["balance"]);
        $tx = DB::table("customer_transactions")->where("customer_id", $id)->first();
        $this->assertSame("settlement", $tx->type);
        $this->assertStringContainsString("كان له 500.00", $tx->note);
        $this->assertSame(1, DB::table("security_alerts")->where("type", "customer_balance_edit")->count());
    }

    public function test_price_edit_mode_can_be_switched_from_inventory(): void
    {
        $this->asManager()->getJson("/api/inventory/price-edit-mode")->assertOk()->assertJson(["mode" => "selected"]);
        foreach (["all", "none", "selected"] as $m) {
            $this->asManager()->postJson("/api/inventory/price-edit-mode", ["mode" => $m])->assertOk()->assertJson(["mode" => $m]);
        }
        $this->asManager()->postJson("/api/inventory/price-edit-mode", ["mode" => "x"])->assertStatus(422);
    }

    public function test_embedded_item_form_is_light_and_has_next_barcode(): void
    {
        DB::table("items")->insert(["uuid" => (string) Str::uuid(), "name" => "قديم", "barcode" => "1000005", "qty" => 1, "created_at" => now(), "updated_at" => now()]);
        $id = DB::table("items")->where("barcode", "111")->value("id");
        $this->asManager()->get("/inventory/items?embed=1&new=")->assertOk()->assertSee("1000006", false)->assertDontSee("قديم");
        $this->asManager()->get("/inventory/items?embed=1&edit=$id")->assertOk()->assertSee("أرز")->assertDontSee("قديم");
    }
}
