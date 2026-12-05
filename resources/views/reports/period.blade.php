<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تقرير الفترة - NextStore</title>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <link rel="stylesheet" href="/css/nextstore-reports.css">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp rp-page pr-page">

    <header class="ns-header">
        <h1><i class="fa-solid fa-scale-unbalanced" style="color:#119744"></i> تقرير الفترة <small class="pr-q">كسبت ولا خسرت؟</small></h1>
        <a href="/reports/comprehensive" class="btn-top-link"><i class="fa-solid fa-chart-pie"></i> التقرير الشامل</a>
        <button type="button" class="btn-exit" onclick="NextStoreNav.requestClose()"><i class="fa-solid fa-xmark"></i> إغلاق (Esc)</button>
    </header>

    <section class="rp-filters">
        <label>الفترة
            <select id="preset">
                <option value="first">من أول حركة لحد النهارده</option>
                <option value="month">الشهر ده</option>
                <option value="last">الشهر اللي فات</option>
                <option value="d60">آخر شهرين</option>
                <option value="year">السنة دي</option>
                <option value="custom">فترة محددة</option>
            </select>
        </label>
        <label>من <input type="date" id="dateFrom" class="en-digit"></label>
        <label>إلى <input type="date" id="dateTo" class="en-digit"></label>
        <button type="button" class="btn-top-link" id="btnRefresh"><i class="fa-solid fa-rotate"></i> تحديث (F2)</button>
        <button type="button" class="btn-top-link" id="btnPrint"><i class="fa-solid fa-print"></i> طباعة</button>
        <div class="rp-scope" id="scope"></div>
    </section>

    <section class="rp-kpis pr-kpis" id="kpis"></section>

    <main class="rp-card">
        <div class="rp-body">
            <div class="rp-secs" id="secs"></div>
            <div class="pr-charts">
                <div class="rp-sec"><h3>قيمة المخزن يوم بيوم</h3><div class="pr-chart" id="chStock"></div></div>
                <div class="rp-sec"><h3>رأس المال يوم بيوم <small>(مخزن + نقدية + عملاء − موردين)</small></h3><div class="pr-chart" id="chCap"></div></div>
            </div>
        </div>
    </main>

    <script src="/js/nextstore-charts.js"></script>
    <script>
    (function () {
        'use strict';
        const $ = id => document.getElementById(id);
        const fmt = v => (Math.round((+v || 0) * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 });
        const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const iso = d => d.toLocaleDateString('en-CA');
        const sum = (rows, i) => rows.reduce((a, r) => a + (+r[i] || 0), 0);
        let D = null, ctrl;

        // سطر: [العنوان، القيمة، الشكل، توضيح، مفتاح التفاصيل]
        const row = ([label, val, cls = '', hint, dk]) => `<div class="metric-row ${cls}${dk ? ' rp-dd' : ''}${/final/.test(cls) && val < 0 ? ' loss' : ''}"${dk ? ` data-d="${dk}" tabindex="0"` : ''}>
            <span class="metric-label">${dk ? '<i class="fa-solid fa-chevron-left pr-i"></i>' : ''}${label}${hint ? `<small>${hint}</small>` : ''}</span><span class="metric-value-box">${fmt(val)}</span></div>`;
        const sec = (title, rows, extra = '') => `<section class="rp-sec"><h3>${title}</h3>${extra}${rows.filter(Boolean).map(row).join('')}</section>`;
        const cell = (v, i) => `<td${i ? ' class="en-digit"' : ''}>${typeof v === 'number' ? fmt(v) : esc(v)}</td>`;
        const table = (cols, rows, foot, id = '') => `<table class="rp-table"${id ? ` id="${id}"` : ''}><thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead>
            <tbody>${rows.length ? rows.map(r => `<tr>${r.map(cell).join('')}</tr>`).join('') : `<tr><td colspan="${cols.length}" class="rp-empty">مفيش تفاصيل</td></tr>`}</tbody>
            ${foot ? `<tfoot><tr>${foot.map(cell).join('')}</tr></tfoot>` : ''}</table>`;

        // تفاصيل كل رقم: أصناف (عمود من صف الصنف)، أرباح يوم بيوم، مصروفات، نقدية، عملاء/موردين، حركات الخزائن
        // صف الصنف: [الاسم، كمية أول، قيمة أول، مشتريات، مرتجع مشتريات، مباع، مرتجع مبيعات، تسويات، تانية، فرق، كمية آخر، قيمة آخر]
        const DETAILS = {
            i: col => {
                const q = { 2: 1, 11: 10 }[col], rs = D.stock.items.filter(r => Math.abs(r[col]) > .004).sort((a, b) => Math.abs(b[col]) - Math.abs(a[col]));
                const more = rs.length > 300 ? ` (أول 300 من ${rs.length})` : '';
                return q ? table(['الصنف', 'الكمية', 'التكلفة', 'القيمة'], rs.slice(0, 300).map(r => [r[0], r[q], r[q] ? r[col] / r[q] : 0, r[col]]), ['الإجمالي' + more, '', '', sum(rs, col)])
                    : table(['الصنف', 'القيمة'], rs.slice(0, 300).map(r => [r[0], r[col]]), ['الإجمالي' + more, sum(rs, col)]);
            },
            pl: () => table(['اليوم', 'المبيعات', 'المرتجعات', 'ربح الأصناف', 'التوصيل', 'المصروفات', 'عجز', 'زيادة', 'صافي الربح'], D.plDays, ['الإجمالي', ...[1, 2, 3, 4, 5, 6, 7, 8].map(i => sum(D.plDays, i))]),
            exp: () => table(['الحساب', 'البند', 'العدد', 'المبلغ'], D.expenses.map(e => [e.a || '-', e.d || '-', +e.n, +e.v]), ['الإجمالي', '', '', D.expenses.reduce((a, e) => a + +e.v, 0)]),
            cash: () => table(['البند', 'المبلغ'], [['أول الفترة', D.cash.start], ...D.cash.parts.filter(p => Math.abs(p[2]) > .004).map(p => [p[1], p[2]])], ['آخر الفترة', D.cash.end]),
            cu: () => table(['العميل', 'أول الفترة', 'آخر الفترة'], D.customers.list, ['الإجمالي (موجب = عليهم)', D.customers.start, D.customers.end]),
            su: () => table(['المورد', 'أول الفترة', 'آخر الفترة'], D.suppliers.list, ['الإجمالي (موجب = علينا)', D.suppliers.start, D.suppliers.end]),
            safe: () => table(['اليوم', 'الخزنة', 'النوع', 'المبلغ', 'البيان', 'بواسطة'], D.safeTx.map(t => [String(t.tx_date).slice(0, 10), t.name, t.type === 'deposit' ? 'إيداع' : 'سحب', +t.amount, t.statement || '', t.user_name || ''])),
        };

        function render() {
            const s = D.stock, p = D.profit, c = D.capital, cu = D.customers, su = D.suppliers, cash = D.cash, r = D.range;
            const won = c.change >= 0;
            $('scope').innerHTML = `من <b class="en-digit">${r.from}</b> إلى <b class="en-digit">${r.to}</b>`;
            $('kpis').innerHTML = [['رأس المال أول الفترة', c.start, 'مخزن + نقدية + عملاء − موردين'], ['رأس المال آخر الفترة', c.end, r.live ? 'لحد دلوقتي' : 'آخر يوم في الفترة'],
                [won ? 'كسبت' : 'خسرت', Math.abs(c.change), 'الفرق في رأس المال', won ? 'due' : 'red'], ['صافي الربح', p.netProfit, 'مبيعات − تكلفة − مصروفات − جرد', p.netProfit < 0 ? 'red' : ''],
                ['المخزن آخر الفترة', s.actual, 'الكمية × التكلفة'], ['المسحوبات', c.withdrawals, 'سحب من الخزائن', c.withdrawals > 0 ? 'red' : '']]
                .map(([t, v, h, cls]) => `<div class="rp-kpi ${cls || ''}"><span>${t}</span><b class="en-digit">${fmt(v)}</b><small>${h}</small></div>`).join('');

            const okDiff = Math.abs(s.diff) < .01;
            const flows = [['pur', 'مشتريات', 'pos', '', 3], ['pur_ret', 'مرتجع مشتريات للموردين', 'neg', '', 4], ['cogs', 'تكلفة البضاعة المباعة', 'neg', 'بالتكلفة وقت البيع', 5], ['sal_ret', 'مرتجع مبيعات', 'pos', '', 6],
                ['adj', 'تسويات وجرد', s.adj < 0 ? 'neg' : 'pos', '', 7], ['other', 'بضاعة من غير فاتورة', '', 'رصيد افتتاحي، أوامر توريد/صرف، تصنيع، دمج', 8]];
            const capRow = (t, a, b) => [t, a, b, b - a];
            $('secs').innerHTML = [
                sec('المخزن: من أول الفترة لآخرها', [['قيمة المخزن أول الفترة', s.start, 'total', 'بالتكلفة وقتها', 'i:2'],
                    ...flows.filter(f => f[0] !== 'other' || Math.abs(s.other) > .004).map(([k, l, cls, h, i]) => [l, s[k], 'sub ' + cls, h, 'i:' + i]),
                    ['المفروض آخر الفترة', s.computed, 'total'], ['الفعلي (الكمية × التكلفة)', s.actual, '', r.live ? 'دلوقتي' : 'من دفتر الحركات', 'i:11'],
                    ['الفرق', s.diff, okDiff ? 'pos' : 'neg', okDiff ? 'المخزن مقفول على الحركات' : 'أصناف اتباعت ورصيدها بالسالب / تكلفة اتعدلت يدوي / صنف محذوف', okDiff ? '' : 'i:9']]),
                sec('الأرباح في الفترة', [['صافي المبيعات', p.netSales, '', 'بعد المرتجعات', 'pl'], ['تكلفة المباع', -p.cogs, 'sub neg', 'بعد المرتجعات', 'pl'], ['ربح الأصناف', p.itemsProfit, 'pos', '', 'pl'],
                    Math.abs(p.deliveryIncome) > .004 && ['إيراد التوصيل', p.deliveryIncome, 'pos', '', 'pl'], ['مصروفات التشغيل', -p.nonCapitalExpenses, 'neg', '', 'exp'],
                    p.countShortage > .004 && ['عجز الجرد', -p.countShortage, 'neg', 'بالتكلفة', 'i:7'], p.countSurplus > .004 && ['زيادة الجرد', p.countSurplus, 'pos', 'بالتكلفة', 'i:7'],
                    ['صافي الربح', p.netProfit, 'final', '', 'pl']]),
                sec('الفلوس فين؟ (آخر الفترة)', [['النقدية (الدرج والخزائن)', cash.end, cash.end < 0 ? 'neg' : '', 'أول الفترة ' + fmt(cash.start), 'cash'],
                    ['العملاء عليهم', cu.end, '', 'أول الفترة ' + fmt(cu.start), 'cu'], ['علينا للموردين', -su.end, 'neg', 'أول الفترة ' + fmt(su.start), 'su'],
                    ['المخزن', s.actual, '', '', 'i:11'], ['رأس المال', c.end, 'total']]),
                sec('الخلاصة: كسبت ولا خسرت؟', [['التغير في رأس المال', c.change, 'final', won ? 'كسبت' : 'خسرت'], ['صافي الربح', c.profit, 'sub', '', 'pl'],
                    c.deposits > .004 && ['إيداعات (فلوس دخلت من برّه)', c.deposits, 'sub pos', '', 'safe'], c.withdrawals > .004 && ['مسحوبات', -c.withdrawals, 'sub neg', 'سحب من الخزائن', 'safe'],
                    c.capitalExpenses > .004 && ['مصروفات تأسيس', -c.capitalExpenses, 'sub neg', 'أصول مش خسارة', 'exp'],
                    Math.abs(c.stockDiff) > .004 && ['بضاعة اتباعت من رصيد بالسالب', c.stockDiff, 'sub', 'تكلفتها اتخصمت من الربح ولسه ما اتخصمتش من المخزن', 'i:9'],
                    Math.abs(c.goods) > .004 && ['بضاعة دخلت/خرجت من غير فاتورة', c.goods, 'sub', 'رصيد افتتاحي، أوامر توريد/صرف، تصنيع', 'i:8'],
                    c.external > .004 && ['خوارج اتباعت', c.external, 'sub', 'فلوس دخلت من غير تكلفة متسجلة'],
                    ['فرق مش متفسر', c.unexplained, Math.abs(c.unexplained) < .5 ? 'sub pos' : 'sub neg', Math.abs(c.unexplained) < .5 ? 'الحساب مقفول' : 'أرصدة أول مدة اتعدلت / فرق تكلفة مرتجع / فواتير بتاريخ قديم']],
                    table(['البند', 'أول الفترة', 'آخر الفترة', 'التغير'], [capRow('المخزن', s.start, s.actual), capRow('النقدية', cash.start, cash.end), capRow('العملاء (لينا)', cu.start, cu.end),
                        capRow('الموردين (علينا)', -su.start, -su.end)], capRow('رأس المال', c.start, c.end), 'capTable')),
            ].join('');

            const t = D.series.map(x => Date.parse(x[0] + 'T00:00'));
            NSChart($('chStock'), { t, v: D.series.map(x => x[1]), h: 210, fit: true, fmt: fmt });
            NSChart($('chCap'), { t, v: D.series.map(x => x[5]), h: 210, fit: true, fmt: fmt,
                extra: i => `<small>مخزن ${fmt(D.series[i][1])} · نقدية ${fmt(D.series[i][2])}</small><small>عملاء ${fmt(D.series[i][3])} · موردين ${fmt(D.series[i][4])}</small>` });
        }

        async function load(from, to) {
            ctrl && ctrl.abort();
            ctrl = new AbortController();
            document.body.classList.add('rp-loading');
            try {
                const res = await fetch('/api/reports/period-data?' + new URLSearchParams({ from: from || '', to: to || '' }), { headers: { Accept: 'application/json' }, signal: ctrl.signal });
                if (res.ok) {
                    D = await res.json();
                    $('dateFrom').value = D.range.from;
                    $('dateTo').value = D.range.to;
                    render();
                }
            } catch (e) {
                if (e.name !== 'AbortError') console.error(e);
            } finally {
                document.body.classList.remove('rp-loading');
            }
        }

        const toggle = r => {
            const nx = r.nextElementSibling;
            if (nx && nx.classList.contains('pr-detail')) { nx.remove(); r.classList.remove('open'); return; }
            const [k, a] = r.dataset.d.split(':');
            r.insertAdjacentHTML('afterend', `<div class="pr-detail">${DETAILS[k](+a)}</div>`);
            r.classList.add('open');
        };
        $('secs').addEventListener('click', e => { const r = e.target.closest('.rp-dd'); r && toggle(r); });
        $('secs').addEventListener('keydown', e => { const r = e.target.closest('.rp-dd'); if (r && e.key === 'Enter') toggle(r); });

        $('preset').onchange = function () {
            const n = new Date(), y = n.getFullYear(), m = n.getMonth();
            const map = { first: ['', ''], month: [new Date(y, m, 1), n], last: [new Date(y, m - 1, 1), new Date(y, m, 0)], d60: [new Date(n - 59 * 864e5), n], year: [new Date(y, 0, 1), n] };
            if (map[this.value]) load(...map[this.value].map(d => d ? iso(d) : ''));
        };
        ['dateFrom', 'dateTo'].forEach(id => $(id).onchange = () => { $('preset').value = 'custom'; load($('dateFrom').value, $('dateTo').value); });
        $('btnRefresh').onclick = () => load($('dateFrom').value, $('dateTo').value);
        document.addEventListener('keydown', e => { if (e.key === 'F2') { e.preventDefault(); $('btnRefresh').click(); } });
        $('btnPrint').onclick = () => D && NextStorePagePrint.print({
            title: 'تقرير الفترة', filters: `من ${D.range.from} إلى ${D.range.to}`,
            tables: [...document.querySelectorAll('#secs .rp-sec')].map(s => ({ caption: s.querySelector('h3').innerText, columns: ['البيان', 'القيمة'], foot: '',
                rows: [...s.querySelectorAll(':scope > .metric-row')].map(r => [r.querySelector('.metric-label').innerText.replace(/\s+/g, ' ').trim(), r.querySelector('.metric-value-box').innerText]) }))
                .concat(NextStorePagePrint.collectTables('#capTable').map(x => ({ ...x, caption: 'رأس المال أول وآخر الفترة' }))),
        });

        load();
    })();
    </script>
    @include('partials.page-print', ['page' => 'profit_report'])
    <script src="/js/nextstore-motion.js"></script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
