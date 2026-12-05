<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>المصروفات | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { height: 100vh; margin: 0; display: flex; flex-direction: column; overflow: hidden; }
        body.ns-erp [hidden] { display: none !important; }
        .n { font-family: Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .ns-header { flex-wrap: wrap; row-gap: 8px; }
        .ex-day { display: flex; align-items: center; gap: 6px; }
        .ex-day .ns-control { width: 138px; text-align: center; }
        .ex-day .ns-action-btn { width: 38px; padding: 0 !important; }
        .ex-form { margin: 0 12px 8px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; }
        .ex-form.editing { border-color: #d97706; background: #fffbeb; }
        .ex-grid { display: grid; grid-template-columns: 140px 160px repeat(3, minmax(130px, 1fr)) minmax(170px, 1.5fr) 140px auto; gap: 8px; align-items: end; }
        .ex-grid label { display: block; font-size: 12.5px; font-weight: 800; color: #475569; margin-bottom: 3px; }
        .ex-grid .ns-control { width: 100%; }
        .ex-pick { display: flex; gap: 4px; } .ex-pick select { flex: 1; min-width: 0; }
        .ex-pick button { width: 32px; flex: none; border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; color: #475569; }
        #fAmount { font-weight: 600; font-size: 17px; text-align: left; border-color: #119744; }
        .ex-grid label { font-weight: 500 !important; }
        .ex-btns { display: flex; gap: 6px; } .ex-btns .ns-action-btn { white-space: nowrap; }
        .ex-filters { display: flex; gap: 8px; margin: 0 12px 8px; } .ex-filters .ns-control { width: 190px; } .ex-filters #q { flex: 1; width: auto; }
        .table-container { flex: 1; min-height: 0; overflow: auto; margin: 0 12px; }
        .ns-items-table { width: 100%; }
        .ns-items-table td { white-space: nowrap; }
        .ns-items-table td.note { white-space: normal; min-width: 160px; color: #475569; }
        .ns-items-table .n { text-align: left; padding-inline: 14px !important; }
        .ns-items-table tr.sel > td { background: #e8f5ee !important; }
        .ns-items-table .empty td { text-align: center; color: #64748b; padding: 40px !important; }
        .ns-items-table .act button { border: 1px solid #cbd5e1; background: #fff; border-radius: 5px; width: 28px; height: 26px; color: #475569; }
        .ns-items-table .act button.del { color: #b91c1c; border-color: #fecaca; }
        .ns-items-table .act button:disabled { opacity: .35; }
        .tag { display: inline-block; padding: 1px 8px; border-radius: 5px; font-size: 12px; font-weight: 800; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; }
        .tag.drawer { background: #fff7ed; border-color: #fed7aa; color: #9a3412; }
        .ex-sums { margin: 8px 12px 10px; padding: 8px 10px; display: flex; flex-direction: column; gap: 6px; }
        .ex-sums .row1 { display: flex; gap: 8px; flex-wrap: wrap; }
        .ex-sums .row1 div { flex: 1; min-width: 130px; display: flex; flex-direction: column; gap: 2px; }
        .ex-sums small { font-weight: 700; color: #64748b; font-size: 12px; }
        .ex-sums b { font-family: Arial, sans-serif; font-size: 17px; font-weight: 800; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 7px; padding: 3px 10px; text-align: left; background: #fff; }
        .ex-sums .row1 div:first-child b { background: #17283d; color: #fff; border-color: #17283d; text-align: center; }
        .ex-sums .row2 { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; font-size: 12.5px; }
        .ex-sums .row2 span { border: 1px solid #e2e8f0; border-radius: 5px; padding: 1px 8px; background: #fff; font-weight: 700; color: #334155; }
        .ex-sums .row2 span i { font-style: normal; font-family: Arial, sans-serif; font-weight: 800; margin-inline-start: 6px; }
        #treeModal { position: fixed; inset: 0; background: rgba(15, 23, 42, .45); display: none; align-items: center; justify-content: center; z-index: 60; }
        #treeModal.open { display: flex; }
        #treeModal .box { width: min(460px, 94vw); background: #fff; border-radius: 10px; border: 1px solid #cbd5e1; overflow: hidden; }
        #treeModal .vh { background: #17283d; color: #fff; padding: 9px 14px; font-weight: 800; display: flex; }
        #treeModal .vh button { margin-inline-start: auto; background: none; border: 0; color: #fff; }
        #treeModal .vb { padding: 12px 14px; }
        #treeList { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; max-height: 240px; overflow: auto; }
        #treeList span { border: 1px solid #cbd5e1; border-radius: 5px; padding: 2px 4px 2px 8px; font-weight: 700; font-size: 13px; background: #f8fafc; }
        #treeList button { border: 0; background: none; color: #b91c1c; font-weight: 800; }
        @media (max-width: 1250px) { .ex-grid { grid-template-columns: repeat(4, 1fr); } }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">

<div class="ns-header">
    <h1><i class="fas fa-receipt"></i> المصروفات</h1>
    <div class="ex-day">
        <button class="ns-action-btn" id="prevDay" title="اليوم السابق"><i class="fas fa-chevron-right"></i></button>
        <input type="date" class="ns-control" id="from"> <span class="fw-bold text-muted">إلى</span> <input type="date" class="ns-control" id="to">
        <button class="ns-action-btn" id="nextDay" title="اليوم التالي"><i class="fas fa-chevron-left"></i></button>
        <button class="ns-action-btn" id="today" style="width:auto">النهارده</button>
        <select class="ns-control" id="shiftSel" title="عرض مصروفات وردية (من فتحها لقفلها حتى لو عدّت 12 بالليل)" style="min-width:170px"><option value="">بالتاريخ</option><option value="open">الوردية المفتوحة</option></select>
    </div>
    <div class="ms-auto d-flex gap-2">
        <button class="ns-action-btn" id="btnPrint"><i class="fas fa-print"></i> طباعة</button>
        <button class="ns-action-btn" id="btnExit"><i class="fas fa-sign-out-alt"></i> خروج (Esc)</button>
    </div>
</div>

<form class="ex-form" id="exForm" autocomplete="off" novalidate>
    <div class="ex-grid">
        <div><label>التاريخ</label><input type="date" class="ns-control" id="fDate"></div>
        <div><label>من</label><select class="ns-control" id="fSource">@foreach (['الدرج' => 'درج الكاشير', 'الخزينة الرئيسية' => 'الخزينة الرئيسية', 'حساب بنكي / محفظة' => 'حساب بنكي / محفظة'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
        @foreach (['acc' => 'الحساب', 'dep' => 'القسم', 'item' => 'البند'] as $k => $l)
            <div><label>{{ $l }}</label><div class="ex-pick"><select class="ns-control" id="f_{{ $k }}"></select><button type="button" data-tree="{{ $k }}" title="إضافة / حذف {{ $l }}"><i class="fas fa-pen"></i></button></div></div>
        @endforeach
        <div class="ex-note"><label>البيان</label><input class="ns-control" id="fNote" maxlength="500" placeholder="تفاصيل (اختياري)"></div>
        <div class="ex-amt"><label>المبلغ</label><input class="ns-control" id="fAmount" inputmode="decimal" placeholder="0.00"></div>
        <div class="ex-btns">
            <button type="submit" class="ns-action-btn primary-green" id="btnSave"><i class="fas fa-check"></i> <span>حفظ (F10)</span></button>
            <button type="button" class="ns-action-btn" id="btnCancel" hidden>إلغاء التعديل</button>
        </div>
    </div>
</form>

<div class="ex-filters">
    <input class="ns-control" id="q" placeholder="بحث: البند، القسم، البيان، المستخدم... (F3)">
    <select class="ns-control" id="fltAcc"><option value="">كل الحسابات</option></select>
    <select class="ns-control" id="fltSrc"><option value="">كل المصادر</option></select>
</div>

<div class="table-container">
    <table class="ns-items-table">
        <thead><tr><th>#</th><th>التاريخ</th><th>الحساب</th><th>القسم</th><th>البند</th><th>البيان</th><th>من</th><th>المستخدم</th><th>الوقت</th><th class="n">المبلغ</th><th></th></tr></thead>
        <tbody id="rows"></tbody>
    </table>
</div>

<div class="ex-sums bottom-summary-bar"><div class="row1" id="sums"></div><div class="row2" id="byItem"></div></div>

<div id="treeModal" class="ns-modal-backdrop"><form class="box" id="treeForm">
    <div class="vh"><span id="treeTitle"></span><button type="button" data-close><i class="fas fa-times"></i></button></div>
    <div class="vb">
        <div class="d-flex gap-2"><input class="ns-control flex-grow-1" id="treeName" maxlength="70" placeholder="اسم جديد"><button class="ns-action-btn primary-green">إضافة</button></div>
        <div id="treeList"></div>
    </div>
</form></div>

<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/js/nextstore-search.js"></script>
<script src="/js/nextstore-datepicker.js"></script>
@include('partials.page-print', ['page' => 'expenses_report'])
<script>
(() => {
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => (+v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const digits = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace('٫', '.');
    const norm = v => digits(v).replace(/[ً-ٰٟـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').toLowerCase().trim();
    const iso = d => d.toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' });
    const shift = (s, n) => { const d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const api = async (url, opt = {}) => {
        const r = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf } });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(d.message || 'حصلت مشكلة');
        return d;
    };
    const toast = t => Swal.fire({ icon: 'success', title: t, timer: 1000, showConfirmButton: false });
    let tree = @json($initialTree ?? []), all = [], shown = [], sel = null, editId = null, treeLevel = null;

    // ===== الحساب / القسم / البند =====
    const acc = () => tree.find(a => a.name === $('f_acc').value);
    const dep = () => (acc()?.departments || []).find(d => d.name === $('f_dep').value);
    const fill = (el, names, keep) => { el.innerHTML = names.map(n => `<option>${esc(n)}</option>`).join(''); if (names.includes(keep)) el.value = keep; };
    const fillAcc = k => { fill($('f_acc'), tree.map(a => a.name), k); fillDep(); };
    const fillDep = k => { fill($('f_dep'), (acc()?.departments || []).map(d => d.name), k); fillItem(); };
    const fillItem = k => fill($('f_item'), dep()?.items || [], k);
    $('f_acc').onchange = () => fillDep(); $('f_dep').onchange = () => fillItem();
    const treeNames = () => treeLevel === 'acc' ? tree.map(a => a.name) : treeLevel === 'dep' ? (acc()?.departments || []).map(d => d.name) : (dep()?.items || []);
    const saveTree = () => api('/api/expenses/tree/save', { method: 'POST', body: JSON.stringify({ tree: tree.map(a => ({ name: a.name, departments: a.departments })) }) })
        .then(d => { tree = d.bootstrap?.initialTree || tree; }).catch(e => Swal.fire('ما اتحفظش', e.message, 'error'));
    function openTree(level) {
        treeLevel = level;
        $('treeTitle').textContent = { acc: 'الحسابات', dep: `أقسام: ${acc()?.name || ''}`, item: `بنود: ${dep()?.name || ''}` }[level];
        $('treeList').innerHTML = treeNames().map((n, i) => `<span>${esc(n)} <button type="button" data-i="${i}" title="حذف">×</button></span>`).join('');
        $('treeName').value = ''; $('treeModal').classList.add('open'); setTimeout(() => $('treeName').focus(), 30);
    }
    const closeTree = () => $('treeModal').classList.remove('open');
    document.querySelectorAll('[data-tree]').forEach(b => b.onclick = () => openTree(b.dataset.tree));
    $('treeModal').querySelector('[data-close]').onclick = closeTree;
    const listOf = () => treeLevel === 'acc' ? tree : treeLevel === 'dep' ? acc().departments : dep().items;
    const refill = k => (treeLevel === 'acc' ? fillAcc : treeLevel === 'dep' ? fillDep : fillItem)(k);
    $('treeList').onclick = e => {
        const i = e.target.dataset.i; if (i === undefined) return;
        const list = listOf(); if (list.length <= 1) return Swal.fire('لازم يفضل واحد على الأقل', '', 'info');
        list.splice(+i, 1); saveTree(); refill(); openTree(treeLevel);
    };
    $('treeForm').onsubmit = e => {
        e.preventDefault();
        const name = digits($('treeName').value).replace(/\s+/g, ' ').trim();
        if (name.length < 2) return;
        if (treeNames().some(n => norm(n) === norm(name))) return Swal.fire('الاسم ده موجود', '', 'info');
        const blank = { id: 'dep-' + Date.now(), name: 'عام', items: ['مصروف عام'] };
        listOf().push(treeLevel === 'acc' ? { name, departments: [blank] } : treeLevel === 'dep' ? { ...blank, name } : name);
        saveTree(); refill(name); closeTree(); $('f_' + treeLevel).focus();
    };

    // ===== السجل =====
    const qs = new URLSearchParams(location.search);
    $('from').value = qs.get('from') || iso(new Date()); $('to').value = qs.get('to') || $('from').value;
    $('shiftSel').value = qs.has('shift') ? qs.get('shift') : (qs.has('from') ? '' : 'open'); // افتراضياً الوردية المفتوحة
    let firstLoad = true;
    // عمولات الطيارين (مصروف لكل تسليمة) ← سطر واحد لكل يوم، والتفاصيل من صفحة الطيارين
    function groupRiders(list) {
        const out = [], days = {};
        list.forEach(x => {
            if (x.itemName !== 'عمولة طيار' || x.deleted) return out.push(x);
            if (!days[x.date]) out.push(days[x.date] = { ...x, id: 'riders-' + x.date, itemName: 'عمولات الطيارين', createdBy: '—', amount: 0, n: 0, group: true });
            const g = days[x.date];
            g.amount = Math.round((g.amount + +x.amount) * 100) / 100; g.n++;
            g.description = `${g.n} تسليمة طيار · التفاصيل من صفحة الطيارين`;
        });
        return out;
    }
    async function load() {
        if ($('to').value < $('from').value) $('to').value = $('from').value;
        const sh = $('shiftSel').value;
        ['from', 'to', 'prevDay', 'nextDay'].forEach(id => $(id).disabled = !!sh);
        try {
            const d = await api(`/api/expenses/bootstrap?from=${$('from').value}&to=${$('to').value}${sh ? '&shift=' + encodeURIComponent(sh) : ''}`);
            all = groupRiders(d.initialExpenses || []);
            const keep = $('shiftSel').value, t = v => v ? String(v).slice(5, 16).replace('-', '/') : '';
            $('shiftSel').innerHTML = '<option value="">بالتاريخ</option><option value="open">الوردية المفتوحة</option>' + (d.shifts || []).map(s => `<option value="${s.id}">وردية ${s.no} · ${esc(s.by || '')} · ${t(s.from)}${s.to ? ' ← ' + t(s.to) : ' (مفتوحة)'}</option>`).join('');
            $('shiftSel').value = keep;
            if (firstLoad && sh === 'open' && !d.shift) { firstLoad = false; $('shiftSel').value = ''; return load(); } // مفيش وردية مفتوحة ← النهارده
        }
        catch (e) { all = []; $('rows').innerHTML = `<tr class="empty"><td colspan="11">${esc(e.message)}</td></tr>`; }
        firstLoad = false;
        history.replaceState(null, '', sh ? `?shift=${sh}` : `?from=${$('from').value}&to=${$('to').value}`);
        const opts = (el, vals) => { const k = el.value; el.innerHTML = el.options[0].outerHTML + [...new Set(vals)].map(v => `<option>${esc(v)}</option>`).join(''); el.value = vals.includes(k) ? k : ''; };
        opts($('fltAcc'), all.map(x => x.accountName)); opts($('fltSrc'), all.map(x => x.source));
        render();
    }
    const sum = (list, key) => Object.entries(list.reduce((m, x) => (m[x[key]] = (m[x[key]] || 0) + +x.amount, m), {})).sort((a, b) => b[1] - a[1]);
    function render() {
        const q = norm($('q').value), a = $('fltAcc').value, s = $('fltSrc').value;
        shown = all.filter(x => (!a || x.accountName === a) && (!s || x.source === s) && (!q || norm([x.itemName, x.departmentName, x.accountName, x.description, x.createdBy, x.amount].join(' ')).includes(q)));
        $('rows').innerHTML = shown.length ? shown.map((x, i) => `<tr data-id="${x.id}" class="${String(x.id) === String(sel) ? 'sel' : ''}">
            <td class="n">${i + 1}</td><td class="n">${x.date.replace(/-/g, '/')}</td><td>${esc(x.accountName)}</td><td>${esc(x.departmentName)}</td><td class="fw-bold">${esc(x.itemName)}</td>
            <td class="note">${esc(x.description)}</td><td><span class="tag ${x.source === 'الدرج' ? 'drawer' : ''}">${esc(x.source)}</span></td><td>${esc(x.createdBy)}</td>
            <td class="n">${esc(String(x.createdAt).split(' ').pop())}</td><td class="n fw-bold">${money(x.amount)}</td>
            <td class="act">${x.group ? '<small class="text-muted fw-bold">من الطيارين</small>' : `<button data-act="edit" title="تعديل" ${x.shiftOpen ? '' : 'disabled'}><i class="fas fa-pen"></i></button> <button class="del" data-act="del" title="حذف" ${x.shiftOpen ? '' : 'disabled'}><i class="fas fa-trash"></i></button>`}</td></tr>`).join('')
            : '<tr class="empty"><td colspan="11">مفيش مصروفات في الفترة دي</td></tr>';
        const total = shown.reduce((t, x) => t + +x.amount, 0);
        $('sums').innerHTML = `<div><small>إجمالي المصروفات</small><b>${money(total)}</b></div><div><small>عدد</small><b>${shown.length}</b></div>`
            + sum(shown, 'source').map(([k, v]) => `<div><small>${esc(k === 'الدرج' ? 'من درج الكاشير' : k)}</small><b>${money(v)}</b></div>`).join('');
        $('byItem').innerHTML = shown.length ? '<small class="fw-bold text-muted">حسب الحساب:</small>' + sum(shown, 'accountName').map(([k, v]) => `<span>${esc(k)}<i>${money(v)}</i></span>`).join('')
            + '<small class="fw-bold text-muted ms-2">حسب البند:</small>' + sum(shown, 'itemName').slice(0, 8).map(([k, v]) => `<span>${esc(k)}<i>${money(v)}</i></span>`).join('') : '';
    }
    const go = n => { $('shiftSel').value = ''; $('from').value = shift($('from').value, n); $('to').value = $('from').value; load(); };
    $('prevDay').onclick = () => go(-1); $('nextDay').onclick = () => go(1);
    $('today').onclick = () => { $('shiftSel').value = ''; $('from').value = $('to').value = iso(new Date()); load(); };
    $('from').onchange = () => { if ($('to').value < $('from').value) $('to').value = $('from').value; load(); };
    $('to').onchange = load;
    $('shiftSel').onchange = load;
    ['q', 'fltAcc', 'fltSrc'].forEach(id => $(id).addEventListener(id === 'q' ? 'input' : 'change', render));

    // ===== التسجيل والتعديل =====
    const fields = ['fDate', 'fSource', 'f_acc', 'f_dep', 'f_item', 'fNote', 'fAmount']; // المبلغ آخر حاجة: Enter عليه = حفظ
    function resetForm() {
        editId = null; $('fAmount').value = ''; $('fNote').value = ''; $('fSource').value = 'الدرج'; $('fDate').value = iso(new Date()); $('fDate').dispatchEvent(new Event('change'));
        $('exForm').classList.remove('editing'); $('btnSave').querySelector('span').textContent = 'حفظ (F10)'; $('btnCancel').hidden = true; window.nsDirty = false;
    }
    function edit(x) {
        if (!x?.shiftOpen) return;
        editId = x.id; $('fDate').value = x.date; fillAcc(x.accountName); fillDep(x.departmentName); fillItem(x.itemName);
        $('fAmount').value = x.amount; $('fSource').value = x.source; $('fNote').value = x.description;
        $('exForm').classList.add('editing'); $('btnSave').querySelector('span').textContent = 'حفظ التعديل (F10)'; $('btnCancel').hidden = false;
        $('fDate').dispatchEvent(new Event('change')); $('fAmount').focus(); $('fAmount').select();
    }
    async function save() {
        const amount = +digits($('fAmount').value);
        if (!(amount > 0)) { $('fAmount').focus(); return Swal.fire('اكتب المبلغ', '', 'info'); }
        $('btnSave').disabled = true;
        try {
            await api('/api/expenses/save', { method: 'POST', body: JSON.stringify({ id: editId, date: $('fDate').value, accountName: $('f_acc').value, departmentName: $('f_dep').value, itemName: $('f_item').value, description: $('fNote').value.trim(), amount, source: $('fSource').value }) });
            toast(editId ? 'اتعدّل' : 'اتسجّل'); resetForm(); await load(); $('f_item').focus();
        } catch (e) { Swal.fire('ما اتحفظش', e.message, 'error'); }
        $('btnSave').disabled = false;
    }
    async function del(x) {
        if (!x?.shiftOpen) return;
        const ok = await Swal.fire({ title: 'حذف المصروف؟', html: `${esc(x.itemName)} — <b class="n">${money(x.amount)}</b>`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'حذف', cancelButtonText: 'رجوع' });
        if (!ok.isConfirmed) return;
        try { await api(`/api/expenses/${x.id}`, { method: 'DELETE' }); if (String(editId) === String(x.id)) resetForm(); toast('اتحذف'); load(); }
        catch (e) { Swal.fire('ما اتحذفش', e.message, 'error'); }
    }
    $('exForm').onsubmit = e => { e.preventDefault(); save(); };
    $('btnCancel').onclick = resetForm;
    $('fAmount').addEventListener('input', function () { const v = digits(this.value).replace(/[^0-9.]/g, ''); if (v !== this.value) this.value = v; window.nsDirty = !!v; });
    fields.forEach((id, i) => $(id).addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        i === fields.length - 1 ? save() : ($(fields[i + 1]).focus(), $(fields[i + 1]).select?.());
    }));
    $('rows').onclick = e => {
        const tr = e.target.closest('tr[data-id]'); if (!tr) return;
        const x = all.find(r => String(r.id) === tr.dataset.id); sel = x.id;
        const act = e.target.closest('button')?.dataset.act;
        $('rows').querySelectorAll('tr.sel').forEach(r => r.classList.remove('sel')); tr.classList.add('sel');
        act === 'edit' ? edit(x) : act === 'del' && del(x);
    };
    $('rows').ondblclick = e => { const tr = e.target.closest('tr[data-id]'), x = tr && all.find(r => String(r.id) === tr.dataset.id); x && !x.group && edit(x); };

    $('btnPrint').onclick = () => NextStorePagePrint.print({ title: 'المصروفات', filters: `${$('from').value}${$('to').value !== $('from').value ? ' ← ' + $('to').value : ''}`, totals: [...$('sums').children].map(d => d.innerText.replace('\n', ': ')).join(' | ') });
    $('btnExit').onclick = () => (window.NextStoreNav ? NextStoreNav.requestClose() : history.back());
    document.addEventListener('keydown', e => {
        if (e.key === 'F10') { e.preventDefault(); save(); }
        else if (e.key === 'F3') { e.preventDefault(); $('q').focus(); $('q').select(); }
        else if (e.key === 'Escape' && editId && !$('treeModal').classList.contains('open') && !Swal.isVisible()) { e.preventDefault(); e.stopImmediatePropagation(); resetForm(); }
        else if (!/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName) && shown.length && ['ArrowDown', 'ArrowUp', 'Delete', 'Enter'].includes(e.key)) {
            e.preventDefault();
            const i = shown.findIndex(x => String(x.id) === String(sel));
            if (e.key === 'Delete' || e.key === 'Enter') return i >= 0 && (e.key === 'Delete' ? del : edit)(shown[i]);
            sel = shown[Math.max(0, Math.min(shown.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1)))].id; render();
        }
    }, true);

    fillAcc(); resetForm(); load(); $('f_acc').focus();
})();
</script>
<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
</body>
</html>
