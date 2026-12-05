/* NSWaApp: وضع "من برنامج واتساب" — زرار أخضر بعدد الرسايل المستنية، ضغطة = واتساب يفتح على رقم العميل والرسالة جاهزة والكاشير يدوس إرسال */
window.NSWaApp = (() => {
    let chip = null, next = null, timer = null, busy = false;
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // الإيموجي برّه المدى الأساسي (🧾💰📍) بيوصل واتساب ويندوز علامة غريبة عن طريق رابط whatsapp:// ← تتشال، و1️⃣ ← "1)"
    const clean = t => String(t || '').replace(/(\d)️?⃣/g, '$1)').replace(/[\u{1F000}-\u{1FFFF}]/gu, '').replace(/️/g, '')
        .split('\n').map(l => l.replace(/^[ \t]+/, '').replace(/[ \t]{2,}/g, ' ')).join('\n');
    const url = m => window.electronAPI // البرنامج: واتساب المتسطب على الجهاز، المتصفح: wa.me
        ? `whatsapp://send?${m.to ? 'phone=' + m.to + '&' : ''}text=${encodeURIComponent(clean(m.text))}`
        : `https://wa.me/${m.to}?text=${encodeURIComponent(clean(m.text))}`;
    function draw(d) {
        if (d.mode !== 'app') { chip && chip.remove(); chip = null; clearInterval(timer); timer = null; return; }
        next = d.next;
        if (!chip) {
            chip = document.createElement('div');
            chip.id = 'nsWaApp';
            chip.style.cssText = 'position:fixed;left:14px;bottom:14px;z-index:4000;display:none;align-items:stretch;border-radius:10px;overflow:hidden;border:1px solid #0d7a36;font:700 14px Cairo,Tahoma;direction:rtl';
            chip.innerHTML = '<button type="button" data-a="open" style="border:0;background:#119744;color:#fff;padding:9px 14px;font:inherit;cursor:pointer"></button><button type="button" data-a="skip" title="شيلها من غير إرسال" style="border:0;border-inline-start:1px solid #0d7a36;background:#fff;color:#64748b;padding:0 11px;font:inherit;cursor:pointer">✕</button>';
            chip.addEventListener('click', e => { const a = e.target.closest('[data-a]')?.dataset.a; a && act(a === 'skip'); });
            document.body.appendChild(chip);
        }
        chip.style.display = d.count ? 'flex' : 'none';
        if (next) chip.firstElementChild.innerHTML = `<i class="fab fa-whatsapp"></i> واتساب <span style="font-family:Arial">(${d.count})</span> · ${esc(next.name || 'رسالة')}${next.order ? ` <span style="font-family:Arial">#${esc(next.order)}</span>` : ''}`;
    }
    async function refresh() {
        try { draw(await fetch('/api/pos/whatsapp/pending', { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : { mode: 'auto' })); } catch (e) { /* النت/السيرفر: المرة الجاية */ }
    }
    async function act(skip) {
        if (!next || busy) return;
        if (skip && !confirm(`شيل رسالة ${next.name || ''} من غير ما تتبعت؟`)) return;
        busy = true;
        const m = next;
        if (!skip) window.open(url(m), '_blank');
        try { await fetch(`/api/pos/whatsapp/${m.id}/opened`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ skip }) }); } catch (e) { /* هتفضل في الطابور */ }
        busy = false;
        refresh();
    }
    refresh().then(() => { if (chip) timer = setInterval(refresh, 8000); });
    return { refresh, open: () => act(false) };
})();
