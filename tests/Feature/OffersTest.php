<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\Offers;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** العروض: البيع بسعر العرض مقبول، الصنف ما يدخلش في عرضين متداخلين، والإيقاف يرجّع السعر */
class OffersTest extends TestCase
{
    private int $shiftId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'كاشير', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(array $perms): self
    {
        return $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'مدير', 'role' => 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId]]);
    }

    private function item(string $name, float $price): int
    {
        return DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => $name, 'barcode' => (string) random_int(100000, 999999), 'qty' => 50,
            'last_buy_price' => 10, 'avg_cost' => 10, 'retail_price' => $price, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function sell(int $itemId, float $price): \Illuminate\Testing\TestResponse
    {
        $line = ['itemId' => $itemId, 'name' => 'x', 'barcode' => '', 'buyPrice' => 0, 'price' => $price, 'quantity' => 1, 'quantityType' => 'piece', 'total' => $price, 'isExternal' => false];
        return $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', ['requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'نقدي', 'customerPhone' => '',
            'customerAddress' => '', 'fulfillment' => 'استلام', 'priceTier' => 'retail', 'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => $price, 'storeNetTotal' => $price,
            'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0, 'total' => $price, 'paidAmount' => $price, 'dueAmount' => 0, 'items' => [$line]]);
    }

    public function test_offer_price_is_sold_overlap_blocked_and_stop_restores_price(): void
    {
        $pepper = $this->item('فلفل', 100);
        $cumin = $this->item('كمون', 60);
        $this->sell($pepper, 90)->assertStatus(403); // من غير عرض: سعر حر مرفوض

        $today = now()->toDateString(); $week = now()->addDays(7)->toDateString();
        $this->as(['pos.sales'])->postJson('/api/offers/save', ['name' => 'x', 'mode' => 'percent', 'percent' => 10, 'starts_at' => $today, 'ends_at' => $week, 'items' => [['id' => $pepper]]])->assertForbidden();
        $id = $this->as(['inventory.items'])->postJson('/api/offers/save', ['name' => 'عرض البهارات', 'mode' => 'percent', 'percent' => 10, 'starts_at' => $today, 'ends_at' => $week,
            'items' => [['id' => $pepper], ['id' => $cumin]]])->assertOk()->json('id');

        Offers::forget();
        $this->assertSame(90.0, Offers::apply($pepper, 100));
        $this->as(['pos.sales'])->getJson('/api/inventory/pos-items')->assertJsonFragment(['offer' => ['name' => 'عرض البهارات', 'percent' => 10.0, 'price' => null]]);
        $this->sell($pepper, 90)->assertOk();          // سعر العرض
        $this->sell($pepper, 100)->assertOk();         // السعر القديم مقبول برضو (شاشة لسه ما اتحدثتش)

        // نفس الصنف في عرض تاني بمدة متداخلة ← مرفوض
        $this->as(['inventory.items'])->postJson('/api/offers/save', ['name' => 'تاني', 'mode' => 'price', 'starts_at' => now()->addDays(3)->toDateString(), 'ends_at' => now()->addDays(10)->toDateString(),
            'items' => [['id' => $cumin, 'price' => 50]]])->assertStatus(422)->assertJsonFragment(['message' => 'أصناف موجودة في عرض تاني في نفس المدة: كمون (عرض البهارات)']);

        $this->as(['inventory.items'])->getJson('/api/offers')->assertJsonPath('offers.0.status', 'active');
        $this->as(['inventory.items'])->postJson("/api/offers/{$id}/stop")->assertOk();
        Offers::forget();
        $this->assertSame(100.0, Offers::apply($pepper, 100));
        $this->sell($pepper, 90)->assertStatus(403);
        $this->as(['inventory.items'])->getJson('/api/offers')->assertJsonPath('offers.0.status', 'stopped');
    }
}
