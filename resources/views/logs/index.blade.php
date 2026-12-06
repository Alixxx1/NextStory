<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $cfg['title'] }} | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { height: 100vh; margin: 0; display: flex; flex-direction: column; overflow: hidden; }
        .n, .en { font-family: Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .ns-header { flex-wrap: wrap; row-gap: 8px; }
        .lg-day { display: flex; align-items: center; gap: 6px; }
        .lg-day .ns-control { width: 138px; text-align: center; }
        .lg-day .ns-action-btn { width: 38px; padding: 0 !important; }
        .lg-mode { display: flex; border: 1px solid #cbd5e1; border-radius: 4px; overflow: hidden; } .lg-mode button { border: 0; background: #fff; padding: 0 12px; height: 36px; font: inherit; font-weight: 500; color: #475569; }
        .lg-mode button.on { background: #17283d; color: #fff; } .sh-label { min-width: 250px; text-align: center; font-weight: 500; } .sh-label small { display: block; color: #64748b; font-size: 12px; font-variant-numeric: tabular-nums; }
        body.by-shift .dt-only, body:not(.by-shift) .sh-only { display: none !important; }
        .lg-filters { display: flex; gap: 8px; align-items: center; margin: 0 12px 8px; }
        .lg-filters .ns-control { width: 190px; } .lg-filters #q { flex: 1; width: auto; }
        .lg-filters label { display: flex; align-items: center; gap: 6px; font-weight: 700; font-size: 13px; color: #475569; white-space: nowrap; }
        .table-container { flex: 1; min-height: 0; overflow: auto; margin: 0 12px; }
        .ns-items-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .ns-items-table td { white-space: nowrap; cursor: pointer; }
        .ns-items-table th.n, .ns-items-table td.n { text-align: left; padding-inline: 14px !important; }
        .ns-items-table td.party { white-space: normal; min-width: 150px; font-weight: 700; }
        .ns-items-table tr.del > td { color: #94a3b8 !important; text-decoration: line-through; }
        .ns-items-table .empty td { text-align: center; color: #64748b; padding: 40px !important; cursor: default; }
        .tag { display: inline-block; padding: 1px 8px; border-radius: 5px; font-size: 12px; font-weight: 800; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; }
        .tag.credit { background: #fff7ed; border-color: #fed7aa; color: #9a3412; }
        .lg-sums { display: flex; gap: 8px; margin: 8px 12px 10px; padding: 8px 10px; flex-wrap: wrap; }
        .lg-sums div { flex: 1; min-width: 130px; display: flex; flex-direction: column; gap: 2px; }
        .lg-sums small { font-weight: 700; color: #64748b; font-size: 12px; }
        .lg-sums b { font-family: Arial, sans-serif; font-size: 18px; font-weight: 800; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 7px; padding: 3px 10px; text-align: left; background: #fff; }
        .lg-sums div:first-child b { background: #17283d; color: #fff; border-color: #17283d; text-align: center; }
        .lg-sums b.r { color: #b91c1c; }
        #viewModal { position: fixed; inset: 0; background: rgba(15, 23, 42, .45); display: none; align-items: center; justify-content: center; z-index: 60; }
        #viewModal.open { display: flex; }
        #viewModal .box { width: min(980px, 96vw); max-height: 94vh; background: #fff; border-radius: 10px; display: flex; flex-direction: column; overflow: hidden; border: 1px solid #cbd5e1; }
        #viewModal .vh { background: #17283d; color: #fff; padding: 10px 16px; display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 16px; }
        #viewModal .vh .x { margin-inline-start: auto; background: none; border: 0; color: #fff; font-size: 18px; }
        #viewModal .vb { padding: 12px 16px; overflow: auto; }
        .v-info { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 6px 14px; margin-bottom: 10px; }
        .v-info div { display: flex; gap: 6px; font-size: 13.5px; border-bottom: 1px dashed #e2e8f0; padding: 3px 0; }
        .v-info span { color: #64748b; font-weight: 700; white-space: nowrap; } .v-info b { font-weight: 800; }
        .v-lines { width: 100%; font-size: 13.5px; margin-bottom: 10px; }
        .v-lines th { background: #e9edf2; padding: 6px 8px; font-weight: 800; border-bottom: 1px solid #cbd5e1; }
        .v-lines td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
        .v-lines td:not(:first-child), .v-lines th:not(:first-child) { text-align: left; font-family: Arial, sans-serif; }
        .v-foot { display: flex; gap: 14px; align-items: flex-start; }
        .v-effect { flex: 1; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-weight: 700; font-size: 13.5px; color: #334155; }
        .v-tot { width: 300px; } .v-tot div { display: flex; justify-content: space-between; padding: 3px 4px; font-size: 14px; border-bottom: 1px solid #f1f5f9; }
        .v-tot div.b { background: #17283d; color: #fff; border-radius: 6px; padding: 5px 8px; font-weight: 800; } .v-tot div.r b { color: #b91c1c; }
        .v-tot b { font-family: Arial, sans-serif; }
        #viewModal .vf { display: flex; gap: 8px; padding: 10px 16px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
        #viewModal [hidden] { display: none !important; }
        .del-mark { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 6px; padding: 2px 10px; font-size: 13px; }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">

<div class="ns-header">
    <h1><i class="fas {{ $cfg['icon'] }}"></i> {{ $cfg['title'] }}</h1>
    <div class="lg-day">
        <div class="lg-mode"><button id="mShift">الوردية</button><button id="mDate">بالتاريخ</button></div>
        <button class="ns-action-btn" id="prevDay" title="اللي قبلها"><i class="fas fa-chevron-right"></i></button>
        <span class="sh-label sh-only" id="shLabel"></span>
        <span class="dt-only d-flex align-items-center gap-1"><input type="date" class="ns-control" id="from"> <span class="fw-bold text-muted">إلى</span> <input type="date" class="ns-control" id="to"></span>
        <button class="ns-action-btn" id="nextDay" title="اللي بعدها"><i class="fas fa-chevron-left"></i></button>
        <button class="ns-action-btn dt-only" id="today" style="width:auto">النهارده</button>
    </div>
    <div class="ms-auto d-flex gap-2">
        @if ($cfg['new'])<a class="ns-action-btn primary-green" href="{{ $cfg['new'][0] }}"><i class="fas fa-plus"></i> {{ $cfg['new'][1] }}</a>@endif
        <button class="ns-action-btn" id="btnPrint"><i class="fas fa-print"></i> طباعة</button>
        <button class="ns-action-btn" id="btnExit"><i class="fas fa-sign-out-alt"></i> خروج (Esc)</button>
    </div>
</div>

<div class="lg-filters">
    <input class="ns-control" id="q" placeholder="بحث: رقم، {{ $cfg['party'] }}، صنف أو باركود..." autocomplete="off">
    <select class="ns-control" id="party"><option value="">كل {{ $cfg['party'] === 'المورد' ? 'الموردين' : 'العملاء' }}</option></select>
    <select class="ns-control" id="pay"><option value="">كل الأنواع</option>@foreach ($cfg['pays'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
    <label><input type="checkbox" id="showDel" class="form-check-input m-0"> المحذوفة</label>
</div>

<div class="table-container">
    <table class="ns-items-table">
        <thead><tr>@foreach ($cfg['cols'] as $c)<th class="{{ !empty($c[2]) ? 'n' : '' }}">{{ $c[1] }}</th>@endforeach</tr></thead>
        <tbody id="rows"></tbody>
    </table>
</div>

<div class="lg-sums bottom-summary-bar" id="sums"></div>

<div id="viewModal"><div class="box">
    <div class="vh"><i class="fas {{ $cfg['icon'] }}"></i><span id="vTitle"></span><span id="vDel"></span><button class="x" data-close title="إغلاق (Esc)"><i class="fas fa-times"></i></button></div>
    <div class="vb" id="vBody"></div>
    <div class="vf">
        <button class="ns-action-btn primary-green" id="vPrint"><i class="fas fa-print"></i> طباعة (P)</button>
        <a class="ns-action-btn" id="vReturn" data-act="return"><i class="fas fa-undo-alt"></i> مرتجع</a>
        <a class="ns-action-btn" id="vOpen" data-act="open"><i class="fas fa-folder-open"></i> فتح المرتجع</a>
        <a class="ns-action-btn" id="vAgain" data-act="again"><i class="fas fa-plus"></i> مرتجع تاني على الفاتورة</a>
        <a class="ns-action-btn" id="vEdit" data-act="edit"><i class="fas fa-pen"></i> تعديل</a>
        <button class="ns-action-btn danger-btn" id="vDelete" data-act="delete"><i class="fas fa-trash"></i> حذف</button>
        <button class="ns-action-btn ms-auto" data-close>إغلاق (Esc)</button>
    </div>
</div></div>

<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/js/nextstore-search.js"></script>
<script src="/js/nextstore-live.js"></script>
<script src="/js/nextstore-datepicker.js"></script>
@include('partials.page-print', ['page' => $kind === 'sales-returns' ? 'orders_archive' : 'purchases'])
<script>
(() => {
    const KIND = @json($kind), CFG = @json($cfg);
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => (+v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const norm = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[ً-ٰٟـ]/g, '').toLowerCase().trim();
    const iso = d => d.toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' });
    const shift = (s, n) => { const d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let all = [], shown = [], sel = -1, cur = null, sh = null;

    const qs = new URLSearchParams(location.search);
    $('from').value = qs.get('from') || iso(new Date()); $('to').value = qs.get('to') || $('from').value;
    let shiftQ = qs.get('shift') || (qs.get('from') ? '' : 'open'); // الافتراضي: الوردية المفتوحة
    const fmt = s => { if (!s) return ''; const [d, t] = s.split(' '), [h, m] = t.split(':'); return `${d.replaceAll('-', '/')} ${(+h % 12) || 12}:${m} ${+h < 12 ? 'ص' : 'م'}`; };
    const setMode = () => { document.body.classList.toggle('by-shift', !!shiftQ); $('mShift').classList.toggle('on', !!shiftQ); $('mDate').classList.toggle('on', !shiftQ); };

    async function load() {
        if ($('to').value < $('from').value) $('to').value = $('from').value;
        setMode();
        const r = await fetch(`/api/logs/${KIND}?from=${$('from').value}&to=${$('to').value}${shiftQ ? '&shift=' + shiftQ : ''}`, { headers: { Accept: 'application/json' } });
        const d = await r.json().catch(() => ({}));
        if (shiftQ && r.ok && !d.shift) { shiftQ = ''; return load(); } // مفيش ورديات خالص
        sh = d.shift || null;
        if (sh) { shiftQ = String(sh.id); $('shLabel').innerHTML = `وردية ${esc(sh.no)}${sh.to ? '' : ' (مفتوحة)'}<small class="en">${fmt(sh.from)} ← ${sh.to ? fmt(sh.to) : 'لحد دلوقتي'}</small>`;
            $('prevDay').disabled = !sh.prev; $('nextDay').disabled = !sh.next; } else $('prevDay').disabled = $('nextDay').disabled = false;
        if (!r.ok) { $('rows').innerHTML = `<tr class="empty"><td colspan="${CFG.cols.length}">${esc(d.message || 'تعذر تحميل السجل')}</td></tr>`; return; }
        all = d.rows || [];
        const parties = [...new Map(all.map(x => [String(x.partyId), x])).values()].sort((a, b) => (b.cashParty ? 1 : 0) - (a.cashParty ? 1 : 0) || String(a.party).localeCompare(b.party, 'ar'));
        const keep = $('party').value;
        $('party').innerHTML = $('party').options[0].outerHTML + parties.map(x => `<option value="${esc(x.partyId)}">${esc(x.party)}</option>`).join('');
        $('party').value = parties.some(x => String(x.partyId) === keep) ? keep : '';
        history.replaceState(null, '', sh ? `?shift=${sh.id}` : `?from=${$('from').value}&to=${$('to').value}`);
        render();
    }

    const cell = (x, [k, , num]) => {
        if (k === 'payLabel') return `<td><span class="tag ${x.pay === 'credit' ? 'credit' : ''}">${esc(x.payLabel)}</span></td>`;
        if (num) return `<td class="n">${k === 'count' ? x[k] : money(x[k])}</td>`;
        if (k === 'time') return `<td class="en">${!sh && $('from').value !== $('to').value ? esc(String(x.date).replaceAll('-', '/')) + ' ' : ''}${esc(x.time)}</td>`;
        return `<td class="${k === 'party' ? 'party' : ['no', 'paper'].includes(k) ? 'en fw-bold' : ''}">${esc(x[k] ?? '')}${k === 'no' && x.deleted ? ' <span class="del-mark">محذوف</span>' : ''}</td>`;
    };

    function render() {
        const q = norm($('q').value), party = $('party').value, pay = $('pay').value, del = $('showDel').checked;
        shown = all.filter(x => (del || !x.deleted) && (!party || String(x.partyId) === party) && (!pay || x.pay === pay)
            && (!q || q.split(/\s+/).every(w => norm(`${x.no} ${x.paper} ${x.party} ${x.user} ${x.notes || ''} ${x.q}`).includes(w))));
        if (q) shown = NSSearch.sort(shown, q, x => ({ code: x.no, name: x.party, phones: [x.paper] }));
        sel = Math.min(sel, shown.length - 1);
        $('rows').innerHTML = shown.length ? shown.map((x, i) => `<tr data-i="${i}" class="${x.deleted ? 'del' : ''}${i === sel ? ' active-row' : ''}">${CFG.cols.map(c => cell(x, c)).join('')}</tr>`).join('')
            : `<tr class="empty"><td colspan="${CFG.cols.length}">مفيش حاجة في ${sh ? 'الوردية دي' : $('from').value === $('to').value ? 'اليوم ده' : 'الفترة دي'} — استخدم الأسهم أو غيّر ${sh ? 'الوردية' : 'التاريخ'}</td></tr>`;
        const live = shown.filter(x => !x.deleted);
        $('sums').innerHTML = `<div><small>العدد</small><b>${live.length}</b></div>` + CFG.sums.map(([k, t]) => `<div><small>${t}</small><b class="${k === 'remain' ? 'r' : ''}">${money(live.reduce((a, x) => a + (+x[k] || 0), 0))}</b></div>`).join('');
    }

    function pick(i, scroll = true) {
        sel = i; document.querySelectorAll('#rows tr.active-row').forEach(t => t.classList.remove('active-row'));
        const tr = document.querySelector(`#rows tr[data-i="${i}"]`); if (!tr) return;
        tr.classList.add('active-row'); if (scroll) tr.scrollIntoView({ block: 'nearest' });
    }

    // ---- العارض ----
    async function view(x) {
        const r = await fetch(`/api/logs/${KIND}/${x.id}`, { headers: { Accept: 'application/json' } });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) return Swal.fire('تعذر الفتح', d.message || '', 'error');
        cur = d;
        $('vTitle').textContent = d.title; $('vDel').innerHTML = d.deleted ? '<span class="del-mark">محذوف</span>' : '';
        $('vBody').innerHTML = `<div class="v-info">${d.info.filter(p => p[1]).map(([k, v]) => `<div><span>${esc(k)}:</span><b>${esc(v)}</b></div>`).join('')}</div>
            <table class="v-lines"><thead><tr>${d.cols.map(c => `<th>${esc(c)}</th>`).join('')}</tr></thead><tbody>${d.lines.map(l => `<tr>${l.map(v => `<td>${esc(v)}</td>`).join('')}</tr>`).join('')}</tbody></table>
            <div class="v-foot"><div class="v-effect"><i class="fas fa-scale-balanced ms-1 text-secondary"></i> ${esc(d.effect)}</div>
            <div class="v-tot">${d.totals.map(([k, v, c]) => `<div class="${c || ''}"><span>${esc(k)}</span><b>${esc(v)}</b></div>`).join('')}</div></div>`;
        document.querySelectorAll('#viewModal [data-act]').forEach(b => { const u = d.actions[b.dataset.act]; b.hidden = !u; if (b.tagName === 'A' && u) b.href = u; });
        $('viewModal').classList.add('open');
    }
    const closeView = () => { $('viewModal').classList.remove('open'); cur = null; };
    const printView = () => cur && NextStorePagePrint.print({ title: cur.title, filters: cur.info.filter(p => p[1]).map(p => p.join(': ')).join(' · '),
        totals: cur.totals.map(p => `${p[0]}: ${p[1]}`).join(' | '), tables: [{ columns: cur.cols, rows: cur.lines, foot: '', caption: '' }] });
    $('vPrint').onclick = printView;
    $('vDelete').onclick = async () => {
        const ok = await Swal.fire({ title: 'حذف؟', text: `${cur.title} — هيتعكس أثره على المخزن والحساب والخزنة، ويفضل ظاهر في "المحذوفة".`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'حذف', cancelButtonText: 'رجوع' });
        if (!ok.isConfirmed) return;
        const r = await fetch(cur.actions.delete, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) return Swal.fire('تعذر الحذف', d.message || '', 'error');
        closeView(); load(); Swal.fire({ icon: 'success', title: 'اتحذف', timer: 1100, showConfirmButton: false });
    };
    document.querySelectorAll('#viewModal [data-close]').forEach(b => (b.onclick = closeView));
    $('viewModal').addEventListener('click', e => { if (e.target === $('viewModal')) closeView(); });

    // ---- الأحداث ----
    const day = n => { if (sh) { const id = n < 0 ? sh.prev : sh.next; if (id) { shiftQ = String(id); load(); } return; } $('from').value = shift($('from').value, n); $('to').value = $('from').value; load(); };
    $('mShift').onclick = () => { shiftQ = 'open'; load(); };
    $('mDate').onclick = () => { if (sh) $('from').value = $('to').value = sh.from.slice(0, 10); shiftQ = ''; sh = null; load(); };
    $('prevDay').onclick = () => day(-1); $('nextDay').onclick = () => day(1);
    $('today').onclick = () => { shiftQ = ''; sh = null; $('from').value = $('to').value = iso(new Date()); load(); };
    $('from').addEventListener('change', () => { shiftQ = ''; sh = null; if ($('to').value < $('from').value) $('to').value = $('from').value; load(); });
    $('to').addEventListener('change', () => { shiftQ = ''; sh = null; load(); });
    ['q', 'party', 'pay', 'showDel'].forEach(id => $(id).addEventListener('input', () => { sel = 0; render(); }));
    $('rows').addEventListener('click', e => { const tr = e.target.closest('tr[data-i]'); if (tr) { pick(+tr.dataset.i, false); view(shown[sel]); } });
    $('btnPrint').onclick = () => NextStorePagePrint.print({ title: CFG.title, filters: sh ? $('shLabel').innerText.replace('\n', ' · ') : `${$('from').value}${$('to').value !== $('from').value ? ' ← ' + $('to').value : ''}`, totals: [...$('sums').children].map(d => d.innerText.replace('\n', ': ')).join(' | ') });
    $('btnExit').onclick = () => (window.NextStoreNav ? NextStoreNav.requestClose() : history.back());
    document.addEventListener('keydown', e => {
        if (Swal.isVisible()) return;
        if ($('viewModal').classList.contains('open')) {
            if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); closeView(); }
            else if (e.key.toLowerCase() === 'p' || e.key === 'ح') { e.preventDefault(); printView(); }
            return;
        }
        if (e.target.type === 'date') return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (shown.length) pick(Math.max(0, Math.min(shown.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1)))); }
        else if (e.key === 'Enter' && shown[sel]) { e.preventDefault(); view(shown[sel]); }
        else if (e.key === 'PageDown' || e.key === 'PageUp') { e.preventDefault(); day(e.key === 'PageDown' ? -1 : 1); }
    }, true);
    NSLive.watch(CFG.live, load);
    load(); $('q').focus();
})();
</script>
<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
</body>
</html>
