@php($mo = \App\Support\WebShop::more($shop, $skip ?? [], $moreCat ?? null))
@if ($mo['offers']->count())<section class="sec"><div class="sec-h"><h2>أقوى العروض</h2><a href="/offers" class="more">كل العروض <i class="fa-solid fa-arrow-left"></i></a></div>
    <div class="grid rail">@foreach ($mo['offers'] as $it)@include('store._card')@endforeach</div></section>@endif
@if ($mo['picks']->count())<section class="sec"><div class="sec-h"><h2>ممكن يعجبك كمان</h2><a href="/products" class="more">كل المنتجات <i class="fa-solid fa-arrow-left"></i></a></div>
    <div class="grid rail">@foreach ($mo['picks'] as $it)@include('store._card')@endforeach</div></section>@endif
@if ($mo['cats']->count())<section class="sec"><div class="sec-h"><h2>{{ isset($moreCat) ? 'تسوّق من أقسام تانية' : 'استكشف الأقسام' }}</h2></div>
    <div class="cats mini">@foreach ($mo['cats'] as $c)<a href="/c/{{ rawurlencode($c->name) }}" class="cat">@if ($c->image)<img src="{{ $c->image }}" alt="" loading="lazy">@else<span class="ph">{{ mb_substr($c->name, 0, 1) }}</span>@endif<b>{{ $c->name }}</b></a>@endforeach</div></section>@endif
