<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Drawer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** 1.0.5: عهدة الكاشير والجرد والعجز من الراتب، عمولة الطيار سطر لوحدها، العميل VIP، والفواتير اللي ما اتحفظتش */
class CustodyVipDraftTest extends TestCase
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
        $this->shiftId = $this->shift(1);
        $this->item = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'أرز', 'barcode' => '111', 'qty' => 100, 'last_buy_price' => 40, 'avg_cost' => 40, 'retail_price' => 50, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function shift(int $no): int
    {
        return DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => $no, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(string $name, array $perms = ['*']): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => $name, 'role' => $perms === ['*'] ? 'system_admin' : 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId]]);
    }

    private function sell(string $by, int $qty, ?string $requestId = null): void
    {
        $t = $qty * 50;
        $this->as($by)->postJson('/api/pos/invoices/store', ['requestId' => $requestId ?? (string) Str::uuid(), 'customerName' => 'نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail',
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => $t, 'storeNetTotal' => $t, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0,
            'total' => $t, 'paidAmount' => $t, 'dueAmount' => 0, 'items' => [['itemId' => $this->item, 'name' => 'أرز', 'barcode' => '', 'buyPrice' => 0, 'price' => 50,
                'quantity' => $qty, 'quantityType' => 'piece', 'total' => $t, 'isExternal' => false]]])->assertOk();
    }

    private function cashier(string $name): array
    {
        return collect($this->as('مدير')->getJson("/api/reports/shift-data?shift_id={$this->shiftId}")->assertOk()->json('cashiers'))->firstWhere('name', $name);
    }

    public function test_custody_count_shortage_and_salary_deduction(): void
    {
        $this->sell('عمر', 10); // 500
        DB::table('expenses')->insert(['uuid' => (string) Str::uuid(), 'expense_date' => now()->toDateString(), 'account_name' => 'مصروفات تشغيل', 'department_name' => 'التوصيل',
            'item_name' => 'عمولة طيار', 'amount' => 20, 'source' => 'الدرج', 'created_by' => 'عمر', 'created_at' => now(), 'updated_at' => now()]);

        $this->as('كاشير', ['pos.sales'])->postJson('/api/reports/custody', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'amount' => 1000])->assertForbidden();
        $this->as('مدير')->postJson('/api/reports/custody', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'amount' => 1000])->assertOk();

        $c = $this->cashier('عمر');
        $this->assertEquals(20, $c['rider'], 'عمولة الطيار سطر لوحدها');
        $this->assertEquals(0, $c['out']);
        $this->assertEquals(480, $c['due']);
        $this->assertEquals(1480, $c['expectedDrawer']);
        $this->assertEquals(1480, round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2), 'العهدة في الدرج');

        $this->as('مدير')->postJson('/api/reports/count', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'counted' => 1430])->assertOk()->assertJson(['diff' => -50]);
        $c = $this->cashier('عمر');
        $this->assertEquals(-50, $c['countDiff']);
        $this->assertEquals(0, DB::table('security_alerts')->where('type', 'cash_count_edited')->count());
        $this->as('مدير')->postJson('/api/reports/count', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'counted' => 1450])->assertOk()->assertJson(['diff' => -30]);
        $this->assertEquals(1, DB::table('security_alerts')->where('type', 'cash_count_edited')->count(), 'تعديل الجرد بيطلع تنبيه');

        $rows = $this->as('مدير')->getJson('/api/reports/cash-counts')->assertOk()->json('rows');
        $this->assertCount(1, $rows);
        $this->assertEquals(-30, $rows[0]['diff']);

        app(\App\Http\Controllers\Employees\EmployeeController::class)->logView();
        $emp = DB::table('employees')->insertGetId(['name' => 'عمر', 'phone' => '0100', 'created_at' => now(), 'updated_at' => now()]);
        $this->as('مدير')->postJson("/api/reports/cash-counts/{$rows[0]['id']}/settle", ['employee_id' => $emp])->assertOk();
        $this->assertDatabaseHas('employee_transactions', ['employee_id' => $emp, 'type' => 'deduction_amount', 'amount' => 30]);
        $this->as('مدير')->postJson("/api/reports/cash-counts/{$rows[0]['id']}/settle", ['employee_id' => $emp])->assertStatus(422);
        $this->as('مدير')->postJson('/api/reports/count', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'counted' => 1480])->assertStatus(422);
    }

    public function test_custody_carries_to_next_shift_and_can_be_cancelled(): void
    {
        $this->sell('عمر', 1);
        $this->as('مدير')->postJson('/api/reports/custody', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'amount' => 2000])->assertOk();
        DB::table('pos_shifts')->where('id', $this->shiftId)->update(['status' => 'closed', 'ended_at' => now()]);
        $this->as('مدير')->postJson('/api/reports/custody', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'amount' => 5])->assertStatus(422);

        $this->shiftId = $this->shift(2);
        $this->sell('عمر', 1);
        $this->assertEquals(2000, $this->cashier('عمر')['custody'], 'آخر رقم بيتنقل للوردية الجديدة');
        $this->as('مدير')->postJson('/api/reports/custody', ['shift_id' => $this->shiftId, 'user' => 'عمر', 'amount' => 0])->assertOk();
        $this->assertEquals(0, $this->cashier('عمر')['custody']);
    }

    public function test_vip_toggle_reaches_pos_and_archive(): void
    {
        $id = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '007', 'name' => 'أبو علي', 'phone1' => '0101', 'balance' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->as('مدير')->postJson("/api/customers/{$id}/vip")->assertOk()->assertJson(['vip' => true]);
        $this->assertTrue(collect($this->as('مدير')->getJson('/api/pos/bootstrap')->json('customers'))->firstWhere('id', (string) $id)['vip']);
        $this->as('مدير')->postJson("/api/customers/{$id}/vip")->assertOk()->assertJson(['vip' => false]);
    }

    public function test_drafts_check_reports_invoices_already_saved(): void
    {
        $saved = (string) Str::uuid();
        $this->sell('عمر', 1, $saved);
        $this->as('عمر', ['pos.sales'])->postJson('/api/pos/drafts/check', ['ids' => [$saved, (string) Str::uuid()]])->assertOk()->assertExactJson(['saved' => [$saved]]);
        $this->as('عمر', ['pos.sales'])->postJson('/api/pos/drafts/discard', ['by' => 'عمر', 'count' => 3, 'total' => 150])->assertOk();
        $this->assertEquals(1, DB::table('security_alerts')->where('type', 'draft_discarded')->count());
    }

    public function test_cash_handover_lowers_cashier_drawer_only(): void
    {
        $this->sell('عمر', 10); // 500
        $this->as('عمر', ['pos.sales'])->postJson('/api/pos/handovers', ['amount' => 0])->assertStatus(422);
        $id = $this->as('عمر', ['pos.sales'])->postJson('/api/pos/handovers', ['amount' => 300, 'received_by' => 'المدير'])->assertOk()->json('id');
        $this->assertEquals(300, $this->as('عمر', ['pos.sales'])->getJson('/api/pos/handovers')->assertOk()->json('total'));
        $this->assertEquals(1, DB::table('security_alerts')->where('type', 'cash_handover')->count(), 'المدير بيتنبه');

        $c = $this->cashier('عمر');
        $this->assertEquals(500, $c['due'], 'الصافي زي ما هو');
        $this->assertEquals(300, $c['handed']);
        $this->assertEquals(200, $c['expectedDrawer']);
        $this->assertEquals(200, round(Drawer::expected(DB::table('pos_shifts')->find($this->shiftId)), 2));
        $this->assertEquals(0, DB::table('expenses')->count(), 'مش مصروف');
        $this->assertEquals(300, $this->as('مدير')->getJson('/api/reports/cash-counts')->assertOk()->json('handovers.0.amount'));

        // اتعدّ غلط: 300 ← 250، والقديم يفضل في السجل
        $this->as('علي', ['pos.sales'])->putJson("/api/pos/handovers/{$id}", ['amount' => 250])->assertForbidden();
        $this->as('عمر', ['pos.sales'])->putJson("/api/pos/handovers/{$id}", ['amount' => 250])->assertOk();
        $mine = $this->as('عمر', ['pos.sales'])->getJson('/api/pos/handovers')->assertOk()->json();
        $this->assertEquals(250, $mine['summary']['handed']);
        $this->assertEquals(250, $mine['summary']['expectedDrawer'], 'الكاشير بيشوف حسابه في الوردية');
        $this->assertEquals(500, $mine['summary']['salesTotal']);
        $h = json_decode($mine['rows'][0]['history'], true);
        $this->assertEquals(['تسليم', 'تعديل'], array_column($h, 'what'));
        $this->assertEquals(300, $h[1]['from']);
        $this->assertEquals(1, DB::table('security_alerts')->where('type', 'cash_handover_edited')->count());

        $this->as('علي', ['pos.sales'])->deleteJson("/api/pos/handovers/{$id}")->assertForbidden();
        $this->as('عمر', ['pos.sales'])->deleteJson("/api/pos/handovers/{$id}")->assertOk();
        $this->assertEquals(500, $this->cashier('عمر')['expectedDrawer']);
    }

    public function test_piece_items_need_whole_quantity_weight_items_allow_fractions(): void
    {
        $post = fn (string $type, float $qty) => $this->as('عمر')->postJson('/api/pos/invoices/store', ['requestId' => (string) Str::uuid(), 'customerName' => 'نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail',
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => 50 * $qty, 'storeNetTotal' => 50 * $qty, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0,
            'total' => 50 * $qty, 'paidAmount' => 50 * $qty, 'dueAmount' => 0, 'items' => [['itemId' => $this->item, 'name' => 'أرز', 'barcode' => '', 'buyPrice' => 0, 'price' => 50,
                'quantity' => $qty, 'quantityType' => $type, 'total' => 50 * $qty, 'isExternal' => false]]]);
        $post('piece', 1.5)->assertStatus(422)->assertJsonFragment(['status' => 'error']);
        $this->assertEquals(0, DB::table('sales_invoices')->count(), 'ما اتحفظش');
        DB::table('items')->where('id', $this->item)->update(['unit' => 'كيلو']);
        $post('weight', 0.5)->assertOk();
        $post('piece', 2)->assertOk();
    }
}
