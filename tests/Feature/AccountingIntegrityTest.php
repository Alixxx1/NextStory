<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Drawer;
use App\Support\Money;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountingIntegrityTest extends TestCase
{
    private int $shiftId;
    private int $itemId;
    private int $customerId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();

        $this->shiftId = DB::table('pos_shifts')->insertGetId([
            'uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'كاشير', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->itemId = DB::table('items')->insertGetId([
            'uuid' => (string) Str::uuid(), 'name' => 'أرز', 'barcode' => '111', 'qty' => 10,
            'last_buy_price' => 40, 'avg_cost' => 40, 'retail_price' => 50, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->customerId = DB::table('customers')->insertGetId([
            'uuid' => (string) Str::uuid(), 'code' => '001', 'name' => 'عميل آجل', 'phone1' => '010', 'balance' => 0, 'balance_type' => 'debit',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function as(array $permissions, string $role = 'user'): self
    {
        return $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'سارة', 'role' => $role, 'permissions' => $permissions, 'shift_id' => $this->shiftId]]);
    }

    private function sale(array $overrides = [], array $line = []): array
    {
        $line = array_merge(['itemId' => $this->itemId, 'name' => 'أرز', 'barcode' => '111', 'buyPrice' => 0, 'price' => 50, 'quantity' => 2, 'quantityType' => 'piece', 'total' => 100, 'isExternal' => false], $line);
        return array_merge([
            'requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام',
            'priceTier' => 'retail', 'paymentType' => 'cash', 'paymentMethod' => 'cash',
            'storeSubTotal' => $line['total'], 'storeNetTotal' => $line['total'], 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0,
            'total' => $line['total'], 'paidAmount' => $line['total'], 'dueAmount' => 0, 'items' => [$line],
        ], $overrides);
    }

    /** مرتجع من غير فاتورة: باركود الصنف أو الميزان في بحث الأرشيف يجيب الفواتير اللي فيها الصنف (نفس الوزن فوق) */
    public function test_archive_finds_invoices_by_item_or_scale_barcode(): void
    {
        $pepper = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'فلفل اسود', 'barcode' => '000405', 'unit' => 'كيلو', 'qty' => 5,
            'last_buy_price' => 100, 'avg_cost' => 100, 'retail_price' => 200, 'created_at' => now(), 'updated_at' => now()]);
        $w = fn ($q) => ['itemId' => $pepper, 'name' => 'فلفل اسود', 'barcode' => '000405', 'price' => 200, 'quantity' => $q, 'quantityType' => 'weight', 'total' => round($q * 200, 2)];
        $u = $this->as(['pos.sales', 'orders.view']);
        $u->postJson('/api/pos/invoices/store', $this->sale([], $w(0.5)))->assertOk();
        $u->postJson('/api/pos/invoices/store', $this->sale([], $w(0.25)))->assertOk();
        $u->postJson('/api/pos/invoices/store', $this->sale())->assertOk();
        $d = $u->getJson('/api/orders/archive?item=2000405002509')->assertOk()->json();
        $this->assertSame('فلفل اسود', $d['item_match']['name']);
        $this->assertEquals(0.25, $d['item_match']['weight']);
        $this->assertCount(2, $d['orders']);
        $this->assertTrue($d['orders'][0]['item_exact'], 'نفس الوزن الأول');
        $this->assertCount(1, $u->getJson('/api/orders/archive?item=111')->json('orders'));
        $this->assertNull($u->getJson('/api/orders/archive?item=999999999')->json('item_match'));
    }

    /** سجل المصروفات بالوردية: مصروف بعد 12 بالليل في وردية فتحت قبلها يظهر في الوردية (والتاريخ لوحده ما بيجيبوش) */
    public function test_expenses_log_by_shift_spans_midnight(): void
    {
        $this->travelTo(now()->setTime(23, 0));
        DB::table('pos_shifts')->where('id', $this->shiftId)->update(['started_at' => now()->subHour()]);
        $save = fn ($item) => $this->as(['*'], 'system_admin')->postJson('/api/expenses/save', ['date' => now()->toDateString(), 'accountName' => 'مصروفات تشغيل', 'departmentName' => 'عام', 'itemName' => $item, 'amount' => 10, 'source' => 'الدرج'])->assertOk();
        $save('قبل 12');
        $day = now()->toDateString();
        $this->travelTo(now()->addMinutes(90)); // 12:30 بالليل، الوردية لسه مفتوحة
        $save('بعد 12');
        $d = $this->as(['*'], 'system_admin')->getJson('/api/expenses/bootstrap?shift=open')->assertOk()->json();
        $this->assertSame((int) $this->shiftId, $d['shift']['id']);
        $this->assertEqualsCanonicalizing(['قبل 12', 'بعد 12'], array_column($d['initialExpenses'], 'itemName'));
        $this->assertSame(['قبل 12'], array_column($this->as(['*'], 'system_admin')->getJson("/api/expenses/bootstrap?from=$day")->json('initialExpenses'), 'itemName'));
        DB::table('pos_shifts')->update(['status' => 'closed', 'ended_at' => now()]);
        $this->assertNull($this->as(['*'], 'system_admin')->getJson('/api/expenses/bootstrap?shift=open')->json('shift'));
        $this->assertCount(2, $this->as(['*'], 'system_admin')->getJson('/api/expenses/bootstrap?shift=' . $this->shiftId)->json('initialExpenses'));
    }

    /** سعر دايم لعميل: بيتحفظ بصلاحية، السيرفر يقبله للعميل ده بس، وبيتحرك بنسبة تغيير السعر العادي، وتحذير لو أقل من التكلفة */
    public function test_customer_special_price_is_kept_follows_price_changes_and_warns_below_cost(): void
    {
        \App\Support\SystemSettings::putMany(['customer_prices_enabled' => true]);
        $other = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '002', 'name' => 'محمد', 'phone1' => '011', 'balance' => 0, 'balance_type' => 'debit', 'created_at' => now(), 'updated_at' => now()]);
        $body = ['customer_id' => $this->customerId, 'item_id' => $this->itemId, 'factor' => 1, 'price' => 45];
        $this->as(['pos.sales'])->postJson('/api/pos/customer-prices', $body)->assertForbidden(); // من غير صلاحية تعديل السعر
        $this->as(['pos.sales', 'pos.edit_price'])->postJson('/api/pos/customer-prices', $body)->assertOk();
        $line = ['price' => 45, 'quantity' => 2, 'total' => 90];
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل'], $line))->assertOk(); // عميله: مقبول من غير صلاحية
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $other, 'customerName' => 'محمد'], $line))->assertForbidden(); // عميل تاني: لأ
        DB::table('items')->where('id', $this->itemId)->update(['retail_price' => 60]); // السعر العادي زاد 20% ← سعره 54
        $p = $this->as(['pos.sales'])->getJson('/api/pos/customer-prices?customer=' . $this->customerId)->json('prices.0');
        $this->assertEquals([54, 60, false], [$p['price'], $p['normal'], $p['below']]);
        DB::table('items')->where('id', $this->itemId)->update(['avg_cost' => 56]);
        $low = $this->as(['purchases.manage'])->getJson('/api/pos/customer-prices/below-cost?items=' . $this->itemId)->json('rows');
        $this->assertSame('عميل آجل', $low[0]['customer']);
        \App\Support\SystemSettings::putMany(['customer_prices_enabled' => false]); // الميزة اتقفلت ← السعر الخاص ما يتقبلش
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل'], ['price' => 54, 'quantity' => 1, 'total' => 54]))->assertForbidden();
    }

    /** عميل ومورد = نفس الشخص: ربط بالمدير، صافي واحد، كشف موحّد آخره = الصافي، مقاصة ما بتغيرش الصافي، والحذف ممنوع وهو مربوط */
    public function test_customer_supplier_link_nets_balances_statement_and_settlement(): void
    {
        \App\Support\SystemSettings::putMany(['party_link_enabled' => true]);
        DB::table('customers')->where('id', $this->customerId)->update(['phone1' => '01012345678']);
        $mgr = fn () => $this->as(['*'], 'system_admin');
        $mgr()->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل', 'paymentType' => 'credit', 'paidAmount' => 0, 'dueAmount' => 100]))->assertOk(); // عليه 100
        $acc = $mgr()->getJson("/api/customers/{$this->customerId}/account-details")->assertOk()->json();
        $this->assertEquals([100, 100], [$acc['summary']['balance'], $acc['ledger']['balance']], 'كشف حساب العميل: آخر رصيد = رصيد العميل');
        $sid = $mgr()->postJson('/api/suppliers/save', ['contact' => 'أحمد للتوريدات', 'phone' => '01012345678', 'openingBalance' => 300, 'balanceType' => 'credit'])->assertOk()->json('supplier.id'); // ليه 300

        $d = $mgr()->getJson('/api/customers/party-links?suggest=1')->assertOk()->json();
        $this->assertSame([$this->customerId, (int) $sid], [$d['suggestions'][0]['customer']['id'], $d['suggestions'][0]['supplier']['id']], 'نفس التليفون = اقتراح');
        $this->as(['customers.manage'])->postJson('/api/customers/party-links', ['customer_id' => $this->customerId, 'supplier_id' => $sid])->assertForbidden();
        $l = $mgr()->postJson('/api/customers/party-links', ['customer_id' => $this->customerId, 'supplier_id' => $sid])->assertOk()->json('link');
        $this->assertEquals([100, 300, -200], [$l['customer']['balance'], $l['supplier']['balance'], $l['net']]);
        $mgr()->postJson('/api/customers/party-links', ['customer_id' => $this->customerId, 'supplier_id' => $sid])->assertStatus(422); // مربوط خلاص

        $st = $mgr()->getJson('/customers/party-statement?customer=' . $this->customerId)->assertOk()->json();
        $this->assertEquals(-200, $st['net'], 'آخر رصيد في الكشف = الصافي');

        $s = $mgr()->postJson("/api/customers/party-links/{$l['id']}/settle")->assertOk()->json('link'); // مقاصة 100
        $this->assertEquals([0, 200, -200], [$s['customer']['balance'], $s['supplier']['balance'], $s['net']]);
        $this->assertEquals(-200, $mgr()->getJson('/customers/party-statement?customer=' . $this->customerId)->json('net'));
        $mgr()->postJson("/api/customers/party-links/{$l['id']}/settle")->assertStatus(422); // مفيش حاجة تتقاص تاني

        $mgr()->postJson("/api/customers/{$this->customerId}/toggle-delete")->assertStatus(422);
        $mgr()->deleteJson("/api/suppliers/{$sid}")->assertStatus(422);
        $mgr()->deleteJson("/api/customers/party-links/{$l['id']}")->assertOk();
        $this->assertSame(0, DB::table('party_links')->count());

        // إضافة جديدة "عميل ومورد (حساب واحد)"
        $cid = $mgr()->postJson('/api/customers/save', ['name' => 'حسن', 'phone1' => '01100000000', 'alsoSupplier' => true])->assertOk()->json('customer.id');
        $this->assertNotNull($link = \App\Support\PartyLink::forCustomer((int) $cid));
        $this->assertSame('حسن', DB::table('suppliers')->find($link->supplier_id)->company);
    }

    public function test_money_allocation_always_sums_exactly(): void
    {
        $parts = Money::allocate(-1000, [3333, 3333, 3334]);
        $this->assertSame(-1000, array_sum($parts));
        $this->assertSame(1100, Money::roundInvoice(1075));
        $this->assertSame(1000, Money::roundInvoice(1049));
    }

    public function test_apis_require_login_and_tampered_price_or_discount_needs_manager(): void
    {
        $this->postJson('/api/pos/invoices/store', $this->sale())->assertUnauthorized();

        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale([], ['price' => 1, 'total' => 2]))
            ->assertForbidden();
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['discount' => 10, 'total' => 90, 'paidAmount' => 90]))
            ->assertForbidden();
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['total' => 5, 'paidAmount' => 5]))
            ->assertStatus(422);
        // سعر حر لصنف غير متاح تعديل سعره: مرفوض حتى مع الصلاحية، ومسموح بعد تفعيل الخيار على الصنف
        $free = $this->sale([], ['price' => 45, 'total' => 90]);
        $this->as(['pos.sales', 'pos.edit_price'])->postJson('/api/pos/invoices/store', $free)->assertForbidden();
        DB::table('items')->where('id', $this->itemId)->update(['allow_price_edit' => true]);
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $free)->assertForbidden();
        DB::table('items')->where('id', $this->itemId)->update(['allow_price_edit' => false]);
        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 10]);
    }

    public function test_sale_records_cashier_net_lines_cost_and_profit(): void
    {
        $this->as(['pos.sales', 'pos.discount'])->postJson('/api/pos/invoices/store', $this->sale(['discount' => 10, 'total' => 90, 'paidAmount' => 90]))->assertOk();

        $inv = DB::table('sales_invoices')->first();
        $this->assertSame('سارة', $inv->created_by);
        $this->assertEquals(90, $inv->net_value);
        $this->assertEquals(80, $inv->cost_total);
        $this->assertEquals(10, $inv->profit_total);
        $this->assertDatabaseHas('sales_invoice_items', ['net_total' => 90, 'cost' => 40]);
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 8]);
        $this->assertSame('1', $inv->order_no);
    }

    public function test_pack_barcode_sells_by_factor_from_same_stock_and_returns_it(): void
    {
        DB::table('items')->where('id', $this->itemId)->update(['qty' => 30]);
        $pack = ['name' => 'علبة', 'factor' => 12, 'barcode' => '999', 'price' => 560];
        $this->as(['pos.sales'])->postJson("/api/inventory/items/{$this->itemId}/units", $pack)->assertForbidden();
        $this->as(['inventory.items'])->postJson("/api/inventory/items/{$this->itemId}/units", $pack)->assertOk();
        $this->as(['inventory.items'])->postJson("/api/inventory/items/{$this->itemId}/units", ['barcode' => '111'] + $pack)->assertStatus(422); // باركود مستخدم

        $line = ['barcode' => '999', 'name' => 'أرز (علبة ×12)', 'price' => 560, 'quantity' => 2, 'total' => 1120];
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale([], ['price' => 500, 'total' => 1000] + $line))->assertForbidden(); // سعر العبوة اتغيّر
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale([], $line))->assertOk();

        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 6]); // 30 − 2×12
        $this->assertDatabaseHas('sales_invoice_items', ['unit_factor' => 12, 'cost' => 480, 'unit' => 'علبة']);
        $this->assertEquals(160, DB::table('sales_invoices')->value('profit_total')); // 1120 − 2×480

        $this->as(['pos.returns'])->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => DB::table('sales_invoice_items')->value('id'), 'quantity' => 1]]])->assertOk();
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 18]);
        $this->assertDatabaseHas('sales_returns', ['total' => 560, 'cost_total' => 480]);
    }

    public function test_return_refunds_net_price_after_discount_and_profit_drops_returned_cost(): void
    {
        $this->as(['pos.sales', 'pos.discount'])->postJson('/api/pos/invoices/store', $this->sale(['discount' => 10, 'total' => 90, 'paidAmount' => 90]))->assertOk();
        $lineId = DB::table('sales_invoice_items')->value('id');

        $this->as(['pos.sales'])->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $lineId, 'quantity' => 1]]])->assertForbidden();
        $this->as(['pos.returns'])->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $lineId, 'quantity' => 1]]])->assertOk();

        $this->assertDatabaseHas('sales_returns', ['total' => 45, 'cash_refund' => 45, 'cost_total' => 40, 'shift_id' => $this->shiftId, 'user_name' => 'سارة']);
        $inv = DB::table('sales_invoices')->first();
        $this->assertEquals(5, $inv->profit_total);
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 9]);
    }

    public function test_cancel_needs_manager_reason_and_reverses_stock_and_customer_balance(): void
    {
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل', 'paidAmount' => 30, 'dueAmount' => 70]))->assertForbidden(); // من غير صلاحية البيع آجل
        $this->as(['pos.sales', 'pos.credit'])->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل', 'paidAmount' => 30, 'dueAmount' => 70]))->assertOk();
        $this->assertDatabaseHas('customers', ['id' => $this->customerId, 'balance' => 70]);
        $invoiceId = DB::table('sales_invoices')->value('id');

        $this->as(['orders.archive'])->deleteJson("/api/orders/{$invoiceId}", ['reason' => 'خطأ إدخال'])->assertForbidden();
        $this->as(['orders.delete'])->deleteJson("/api/orders/{$invoiceId}", [])->assertStatus(422);
        $this->as(['orders.delete'])->deleteJson("/api/orders/{$invoiceId}", ['reason' => 'خطأ إدخال'])->assertOk();

        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 10]);
        $this->assertDatabaseHas('customers', ['id' => $this->customerId, 'balance' => 0]);
        $this->assertDatabaseHas('sales_invoices', ['id' => $invoiceId, 'cancel_reason' => 'خطأ إدخال', 'cancelled_shift_id' => $this->shiftId]);

        // الدرج: بيع نقدي 30 ثم إلغاؤه في نفس الوردية = صفر
        $this->assertEquals(0, Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)));
    }

    public function test_customer_balance_stays_consistent_after_credit_sale_return_and_cancel(): void
    {
        $this->as(['pos.sales', 'pos.credit', 'pos.returns', 'orders.delete', 'customers.manage'])
            ->postJson('/api/pos/invoices/store', $this->sale(['customerId' => $this->customerId, 'customerName' => 'عميل آجل', 'paidAmount' => 0, 'dueAmount' => 100]))->assertOk();
        $lineId = DB::table('sales_invoice_items')->value('id');
        $this->as(['pos.returns'])->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $lineId, 'quantity' => 1]]])->assertOk();
        $this->assertDatabaseHas('customers', ['id' => $this->customerId, 'balance' => 50]);

        $invoiceId = DB::table('sales_invoices')->value('id');
        $this->as(['orders.delete'])->deleteJson("/api/orders/{$invoiceId}", ['reason' => 'إلغاء'])->assertOk();
        $this->assertDatabaseHas('customers', ['id' => $this->customerId, 'balance' => 0]);

        // إعادة الحساب من الصفر في كشف الحساب تعطي نفس النتيجة
        $summary = app(\App\Http\Controllers\Customers\ShowController::class)->recalculateAndSyncCustomerBalance($this->customerId);
        $this->assertEquals(0, $summary['balance']);
    }

    public function test_purchase_updates_weighted_average_cost(): void
    {
        $this->as(['purchases.manage'])->postJson('/api/purchases/save', [
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'invoiceDiscount' => 0, 'invoiceExtra' => 0,
            'items' => [['product' => ['id' => $this->itemId, 'name' => 'أرز', 'barcode' => '111'], 'quantity' => 10, 'cost' => 60, 'sell' => 50]],
        ])->assertOk();

        // (10 × 40 + 10 × 60) ÷ 20 = 50
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 20, 'avg_cost' => 50, 'last_buy_price' => 60]);
    }

    public function test_merging_items_moves_barcodes_and_stock_to_the_main_item(): void
    {
        $mk = fn ($name, $barcode, $qty, $cost) => DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => $name, 'barcode' => $barcode, 'qty' => $qty,
            'last_buy_price' => $cost, 'avg_cost' => $cost, 'retail_price' => 55, 'created_at' => now(), 'updated_at' => now()]);
        $b = $mk('أرز ريحة 2', '222', 10, 60);
        $c = $mk('أرز ريحة 3', '333', 0, 99);

        $this->as(['pos.sales'])->postJson('/api/inventory/items/merge', ['mainId' => $this->itemId, 'ids' => [$b, $c]])->assertForbidden();
        $this->as(['inventory.items'])->postJson('/api/inventory/items/merge', ['mainId' => $this->itemId, 'ids' => [$b, $c]])->assertOk();

        // 10 × 40 + 10 × 60 ← 20 قطعة بمتوسط 50، والباركودات بقت إضافية والأصناف المدموجة اتحذفت
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 20, 'avg_cost' => 50, 'retail_price' => 50]);
        $this->assertSame(['222', '333'], array_column(json_decode(DB::table('items')->where('id', $this->itemId)->value('sub_units'), true), 'barcode'));
        $this->assertSame(2, DB::table('items')->whereIn('id', [$b, $c])->whereNotNull('deleted_at')->where('qty', 0)->count());

        // البيع بباركود الريحة يخصم من الصنف الأساسي
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale([], ['itemId' => null, 'barcode' => '222']))->assertOk();
        $this->assertDatabaseHas('items', ['id' => $this->itemId, 'qty' => 18]);
    }

    public function test_purchase_with_changed_cost_updates_reviewed_pack_prices(): void
    {
        DB::table('items')->where('id', $this->itemId)->update(['sub_units' => json_encode([['name' => 'علبة', 'factor' => 12, 'barcode' => '999', 'price' => 560], ['name' => 'كرتونة', 'factor' => 48, 'barcode' => '', 'price' => 2100]])]);
        $this->as(['purchases.manage'])->postJson('/api/purchases/save', [
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0, 'invoiceDiscount' => 0, 'invoiceExtra' => 0,
            'items' => [['product' => ['id' => $this->itemId, 'name' => 'أرز', 'barcode' => '111'], 'quantity' => 12, 'cost' => 45, 'sell' => 55, 'packs' => [['name' => 'علبة', 'factor' => 12, 'price' => 620]]]],
        ])->assertOk();

        $units = json_decode(DB::table('items')->where('id', $this->itemId)->value('sub_units'), true);
        $this->assertEquals([620, 2100], array_column($units, 'price'));
        $this->assertSame('999', $units[0]['barcode']);
    }

    public function test_clock_moved_backwards_blocks_sales(): void
    {
        DB::table('sequences')->insert(['key' => 'clock_last_seen', 'value' => now()->addDay()->timestamp, 'created_at' => now(), 'updated_at' => now()]);
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale())->assertStatus(409);
        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_suspended_invoices_are_shared_and_only_owner_or_manager_can_delete(): void
    {
        $this->as(['pos.sales'])->postJson('/api/pos/suspended', ['snapshot' => ['id' => 'susp-1', 'invoiceNumber' => 5, 'customerName' => 'عميل', 'total' => 20]])->assertOk();
        $this->withSession(['pos_user' => ['id' => 10, 'full_name' => 'كاشير 2', 'role' => 'user', 'permissions' => ['pos.sales'], 'shift_id' => $this->shiftId]])
            ->getJson('/api/pos/suspended')->assertOk()->assertJsonPath('invoices.0.id', 'susp-1');
        $this->withSession(['pos_user' => ['id' => 10, 'full_name' => 'كاشير 2', 'role' => 'user', 'permissions' => ['pos.sales'], 'shift_id' => $this->shiftId]])
            ->deleteJson('/api/pos/suspended/susp-1')->assertForbidden();
        $this->as(['pos.sales'])->deleteJson('/api/pos/suspended/susp-1')->assertOk();
        $this->assertDatabaseCount('suspended_invoices', 0);
    }

    public function test_shift_report_scopes_by_shift_and_includes_cancellations(): void
    {
        $this->as(['pos.sales', 'orders.delete', 'reports.shift'])->postJson('/api/pos/invoices/store', $this->sale())->assertOk();
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale())->assertOk();
        $firstId = DB::table('sales_invoices')->orderBy('id')->value('id');
        $this->as(['orders.delete'])->deleteJson("/api/orders/{$firstId}", ['reason' => 'خطأ'])->assertOk();

        $this->as(['reports.shift'])->getJson("/api/reports/shift-data?shift_id={$this->shiftId}")
            ->assertOk()
            ->assertJsonCount(2, 'sales')
            ->assertJsonPath('sales.1.cancelled', true)
            ->assertJsonPath('totals.cancelledTotal', 100)
            ->assertJsonPath('totals.netShift', 100)
            ->assertJsonPath('expectedDrawer', 100);
    }

    /** أرشيف الطلبات: التكلفة والربح بعد المرتجع على اللي اتباع فعلاً (الفاتورة 100 بتكلفة 80، مرتجع نص بقيمة 50 وتكلفة 40 ← ربح 10 مش −30) */
    public function test_archive_profit_for_returned_invoice_uses_net_cost(): void
    {
        $this->as(["pos.sales"])->postJson("/api/pos/invoices/store", $this->sale())->assertOk();
        $lineId = DB::table("sales_invoice_items")->value("id");
        $this->as(["pos.returns"])->postJson("/api/returns/partial/save", ["invoiceNumber" => "1", "items" => [["id" => $lineId, "quantity" => 1]]])->assertOk();
        $o = $this->as(["orders.archive", "pos.cost"])->getJson("/api/orders/archive?shift_scope=all")->assertOk()->json("orders.0");
        $returned = (float) $o["returnsValue"]; $cost = (float) $o["cost"];
        $this->assertGreaterThan(0, $returned);
        $this->assertEquals((float) DB::table("sales_returns")->value("cost_total"), (float) DB::table("sales_invoices")->value("cost_total") - $cost, "التكلفة المعروضة = الأصلية − تكلفة المرتجع");
        $gross = (float) $o["grossTotal"] + (float) $o["service"] - (float) $o["invoiceDiscount"] + (float) $o["rounding"];
        $this->assertEquals((float) DB::table("sales_invoices")->value("profit_total"), round(($gross - $returned) - $cost, 2), "ربح الأرشيف = ربح الفاتورة بعد المرتجع");
    }
}
