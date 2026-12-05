<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Drawer;
use App\Support\PeriodReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * دورة كاملة بعد كل التعديلات الجديدة مع بعض (شراء كاش من الدرج + كوبون خصم + مرتجع مورد نقدي في الخزنة + مرتجع بيع + مصروف):
 * الدرج والخزنة والمورد والمخزن والربح لازم يقفلوا في ملخص الوردية والتقرير الشامل وتقرير الفترة.
 */
class CrossFeatureAuditTest extends TestCase
{
    public function test_drawer_safe_stock_and_profit_close_across_new_features(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->travelTo(Carbon::parse('2026-10-01 10:00'));
        $shift = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'opening_cash' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $as = fn () => $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $shift]]);
        $drawer = fn () => Drawer::expected(DB::table('pos_shifts')->find($shift));
        $oil = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'زيت', 'barcode' => '111', 'qty' => 0, 'last_buy_price' => 0, 'avg_cost' => 0, 'retail_price' => 500, 'created_at' => now(), 'updated_at' => now()]);
        $sup = $as()->postJson('/api/suppliers/save', ['contact' => 'مورد'])->assertOk()->json('supplier.id');
        $khazna = 'safe:' . DB::table('safes')->where('code', '002')->value('id');
        $safe = fn () => (float) DB::table('safes')->where('code', '002')->value('balance');

        // شراء 10 × 300 كاش من الدرج
        $p = $as()->postJson('/api/purchases/save', ['supplierId' => $sup, 'supplier' => 'مورد', 'paymentType' => 'cash', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'invoiceDiscount' => 0, 'invoiceExtra' => 0, 'items' => [['product' => ['id' => $oil, 'name' => 'زيت'], 'quantity' => 10, 'cost' => 300, 'sell' => 500]]])->assertOk()->json('invoice');
        $this->assertEquals(-3000, $drawer());

        // بيع 4 × 500 بكوبون 10% (خصم 200) من كاشير مالوش صلاحية خصم
        $batch = $as()->postJson('/api/coupons/save', ['type' => 'percent', 'value' => 10, 'name' => 'شارع', 'expires_at' => now()->addDays(10)->toDateString(), 'qty' => 1])->assertOk()->json('id');
        $code = DB::table('coupons')->where('batch_id', $batch)->value('code');
        $this->withSession(['pos_user' => ['id' => 7, 'full_name' => 'عمر', 'role' => 'user', 'permissions' => ['pos.sales'], 'shift_id' => $shift]])
            ->postJson('/api/pos/invoices/store', ['requestId' => (string) Str::uuid(), 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail', 'paymentType' => 'cash',
                'paymentMethod' => 'cash', 'storeSubTotal' => 2000, 'storeNetTotal' => 1800, 'externalSubTotal' => 0, 'discount' => 200, 'deliveryFee' => 0, 'total' => 1800, 'paidAmount' => 1800, 'dueAmount' => 0,
                'couponCode' => $code, 'items' => [['itemId' => $oil, 'name' => 'زيت', 'barcode' => '111', 'buyPrice' => 0, 'price' => 500, 'quantity' => 4, 'quantityType' => 'piece', 'total' => 2000, 'isExternal' => false]]])
            ->assertOk();
        $inv = DB::table('sales_invoices')->latest('id')->first();
        $this->assertEquals([1800, 600], [(float) $inv->net_value, (float) $inv->profit_total], 'الربح بعد خصم الكوبون = 1800 − 4 × 300');
        $this->assertEquals(-1200, $drawer());

        // مرتجع بيع قطعة (نقدي من الدرج: 450 بعد توزيع الخصم أو 500 حسب قاعدة المرتجع) + مرتجع مورد 2 نقدي في الخزنة + مصروف 100 من الدرج
        $line = (int) DB::table('sales_invoice_items')->where('sales_invoice_id', $inv->id)->value('id');
        $as()->postJson('/api/returns/partial/save', ['invoiceNumber' => (string) $inv->order_no, 'items' => [['id' => $line, 'quantity' => 1]]])->assertOk();
        $refund = (float) DB::table('sales_returns')->sum('total');
        $pLine = DB::table('purchase_invoice_items')->where('purchase_invoice_id', $p['id'])->value('id');
        $as()->postJson('/api/purchases/returns/save', ['supplierId' => (string) $sup, 'supplier' => 'مورد', 'settlementType' => 'cash', 'safe' => $khazna,
            'items' => [['purchaseInvoiceId' => $p['id'], 'purchaseItemId' => $pLine, 'quantity' => 2, 'cost' => 300]]])->assertOk();
        $as()->postJson('/api/expenses/save', ['date' => '2026-10-01', 'accountName' => 'مصروفات تشغيل', 'departmentName' => 'عام', 'itemName' => 'كهربا', 'amount' => 100, 'source' => 'الدرج'])->assertOk();

        $this->assertEquals(-1200 - $refund - 100, $drawer(), 'الدرج = البيع − الشراء − المرتجع − المصروف');
        $this->assertEquals(600, $safe(), 'مرتجع المورد النقدي دخل الخزنة اللي اتختارت بس');
        $this->assertEquals(10 - 4 + 1 - 2, (float) DB::table('items')->where('id', $oil)->value('qty'));

        // التقرير الشامل = تقرير الفترة، والمخزن يقفل، ورأس المال اتغير بصافي الربح
        $r = PeriodReport::build('2026-10-01', '2026-10-01');
        $cr = $as()->getJson('/api/reports/comprehensive-data?period=custom&from=2026-10-01&to=2026-10-01')->json('profits');
        $this->assertEquals($cr['netProfit'], $r['profit']['netProfit']);
        $this->assertEquals(round(600 - ($refund - 300) - 100, 2), round($r['profit']['netProfit'], 2), 'ربح 600 − ربح المرتجع − المصروف');
        $this->assertEquals(0, $r['stock']['diff']);
        $this->assertEquals(5 * 300, $r['stock']['actual']);
        $this->assertEquals(0, $r['capital']['unexplained']);
    }
}
