@foreach ($blocks as $b)
<section class="sec"><div class="sec-h"><h2>{{ $b['title'] }}</h2><a href="{{ $b['link'] }}" class="more">عرض الكل <i class="fa-solid fa-arrow-left"></i></a></div>
    <div class="grid rail">@foreach ($b['items'] as $it)@include('store._card')@endforeach</div></section>
@endforeach
@if ($cats)
<section class="sec"><div class="sec-h"><h2>تصفّح الأقسام</h2></div>
    <div class="cats mini">@foreach ($cats as $c)
        <a href="/c/{{ rawurlencode($c->name) }}" class="cat">@if ($c->image)<img src="{{ $c->image }}" alt="" loading="lazy">@else<span class="ph">{{ mb_substr($c->name, 0, 1) }}</span>@endif<b>{{ $c->name }}</b></a>
    @endforeach</div>
    <div class="center"><a href="/products" class="btn">عرض كل المنتجات</a> <a href="/offers" class="btn ghost">العروض</a></div></section>
@endif
