<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\PeriodReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** تقرير الفترة: رصيد أول 10 × 250 + شراء 300/350/400 + بيع ومرتجع وعجز ومصروف وسحب ← المخزن يقفل ورأس المال يتغير بصافي الربح − المسحوبات */
class PeriodReportTest extends TestCase
{
    private int $shiftId;
    private int $oil;
    private int $sup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->travelTo(Carbon::parse('2026-10-01 10:00'));
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'opening_cash' => 0, 'created_at' => now(), 'updated_at' => now()]);
        // بضاعة أول المدة متسجلة من غير حركة (زي الاستيراد من إكسيل) + 5000 في الدرج
        $this->oil = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'زيت', 'barcode' => '111', 'qty' => 10, 'last_buy_price' => 250, 'avg_cost' => 250, 'retail_price' => 500, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('safes')->where('code', '001')->update(['opening_balance' => 5000]);
        $this->sup = $this->as()->postJson('/api/suppliers/save', ['contact' => 'مورد', 'openingBalance' => 0, 'balanceType' => 'credit'])->assertOk()->json('supplier.id');
    }

    private function as(): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $this->shiftId]]);
    }

    private function buy(float $qty, float $cost, string $type): void
    {
        $this->as()->postJson('/api/purchases/save', ['supplierId' => $this->sup, 'supplier' => 'مورد', 'paymentType' => $type, 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'invoiceDiscount' => 0, 'invoiceExtra' => 0, 'items' => [['product' => ['id' => $this->oil, 'name' => 'زيت'], 'quantity' => $qty, 'cost' => $cost, 'sell' => 500]]])->assertOk();
    }

    public function test_stock_reconciles_and_capital_moves_by_net_profit(): void
    {
        // يوم 1: شراء 10 × 300 كاش من الدرج و 10 × 350 آجل ← متوسط 300
        $this->buy(10, 300, 'cash');
        $this->buy(10, 350, 'credit');
        // يوم 2: بيع 5 × 500 ثم مرتجع 1
        $this->travelTo(Carbon::parse('2026-10-02 12:00'));
        $this->as()->postJson('/api/pos/invoices/store', ['requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail',
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => 2500, 'storeNetTotal' => 2500, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0, 'total' => 2500,
            'paidAmount' => 2500, 'dueAmount' => 0, 'items' => [['itemId' => $this->oil, 'name' => 'زيت', 'barcode' => '', 'buyPrice' => 0, 'price' => 500, 'quantity' => 5, 'quantityType' => 'piece', 'total' => 2500, 'isExternal' => false]]])->assertOk();
        $line = (int) DB::table('sales_invoice_items')->where('item_id', $this->oil)->value('id');
        $this->as()->postJson('/api/returns/partial/save', ['invoiceNumber' => '1', 'items' => [['id' => $line, 'quantity' => 1]]])->assertOk();
        // يوم 3: شراء 14 × 400 آجل ← متوسط 335، عجز 1، مصروف 100، سحب 200 من الدرج
        $this->travelTo(Carbon::parse('2026-10-03 15:00'));
        $this->buy(14, 400, 'credit');
        $this->assertEquals(335, (float) DB::table('items')->where('id', $this->oil)->value('avg_cost'));
        $this->as()->postJson('/api/inventory/adjustments/save', ['date' => '2026-10-03', 'mode' => 'manual', 'statement' => 'جرد', 'rows' => [['productId' => $this->oil, 'newBalance' => 39]]])->assertOk();
        $this->as()->postJson('/api/expenses/save', ['date' => '2026-10-03', 'accountName' => 'مصروفات تشغيل', 'departmentName' => 'عام', 'itemName' => 'كهربا', 'amount' => 100, 'source' => 'الدرج'])->assertOk();
        DB::table('safe_transactions')->insert(['uuid' => (string) Str::uuid(), 'safe_id' => DB::table('safes')->where('code', '001')->value('id'), 'tx_date' => '2026-10-03',
            'time_label' => '-', 'type' => 'withdraw', 'amount' => 200, 'statement' => 'سحب المالك', 'created_at' => now(), 'updated_at' => now()]);

        // كل الفترة (من أول حركة): 2500 + 12100 − 1500 + 300 − 335 = 13065 = 39 × 335
        $r = PeriodReport::build();
        $this->assertSame('2026-10-01', $r['range']['from']);
        $s = $r['stock'];
        $this->assertEquals([2500, 12100, 0, -1500, 300, -335, 0], [$s['start'], $s['pur'], $s['pur_ret'], $s['cogs'], $s['sal_ret'], $s['adj'], $s['other']]);
        $this->assertEquals(13065, $s['computed']);
        $this->assertEquals(13065, $s['actual']);
        $this->assertEquals(0, $s['diff']);

        // الربح = (2500 − 1500) − (500 − 300) − 100 − 335 = 365، ونفس رقم التقرير الشامل
        $cr = $this->as()->getJson('/api/reports/comprehensive-data?period=custom&from=2026-10-01&to=2026-10-03')->json('profits');
        $this->assertEquals(365, $r['profit']['netProfit']);
        $this->assertEquals($cr['netProfit'], $r['profit']['netProfit']);
        $this->assertEquals(365, round(array_sum(array_column($r['plDays'], 8)), 2), 'الأرباح يوم بيوم = صافي الربح');

        // النقدية 5000 − 3000 + 2500 − 500 − 100 − 200 = 3700، والموردين 3500 + 5600
        $this->assertEquals([5000, 3700], [$r['cash']['start'], $r['cash']['end']]);
        $this->assertEquals([0, 9100], [$r['suppliers']['start'], $r['suppliers']['end']]);
        $c = $r['capital'];
        $this->assertEquals([7500, 7665, 165, 200, 0], [$c['start'], $c['end'], $c['change'], $c['withdrawals'], $c['unexplained']]);
        $this->assertEquals(['2026-10-03', 13065, 3700, 0, 9100, 7665], end($r['series']));
        $this->assertEquals([9000, 2000, 0, 3500, 7500], array_slice($r['series'][0], 1), 'آخر يوم 1');

        // من يوم 2: أول المدة = رصيد آخر يوم 1 بالتكلفة وقتها (20 × 300)
        $r2 = $this->as()->getJson('/api/reports/period-data?from=2026-10-02&to=2026-10-03')->assertOk()->json();
        $this->assertEquals([9000, 5600, -1500, 300, -335, 13065, 0], [$r2['stock']['start'], $r2['stock']['pur'], $r2['stock']['cogs'], $r2['stock']['sal_ret'], $r2['stock']['adj'], $r2['stock']['computed'], $r2['stock']['diff']]);
        $this->assertEquals([7500, 7665, 0], [$r2['capital']['start'], $r2['capital']['end'], $r2['capital']['unexplained']]);
        $this->assertEquals(365, $r2['profit']['netProfit']);

        // يوم 1 بس (فترة قديمة): آخر المدة من الدفتر 20 × 300
        $r1 = PeriodReport::build('2026-10-01', '2026-10-01');
        $this->assertEquals([2500, 6500, 9000, 9000, 0], [$r1['stock']['start'], $r1['stock']['pur'], $r1['stock']['computed'], $r1['stock']['actual'], $r1['stock']['diff']]);
    }
}
