@extends('store.layout')
@section('title', $it['name'])
@section('desc', \Illuminate\Support\Str::limit($it['name'] . ' بـ ' . number_format($it['price'], 2) . ' ج.م لل' . $it['unit'] . ' من ' . $shop->name . '. ' . ($it['description'] ?: 'اطلبه أونلاين والتوصيل لحد البيت.'), 158))
@section('og_type', 'product')
@if ($it['image'])@section('og_image', $it['image'])@endif
@push('ld')<script type="application/ld+json">{!! json_encode(array_filter(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $it['name'], 'image' => $it['image'] ? \App\Support\WebShop::url($shop, $it['image']) : null,
    'description' => $it['description'], 'category' => $it['category'], 'offers' => ['@type' => 'Offer', 'price' => $it['price'], 'priceCurrency' => 'EGP', 'url' => \App\Support\WebShop::url($shop, '/p/' . $it['id']),
    'availability' => 'https://schema.org/' . ($it['available'] ? 'InStock' : 'OutOfStock')]]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>@endpush
@section('body')
<nav class="crumb"><a href="/">الرئيسية</a>@if ($it['category']) <i class="fa-solid fa-chevron-left"></i> <a href="/c/{{ rawurlencode($it['category']) }}">{{ $it['category'] }}</a>@endif <i class="fa-solid fa-chevron-left"></i> <span>{{ $it['name'] }}</span></nav>
<section class="pd">
    <div class="pd-img">@if ($it['image'])<img src="{{ $it['image'] }}" alt="{{ $it['name'] }}">@else<span class="ph">{{ mb_substr($it['name'], 0, 1) }}</span>@endif
        @if ($it['off'])<em class="bdg sale big">وفّر {{ $it['off'] }}%</em>@endif</div>
    <div class="pd-info">
        @if ($it['category'])<a href="/c/{{ rawurlencode($it['category']) }}" class="pd-cat">{{ $it['category'] }}</a>@endif
        <h1>{{ $it['name'] }}</h1>
        <div class="pd-price"><b>{{ number_format($it['price'], 2) }} <i>ج.م</i></b><small>/ {{ $it['unit'] }}</small>@if ($it['old'])<s>{{ number_format($it['old'], 2) }}</s><em>وفّرت {{ number_format($it['old'] - $it['price'], 2) }} ج.م</em>@endif</div>
        @if ($it['weight'])<p class="pd-wt"><i class="fa-solid fa-scale-balanced"></i> بيتباع سايب بالوزن، تقدر تطلب من <b>{{ \App\Support\WebShop::qty($it['min'], $it['unit']) }}</b> بـ <b>{{ number_format($it['price'] * $it['min'], 2) }} ج.م</b></p>@endif
        <p @class(['pd-stock', 'no' => !$it['available']])><i class="fa-solid fa-{{ $it['available'] ? 'circle-check' : 'circle-xmark' }}"></i> {{ $it['available'] ? 'متوفر' : 'مش متوفر حالياً' }}</p>
        @if ($it['description'])<div class="pd-desc" data-more><p>{{ $it['description'] }}</p><button type="button" hidden>اقرا أكتر <i class="fa-solid fa-chevron-down"></i></button></div>@endif
        @if ($it['available'])
            <div class="pd-buy" data-act="{{ $it['id'] }}" data-weight="{{ $it['weight'] ? 1 : 0 }}" data-unit="{{ $it['unit'] }}" data-price="{{ $it['price'] }}" data-name="{{ $it['name'] }}" data-big>
                <button class="btn wide" data-add><i class="fa-solid fa-{{ $it['weight'] ? 'scale-balanced' : 'basket-shopping' }}"></i> {{ $it['weight'] ? 'اختار الوزن' : 'أضف للسلة' }}</button>
            </div>
        @endif
        <ul class="pd-perks"><li><i class="fa-solid fa-truck-fast"></i> توصيل للبيت</li><li><i class="fa-solid fa-money-bill-wave"></i> الدفع عند الاستلام</li>
            @if ($shop->whatsapp)<li><a href="https://wa.me/2{{ ltrim(preg_replace('/\D/', '', $shop->whatsapp), '2') }}?text={{ rawurlencode('عندي سؤال عن: ' . $it['name']) }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> اسأل على واتساب</a></li>@endif</ul>
    </div>
</section>
@if ($more->count())<section class="sec"><div class="sec-h"><h2>منتجات من نفس القسم</h2>@if ($it['category'])<a href="/c/{{ rawurlencode($it['category']) }}" class="more">عرض الكل <i class="fa-solid fa-arrow-left"></i></a>@endif</div>
    <div class="grid rail">@foreach ($more as $it)@include('store._card')@endforeach</div></section>@endif
@if ($cats->count())<section class="sec"><div class="sec-h"><h2>استكشف الأقسام</h2></div>
    <div class="cats mini">@foreach ($cats as $c)<a href="/c/{{ rawurlencode($c->name) }}" class="cat">@if ($c->image)<img src="{{ $c->image }}" alt="" loading="lazy">@else<span class="ph">{{ mb_substr($c->name, 0, 1) }}</span>@endif<b>{{ $c->name }}</b></a>@endforeach</div></section>@endif
@endsection
