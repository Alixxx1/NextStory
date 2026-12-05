@extends('store.layout', ['navCats' => $cats])
@section('title', $title)
@section('body')
<section class="page-head"><div><nav class="crumb"><a href="/">الرئيسية</a> <i class="fa-solid fa-chevron-left"></i> <span>{{ $category ? 'الأقسام' : $title }}</span></nav><h1>{{ $title }}</h1></div><span class="pill"><i class="fa-solid fa-boxes-stacked"></i> {{ $total }} منتج</span></section>
<div class="chips" data-chips>
    <a href="/products" @class(['on' => $category === null && !request()->routeIs('store.offers') && $q === ''])>الكل</a>
    <a href="/offers" @class(['on' => request()->routeIs('store.offers')])><i class="fa-solid fa-tags"></i> العروض</a>
    @foreach ($cats as $c)<a href="/c/{{ rawurlencode($c->name) }}" @class(['on' => $category === $c->name])>{{ $c->name }}</a>@endforeach
</div>
<div class="toolbar"><span>@if ($total)عرض {{ ($page - 1) * 48 + 1 }}–<b data-shown>{{ min($total, $page * 48) }}</b> من {{ $total }}@endif</span>
    <form><label>ترتيب حسب <select name="sort" data-nav>@foreach ($sorts as $k => $v)<option value="{{ $k }}" @selected($sort === $k)>{{ $v }}</option>@endforeach</select></label>@if ($q !== '')<input type="hidden" name="q" value="{{ $q }}">@endif</form></div>
@php($link = fn ($p) => '?' . http_build_query(array_filter(['q' => $q, 'sort' => $sort !== 'new' ? $sort : null, 'page' => $p > 1 ? $p : null])))
@if ($items->count())<div class="grid" @if ($page < $pages) data-next="{{ $link($page + 1) }}&part=1" @endif>@foreach ($items as $it)@include('store._card')@endforeach</div>
@else<div class="empty"><i class="fa-solid fa-magnifying-glass"></i>مفيش منتجات هنا.@if ($q !== '') جرّب كلمة تانية أو <a href="/products">شوف كل المنتجات</a>.@endif</div>@endif
@if ($similar->count())<section class="sec sim"><div class="sec-h"><h2>ممكن يعجبك كمان</h2><span class="sim-cats">@foreach ($similar->pluck('category')->filter()->unique()->take(3) as $c)<a href="/c/{{ rawurlencode($c) }}">{{ $c }} <i class="fa-solid fa-arrow-left"></i></a>@endforeach</span></div>
    <div class="grid rail">@foreach ($similar as $it)@include('store._card')@endforeach</div></section>@endif
@if ($pages > 1)
    <nav class="pages">
        @if ($page > 1)<a href="{{ $link($page - 1) }}" aria-label="السابق"><i class="fa-solid fa-chevron-right"></i></a>@endif
        @foreach (range(1, $pages) as $p)@if ($p === 1 || $p === $pages || abs($p - $page) <= 2)<a href="{{ $link($p) }}" @class(['on' => $p === $page])>{{ $p }}</a>@elseif (abs($p - $page) === 3)<span>…</span>@endif @endforeach
        @if ($page < $pages)<a href="{{ $link($page + 1) }}" aria-label="التالي"><i class="fa-solid fa-chevron-left"></i></a>@endif
    </nav>
@endif
@include('store._more', ['skip' => $items->pluck('id')->merge($similar->pluck('id'))->all(), 'moreCat' => $category])
@endsection
