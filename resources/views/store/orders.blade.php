@extends('store.layout')
@section('title', 'طلباتي السابقة')
@section('body')
<section class="page-head slim"><div><nav class="crumb"><a href="/">الرئيسية</a> <i class="fa-solid fa-chevron-left"></i> <span>طلباتي السابقة</span></nav><h1>طلباتي السابقة</h1></div></section>
<section id="myOrders" class="my-orders"><div class="box sk" style="height:120px"></div></section>
<p class="my-note"><i class="fa-solid fa-circle-info"></i> الطلبات اللي اتعملت من الجهاز ده بس. طلبك مش هنا؟ <a href="/support">كلّم الدعم</a> برقم الطلب.</p>
@include('store._more')
@endsection
