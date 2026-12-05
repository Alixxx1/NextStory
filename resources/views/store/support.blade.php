@extends('store.layout')
@section('title', 'تواصل مع الدعم')
@section('body')
<section class="page-head slim"><div><nav class="crumb"><a href="/">الرئيسية</a> <i class="fa-solid fa-chevron-left"></i> <span>تواصل مع الدعم</span></nav><h1>تواصل مع الدعم</h1></div></section>
<div class="sup">
    <section class="box sup-ways">
        <div class="box-h"><h2>كلّمنا على طول</h2></div>
        @if ($shop->whatsapp)<a class="sup-w" target="_blank" rel="noopener" href="https://wa.me/2{{ ltrim(preg_replace('/\D/', '', $shop->whatsapp), '2') }}"><i class="fa-brands fa-whatsapp"></i><span><b>واتساب</b><small dir="ltr">{{ $shop->whatsapp }}</small></span></a>@endif
        @if ($shop->phone)<a class="sup-w" href="tel:{{ $shop->phone }}"><i class="fa-solid fa-phone"></i><span><b>اتصل بينا</b><small dir="ltr">{{ $shop->phone }}</small></span></a>@endif
        @if ($set['email'])<a class="sup-w" href="mailto:{{ $set['email'] }}"><i class="fa-solid fa-envelope"></i><span><b>إيميل</b><small>{{ $set['email'] }}</small></span></a>@endif
    </section>
    <form class="box form" id="supForm" novalidate>
        <div class="box-h"><h2>مشكلة في طلب؟</h2></div>
        <p class="muted">اكتب رقم الطلب والموبايل اللي طلبت بيه، والمحل هيرد عليك في صفحة طلبك أو يكلّمك.</p>
        <div class="fg">
            <label>رقم الطلب<input name="order" required maxlength="20" inputmode="numeric" dir="ltr" placeholder="مثلاً 2001"></label>
            <label>رقم الموبايل<input name="phone" required inputmode="tel" maxlength="11" dir="ltr" placeholder="01xxxxxxxxx"></label>
            <label class="full">المشكلة<textarea name="message" required maxlength="600" rows="4" placeholder="مثلاً: الطلب اتأخر، أو فيه صنف ناقص"></textarea></label>
        </div>
        <input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
        <button class="btn wide big">ابعت للمحل</button>
    </form>
</div>
@include('store._more')
@endsection
