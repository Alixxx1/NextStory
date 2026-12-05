@php $nsVer = json_decode(@file_get_contents(base_path('version.json')) ?: '{}', true)['version'] ?? '1.0.0'; @endphp
<style>
    .ns-about { position: fixed; inset: 0; z-index: 4000; display: none; place-items: center; background: rgba(15, 23, 42, .45); font-family: Cairo, Tahoma, sans-serif; }
    .ns-about.open { display: grid; }
    .ns-about .ab { width: min(440px, calc(100vw - 32px)); background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; direction: rtl; color: #1e293b; }
    .ns-about .ab-h { display: flex; align-items: center; gap: 12px; padding: 14px 16px; background: #17283d; color: #fff; }
    .ns-about .ab-h img { width: 44px; height: 44px; border-radius: 8px; background: #fff; }
    .ns-about .ab-h b { display: block; font-size: 18px; line-height: 1.2; }
    .ns-about .ab-h small { color: #cbd5e1; font-size: 12px; }
    .ns-about .ab-x { margin-inline-start: auto; background: none; border: 0; color: #cbd5e1; font-size: 22px; line-height: 1; cursor: pointer; }
    .ns-about .ab-b { padding: 14px 16px; display: grid; gap: 12px; font-size: 13px; }
    .ns-about .ab-b p { margin: 0; color: #475569; line-height: 1.7; }
    .ns-about .ab-c { display: grid; grid-template-columns: 1fr 132px; gap: 14px; align-items: center; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #f8fafc; }
    .ns-about .ab-c .num { font: 700 20px Arial, sans-serif; direction: ltr; text-align: right; color: #17283d; }
    .ns-about .ab-c .qr svg { width: 132px; height: 132px; display: block; }
    .ns-about .ab-btns { display: grid; gap: 6px; margin-top: 8px; }
    .ns-about .ab-btns a, .ns-about .ab-btns button { display: flex; align-items: center; justify-content: center; gap: 6px; height: 34px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; font: 700 13px Cairo, Tahoma, sans-serif; text-decoration: none; cursor: pointer; }
    .ns-about .ab-btns .wa { background: #119744; border-color: #119744; color: #fff; }
    .ns-about .ab-f { display: flex; justify-content: space-between; padding: 8px 16px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 12px; }
    .ns-about .en { font-family: Arial, sans-serif; direction: ltr; unicode-bidi: isolate; }
    .ns-about .ab { max-height: calc(100vh - 32px); overflow: auto; }
    .ns-about .fb { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; display: grid; gap: 8px; }
    .ns-about .fb h4 { margin: 0; font-size: 14px; font-weight: 800; color: #17283d; }
    .ns-about .fb-t { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; }
    .ns-about .fb-t button { border: 0; background: #fff; height: 32px; font: 700 13px Cairo, Tahoma, sans-serif; color: #475569; cursor: pointer; }
    .ns-about .fb-t button.on { background: #17283d; color: #fff; }
    .ns-about .fb textarea, .ns-about .fb input { width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 7px 10px; font: 600 13px Cairo, Tahoma, sans-serif; color: #1e293b; outline: none; resize: vertical; }
    .ns-about .fb textarea:focus, .ns-about .fb input:focus { border-color: #119744; box-shadow: 0 0 0 3px rgba(17,151,68,.12); }
    .ns-about .fb-row { display: grid; grid-template-columns: 1fr auto; gap: 8px; }
    .ns-about .fb-send { border: 0; background: #119744; color: #fff; border-radius: 6px; padding: 0 18px; font: 800 13px Cairo, Tahoma, sans-serif; cursor: pointer; }
    .ns-about .fb-send:disabled { opacity: .6; cursor: default; }
    .ns-about .fb-msg { font-weight: 700; font-size: 12.5px; min-height: 18px; }
    .ns-about .fb-msg.ok { color: #0d7a36; } .ns-about .fb-msg.err { color: #b91c1c; }
</style>
<div class="ns-about" id="nsAboutModal" role="dialog" aria-label="حول NextStore">
    <div class="ab">
        <div class="ab-h">
            <img src="/brand/logo-192.png" alt="">
            <div><b>NextStore POS</b><small>إصدار <span class="en">v{{ $nsVer }}</span></small></div>
            <button type="button" class="ab-x" data-close title="إغلاق (Esc)">&times;</button>
        </div>
        <div class="ab-b">
            <p>برنامج كاشير وإدارة مخازن وحسابات للمحلات والسوبر ماركت، شغال من غير إنترنت ومتابعة من الموبايل مع Cloud Pro. من إنتاج شركة <b>NextStore</b>.</p>
            <div class="ab-c">
                <div>
                    <div style="color:#64748b">الدعم الفني وواتساب</div>
                    <div class="num">01034687488</div>
                    <div class="ab-btns">
                        <a class="wa" href="https://wa.me/201034687488" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> كلمنا واتساب</a>
                        <a href="tel:01034687488" target="_blank"><i class="fas fa-phone"></i> اتصال</a>
                        <button type="button" data-copy><i class="far fa-copy"></i> نسخ الرقم</button>
                    </div>
                </div>
                <div class="qr" title="امسح الكود بكاميرا الموبايل يفتح واتساب"></div>
            </div>
            <form class="fb" id="nsFb" autocomplete="off" novalidate>
                <h4><i class="far fa-lightbulb"></i> عندك اقتراح أو مشكلة؟ ابعتها لنا</h4>
                <div class="fb-t" role="radiogroup"><button type="button" class="on" data-t="idea">اقتراح ميزة</button><button type="button" data-t="bug">مشكلة مضايقاك</button></div>
                <textarea id="nsFbMsg" rows="3" maxlength="2000" placeholder="اكتب الميزة اللي محتاجها أو المشكلة اللي بتحصل وإمتى بتحصل..."></textarea>
                <div class="fb-row"><input id="nsFbPhone" class="en" inputmode="tel" maxlength="20" placeholder="رقمك للرد (اختياري)"><button type="submit" class="fb-send"><i class="fas fa-paper-plane"></i> إرسال</button></div>
                <div class="fb-msg" id="nsFbOut"></div>
            </form>
        </div>
        <div class="ab-f"><span>امسح الكود بالموبايل يفتح محادثة واتساب</span><span class="en">nextstoreapp.com</span></div>
    </div>
</div>
<script>
window.NSAbout = (() => {
    const m = document.getElementById('nsAboutModal'), WA = 'https://wa.me/201034687488';
    const close = () => m.classList.remove('open');
    function qr() {
        const box = m.querySelector('.qr'); if (box.innerHTML || !window.qrcode) return;
        qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
        const q = qrcode(0, 'M'); q.addData(WA, 'Byte'); q.make();
        const n = q.getModuleCount(); let d = '';
        for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (q.isDark(r, c)) d += `M${c} ${r}h1v1h-1z`;
        box.innerHTML = `<svg viewBox="-2 -2 ${n + 4} ${n + 4}" shape-rendering="crispEdges"><rect x="-2" y="-2" width="${n + 4}" height="${n + 4}" fill="#fff"/><path d="${d}" fill="#000"/></svg>`;
    }
    function open() {
        if (!window.qrcode) { const s = document.createElement('script'); s.src = '/vendor/qrcode/qrcode.js'; s.onload = qr; document.head.appendChild(s); }
        qr(); m.classList.add('open'); m.querySelector('.wa').focus();
    }
    m.addEventListener('click', e => {
        if (e.target === m || e.target.closest('[data-close]')) return close();
        const c = e.target.closest('[data-copy]'); if (!c) return;
        const done = () => { c.innerHTML = '<i class="fas fa-check"></i> اتنسخ'; setTimeout(() => c.innerHTML = '<i class="far fa-copy"></i> نسخ الرقم', 1500); };
        navigator.clipboard ? navigator.clipboard.writeText('01034687488').then(done, done) : done();
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && m.classList.contains('open')) { e.preventDefault(); close(); } });
    // الكتابة جوه النافذة ما توصلش لاختصارات الشاشة اللي ورا (البحث/F-keys)، وEsc يقفل
    m.addEventListener('keydown', e => { e.stopPropagation(); if (e.key === 'Escape') { e.preventDefault(); close(); } });

    // اقتراح/مشكلة ← السيرفر المحلي (طابور على الجهاز) ← سيرفر NextStore مع النبضة
    const fb = document.getElementById('nsFb'), out = document.getElementById('nsFbOut');
    let fbType = 'idea';
    fb.querySelectorAll('[data-t]').forEach(b => b.onclick = () => { fbType = b.dataset.t; fb.querySelectorAll('[data-t]').forEach(x => x.classList.toggle('on', x === b)); });
    fb.onsubmit = async e => {
        e.preventDefault();
        const msg = document.getElementById('nsFbMsg').value.trim(), btn = fb.querySelector('.fb-send');
        const say = (t, ok) => { out.textContent = t; out.className = 'fb-msg ' + (ok ? 'ok' : 'err'); };
        if (msg.length < 5) return say('اكتب التفاصيل الأول', false);
        btn.disabled = true;
        try {
            const r = await fetch('/api/pos/feedback', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ type: fbType, message: msg, phone: document.getElementById('nsFbPhone').value.trim() || null }) });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(r.status === 429 && !d.message ? 'استنى شوية وجرّب تاني' : (d.message || Object.values(d.errors || {}).flat()[0] || 'ما اتبعتتش'));
            fb.reset(); say('شكراً! رسالتك اتسجلت وهتوصل لنا أول ما الجهاز يتصل بالإنترنت ✔', true);
        } catch (err) { say(err.message, false); }
        btn.disabled = false;
    };
    return { open, close };
})();
</script>
