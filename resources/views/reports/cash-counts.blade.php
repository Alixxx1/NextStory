<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>عجز وزيادة الكاشير - NextStore</title>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <link rel="stylesheet" href="/css/nextstore-reports.css">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp rp-page">

    <header class="ns-header">
        <h1><i class="fa-solid fa-scale-balanced" style="color:#119744"></i> عجز وزيادة الكاشير</h1>
        <a href="/reports/shift" class="btn-top-link"><i class="fa-solid fa-cash-register"></i> ملخص الوردية</a>
        <button type="button" class="btn-exit" onclick="NextStoreNav.requestClose()"><i class="fa-solid fa-xmark"></i> إغلاق (Esc)</button>
    </header>

    <section class="rp-filters">
        <label>الشهر
            <span class="rp-date">
                <button type="button" id="btnPrev" title="الشهر اللي فات"><i class="fa-solid fa-chevron-right"></i></button>
                <input type="month" id="monthInput" class="en-digit">
                <button type="button" id="btnNext" title="الشهر الجاي"><i class="fa-solid fa-chevron-left"></i></button>
            </span>
        </label>
        <label>الكاشير <select id="userSelect"><option value="all">كل الكاشيرات</option></select></label>
        <div class="rp-scope" id="scopeText"></div>
    </section>

    <section class="rp-kpis" id="kpis"></section>

    <main class="rp-card">
        <div class="rp-body" id="body"></div>
        <footer class="rp-foot">
            <button type="button" class="btn-top-link" onclick="NextStorePagePrint.print()"><i class="fa-solid fa-print"></i> طباعة</button>
            <span class="rp-note">كل جرد بيتسجل من ملخص الوردية ← زرار "جرد". العجز يتخصم من الراتب مرة واحدة، والزيادة للعلم بس.</span>
        </footer>
    </main>

    <script>
    (function () {
        'use strict';
        const $ = id => document.getElementById(id);
        const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const num = v => (Math.round((parseFloat(v) || 0) * 100) / 100).toLocaleString('en-US');
        const pad = n => String(n).padStart(2, '0');
        let month = new Date(), data = { rows: [], users: [], employees: [] };
        month.setDate(1);

        const diffCell = d => d < 0 ? `<b class="en-digit rp-red">عجز ${num(-d)}</b>` : d > 0 ? `<b class="en-digit rp-green">زيادة ${num(d)}</b>` : '<span>مظبوط</span>';
        const table = (heads, rows, foot) => `<table class="rp-table"><thead><tr>${heads.map(h => `<th>${h}</th>`).join('')}</tr></thead>
            <tbody>${rows.join('') || `<tr><td colspan="${heads.length}" class="rp-empty">مفيش جرد في الفترة دي</td></tr>`}</tbody>${foot || ''}</table>`;

        function render() {
            const hAll = data.handovers || [], hv = hAll.filter(h => !h.deleted_at), hSum =l => l.reduce((a, h) => a + (+h.amount || 0), 0);
            const handedOf = r => hSum(hv.filter(h => h.shift_id == r.shift_id && h.user_name === r.user_name));
            const rows = data.rows, short =rows.filter(r => +r.diff < 0), over = rows.filter(r => +r.diff > 0), sum = l => l.reduce((a, r) => a + (+r.diff || 0), 0);
            $('kpis').innerHTML = [
                ['ورديات اتجردت', rows.length, ''],
                ['عجز', -sum(short), `${short.length} مرة`, 'red'],
                ['زيادة', sum(over), `${over.length} مرة`],
                ['الصافي', sum(rows), 'زيادة − عجز', 'due'],
                ['اتخصم من المرتبات', -sum(short.filter(r => r.settled_at)), `${short.filter(r => r.settled_at).length} مرة`],
                ['سلّموا أثناء الوردية', hSum(hv), `${hv.length} مرة`],
            ].map(c => `<div class="rp-kpi ${c[3] || ''}"><span>${c[0]}</span><b class="en-digit">${num(c[1])}</b><small>${esc(c[2])}</small></div>`).join('');

            const byUser = {};
            const blank = () => ({ n: 0, sc: 0, s: 0, oc: 0, o: 0, h: 0 });
            rows.forEach(r => { const u = byUser[r.user_name] ??= blank(); u.n++; if (+r.diff < 0) { u.sc++; u.s -= +r.diff; } if (+r.diff > 0) { u.oc++; u.o += +r.diff; } });
            hv.forEach(h => { (byUser[h.user_name] ??= blank()).h += +h.amount; });
            const users = Object.entries(byUser).map(([name, u]) => `<tr><td><b>${esc(name)}</b></td><td class="en-digit">${u.n}</td><td class="en-digit">${u.sc}</td><td class="en-digit rp-red">${num(u.s)}</td><td class="en-digit">${u.oc}</td><td class="en-digit rp-green">${num(u.o)}</td><td>${diffCell(u.o - u.s)}</td><td class="en-digit">${num(u.h)}</td></tr>`);

            const lines = rows.map(r => `<tr><td class="en-digit">${esc(String(r.counted_at).slice(0, 16))}</td><td class="en-digit">${esc(r.shift_no)}</td><td><b>${esc(r.user_name)}</b></td>
                <td class="en-digit">${num(r.amount)}</td><td class="en-digit">${num(handedOf(r))}</td><td class="en-digit">${num(r.expected)}</td><td class="en-digit">${num(r.counted)}</td><td>${diffCell(+r.diff)}</td>
                <td>${esc(r.counted_by || '')}</td><td>${esc(r.note || '')}</td>
                <td>${+r.diff < 0 ? (r.settled_at ? `<span class="rp-green">اتخصم من ${esc(r.settled_employee)}</span>` : `<button type="button" class="rp-mini" data-settle="${r.id}" data-user="${esc(r.user_name)}">خصم من الراتب</button>`) : ''}</td></tr>`);

            // كل خطوة: التسليم والتعديلات (كان كام) والمسح
            const steps = h => (JSON.parse(h.history || '[]') || []).filter(x => x.what !== 'تسليم').map(x => `<div class="rp-note">${esc(x.what)} ${x.what === 'تعديل' ? `من <b class="en-digit">${num(x.from)}</b> إلى <b class="en-digit">${num(x.to)}</b>` : ''} — ${esc(x.by)} <span class="en-digit">${esc(x.at)}</span></div>`).join('');
            const hLines = hAll.map(h => `<tr${h.deleted_at ? ' style="color:#94a3b8"' : ''}><td class="en-digit">${esc(String(h.created_at).slice(0, 16))}</td><td class="en-digit">${esc(h.shift_no)}</td><td><b>${esc(h.user_name)}</b></td><td class="en-digit"><b${h.deleted_at ? ' style="text-decoration:line-through"' : ''}>${num(h.amount)}</b></td><td>${esc(h.received_by || '')}</td><td>${esc(h.note || '')}${steps(h)}</td></tr>`);
            $('body').innerHTML = `<h3 class="rp-sub">إجمالي كل كاشير</h3>${table(['الكاشير', 'ورديات', 'مرات العجز', 'إجمالي العجز', 'مرات الزيادة', 'إجمالي الزيادة', 'الصافي', 'سلّم أثناء الوردية'], users)}
                <h3 class="rp-sub">كل جرد</h3>${table(['وقت الجرد', 'الوردية', 'الكاشير', 'العهدة', 'سلّم', 'المفروض في الدرج', 'اتعدّ', 'عجز / زيادة', 'جرد بواسطة', 'ملاحظة', 'تسوية'], lines)}
                <h3 class="rp-sub">تسليم نقدية أثناء الوردية (حسبة بس، مش مصروف)</h3>${table(['الوقت', 'الوردية', 'الكاشير', 'المبلغ', 'استلمها', 'ملاحظة والتعديلات'], hLines)}`;
        }

        async function load() {
            const y = month.getFullYear(), m = month.getMonth() + 1, last = new Date(y, m, 0).getDate();
            $('monthInput').value = `${y}-${pad(m)}`;
            $('scopeText').innerHTML = `من <b class="en-digit">${y}-${pad(m)}-01</b> إلى <b class="en-digit">${y}-${pad(m)}-${last}</b>`;
            const q = new URLSearchParams({ from: `${y}-${pad(m)}-01`, to: `${y}-${pad(m)}-${last}`, user: $('userSelect').value });
            const res = await fetch('/api/reports/cash-counts?' + q, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            data = await res.json();
            const cur = $('userSelect').value;
            $('userSelect').innerHTML = '<option value="all">كل الكاشيرات</option>' + data.users.map(u => `<option>${esc(u)}</option>`).join('');
            $('userSelect').value = data.users.includes(cur) ? cur : 'all';
            render();
        }

        $('btnPrev').onclick = () => { month.setMonth(month.getMonth() - 1); load(); };
        $('btnNext').onclick = () => { month.setMonth(month.getMonth() + 1); load(); };
        $('monthInput').onchange = function () { if (this.value) { month = new Date(this.value + '-01T00:00:00'); load(); } };
        $('userSelect').onchange = load;
        $('body').onclick = async e => {
            const b = e.target.closest('[data-settle]');
            if (!b) return;
            if (!data.employees.length) return Swal.fire({ icon: 'info', title: 'مفيش موظفين متسجلين', text: 'سجّل الكاشير في شئون العاملين الأول.' });
            const guess = data.employees.find(x => x.name.includes(b.dataset.user) || b.dataset.user.includes(x.name));
            const r = await Swal.fire({ title: 'خصم العجز من راتب مين؟', input: 'select', inputOptions: Object.fromEntries(data.employees.map(x => [x.id, x.name])), inputValue: guess ? String(guess.id) : '',
                showCancelButton: true, confirmButtonText: 'خصم', cancelButtonText: 'إلغاء', confirmButtonColor: '#dc2626' });
            if (!r.isConfirmed || !r.value) return;
            try {
                await nsFetchWithApproval(`/api/reports/cash-counts/${b.dataset.settle}/settle`, { method: 'POST', body: JSON.stringify({ employee_id: +r.value }) }, 'خصم عجز من الراتب');
                load();
            } catch (err) { Swal.fire({ icon: 'error', title: err.message }); }
        };

        load();
    })();
    </script>
    @include('partials.page-print', ['page' => 'cash_counts'])
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="/js/nextstore-approval.js"></script>
    <script src="/js/nextstore-motion.js"></script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
