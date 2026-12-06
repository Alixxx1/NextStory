@extends('store.layout')
@section('title', 'طلب ' . $o->code)
@section('body')
@php($steps = ['new', 'seen', 'ready', 'out', 'done'])
@php($at = array_search($o->status, $steps))
<section class="box order" data-order-code="{{ $o->code }}" data-order-sig="{{ md5($o->status . $o->updated_at . ($o->messages ?? '') . ($o->pay_status ?? '')) }}" @if (in_array($o->status, ['done', 'cancelled'], true)) data-final @endif>
    @if ($o->status === 'cancelled')<div class="ok no"><i class="fa-solid fa-circle-xmark"></i><h1>الطلب اتلغى</h1>@if ($o->status_note)<p>{{ $o->status_note }}</p>@endif</div>
    @else<div class="ok"><i class="fa-solid fa-circle-check"></i><h1>{{ $o->status === 'done' ? 'الطلب اتسلّم' : 'طلبك وصل للمحل' }}</h1><p>احفظ الصفحة دي عشان تتابع طلبك. رقم الطلب <b dir="ltr">{{ \App\Support\WebShop::number($o) }}</b></p></div>
        <ol class="steps">@foreach ($steps as $k => $st)<li @class(['on' => $at !== false && $at >= $k, 'now' => $at === $k])><span><i class="fa-solid fa-{{ ['receipt', 'eye', 'box', 'motorcycle', 'house'][$k] }}"></i></span>{{ \App\Support\WebShop::STATUS[$st] }}</li>@endforeach</ol>
        @if ($o->status_note)<p class="note"><i class="fa-solid fa-comment"></i> ملاحظة المحل: {{ $o->status_note }}</p>@endif
    @endif
    @if (\App\Support\WebShop::editable($o))<div class="addmore"><span><b>نسيت حاجة؟</b><small>تقدر تزوّد على طلبك لحد ما يخرج مع الطيار.</small></span><button type="button" class="btn" data-add-to="{{ $o->code }}" data-no="{{ \App\Support\WebShop::number($o) }}">زوّد على طلبك</button></div>@endif
    @foreach (json_decode((string) ($o->messages ?? ''), true) ?: [] as $m)<div @class(['msg-shop', 'me' => ($m['from'] ?? '') === 'c'])><b>{{ ($m['from'] ?? '') === 'c' ? 'رسالتك للمحل' : 'رسالة من المحل' }}</b><p>{!! nl2br(e($m['t'])) !!}</p><small dir="ltr">{{ $m['at'] }}</small></div>@endforeach
    <p @class(['note', 'bad' => $o->pay_status === 'rejected'])><i class="fa-solid fa-wallet"></i> الدفع: {{ \App\Support\WebShop::PAY[$o->pay_method] ?? 'الدفع عند الاستلام' }}@isset(\App\Support\WebShop::PAY_STATUS[$o->pay_status]) · <b>{{ \App\Support\WebShop::PAY_STATUS[$o->pay_status] }}</b>@endisset</p>
    <div class="order-g">
        <table class="tbl"><thead><tr><th>المنتج</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الإجمالي</th></tr></thead>
            <tbody>@foreach ($o->items as $l)<tr @class(['added' => !empty($l['c'])])><td>{{ $l['name'] }}@if (!empty($l['c']))<small class="tag">زيادة</small>@endif</td><td class="n">{{ \App\Support\WebShop::qty($l['q'], $l['unit']) }}</td><td class="n">{{ number_format($l['price'], 2) }}</td><td class="n">{{ number_format($l['total'], 2) }}</td></tr>@endforeach</tbody>
            <tfoot><tr><td colspan="3">المنتجات</td><td class="n">{{ number_format($o->subtotal, 2) }}</td></tr><tr><td colspan="3">التوصيل{{ $o->zone ? ' (' . $o->zone . ')' : '' }}</td><td class="n">{{ number_format($o->delivery, 2) }}</td></tr><tr class="t"><td colspan="3">الإجمالي</td><td class="n">{{ number_format($o->total, 2) }} ج.م</td></tr></tfoot></table>
        <div class="who"><h3>التوصيل لـ</h3><p><b>{{ $o->name }}</b></p><p dir="ltr" class="r">{{ $o->phone }}</p><p>{{ $o->address }}</p>@if ($o->deliver_at ?? null)<p class="when-ok"><i class="fa-regular fa-clock"></i> ميعاد التوصيل: {{ $o->deliver_at }}</p>@endif @if ($o->note)<p class="muted">{{ $o->note }}</p>@endif
            <p class="muted">{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('Y/m/d h:i A') }}</p>
            @if ($shop->whatsapp)<a class="btn wa wide" target="_blank" rel="noopener" href="https://wa.me/2{{ ltrim(preg_replace('/\D/', '', $shop->whatsapp), '2') }}?text={{ rawurlencode('بخصوص طلبي رقم ' . strtoupper($o->code)) }}"><i class="fa-brands fa-whatsapp"></i> كلّم المحل على واتساب</a>@endif
            <a href="/" class="btn ghost wide">رجوع للتسوق</a></div>
    </div>
</section>
@include('store._more')
@endsection
