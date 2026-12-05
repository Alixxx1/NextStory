<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<title>ربط منتجات الموقع | NextStore HQ</title><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<style>
body.wm { margin: 0; background: #f3f5f8; font: 400 14px 'IBM Plex Sans Arabic', sans-serif; color: #1e293b; font-variant-numeric: tabular-nums; }
.wm-top { position: sticky; top: 0; z-index: 5; background: #fff; border-bottom: 1px solid #cbd5e1; padding: 10px 18px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
.wm-top h1 { font-size: 17px; font-weight: 600; margin: 0 0 0 10px; } .wm-top h1 small { display: block; font-size: 12px; font-weight: 400; color: #64748b; }
.wm-top select, .wm-top input { height: 36px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 10px; font: inherit; background: #fff; }
.wm-top input { width: 220px; } .sp { flex: 1; }
.chips { display: flex; gap: 6px; flex-wrap: wrap; } .chips button { height: 32px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; font: 500 13px inherit; font-family: inherit; padding: 0 10px; cursor: pointer; }
.chips button.on { border-color: #119744; color: #0d7a37; background: #effaf3; } .chips b { font-weight: 600; margin-inline-start: 4px; }
.btn { height: 36px; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff; font: 500 14px inherit; font-family: inherit; padding: 0 14px; cursor: pointer; }
.btn.g { background: #119744; border-color: #119744; color: #fff; } .btn:disabled { opacity: .5; cursor: default; }
.list { max-width: 1180px; margin: 14px auto 80px; display: grid; gap: 6px; padding: 0 14px; }
.r { display: grid; grid-template-columns: 64px minmax(0, 1fr) 92px minmax(0, 1fr) 56px; gap: 12px; align-items: center; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; }
.r.ok { border-color: #119744; background: #f4fbf6; } .r.saved .ck { background: #e2e8f0; border-color: #cbd5e1; color: #475569; }
.r img, .r .noimg { width: 64px; height: 64px; object-fit: contain; border-radius: 4px; background: #f8fafc; border: 1px solid #e2e8f0; }
.r b { font-weight: 500; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .r small { color: #64748b; font-size: 12px; display: block; }
.r p { margin: 2px 0 0; color: #64748b; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.how { text-align: center; font-size: 12px; font-weight: 500; } .how.bc { color: #0d7a37; } .how.name { color: #1d4ed8; } .how.guess { color: #b45309; } .how.none { color: #b91c1c; } .how.pick { color: #6d28d9; }
.how::after { content: '←'; display: block; color: #94a3b8; font-size: 16px; }
.d { min-width: 0; } .d .lnk + .lnk { margin-inline-start: 12px; } .d .x { color: #b91c1c; } .lnk { border: 0; background: none; color: #0d7a37; font: 500 12px inherit; font-family: inherit; cursor: pointer; padding: 0; text-decoration: underline; }
.ck { width: 48px; height: 48px; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #fff; font-size: 20px; color: #94a3b8; cursor: pointer; }
.r.ok .ck { background: #119744; border-color: #119744; color: #fff; } .ck:disabled { opacity: .35; cursor: default; }
.pick { position: relative; } .pick input { width: 100%; height: 32px; border: 1px solid #119744; border-radius: 4px; padding: 0 8px; font: inherit; box-sizing: border-box; }
.pick ul { position: absolute; inset-inline: 0; top: 34px; z-index: 3; list-style: none; margin: 0; padding: 4px; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; max-height: 280px; overflow: auto; }
.pick li { padding: 6px 8px; border-radius: 4px; cursor: pointer; } .pick li:hover { background: #effaf3; } .pick li small { display: inline; margin-inline-start: 6px; }
.msg { position: fixed; bottom: 16px; left: 50%; transform: translateX(-50%); background: #1e293b; color: #fff; padding: 10px 18px; border-radius: 6px; display: none; } .msg.on { display: block; }
.empty { text-align: center; color: #64748b; padding: 40px; }
</style></head>
<body class="wm">
<div class="wm-top">
    <h1>ربط منتجات الموقع<small>أداة محلية ليك بس: الصورة والوصف من المتجر الجاهز ← صنف الفرع الحقيقي</small></h1>
    <label>الفرع <select id="to">@foreach ($stores as $s)<option value="{{ $s->store_uuid }}">{{ $s->name }}{{ $s->branch_name ? ' - ' . $s->branch_name : '' }} ({{ $s->n }} صنف)</option>@endforeach</select></label>
    <input id="q" placeholder="بحث بالاسم أو الباركود">
    <div class="chips" id="chips"></div>
    <span class="sp"></span>
    <button class="btn g" id="allBc">اربط كل المؤكد (باركود + اسم)</button>
    <button class="btn g" id="save" disabled>تم — احفظ</button>
    <a class="btn" href="{{ $base }}/stores" style="display:grid;place-items:center;text-decoration:none;color:inherit">رجوع</a>
</div>
<div class="list" id="list"><p class="empty">بيحمّل…</p></div>
<div class="msg" id="msg"></div>
<script>
(() => {
    const $ = id => document.getElementById(id), B = @json($base), sel = $('to');
    const HOW = { bc: 'باركود', name: 'اسم مطابق', guess: 'مقترح', none: 'مالوش', pick: 'اخترته' };
    const norm = s => String(s || '').toLowerCase().replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/[ىئ]/g, 'ي').replace(/ؤ/g, 'و').replace(/[ً-ْٰـ]/g, '');
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let rows = [], dst = {}, done = new Set(), st = { c: {}, p: {} }, f = 'all';
    const key = () => 'ns.match.' + sel.value, keep = () => localStorage.setItem(key(), JSON.stringify(st));
    const target = r => r.id in st.p ? st.p[r.id] : r.to;
    const how = r => r.id in st.p ? (st.p[r.id] ? 'pick' : 'none') : r.how;
    const ok = r => st.c[r.id] && st.c[r.id] === target(r), fresh = r => ok(r) && !done.has(target(r));
    const msg = t => { $('msg').textContent = t; $('msg').classList.add('on'); clearTimeout(msg.t); msg.t = setTimeout(() => $('msg').classList.remove('on'), 2600); };
    const FIL = { all: ['الكل', () => 1], bc: ['باركود', r => how(r) === 'bc'], name: ['اسم', r => how(r) === 'name'], guess: ['مقترح', r => how(r) === 'guess' || how(r) === 'pick'], none: ['مالوش', r => !target(r)], todo: ['لسه', r => target(r) && !ok(r)], ok: ['اتأكد', ok] };
    function counts() {
        $('chips').innerHTML = Object.entries(FIL).map(([k, [n, fn]]) => `<button data-f="${k}" class="${k === f ? 'on' : ''}">${n}<b>${rows.filter(fn).length}</b></button>`).join('');
        const n = rows.filter(fresh).length; $('save').disabled = !n; $('save').textContent = `تم — احفظ ${n}`;
    }
    function row(r) {
        const t = dst[target(r)], h = how(r);
        return `<div class="r${ok(r) ? ' ok' : ''}${t && done.has(t.id) ? ' saved' : ''}" data-id="${r.id}">
            ${r.image ? `<img src="${esc(r.image)}" alt="" loading="lazy">` : '<span class="noimg"></span>'}
            <div><b title="${esc(r.name)}">${esc(r.name)}</b><small>${[r.barcode || 'من غير باركود', r.category].filter(Boolean).map(esc).join(' · ')}</small><p title="${esc(r.description)}">${esc(r.description || '')}</p></div>
            <span class="how ${h}">${HOW[h]}${h === 'guess' ? ' ' + r.score + '%' : ''}</span>
            <div class="d">${t ? `<b title="${esc(t.name)}">${esc(t.name)}</b><small>${esc(t.barcode || '—')} · ${(+t.price).toFixed(2)} ج / ${esc(t.unit || 'قطعة')} · رصيد ${+t.qty}${done.has(t.id) ? ' · متسجل على الموقع' : ''}</small>` : '<b class="x">مفيش صنف مقابل</b>'}
                <button class="lnk" data-chg>${t ? 'تغيير' : 'اختار صنف'}</button>${t ? '<button class="lnk" data-rm style="color:#b91c1c">شيل</button>' : ''}</div>
            <button class="ck" data-ck ${t ? '' : 'disabled'} title="تأكيد">✓</button></div>`;
    }
    function draw() {
        const qq = norm($('q').value.trim()), list = rows.filter(r => FIL[f][1](r) && (!qq || norm(r.name).includes(qq) || String(r.barcode || '').includes(qq) || norm((dst[target(r)] || {}).name).includes(qq)));
        $('list').innerHTML = list.length ? list.map(row).join('') : '<p class="empty">مفيش أصناف هنا</p>'; counts();
    }
    const redraw = el => { const r = rows.find(x => x.id == el.dataset.id); el.outerHTML = row(r); counts(); };
    async function load() {
        $('list').innerHTML = '<p class="empty">بيحمّل…</p>';
        const d = await (await fetch(B + '/web-match/data?to=' + encodeURIComponent(sel.value))).json();
        rows = d.rows; dst = Object.fromEntries(d.dst.map(x => [x.id, x])); done = new Set(d.done);
        try { st = Object.assign({ c: {}, p: {} }, JSON.parse(localStorage.getItem(key()) || '{}')); } catch (e) { st = { c: {}, p: {} }; }
        draw();
    }
    $('chips').onclick = e => { const b = e.target.closest('[data-f]'); if (b) { f = b.dataset.f; draw(); } };
    $('q').oninput = () => { clearTimeout(draw.t); draw.t = setTimeout(draw, 120); };
    sel.onchange = load;
    // المؤكد = نفس الباركود أو نفس الاسم؛ بعدها بيفتح "المقترح" عشان تراجع الصورة قصاد صنف السيستم
    $('allBc').onclick = () => { let n = 0; rows.forEach(r => { if (['bc', 'name'].includes(how(r)) && target(r) && !ok(r)) { st.c[r.id] = target(r); n++; } }); keep(); f = 'guess'; draw(); msg(`اتأكد ${n} صنف (باركود/اسم). راجع المقترح تحت ودوس تم — احفظ`); };
    $('list').addEventListener('click', e => {
        const el = e.target.closest('.r'); if (!el) return;
        const r = rows.find(x => x.id == el.dataset.id);
        if (e.target.closest('[data-ck]')) { ok(r) ? delete st.c[r.id] : st.c[r.id] = target(r); keep(); return redraw(el); }
        if (e.target.closest('[data-rm]')) { st.p[r.id] = null; delete st.c[r.id]; keep(); return redraw(el); }
        if (e.target.closest('[data-chg]')) {
            const d = el.querySelector('.d'); d.className = 'd pick'; d.innerHTML = '<input placeholder="اكتب اسم أو باركود صنف الفرع"><ul hidden></ul>';
            const inp = d.querySelector('input'), ul = d.querySelector('ul'); inp.value = r.name.split(' ').slice(0, 2).join(' '); inp.focus(); inp.select();
            const find = () => { const v = norm(inp.value.trim()); if (!v) return ul.hidden = true;
                const words = v.split(/\s+/), m = Object.values(dst).filter(x => String(x.barcode || '') === v || words.every(w => norm(x.name).includes(w))).slice(0, 12);
                ul.innerHTML = m.map(x => `<li data-to="${x.id}">${esc(x.name)}<small>${esc(x.barcode || '')} · ${(+x.price).toFixed(2)}</small></li>`).join('') || '<li>مفيش</li>'; ul.hidden = false; };
            inp.oninput = find; find();
            inp.onkeydown = ev => { if (ev.key === 'Escape') redraw(el); if (ev.key === 'Enter') { const li = ul.querySelector('[data-to]'); li && li.click(); } };
            return;
        }
        const li = e.target.closest('[data-to]');
        if (li) { st.p[r.id] = +li.dataset.to; st.c[r.id] = +li.dataset.to; keep(); redraw(el); }
    });
    $('save').onclick = async () => {
        const pairs = rows.filter(fresh).map(r => ({ s: r.id, d: target(r) }));
        if (!confirm(`هيتسجل ${pairs.length} صنف على الموقع بالصور والوصف. متأكد؟`)) return;
        $('save').disabled = true;
        const res = await fetch(B + '/web-match', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ to: sel.value, pairs }) });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) { $('save').disabled = false; return msg(d.message || 'ما اتحفظش، جرّب تاني'); }
        msg(`اتسجل ${d.saved} صنف بالصور`); load();
    };
    load();
})();
</script>
</body></html>
