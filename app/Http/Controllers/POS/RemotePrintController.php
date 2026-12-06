<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Support\RemoteOrders;
use App\Support\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * طباعة فواتير الموبايل على الجهاز الرئيسي بنفس قالب البرنامج: أي صفحة مفتوحة عليه (nextstore-alerts.js) بتحجز الشغل وتطبعه.
 * الحجز ذري (printing) فلو فيه أكتر من نافذة الفاتورة بتتطبع مرة واحدة، ولو النافذة اتقفلت في النص بيرجع بعد دقيقتين.
 */
class RemotePrintController extends Controller
{
    public static function local(Request $r): bool
    {
        return in_array((string) $r->ip(), ['127.0.0.1', '::1'], true);
    }

    public static function pendingCount(Request $r): int
    {
        return self::local($r) && \Illuminate\Support\Facades\Schema::hasTable('remote_orders')
            ? DB::table('remote_orders')->where(fn ($q) => $q->where('print_state', 'pending')->orWhere(fn ($w) => $w->where('print_state', 'printing')->where('updated_at', '<', now()->subMinutes(2))))->count()
                + (\App\Support\SiteOrders::on() ? DB::table('site_orders')->where('print_state', 'pending')->count() : 0) : 0;
    }

    public function claim(Request $r)
    {
        abort_unless(self::local($r), 403);
        $jobs = [];
        foreach (DB::table('remote_orders')->whereIn('print_state', ['pending', 'printing'])->whereNotNull('invoice_id')->orderBy('id')->limit(5)->get() as $o) {
            $won = DB::table('remote_orders')->where('id', $o->id)->where(fn ($q) => $q->where('print_state', 'pending')->orWhere('updated_at', '<', now()->subMinutes(2)))
                ->update(['print_state' => 'printing', 'updated_at' => now()]);
            if (!$won || !($rc = self::receipt((int) $o->invoice_id))) continue;
            // مرتجع من الموبايل: إيصال المرتجع الأول (مضغوط) وبعده الفاتورة محدثة بعد خصم المرتجع
            $ret = $o->kind === 'return' ? DB::table('sales_returns')->where('return_number', json_decode((string) $o->result, true)['number'] ?? '')->first() : null;
            $jobs[] = ['id' => $o->id, 'prints' => $ret ? [[$this->returnReceipt($ret, $rc), ['titleText' => 'إيصال مرتجع', 'headerText' => 'عن فاتورة رقم ' . $rc['number'], 'compact' => true]],
                [$rc, ['titleText' => 'الفاتورة بعد المرتجع']]] : [[$rc, ['titleText' => 'فاتورة من الموبايل']]]];
        }
        foreach (\App\Support\SiteOrders::on() ? DB::table('site_orders')->where('print_state', 'pending')->orderBy('id')->limit(5)->get() : [] as $s) { // طلب الموقع وصل ← ورقة تجهيز
            if (DB::table('site_orders')->where('id', $s->id)->where('print_state', 'pending')->update(['print_state' => 'printed'])) {
                $jobs[] = ['id' => 0, 'prints' => [[\App\Support\SiteOrders::slip($s), ['titleText' => 'طلب من الموقع - تجهيز']]]];
                $got = \App\Support\SiteOrders::receive((int) $s->id) || ($got ?? false); // الورقة اتطبعت = المحل استلم الطلب وبيتجهّز
            }
        }
        !empty($got) && \App\Support\SiteOrders::later();
        return response()->json(['settings' => $jobs ? SystemSettings::all() : null, 'jobs' => $jobs]);
    }

    public function done(Request $r, int $id)
    {
        abort_unless(self::local($r), 403);
        DB::table('remote_orders')->where('id', $id)->update(['print_state' => $r->boolean('failed') ? 'pending' : 'printed', 'updated_at' => now()]);
        return response()->json(['ok' => true]);
    }

    private function returnReceipt(object $ret, array $inv): array
    {
        $items = DB::table('sales_return_items')->where('sales_return_id', $ret->id)->get()->map(fn ($l) => ['name' => $l->name, 'unit' => fmod((float) $l->quantity, 1) ? 'كيلو' : 'قطعة',
            'price' => (float) $l->price, 'quantity' => (float) $l->quantity, 'total' => (float) $l->total])->all();
        return ['number' => $ret->return_number, 'date' => (string) $ret->created_at, 'cashier' => RemoteOrders::USER, 'customerName' => $inv['customerName'], 'customerPhone' => $inv['customerPhone'],
            'customerAddress' => $inv['customerAddress'], 'items' => $items, 'subtotal' => (float) $ret->total, 'total' => (float) $ret->total, 'totalLabel' => 'إجمالي المرتجع', 'paid' => null, 'due' => 0,
            'customerBalanceBefore' => null, 'customerBalanceAfter' => null];
    }

    /** نفس بيانات "طباعة نسخة" في عارض الفاتورة (الكميات بعد المرتجع) */
    public static function receipt(int $invoiceId): ?array
    {
        $i = DB::table('sales_invoices')->find($invoiceId);
        if (!$i) return null;
        $delivery = $i->order_type === 'توصيل';
        $c = $i->customer_id ? DB::table('customers')->find($i->customer_id) : null;
        $rc = ['number' => $i->order_no, 'date' => $i->created_time_label ?: (string) $i->created_at, 'cashier' => $i->created_by, 'vip' => (bool) ($c->is_vip ?? false),
            'customerCode' => $delivery ? ($c->code ?? '') : '', 'dispatchCode' => $delivery ? '99' . str_pad((string) $i->order_no, 8, '0', STR_PAD_LEFT) : '',
            'customerName' => $c ? $i->customer_name : '', 'customerPhone' => $i->customer_phone, 'customerAddress' => $i->customer_address,
            'items' => DB::table('sales_invoice_items')->where('sales_invoice_id', $i->id)->get()->map(fn ($l) => ['name' => $l->name, 'unit' => $l->unit ?: 'قطعة', 'price' => (float) $l->price,
                'quantity' => (float) $l->qty - (float) $l->returned_qty,
                'total' => round(((float) $l->qty - (float) $l->returned_qty) * (float) $l->price, 2)])->filter(fn ($x) => $x['quantity'] > 0)->values()->all(),
            'subtotal' => (float) $i->gross_total, 'discount' => (float) $i->invoice_discount, 'deliveryFee' => (float) $i->service_fee, 'total' => (float) $i->net_value,
            'totalBeforeRounding' => (float) $i->net_value - (float) $i->rounding_adjustment, 'rounding' => (float) $i->rounding_adjustment,
            'paid' => (float) $i->paid_amount, 'due' => (float) $i->due_amount, 'customerBalanceBefore' => null, 'customerBalanceAfter' => null];
        $returned = (float) DB::table('sales_returns')->where('sales_invoice_id', $i->id)->whereNull('deleted_at')->sum('total');
        return $returned > 0 ? array_merge($rc, ['subtotal' => round(array_sum(array_column($rc['items'], 'total')), 2), 'total' => max(0, (float) $i->net_value - $returned),
            'totalBeforeRounding' => null, 'rounding' => 0, 'totalLabel' => 'الإجمالي بعد المرتجع',
            'extraRows' => [['قيمة الفاتورة الأصلية', number_format((float) $i->net_value, 2)], ['إجمالي المرتجعات', number_format($returned, 2)]]]) : $rc;
    }
}
