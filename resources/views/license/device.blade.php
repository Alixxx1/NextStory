@extends('license.layout')
@section('title', !empty($role) ? 'الجهاز ده كاشير تابع' : 'هذا الجهاز غير مُرخّص')
@section('body')
@if (!empty($role))
    <div class="lc-msg ok c">الجهاز ده متفعّل كاشير تابع@if (!empty($l['store_name'])) لـ {{ $l['store_name'] }}@endif. اربطه بالجهاز الرئيسي علشان يشتغل على داتا الفرع.</div>
    <form id="link" class="lc-body" style="padding:0">
        <label>عنوان الجهاز الرئيسي (مثلاً 192.168.1.60:8787)<input name="server" required class="num" placeholder="192.168.1.60:8787" autocomplete="off"></label>
        <button class="btn-g">ربط بالجهاز الرئيسي</button>
        <small id="linkMsg"></small>
    </form>
    <details style="margin-top:6px"><summary style="cursor:pointer;color:#64748b;font-weight:700">ولا عايز الجهاز ده هو الرئيسي للفرع؟</summary>
        <form method="post" action="/license/become-main" class="lc-body" style="padding:8px 0 0" onsubmit="return confirm('الجهاز ده هيبقى الرئيسي للفرع، والرئيسي الحالي هيتحوّل كاشير تابع. متأكد؟')">@csrf
            <small style="text-align:start">استخدم ده بس لو بتبدّل الأجهزة (الجهاز ده هيشتغل على الداتا اللي عليه).</small>
            <label>باسورد مدير الجهاز ده<input name="password" type="password" required autocomplete="off"></label>
            <button class="btn-w">خلّي الجهاز ده هو الرئيسي</button>
        </form>
    </details>
@else
    <div class="lc-msg err c">الترخيص ده مخصص لجهاز آخر ولا يعمل على هذا الجهاز.</div>
    <small style="text-align:center">لو انتقلت لجهاز جديد، ابعت طلب تفعيل من هنا وتواصل معنا لنراجعه ونفعّله.@if (!empty($l['store_name'])) <br>المتجر: {{ $l['store_name'] }}@endif</small>
    <form method="post" action="/license/reapply">@csrf<button class="btn-g" style="width:100%">إرسال طلب تفعيل لهذا الجهاز</button></form>
@endif
@endsection
@if (!empty($role))
@section('script')
<script>
document.getElementById('link').onsubmit = async e => {
    e.preventDefault();
    const msg = document.getElementById('linkMsg'), server = e.target.server.value.trim().replace(/\/+$/, '');
    if (!window.electronAPI?.setNetwork) { msg.textContent = 'الربط بيتعمل من برنامج NextStore على الجهاز.'; return; }
    const r = await window.electronAPI.setNetwork({ mode: 'client', server });
    msg.textContent = r?.ok ? 'تم، البرنامج هيفتح تاني متربط بالرئيسي…' : (r?.message || 'حصل خطأ');
};
</script>
@endsection
@endif
