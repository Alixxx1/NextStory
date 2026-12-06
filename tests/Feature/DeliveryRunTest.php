<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Drawer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeliveryRunTest extends TestCase
{
    private int $shiftId;
    private int $itemId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shiftId = DB::table('pos_shifts')->insertGetId([
            'uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(), 'opening_cash' => 0,
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'كاشير', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->itemId = DB::table('items')->insertGetId([
            'uuid' => (string) Str::uuid(), 'name' => 'كمون', 'barcode' => '111', 'qty' => 100,
            'last_buy_price' => 40, 'avg_cost' => 40, 'retail_price' => 50, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function user(): self
    {
        return $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'سارة', 'role' => 'branch_admin', 'permissions' => ['*'], 'shift_id' => $this->shiftId]]);
    }

    private function sale(string $type, int $qty, string $zone = ''): array
    {
        $total = 50 * $qty;
        $out = $this->user()->postJson('/api/pos/invoices/store', [
            'requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => $type, 'customerZone' => $zone,
            'priceTier' => 'retail', 'paymentType' => 'cash', 'paymentMethod' => 'cash',
            'storeSubTotal' => $total, 'storeNetTotal' => $total, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0,
            'total' => $total, 'paidAmount' => $total, 'dueAmount' => 0,
            'items' => [['itemId' => $this->itemId, 'name' => 'كمون', 'barcode' => '111', 'buyPrice' => 0, 'price' => 50, 'quantity' => $qty, 'quantityType' => 'piece', 'total' => $total, 'isExternal' => false]],
        ])->assertOk()->json();
        return ['no' => (string) $out['invoiceNumber'], 'id' => DB::table('sales_invoices')->where('order_no', $out['invoiceNumber'])->value('id')];
    }

    public function test_dispatch_records_rider_commission_as_drawer_expense(): void
    {
        $rider = $this->user()->postJson('/api/pos/riders/save', ['name' => 'وليد', 'phone' => '01000000000', 'default_commission' => 5])->assertOk()->json('rider.id');
        $a = $this->sale('توصيل', 2);
        DB::table('delivery_zones')->insert(['uuid' => (string) Str::uuid(), 'name' => 'ع', 'fee' => 10, 'rider_commission' => 7, 'created_at' => now(), 'updated_at' => now()]);
        $b = $this->sale('توصيل', 4, 'ع');
        $pickup = $this->sale('استلام', 1);
        $this->user()->getJson('/api/orders/last')->assertOk()->assertJsonPath('order.orderNo', $pickup['no']); // Ctrl+F1

        // كود الطيار من الرسيت بكيبورد إنجليزي أو عربي
        $this->user()->getJson('/api/pos/dispatch/order?code=d' . $a['no'])->assertOk()->assertJsonPath('order.collect', 100);
        $this->user()->getJson('/api/pos/dispatch/order?code=ي' . $b['no'])->assertOk()->assertJsonPath('order.total', 200)->assertJsonPath('order.zoneCommission', 7);
        $this->user()->getJson('/api/pos/dispatch/order?code=d' . $pickup['no'])->assertStatus(422);
        // كود الطيار الجديد أرقام بس (99 + الرقم 8 خانات) والقديم من غير d (القارئ شاله)
        $this->user()->getJson('/api/pos/dispatch/order?code=99' . str_pad($a['no'], 8, '0', STR_PAD_LEFT))->assertOk()->assertJsonPath('order.collect', 100);
        $this->user()->getJson('/api/pos/dispatch/order?code=[' . $a['no'])->assertOk();

        $this->user()->getJson('/api/pos/dispatch/pending')->assertOk()->assertJsonCount(2, 'orders');
        $drawerBefore = Drawer::expected(DB::table('pos_shifts')->find($this->shiftId));
        $profitBefore = $this->user()->getJson('/api/reports/comprehensive-data')->json('profits');
        $this->user()->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => [['id' => $a['id'], 'commission' => 5], ['id' => $b['id'], 'commission' => 10]]])
            ->assertOk()->assertJsonPath('net', 285)->assertJsonPath('commission', 15)
            ->assertJsonPath('run.ordersCount', 2)->assertJsonPath('run.collectTotal', 300)->assertJsonCount(2, 'run.orders'); // بيانات كشف الطيار المطبوع

        // العمولة مصروف تشغيل: بتقلل صافي الربح بنفس قيمتها
        $profitAfter = $this->user()->getJson('/api/reports/comprehensive-data')->json('profits');
        $this->assertEquals($profitBefore['nonCapitalExpenses'] + 15, $profitAfter['nonCapitalExpenses']);
        $this->assertEquals($profitBefore['netProfit'] - 15, $profitAfter['netProfit']);

        $this->assertDatabaseHas('expenses', ['item_name' => 'عمولة طيار', 'amount' => 15, 'source' => 'الدرج']);
        $this->assertEquals($drawerBefore - 15, Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)));
        $this->assertSame('وليد', DB::table('sales_invoices')->where('id', $a['id'])->value('courier_name'));

        // نفس الطلب ما يتسلمش مرتين
        $this->user()->getJson('/api/pos/dispatch/order?code=' . $a['no'])->assertStatus(422)->assertJsonFragment(['message' => 'الطلب ده اتسلّم قبل كده للطيار وليد.']);
        $this->user()->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => [['id' => $a['id']]]])->assertStatus(422);

        $this->user()->getJson('/api/pos/dispatch/runs?rider_id=' . $rider)->assertOk()
            ->assertJsonPath('runs.0.ordersCount', 2)->assertJsonPath('runs.0.net', 285)->assertJsonCount(2, 'runs.0.orders');
        $this->user()->getJson('/api/pos/dispatch/pending')->assertOk()->assertJsonCount(0, 'orders');
        $this->user()->get('/admin/riders')->assertOk()->assertSee('الطيارين');
    }

    public function test_runs_report_summary_filters_by_rider_day_and_shift(): void
    {
        $run = fn (int $rider, string $name, string $at, int $orders, int $shift) => DB::table('delivery_runs')->insert(['run_no' => random_int(1, 9999), 'rider_id' => $rider, 'rider_name' => $name, 'shift_id' => $shift,
            'orders_count' => $orders, 'orders_total' => $orders * 100, 'collect_total' => $orders * 100, 'commission_total' => $orders * 5, 'net_total' => $orders * 95, 'created_by' => 'x', 'created_at' => $at, 'updated_at' => $at]);
        foreach ([1 => 'وليد', 2 => 'كريم'] as $id => $n) DB::table('delivery_riders')->insert(['id' => $id, 'name' => $n, 'created_at' => now(), 'updated_at' => now()]);
        $run(1, 'وليد', '2026-11-01 23:30:00', 3, 7);
        $run(1, 'وليد', '2026-11-02 00:30:00', 2, $this->shiftId);
        $run(2, 'كريم', '2026-11-02 10:00:00', 9, $this->shiftId);
        $get = fn (string $q) => $this->user()->getJson('/api/pos/dispatch/runs?' . $q)->assertOk();
        $get('')->assertJsonCount(2, 'summary')->assertJsonPath('summary.0.name', 'كريم')->assertJsonPath('summary.1.orders', 5)->assertJsonPath('summary.1.net', 475)->assertJsonPath('more', false);
        $get('rider_id=1')->assertJsonCount(1, 'summary')->assertJsonCount(2, 'days')->assertJsonPath('days.0.day', '2026-11-01');
        $get('from=2026-11-02&to=2026-11-02')->assertJsonCount(2, 'runs');
        $get('date=2026-11-01')->assertJsonCount(1, 'runs')->assertJsonPath('summary.0.commission', 15);
        $get('shift=open&rider_id=1')->assertJsonPath('summary.0.orders', 2);
    }

    /** الطلعات: رقم لكل طيار في يومه، والبحث برقم الطلب أو كود الطيار المطبوع */
    public function test_runs_are_numbered_per_rider_per_day_and_searchable_by_order(): void
    {
        $rider = $this->user()->postJson('/api/pos/riders/save', ['name' => 'إسلام', 'default_commission' => 5])->assertOk()->json('rider.id');
        $a = $this->sale('توصيل', 1); $b = $this->sale('توصيل', 1); $c = $this->sale('توصيل', 1);
        $this->user()->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => [['id' => $a['id']], ['id' => $b['id']]]])->assertOk();
        $this->user()->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => [['id' => $c['id']]]])->assertOk();
        $runs = $this->user()->getJson('/api/pos/dispatch/runs?date=' . now()->toDateString())->assertOk()->json('runs');
        $this->assertSame([2, 1], array_column($runs, 'trip'));
        $find = fn ($q) => $this->user()->getJson('/api/pos/dispatch/runs?order=' . $q)->assertOk()->json('runs');
        $this->assertSame([1], array_column($find($b['no']), 'trip'));
        $this->assertSame([2], array_column($find('99' . str_pad($c['no'], 8, '0', STR_PAD_LEFT)), 'trip'));
        $this->assertSame([], $find('987654'));
    }

    /** الفاتورة برقمها بس: كان ممكن تتفتح فاتورة تانية الـ id بتاعها نفس الرقم */
    public function test_return_screen_opens_the_invoice_with_that_number_only(): void
    {
        $a = $this->sale('استلام', 1);
        $b = $this->sale('استلام', 2);
        DB::table('sales_invoices')->where('id', $a['id'])->update(['order_no' => '900']);
        DB::table('sales_invoices')->where('id', $b['id'])->update(['order_no' => (string) $a['id']]);
        $this->user()->getJson('/api/returns/invoice-details?invoice=' . $a['id'])->assertOk()->assertJsonPath('invoice.id', (int) $b['id']);
        $this->user()->getJson('/api/returns/invoice-details?invoice=777777')->assertStatus(404);
    }

    /** سند العميل برقمه بس: VCH-12 ما يمسحش سند تاني الـ id بتاعه 12 */
    public function test_deleting_a_customer_voucher_never_hits_another_one(): void
    {
        $c = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '1', 'name' => 'علي', 'phone1' => '010', 'created_at' => now(), 'updated_at' => now()]);
        $tx = fn (string $ref) => \App\Models\CustomerTransaction::create(['uuid' => (string) Str::uuid(), 'customer_id' => $c, 'type' => 'payment', 'ref_no' => $ref, 'amount' => 10, 'transaction_date' => now()->toDateString()])->id;
        $other = $tx('VCH-5000');
        $target = $tx('VCH-' . $other);
        $this->user()->deleteJson('/api/customers/payments/VCH-' . $other)->assertOk();
        $this->assertNotNull(\App\Models\CustomerTransaction::find($other));
        $this->assertNull(\App\Models\CustomerTransaction::find($target));
        $this->user()->deleteJson('/api/customers/payments/VCH-777')->assertStatus(404);
        $this->assertNotNull(\App\Models\CustomerTransaction::find($other));
    }

    /** سعر الشراء ما بيوصلش للكاشير العادي من أي مكان، والتكلفة في الفاتورة بتتحسب صح برضه */
    public function test_plain_cashier_never_receives_buy_price(): void
    {
        $as = fn (array $perms) => $this->withSession(['pos_user' => ['id' => 30, 'full_name' => 'كاشير', 'role' => 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId]]);
        $get = fn (array $perms, string $url) => $as($perms)->getJson($url);
        $cost = fn (array $perms) => [$get($perms, '/api/inventory/pos-items')->assertOk()->json('0.buyPrice'), collect($get($perms, '/api/pos/changes?since=' . urlencode(now()->toDateTimeString()))->json('items'))->pluck('buyPrice')->first()];
        $this->assertEquals([0, 0], $cost(['pos.sales', 'pos.credit', 'pos.edit_price']));
        foreach (['pos.cost', 'purchases.manage', 'inventory.items'] as $p) $this->assertEquals([40, 40], $cost(['pos.sales', $p]));

        $html = $as(['pos.sales'])->get('/pos/sales')->assertOk()->getContent();
        $this->assertStringContainsString('const SEES_COST = false', $html);
        $this->assertStringNotContainsString('id="product-detail-buy-price"', $html);
        $this->assertStringContainsString('id="product-detail-buy-price"', $as(['pos.sales', 'pos.cost'])->get('/pos/sales')->getContent());
        foreach (['/inventory/items', '/inventory/movement', '/inventory/adjustments', '/inventory/orders', '/tools/stocktaking', '/api/inventory/movements/report', '/api/inventory/stocktaking/data'] as $url) $get(['pos.sales'], $url)->assertStatus(403);

        $as(['pos.sales'])->postJson('/api/pos/invoices/store', [
            'requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'customerZone' => '', 'priceTier' => 'retail', 'paymentType' => 'cash', 'paymentMethod' => 'cash',
            'storeSubTotal' => 100, 'storeNetTotal' => 100, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0, 'total' => 100, 'paidAmount' => 100, 'dueAmount' => 0,
            'items' => [['itemId' => $this->itemId, 'name' => 'كمون', 'barcode' => '111', 'buyPrice' => 0, 'price' => 50, 'quantity' => 2, 'quantityType' => 'piece', 'total' => 100, 'isExternal' => false]],
        ])->assertOk();
        $this->assertEquals(20, DB::table('sales_invoices')->orderByDesc('id')->value('profit_total'));
        $this->assertEquals(0, $get(['pos.sales', 'orders.archive'], '/api/orders/archive')->json('orders.0.cost'));
        $this->assertEquals(80, $get(['pos.sales', 'reports.comprehensive'], '/api/orders/archive')->json('orders.0.cost'));

        $get(['pos.sales'], "/api/pos/customer-prices/is-loss?item={$this->itemId}&price=39")->assertOk()->assertExactJson(['below' => true]);
        $get(['pos.sales'], "/api/pos/customer-prices/is-loss?item={$this->itemId}&price=41")->assertExactJson(['below' => false]);
    }

    /** تعديل سعر البيع: بباسورد/صلاحية في all، ولأي كاشير في free (المدير بس يفتحها)، ومقفول في none */
    public function test_price_edit_modes_for_cashiers(): void
    {
        $sell = fn (array $perms, float $price) => $this->withSession(['pos_user' => ['id' => 31, 'full_name' => 'كاشير', 'role' => 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId], 'pos_temp_authorized_permissions' => []])
            ->postJson('/api/pos/invoices/store', ['requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'customerZone' => '', 'priceTier' => 'retail', 'paymentType' => 'cash', 'paymentMethod' => 'cash',
                'storeSubTotal' => $price, 'storeNetTotal' => $price, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0, 'total' => $price, 'paidAmount' => $price, 'dueAmount' => 0,
                'items' => [['itemId' => $this->itemId, 'name' => 'كمون', 'barcode' => '111', 'buyPrice' => 0, 'price' => $price, 'quantity' => 1, 'quantityType' => 'piece', 'total' => $price, 'isExternal' => false]]]);
        $mode = fn (string $m) => \App\Support\SystemSettings::putMany(['price_edit_mode' => $m]);
        $mode('all');
        $sell(['pos.sales'], 45)->assertStatus(403)->assertJsonPath('permission', 'pos.edit_price');
        $sell(['pos.sales', 'pos.edit_price'], 45)->assertOk();
        $sell(['pos.sales', 'inventory.items'], 45)->assertOk(); // الشاشة كانت بتسمح والسيرفر يرفض
        $mode('free');
        $sell(['pos.sales'], 45)->assertOk();
        $mode('none');
        $sell(['pos.sales'], 45)->assertStatus(403);
        $sell(['pos.sales'], 50)->assertOk();

        $set = fn (string $role, array $perms) => $this->withSession(['pos_user' => ['id' => 32, 'full_name' => 'x', 'role' => $role, 'permissions' => $perms, 'shift_id' => $this->shiftId]])->postJson('/api/inventory/price-edit-mode', ['mode' => 'free']);
        $set('user', ['inventory.items'])->assertStatus(403);
        $set('branch_admin', ['*'])->assertOk()->assertJson(['mode' => 'free']);
    }
}
