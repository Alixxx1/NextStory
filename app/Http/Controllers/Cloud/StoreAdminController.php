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
                'note' => $o->note, 'pay_method' => $o->pay_method, 'pay_status' => $o->pay_status, 'pay_info' => json_decode((string) $o->pay_info, true), 'receipt' => (bool) $o->receipt, 'items' => array_map(fn ($l) => $l + ['qty' => WebShop::qty($l['q'], $l['unit'])], json_decode($o->items, true) ?: []), 'subtotal' => (float) $o->subtotal,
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
