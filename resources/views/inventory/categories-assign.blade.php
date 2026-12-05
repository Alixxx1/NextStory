<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>توزيع الأصناف على التصنيفات - NextStore</title>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <link rel="stylesheet" href="/css/nextstore-inventory.css">
    <style>
        html, body { height: 100%; margin: 0; }
        body { display: flex; flex-direction: column; overflow: hidden; }
        .ca-head { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #d5dde6; border-radius: 10px; margin: 10px 12px 8px; padding: 8px 14px; flex-wrap: wrap; }
        .ca-head h1 { font-size: 17px; font-weight: 800; color: #17283d; margin: 0; white-space: nowrap; }
        .ca-head .sp { flex: 1; }
        .ca-in { height: 36px; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0 10px; font-weight: 700; font-size: 13px; background: #fff; font-family: inherit; }
        .ca-in:focus { outline: none; border-color: #119744; box-shadow: 0 0 0 3px rgba(17,151,68,.12); }
        #caSearch { width: 300px; }
        .ca-btn { height: 36px; padding: 0 14px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; border-radius: 7px; font-weight: 800; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; font-family: inherit; white-space: nowrap; }
        .ca-btn:hover { background: #f8fafc; border-color: #94a3b8; }
        .ca-btn.ok { background: #119744; border-color: #119744; color: #fff; }
        .ca-btn.ok:hover { background: #0d7a36; }
        .ca-btn:disabled { opacity: .45; cursor: not-allowed; }
        .ca-btn kbd { font-size: 11px; padding: 0 4px; }
        .ca-main { flex: 1; min-height: 0; display: grid; grid-template-columns: 230px 1fr; gap: 8px; margin: 0 12px; }
        .ca-cats, .ca-list { background: #fff; border: 1px solid #d5dde6; border-radius: 10px; overflow: auto; min-height: 0; }
        .ca-cats button { display: flex; width: 100%; justify-content: space-between; align-items: center; gap: 6px; border: 0; border-bottom: 1px solid #eef2f5; background: none; padding: 8px 12px; font: 700 13px Cairo, sans-serif; color: #334155; cursor: pointer; text-align: right; }
        .ca-cats button:hover { background: #f8fafc; }
        .ca-cats button.on { background: #f0faf4; color: #0d7a36; box-shadow: inset -3px 0 0 #119744; }
        .ca-cats b { font: 700 12px Arial, sans-serif; color: #64748b; background: #f1f5f9; border-radius: 999px; padding: 1px 8px; }
        .ca-t { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .ca-t th { background: #e9edf2; color: #334155; font-weight: 800; padding: 8px 10px; position: sticky; top: 0; z-index: 2; text-align: right; border-bottom: 1px solid #cbd5e1; white-space: nowrap; }
        .ca-t td { padding: 4px 10px; border-bottom: 1px solid #eef2f5; white-space: nowrap; }
        .ca-t .n { font-family: Arial, sans-serif; font-weight: 700; text-align: center; }
        .ca-t tr:hover td { background: #f8fafc; }
        .ca-t tr.sel td { background: #ecfdf3; }
        .ca-t tr.cur td { box-shadow: inset 0 1px 0 #86d6a5, inset 0 -1px 0 #86d6a5; }
        .ca-t tr.saved td { transition: background .6s; background: #dcfce7; }
        .ca-t input[type=checkbox] { width: 16px; height: 16px; accent-color: #119744; cursor: pointer; vertical-align: middle; }
        .ca-t select { height: 30px; min-width: 170px; border: 1px solid #e2e8f0; border-radius: 6px; font: 700 13px Cairo, sans-serif; background: #fff; padding: 0 6px; }
        .ca-t select:hover, .ca-t select:focus { border-color: #94a3b8; outline: none; }
        .ca-foot { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #d5dde6; border-radius: 10px; margin: 8px 12px 10px; padding: 8px 14px; flex-wrap: wrap; }
        .ca-foot .cnt { font-weight: 800; color: #17283d; }
        .ca-foot .cnt b { font-family: Arial, sans-serif; }
        .ca-foot .hint { color: #64748b; font-size: 12px; font-weight: 600; margin-inline-start: auto; }
        @media (max-width: 800px) { .ca-main { grid-template-columns: 1fr; } .ca-cats { max-height: 140px; } #caSearch { width: 100%; } }
    </style>
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp inv-page">
    <header class="ca-head">
        <h1>توزيع الأصناف على التصنيفات</h1>
        <input type="search" id="caSearch" class="ca-in" placeholder="بحث بالاسم أو الباركود (F3)" autocomplete="off">
        <span class="sp"></span>
        <a href="/inventory/categories" class="ca-btn"><i class="fa-solid fa-folder-tree"></i> قائمة التصنيفات</a>
        <button type="button" class="ca-btn btn-exit" id="btnExitAssign"><i class="fa-solid fa-xmark"></i> خروج (Esc)</button>
    </header>

    <div class="ca-main">
        <nav class="ca-cats" id="caCats"></nav>
        <div class="ca-list" id="caList">
            <table class="ca-t">
                <thead><tr><th style="width:36px"><input type="checkbox" id="caAll" title="تحديد الكل (Ctrl+A)"></th><th class="n">#</th><th>الباركود</th><th>اسم الصنف</th><th>التصنيف</th><th class="n">الكمية</th><th class="n">السعر</th></tr></thead>
                <tbody id="caRows"></tbody>
            </table>
        </div>
    </div>

    <footer class="ca-foot">
        <span class="cnt">المحدد: <b id="caSelCount">0</b></span>
        <span>انقلهم لـ</span>
        <select id="caTarget" class="ca-in" style="min-width:200px"></select>
        <button type="button" class="ca-btn" id="caNewCat" title="تصنيف جديد"><i class="fa-solid fa-plus"></i></button>
        <button type="button" class="ca-btn ok" id="caApply" disabled><i class="fa-solid fa-check"></i> نقل المحدد <kbd>F10</kbd></button>
        <button type="button" class="ca-btn" id="caClear">إلغاء التحديد</button>
        <span class="hint">Space تحديد · Shift+ضغطة مدى · Ctrl+A الكل الظاهر · تغيير التصنيف من السطر بيتحفظ على طول</span>
    </footer>

<script src="/js/nextstore-search.js"></script>
<script>
(() => {
    const ITEMS = @json($items).map(a => ({ id: a[0], barcode: a[1], name: a[2], cat: a[3], qty: a[4], price: a[5], unit: a[6] }));
    let CATS = @json($categories);
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const fmt = n => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 3 });
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const sel = new Set();
    let catFilter = 'all', list = [], shown = 0, cur = -1, anchor = -1;

    const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
        .then(async r => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || 'حصل خطأ'); return j; });
    const catOpts = v => CATS.map(c => `<option value="${c.id}"${+c.id === +v ? ' selected' : ''}>${esc(c.name)}</option>`).join('');

    function drawCats() {
        const cnt = {}; ITEMS.forEach(i => cnt[i.cat] = (cnt[i.cat] || 0) + 1);
        const none = ITEMS.filter(i => !CATS.some(c => +c.id === i.cat)).length;
        $('caCats').innerHTML = [['all', 'كل الأصناف', ITEMS.length], ...CATS.map(c => [String(c.id), c.name, cnt[c.id] || 0]), ...(none ? [['none', 'بدون تصنيف', none]] : [])]
            .map(([k, t, n]) => `<button type="button" data-c="${k}" class="${catFilter === k ? 'on' : ''}"><span>${esc(t)}</span><b>${n}</b></button>`).join('');
        const t = $('caTarget').value; $('caTarget').innerHTML = catOpts(t || (CATS[0] && CATS[0].id));
    }

    function filter() {
        const q = $('caSearch').value.trim();
        let rows = ITEMS.filter(i => catFilter === 'all' || (catFilter === 'none' ? !CATS.some(c => +c.id === i.cat) : i.cat === +catFilter));
        if (q) {
            const words = q.toLowerCase().split(/\s+/);
            rows = rows.filter(i => words.every(w => (i.name + ' ' + i.barcode).toLowerCase().includes(w)));
            if (window.NSSearch) rows = NSSearch.sort(rows, q, i => ({ code: i.barcode, name: i.name, phones: [i.barcode] }));
        }
        list = rows; shown = 0; cur = list.length ? 0 : -1; anchor = -1;
        $('caRows').innerHTML = ''; more(); counts();
    }
    const rowHtml = (i, k) => `<tr data-k="${k}" class="${sel.has(i.id) ? 'sel' : ''}${k === cur ? ' cur' : ''}"><td><input type="checkbox" ${sel.has(i.id) ? 'checked' : ''}></td><td class="n">${k + 1}</td><td class="n">${esc(i.barcode)}</td><td>${esc(i.name)}</td><td><select>${catOpts(i.cat)}</select></td><td class="n">${fmt(i.qty)} <small>${esc(i.unit || '')}</small></td><td class="n">${fmt(i.price)}</td></tr>`;
    function more() {
        const end = Math.min(list.length, shown + 150);
        $('caRows').insertAdjacentHTML('beforeend', list.slice(shown, end).map((i, j) => rowHtml(i, shown + j)).join('') || (shown ? '' : '<tr><td colspan="7" style="text-align:center;padding:40px;color:#64748b;font-weight:700">مفيش أصناف</td></tr>'));
        shown = end;
    }
    function counts() {
        $('caSelCount').textContent = sel.size;
        $('caApply').disabled = !sel.size;
        $('caAll').checked = list.length > 0 && list.every(i => sel.has(i.id));
    }
    const tr = k => $('caRows').querySelector(`tr[data-k="${k}"]`);
    function paint(k) { const r = tr(k); if (!r) return; r.classList.toggle('sel', sel.has(list[k].id)); r.querySelector('input').checked = sel.has(list[k].id); }
    function toggle(k, on, range) {
        const ks = range && anchor >= 0 ? Array.from({ length: Math.abs(k - anchor) + 1 }, (_, j) => Math.min(k, anchor) + j) : [k];
        const val = on ?? !sel.has(list[k].id);
        ks.forEach(x => { val ? sel.add(list[x].id) : sel.delete(list[x].id); paint(x); });
        anchor = k; counts();
    }
    function setCur(k) {
        if (k < 0 || k >= list.length) return;
        while (k >= shown) more();
        tr(cur) && tr(cur).classList.remove('cur');
        cur = k; tr(k).classList.add('cur'); tr(k).scrollIntoView({ block: 'nearest' });
    }

    async function move(ids, catId) {
        await post('/api/inventory/items/set-category', { ids, categoryId: +catId });
        ITEMS.forEach(i => { if (ids.includes(i.id)) i.cat = +catId; });
    }

    $('caCats').onclick = e => { const b = e.target.closest('[data-c]'); if (b) { catFilter = b.dataset.c; drawCats(); filter(); } };
    $('caSearch').oninput = filter;
    $('caList').onscroll = e => { const t = e.target; if (t.scrollTop + t.clientHeight > t.scrollHeight - 200 && shown < list.length) more(); };
    $('caRows').addEventListener('click', e => {
        const r = e.target.closest('tr[data-k]'); if (!r || e.target.tagName === 'SELECT') return;
        const k = +r.dataset.k; setCur(k);
        if (e.target.type === 'checkbox' || e.shiftKey || e.ctrlKey) { if (e.target.type === 'checkbox') e.preventDefault(); toggle(k, null, e.shiftKey); }
    });
    $('caRows').addEventListener('change', async e => {
        if (e.target.tagName !== 'SELECT') return;
        const r = e.target.closest('tr'), it = list[+r.dataset.k];
        try { await move([it.id], e.target.value); r.classList.add('saved'); setTimeout(() => r.classList.remove('saved'), 900); drawCats(); }
        catch (err) { e.target.value = it.cat; Swal.fire('ما اتحفظش', err.message, 'error'); }
    });
    $('caAll').onchange = e => { list.forEach(i => e.target.checked ? sel.add(i.id) : sel.delete(i.id)); $('caRows').querySelectorAll('tr[data-k]').forEach(r => paint(+r.dataset.k)); counts(); };
    $('caClear').onclick = () => { sel.clear(); $('caRows').querySelectorAll('tr[data-k]').forEach(r => paint(+r.dataset.k)); counts(); };
    $('caApply').onclick = async () => {
        if (!sel.size) return;
        const cat = CATS.find(c => +c.id === +$('caTarget').value), ids = [...sel];
        try {
            await move(ids, cat.id);
            sel.clear(); drawCats(); filter();
            Swal.fire({ icon: 'success', title: `اتنقل ${ids.length} صنف لـ "${cat.name}"`, timer: 1400, showConfirmButton: false });
        } catch (err) { Swal.fire('ما اتحفظش', err.message, 'error'); }
    };
    $('caNewCat').onclick = async () => {
        const { value: name } = await Swal.fire({ title: 'تصنيف جديد', input: 'text', inputPlaceholder: 'اسم التصنيف', showCancelButton: true, confirmButtonText: 'إضافة', cancelButtonText: 'رجوع', confirmButtonColor: '#119744' });
        if (!name || !name.trim()) return;
        const code = String(Math.max(0, ...CATS.map(c => parseInt(c.code, 10) || 0)) + 1).padStart(3, '0');
        try {
            const j = await post('/api/inventory/categories/save', { code, name: name.trim(), parentId: null });
            CATS.push({ id: +j.categoryId, name: name.trim(), code });
            drawCats(); $('caTarget').value = j.categoryId;
        } catch (err) { Swal.fire('ما اتضافش', err.message, 'error'); }
    };
    document.addEventListener('keydown', e => {
        if (Swal.isVisible()) return;
        const inSearch = e.target === $('caSearch'), typing = /INPUT|SELECT|TEXTAREA/.test(e.target.tagName) && !inSearch && e.target.type !== 'checkbox';
        if (e.key === 'F3') { e.preventDefault(); $('caSearch').focus(); $('caSearch').select(); }
        else if (e.key === 'F10') { e.preventDefault(); $('caApply').click(); }
        else if (typing) return;
        else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); setCur(cur + (e.key === 'ArrowDown' ? 1 : -1)); if (e.shiftKey && cur >= 0) toggle(cur, true); }
        else if ((e.key === ' ' || e.key === 'Enter') && !inSearch && cur >= 0) { e.preventDefault(); toggle(cur, null, e.shiftKey); }
        else if (e.ctrlKey && e.key.toLowerCase() === 'a' && !inSearch) { e.preventDefault(); $('caAll').checked = true; $('caAll').onchange({ target: $('caAll') }); }
    });

    drawCats(); filter(); $('caSearch').focus();
})();
</script>
<script src="/js/nextstore-nav.js"></script>
</body>
</html>
