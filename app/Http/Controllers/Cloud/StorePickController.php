<?php

namespace App\Http\Controllers\Cloud;

use App\Support\WebAi;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** اختيار أصناف الفرع للموقع وتجهيزها قبل النشر (محلي للمالك بس لحد دلوقتي: WEB_MATCH) */
class StorePickController extends StoreAdminController
{
    protected const ON = 'CASE WHEN w.published = 1 OR (w.published IS NULL AND i.online = 1) THEN 1 ELSE 0 END';

    protected function shop(Request $r): object
    {
        abort_unless(config('license.web_match'), 404);
        return parent::shop($r);
    }

    public function view(Request $r)
    {
        abort_unless(config('license.web_match'), 404);
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless($this->approver($u), 403);
        return view('cloud.store-pick', ['mode' => $r->is('*/prepare') ? 'prepare' : 'pick', 'shops' => $this->shops($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]);
    }

    protected function base(object $s)
    {
        return DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $s->store_uuid);
    }

    protected function filtered(object $s, Request $r)
    {
        $q = WebShop::search($this->base($s), (string) $r->input('q'), true);
        if ($r->filled('cat')) $q->where('i.category', $r->cat === '-' ? null : $r->cat);
        $f = $r->input('f');
        if ($f === 'picked') $q->where('w.picked', true);
        if (in_array($f, ['on', 'off'], true)) $q->whereRaw(self::ON . ' = ?', [$f === 'on' ? 1 : 0]);
        if ($f === 'img') $q->whereNotNull('w.image');
        return $q;
    }

    public function items(Request $r)
    {
        $s = $this->shop($r);
        $q = $this->filtered($s, $r);
        $total = (clone $q)->count();
        $rows = $q->orderBy('i.name')->forPage(max(1, (int) $r->input('page', 1)), 60)
            ->get(['i.local_id as id', 'i.name', 'i.barcode', 'i.category', 'i.unit', 'i.qty', 'i.retail_price as price', 'w.image', 'w.picked', DB::raw(self::ON . ' as on_site')])
            ->map(fn ($x) => ['id' => (int) $x->id, 'name' => $x->name, 'barcode' => $x->barcode, 'cat' => $x->category, 'unit' => $x->unit ?: 'قطعة', 'qty' => (float) $x->qty,
                'price' => (float) $x->price, 'image' => $x->image ? '/storage/' . $x->image : null, 'picked' => (bool) $x->picked, 'on' => (bool) $x->on_site]);
        $b = $this->base($s);
        return response()->json(['rows' => $rows, 'total' => $total,
            'cats' => (clone $b)->groupBy('i.category')->orderByDesc('n')->get(['i.category as name', DB::raw('count(*) as n')]),
            'stats' => ['all' => (clone $b)->count(), 'img' => (clone $b)->whereNotNull('w.image')->count(), 'off' => (clone $b)->whereRaw(self::ON . ' = 0')->count(), 'picked' => (clone $b)->where('w.picked', true)->count(), 'on' => (clone $b)->whereRaw(self::ON . ' = 1')->count(),
                'ready' => (clone $b)->where('w.picked', true)->whereRaw(self::ON . ' = 0')->count()]]);
    }

    protected function put(object $s, array $ids, array $set): void
    {
        $t = fn () => DB::table('web_items')->where('store_uuid', $s->store_uuid);
        foreach (array_chunk($ids, 500) as $chunk) {
            $have = $t()->whereIn('local_id', $chunk)->pluck('local_id')->map(fn ($i) => (int) $i)->all();
            if ($have) $t()->whereIn('local_id', $have)->update($set + ['updated_at' => now()]);
            $new = array_map(fn ($id) => $set + ['store_uuid' => $s->store_uuid, 'local_id' => $id, 'created_at' => now(), 'updated_at' => now()], array_values(array_diff($chunk, $have)));
            foreach (array_chunk($new, 100) as $n) DB::table('web_items')->insert($n);
        }
    }

