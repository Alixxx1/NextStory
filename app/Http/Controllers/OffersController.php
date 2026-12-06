<?php

namespace App\Http\Controllers;

use App\Support\PosAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** العروض: إنشاء/تعديل/تجديد/إيقاف. الصنف ما يدخلش في عرضين مدتهم متداخلة، والعرض بيخلص لوحده بالتاريخ */
class OffersController extends Controller
{
    public function index()
    {
        return view('sales.offers');
    }

    public function list()
    {
        $today = now()->toDateString();
        $items = DB::table('offer_items as i')->join('items as p', 'p.id', '=', 'i.item_id')
            ->get(['i.offer_id', 'i.item_id', 'i.offer_price', 'p.name', 'p.barcode', 'p.retail_price', 'p.unit', DB::raw('CASE WHEN p.avg_cost > 0 THEN p.avg_cost ELSE p.last_buy_price END as cost')])->groupBy('offer_id');
        $offers = DB::table('offers')->orderByDesc('id')->limit(500)->get()->map(fn ($o) => [
            'id' => (int) $o->id, 'name' => $o->name, 'mode' => $o->mode, 'percent' => (float) $o->percent,
            'startsAt' => $o->starts_at, 'endsAt' => $o->ends_at, 'createdBy' => $o->created_by, 'renewedFrom' => $o->renewed_from,
            'status' => $o->stopped_at ? 'stopped' : ($o->ends_at < $today ? 'ended' : ($o->starts_at > $today ? 'scheduled' : 'active')),
            'items' => ($items[$o->id] ?? collect())->map(fn ($i) => ['id' => (int) $i->item_id, 'name' => $i->name, 'barcode' => $i->barcode,
                'retail' => (float) $i->retail_price, 'cost' => \App\Support\PosAuth::seesCost() ? (float) $i->cost : null, 'unit' => $i->unit, 'price' => $i->offer_price !== null ? (float) $i->offer_price : null])->values(),
        ]);
        return response()->json(['offers' => $offers, 'today' => $today]);
    }

    /** حفظ عرض جديد أو تعديل عرض (id) — التجديد = عرض جديد بـ renewed_from */
    public function save(Request $r)
    {
        $d = $r->validate([
            'id' => 'nullable|integer|exists:offers,id', 'renewed_from' => 'nullable|integer|exists:offers,id',
            'name' => 'required|string|max:150', 'mode' => 'required|in:percent,price', 'percent' => 'nullable|numeric|min:0|max:100',
            'starts_at' => 'required|date', 'ends_at' => 'required|date|after_or_equal:starts_at',
            'items' => 'required|array|min:1|max:500', 'items.*.id' => 'required|integer|distinct|exists:items,id', 'items.*.price' => 'nullable|numeric|min:0',
        ]);
        if ($d['mode'] === 'percent' && !((float) ($d['percent'] ?? 0) > 0)) return response()->json(['message' => 'اكتب نسبة الخصم.'], 422);
        if ($d['mode'] === 'price' && collect($d['items'])->contains(fn ($i) => !((float) ($i['price'] ?? 0) > 0))) return response()->json(['message' => 'اكتب سعر العرض لكل صنف.'], 422);

        // الصنف مش ممكن يبقى في عرضين مدتهم متداخلة
        $clash = DB::table('offer_items as i')->join('offers as o', 'o.id', '=', 'i.offer_id')->join('items as p', 'p.id', '=', 'i.item_id')
            ->whereNull('o.stopped_at')->where('o.starts_at', '<=', $d['ends_at'])->where('o.ends_at', '>=', $d['starts_at'])
            ->when($d['id'] ?? null, fn ($q, $id) => $q->where('o.id', '!=', $id))
            ->whereIn('i.item_id', collect($d['items'])->pluck('id'))->get(['p.name', 'o.name as offer']);
        if ($clash->isNotEmpty()) {
            return response()->json(['message' => 'أصناف موجودة في عرض تاني في نفس المدة: ' . $clash->map(fn ($c) => "{$c->name} ({$c->offer})")->implode('، ')], 422);
        }

        $id = DB::transaction(function () use ($d) {
            $row = ['name' => trim($d['name']), 'mode' => $d['mode'], 'percent' => $d['mode'] === 'percent' ? round((float) $d['percent'], 2) : 0,
                'starts_at' => $d['starts_at'], 'ends_at' => $d['ends_at'], 'updated_at' => now()];
            if (!empty($d['id'])) {
                DB::table('offers')->where('id', $d['id'])->update($row);
                $id = (int) $d['id'];
                DB::table('offer_items')->where('offer_id', $id)->delete();
            } else {
                $id = DB::table('offers')->insertGetId($row + ['renewed_from' => $d['renewed_from'] ?? null, 'created_by' => PosAuth::name(), 'created_at' => now()]);
            }
            DB::table('offer_items')->insert(collect($d['items'])->map(fn ($i) => ['offer_id' => $id, 'item_id' => $i['id'],
                'offer_price' => $d['mode'] === 'price' ? round((float) $i['price'], 2) : null])->all());
            $this->touchItems($id);
            return $id;
        });
        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function stop(int $id)
    {
        abort_unless(DB::table('offers')->where('id', $id)->exists(), 404);
        DB::table('offers')->where('id', $id)->update(['stopped_at' => now(), 'updated_at' => now()]);
        $this->touchItems($id);
        return response()->json(['ok' => true]);
    }

    /** أصناف العرض اتغير سعرها ← شاشات البيع على كل الأجهزة تسحبها في ثواني (/api/pos/changes) */
    private function touchItems(int $offerId): void
    {
        DB::table('items')->whereIn('id', DB::table('offer_items')->where('offer_id', $offerId)->pluck('item_id'))->update(['updated_at' => now()]);
    }
}
