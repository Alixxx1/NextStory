@extends('license.layout')
@section('title', 'تفعيل جهاز الكاشير التابع')
@section('body')
@if ($state === 'nofp')
    <div class="lc-msg err c">الجهاز ده لازم يفتح من برنامج NextStore المتسطب عليه (وضع "تابع").</div>
@elseif (in_array($state, ['expired', 'suspended'], true))
    <div class="lc-msg err c">{{ $state === 'expired' ? 'اشتراك الجهاز ده انتهى.' : 'ترخيص الجهاز ده متوقف.' }} تواصل معنا للتجديد.</div>
@elseif ($pending && empty($pending['rejected']))
    <div id="st" class="lc-msg ok c">جاري مراجعة الطلب… في انتظار الرد</div>
    <small style="text-align:center">الجهاز: {{ $pending['name'] }} — هيتفعل لوحده أول ما يتوافق عليه.</small>
@elseif ($pending)
    <div class="lc-msg err">اترفض طلب تفعيل الجهاز ده. تواصل معنا أو ابعت الطلب تاني.</div>
    <form method="post" action="/license/client/reset">@csrf<button class="btn-g" style="width:100%">إعادة إرسال الطلب</button></form>
@else
    <small>كل جهاز كاشير ليه ترخيص لوحده. ابعت طلب تفعيل للجهاز ده وهيتفعل أول ما يتوافق عليه.</small>
    <form method="post" action="/license/client/request" class="lc-body" style="padding:0">@csrf
        <label>اسم الجهاز (مثلاً: كاشير 2)<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
        <button class="btn-g">طلب تفعيل</button>
    </form>
@endif
@endsection
@if (!in_array($state, ['nofp', 'expired', 'suspended'], true))
@section('script')
<script>
// الجهاز التابع بيكلم سيرفر التراخيص بنفسه (الرئيسي ممكن يكون من غير نت) وبيسلّم الترخيص الموقّع للرئيسي، وإلا طريقة الرئيسي القديمة
const st = document.getElementById('st'), E = window.electronAPI && window.electronAPI.clientLicense, MAIN = @json($main), H = { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json', 'Content-Type': 'application/json' };
const say = (t, err) => { let b = document.getElementById('st'); if (!b) { b = document.createElement('div'); b.id = 'st'; document.querySelector('form, .lc-msg, small')?.before(b); } b.className = 'lc-msg c ' + (err ? 'err' : 'ok'); b.textContent = t; };
async function install(code) {
    const r = await fetch('/license/client/install', { method: 'POST', headers: H, body: JSON.stringify({ code }) }).then(x => x.json()).catch(() => ({ message: 'الجهاز الرئيسي مش بيرد' }));
    if (r.ok) { say('تم التفعيل ✔'); return setTimeout(() => location.href = '/login', 1000), true; }
    say(r.message || 'تعذر حفظ الترخيص على الجهاز الرئيسي', 1); return false;
}
async function claim(loop) {
    const r = await E({ action: 'claim' });
    if (r.ok && r.code) return install(r.code);
    if (r.ok && r.state === 'rejected') { localStorage.removeItem('ns.clientReq'); return say('اترفض طلب تفعيل الجهاز ده. ابعت الطلب تاني.', 1); }
    if (loop) { say(r.ok ? 'جاري مراجعة الطلب… في انتظار الرد' : r.message, !r.ok); setTimeout(() => claim(true), 5000); }
}
if (E) {
    document.querySelector('form[action="/license/client/request"]')?.addEventListener('submit', async e => {
        e.preventDefault(); const b = e.target.querySelector('button'); b.disabled = true;
        const r = await E({ action: 'request', name: e.target.name.value, ...MAIN });
        if (!r.ok) { b.disabled = false; return say(r.message, 1); }
        localStorage.setItem('ns.clientReq', e.target.name.value); e.target.hidden = true; claim(true);
    });
    localStorage.getItem('ns.clientReq') ? claim(true) : claim(false); // اتوافق عليه قبل كده؟ ← يتفعّل على طول
} else if (st) {
    (async function poll() {
        try {
            const r = await (await fetch('/license/client/check', { method: 'POST', headers: H })).json();
            if (r.state === 'approved') { say('تم التفعيل ✔'); return setTimeout(() => location.href = '/login', 1200); }
            if (r.state === 'rejected' || r.state === 'blocked') return location.reload();
            say(r.state === 'offline' ? 'الجهاز الرئيسي مش واصل للإنترنت… بنعاود المحاولة' : 'جاري مراجعة الطلب… في انتظار الرد', r.state === 'offline');
        } catch (e) {}
        setTimeout(poll, 4000);
    })();
}
</script>
@endsection
@endif
