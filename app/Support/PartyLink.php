<?php

namespace App\Support;

use App\Http\Controllers\Customers\ShowController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * عميل ومورد = نفس الشخص (الإعدادات ← حساب موحّد للعميل والمورد).
 * الحسابين بيفضلوا زي ما هم (الفواتير والسندات والتقارير ما بتتغيرش)، والصافي = اللي عليه كعميل − اللي ليه كمورد:
 * موجب = عليه لك، سالب = ليه عندك. المقاصة سند تسوية على الحسابين بنفس المبلغ.
 */
class PartyLink
{
    public static function enabled(): bool
    {
        return (bool) SystemSettings::get('party_link_enabled', false);
    }

    /** رصيد العميل بإشارة: موجب = عليه */
    public static function customerSigned(?object $c): float
    {
        return $c ? round(($c->balance_type === 'credit' ? -1 : 1) * (float) $c->balance, 2) : 0.0;
    }

    /** رصيد المورد بإشارة: موجب = علينا له */
    public static function supplierSigned(?object $s): float
    {
        return $s ? round(($s->balance_type === 'debit' ? -1 : 1) * (float) $s->balance, 2) : 0.0;
    }

    public static function label(float $net): string
    {
        return abs($net) < 0.005 ? 'خالص' : ($net > 0 ? 'عليه لك ' : 'ليه عندك ') . number_format(abs($net), 2, '.', '');
    }

    /** الربط بكل بياناته (أسامي/أرصدة/صافي) */
    public static function info(object $link): array
    {
        $c = DB::table('customers')->find($link->customer_id);
        $s = DB::table('suppliers')->find($link->supplier_id);
        $cs = self::customerSigned($c);
        $ss = self::supplierSigned($s);
        $net = round($cs - $ss, 2);
        return ['id' => (int) $link->id, 'customer' => $c ? ['id' => (int) $c->id, 'code' => $c->code, 'name' => $c->name, 'phone' => $c->phone1, 'balance' => $cs] : null,
            'supplier' => $s ? ['id' => (int) $s->id, 'code' => $s->code, 'name' => $s->company ?: $s->contact, 'phone' => $s->phone, 'balance' => $ss] : null,
            'net' => $net, 'net_label' => self::label($net), 'can_settle' => $cs > 0.005 && $ss > 0.005, 'settle' => round(min(max($cs, 0), max($ss, 0)), 2)];
    }

    public static function forCustomer(int $id): ?object
    {
        return DB::table('party_links')->where('customer_id', $id)->first();
    }

    public static function forSupplier(int $id): ?object
    {
        return DB::table('party_links')->where('supplier_id', $id)->first();
    }

    /** null = اتربطوا، أو سبب الرفض */
    public static function link(int $customerId, int $supplierId): ?string
    {
        $c = DB::table('customers')->where('id', $customerId)->whereNull('deleted_at')->first();
        $s = DB::table('suppliers')->where('id', $supplierId)->whereNull('deleted_at')->first();
        if (!$c || !$s) return 'العميل أو المورد مش موجود';
        if (!empty($s->is_system)) return 'المورد النقدي ما ينفعش يتربط';
        if (self::forCustomer($customerId)) return "العميل ({$c->name}) مربوط بمورد تاني";
        if (self::forSupplier($supplierId)) return 'المورد (' . ($s->company ?: $s->contact) . ') مربوط بعميل تاني';
        DB::table('party_links')->insert(['customer_id' => $customerId, 'supplier_id' => $supplierId, 'created_by' => PosAuth::name(), 'created_at' => now(), 'updated_at' => now()]);
        SecurityAlert::raise('party_link', "ربط عميل ومورد: {$c->name}", ['العميل' => "#{$c->code} {$c->name}", 'المورد' => "#{$s->code} " . ($s->company ?: $s->contact)], null, (string) $c->code, 'info');
        return null;
    }

    public static function unlink(int $linkId): bool
    {
        $l = DB::table('party_links')->find($linkId);
        if (!$l) return false;
        $i = self::info($l);
        DB::table('party_links')->where('id', $linkId)->delete();
        SecurityAlert::raise('party_unlink', 'فك ربط عميل ومورد: ' . ($i['customer']['name'] ?? ''), ['المورد' => $i['supplier']['name'] ?? '', 'الصافي وقتها' => $i['net_label']], null, null, 'warning');
        return true;
    }

