<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ربط العملاء والموردين | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { min-height: 100vh; margin: 0; }
        body.ns-erp [hidden] { display: none !important; }
        .n { font-family: Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .pl-wrap { padding: 0 12px 16px; display: grid; gap: 12px; }
        .pl-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; }
        .pl-card h2 { font-size: 15px; font-weight: 800; color: #17283d; margin: 0 0 10px; display: flex; align-items: center; gap: 8px; }
        .pl-card h2 small { font-weight: 700; color: #64748b; font-size: 12px; }
        .pl-pick { display: grid; grid-template-columns: minmax(0, 1fr) 120px minmax(0, 1fr); gap: 12px; align-items: start; }
        .pl-row { min-width: 0; } body { overflow-x: hidden; }
        .pl-col input { width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px; font-weight: 700; }
        .pl-col input:focus { outline: none; border-color: #119744; box-shadow: 0 0 0 3px rgba(17,151,68,.12); }
        .pl-list { margin-top: 6px; border: 1px solid #e2e8f0; border-radius: 6px; max-height: 300px; overflow: auto; }
        .pl-row { display: grid; grid-template-columns: 56px 1fr 120px 110px; gap: 8px; align-items: center; padding: 7px 10px; border-bottom: 1px solid #f1f5f9; cursor: pointer; font-weight: 700; font-size: 13.5px; }
        .pl-row:hover { background: #f8fafc; } .pl-row.on { background: #dcfce7; outline: 1.5px solid #119744; }
        .pl-row > span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pl-mid { display: flex; flex-direction: column; align-items: center; gap: 8px; padding-top: 30px; text-align: center; font-weight: 700; font-size: 12.5px; color: #475569; }
        .pl-mid .btn-link-go { width: 100%; height: 40px; border: 0; border-radius: 8px; background: #119744; color: #fff; font-weight: 800; }
        .pl-mid .btn-link-go:disabled { background: #cbd5e1; }
        .d { color: #b91c1c; } .c { color: #0d7a36; } .z { color: #94a3b8; }
        .hint { display: inline-block; margin-inline-start: 5px; padding: 0 5px; border-radius: 4px; font: 700 10.5px Cairo, sans-serif; }
        .d .hint { background: #fee2e2; } .c .hint { background: #dcfce7; }
        .pl-t { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .pl-t th { background: #e9edf2; color: #475569; font-weight: 800; padding: 7px 8px; text-align: start; }
        .pl-t td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; font-weight: 700; vertical-align: middle; }
        .pl-t td small { display: block; color: #64748b; font-weight: 600; }
        .pl-btn { border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 3px 10px; font-weight: 800; font-size: 12.5px; }
        .pl-btn.g { background: #119744; border-color: #119744; color: #fff; } .pl-btn.r { color: #b91c1c; }
        .pl-empty { padding: 14px; text-align: center; color: #64748b; font-weight: 700; }
        .pl-off { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 8px; padding: 10px 12px; font-weight: 800; }
        @media (max-width: 900px) { .pl-pick { grid-template-columns: 1fr; } .pl-mid { padding-top: 0; } }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
<div class="ns-header">
    <h1><i class="fas fa-link"></i> ربط العملاء والموردين (حساب واحد)</h1>
    <div class="ms-auto d-flex gap-2"><button class="ns-action-btn" id="btnExit"><i class="fas fa-sign-out-alt"></i> خروج (Esc)</button></div>
</div>
<div class="pl-wrap">
    <div class="pl-off" id="off" hidden><i class="fas fa-triangle-exclamation"></i> الميزة مقفولة: فعّلها من الإعدادات ← إعدادات عامة ← إعدادات التجار والجملة ← "حساب موحّد للعميل والمورد".</div>

    <div class="pl-card" id="sugCard" hidden>
        <h2><i class="fas fa-wand-magic-sparkles"></i> غالباً نفس الشخص <small>عميل ومورد بنفس رقم التليفون</small></h2>
        <table class="pl-t"><thead><tr><th>العميل</th><th>المورد</th><th>التليفون</th><th></th></tr></thead><tbody id="sug"></tbody></table>
    </div>

    <div class="pl-card">
        <h2><i class="fas fa-hand-pointer"></i> اختار بنفسك <small>اختار العميل من اليمين والمورد من الشمال واضغط "اربط"</small></h2>
        <div class="pl-pick">
            <div class="pl-col"><input type="search" id="qc" placeholder="ابحث في العملاء: الاسم أو الكود أو التليفون" autocomplete="off"><div class="pl-list" id="lc"><div class="pl-empty">اكتب عشان تدوّر</div></div></div>
            <div class="pl-mid"><i class="fas fa-right-left fa-2x" style="color:#119744"></i><span id="pickInfo">اختار عميل ومورد</span><button class="btn-link-go" id="btnLink" disabled><i class="fas fa-link"></i> اربط</button></div>
            <div class="pl-col"><input type="search" id="qs" placeholder="ابحث في الموردين: الاسم أو الكود أو التليفون" autocomplete="off"><div class="pl-list" id="ls"><div class="pl-empty">اكتب عشان تدوّر</div></div></div>
        </div>
    </div>

    <div class="pl-card">
        <h2><i class="fas fa-users-line"></i> المربوطين <small id="lnCount"></small></h2>
        <table class="pl-t"><thead><tr><th>العميل</th><th>رصيده كعميل</th><th>المورد</th><th>رصيده كمورد</th><th>الصافي</th><th></th></tr></thead><tbody id="links"></tbody></table>
    </div>
</div>
<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => (Math.round(Math.abs(Number(v) || 0) * 100) / 100).toFixed(2);
    // من ناحية التاجر: أخضر = ليك فلوس عنده، أحمر = عليك فلوس له
    const amt = (v, mine) => `<span class="${mine ? 'd' : 'c'}">${money(v)}<small class="hint">${mine ? 'عليك' : 'لك'}</small></span>`;
    const cBal = b => Math.abs(b) < 0.005 ? '<span class="z">—</span>' : amt(b, b < 0);
    const sBal = b => Math.abs(b) < 0.005 ? '<span class="z">—</span>' : amt(b, b > 0);
    const net = n => Math.abs(n) < 0.005 ? '<span class="z">خالص</span>' : `<b>${amt(n, n < 0)}</b>`;
    const api = async (url, opt = {}) => {
        const r = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf } });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(d.message || 'حصلت مشكلة');
        return d;
    };
    let pickC = null, pickS = null, found = { customers: [], suppliers: [] };

    function drawLinks(d) {
        $('off').hidden = d.enabled;
        $('lnCount').textContent = d.links.length ? `(${d.links.length})` : '';
        $('links').innerHTML = d.links.length ? d.links.map(l => `<tr>
            <td>#<span class="n">${esc(l.customer?.code)}</span> ${esc(l.customer?.name)}<small class="n">${esc(l.customer?.phone || '')}</small></td><td class="n">${cBal(l.customer?.balance)}</td>
            <td>#<span class="n">${esc(l.supplier?.code)}</span> ${esc(l.supplier?.name)}<small class="n">${esc(l.supplier?.phone || '')}</small></td><td class="n">${sBal(l.supplier?.balance)}</td>
            <td class="n">${net(l.net)}</td>
            <td style="white-space:nowrap"><a class="pl-btn" href="/customers/party-statement?customer=${l.customer?.id}">كشف حساب</a>
                ${l.can_settle ? `<button class="pl-btn g" data-settle="${l.id}" data-amt="${l.settle}">مقاصة ${money(l.settle)}</button>` : ''}
                <button class="pl-btn r" data-unlink="${l.id}">فك الربط</button></td></tr>`).join('') : '<tr><td colspan="6" class="pl-empty">لسه مفيش حد مربوط</td></tr>';
    }
    function drawSug(list) {
        $('sugCard').hidden = !list.length;
        $('sug').innerHTML = list.map((s, i) => `<tr><td>#<span class="n">${esc(s.customer.code)}</span> ${esc(s.customer.name)}</td><td>#<span class="n">${esc(s.supplier.code)}</span> ${esc(s.supplier.name)}</td>
            <td class="n">${esc(s.customer.phone)}</td><td><button class="pl-btn g" data-sug="${i}"><i class="fas fa-link"></i> اربط</button></td></tr>`).join('');
        drawSug.list = list;
    }
    async function load(suggest = true) {
        try { const d = await api('/api/customers/party-links' + (suggest ? '?suggest=1' : '')); drawLinks(d); if (suggest) drawSug(d.suggestions || []); }
        catch (e) { Swal.fire('حصلت مشكلة', e.message, 'error'); }
    }
    function drawPick() {
        const row = (x, kind, on) => `<div class="pl-row ${on ? 'on' : ''}" data-${kind}="${x.id}"><span class="n">#${esc(x.code)}</span><span title="${esc(x.name)}">${esc(x.name)}</span><span class="n">${esc(x.phone || '—')}</span><span class="n">${kind === 'c' ? cBal(x.balance) : sBal(x.balance)}</span></div>`;
        if (found.customers.length || $('qc').value.trim()) $('lc').innerHTML = found.customers.map(x => row(x, 'c', pickC && pickC.id === x.id)).join('') || '<div class="pl-empty">مفيش عميل بالاسم ده (أو مربوط خلاص)</div>';
        if (found.suppliers.length || $('qs').value.trim()) $('ls').innerHTML = found.suppliers.map(x => row(x, 's', pickS && pickS.id === x.id)).join('') || '<div class="pl-empty">مفيش مورد بالاسم ده (أو مربوط خلاص)</div>';
        $('btnLink').disabled = !(pickC && pickS);
        $('pickInfo').innerHTML = pickC && pickS ? `${esc(pickC.name)} ⟷ ${esc(pickS.name)}<br>الصافي بعد الربط: ${net(pickC.balance - pickS.balance)}` : 'اختار عميل ومورد';
    }
    let t = {};
    const search = (k, input) => { clearTimeout(t[k]); t[k] = setTimeout(async () => {
        const q = input.value.trim(); if (!q) { found[k === 'qc' ? 'customers' : 'suppliers'] = []; return drawPick(); }
        try { const d = await api(`/api/customers/party-links?${k}=${encodeURIComponent(q)}`); found[k === 'qc' ? 'customers' : 'suppliers'] = d[k === 'qc' ? 'customers' : 'suppliers'] || []; drawPick(); } catch (e) {}
    }, 200); };
    $('qc').addEventListener('input', () => search('qc', $('qc')));
    $('qs').addEventListener('input', () => search('qs', $('qs')));
    $('lc').addEventListener('click', e => { const r = e.target.closest('[data-c]'); if (r) { pickC = found.customers.find(x => x.id == r.dataset.c); drawPick(); } });
    $('ls').addEventListener('click', e => { const r = e.target.closest('[data-s]'); if (r) { pickS = found.suppliers.find(x => x.id == r.dataset.s); drawPick(); } });

    async function doLink(c, s) {
        const ok = await Swal.fire({ title: 'ربط العميل بالمورد؟', html: `<b>${esc(c.name)}</b> (عميل #${esc(c.code)}) ⟷ <b>${esc(s.name)}</b> (مورد #${esc(s.code)})<br><small class="text-muted">الحسابين بيفضلوا زي ما هم، والرصيد اللي بيظهر بقى الصافي.</small>`,
            showCancelButton: true, confirmButtonText: 'اربط', cancelButtonText: 'رجوع', confirmButtonColor: '#119744' });
        if (!ok.isConfirmed) return;
        try { await api('/api/customers/party-links', { method: 'POST', body: JSON.stringify({ customer_id: c.id, supplier_id: s.id }) }); Swal.fire({ icon: 'success', title: 'اتربطوا', timer: 1200, showConfirmButton: false });
            pickC = pickS = null; found = { customers: [], suppliers: [] }; $('qc').value = $('qs').value = ''; $('lc').innerHTML = $('ls').innerHTML = '<div class="pl-empty">اكتب عشان تدوّر</div>'; drawPick(); load(); }
        catch (e) { Swal.fire('ما اتربطوش', e.message, 'error'); }
    }
    $('btnLink').onclick = () => pickC && pickS && doLink(pickC, pickS);
    $('sug').addEventListener('click', e => { const b = e.target.closest('[data-sug]'); if (b) { const s = drawSug.list[+b.dataset.sug]; doLink(s.customer, s.supplier); } });
    $('links').addEventListener('click', async e => {
        const u = e.target.closest('[data-unlink]'), st = e.target.closest('[data-settle]');
        if (u) {
            const ok = await Swal.fire({ title: 'فك الربط؟', text: 'الحسابين يرجعوا منفصلين زي الأول (ولا فاتورة ولا سند بيتمسح).', icon: 'warning', showCancelButton: true, confirmButtonText: 'فك الربط', cancelButtonText: 'رجوع', confirmButtonColor: '#dc2626' });
            if (ok.isConfirmed) try { await api(`/api/customers/party-links/${u.dataset.unlink}`, { method: 'DELETE' }); load(); } catch (err) { Swal.fire('ما اتفكش', err.message, 'error'); }
        }
        if (st) {
            const ok = await Swal.fire({ title: 'مقاصة؟', html: `هيتسجل سند مقاصة بـ <b class="n">${money(st.dataset.amt)}</b> يخصم من اللي عليه كعميل ومن اللي ليه كمورد بنفس المبلغ (برّه الدرج).`, showCancelButton: true, confirmButtonText: 'سجّل المقاصة', cancelButtonText: 'رجوع', confirmButtonColor: '#119744' });
            if (ok.isConfirmed) try { await api(`/api/customers/party-links/${st.dataset.settle}/settle`, { method: 'POST', body: '{}' }); Swal.fire({ icon: 'success', title: 'اتسجلت المقاصة', timer: 1300, showConfirmButton: false }); load(false); } catch (err) { Swal.fire('ما اتسجلتش', err.message, 'error'); }
        }
    });
    $('btnExit').onclick = () => (window.NextStoreNav ? NextStoreNav.requestClose() : history.back());
    load();
})();
</script>
<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
</body>
</html>
