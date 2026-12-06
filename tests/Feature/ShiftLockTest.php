<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** أي حاجة اتسجلت في وردية اتقفلت ما تتعدلش ولا تتمسح، واللي في الوردية المفتوحة عادي */
class ShiftLockTest extends TestCase
{
    private int $shift;
    private int $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shift = $this->openShift(1);
        $this->item = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'بيض', 'barcode' => '777', 'qty' => 0, 'retail_price' => 5, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function openShift(int $no): int
    {
        return DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => $no, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now(), 'started_time_label' => '-', 'started_by_name' => 'مدير', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(): self
    {
        return $this->withSession(['pos_user' => ['id' => 1, 'full_name' => 'مدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $this->shift]]);
    }

    private function buy(?int $id = null, int $qty = 1200)
    {
        return $this->as()->postJson('/api/purchases/save', ['id' => $id, 'supplierId' => 'cash-supplier', 'paymentType' => 'cash', 'paymentMethod' => 'cash', 'source' => 'drawer', 'paid' => 0,
            'items' => [['product' => ['id' => $this->item, 'name' => 'بيض', 'barcode' => '777'], 'quantity' => $qty, 'cost' => 4, 'sell' => 5]]]);
    }

    private function expense()
    {
        return $this->as()->postJson('/api/expenses/save', ['date' => now()->toDateString(), 'accountName' => 'تشغيل', 'departmentName' => 'عام', 'itemName' => 'كهربا', 'amount' => 50, 'source' => 'الدرج'])->assertOk()->json('expense.id');
    }

    public function test_documents_of_a_closed_shift_cannot_be_edited_or_deleted(): void
    {
        $inv = $this->buy()->assertOk()->json('invoice.id');
        $exp = $this->expense();
        $this->buy($inv, 1100)->assertOk(); // الوردية لسه مفتوحة: التعديل عادي
        $this->assertEquals(1100, DB::table('items')->value('qty'));

        $this->travel(5)->minutes();
        DB::table('pos_shifts')->where('id', $this->shift)->update(['status' => 'closed', 'ended_at' => now()]);
        $this->travel(1)->minutes();
        $this->shift = $this->openShift(2);

        $this->buy($inv, 50)->assertStatus(422)->assertJsonFragment(['message' => 'فاتورة المشتريات دي اتسجلت في وردية اتقفلت، فما ينفعش تتعدل ولا تتمسح. صلّحها بعملية جديدة في الوردية المفتوحة (مرتجع أو تسوية أو سند).']);
        $this->as()->deleteJson('/api/purchases/' . $inv)->assertStatus(422);
        $this->as()->deleteJson('/api/expenses/' . $exp)->assertStatus(422);
        $this->assertEquals(1100, DB::table('items')->value('qty')); // المخزن ما اتلمسش
        $this->assertNull(DB::table('purchase_invoices')->where('id', $inv)->value('deleted_at'));
        $this->assertFalse($this->as()->getJson('/api/expenses/bootstrap?from=2000-01-01&to=2100-01-01')->collect('initialExpenses')->firstWhere('id', $exp)['shiftOpen'] ?? true);

        // اللي في الوردية الجديدة بيتعدل ويتمسح عادي
        $this->as()->deleteJson('/api/expenses/' . $this->expense())->assertOk();
        $this->as()->deleteJson('/api/purchases/' . $this->buy(null, 10)->assertOk()->json('invoice.id'))->assertOk();
        $this->assertEquals(1100, DB::table('items')->value('qty'));
    }
}
