<?php

namespace App\Http\Controllers\Cloud;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** نفس إدارة المتجر بتاعة موقع التاجر (التصنيفات/صورها/اللوجو/البانرات) بس من برنامج الفرع بتوكن المزامنة (صفحة "الموقع" في الكاشير) */
class BranchStoreController extends StoreAdminController
{
    use BranchShop;

    /** أقسام الموقع لكل صنف (اللي متحدد له قسم موقع) عشان الفرع يوحّد أقسامه عليها */
    public function catMap(Request $r)
    {
        $s = $this->shop($r);
        return response()->json(['map' => DB::table('web_items')->where('store_uuid', $s->store_uuid)->whereNotNull('category')->where('category', '!=', '')->get(['local_id', 'category'])->map(fn ($w) => [(int) $w->local_id, $w->category])]); // أزواج مش object: JSON بيحوّل المفاتيح المتتالية لمصفوفة
    }
}
