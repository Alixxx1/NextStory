<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>{{ $mode === 'pick' ? 'اختيار أصناف الموقع' : 'تجهيز الأصناف للنشر' }} | NextStore</title><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    .pk { max-width: 1180px; margin: 0 auto; padding: 0 12px 100px; }
    .pk-bar { position: sticky; top: 56px; z-index: 15; background: #f8fafc; padding: 10px 0; display: grid; gap: 8px; border-bottom: 1px solid var(--line); }
    .pk-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .pk-row input[type=search] { flex: 1; min-width: 220px; height: 38px; }
    .pk-row select { height: 38px; max-width: 240px; }
    .pk-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .pk-chips button { border: 1px solid var(--line); background: #fff; border-radius: 4px; padding: 5px 12px; font: inherit; font-weight: 500; font-size: 13px; color: #475569; cursor: pointer; }
    .pk-chips button.on { background: #17283d; border-color: #17283d; color: #fff; }
    .pk-chips small { font-family: Arial; margin-inline-start: 4px; opacity: .8; }
    .pk-info { color: var(--muted); font-size: 13px; font-weight: 500; margin-inline-start: auto; }
    .pk-t { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--line); border-radius: 6px; margin-top: 10px; font-size: 14px; }
    .pk-t th { background: #f3f5f8; font-weight: 600; font-size: 12.5px; color: #475569; text-align: start; padding: 8px; border-bottom: 1px solid var(--line); }
    .pk-t td { padding: 6px 8px; border-bottom: 1px solid #eef2f6; vertical-align: middle; }
    .pk-t tr.sel td { background: #f0fdf4; }
    .pk-t tbody tr { cursor: pointer; } .pk-t tbody tr:hover td { background: #f8fafc; } .pk-t tbody tr.sel:hover td { background: #e7f8ee; }
    .pk-t .n { font-family: Arial; font-variant-numeric: tabular-nums; white-space: nowrap; } .pk-t .neg { color: #b91c1c; }
    .pk-t img, .pk-t .noimg { width: 44px; height: 44px; object-fit: contain; border-radius: 4px; border: 1px solid #eef2f6; background: #f8fafc; display: block; }
    .pk-t input[type=checkbox] { width: 18px; height: 18px; accent-color: #119744; cursor: pointer; }
    .pk-tag { font-size: 12px; font-weight: 600; color: #0d7a36; } .pk-tag.off { color: var(--muted); font-weight: 500; }
    .pk-t .lnk { border: 0; background: none; color: #b91c1c; font: inherit; font-size: 12.5px; cursor: pointer; padding: 0; text-decoration: underline; }
    .pk-more { display: block; margin: 12px auto; }
    .pk-foot { position: fixed; bottom: 0; inset-inline: 0; background: #fff; border-top: 1px solid var(--line); padding: 10px 14px; display: flex; gap: 10px; align-items: center; justify-content: center; z-index: 25; }
    .pk-foot .btn-g { height: 44px; min-width: 240px; font-size: 15px; } .pk-foot span { color: var(--muted); font-weight: 500; font-size: 13px; }
    .pp { display: grid; gap: 10px; margin-top: 12px; }
    .pp-i { background: #fff; border: 1px solid var(--line); border-radius: 6px; display: grid; grid-template-columns: 28px 120px 1fr; gap: 12px; padding: 12px; align-items: start; }
    .pp-i.off { opacity: .55; }
    .pp-img { width: 120px; height: 120px; border: 1px dashed #cbd5e1; border-radius: 6px; background: #f8fafc; display: grid; place-items: center; cursor: pointer; overflow: hidden; color: var(--muted); font-size: 12.5px; text-align: center; }
    .pp-img img { width: 100%; height: 100%; object-fit: contain; }
    .pp-b { display: grid; gap: 6px; min-width: 0; } .pp-b b { font-weight: 600; font-size: 15px; } .pp-b small { color: var(--muted); font-size: 12.5px; }
    .pp-b textarea { min-height: 64px; resize: vertical; padding: 8px 10px; font: inherit; font-size: 14px; }
    .pp-st { font-size: 12px; color: var(--muted); min-height: 16px; } .pp-st.ok { color: #0d7a36; } .pp-st.err { color: #b91c1c; }
    .pp-x { justify-self: start; border: 0; background: none; color: var(--muted); font: inherit; font-size: 12.5px; text-decoration: underline; cursor: pointer; padding: 0; }
    .ai-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 6px; padding: 8px 10px; }
    .ai-bar input[type=checkbox] { width: 18px !important; height: 18px !important; flex: none; }
    .ai-bar label { display: flex; gap: 6px; align-items: center; font-size: 13px; font-weight: 500; cursor: pointer; } .ai-bar input { accent-color: #119744; }
    .ai-bar .pk-info { margin-inline-start: auto; }
    .ai-c { display: flex; gap: 6px; flex-wrap: wrap; }
    .ai-c button { width: 76px; height: 76px; padding: 0; border: 1px solid var(--line); border-radius: 4px; background: #fff; cursor: pointer; position: relative; overflow: hidden; }
    .ai-c button img { width: 100%; height: 100%; object-fit: contain; }
    .ai-c button.best { border: 2px solid #119744; } .ai-c button.cur { outline: 2px solid #17283d; outline-offset: 1px; }
    .ai-c button small { position: absolute; bottom: 0; inset-inline: 0; background: rgba(255,255,255,.9); font-size: 10px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pp-ai { justify-self: start; border: 1px solid var(--line); background: #fff; border-radius: 4px; padding: 4px 10px; font: inherit; font-size: 12.5px; cursor: pointer; }
    @media (max-width: 700px) { .pp-i { grid-template-columns: 24px 84px 1fr; } .pp-img { width: 84px; height: 84px; } .pk-t .hm { display: none; } }
</style></head>
<body class="lc cl">
<header class="lc-top sp-top">
    <a class="sp-back" href="{{ $mode === 'pick' ? '/cloud/store' : '/cloud/store/pick' }}" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <b style="flex:1;text-align:center;font-size:17px">{{ $mode === 'pick' ? 'اختيار أصناف الموقع' : 'تجهيز الأصناف للنشر' }}</b>
    <select id="shop" class="sl-store"></select>
</header>
<main class="pk" id="main">
@if ($mode === 'pick')
    <div class="pk-bar">
        <div class="pk-row"><input type="search" id="q" placeholder="بحث بالاسم أو الباركود" autocomplete="off"><select id="cat"><option value="">كل الأقسام</option></select>
            <button class="btn-w" id="all">حدد كل اللي ظاهر</button><button class="btn-w" id="none">شيل التحديد من اللي ظاهر</button></div>
        <div class="pk-row"><div class="pk-chips" id="chips"></div><span class="pk-info" id="info"></span></div>
    </div>
    <table class="pk-t"><thead><tr><th style="width:34px"></th><th style="width:56px">الصورة</th><th>الصنف</th><th class="hm">القسم</th><th>السعر</th><th class="hm">الرصيد</th><th>الموقع</th></tr></thead><tbody id="rows"></tbody></table>
    <button class="btn-w pk-more" id="more" hidden>اعرض أكتر</button>
@else
    <div class="pk-bar"><div class="pk-row"><span id="info" style="font-weight:500"></span><span class="pk-info">الصورة والوصف بيتحفظوا لوحدهم. علّم ✓ على اللي جاهز وانشر.</span></div>
        <div class="ai-bar"><button class="btn-w" id="aiRun">دوّر على صور للي من غير صورة</button><button class="btn-w" id="aiStop" hidden>وقّف</button>
            <label><input type="checkbox" id="aiAuto"> حط الصورة على طول لو لقينا صورة بنفس الباركود</label><span class="pk-info" id="aiUse"></span></div></div>
    <div class="pp" id="rows"></div>
@endif
</main>
<div class="pk-foot"><span id="fnote"></span>@if ($mode === 'pick')<a class="btn-g" id="go" href="/cloud/store/prepare" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">تم — جهّز المختار</a>@else<button class="btn-g" id="go">انشر على الموقع</button>@endif</div>
<input type="file" id="file" accept="image/png,image/jpeg,image/webp" hidden>
<div class="cl-toast" id="toast"></div>
<script src="/js/nextstore-photo.js?v={{ filemtime(public_path('js/nextstore-photo.js')) }}"></script>
<script>
const MODE = @json($mode), SHOPS = @json($shops), tok = document.querySelector('meta[name=csrf-token]').content, $ = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = v => (+v || 0).toLocaleString('en', { maximumFractionDigits: 2 });
let shop = +(localStorage.getItem('ns.pick.shop') || 0), toastT;
if (!SHOPS.some(s => +s.id === shop)) shop = (SHOPS[0] || {}).id;
$('shop').innerHTML = SHOPS.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join(''); $('shop').value = shop; $('shop').style.display = SHOPS.length > 1 ? '' : 'none';
$('shop').onchange = () => { shop = +$('shop').value; localStorage.setItem('ns.pick.shop', shop); MODE === 'pick' ? reload() : loadReady(); };
function toast(m, err) { const t = $('toast'); t.textContent = m; t.className = 'cl-toast' + (err ? ' err' : ''); t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => t.style.display = 'none', 2600); }
async function api(url, body, form) {
    let r;
    try { r = await fetch(url, body || form ? { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tok, ...(form ? {} : { 'Content-Type': 'application/json' }) }, body: form || JSON.stringify({ shop, ...body }) } : { headers: { Accept: 'application/json' } }); }
    catch (e) { throw new Error('مفيش إنترنت'); }
    if (r.status === 401) location.href = '/cloud';
    const d = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(d.errors ? Object.values(d.errors)[0][0] : d.message || 'حصل خطأ، جرّب تاني');
    return d;
}

/* ---------- الاختيار ---------- */
const F = [['', 'الكل', 'all'], ['picked', 'المختار', 'picked'], ['on', 'على الموقع', 'on'], ['off', 'مش على الموقع'], ['img', 'ليه صورة']];
let st = JSON.parse(sessionStorage.getItem('ns.pick.f') || '{}'), page = 1, rows = [], stats = {}, searchT;
st = { q: st.q || '', cat: st.cat || '', f: st.f || '' };
const qs = () => new URLSearchParams({ shop, q: st.q, cat: st.cat, f: st.f, page }).toString();
async function reload(more) {
    sessionStorage.setItem('ns.pick.f', JSON.stringify(st));
    page = more ? page + 1 : 1;
    try {
        const d = await api('/cloud/api/store/pick?' + qs());
        rows = more ? rows.concat(d.rows) : d.rows; stats = d.stats;
        if (!more) $('cat').innerHTML = '<option value="">كل الأقسام</option>' + d.cats.map(c => `<option value="${esc(c.name ?? '-')}">${esc(c.name || 'من غير قسم')} (${c.n})</option>`).join('');
        $('cat').value = st.cat; $('more').hidden = rows.length >= d.total;
        $('info').textContent = `ظاهر ${rows.length} من ${d.total}`; draw();
    } catch (x) { toast(x.message, 1); }
}
function draw() {
    $('chips').innerHTML = F.map(([k, l, n]) => `<button data-f="${k}" class="${st.f === k ? 'on' : ''}">${l}${n ? `<small>${stats[n] ?? ''}</small>` : ''}</button>`).join('');
    $('rows').innerHTML = rows.length ? rows.map((r, i) => `<tr data-i="${i}" class="${r.picked ? 'sel' : ''}"><td><input type="checkbox" ${r.picked ? 'checked' : ''}></td>
        <td>${r.image ? `<img src="${esc(r.image)}" loading="lazy" alt="">` : '<span class="noimg"></span>'}</td>
        <td>${esc(r.name)}<br><small class="n" style="color:var(--muted)">${esc(r.barcode || '')}</small></td><td class="hm">${esc(r.cat || '')}</td>
        <td class="n">${money(r.price)} <small style="color:var(--muted)">/ ${esc(r.unit)}</small></td><td class="n hm ${r.qty < 0 ? 'neg' : ''}">${money(r.qty)}</td>
        <td>${r.on ? '<span class="pk-tag">على الموقع</span> <button class="lnk" data-off>شيله</button>' : '<span class="pk-tag off">لأ</span>'}</td></tr>`).join('')
        : '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--muted)">مفيش أصناف بالبحث ده</td></tr>';
    $('fnote').textContent = `مختار ${stats.picked || 0} صنف، منهم ${stats.ready || 0} لسه مش على الموقع`;
}
async function setPick(body, okMsg) {
    try { const d = await api('/cloud/api/store/pick', body);
        if (d.linked) { toast(`اتربط ${d.linked} صنف بصورته ووصفه من المكتبة ✓`); reload(); } else okMsg && toast(okMsg.replace('N', d.n)); } catch (x) { toast(x.message, 1); }
}
if (MODE === 'pick') {
    $('q').value = st.q;
    $('q').oninput = () => { clearTimeout(searchT); searchT = setTimeout(() => { st.q = $('q').value.trim(); reload(); }, 250); };
    $('cat').onchange = () => { st.cat = $('cat').value; reload(); };
    $('chips').onclick = e => { const b = e.target.closest('button'); if (b) { st.f = b.dataset.f; reload(); } };
    $('more').onclick = () => reload(true);
    $('rows').onclick = async e => {
        const tr = e.target.closest('tr[data-i]'); if (!tr) return;
        const r = rows[tr.dataset.i];
        if (e.target.closest('[data-off]')) {
            if (!confirm(`تشيل "${r.name}" من الموقع؟`)) return;
            try { await api('/cloud/api/store/items', { ids: [r.id], do: 'unpublish' }); toast('اتشال من الموقع'); reload(); } catch (x) { toast(x.message, 1); }
            return;
        }
        r.picked = !r.picked; stats.picked += r.picked ? 1 : -1; if (!r.on) stats.ready += r.picked ? 1 : -1; draw();
        setPick({ ids: [r.id], on: r.picked });
    };
    const bulk = async on => {
        const n = +($('info').textContent.match(/من (\d+)/) || [])[1];
        if (n > 60 && !confirm(`${on ? 'تحدد' : 'تشيل التحديد من'} ${n} صنف؟`)) return;
        await setPick({ all: true, on, q: st.q, cat: st.cat, f: st.f }, on ? 'اتحدد N صنف' : 'اتشال التحديد من N صنف'); reload();
    };
    $('all').onclick = () => bulk(true); $('none').onclick = () => bulk(false);
    reload();
}

/* ---------- التجهيز والنشر ---------- */
let ready = [], ok = new Set(), imgFor = null, aiStop = false;
const usage = u => { if (u) $('aiUse').textContent = (u.search ? '' : 'بحث الصور مقفول لحد ما تحط SERPER_API_KEY في .env · ') + `اتدوّر لـ ${u.items} صنف · ${u.searches} بحث (أول 2500 مجاناً)`; };
const aiHtml = r => !r.ai ? '' : (r.ai.cands.length ? `<div class="ai-c">${r.ai.cands.map((c, n) => `<button data-n="${n}" class="${n === r.ai.best ? 'best' : ''} ${n === r.cur ? 'cur' : ''}" title="${esc(c.title)}"><img src="${esc(c.url)}" alt=""><small>${esc(c.src)}</small></button>`).join('')}</div>` : '<small style="color:var(--muted)">مالقيناش صور للصنف ده</small>')
    + (r.ai.cands.length && r.ai.best < 0 ? '<small style="color:var(--muted)">اختار الصورة الصح بنفسك أو ارفع صورة</small>' : '');
async function suggest(r) {
    const el = () => document.querySelector(`.pp-i[data-i="${ready.indexOf(r)}"]`);
    el() && note(el(), 'بيدوّر على صور…');
    try {
        const d = await api('/cloud/api/store/ai', { id: r.id, auto: $('aiAuto').checked });
        r.ai = d.ai; usage(d.usage);
        if (d.applied) { r.image = d.applied; r.cur = d.ai.best; ok.add(r.id); }
        drawReady();
    } catch (x) { el() && note(el(), x.message, 'err'); }
}
async function loadReady() {
    try {
        const d = await api('/cloud/api/store/ready?shop=' + shop); ready = d.rows; usage(d.usage);
        ok = new Set(ready.filter(r => r.image).map(r => r.id)); drawReady(); window.sendPhotos && sendPhotos();
    } catch (x) { $('rows').innerHTML = `<div class="lc-empty">${esc(x.message)}</div>`; }
}
function drawReady() {
    $('info').textContent = `${ready.length} صنف مختار ولسه مش على الموقع`;
    $('rows').innerHTML = ready.length ? ready.map((r, i) => `<div class="pp-i ${ok.has(r.id) ? '' : 'off'}" data-i="${i}">
        <input type="checkbox" ${ok.has(r.id) ? 'checked' : ''} title="جاهز للنشر" style="width:20px;height:20px;accent-color:#119744;margin-top:4px">
        <div class="pp-img" data-img>${r.image ? `<img src="${esc(r.image)}" alt="">` : 'اضغط<br>لرفع صورة'}</div>
        <div class="pp-b"><b>${esc(r.name)}</b><small><span class="n">${money(r.price)}</span> / ${esc(r.unit)} · ${esc(r.cat || 'من غير قسم')} · <span class="n">${esc(r.barcode || '')}</span></small>
            <textarea placeholder="وصف الصنف للموقع (اختياري)" maxlength="2000">${esc(r.description || '')}</textarea>
            ${aiHtml(r)}<span class="pp-st"></span><div style="display:flex;gap:14px;align-items:center"><button class="pp-ai" data-ai>${r.ai ? 'دوّر تاني' : 'دوّر على صور'}</button><button class="pp-x" data-unpick>شيله من المختار</button></div></div></div>`).join('')
        : '<div class="lc-empty">مفيش أصناف مختارة. ارجع لصفحة الاختيار وعلّم الأصناف اللي عايزها على الموقع.</div>';
    $('fnote').textContent = `جاهز للنشر ${ok.size} من ${ready.length}`;
    $('go').disabled = !ok.size; $('go').textContent = ok.size ? `انشر ${ok.size} صنف على الموقع` : 'انشر على الموقع';
}
const card = el => { const c = el.closest('.pp-i'); return c && [c, ready[c.dataset.i]]; };
const note = (c, m, cls) => { const s = c.querySelector('.pp-st'); s.textContent = m; s.className = 'pp-st ' + (cls || ''); };
if (MODE === 'prepare') {
    const descT = {};
    $('rows').oninput = e => {
        const [c, r] = card(e.target) || []; if (!r || e.target.tagName !== 'TEXTAREA') return;
        r.description = e.target.value; note(c, 'بيتحفظ…'); clearTimeout(descT[r.id]);
        descT[r.id] = setTimeout(async () => {
            try { await api('/cloud/api/store/items', { ids: [r.id], do: 'desc', description: e.target.value }); note(c, 'اتحفظ', 'ok'); } catch (x) { note(c, x.message, 'err'); }
        }, 700);
    };
    $('rows').onclick = async e => {
        const [c, r] = card(e.target) || []; if (!r) return;
        if (e.target.type === 'checkbox') { e.target.checked ? ok.add(r.id) : ok.delete(r.id); return drawReady(); }
        if (e.target.closest('[data-img]')) {
            let b; try { b = await NSPhoto.take({ name: r.name }); } catch (x) { return note(c, x.message, 'err'); } if (!b) return;
            r.image = URL.createObjectURL(b); drawReady();
            if (await NSPhoto.queue(shop + ':' + r.id, b, { shop, id: r.id }).then(() => 1, () => 0)) return sendPhotos();
            const fd = new FormData(); fd.append('shop', shop); fd.append('id', r.id); fd.append('file', b, 'p.' + (b.type === 'image/webp' ? 'webp' : 'jpg'));
            try { r.image = (await api('/cloud/api/store/items/image', null, fd)).url; ok.add(r.id); drawReady(); } catch (x) { note(c, x.message, 'err'); } return;
        }
        const cb = e.target.closest('[data-n]');
        if (cb) { try { r.image = (await api('/cloud/api/store/ai/choose', { id: r.id, n: +cb.dataset.n })).url; r.cur = +cb.dataset.n; ok.add(r.id); drawReady(); } catch (x) { note(c, x.message, 'err'); } return; }
        if (e.target.closest('[data-ai]')) return suggest(r);
        if (e.target.closest('[data-unpick]')) {
            try { await api('/cloud/api/store/items', { ids: [r.id], do: 'unpick' }); ok.delete(r.id); ready = ready.filter(x => x !== r); drawReady(); } catch (x) { toast(x.message, 1); }
        }
    };
    /* الصور المستنية على الجهاز بتترفع واحدة واحدة، ولو النت فاصل بتفضل لحد ما يرجع أو الصفحة تتفتح تاني */
    let sending = false;
    window.sendPhotos = async () => {
        if (sending) return; sending = true;
        try { for (const q of await NSPhoto.pending()) {
            if (q.meta.shop !== shop) continue; const r = ready.find(x => x.id === q.meta.id), c = r && document.querySelector(`.pp-i[data-i="${ready.indexOf(r)}"]`);
            if (r && !r.image) { r.image = URL.createObjectURL(q.blob); drawReady(); }
            const fd = new FormData(); fd.append('shop', shop); fd.append('id', q.meta.id); fd.append('file', q.blob, 'p.' + (q.blob.type === 'image/webp' ? 'webp' : 'jpg'));
            c && note(c, 'بترفع الصورة…');
            try { const u = (await api('/cloud/api/store/items/image', null, fd)).url; await NSPhoto.done(q.k); if (r) { r.image = u; ok.add(r.id); drawReady(); } }
            catch (x) { const cc = r && document.querySelector(`.pp-i[data-i="${ready.indexOf(r)}"]`); cc && note(cc, navigator.onLine ? x.message : 'محفوظة على الجهاز وهتترفع لما النت يرجع', navigator.onLine ? 'err' : ''); if (!navigator.onLine) break; }
        } } finally { sending = false; }
    };
    addEventListener('online', sendPhotos);
    $('go').onclick = async () => {
        const ids = [...ok], noImg = ready.filter(r => ok.has(r.id) && !r.image).length;
        if (!confirm(`تنشر ${ids.length} صنف على الموقع؟` + (noImg ? `\n${noImg} منهم من غير صورة.` : ''))) return;
        try { toast((await api('/cloud/api/store/items', { ids, do: 'publish' })).message); loadReady(); } catch (x) { toast(x.message, 1); }
    };
    $('aiAuto').checked = localStorage.getItem('ns.pick.auto') === '1';
    $('aiAuto').onchange = () => localStorage.setItem('ns.pick.auto', $('aiAuto').checked ? '1' : '0');
    $('aiRun').onclick = async () => {
        const todo = ready.filter(r => !r.image); if (!todo.length) return toast('كل الأصناف ليها صور');
        if (todo.length > 5 && !confirm(`هيتعمل بحث صور لـ ${todo.length} صنف. نكمّل؟`)) return;
        aiStop = false; $('aiStop').hidden = false; $('aiRun').disabled = true;
        for (const [k, r] of todo.entries()) { if (aiStop) break; $('aiRun').textContent = `بيدوّر ${k + 1} من ${todo.length}…`; await suggest(r); }
        $('aiStop').hidden = true; $('aiRun').disabled = false; $('aiRun').textContent = 'دوّر على صور للي من غير صورة';
    };
    $('aiStop').onclick = () => { aiStop = true; $('aiStop').hidden = true; };
    loadReady();
}
</script>
</body></html>
