<?php

namespace App\Http\Controllers\Cloud;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** متجر الفرع بتوكن المزامنة (برنامج الكاشير ← صفحة "الموقع") بدل جلسة موقع التاجر */
trait BranchShop
{
    protected function shop(Request $r): object
    {
        $s = $r->attributes->get('hq_store');
        abort_unless(\App\Support\Hq::addon($s, 'website'), 403, 'اشتراك المتجر الإلكتروني مش مفعّل للفرع ده، كلّم NextStore.');
        return DB::table('web_shops')->where('store_uuid', $s->store_uuid)->first() ?? abort(404, 'المتجر الإلكتروني لسه ما اتعملش للفرع ده.');
    }

    protected function me(): ?object
    {
        return (object) ['name' => mb_substr((string) request()->input('by', 'الفرع'), 0, 60) ?: 'الفرع'];
    }
}
