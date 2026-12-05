<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $color = \App\Support\WebShop::color($set) }}">
    @php($navCats = $navCats ?? \App\Support\WebShop::categories($shop))
    <title>@hasSection('title')@yield('title') | @endif{{ $shop->name }}</title>
    @php($icon = \App\Support\WebBrand::url($shop, 'icon'))
    @php($desc = trim($__env->yieldContent('desc')) ?: \Illuminate\Support\Str::limit(trim($set['about'] ?? '') ?: $shop->name . ': ' . collect($navCats)->take(6)->pluck('name')->join('، ') . '. اطلب أونلاين والتوصيل لحد البيت' . ($shop->address ? ' في ' . $shop->address : '') . '.', 158))
    @php($img = trim($__env->yieldContent('og_image')) ?: \App\Support\WebBrand::url($shop, 'og'))
    @php($abs = fn ($p) => $p && str_starts_with($p, '/') ? rtrim(\App\Support\WebShop::url($shop), '/') . $p : $p)
    <meta name="description" content="{{ $desc }}">
    @if ($preview)<meta name="robots" content="noindex, nofollow">@else<link rel="canonical" href="{{ $abs('/' . ltrim(request()->path(), '/')) }}">@endif
    <meta property="og:type" content="@yield('og_type', 'website')"><meta property="og:site_name" content="{{ $shop->name }}"><meta property="og:locale" content="ar_EG">
    <meta property="og:title" content="@hasSection('title')@yield('title') | @endif{{ $shop->name }}"><meta property="og:description" content="{{ $desc }}"><meta property="og:url" content="{{ $abs('/' . ltrim(request()->path(), '/')) }}">
    @if ($img)<meta property="og:image" content="{{ $abs($img) }}"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="{{ $abs($img) }}">@endif
    @if ($icon)<link rel="icon" type="image/png" href="{{ $icon }}"><link rel="apple-touch-icon" href="{{ $icon }}">@elseif ($shop->logo)<link rel="icon" href="/storage/{{ $shop->logo }}">@endif
    <link rel="manifest" href="/manifest.webmanifest">
    <script type="application/ld+json">{!! json_encode(array_filter(['@context' => 'https://schema.org', '@type' => 'Store', 'name' => $shop->name, 'url' => $abs('/'), 'description' => $desc,
        'alternateName' => collect(preg_split('/[،,\n]+/u', (string) ($set['seo_names'] ?? '')))->map(fn ($n) => trim($n))->filter()->push($shop->slug)->unique()->values()->all(),
        'logo' => $abs($icon), 'image' => $abs(\App\Support\WebBrand::url($shop, 'og')), 'telephone' => $shop->phone ?: $shop->whatsapp,
        'address' => $shop->address ? ['@type' => 'PostalAddress', 'streetAddress' => $shop->address, 'addressCountry' => 'EG'] : null]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @stack('ld')
    {{-- شاشة التحميل: بتترسم قبل ملفات الشكل (اللي بقت في أول body) فمفيش صفحة بيضا والنت بطيء، وبتظهر بس لو التحميل أخد أكتر من ربع ثانية --}}
    <style>#sp{position:fixed;inset:0;z-index:999;background:#fff;display:grid;place-items:center;opacity:0;animation:spIn .25s .25s forwards}#sp.go{opacity:0!important;animation:none;transition:opacity .3s;pointer-events:none}
    #sp div{position:relative;width:230px;height:230px}#sp .r{position:absolute;inset:0;animation:spR 2.6s linear infinite}#sp .r i{position:absolute;top:50%;left:50%;width:36px;height:36px;margin:-18px;border-radius:50% 45% 55% 50%;background:radial-gradient(circle at 35% 30%,rgba(255,255,255,.45),transparent 45%),var(--c);transform:rotate(var(--a)) translateY(-96px) rotate(calc(var(--a) * -1))}
    #sp img{position:absolute;inset:50px;width:130px;height:130px;object-fit:contain;animation:spP 1.3s ease-in-out infinite alternate}@keyframes spIn{to{opacity:1}}@keyframes spR{to{transform:rotate(360deg)}}@keyframes spP{to{transform:scale(.9)}}</style>
</head>
@php($wa = $shop->whatsapp ? 'https://wa.me/2' . ltrim(preg_replace('/\D/', '', $shop->whatsapp), '2') : null)
<body data-shop="{{ $shop->slug }}" data-wstep="{{ (float) $set['weight_step'] ?: 0.25 }}">
<div id="sp" aria-hidden="true"><div><span class="r"><i style="--c:#e0a526;--a:0deg"></i><i style="--c:#b8361e;--a:45deg"></i><i style="--c:#3b2f2a;--a:90deg"></i><i style="--c:#8a5a2b;--a:135deg"></i><i style="--c:#6b8e23;--a:180deg"></i><i style="--c:#c2662d;--a:225deg"></i><i style="--c:#d9c38a;--a:270deg"></i><i style="--c:#7a1f1f;--a:315deg"></i></span>@if ($icon)<img src="{{ $icon }}" alt="">@endif</div></div>
<script>addEventListener('DOMContentLoaded',()=>Promise.race([document.fonts?document.fonts.ready:0,new Promise(r=>setTimeout(r,1500))]).then(()=>{const e=document.getElementById('sp');e.classList.add('go');setTimeout(()=>e.remove(),400)}))</script>
<link rel="stylesheet" href="/vendor/fonts/fonts.css">
<link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="/css/nextstore-store.css?v={{ filemtime(public_path('css/nextstore-store.css')) }}">
<style>:root{--g:{{ $color }}}</style>
@if ($preview)<div class="sp-preview">معاينة: المتجر لسه مش ظاهر للناس</div>@endif
<header class="sh">
    <div class="wrap sh-top">
        <button class="ib sh-menu" data-open="drawer" aria-label="القائمة"><i class="fa-solid fa-bars"></i></button>
        <a href="/" class="brand">@if ($shop->logo)<img src="/storage/{{ $shop->logo }}" alt="{{ $shop->name }}">@else<span class="brand-i">{{ mb_substr($shop->name, 0, 1) }}</span>@endif<b>{{ $shop->name }}</b></a>
        <form action="/products" class="search" role="search"><button type="button" class="s-back" data-toggle-search aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></button><input type="search" name="q" value="{{ $q ?? '' }}" placeholder="ابحث عن منتج…" maxlength="60" autocomplete="off"><button aria-label="بحث"><i class="fa-solid fa-magnifying-glass"></i></button></form>
        <button class="ib sh-sbtn" data-toggle-search aria-label="بحث"><i class="fa-solid fa-magnifying-glass"></i></button>
        <a href="/cart" class="sh-cart" aria-label="السلة"><span class="ib"><i class="fa-solid fa-basket-shopping"></i><b class="cnt" data-cart-count hidden>0</b></span><span class="sh-cart-t">السلة</span></a>
    </div>
    <nav class="sh-nav"><div class="wrap">
        <div class="dd"><button class="dd-btn"><i class="fa-solid fa-table-cells-large"></i> الأقسام <i class="fa-solid fa-chevron-down sm"></i></button>
            <div class="dd-menu">@foreach ($navCats as $c)<a href="/c/{{ rawurlencode($c->name) }}">{{ $c->name }}<small>{{ $c->n }}</small></a>@endforeach</div></div>
        <a href="/" @class(['on' => request()->routeIs('store.home')])>الرئيسية</a>
        <a href="/products" @class(['on' => request()->routeIs('store.list')])>كل المنتجات</a>
        <a href="/offers" @class(['on' => request()->routeIs('store.offers')])>العروض</a>
        <a href="/orders" @class(['on' => request()->routeIs('store.orders')])>طلباتي</a>
        <a href="/support" @class(['on' => request()->routeIs('store.support')])>تواصل مع الدعم</a>
        <div class="sh-contact">
            @if ($shop->phone)<a href="tel:{{ $shop->phone }}" class="ct"><i class="fa-solid fa-phone"></i><span><small>اتصل بينا</small>{{ $shop->phone }}</span></a>@endif
            @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="ct"><i class="fa-brands fa-whatsapp"></i><span><small>واتساب</small>{{ $shop->whatsapp }}</span></a>@endif
        </div>
    </div></nav>
</header>
<aside class="drawer" id="drawer" hidden>
    <div class="drawer-in">
        <div class="drawer-h"><b>{{ $shop->name }}</b><button class="ib" data-close aria-label="قفل"><i class="fa-solid fa-xmark"></i></button></div>
        <a href="/"><i class="fa-solid fa-house"></i> الرئيسية</a><a href="/products"><i class="fa-solid fa-store"></i> كل المنتجات</a><a href="/offers"><i class="fa-solid fa-tags"></i> العروض</a><a href="/cart"><i class="fa-solid fa-basket-shopping"></i> السلة</a><a href="/orders"><i class="fa-solid fa-receipt"></i> طلباتي السابقة</a><a href="/support"><i class="fa-solid fa-headset"></i> تواصل مع الدعم</a>
        <h4>الأقسام</h4>
        @foreach ($navCats as $c)<a href="/c/{{ rawurlencode($c->name) }}" class="dc">@if ($c->image)<img src="{{ $c->image }}" alt="" loading="lazy">@endif{{ $c->name }}</a>@endforeach
    </div>
</aside>
<main class="wrap main">@yield('body')</main>
<section class="perks"><div class="wrap">
    @foreach ([['truck-fast', 'توصيل للبيت', $set['delivery_note'] ?: 'بنوصّل طلبك لحد باب البيت'], ['money-bill-wave', 'الدفع عند الاستلام', 'كاش وقت ما الطلب يوصلك'], ['shop', 'أسعار المحل نفسها', 'الأسعار والمخزون من المحل مباشرة'], ['headset', 'خدمة عملاء', 'كلّمنا على التليفون أو الواتساب']] as [$i, $t, $d])
        <div class="perk"><span><i class="fa-solid fa-{{ $i }}"></i></span><div><b>{{ $t }}</b><small>{{ $d }}</small></div></div>
    @endforeach
</div></section>
<footer class="sf">
    <div class="wrap sf-in">
        <div class="sf-about"><a href="/" class="brand">@if ($shop->logo)<img src="/storage/{{ $shop->logo }}" alt="">@else<span class="brand-i">{{ mb_substr($shop->name, 0, 1) }}</span>@endif<b>{{ $shop->name }}</b></a>
            @if ($set['about'])<p>{{ $set['about'] }}</p>@endif</div>
        <div><h4>تواصل معانا</h4><ul class="sf-ct">
            @if ($shop->phone)<li><i class="fa-solid fa-phone"></i><a href="tel:{{ $shop->phone }}">{{ $shop->phone }}</a></li>@endif
            @if ($wa)<li><i class="fa-brands fa-whatsapp"></i><a href="{{ $wa }}" target="_blank" rel="noopener">{{ $shop->whatsapp }}</a></li>@endif
            @if ($set['email'])<li><i class="fa-solid fa-envelope"></i><a href="mailto:{{ $set['email'] }}">{{ $set['email'] }}</a></li>@endif
            @if ($shop->address)<li><i class="fa-solid fa-location-dot"></i><span>{{ $shop->address }}</span></li>@endif
        </ul></div>
        <div><h4>روابط سريعة</h4><ul><li><a href="/">الرئيسية</a></li><li><a href="/products">كل المنتجات</a></li><li><a href="/offers">العروض</a></li><li><a href="/cart">السلة</a></li><li><a href="/orders">طلباتي السابقة</a></li><li><a href="/support">تواصل مع الدعم</a></li></ul></div>
        <div><h4>الأقسام</h4><ul>@foreach ($navCats->take(6) as $c)<li><a href="/c/{{ rawurlencode($c->name) }}">{{ $c->name }}</a></li>@endforeach</ul></div>
    </div>
    <div class="wrap"><div class="sf-bar"><span>© {{ date('Y') }} {{ $shop->name }}</span><span>المتجر شغال بـ <a href="https://nextstoreapp.com" target="_blank" rel="noopener">NextStore</a></span></div></div>
</footer>
<nav class="tabbar">
    <a href="/" @class(['on' => request()->routeIs('store.home')])><i class="fa-solid fa-house"></i>الرئيسية</a>
    <button data-open="drawer"><i class="fa-solid fa-table-cells-large"></i>الأقسام</button>
    <a href="/offers" @class(['on' => request()->routeIs('store.offers')])><i class="fa-solid fa-tags"></i>العروض</a>
    <a href="/orders" @class(['on' => request()->routeIs('store.orders')])><i class="fa-solid fa-receipt"></i>طلباتي</a>
    <a href="/cart" @class(['on' => request()->routeIs('store.cart')])><span><i class="fa-solid fa-basket-shopping"></i><b class="cnt" data-cart-count hidden>0</b></span>السلة</a>
</nav>
<button class="totop" data-totop aria-label="لفوق"><i class="fa-solid fa-arrow-up"></i></button>
<div class="toast" id="toast" role="status"></div>
<script src="/js/nextstore-store.js?v={{ filemtime(public_path('js/nextstore-store.js')) }}"></script>
@stack('js')
</body>
</html>
