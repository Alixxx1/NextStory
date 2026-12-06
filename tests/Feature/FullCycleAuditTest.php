<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Drawer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** يوم شغل كامل (شراء/بيع كاش وآجل/خصم/تحصيل/مرتجع/إلغاء/مصروف/دفع مورد) + أخطاء بشرية، والأرقام لازم تقفل في كل التقارير */
class FullCycleAuditTest extends TestCase
{
    private int $shiftId;
    private int $rice;
    private int $sugar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'opening_cash' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $mk = fn ($n, $b, $p) => DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => $n, 'barcode' => $b, 'qty' => 0, 'last_buy_price' => 0, 'avg_cost' => 0, 'retail_price' => $p, 'created_at' => now(), 'updated_at' => now()]);
        $this->rice = $mk('أرز', '111', 50);
        $this->sugar = $mk('سكر', '222', 30);
    }

    private function as(string $name = 'مدير', array $perms = ['*']): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => $name, 'role' => $perms === ['*'] ? 'system_admin' : 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId]]);
    }

    private function sale(array $lines, array $o = []): array
    {
        $sub = array_sum(array_map(fn ($l) => $l[1] * $l[2], $lines));
        $disc = $o['discount'] ?? 0;
        $total = $sub - $disc + ($o['delivery'] ?? 0);
        return array_merge(['requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail',
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => $sub, 'storeNetTotal' => $sub - $disc, 'externalSubTotal' => 0, 'discount' => $disc,
            'deliveryFee' => $o['delivery'] ?? 0, 'total' => $total, 'paidAmount' => $o['paid'] ?? $total, 'dueAmount' => $total - ($o['paid'] ?? $total),
            'items' => array_map(fn ($l) => ['itemId' => $l[0], 'name' => 'x', 'barcode' => '', 'buyPrice' => 0, 'price' => $l[2], 'quantity' => $l[1], 'quantityType' => 'piece',
                'total' => $l[1] * $l[2], 'isExternal' => false], $lines)], array_diff_key($o, array_flip(['discount', 'delivery', 'paid'])));
    }

    private function line(string $orderNo, int $itemId): int
    {
        return (int) DB::table('sales_invoice_items as i')->join('sales_invoices as s', 's.id', '=', 'i.sales_invoice_id')->where('s.order_no', $orderNo)->where('i.item_id', $itemId)->value('i.id');
    }

    private function qty(int $id): float
    {
        return (float) DB::table('items')->where('id', $id)->value('qty');
    }

    public function test_full_day_closes_to_the_piaster_in_every_report(): void
    {
        $sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد', 'openingBalance' => 0, 'balanceType' => 'credit'])->assertOk()->json('supplier.id');
        $cust = $this->as()->postJson('/api/customers/save', ['name' => 'عميل آجل', 'phone1' => '01000000001', 'openingBalance' => 0])->assertOk()->json('customer.id')
            ?? DB::table('customers')->where('name', 'عميل آجل')->value('id');

        // 1) شراء آجل: 20 أرز × 40 و 10 سكر × 20 = 1000 على المورد
        $this->as()->postJson('/api/purchases/save', ['supplierId' => $sup, 'supplier' => 'مورد', 'paymentType' => 'credit', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'invoiceDiscount' => 0, 'invoiceExtra' => 0, 'items' => [
                ['product' => ['id' => $this->rice, 'name' => 'أرز'], 'quantity' => 20, 'cost' => 40, 'sell' => 50],
                ['product' => ['id' => $this->sugar, 'name' => 'سكر'], 'quantity' => 10, 'cost' => 20, 'sell' => 30]]])->assertOk();
        $this->assertEquals(1000, (float) DB::table('suppliers')->where('id', $sup)->value('balance'));

        // 2) كاشير "عمر": كاش 3 أرز + 2 سكر = 210 بخصم 10 ← 200
        $this->as('عمر')->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 3, 50], [$this->sugar, 2, 30]], ['discount' => 10]))->assertOk();
        // 3) عمر: آجل للعميل 4 أرز = 200 دفع 50 ← عليه 150
        $this->as('عمر')->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 4, 50]], ['paid' => 50, 'customerId' => $cust, 'customerName' => 'عميل آجل']))->assertOk();
        // 4) عمر: توصيل 1 أرز + 15 توصيل = 65
        $this->as('عمر')->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 1, 50]], ['delivery' => 15, 'fulfillment' => 'توصيل']))->assertOk();
        // 5) علي: كاش 5 سكر = 150 ثم يتلغي
        $this->as('علي')->postJson('/api/pos/invoices/store', $this->sale([[$this->sugar, 5, 30]]))->assertOk();
        // 6) العميل يسدد 100 ← عليه 50
        $this->as('عمر')->postJson("/api/customers/{$cust}/transactions", ['type' => 'payment', 'amount' => 100])->assertSuccessful();
        // 7) مرتجع 1 أرز من الفاتورة الكاش (صافي السطر بعد الخصم: 150 − 10×150/210)
        $this->as('عمر')->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $this->line('1', $this->rice), 'quantity' => 1]]])->assertOk();
        // 8) مرتجع 1 أرز من الآجل ← يتخصم من حساب العميل مش من الدرج
        $this->as('عمر')->postJson('/api/returns/partial/save', ['invoiceNumber' => '2', 'items' => [['id' => $this->line('2', $this->rice), 'quantity' => 1]]])->assertOk();
        // 9) إلغاء فاتورة علي
        $id4 = DB::table('sales_invoices')->where('order_no', '4')->value('id');
        $this->as()->deleteJson("/api/orders/{$id4}", ['reason' => 'غلط'])->assertOk();
        // 10) مصروف من الدرج 25 (عمر) ودفع للمورد 300 من الدرج (مدير)
        $this->as('عمر')->postJson('/api/expenses/save', ['date' => now()->toDateString(), 'accountName' => 'مصروفات تشغيل', 'departmentName' => 'عام', 'itemName' => 'شاي', 'amount' => 25, 'source' => 'الدرج'])->assertOk();
        $this->as()->postJson('/api/suppliers/transactions/save', ['supplierId' => $sup, 'type' => 'payment', 'amount' => 300, 'method' => 'نقدي - الدرج'])->assertOk();

        // المخزن: أرز 20−3−4−1+1+1 = 14، سكر 10−2−5+5 = 8
        $this->assertEquals(14, $this->qty($this->rice));
        $this->assertEquals(8, $this->qty($this->sugar));
        // الأرصدة
        $this->assertEquals(0, (float) DB::table('customers')->where('id', $cust)->value('balance')); // 150 − 100 تحصيل − 50 مرتجع
        $this->assertEquals(700, (float) DB::table('suppliers')->where('id', $sup)->value('balance'));

        $ret1 = (float) DB::table('sales_returns')->where('invoice_number', '1')->value('cash_refund');
        $this->assertEqualsWithDelta((150 - 10 * 150 / 210) / 3, $ret1, 0.011);
        $this->assertEquals(0, (float) DB::table('sales_returns')->where('invoice_number', '2')->value('cash_refund'));

        // الدرج: 200 + 50 + 65 + 150 (علي) + 100 تحصيل − مرتجع − 150 إلغاء − 25 − 300
        $expected = round(200 + 50 + 65 + 150 + 100 - $ret1 - 150 - 25 - 300, 2);
        $this->assertEquals($expected, round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2), 'الدرج');

        $shift = $this->as()->getJson("/api/reports/shift-data?shift_id={$this->shiftId}")->assertOk()->json();
        $by = collect($shift['cashiers'])->keyBy('name');
        $this->assertEquals(round(200 + 50 + 65 + 100 - $ret1 - 25, 2), $by['عمر']['due'], 'المطلوب من عمر');
        // الإلغاء بيتحسب على اللي ألغى (الفلوس خرجت من درجه) زي عمولة الطيار
        $this->assertEquals(150, $by['علي']['due']);
        $this->assertEquals(-450, $by['مدير']['due']);
        $this->assertEquals($expected, round(collect($shift['cashiers'])->sum('due'), 2), 'مجموع الكاشير = الدرج');

        $r = $this->as()->getJson('/api/reports/comprehensive-data')->assertOk()->json();
        // صافي المبيعات = 200 + 200 + 65 − مرتجعين (الملغاة مش داخلة)
        $ret2 = (float) DB::table('sales_returns')->where('invoice_number', '2')->value('total');
        $this->assertEquals(round(465 - $ret1 - $ret2, 2), round($r['sales']['netSales'], 2), 'صافي المبيعات');
        // ربح الأصناف = صافي أصناف المحل − تكلفة المباع الفعلي (أرز 6 × 40 + سكر 2 × 20)
        $this->assertEquals(round(400 - $ret1 - $ret2 + 50 - (6 * 40 + 2 * 20), 2), round($r['profits']['itemsProfit'], 2), 'ربح الأصناف');
        $this->assertEquals(15, round($r['profits']['deliveryIncome'], 2), 'إيراد التوصيل');
    }

    public function test_human_mistakes_are_rejected_without_server_errors_or_side_effects(): void
    {
        DB::table('items')->where('id', $this->rice)->update(['qty' => 10, 'avg_cost' => 40]);
        $this->as()->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 3, 50]]))->assertOk();
        $line = $this->line('1', $this->rice);
        $snapshot = fn () => [$this->qty($this->rice), DB::table('sales_invoices')->count(), DB::table('sales_returns')->count(), round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2)];
        $before = $snapshot();
        $fails = [];

        $bad = [
            'كمية سالبة' => $this->sale([[$this->rice, -2, 50]]),
            'كمية صفر' => $this->sale([[$this->rice, 0, 50]]),
            'كمية صغيرة جداً بتتقرب لصفر' => $this->sale([[$this->rice, 0.0001, 50]]),
            'كمية نص' => array_replace_recursive($this->sale([[$this->rice, 1, 50]]), ['items' => [['quantity' => 'abc']]]),
            'سعر سالب' => $this->sale([[$this->rice, 1, -50]]),
            'خصم أكبر من الفاتورة' => $this->sale([[$this->rice, 1, 50]], ['discount' => 60]),
            'خصم سالب' => $this->sale([[$this->rice, 1, 50]], ['discount' => -10]),
            'إجمالي متلاعب فيه' => array_replace($this->sale([[$this->rice, 2, 50]]), ['total' => 1, 'paidAmount' => 1]),
            'آجل لعميل نقدي' => $this->sale([[$this->rice, 1, 50]], ['paid' => 0]),
            'صنف مش موجود' => array_replace_recursive($this->sale([[$this->rice, 1, 50]]), ['items' => [['itemId' => 999999]]]),
            'كمية خرافية' => $this->sale([[$this->rice, 1e12, 50]]),
            'requestId مش uuid' => array_replace($this->sale([[$this->rice, 1, 50]]), ['requestId' => 'x']),
            'من غير أصناف' => array_replace($this->sale([[$this->rice, 1, 50]]), ['items' => []]),
        ];
        foreach ($bad as $why => $payload) {
            $status = $this->as()->postJson('/api/pos/invoices/store', $payload)->status();
            ($status >= 400 && $status < 500) || $fails[] = "{$why}: رجع {$status}";
        }

        $badReturns = [
            'مرتجع أكتر من المباع' => [['id' => $line, 'quantity' => 4]],
            'نفس السطر مرتين في نفس المرتجع' => [['id' => $line, 'quantity' => 2], ['id' => $line, 'quantity' => 2]],
            'مرتجع كمية سالبة' => [['id' => $line, 'quantity' => -1]],
            'مرتجع كمية بتتقرب لصفر' => [['id' => $line, 'quantity' => 0.0001]],
            'سطر من فاتورة تانية' => [['id' => 999999, 'quantity' => 1]],
            'نص قطعة' => [['id' => $line, 'quantity' => 0.5]],
        ];
        foreach ($badReturns as $why => $items) {
            $status = $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => $items])->status();
            ($status >= 400 && $status < 500) || $fails[] = "{$why}: رجع {$status}";
        }
        $this->assertEquals(404, $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '77', 'items' => [['id' => $line, 'quantity' => 1]]])->status(), 'فاتورة مش موجودة');

        $this->assertLessThan(500, $this->as()->postJson('/api/customers/1/transactions', ['type' => 'payment', 'amount' => -100])->status());
        foreach ([['amount' => -5], ['amount' => 0], ['amount' => 'x']] as $p) {
            $s = $this->as()->postJson('/api/expenses/save', ['date' => now()->toDateString(), 'accountName' => 'a', 'departmentName' => 'b', 'itemName' => 'c', 'source' => 'الدرج'] + $p)->status();
            $this->assertTrue($s >= 400 && $s < 500, "مصروف {$p['amount']}: رجع {$s}");
        }

        $this->assertSame([], $fails);
        $this->assertSame($before, $snapshot(), 'ولا حاجة من الأخطاء دي غيّرت المخزن أو الفواتير أو الدرج');
    }

    public function test_cancel_twice_restore_and_return_after_cancel_keep_stock_and_drawer_consistent(): void
    {
        DB::table('items')->where('id', $this->rice)->update(['qty' => 10, 'avg_cost' => 40]);
        $this->as()->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 3, 50]]))->assertOk();
        $id = DB::table('sales_invoices')->where('order_no', '1')->value('id');
        $line = $this->line('1', $this->rice);
        $drawer = fn () => round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2);

        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $line, 'quantity' => 1]]])->assertOk();
        $this->assertEquals(8, $this->qty($this->rice));
        $this->assertEquals(100, $drawer());

        $this->as()->deleteJson("/api/orders/{$id}", ['reason' => 'غلط'])->assertOk();
        $this->assertEquals(10, $this->qty($this->rice), 'الإلغاء بيرجّع الباقي بس (2) مش التلاتة');
        $this->assertEquals(0, $drawer());

        $s = $this->as()->deleteJson("/api/orders/{$id}", ['reason' => 'تاني'])->status();
        $this->assertTrue($s >= 400 && $s < 500, "إلغاء مرتين رجع {$s}");
        $this->assertEquals(10, $this->qty($this->rice), 'الإلغاء التاني ما يرجعش مخزن تاني');

        $s = $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $line, 'quantity' => 1]]])->status();
        $this->assertTrue($s >= 400 && $s < 500, "مرتجع لفاتورة ملغاة رجع {$s}");

        $this->as()->postJson("/api/orders/{$id}/restore")->assertOk();
        $this->assertEquals(8, $this->qty($this->rice), 'الاسترجاع بيخصم الباقي تاني');
        $this->assertEquals(100, $drawer(), 'الاسترجاع بيرجّع الفلوس للدرج');
        $s = $this->as()->postJson("/api/orders/{$id}/restore")->status();
        $this->assertEquals(8, $this->qty($this->rice), "استرجاع مرتين ما يخصمش مرتين ({$s})");
    }

    public function test_deleting_a_return_of_a_cancelled_invoice_does_not_change_drawer_or_stock(): void
    {
        DB::table('items')->where('id', $this->rice)->update(['qty' => 10, 'avg_cost' => 40]);
        $this->as()->postJson('/api/pos/invoices/store', $this->sale([[$this->rice, 3, 50]]))->assertOk();
        $id = DB::table('sales_invoices')->where('order_no', '1')->value('id');
        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $this->line('1', $this->rice), 'quantity' => 1]]])->assertOk();
        $this->as()->deleteJson("/api/orders/{$id}", ['reason' => 'غلط'])->assertOk();
        $drawer = fn () => round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2);
        $before = $drawer();
        $s = $this->as()->deleteJson('/api/returns/' . DB::table('sales_returns')->value('return_number'))->status();
        $this->assertEquals(10, $this->qty($this->rice), "المخزن ({$s})");
        $this->assertEquals($before, $drawer(), "الدرج ({$s})");
    }

    public function test_supplier_return_with_same_line_twice_cannot_exceed_purchased_qty(): void
    {
        $sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد', 'openingBalance' => 0, 'balanceType' => 'credit'])->json('supplier.id');
        $this->as()->postJson('/api/purchases/save', ['supplierId' => $sup, 'supplier' => 'مورد', 'paymentType' => 'credit', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'invoiceDiscount' => 0, 'invoiceExtra' => 0, 'items' => [['product' => ['id' => $this->rice, 'name' => 'أرز'], 'quantity' => 5, 'cost' => 40, 'sell' => 50]]])->assertOk();
        $p = DB::table('purchase_invoice_items')->first();
        $row = fn ($q, $c) => ['purchaseInvoiceId' => $p->purchase_invoice_id, 'purchaseItemId' => $p->id, 'quantity' => $q, 'cost' => $c];
        $ret = fn (array $rows) => $this->as()->postJson('/api/purchases/returns/save', ['supplierId' => (string) $sup, 'supplier' => 'مورد', 'settlementType' => 'credit', 'items' => $rows]);
        $ret([$row(4, 40), $row(4, 35)])->assertStatus(422);
        $this->assertEquals(5, $this->qty($this->rice));
        $ret([$row(2, 40), $row(3, 35)])->assertOk();
        $this->assertEquals(0, $this->qty($this->rice));
        $this->assertEquals(200 - 80 - 105, (float) DB::table('suppliers')->where('id', $sup)->value('balance'));
    }

    public function test_return_all_refunds_delivery_once_and_external_items_never_come_back(): void
    {
        $s = $this->sale([[$this->rice, 2, 50]], ['delivery' => 15, 'fulfillment' => 'توصيل']);
        $s['items'][] = ['itemId' => null, 'name' => 'خوارج', 'barcode' => '', 'buyPrice' => 0, 'price' => 10, 'quantity' => 1, 'quantityType' => 'piece', 'total' => 10, 'isExternal' => true];
        $s['externalSubTotal'] = 10; $s['total'] = $s['paidAmount'] = 125;
        $this->as()->postJson('/api/pos/invoices/store', $s)->assertOk();
        $ext = (int) DB::table('sales_invoice_items')->where('is_external', 1)->value('id');
        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $ext, 'quantity' => 1]]])->assertStatus(422);
        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'refundDelivery' => true, 'items' => [['id' => $this->line('1', $this->rice), 'quantity' => 1]]])->assertOk();
        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'refundDelivery' => true, 'items' => [['id' => $this->line('1', $this->rice), 'quantity' => 1]]])->assertOk();
        $this->assertEquals([65.0, 50.0], DB::table('sales_returns')->orderBy('id')->pluck('total')->map(fn ($v) => (float) $v)->all(), 'التوصيل رجع مرة واحدة بس');
        $inv = DB::table('sales_invoices')->first();
        $this->assertSame('full', $inv->return_status, 'الخوارج مش بتمنع إن الفاتورة رجعت كلها');
        $this->assertEquals(-15.0, (float) $inv->profit_total, 'ربح الأصناف صفر والتوصيل اللي رجع بيتطرح (إيراد التوصيل 15 − 15 = 0)');
        $this->assertEquals(2.0, $this->qty($this->rice) - (-2.0));
    }
}
