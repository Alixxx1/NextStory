<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Models\Supplier;
use App\Support\Drawer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** سجل المشتريات والمرتجعات + المورد النقدي الثابت + الفلوس بتخرج/تدخل من المكان المختار بالظبط ورصيد المورد بيتحرك صح (موجب = علينا) */
class PurchasesLogTest extends TestCase
{
    private int $shiftId;
    private int $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        $this->item = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'سكر', 'barcode' => '555', 'qty' => 0, 'retail_price' => 30, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $this->shiftId]]);
    }

    private function safe(string $code): object { return DB::table('safes')->where('code', $code)->first(); }
    private function drawer(): float { return Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)); }
    private function supBal(int $id): float { $s = Supplier::find($id); return ($s->balance_type === 'debit' ? -1 : 1) * $s->balance; }

    private function buy(array $o): array
    {
        return $this->as()->postJson('/api/purchases/save', $o + ['paymentMethod' => 'cash', 'invoiceDiscount' => 0, 'invoiceExtra' => 0, 'date' => now()->toDateString(),
            'items' => [['product' => ['id' => $this->item, 'name' => 'سكر', 'barcode' => '555'], 'quantity' => 10, 'cost' => 20, 'sell' => 30]]])->assertOk()->json('invoice');
    }

    public function test_cash_supplier_is_fixed_first_and_cannot_be_deleted(): void
    {
        $this->as()->postJson('/api/suppliers/save', ['contact' => 'أحمد'])->assertOk();
        $list = $this->as()->getJson('/api/suppliers/list')->json('suppliers');
        $this->assertSame(['000', Supplier::CASH_NAME, true], [$list[0]['code'], $list[0]['company'], $list[0]['isCash']]);
        $this->assertSame(1, Supplier::where('is_system', true)->count());
        $this->as()->deleteJson('/api/suppliers/' . $list[0]['id'])->assertStatus(422);

        // "cash-supplier" القديم بيتسجل على المورد النقدي، ومفيش آجل عليه
        $inv = $this->buy(['supplierId' => 'cash-supplier', 'paymentType' => 'credit', 'paid' => 0, 'source' => 'drawer']);
        $this->assertEquals($list[0]['id'], $inv['supplierId']);
        $this->assertSame('cash', $inv['paymentType']);
        $this->assertEquals(200, $inv['paid']);
        $this->assertEquals(-200, $this->drawer());
        $ret = $this->as()->getJson('/api/purchases/returns/bootstrap')->json('initialSuppliersList');
        $this->assertTrue($ret[0]['isCash']);
    }

    public function test_money_moves_from_the_exact_place_and_supplier_balance_follows(): void
    {
        $sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد'])->json('supplier.id');
        $khazna = 'safe:' . $this->safe('002')->id;
        $bank = 'safe:' . $this->safe('003')->id;

        // آجل مدفوع منه 50 من الدرج: الدرج −50 والمورد +150 علينا
        $a = $this->buy(['supplierId' => $sup, 'paymentType' => 'credit', 'paid' => 50, 'source' => 'drawer']);
        $this->assertEquals(-50, $this->drawer());
        $this->assertEquals(150, $this->supBal($sup));
        $this->assertEquals(0, $this->safe('002')->balance);

        // نقدي من الخزنة: الخزنة −200 والدرج زي ما هو
        $b = $this->buy(['supplierId' => $sup, 'paymentType' => 'cash', 'paid' => 0, 'source' => $khazna]);
        $this->assertEquals(-200, $this->safe('002')->balance);
        $this->assertEquals(-50, $this->drawer());
        $this->assertEquals(150, $this->supBal($sup));
        $this->assertDatabaseHas('safe_transactions', ['safe_id' => $this->safe('002')->id, 'type' => 'withdraw', 'amount' => 200]);

        // تعديل فاتورة الخزنة لتبقى من البنك: الخزنة ترجع 0 والبنك −200
        $this->as()->postJson('/api/purchases/save', ['id' => $b['id'], 'supplierId' => $sup, 'paymentType' => 'cash', 'paymentMethod' => 'bank-transfer', 'paid' => 0, 'source' => $bank, 'invoiceDiscount' => 0, 'invoiceExtra' => 0,
            'items' => [['product' => ['id' => $this->item, 'name' => 'سكر', 'barcode' => '555'], 'quantity' => 10, 'cost' => 20, 'sell' => 30]]])->assertOk();
        $this->assertEquals(0, $this->safe('002')->balance);
        $this->assertEquals(-200, $this->safe('003')->balance);

        // سداد للمورد 100 من البنك وتحصيل 20 في الدرج
        $this->as()->postJson('/api/suppliers/transactions/save', ['supplierId' => $sup, 'type' => 'payment', 'amount' => 100, 'method' => $bank])->assertOk();
        $this->assertEquals(-300, $this->safe('003')->balance);
        $this->assertEquals(50, $this->supBal($sup));
        $col = $this->as()->postJson('/api/suppliers/transactions/save', ['supplierId' => $sup, 'type' => 'collection', 'amount' => 20, 'method' => 'drawer'])->assertOk()->json('entry');
        $this->assertEquals(-30, $this->drawer());
        $this->assertEquals(70, $this->supBal($sup));
        $this->as()->deleteJson('/api/suppliers/transactions/' . $col['dbId'])->assertOk();
        $this->assertEquals(-50, $this->drawer());

        // مرتجع نقدي في الخزنة: الخزنة +40 والرصيد زي ما هو، ومرتجع خصم من الحساب: الرصيد −20 ومفيش فلوس
        $line = DB::table('purchase_invoice_items')->where('purchase_invoice_id', $a['id'])->value('id');
        $ret = fn ($type, $qty) => $this->as()->postJson('/api/purchases/returns/save', ['supplierId' => (string) $sup, 'supplier' => 'مورد', 'settlementType' => $type, 'safe' => $khazna,
            'items' => [['purchaseInvoiceId' => $a['id'], 'purchaseItemId' => $line, 'quantity' => $qty, 'cost' => 20]]])->assertOk();
        $ret('cash', 2);
        $this->assertEquals(40, $this->safe('002')->balance);
        $this->assertEquals(50, $this->supBal($sup));
        $ret('credit', 1);
        $this->assertEquals(40, $this->safe('002')->balance);
        $this->assertEquals(30, $this->supBal($sup));

        // حذف المرتجع النقدي يرجّع الخزنة، وحذف الفاتورة الآجلة يرجّع الدرج والرصيد
        $cashRet = DB::table('purchase_returns')->where('cash_refund', '>', 0)->value('id');
        $this->as()->deleteJson('/api/purchases/returns/' . $cashRet)->assertOk();
        $this->assertEquals(0, $this->safe('002')->balance);
        // فاتورة عليها مرتجع ما تتمسحش (كانت بتخصم المرتجع من المخزن والحساب مرتين) ← المرتجع الأول
        $this->as()->deleteJson('/api/purchases/' . $a['id'])->assertStatus(422);
        $this->as()->deleteJson('/api/purchases/returns/' . DB::table('purchase_returns')->whereNull('deleted_at')->value('id'))->assertOk();
        $this->as()->deleteJson('/api/purchases/' . $a['id'])->assertOk();
        $this->assertEquals(0, $this->drawer());
        $this->assertEquals(-100, $this->supBal($sup)); // الفاتورة والمرتجعات اتعكسوا، والباقي سداد 100 (لنا عنده)

        // مكان غلط مرفوض
        $this->as()->postJson('/api/purchases/save', ['supplierId' => $sup, 'paymentType' => 'cash', 'paymentMethod' => 'cash', 'paid' => 0, 'source' => 'safe:999',
            'items' => [['product' => ['id' => $this->item, 'name' => 'سكر'], 'quantity' => 1, 'cost' => 1, 'sell' => 2]]])->assertStatus(422);
    }

    public function test_logs_list_by_day_with_totals_and_viewer(): void
    {
        $sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد'])->json('supplier.id');
        $inv = $this->buy(['supplierId' => $sup, 'paymentType' => 'credit', 'paid' => 50, 'source' => 'drawer', 'invoiceDiscount' => 10]);
        $this->buy(['supplierId' => $sup, 'paymentType' => 'cash', 'paid' => 0, 'source' => 'drawer', 'date' => now()->subDay()->toDateString()]);

        $rows = $this->as()->getJson('/api/logs/purchases?from=' . now()->toDateString())->assertOk()->json('rows');
        $this->assertCount(1, $rows);
        $this->assertEquals([200, 10, 190, 50, 140, 'آجل', 'درج الكاشير'], [$rows[0]['gross'], $rows[0]['discount'], $rows[0]['net'], $rows[0]['paid'], $rows[0]['remain'], $rows[0]['payLabel'], $rows[0]['place']]);
        $this->assertCount(2, $this->as()->getJson('/api/logs/purchases?from=' . now()->subDay()->toDateString() . '&to=' . now()->toDateString())->json('rows'));

        $v = $this->as()->getJson('/api/logs/purchases/' . $inv['id'])->assertOk()->json();
        $this->assertStringContainsString('140.00', $v['effect']);
        $this->assertArrayHasKey('return', $v['actions']);

        $line = DB::table('purchase_invoice_items')->where('purchase_invoice_id', $inv['id'])->value('id');
        $this->as()->postJson('/api/purchases/returns/save', ['supplierId' => (string) $sup, 'supplier' => 'مورد', 'settlementType' => 'credit',
            'items' => [['purchaseInvoiceId' => $inv['id'], 'purchaseItemId' => $line, 'quantity' => 1, 'cost' => 19]]])->assertOk();
        $r = $this->as()->getJson('/api/logs/supplier-returns')->assertOk()->json('rows');
        $this->assertEquals([19, 0, 19, 'حساب المورد'], [$r[0]['net'], $r[0]['paid'], $r[0]['remain'], $r[0]['place']]);
        $this->as()->getJson('/api/logs/sales-returns')->assertOk()->assertJsonPath('rows', []);
        $this->as()->get('/returns/suppliers')->assertOk()->assertSee('سجل مرتجعات الموردين');
        $this->as()->get('/purchases/log')->assertRedirect('/purchases/invoices');
    }

    /** تعديل المورد من كشف الحساب (اسم/تليفون/عنوان) ما يلمسش رصيد أول المدة ولا الملاحظات، والمورد النقدي ما بيتعدلش */
    public function test_editing_supplier_from_statement_keeps_opening_balance_and_notes(): void
    {
        $s = Supplier::create(['code' => '777', 'company' => 'شركة', 'contact' => 'أحمد', 'phone' => '0100', 'email' => 'a@b.co', 'notes' => 'مهم', 'tax_number' => '55', 'opening_balance' => 500, 'balance' => 500, 'balance_type' => 'credit']);
        $session = ['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*']]];
        $this->withSession($session)->postJson('/api/suppliers/save', ['id' => $s->id, 'company' => 'شركة النور', 'contact' => 'أحمد', 'phone' => '0111', 'address' => ''])->assertOk();
        $s->refresh();
        $this->assertSame(['شركة النور', '0111', 'a@b.co', 'مهم', '55', 500.0, 500.0], [$s->company, $s->phone, $s->email, $s->notes, $s->tax_number, (float) $s->opening_balance, (float) $s->balance]);
        $this->postJson('/api/suppliers/save', ['id' => $s->id, 'company' => 'شركة النور', 'contact' => 'أحمد', 'openingBalance' => 200, 'balanceType' => 'debit'])->assertOk(); // النموذج الكامل
        $this->assertSame(-200.0, (float) $s->fresh()->opening_balance);
        $this->postJson('/api/suppliers/save', ['id' => Supplier::cash()->id, 'company' => 'x', 'contact' => 'x'])->assertStatus(422);
        $this->assertSame(Supplier::CASH_NAME, Supplier::cash()->company);
    }

    /** المشتريات بتسجل وحدة الصنف وباركوده (كانت "قطعة" دايماً) فمرتجع المورد بيقبل كسر الكيلو، والقطعة عدد صحيح في مرتجع المبيعات */
    public function test_purchase_keeps_item_unit_so_supplier_return_accepts_fractions(): void
    {
        $kilo = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'عدس', 'barcode' => '777', 'unit' => 'كيلو', 'qty' => 0, 'retail_price' => 50, 'last_buy_price' => 40, 'created_at' => now(), 'updated_at' => now()]);
        $inv = $this->as()->postJson('/api/purchases/save', ['supplierId' => null, 'paymentType' => 'cash', 'paymentMethod' => 'cash', 'paid' => 0, 'source' => 'drawer', 'invoiceDiscount' => 0, 'invoiceExtra' => 0,
            'items' => [['product' => ['id' => $kilo, 'name' => 'عدس'], 'quantity' => 3.5, 'cost' => 40, 'sell' => 50]]])->assertOk()->json('invoice');
        $line = DB::table('purchase_invoice_items')->where('purchase_invoice_id', $inv['id'])->first();
        $this->assertSame(['كيلو', 'weight', '777'], [$line->unit, $line->quantity_type, $line->barcode]);
        $cat = collect($this->as()->getJson('/api/purchases/returns/bootstrap')->json('initialSupplierProductsCatalog'))->firstWhere('purchaseItemId', (string) $line->id);
        $this->assertSame(['كيلو', 'weight'], [$cat['unit'], $cat['quantityType']]);
        $this->as()->postJson('/api/purchases/returns/save', ['supplierId' => (string) \App\Models\Supplier::cash()->id, 'supplier' => 'نقدي', 'settlementType' => 'cash', 'safe' => 'drawer',
            'items' => [['purchaseInvoiceId' => $inv['id'], 'purchaseItemId' => $line->id, 'quantity' => 1.25, 'cost' => 40]]])->assertOk();
        $this->assertEquals(2.25, (float) DB::table('items')->where('id', $kilo)->value('qty'));
        // سطر قديم اتسجل "قطعة" بالغلط ← الـ migration بيصلّحه من الصنف
        DB::table('purchase_invoice_items')->where('id', $line->id)->update(['unit' => 'قطعة', 'quantity_type' => 'piece', 'barcode' => '']);
        (include database_path('migrations/2026_12_17_000000_fix_purchase_item_units.php'))->up();
        $this->assertSame('weight', DB::table('purchase_invoice_items')->where('id', $line->id)->value('quantity_type'));
    }

    public function test_log_opens_on_the_current_shift_and_steps_to_the_previous_one(): void
    {
        $old = (int) $this->buy(['supplierId' => 'cash-supplier', 'paymentType' => 'cash', 'paid' => 0, 'source' => 'drawer'])['id'];
        $this->travel(2)->minutes();
        DB::table('pos_shifts')->where('id', $first = $this->shiftId)->update(['status' => 'closed', 'ended_at' => now()]);
        $this->travel(1)->minutes();
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 2, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
        $this->travel(1)->minutes();
        $new = (int) $this->buy(['supplierId' => 'cash-supplier', 'paymentType' => 'cash', 'paid' => 0, 'source' => 'drawer'])['id'];

        $cur = $this->as()->getJson('/api/logs/purchases?shift=open')->assertOk();
        $this->assertSame([$new], $cur->collect('rows')->pluck('id')->all());
        $this->assertSame([2, $first, null], [$cur->json('shift.no'), $cur->json('shift.prev'), $cur->json('shift.next')]);
        $prev = $this->as()->getJson('/api/logs/purchases?shift=' . $first)->assertOk();
        $this->assertSame([$old], $prev->collect('rows')->pluck('id')->all());
        $this->assertSame([null, $this->shiftId], [$prev->json('shift.prev'), $prev->json('shift.next')]);
        $this->assertCount(2, $this->as()->getJson('/api/logs/purchases')->json('rows')); // بالتاريخ زي الأول
    }

    public function test_credit_paid_cannot_pass_invoice_total_and_stock_has_no_float_dust(): void
    {
        $sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد'])->json('supplier.id');
        $this->as()->postJson('/api/purchases/save', ['supplierId' => $sup, 'paymentType' => 'credit', 'paid' => 250, 'source' => 'drawer', 'paymentMethod' => 'cash', 'date' => now()->toDateString(),
            'items' => [['product' => ['id' => $this->item, 'name' => 'سكر', 'barcode' => '555'], 'quantity' => 10, 'cost' => 20, 'sell' => 30]]])->assertStatus(422);
        $this->assertSame(0, DB::table('purchase_invoices')->count());
        $this->buy(['supplierId' => $sup, 'paymentType' => 'credit', 'paid' => 200, 'source' => 'drawer']); // = الإجمالي بالظبط مقبول
        foreach (range(1, 10) as $i) \App\Support\Stock::move(\App\Models\Item::find($this->item), 0.1, 'test', 'T' . $i, '');
        $this->assertSame('11', rtrim(rtrim(number_format((float) DB::table('items')->value('qty'), 10, '.', ''), '0'), '.'));
    }
}
