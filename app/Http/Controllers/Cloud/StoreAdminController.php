<?php

namespace App\Http\Controllers\Cloud;

use App\Http\Controllers\CloudPortalController;
use App\Support\Hq;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** موقع التاجر ← المتجر الإلكتروني: طلبات الموقع، بيانات المتجر وشكله والبانرات ومناطق التوصيل (من الفرع افتراضياً وبتتعدل هنا لوحدها) — للمالك أو صلاحية الاعتماد */
class StoreAdminController extends CloudPortalController
{
    protected function shops(object $u)
    {
        $ids = $this->stores($u)->filter(fn ($s) => Hq::addon((object) ((array) $s + ['status' => 'active']), 'website'))->pluck('store_uuid');
        return DB::table('web_shops')->whereIn('store_uuid', $ids)->orderBy('id')->get();
    }

    protected function shop(Request $r): object
    {
        $u = $this->me() ?? abort(response()->json(['message' => 'سجّل الدخول مرة أخرى'], 401));
        abort_unless($this->approver($u), 403, 'المتجر الإلكتروني للمالك أو اللي عنده صلاحية الاعتماد');
        $l = $this->shops($u);
        return $l->firstWhere('id', (int) $r->input('shop')) ?? $l->first() ?? abort(404, 'المتجر الإلكتروني لسه ما اتفعّلش لفرعك، كلّم NextStore');
    }

    public function page()
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless($this->approver($u), 403);
        return view('cloud.store', ['shops' => $this->shops($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]);
    }

    public function data(Request $r)
    {
        $s = $this->shop($r);
        return response()->json(WebShop::adminData($s) + ['counts' => DB::table('web_orders')->where('store_uuid', $s->store_uuid)->groupBy('status')->pluck(DB::raw('count(*)'), 'status')]);
    }

    public function save(Request $r)
    {
        $s = $this->shop($r);
        WebShop::saveSettings($s, $r->validate(WebShop::RULES, WebShop::MSG));
        return response()->json(['message' => 'تم الحفظ']);
    }