    /** مقاصة: اللي عليه كعميل قصاد اللي ليه كمورد ← سند تسوية بنفس المبلغ على الحسابين (برّه الدرج) */
    public static function settle(int $linkId, ?float $amount = null): array
    {
        return DB::transaction(function () use ($linkId, $amount) {
            $l = DB::table('party_links')->lockForUpdate()->find($linkId) ?? abort(404);
            app(ShowController::class)->recalculateAndSyncCustomerBalance($l->customer_id);
            app(SupplierController::class)->recalculateSupplierBalance($l->supplier_id);
            $i = self::info($l);
            $x = round(min($amount ?? $i['settle'], $i['settle']), 2);
            abort_if($x < 0.01, 422, 'مفيش مبلغ للمقاصة: لازم يكون عليه كعميل وليه كمورد');
            $ref = 'MQS-' . (1000 + Sequence::next('party_settle'));
            $note = "مقاصة {$ref}: " . number_format($x, 2, '.', '') . ' من حسابه كعميل قصاد حسابه كمورد';
            $now = ['transaction_date' => now()->toDateString(), 'amount' => $x, 'ref_no' => $ref, 'note' => $note, 'user_name' => PosAuth::name(), 'is_synced' => false, 'uuid' => (string) Str::uuid()];
            \App\Models\CustomerTransaction::create($now + ['customer_id' => $l->customer_id, 'type' => 'settlement', 'payment_method' => 'settlement', 'safe_name' => 'مقاصة (برّه الدرج)',
                'representative' => 'مقاصة', 'shift' => '-', 'balance_before' => $i['customer']['balance'], 'balance_after' => round($i['customer']['balance'] - $x, 2), 'is_deferred_customer' => true]);
            \App\Models\SupplierTransaction::create(array_merge($now, ['uuid' => (string) Str::uuid(), 'supplier_id' => $l->supplier_id, 'type' => 'settlement', 'direction' => 'debit', 'payment_method' => 'settlement', 'source' => 'settlement', 'shift' => '-']));
            app(ShowController::class)->recalculateAndSyncCustomerBalance($l->customer_id);
            app(SupplierController::class)->recalculateSupplierBalance($l->supplier_id);
            SecurityAlert::raise('party_settle', 'مقاصة عميل ومورد: ' . $i['customer']['name'], ['المبلغ' => $x, 'المرجع' => $ref], $x, $ref, 'info');
            return self::info(DB::table('party_links')->find($linkId));
        });
    }

