@extends('store.layout', ['navCats' => $cats])
@section('body')
@if ($set['banners'])
<section class="hero" data-slider>
    <div class="hero-track">@foreach ($set['banners'] as $i => $b)
        @php($link = (string) ($b['link'] ?? ''))
        <a class="slide" @if (str_starts_with($link, '/') && !str_starts_with($link, '//')) href="{{ $link }}" @endif>
            <img src="/storage/{{ $b['image'] ?? '' }}" alt="{{ $b['title'] ?? $shop->name }}" @if ($i) loading="lazy" @endif>
            @if (!empty($b['title']) || !empty($b['text']))<div class="cap">@if (!empty($b['title']))<b>{{ $b['title'] }}</b>@endif @if (!empty($b['text']))<span>{{ $b['text'] }}</span>@endif</div>@endif
        </a>@endforeach</div>
    @if (count($set['banners']) > 1)<button class="hero-nav prev" data-dir="-1" aria-label="السابق"><i class="fa-solid fa-chevron-right"></i></button><button class="hero-nav next" data-dir="1" aria-label="التالي"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="dots">@foreach ($set['banners'] as $i => $b)<button data-go="{{ $i }}" aria-label="{{ $i + 1 }}"></button>@endforeach</div>@endif
</section>
@else
<section class="hero-plain"><div><h1>{{ $shop->name }}</h1><p>{{ $set['about'] ?: ($set['delivery_note'] ?: 'اطلب من البيت ونوصّلك لحد الباب') }}</p><a href="/products" class="btn">تسوّق دلوقتي</a></div>
    <svg class="hero-art" viewBox="0 0 220 170" aria-hidden="true"><path d="M30 70h160v90H30z" fill="#fff" opacity=".95"/><path d="M20 40h180l-10 32H30z" fill="#fff" opacity=".35"/>
        @foreach ([20, 56, 92, 128, 164] as $i => $x)<path d="M{{ $x }} 40h36v22a18 14 0 0 1-36 0z" fill="#fff" opacity="{{ $i % 2 ? '.95' : '.6' }}"/>@endforeach
        <rect x="46" y="92" width="52" height="68" rx="4" fill="var(--g)" opacity=".18"/><rect x="114" y="92" width="60" height="38" rx="4" fill="var(--g)" opacity=".12"/>
        <circle cx="132" cy="112" r="9" fill="var(--g)" opacity=".5"/><circle cx="154" cy="114" r="7" fill="#f59e0b" opacity=".7"/><rect x="40" y="20" width="140" height="14" rx="7" fill="#fff" opacity=".9"/></svg></section>
@endif

@if ($cats->count())
<section class="sec">
    <div class="sec-h"><h2>تسوّق حسب القسم</h2><div class="rail-nav"><button data-rail="-1" aria-label="السابق"><i class="fa-solid fa-chevron-right"></i></button><button data-rail="1" aria-label="التالي"><i class="fa-solid fa-chevron-left"></i></button></div></div>
    <div class="cats" data-rail-box>@foreach ($cats as $c)
        <a href="/c/{{ rawurlencode($c->name) }}" class="cat">@if ($c->image)<img src="{{ $c->image }}" alt="" loading="lazy">@else<span class="ph">{{ mb_substr($c->name, 0, 1) }}</span>@endif<b>{{ $c->name }}</b></a>
    @endforeach</div>
</section>
@endif

@if ($offers->count())
<section class="sec"><div class="sec-h"><h2>عروض وخصومات</h2><a href="/offers" class="more">كل العروض <i class="fa-solid fa-arrow-left"></i></a></div>
    <div class="grid rail">@foreach ($offers as $it)@include('store._card')@endforeach</div></section>
@endif

@if ($featured->count())
<section class="sec"><div class="sec-h"><h2>منتجات مميزة</h2></div>
    <div class="grid-wide rail">@foreach ($featured as $it)@include('store._card', ['wide' => true])@endforeach</div></section>
@endif

@foreach ($sections as $s)@if ($s['items']->count())
<section class="sec"><div class="sec-h"><h2>{{ $s['name'] }}</h2><a href="/c/{{ rawurlencode($s['name']) }}" class="more">عرض الكل <i class="fa-solid fa-arrow-left"></i></a></div>
    <div class="grid rail">@foreach ($s['items'] as $it)@include('store._card')@endforeach</div></section>
@endif @endforeach

<section class="sec"><div class="sec-h"><h2>{{ $latest->count() ? 'وصل حديثاً' : 'المتجر بيتجهّز' }}</h2></div>
    @if ($latest->count())<div class="grid rail">@foreach ($latest as $it)@include('store._card')@endforeach</div>
        <div class="center"><a href="/products" class="btn ghost">عرض كل المنتجات <i class="fa-solid fa-arrow-left"></i></a></div>
    @else
    <div class="starter">
        <div class="cats">@foreach (['basket-shopping' => 'البقالة', 'leaf' => 'طبيعي', 'bottle-water' => 'المشروبات', 'cookie' => 'الحلويات', 'pump-soap' => 'المنظفات', 'gift' => 'العروض'] as $ic => $n)
            <span class="cat"><span class="ph"><i class="fa-solid fa-{{ $ic }}"></i></span><b>{{ $n }}</b></span>@endforeach</div>
        <div class="grid">@for ($i = 0; $i < 4; $i++)<div class="ghost-pc"><i></i><b></b><b></b><span></span></div>@endfor</div>
        <p>المحل بيجهّز منتجاته دلوقتي، وهتظهر هنا قريب.@if ($shop->whatsapp) <a href="https://wa.me/2{{ ltrim(preg_replace('/\D/', '', $shop->whatsapp), '2') }}" target="_blank" rel="noopener">كلّمنا واتساب</a>@endif</p>
    </div>@endif
</section>
@if ($latest->count())<div class="hfeed" data-next="/home-more?page=1"></div>@endif
@endsection
