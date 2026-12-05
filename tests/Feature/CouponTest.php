<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** كوبونات الخصم: الخصم محسوب على السيرفر، الكوبون مرة واحدة مع حفظ الفاتورة، والكاشير من غير صلاحية خصم يقدر يستخدمه */
class CouponTest extends TestCase
{
    private int $shiftId;
    private int $rice;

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
        $this->rice = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'أرز', 'barcode' => '111', 'qty' => 100, 'last_buy_price' => 40, 'avg_cost' => 40,
            'retail_price' => 50, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(array $perms = ['*'], int $id = 1): self
    {
        return $this->withSession(['pos_user' => ['id' => $id, 'full_name' => $perms === ['*'] ? 'مدير' : 'عمر', 'role' => $perms === ['*'] ? 'system_admin' : 'user',
            'permissions' => $perms, 'shift_id' => $this->shiftId]]);
    }

    private function batch(array $o): string
    {
        $id = $this->as()->postJson('/api/coupons/save', $o + ['name' => 'دفعة', 'expires_at' => now()->addDays(10)->toDateString(), 'qty' => 3])->assertOk()->json('id');
        return DB::table('coupons')->where('batch_id', $id)->value('code');
    }

    private function sale(int $qty, float $discount, array $o = []): array
    {
        $sub = $qty * 50;
        return $o + ['requestId' => (string) Str::uuid(), 'customerName' => 'عميل نقدي', 'fulfillment' => 'استلام', 'priceTier' => 'retail', 'paymentType' => 'cash',
            'paymentMethod' => 'cash', 'storeSubTotal' => $sub, 'storeNetTotal' => $sub - $discount, 'externalSubTotal' => 0, 'discount' => $discount, 'deliveryFee' => 0,
            'total' => $sub - $discount, 'paidAmount' => $sub - $discount, 'dueAmount' => 0,
            'items' => [['itemId' => $this->rice, 'name' => 'أرز', 'barcode' => '111', 'buyPrice' => 0, 'price' => 50, 'quantity' => $qty, 'quantityType' => 'piece', 'total' => $sub, 'isExternal' => false]]];
    }

    public function test_percent_and_fixed_coupons_are_computed_on_server_by_cashier_without_discount_permission(): void
    {
        $cashier = ['pos.sales'];
        $pct = $this->batch(['type' => 'percent', 'value' => 10]);
        $this->assertMatchesRegularExpression('/^77\d{14}$/', $pct);
        $this->as($cashier, 7)->postJson('/api/pos/coupons/check', ['code' => $pct])->assertOk()->assertJsonPath('coupon.type', 'percent');

        // 4 × 50 = 200 ← خصم 10% = 20، الكاشير مالوش صلاحية خصم والكوبون هو التصريح
        $this->as($cashier, 7)->postJson('/api/pos/invoices/store', $this->sale(4, 20, ['couponCode' => $pct]))->assertOk()->assertJsonPath('status', 'success');
        $inv = DB::table('sales_invoices')->latest('id')->first();
        $this->assertEquals(20, (float) $inv->invoice_discount);
        $this->assertEquals(180, (float) $inv->net_value);
        $c = DB::table('coupons')->where('code', $pct)->first();
        $this->assertNotNull($c->used_at);
        $this->assertEquals($inv->id, $c->sales_invoice_id);
        $this->assertEquals(20, (float) $c->discount);

        // العميل ما يقدرش يزوّد الخصم: 50 بدل 30 ← الزيادة خصم يدوي محتاج صلاحية
        $fixed = $this->batch(['type' => 'amount', 'value' => 30, 'min_total' => 100]);
        $this->as($cashier, 7)->postJson('/api/pos/invoices/store', $this->sale(4, 50, ['couponCode' => $fixed]))->assertStatus(403);
        // أقل من الحد الأدنى للفاتورة
        $this->as($cashier, 7)->postJson('/api/pos/invoices/store', $this->sale(1, 30, ['couponCode' => $fixed]))->assertStatus(422);
        $this->as($cashier, 7)->postJson('/api/pos/invoices/store', $this->sale(4, 30, ['couponCode' => $fixed]))->assertOk();
        $this->assertEquals(170, (float) DB::table('sales_invoices')->latest('id')->value('net_value'));
        // خصم يدوي من غير كوبون لسه ممنوع على الكاشير
        $this->as($cashier, 7)->postJson('/api/pos/invoices/store', $this->sale(4, 10))->assertStatus(403);
    }

    public function test_coupon_is_single_use_idempotent_and_expiry_is_rejected(): void
    {
        $code = $this->batch(['type' => 'amount', 'value' => 20]);
        $first = $this->sale(2, 20, ['couponCode' => $code]);
        $this->as()->postJson('/api/pos/invoices/store', $first)->assertOk();
        // إعادة المحاولة بنفس requestId ← نفس الفاتورة من غير خطأ
        $this->as()->postJson('/api/pos/invoices/store', $first)->assertOk();
        // فاتورة تانية بنفس الكوبون ← مرفوض
        $this->as()->postJson('/api/pos/invoices/store', $this->sale(2, 20, ['couponCode' => $code]))->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'اتستخدم'));
        $this->assertEquals(1, DB::table('sales_invoices')->count());
        $this->as()->postJson('/api/pos/coupons/check', ['code' => $code])->assertStatus(422);

        $old = $this->batch(['type' => 'percent', 'value' => 5]);
        DB::table('coupon_batches')->update(['expires_at' => now()->subDay()->toDateString()]);
        $this->as()->postJson('/api/pos/coupons/check', ['code' => $old])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'انتهى'));
        $this->as()->postJson('/api/pos/invoices/store', $this->sale(2, 5, ['couponCode' => $old]))->assertStatus(422);
    }

    public function test_open_coupon_needs_amount_and_raises_manager_alert(): void
    {
        $code = $this->batch(['type' => 'open', 'max_discount' => 40]);
        $this->as(['pos.sales'], 7)->postJson('/api/pos/invoices/store', $this->sale(4, 0, ['couponCode' => $code]))->assertStatus(422);
        $this->as(['pos.sales'], 7)->postJson('/api/pos/invoices/store', $this->sale(4, 60, ['couponCode' => $code, 'couponAmount' => 60]))->assertStatus(422); // فوق الحد
        $this->as(['pos.sales'], 7)->postJson('/api/pos/invoices/store', $this->sale(4, 35, ['couponCode' => $code, 'couponAmount' => 35]))->assertOk();
        $this->assertEquals(165, (float) DB::table('sales_invoices')->value('net_value'));
        $alert = DB::table('security_alerts')->where('type', 'coupon_discount')->first();
        $this->assertNotNull($alert);
        $this->assertEquals(35, (float) $alert->amount);
        $this->assertStringContainsString($code, $alert->details);
        $this->assertNull($alert->seen_at); // الكاشير ← إشعار للمدير
    }

    public function test_guessing_codes_locks_the_user(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->as(['pos.sales'], 7)->postJson('/api/pos/coupons/check', ['code' => '77' . str_pad((string) $i, 14, '0', STR_PAD_LEFT)])->assertStatus(422);
        }
        $real = $this->batch(['type' => 'amount', 'value' => 10]);
        $this->as(['pos.sales'], 7)->postJson('/api/pos/coupons/check', ['code' => $real])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'كتير'));
        $this->assertTrue(DB::table('security_alerts')->where('type', 'coupon_guess')->exists());
    }
}