    /** تحديد/إلغاء: أصناف بعينها أو كل اللي ظاهر بالفلتر، وبيتحفظ مع كل ضغطة */
    public function pick(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['on' => 'required|boolean', 'ids' => 'array|max:5000', 'ids.*' => 'integer', 'all' => 'boolean']);
        $ids = !empty($d['all']) ? $this->filtered($s, $r)->limit(5000)->pluck('i.local_id')->all()
            : $this->base($s)->whereIn('i.local_id', $d['ids'] ?? [])->pluck('i.local_id')->all();
        $this->put($s, $ids = array_map('intval', $ids), ['picked' => (bool) $d['on']]);
        // اللي موجود قبل كده في المكتبة (صورة + وصف) بيتربط على طول
        return response()->json(['n' => count($ids), 'linked' => $d['on'] ? WebAi::link($s, $ids) : 0]);
    }

    /** المختار ولسه مش على الموقع، للتجهيز */
    public function ready(Request $r)
    {
        $s = $this->shop($r);
        WebAi::link($s, $this->base($s)->where('w.picked', true)->whereNull('w.image')->limit(2000)->pluck('i.local_id')->map(fn ($i) => (int) $i)->all()); // المختار قبل الربط التلقائي
        return response()->json(['rows' => $this->base($s)->where('w.picked', true)->whereRaw(self::ON . ' = 0')->orderBy('i.category')->orderBy('i.name')->limit(1000)
            ->get(['i.local_id as id', 'i.name', 'i.barcode', 'i.category as cat', 'i.unit', 'i.retail_price as price', 'w.image', 'w.description'])
            ->map(fn ($x) => ['id' => (int) $x->id, 'name' => $x->name, 'barcode' => $x->barcode, 'cat' => $x->cat, 'unit' => $x->unit ?: 'قطعة', 'price' => (float) $x->price,
                'image' => $x->image ? '/storage/' . $x->image : null, 'description' => $x->description] + WebAi::view($s->store_uuid, (int) $x->id)), 'usage' => WebAi::usage($s->store_uuid)]);
    }

    /** وصف صنف أو شيله من الموقع أو نشر مجموعة */
    public function update(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['ids' => 'required|array|max:5000', 'ids.*' => 'integer', 'do' => 'required|in:desc,publish,unpublish,unpick', 'description' => 'nullable|string|max:2000']);
        $ids = $this->base($s)->whereIn('i.local_id', $d['ids'])->pluck('i.local_id')->map(fn ($i) => (int) $i)->all();
        $this->put($s, $ids, match ($d['do']) {
            'desc' => ['description' => trim((string) ($d['description'] ?? '')) ?: null],
            'publish' => ['published' => true],
            'unpublish' => ['published' => false, 'picked' => false],
            'unpick' => ['picked' => false],
        });
        return response()->json(['n' => count($ids), 'message' => $d['do'] === 'publish' ? 'اتنشر ' . count($ids) . ' صنف على الموقع' : 'تم الحفظ']);
    }

    public function image(Request $r)
    {
        $s = $this->shop($r);
        $r->validate(['id' => 'required|integer', 'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096'], ['file.image' => 'الملف لازم يكون صورة.', 'file.max' => 'الصورة أكبر من 4 ميجا.']);
        abort_unless($this->base($s)->where('i.local_id', $r->id)->exists(), 404);
        $old = DB::table('web_items')->where('store_uuid', $s->store_uuid)->where('local_id', $r->id)->value('image');
        $path = $r->file('file')->store("web/{$s->store_uuid}/p", 'public');
        if ($old) Storage::disk('public')->delete($old);
        $this->put($s, [(int) $r->id], ['image' => $path]);
        return response()->json(['url' => '/storage/' . $path]);
    }

    /** صور مرشحة لصنف (auto = صورة بنفس الباركود من مكتبتنا بتتحط على طول) */
    public function ai(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['id' => 'required|integer', 'auto' => 'boolean']);
        @set_time_limit(240);
        return response()->json(WebAi::suggest($s, (int) $d['id'], (bool) ($d['auto'] ?? false)) + ['usage' => WebAi::usage($s->store_uuid)]);
    }

    public function aiChoose(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['id' => 'required|integer', 'n' => 'required|integer|min:0|max:9']);
        return response()->json(['url' => WebAi::choose($s, (int) $d['id'], (int) $d['n']) ?? abort(404, 'الصورة دي مش موجودة، اعمل اقتراح تاني')]);
    }
}
