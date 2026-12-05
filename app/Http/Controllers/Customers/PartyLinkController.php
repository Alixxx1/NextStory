<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Support\PartyLink;
use App\Support\PosAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** العميل اللي هو مورد كمان: شاشة الربط (اقتراحات بنفس التليفون + اختيار يدوي)، فك الربط، المقاصة، وكشف الحساب الموحّد */
class PartyLinkController extends Controller
{
    private function manager(): void
    {
        abort_unless(PosAuth::isManager() || PosAuth::hasPermission('settings.manage'), 403, 'الربط وفكه والمقاصة للمدير بس');
    }

    public function page()
    {
        return view('customers.party-links');
    }

    public function index(Request $r)
    {
        $like = fn ($q) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim((string) $q)) . '%';
        $linkedC = DB::table('party_links')->pluck('customer_id');
        $linkedS = DB::table('party_links')->pluck('supplier_id');
        $out = ['enabled' => PartyLink::enabled(), 'links' => DB::table('party_links')->orderByDesc('id')->get()->map(fn ($l) => PartyLink::info($l))->values()];
        if ($r->filled('qc')) $out['customers'] = DB::table('customers')->whereNull('deleted_at')->whereNotIn('id', $linkedC)
            ->where(fn ($q) => $q->where('name', 'like', $like($r->qc))->orWhere('code', $r->qc)->orWhere('phone1', 'like', $like($r->qc)))->orderBy('name')->limit(30)
            ->get(['id', 'code', 'name', 'phone1 as phone', 'balance', 'balance_type'])->map(fn ($c) => ['id' => (int) $c->id, 'code' => $c->code, 'name' => $c->name, 'phone' => $c->phone, 'balance' => PartyLink::customerSigned($c)]);
        if ($r->filled('qs')) $out['suppliers'] = DB::table('suppliers')->whereNull('deleted_at')->whereNotIn('id', $linkedS)->where(fn ($q) => $q->whereNull('is_system')->orWhere('is_system', false))
            ->where(fn ($q) => $q->where('company', 'like', $like($r->qs))->orWhere('contact', 'like', $like($r->qs))->orWhere('code', $r->qs)->orWhere('phone', 'like', $like($r->qs)))->orderBy('company')->limit(30)
            ->get(['id', 'code', 'company', 'contact', 'phone', 'balance', 'balance_type'])->map(fn ($s) => ['id' => (int) $s->id, 'code' => $s->code, 'name' => $s->company ?: $s->contact, 'phone' => $s->phone, 'balance' => PartyLink::supplierSigned($s)]);
        if ($r->boolean('suggest')) $out['suggestions'] = PartyLink::suggestions();
        return response()->json($out);
    }

    public function link(Request $r)
    {
        $this->manager();
        $d = $r->validate(['customer_id' => 'required|integer', 'supplier_id' => 'required|integer']);
        $err = DB::transaction(fn () => PartyLink::link($d['customer_id'], $d['supplier_id']));
        return $err ? response()->json(['ok' => false, 'message' => $err], 422) : response()->json(['ok' => true, 'link' => PartyLink::info(PartyLink::forCustomer($d['customer_id']))]);
    }

    public function unlink(int $id)
    {
        $this->manager();
        return response()->json(['ok' => PartyLink::unlink($id)]);
    }

    public function settle(Request $r, int $id)
    {
        $this->manager();
        $amount = $r->validate(['amount' => 'nullable|numeric|min:0.01|max:100000000'])['amount'] ?? null;
        return response()->json(['ok' => true, 'link' => PartyLink::settle($id, $amount !== null ? (float) $amount : null)]);
    }

    /** كشف الحساب الموحّد (?customer= أو ?supplier=) */
    public function statement(Request $r)
    {
        $l = $r->filled('customer') ? PartyLink::forCustomer((int) $r->customer) : ($r->filled('supplier') ? PartyLink::forSupplier((int) $r->supplier) : null);
        if (!$l) return $r->expectsJson() ? response()->json(['message' => 'مش مربوط'], 404) : redirect('/customers');
        return $r->expectsJson() ? response()->json(PartyLink::statement($l)) : view('customers.party-statement', ['st' => PartyLink::statement($l)]);
    }
}