    // ===== التصنيفات: صورة القسم، اسمه، وتصليح قسم ووحدة كل صنف (الموقع على طول، والكاشير بعملية للفرع) =====
    public function cats(Request $r)
    {
        $s = $this->shop($r);
        $units = DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->whereNotNull('unit')->where('unit', '!=', '')->distinct()->pluck('unit');
        $none = DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $s->store_uuid)->whereRaw('COALESCE(NULLIF(' . WebShop::CAT . ", ''), '') = ''")->count();
        return response()->json(['cats' => WebShop::categories($s, true), 'none' => $none,
            'units' => collect(['قطعة', 'كيلو', 'لتر', 'علبة', 'كرتونة', 'باكو'])->merge($units)->unique()->values(), 'branch' => $this->branchVersion($s)]);
    }

    public function catItems(Request $r)
    {
        $s = $this->shop($r);
        $cat = (string) $r->query('cat', '');
        return response()->json(['items' => DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $s->store_uuid)->when($cat === '', fn ($q) => $q->whereRaw('COALESCE(NULLIF(' . WebShop::CAT . ", ''), '') = ''"), fn ($q) => $q->where(DB::raw(WebShop::CAT), $cat))
            ->orderBy('i.name')->limit(2000)->get(['i.local_id as id', 'i.name', 'i.unit', 'i.retail_price as price', 'w.image', DB::raw(WebShop::CAT . ' as category')])
            ->map(fn ($i) => ['id' => (int) $i->id, 'name' => $i->name, 'unit' => $i->unit ?: 'قطعة', 'price' => (float) $i->price, 'category' => $i->category, 'image' => $i->image ? '/storage/' . $i->image : null])]);
    }

    /** قسم/وحدة صنف: الموقع بيتغير على طول (قسم الموقع + وحدة الصنف)، والفرع بياخدها بعملية (الوحدة من 1.0.35 والقسم من 1.0.37) */
    public function itemFix(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['item' => 'required|integer', 'category' => 'nullable|string|max:120', 'unit' => 'nullable|string|max:30']);
        $it = DB::table('cloud_items')->where('store_uuid', $s->store_uuid)->where('local_id', $d['item'])->first() ?? abort(404, 'الصنف مش موجود');
        $cat = trim(strip_tags((string) ($d['category'] ?? ''))); $unit = trim(strip_tags((string) ($d['unit'] ?? '')));
        abort_if($cat === '' && $unit === '', 422, 'مفيش تغيير');
        if ($cat !== '') DB::table('web_items')->updateOrInsert(['store_uuid' => $s->store_uuid, 'local_id' => $it->local_id], ['category' => $cat, 'updated_at' => now()]);
        if ($unit !== '') DB::table('cloud_items')->where('id', $it->id)->update(['unit' => $unit]);
        $catOk = version_compare($this->branchVersion($s) ?? '0', '1.0.37', '>='); // الوحدة بتوصل 1.0.35 حتى لو القسم لأ
        $note = $unit !== '' || $catOk ? $this->toBranch($s, 'item', array_filter(['item' => (int) $it->local_id, 'category' => $catOk ? $cat : '', 'unit' => $unit]), '1.0.35') : '';
        if ($cat !== '' && !$catOk) $note .= ($note ? ' ' : '، ') . 'والقسم في الكاشير هيتغيّر لما يتحدّث لنسخة 1.0.37 أو أحدث.';
        return response()->json(['message' => 'اتعدّل في الموقع' . $note]);
    }

    /** اسم القسم: الموقع على طول (صورة القسم وأصنافه بالاسم الجديد)، والكاشير من 1.0.37 */
    public function catRename(Request $r)
    {
        $s = $this->shop($r);
        $d = $r->validate(['from' => 'required|string|max:120', 'to' => 'required|string|min:2|max:120']);
        $from = $d['from']; $to = trim(strip_tags($d['to']));
        abort_if($to === $from, 422, 'نفس الاسم');
        $ids = DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $s->store_uuid)->where(DB::raw(WebShop::CAT), $from)->pluck('i.local_id');
        foreach ($ids as $id) DB::table('web_items')->updateOrInsert(['store_uuid' => $s->store_uuid, 'local_id' => $id], ['category' => $to, 'updated_at' => now()]);
        $c = DB::table('web_categories')->where('store_uuid', $s->store_uuid)->where('name', $from)->first();
        if ($c && !DB::table('web_categories')->where('store_uuid', $s->store_uuid)->where('name', $to)->whereNotNull('image')->exists()) {
            DB::table('web_categories')->where('store_uuid', $s->store_uuid)->where('name', $to)->delete();
            DB::table('web_categories')->where('id', $c->id)->update(['name' => $to, 'updated_at' => now()]);
        } elseif ($c) DB::table('web_categories')->where('id', $c->id)->delete(); // القسم الجديد ليه صورته
        return response()->json(['message' => "اتغيّر لـ «{$to}» في الموقع ({$ids->count()} صنف)" . $this->toBranch($s, 'cat', ['from' => $from, 'to' => $to], '1.0.37')]);
    }

    /** صورة القسم (بتظهره في الموقع) */
    public function catImage(Request $r)
    {
        $s = $this->shop($r);
        $r->validate(['cat' => 'required|string|max:120', 'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096'], ['file.image' => 'الملف لازم يكون صورة.', 'file.max' => 'الصورة أكبر من 4 ميجا.']);
        $old = DB::table('web_categories')->where('store_uuid', $s->store_uuid)->where('name', $r->cat)->value('image');
        $path = $r->file('file')->store("web/{$s->store_uuid}/c", 'public');
        DB::table('web_categories')->updateOrInsert(['store_uuid' => $s->store_uuid, 'name' => $r->cat], ['image' => $path, 'updated_at' => now(), 'created_at' => now()]);
        if ($old && $old !== $path) Storage::disk('public')->delete($old);
        return response()->json(['message' => 'اتحطت الصورة، والقسم بقى ظاهر في الموقع', 'url' => '/storage/' . $path]);
    }

    private function branchVersion(object $s): ?string
    {
        return DB::table('hq_stores')->where('store_uuid', $s->store_uuid)->value('app_version');
    }

    /** عملية للفرع (زي إدارة الفرع من الموقع) لو نسخته تفهمها، وإلا جملة إن الكاشير محتاج تحديث */
    private function toBranch(object $s, string $kind, array $p, string $min): string
    {
        $v = $this->branchVersion($s);
        if (!$v || version_compare($v, $min, '<')) return "، والكاشير هيتعدّل لما يتحدّث لنسخة $min أو أحدث (الفرع دلوقتي على " . ($v ?: 'نسخة قديمة') . ').';
        $u = $this->me();
        DB::table('cloud_orders')->insert(['store_uuid' => $s->store_uuid, 'request_id' => (string) \Illuminate\Support\Str::uuid(), 'kind' => $kind, 'payload' => json_encode($p, JSON_UNESCAPED_UNICODE),
            'print' => false, 'created_by' => $u->name, 'status' => 'pending', 'approved_by' => $u->name, 'created_at' => now(), 'updated_at' => now()]);
        \App\Support\Beacon::bump($s->store_uuid);
        return '، واتبعت للكاشير.';
    }

    /** اللوجو أو بانر جديد (صورة بس، 4 ميجا) */
    public function upload(Request $r)
    {
        $s = $this->shop($r);
        $r->validate(['type' => 'required|in:logo,banner', 'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096'], ['file.image' => 'الملف لازم يكون صورة.', 'file.max' => 'الصورة أكبر من 4 ميجا.']);
        $set = WebShop::settings($s);
        abort_if($r->type === 'banner' && count($set['banners']) >= 8, 422, 'أقصى عدد 8 بانرات.');
        $path = $r->file('file')->store("web/{$s->store_uuid}/" . ($r->type === 'logo' ? 'l' : 'b'), 'public');
        if ($r->type === 'logo') {
            if ($s->logo) Storage::disk('public')->delete($s->logo);
            DB::table('web_shops')->where('id', $s->id)->update(['logo' => $path, 'updated_at' => now()]);
        } else {
            $set['banners'][] = ['image' => $path, 'title' => null, 'text' => null, 'link' => null];
            DB::table('web_shops')->where('id', $s->id)->update(['settings' => json_encode($set, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        return response()->json(['message' => 'تم رفع الصورة', 'url' => '/storage/' . $path, 'image' => $path]);
    }

    public function webOrders(Request $r)
    {
        $s = $this->shop($r);
        $st = (string) $r->query('status', 'open');
        return response()->json(['new' => DB::table('web_orders')->where('store_uuid', $s->store_uuid)->where('status', 'new')->count(), 'orders' => DB::table('web_orders')->where('store_uuid', $s->store_uuid)
            ->when($st === 'open', fn ($q) => $q->whereIn('status', ['new', 'seen', 'ready', 'out']), fn ($q) => $q->when(isset(WebShop::STATUS[$st]), fn ($q) => $q->where('status', $st)))
            ->orderByDesc('id')->limit(200)->get()->map(fn ($o) => ['id' => (int) $o->id, 'code' => strtoupper($o->code), 'name' => $o->name, 'phone' => $o->phone, 'address' => $o->address, 'zone' => $o->zone,
                'note' => $o->note, 'deliver_at' => $o->deliver_at ?? null, 'pay_method' => $o->pay_method, 'pay_status' => $o->pay_status, 'pay_info' => json_decode((string) $o->pay_info, true), 'receipt' => (bool) $o->receipt, 'items' => array_map(fn ($l) => $l + ['qty' => WebShop::qty($l['q'], $l['unit'])], json_decode($o->items, true) ?: []), 'subtotal' => (float) $o->subtotal,
                'delivery' => (float) $o->delivery, 'total' => (float) $o->total, 'status' => $o->status, 'status_note' => $o->status_note, 'at' => $o->created_at])]);
    }

    /** صورة الوصل للتاجر بس (مش في فولدر عام) */
    public function receipt(Request $r, int $id)
    {
        $s = $this->shop($r);
        $o = DB::table('web_orders')->where('store_uuid', $s->store_uuid)->where('id', $id)->first();
        abort_unless($o && $o->receipt && Storage::disk('local')->exists($o->receipt), 404, 'الصورة اتمسحت');
        return response()->file(Storage::disk('local')->path($o->receipt), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    /** تأكيد أو رفض التحويل: البيانات المهمة بتتكتب في الطلب والصورة بتتمسح عشان المساحة */
    public function payDecide(Request $r, int $id)
    {
        $s = $this->shop($r);
        $ok = $r->input('do') === 'confirm';
        $d = $r->validate($ok ? ['amount' => 'required|numeric|min:0.01|max:1000000', 'ref' => 'nullable|string|max:60', 'sender' => 'nullable|string|max:80']
            : ['reason' => 'required|string|max:150'], ['amount.required' => 'اكتب المبلغ اللي وصل.', 'reason.required' => 'اكتب سبب الرفض.']);
        $o = DB::table('web_orders')->where('store_uuid', $s->store_uuid)->where('id', $id)->where('pay_status', 'pending')->first() ?? abort(422, 'التحويل ده اتراجع قبل كده.');
        WebShop::payDecide($o, $ok, $d, $this->me()->name);
        return response()->json(['message' => $ok ? 'تم تأكيد التحويل واتمسحت الصورة' : 'اترفض التحويل واتمسحت الصورة']);
    }

    /** حالة الطلب (العميل بيشوفها في صفحة متابعة الطلب). الخصم من المخزن والفاتورة بيتعملوا في الفرع */
    public function webOrderStatus(Request $r, int $id)
    {
        $s = $this->shop($r);
        $d = $r->validate(['status' => 'required|in:' . implode(',', array_keys(WebShop::STATUS)), 'note' => 'nullable|string|max:255']);
        $n = DB::table('web_orders')->where('store_uuid', $s->store_uuid)->where('id', $id)->whereNotIn('status', ['done', 'cancelled'])
            ->update(['status' => $d['status'], 'status_note' => $d['note'] ?? null, 'updated_at' => now()]);
        abort_unless($n, 422, 'الطلب ده اتقفل (اتسلّم أو اتلغى).');
        return response()->json(['message' => 'تم: ' . WebShop::STATUS[$d['status']]]);
    }
}
