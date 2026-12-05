<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Models\Customer;
use App\Models\Item;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** جهاز سجّل/عدّل/حذف صنف أو عميل ← الأجهزة التانية تاخده من /api/pos/changes من غير إعادة تحميل */
class LiveSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
    }

    public function test_changes_since_last_poll_reach_other_devices(): void
    {
        $this->getJson('/api/pos/changes')->assertUnauthorized();
        $as = $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'كاشير', 'role' => 'user', 'permissions' => ['pos.sales']]]);
        $first = $as->getJson('/api/pos/changes')->assertOk()->assertJson(['reload' => true])->json('now'); // أول مرة: تحميل كامل

        $old = Item::create(['uuid' => (string) Str::uuid(), 'name' => 'قديم', 'barcode' => '111', 'qty' => 1, 'retail_price' => 5]);
        Item::create(['uuid' => (string) Str::uuid(), 'name' => 'جديد', 'barcode' => '222', 'qty' => 1, 'retail_price' => 7]);
        $c = Customer::create(['uuid' => (string) Str::uuid(), 'code' => '050', 'name' => 'عميل جديد', 'phone1' => '01000000000']);
        $old->delete();

        $d = $as->getJson('/api/pos/changes?since=' . urlencode($first))->assertOk()->json();
        $this->assertSame(['222'], array_column($d['items'], 'barcode'));
        $this->assertSame([$old->id], $d['removedItems']);
        $this->assertSame(['050'], array_column($d['customers'], 'code'));

        $c->delete();
        $this->assertSame([(string) $c->id], $as->getJson('/api/pos/changes?since=' . urlencode($d['now']))->json('removedCustomers'));
        $as->getJson('/api/pos/changes?since=' . urlencode(now()->subDays(2)->toDateTimeString()))->assertJson(['reload' => true]); // غياب طويل ← تحميل كامل
    }
}