    /** اقتراحات: عميل ومورد بنفس رقم التليفون (آخر 10 أرقام) ومش مربوطين */
    public static function suggestions(int $limit = 50): array
    {
        $key = fn ($p) => strlen($d = preg_replace('/\D+/', '', strtr((string) $p, ['٠' => 0, '١' => 1, '٢' => 2, '٣' => 3, '٤' => 4, '٥' => 5, '٦' => 6, '٧' => 7, '٨' => 8, '٩' => 9]))) >= 8 ? substr($d, -10) : null;
        $linkedC = DB::table('party_links')->pluck('customer_id')->flip();
        $linkedS = DB::table('party_links')->pluck('supplier_id')->flip();
        $sup = [];
        foreach (DB::table('suppliers')->whereNull('deleted_at')->where(fn ($q) => $q->whereNull('is_system')->orWhere('is_system', false))->get(['id', 'code', 'company', 'contact', 'phone', 'phone2']) as $s) {
            if (isset($linkedS[$s->id])) continue;
            foreach ([$s->phone, $s->phone2] as $p) if ($k = $key($p)) $sup[$k] ??= $s;
        }
        $out = [];
        foreach (DB::table('customers')->whereNull('deleted_at')->get(['id', 'code', 'name', 'phone1', 'phone2']) as $c) {
            if (isset($linkedC[$c->id])) continue;
            foreach ([$c->phone1, $c->phone2] as $p) {
                if (($k = $key($p)) && isset($sup[$k])) { $s = $sup[$k]; $out[] = ['customer' => ['id' => (int) $c->id, 'code' => $c->code, 'name' => $c->name, 'phone' => $c->phone1], 'supplier' => ['id' => (int) $s->id, 'code' => $s->code, 'name' => $s->company ?: $s->contact, 'phone' => $s->phone]]; break; }
            }
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    /** إضافة جديدة "عميل ومورد": يعمل الطرف التاني بنفس الاسم والتليفون ويربطهم */
    public static function supplierFor(Customer $c): void
    {
        if (self::forCustomer($c->id)) return;
        $code = str_pad((string) ((Supplier::withTrashed()->max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);
        $s = Supplier::create(['code' => $code, 'company' => $c->name, 'contact' => $c->name, 'phone' => $c->phone1, 'address' => (string) ($c->addr1 ?? ''), 'opening_balance' => 0, 'balance' => 0, 'balance_type' => 'credit', 'is_synced' => false]);
        self::link($c->id, $s->id);
    }

    public static function customerFor(Supplier $s): void
    {
        if (self::forSupplier($s->id)) return;
        $max = max((int) Customer::withTrashed()->pluck('code')->map(fn ($v) => (int) preg_replace('/\D/', '', (string) $v))->max(), (int) Customer::withTrashed()->max('id'));
        $c = Customer::create(['uuid' => (string) Str::uuid(), 'code' => str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT), 'name' => $s->company ?: $s->contact, 'phone1' => (string) ($s->phone ?: '-'),
            'phone2' => '', 'addr1' => $s->address ?: null, 'opening_balance' => 0, 'balance' => 0, 'balance_type' => 'debit', 'is_synced' => false]);
        self::link($c->id, $s->id);
    }

    /**
     * كشف الحساب الموحّد: كل حركات الحسابين بالتاريخ ورصيد صافي بعد كل سطر (موجب = عليه لك).
     * نفس معادلات إعادة حساب رصيد العميل والمورد بالظبط، فآخر رصيد = الصافي المعروض.
     */
    public static function statement(object $l): array
    {
        $rows = [];
        $add = function ($date, $text, $ref, $effect, $t) use (&$rows) {
            if (abs($effect) >= 0.005) $rows[] = ['date' => substr((string) $date, 0, 10), 'at' => (string) $t, 'text' => $text, 'ref' => (string) $ref, 'debit' => $effect > 0 ? round($effect, 2) : 0, 'credit' => $effect < 0 ? round(-$effect, 2) : 0];
        };
        $c = Customer::find($l->customer_id);
        $s = Supplier::find($l->supplier_id);
        $opening = ($c ? (float) $c->opening_balance : 0) - ($s ? (float) $s->opening_balance : 0);
        foreach (\App\Models\SalesInvoice::where('customer_id', $l->customer_id)->get() as $inv) {
            $add($inv->invoice_date, "فاتورة بيع #{$inv->order_no}", $inv->order_no, (float) $inv->net_value, $inv->created_at);
            $add($inv->invoice_date, "مدفوع في فاتورة البيع #{$inv->order_no}", $inv->order_no, -(float) $inv->paid_amount, $inv->created_at);
        }
        $invIds = \App\Models\SalesInvoice::where('customer_id', $l->customer_id)->pluck('id');
        foreach (\App\Models\SalesReturn::where('customer_id', $l->customer_id)->whereIn('sales_invoice_id', $invIds)->get() as $r) {
            $add($r->return_date ?? $r->created_at, "مرتجع بيع #{$r->return_number} (فاتورة #{$r->invoice_number})", $r->return_number, -(float) $r->total, $r->created_at);
            $add($r->return_date ?? $r->created_at, "اترد له كاش من المرتجع #{$r->return_number}", $r->return_number, (float) $r->cash_refund, $r->created_at);
        }
        $ct = ['payment' => [-1, 'سند قبض منه'], 'refund' => [1, 'سند صرف له (عميل)'], 'settlement' => [-1, 'تسوية/مقاصة على حسابه كعميل']];
        foreach (\App\Models\CustomerTransaction::where('customer_id', $l->customer_id)->get() as $t) {
            if (isset($ct[$t->type])) $add($t->transaction_date, $t->type === 'settlement' && $t->note ? $t->note : $ct[$t->type][1], $t->ref_no, $ct[$t->type][0] * (float) $t->amount, $t->created_at);
        }
        foreach (\App\Models\PurchaseInvoice::where('supplier_id', $l->supplier_id)->get() as $p) {
            $no = $p->code ?: $p->id;
            $add($p->invoice_date ?? $p->created_at, "فاتورة شراء منه #{$no}", $no, -(float) $p->total, $p->created_at);
            $add($p->invoice_date ?? $p->created_at, "مدفوع له في فاتورة الشراء #{$no}", $no, (float) $p->paid, $p->created_at);
        }
        foreach (\App\Models\PurchaseReturn::where('supplier_id', $l->supplier_id)->get() as $r) {
            $add($r->return_date ?? $r->created_at, "مرتجع مشتريات له #{$r->return_number}", $r->return_number, (float) $r->account_deduction, $r->created_at);
        }
        foreach (\App\Models\SupplierTransaction::where('supplier_id', $l->supplier_id)->get() as $t) {
            $e = match ($t->type) { 'payment' => (float) $t->amount, 'collection', 'refund' => -(float) $t->amount, 'settlement' => ($t->direction === 'debit' ? 1 : -1) * (float) $t->amount, default => 0 };
            $txt = ['payment' => 'سند صرف له (مورد)', 'collection' => 'تحصيل منه (مورد)', 'refund' => 'استرداد منه (مورد)'][$t->type] ?? ($t->note ?: 'تسوية على حسابه كمورد');
            if ($t->type === 'settlement' && str_starts_with((string) $t->ref_no, 'MQS-')) continue; // المقاصة سطر واحد (من ناحية العميل)
            $add($t->transaction_date, $txt, $t->ref_no, $e, $t->created_at);
        }
        // المقاصة: سطر العميل بيقلل النت، وسطر المورد بيزوده بنفس المبلغ ← أثرها على الصافي صفر؛ نعرضها سطر توضيحي بس
        $rows = array_map(fn ($r) => str_starts_with($r['ref'], 'MQS-') ? ['debit' => 0, 'credit' => 0, 'note' => true] + $r : $r, $rows);
        usort($rows, fn ($a, $b) => [$a['date'], $a['at']] <=> [$b['date'], $b['at']]);
        $bal = round($opening, 2);
        foreach ($rows as &$r) { $bal = round($bal + $r['debit'] - $r['credit'], 2); $r['balance'] = $bal; }
        return ['opening' => round($opening, 2), 'rows' => $rows, 'net' => $bal, 'net_label' => self::label($bal), 'info' => self::info($l)];
    }
}
