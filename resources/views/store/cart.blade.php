@extends('store.layout')
@section('title', 'السلة')
@section('body')
<section class="page-head slim"><div><nav class="crumb"><a href="/">الرئيسية</a> <i class="fa-solid fa-chevron-left"></i> <span>السلة</span></nav><h1>سلة التسوق</h1></div><span class="pill" id="cartPill" hidden></span></section>
<div class="co" id="checkout" data-min="{{ (float) $set['min_order'] }}" hidden>
    <div class="co-main">
        <section class="box"><div class="box-h"><h2>المنتجات</h2><button type="button" class="link-del" id="clearCart">فضّي السلة</button></div><div id="cartRows" class="lines"></div></section>
        <div class="box addbox" id="addBox" hidden><b>بتزوّد على طلبك رقم <span id="addNo"></span></b><small>المنتجات دي هتتضاف على نفس الطلب وتتحاسب مع الطيار. لما تخلص اضغط "تم".</small><button type="button" class="link-del" id="addCancel">إلغاء الزيادة</button></div>
        <form class="box form" id="orderForm" novalidate>
            <div class="box-h"><h2>بيانات التوصيل</h2></div>
            <div class="fg">
                <label>الاسم<input name="name" required maxlength="80" autocomplete="name" placeholder="اسمك"></label>
                <label>رقم الموبايل<input name="phone" required inputmode="tel" maxlength="11" placeholder="01xxxxxxxxx" autocomplete="tel" dir="ltr"></label>
                @if ($zones)<label>المنطقة<select name="zone" required><option value="">اختار منطقتك</option>@foreach ($zones as $z)<option value="{{ $z['key'] }}" data-fee="{{ $z['fee'] }}" data-places="{{ json_encode($z['places'], JSON_UNESCAPED_UNICODE) }}">{{ $z['name'] }}{{ $z['fee'] > 0 ? ' — توصيل ' . $z['fee'] . ' ج.م' : ' — توصيل مجاني' }}</option>@endforeach</select></label>
                <label id="placeBox" hidden>المكان جوه المنطقة<select name="place"><option value="">اختار المكان</option></select></label>@endif
                <label class="full">العنوان بالتفصيل<textarea name="address" required maxlength="250" rows="2" placeholder="الشارع، رقم العمارة، الدور، الشقة، علامة مميزة" autocomplete="street-address"></textarea></label>
                <label class="full">ملاحظة للمحل (اختياري)<input name="note" maxlength="400" placeholder="مثلاً: اتصل قبل ما توصل"></label>
            </div>
            @if ($dl && !$dl['open'])<div class="when"><p><i class="fa-regular fa-clock"></i> التوصيل {{ $dl['text'] }}، فطلبك هيوصل <b>{{ $dl['day'] }} ({{ $dl['date'] }})</b>. اختار الوقت اللي يناسبك:</p>
                <div class="slots">@foreach ($dl['slots'] as $k => $t)<label><input type="radio" name="slot" value="{{ $k }}" required><span>{{ $t }}</span></label>@endforeach</div></div>
            @elseif ($dl)<p class="when-ok"><i class="fa-regular fa-clock"></i> التوصيل {{ $dl['text'] }}</p>@endif
            <input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
            <div class="box-h pay-h"><h2>طريقة الدفع</h2><small>اختار واحدة</small></div>
            <div class="pays">@foreach ($pays as $k => $p)<label class="pay-o"><input type="radio" name="pay" value="{{ $k }}" @checked($loop->first) data-to="{{ $p['to'] ?? '' }}" data-name="{{ $p['name'] ?? '' }}"><em class="rd"></em><i class="fa-solid fa-{{ ['cash' => 'money-bill-wave', 'instapay' => 'building-columns', 'wallet' => 'mobile-screen'][$k] }}"></i><span><b>{{ $p['label'] }}</b><small>{{ $k === 'cash' ? 'كاش لما الطلب يوصلك' : (($p['name'] ?? '') !== '' ? 'باسم ' . $p['name'] : 'حوّل وارفع سكرين التحويل') }}</small></span></label>@endforeach</div>
            <div class="xfer" id="xfer" hidden>
                <ol class="xfer-steps"><li>حوّل <b id="xTotal">0.00</b> ج.م <span id="xName"></span> على الرقم ده</li><li>صوّر سكرين التحويل وارفعها هنا</li><li>اضغط <b>تأكيد الطلب</b></li></ol>
                <div class="xfer-to"><div><b dir="ltr" id="xTo"></b><small id="xWho"></small></div><button type="button" class="btn ghost" id="xCopy">نسخ الرقم</button></div>
                <label class="full payer">الرقم اللي هتحوّل منه<input name="payer" inputmode="tel" maxlength="14" placeholder="01xxxxxxxxx" dir="ltr" autocomplete="tel"></label>
                <div class="up" id="upBox">
                    <label class="up-pick" id="upPick"><input type="file" accept="image/*" id="rcpt" hidden><span class="up-ic"><i class="fa-solid fa-cloud-arrow-up"></i></span><b>ارفع سكرين التحويل</b><small>صورة واضحة فيها المبلغ ورقم العملية</small></label>
                    <div class="up-done" id="upDone" hidden><img id="upImg" alt="صورة الوصل"><div><b><i class="fa-solid fa-circle-check"></i> الوصل اترفع</b><small>اضغط على الصورة تشوفها كبيرة</small><span><label class="lnk" for="rcpt">غيّر الصورة</label><button type="button" class="lnk r" id="upDel">شيلها</button></span></div></div>
                </div>
                <small class="xfer-n">المحل بيراجع التحويل ويأكده، وبعدها بيجهّز طلبك.</small>
            </div>
        </form>
    </div>
    <aside class="box co-sum">
        <div class="box-h"><h2>ملخص الطلب</h2></div>
        <dl><dt>المنتجات <small id="sumCount"></small></dt><dd id="sumSub">0.00</dd><dt>التوصيل <small id="sumZone"></small></dt><dd id="sumFee">—</dd><dt class="t">الإجمالي</dt><dd class="t" id="sumTotal">0.00</dd></dl>
        @if ((float) $set['min_order'] > 0)<div class="minbar" id="minBar"><small id="minText"></small><span><i id="minFill"></i></span></div>@endif
        <button class="btn wide big" id="sendOrder" form="orderForm">تأكيد الطلب</button>
        <a href="/products" class="btn ghost wide">كمّل تسوّق</a>
    </aside>
</div>
<div class="mbar" id="mbar" hidden><div><small>الإجمالي</small><b id="mTotal">0.00</b></div><button class="btn" form="orderForm">تأكيد الطلب</button></div>
<div class="empty big" id="cartEmpty" hidden><i class="fa-solid fa-basket-shopping"></i><b>السلة فاضية</b><span>ضيف منتجات وارجع هنا عشان تأكّد الطلب.</span><a href="/products" class="btn">ابدأ التسوق</a></div>
@include('store._more')
@endsection
