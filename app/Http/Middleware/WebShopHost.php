<?php

namespace App\Http\Middleware;

use App\Support\Hq;
use App\Support\WebShop;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** <slug>.STORE_DOMAIN ← المتجر بتاعه. مقفول (قريباً) لحد ما يتفتح للكل + المتجر مفعّل + اشتراك المتجر ساري، إلا برابط المعاينة */
class WebShopHost
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('license.hq_enabled'), 404);
        $slug = strtolower((string) $request->route('shop'));
        $request->route()->forgetParameter('shop'); // باراميتر الدومين ما يتبعتش للكنترولر
        $shop = preg_match('/^[a-z0-9][a-z0-9-]{1,38}$/', $slug) ? DB::table('web_shops')->where('slug', $slug)->first() : null;
        if (!$shop) return response()->view('store.soon', ['shop' => null], 404);
        $key = WebShop::previewKey($slug);
        $given = (string) ($request->query('preview') ?: $request->cookie('ns_store_preview'));
        $preview = $given !== '' && hash_equals($key, $given);
        $hq = DB::table('hq_stores')->where('store_uuid', $shop->store_uuid)->first();
        $live = config('license.store_enabled') && $shop->active && $hq && Hq::addon($hq, 'website');
        if (!$live && !$preview) return response()->view('store.soon', ['shop' => $shop]);
        $request->attributes->set('web_shop', $shop); $request->attributes->set('web_live', $live);
        view()->share(['shop' => $shop, 'set' => WebShop::settings($shop), 'preview' => !$live]);
        $res = $next($request);
        if ($request->query('preview') === $key) $res->headers->setCookie(cookie('ns_store_preview', $key, 60 * 24 * 7));
        return $res;
    }
}
