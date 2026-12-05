<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** واتساب: فاتورة التوصيل تدخل طابور السيرفر، الخدمة بتستلم بمفتاح، والنتيجة/الإدارة محمية */
class WhatsAppQueueTest extends TestCase
{
    private const TOKEN = 'test-token-0123456789abcdefghijklmnop';
    private int $shiftId;
    private int $itemId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'whatsapp.token' => self::TOKEN, 'whatsapp.url' => 'http://127.0.0.1:4895', 'whatsapp.self_url' => 'http://127.0.0.1:8787']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
        app(AdminAuthController::class)->ensureSeeded();
        $this->shiftId = DB::table('pos_shifts')->insertGetId(['uuid' => (string) Str::uuid(), 'shift_no' => 1, 'status' => 'open', 'shift_date' => now()->toDateString(),
            'started_at' => now()->subHour(), 'started_time_label' => '-', 'started_by_name' => 'كاشير', 'created_at' => now(), 'updated_at' => now()]);
        $this->itemId = DB::table('items')->insertGetId(['uuid' => (string) Str::uuid(), 'name' => 'سكر', 'barcode' => '555', 'qty' => 100, 'last_buy_price' => 20, 'avg_cost' => 20, 'retail_price' => 25, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function as(array $perms): self
    {
        return $this->withSession(['pos_user' => ['id' => 9, 'full_name' => 'كاشير 1', 'role' => 'user', 'permissions' => $perms, 'shift_id' => $this->shiftId]]);
    }

    private function sale(string $fulfillment, string $phone = ''): array
    {
        $line = ['itemId' => $this->itemId, 'name' => 'سكر', 'barcode' => '555', 'buyPrice' => 0, 'price' => 25, 'quantity' => 2, 'quantityType' => 'piece', 'total' => 50, 'isExternal' => false];
        return ['requestId' => (string) Str::uuid(), 'customerId' => null, 'customerName' => 'أحمد', 'customerPhone' => $phone, 'customerAddress' => 'شارع 9', 'fulfillment' => $fulfillment, 'priceTier' => 'retail',
            'paymentType' => 'cash', 'paymentMethod' => 'cash', 'storeSubTotal' => 50, 'storeNetTotal' => 50, 'externalSubTotal' => 0, 'discount' => 0, 'deliveryFee' => 0,
            'total' => 50, 'paidAmount' => 50, 'dueAmount' => 0, 'items' => [$line]];
    }

    /** إنستا باي والمحفظة كل واحد سطر بالاسم + جملة الدفع المفضّل، والفاضي بيتشال */
    public function test_message_has_instapay_and_wallet_lines_with_names_and_preference(): void
    {
        \App\Support\SystemSettings::putMany(['whatsapp_instapay_number' => 'ali@instapay', 'whatsapp_instapay_name' => 'علي ح.', 'whatsapp_wallet_number' => '01012345678', 'whatsapp_wallet_name' => 'علي حسن', 'whatsapp_pay_pref' => 'wallet']);
        $v = \App\Support\WhatsApp::payVars(\App\Support\SystemSettings::all());
        $this->assertSame(['ali@instapay (علي ح.)', '01012345678 (علي حسن)'], [$v['instapay'], $v['wallet']]);
        $this->assertStringContainsString('الدفع المفضّل *المحفظة*، ولو مش متاح إنستا باي', $v['pay_pref']);
        $msg = \App\Support\WhatsApp::render(['order_no' => '5'] + $v, null);
        $this->assertStringContainsString("🏦 إنستا باي: ali@instapay (علي ح.)\n📱 محفظة: 01012345678 (علي حسن)", $msg);
        \App\Support\SystemSettings::putMany(['whatsapp_instapay_number' => '', 'whatsapp_wallet_number' => '']);
        $msg = \App\Support\WhatsApp::render(['order_no' => '5'] + \App\Support\WhatsApp::payVars(\App\Support\SystemSettings::all()), null);
        $this->assertStringNotContainsString('إنستا باي', $msg, 'مفيش أرقام ← سطور الدفع بتتشال');
    }

    /** F11 من أي صفحة: المدير بس */
    public function test_drawer_from_any_page_is_for_managers_only(): void
    {
        $this->as(['pos.sales'])->postJson('/api/pos/drawer/open', ['page' => 'المخزن'])->assertForbidden();
        \App\Support\SystemSettings::putMany(['printer_primary' => 'XP-80']);
        $this->withSession(['pos_user' => ['id' => 3, 'full_name' => 'المدير', 'role' => 'system_admin', 'permissions' => ['*'], 'shift_id' => $this->shiftId]])
            ->postJson('/api/pos/drawer/open', ['page' => 'المخزن'])->assertOk()->assertJson(['ok' => true, 'printer' => 'XP-80']);
    }

    /** وضع برنامج واتساب: مفيش خدمة، الرسالة بتستنى والكاشير بيفتحها جاهزة (أو يشيلها) */
    public function test_app_mode_keeps_messages_for_the_cashier_to_open_in_whatsapp(): void
    {
        Http::fake();
        \App\Support\SystemSettings::putMany(['whatsapp_mode' => 'app']);
        $no = $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('توصيل', '01012345678'))->assertOk()->json('invoiceNumber');
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('توصيل', '01112345678'))->assertOk();
        Http::assertNothingSent();
        $d = $this->as(['pos.sales'])->getJson('/api/pos/whatsapp/pending')->assertOk()->json();
        $this->assertSame(['app', 2, '201012345678', (string) $no], [$d['mode'], $d['count'], $d['next']['to'], $d['next']['order']]);
        $this->assertStringContainsString('سكر', $d['next']['text']);
        $this->as(['pos.sales'])->postJson("/api/pos/whatsapp/{$d['next']['id']}/opened")->assertJson(['ok' => true]);
        $this->assertSame('sent', DB::table('whatsapp_messages')->find($d['next']['id'])->status);
        $n = $this->as(['pos.sales'])->getJson('/api/pos/whatsapp/pending')->json();
        $this->as(['pos.sales'])->postJson("/api/pos/whatsapp/{$n['next']['id']}/opened", ['skip' => true]);
        $this->assertSame(['failed', 0], [DB::table('whatsapp_messages')->find($n['next']['id'])->status, $this->as(['pos.sales'])->getJson('/api/pos/whatsapp/pending')->json('count')]);
        $this->as(['reports.shift'])->getJson('/api/pos/whatsapp/pending')->assertForbidden();
        \App\Support\SystemSettings::putMany(['whatsapp_mode' => 'auto']);
        $this->as(['pos.sales'])->getJson('/api/pos/whatsapp/pending')->assertJson(['mode' => 'auto', 'count' => 0]);
    }

    public function test_delivery_invoice_is_queued_server_side_and_handed_to_the_bridge_with_its_token(): void
    {
        Http::fake(['127.0.0.1:4895/*' => Http::response(['ok' => true, 'accepted' => 1], 202)]);
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('استلام', '01012345678'))->assertOk(); // استلام: مفيش رسالة
        $no = $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('توصيل', '٠١٠١٢٣٤٥٦٧٨'))->assertOk()->json('invoiceNumber');

        $m = DB::table('whatsapp_messages')->sole();
        $this->assertSame(['20' . '1012345678', (string) $no, 'sending'], [$m->to, $m->order_no, $m->status]);
        $this->assertStringContainsString("#{$no}", $m->message);
        $this->assertStringContainsString('سكر', $m->message);
        Http::assertSent(fn ($r) => $r->url() === 'http://127.0.0.1:4895/jobs' && $r->header('X-NS-Token')[0] === self::TOKEN
            && $r['callback'] === 'http://127.0.0.1:8787/api/whatsapp/report' && $r['jobs'][0]['id'] === $m->id);

        // رقم غلط ← تنبيه لرقم المحل
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('توصيل', '123'))->assertOk();
        $this->assertSame('SELF', DB::table('whatsapp_messages')->orderByDesc('id')->value('to'));
    }

    public function test_message_shows_weights_in_kilo_fractions_and_lists_every_item(): void
    {
        $q = fn ($v, $t = 'weight', $u = 'كيلو') => \App\Support\WhatsApp::qty($v, $t, $u);
        $this->assertSame(['ربع كيلو', 'نص كيلو', '1 ونص كيلو', '2 كيلو', '1/10 كيلو', '3/10 كيلو', 'تمن كيلو', '0.35 كيلو', '1.3 كيلو', '×3', '2 علبة'],
            [$q(0.25), $q('0.500'), $q(1.5), $q(2), $q(0.1), $q(0.3), $q(0.125), $q(0.35), $q(1.3), $q(3, 'piece', 'قطعة'), $q(2, 'piece', 'علبة')]);

        $item = fn ($n) => (object) ['name' => "صنف {$n}", 'qty' => 0.25, 'quantity_type' => 'weight', 'unit' => 'كيلو', 'total' => 10];
        $inv = (object) ['order_no' => 77, 'customer_address' => 'شارع 9', 'customer_zone' => 'المعادي', 'service_fee' => 10, 'invoice_discount' => 0, 'net_value' => 210, 'notes' => ''];
        $msg = \App\Support\WhatsApp::invoiceMessage($inv, array_map($item, range(1, 20)));
        $this->assertSame(20, substr_count($msg, '▫️')); // الأوردر الكبير بيظهر كله من غير قص
        $this->assertStringContainsString('صنف 20 · ربع كيلو · *10*', $msg);
        $this->assertStringContainsString('*الإجمالي: 210 ج*', $msg);
    }

    public function test_template_drops_empty_lines_and_run_mode_sends_with_rider_spaced_out(): void
    {
        $msg = \App\Support\WhatsApp::render(['order_no' => 5, 'rider_name' => '', 'rider_phone' => '', 'notes' => ''], "طلب {order_no}\n🛵 {rider_name} · {rider_phone}\n📝 {notes}\nشكراً");
        $this->assertSame("طلب 5\nشكراً", $msg);

        Http::fake(['127.0.0.1:4895/*' => Http::response(['ok' => true, 'accepted' => 1], 202)]);
        \App\Support\SystemSettings::putMany(['whatsapp_send_on' => 'run']);
        $cid = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '0450', 'name' => 'أحمد', 'phone1' => '01012345678', 'created_at' => now(), 'updated_at' => now()]);
        $ids = collect([1, 2])->map(fn () => $this->as(['pos.sales', 'delivery.riders'])->postJson('/api/pos/invoices/store', ['customerId' => $cid] + $this->sale('توصيل', '01012345678'))->assertOk());
        $ids = DB::table('sales_invoices')->orderBy('id')->pluck('id');
        $this->assertSame(0, DB::table('whatsapp_messages')->count()); // وضع التسليم: مفيش رسالة وقت الحفظ

        $rider = $this->as(['delivery.riders'])->postJson('/api/pos/riders/save', ['name' => 'محمود', 'phone' => '01111111111'])->assertOk()->json('rider.id');
        $this->as(['pos.sales'])->postJson('/api/pos/dispatch', ['rider_id' => $rider, 'orders' => $ids->map(fn ($id) => ['id' => $id])->all()])->assertOk();
        $rows = DB::table('whatsapp_messages')->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertStringContainsString('محمود · 01111111111', $rows[0]->message);
        $this->assertStringContainsString('*0450*', $rows[0]->message);
        $this->assertSame(0, (int) $rows[0]->delay_sec);
        $this->assertTrue($rows[1]->delay_sec >= 60 && $rows[1]->delay_sec <= 120);

        // رد العميل: 2 = مشكلة في العنوان ← يتسجل ويطلع تنبيه
        DB::table('whatsapp_messages')->update(['status' => 'sent', 'sent_to' => '201012345678', 'sent_at' => now()]);
        $this->postJson('/api/whatsapp/report', ['type' => 'reply', 'from' => '201012345678', 'choice' => '2'], ['X-NS-Token' => self::TOKEN])->assertJson(['ok' => true]);
        $this->assertSame('2', DB::table('whatsapp_messages')->orderByDesc('id')->value('reply'));
        $this->assertSame(1, DB::table('security_alerts')->where('type', 'whatsapp_reply')->count());
    }

    public function test_bridge_down_never_blocks_saving_and_message_waits_in_queue(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'));
        $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', $this->sale('توصيل', '01012345678'))->assertOk();
        $this->assertSame('pending', DB::table('whatsapp_messages')->value('status'));
    }

    public function test_report_needs_the_bridge_token_and_management_needs_settings_permission(): void
    {
        $id = DB::table('whatsapp_messages')->insertGetId(['to' => '201012345678', 'message' => 'x', 'status' => 'sending', 'created_at' => now(), 'updated_at' => now()]);
        $this->postJson('/api/whatsapp/report', ['id' => $id, 'ok' => true])->assertUnauthorized();
        $this->postJson('/api/whatsapp/report', ['id' => $id, 'ok' => true], ['X-NS-Token' => 'wrong-token-0123456789abcdefghijk'])->assertUnauthorized();
        $this->postJson('/api/whatsapp/report', ['id' => $id, 'ok' => true, 'sentTo' => '201012345678'], ['X-NS-Token' => self::TOKEN])->assertOk();
        $this->assertSame('sent', DB::table('whatsapp_messages')->value('status'));

        $this->as(['pos.sales'])->getJson('/api/whatsapp/queue')->assertForbidden(); // الكاشير ما يشوفش ولا يمسح الطابور
        $this->as(['pos.sales'])->postJson('/api/whatsapp/delete', ['scope' => 'queue'])->assertForbidden();

        Http::fake(['127.0.0.1:4895/*' => Http::response(['ok' => true])]);
        DB::table('whatsapp_messages')->insert([['to' => 'SELF', 'message' => 'a', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()], ['to' => 'SELF', 'message' => 'b', 'status' => 'failed', 'created_at' => now(), 'updated_at' => now()]]);
        $mgr = fn () => $this->as(['settings.manage']);
        $this->assertCount(3, $mgr()->getJson('/api/whatsapp/queue')->assertOk()->json('rows'));
        $mgr()->postJson('/api/whatsapp/delete', ['scope' => 'queue'])->assertJson(['n' => 2]); // بيمسح اللي ما اتبعتش بس
        $this->assertSame(['sent'], DB::table('whatsapp_messages')->pluck('status')->all());
    }

    public function test_group_link_goes_in_first_five_messages_per_customer_and_can_be_reset(): void
    {
        Http::fake(['127.0.0.1:4895/*' => Http::response(['ok' => true], 202)]);
        \App\Support\SystemSettings::putMany(['whatsapp_group_link' => 'https://chat.whatsapp.com/ABC']);
        $cid = DB::table('customers')->insertGetId(['uuid' => (string) Str::uuid(), 'code' => '2005', 'name' => 'حسن', 'phone1' => '01012345678', 'created_at' => now(), 'updated_at' => now()]);
        foreach (range(1, 6) as $n) $this->as(['pos.sales'])->postJson('/api/pos/invoices/store', ['customerId' => $cid] + $this->sale('توصيل', '01012345678'))->assertOk();
        $with = DB::table('whatsapp_messages')->orderBy('id')->pluck('message')->map(fn ($m) => str_contains($m, 'https://chat.whatsapp.com/ABC'))->all();
        $this->assertSame([true, true, true, true, true, false], $with);
        $this->assertSame(5, (int) DB::table('customers')->where('id', $cid)->value('wa_group_sent'));

        $this->as(['customers.manage'])->postJson("/api/customers/{$cid}/wa-group-reset")->assertOk();
        $this->assertSame(0, (int) DB::table('customers')->where('id', $cid)->value('wa_group_sent'));
        DB::table('customers')->update(['wa_group_sent' => 5]);
        $this->as(['customers.manage'])->postJson('/api/customers/all/wa-group-reset')->assertOk()->assertJson(['n' => 1]);
        $this->assertSame(0, (int) DB::table('customers')->value('wa_group_sent'));
    }

    public function test_contacts_vcf_has_named_code_international_phones_and_new_only_option(): void
    {
        $add = fn ($code, $name, $p1, $p2 = null, $addr = null) => DB::table('customers')->insert(['uuid' => (string) Str::uuid(), 'code' => $code, 'name' => $name, 'phone1' => $p1, 'phone2' => $p2, 'addr1' => $addr, 'created_at' => now(), 'updated_at' => now()]);
        $add('2005', 'حسن', '01012345678', '٠١١٢٣٤٥٦٧٨٩', 'شارع 9, المعادي');
        $add('2006', 'بدون رقم', '');
        $res = $this->as(['customers.manage'])->get('/api/customers/contacts.vcf')->assertOk();
        $this->assertStringContainsString('text/vcard', $res->headers->get('Content-Type'));
        $v = $res->getContent();
        $this->assertSame(1, substr_count($v, 'BEGIN:VCARD'));
        foreach (["VERSION:3.0", "FN:حسن - 2005", "TEL;TYPE=CELL:+201012345678", "TEL;TYPE=CELL:+201123456789", "NOTE:شارع 9\, المعادي"] as $line) $this->assertStringContainsString($line . "\r\n", $v);

        $this->assertStringNotContainsString('BEGIN', $this->as(['customers.manage'])->get('/api/customers/contacts.vcf?new=1')->getContent());
        $this->travel(1)->minutes();
        $add('2007', 'جديد', '1098765432');
        $v = $this->as(['customers.manage'])->get('/api/customers/contacts.vcf?new=1')->getContent();
        $this->assertSame(1, substr_count($v, 'BEGIN:VCARD'));
        $this->assertStringContainsString('FN:جديد - 2007', $v);
    }
}
