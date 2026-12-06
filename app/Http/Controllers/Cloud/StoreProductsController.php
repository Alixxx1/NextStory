<?php

namespace App\Http\Controllers\Cloud;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** صفحة "المنتجات": كل أصناف الفرع بفلاتر (الكل/على الموقع/مش على الموقع/بصورة)، و"ربط" = صورة + نشر على الموقع، و"شيله" من الموقع */
class StoreProductsController extends StorePickController
{
    protected function shop(Request $r): object
    {
        return StoreAdminController::shop($r); // من غير قفل WEB_MATCH بتاع أداة الاختيار
    }

    public function page()
    {
        $u = $this->me() ?? abort(redirect('/cloud'));
        abort_unless($this->approver($u), 403);
        return view('cloud.store-products', ['shops' => $this->shops($u)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]);
    }

    /** ربط الصنف بالموقع: صورة جديدة (اختياري لو ليه صورة) ثم نشر */
    public function link(Request $r)
    {
        $s = $this->shop($r);
        $r->validate(['id' => 'required|integer']);
        $url = $r->hasFile('file') ? $this->image($r)->getData(true)['url']
            : ($this->base($s)->where('i.local_id', $r->id)->value('w.image') ?? abort(422, 'صوّر الصنف الأول أو اختار صورة'));
        $this->put($s, [(int) $r->id], ['published' => true, 'picked' => true]);
        return response()->json(['url' => str_starts_with($url, '/storage/') ? $url : '/storage/' . $url, 'message' => 'اتربط واتنشر على الموقع']);
    }
}
