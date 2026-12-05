<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>كشف حساب مورد | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body.ns-erp { height: 100vh; overflow: hidden; display: flex; flex-direction: column; font-family: Cairo, Tahoma, sans-serif; }
        .en { font-family: Arial, sans-serif !important; direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums; }
        .ns-header { flex-wrap: wrap; }
        .sp-search { position: relative; width: 320px; }
        .sp-search .ns-control { width: 100%; padding-inline: 10px 44px; }
        .sp-search kbd { position: absolute; left: 8px; top: 9px; }
        .sp-results { display: none; position: absolute; top: calc(100% + 4px); inset-inline: 0; z-index: 50; max-height: 300px; overflow-y: auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; }
        .sp-results div { display: flex; justify-content: space-between; padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font-weight: 700; font-size: 13.5px; }
        .sp-results div.active, .sp-results div:hover { background: #f0faf4; }
        .sp-box { margin: 0 12px 8px; background: #fff; border: 1px solid #d5dde6; border-radius: 10px; }
        .sp-info { display: flex; align-items: center; gap: 22px; padding: 10px 16px; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; font-size: 13.5px; }
        .sp-info .nm { font-size: 18px; font-weight: 800; color: #17283d; }
        .sp-info span { color: #64748b; } .sp-info b { color: #1e293b; }
        .sp-bal { margin-inline-start: auto; text-align: left; }
        .sp-bal small { display: block; color: #64748b; font-weight: 700; }
        .sp-bal strong { font: 700 22px Arial, sans-serif; }
        .sp-kpis { display: grid; grid-template-columns: repeat(7, 1fr); }
        .sp-kpis div { padding: 8px 14px; border-inline-start: 1px solid #e2e8f0; }
        .sp-kpis div:first-child { border: 0; }
        .sp-kpis small { display: block; color: #64748b; font-weight: 700; font-size: 12px; }
        .sp-kpis b { font: 700 17px Arial, sans-serif; color: #1e293b; }
        .sp-kpis .last { background: #f8fafc; } .sp-kpis .last b { color: #17283d; }
        .sp-main { flex: 1; min-height: 0; margin: 0 12px 12px; background: #fff; border: 1px solid #d5dde6; border-radius: 10px; display: flex; flex-direction: column; }
        .sp-bar { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; }
        .sp-bar .ns-control { width: 130px; }
        .sp-bar .ns-action-btn.ic { width: 38px; padding: 0 !important; }
        .sp-tabs { display: flex; gap: 2px; padding: 0 12px; border-bottom: 1px solid #cbd5e1; background: #f8fafc; overflow-x: auto; }
        .sp-tabs button { border: 0; background: none; padding: 9px 14px; font-weight: 800; font-size: 13.5px; color: #475569; border-bottom: 2px solid transparent; white-space: nowrap; }
        .sp-tabs button.active { color: #119744; border-bottom-color: #119744; }
        .sp-tabs button em { font: normal 700 11px Arial, sans-serif; color: #64748b; margin-inline-start: 4px; }
        .sp-body { flex: 1; overflow: auto; }
        .ns-items-table { width: 100%; margin: 0; }
        .ns-items-table th, .ns-items-table td { text-align: center; }
        .ns-items-table td.t { text-align: right; }
        .ns-items-table td.en { width: 1%; white-space: nowrap; min-width: 110px; }
        .ns-items-table td small { color: #64748b; }
        .ns-items-table tr.open-row td { background: #f8fafc !important; font-weight: 800; }
        .ns-items-table tr.inv { cursor: pointer; }
        .sp-tag { display: inline-block; min-width: 70px; padding: 1px 8px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 12px; font-weight: 700; color: #334155; background: #fff; }
        .neg { color: #b91c1c; }
        .sp-empty { padding: 50px; text-align: center; color: #64748b; font-weight: 700; }
        .sp-more { display: block; margin: 10px auto; }
        .picker-row { cursor: pointer; } .picker-row.active > td { background: #dcfce7 !important; }
        @media (max-width: 1100px) { body.ns-erp { height: auto; overflow: auto; } .sp-kpis { grid-template-columns: repeat(4, 1fr); } .sp-search { width: 100%; } }
        @media print { .ns-header, .sp-bar, .sp-tabs, .modal, .sp-more { display: none !important; } body.ns-erp { height: auto; overflow: visible; } }
    </style>
    <link rel="stylesheet" href="/css/nextstore-statement.css?v={{ @filemtime(public_path('css/nextstore-statement.css')) }}">
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp st-page">

<div class="ns-header">
    <h1><i class="fas fa-file-invoice-dollar"></i> كشف حساب مورد</h1>
    <div class="sp-search">
        <input type="search" class="ns-control" id="sup-search" placeholder="بحث باسم المورد أو الكود أو التليفون" autocomplete="off">
        <kbd>F3</kbd>
        <div class="sp-results" id="sup-results"></div>
    </div>
    <button class="ns-action-btn" id="btn-picker"><i class="fas fa-list"></i> اختيار مورد (F2)</button>
    <div class="ms-auto d-flex gap-2 flex-wrap">
        <button class="ns-action-btn" id="btn-report"><i class="fas fa-money-bill-transfer"></i> تقرير الدفعات</button>
        <button class="ns-action-btn" id="btn-print"><i class="fas fa-print"></i> طباعة</button>
        <button class="ns-action-btn" id="btnExit"><i class="fas fa-sign-out-alt"></i> خروج (Esc)</button>
    </div>
</div>

<div class="sp-box">
    <div class="sp-info">
        <div class="nm" id="i-name">-</div>
        <div><span>الكود</span> <b class="en" id="i-code">-</b></div>
        <div><span>المسؤول</span> <b id="i-contact">-</b></div>
        <div><span>التليفون</span> <b class="en" id="i-phone">-</b></div>
        <div><span>العنوان</span> <b id="i-address">-</b></div>
        <div class="sp-acts">
            <button class="ns-action-btn primary-green" id="btn-pay"><i class="fas fa-arrow-up"></i> دفع للمورد (F4)</button>
            <button class="ns-action-btn" id="btn-collect"><i class="fas fa-arrow-down"></i> تحصيل من المورد</button>
            <button class="ns-action-btn" id="btn-settle"><i class="fas fa-scale-balanced"></i> تسوية</button>
            <button class="ns-action-btn" id="btn-edit"><i class="fas fa-pen"></i> تعديل البيانات</button>
        </div>
        <div class="sp-bal"><small id="i-bal-label">الرصيد الحالي</small><strong class="en" id="i-bal">0.00</strong></div>
    </div>
    <div class="sp-kpis">
        <div><small id="k-open-l">رصيد أول المدة</small><b class="en" id="k-open">0.00</b></div>
        <div><small>المشتريات</small><b class="en" id="k-pur">0.00</b></div>
        <div><small>المرتجعات</small><b class="en" id="k-ret">0.00</b></div>
        <div><small>المدفوع للمورد</small><b class="en" id="k-pay">0.00</b></div>
        <div><small>المقبوض من المورد</small><b class="en" id="k-col">0.00</b></div>
        <div><small>التسويات</small><b class="en" id="k-set">0.00</b></div>
        <div class="last"><small id="k-bal-l">الرصيد</small><b class="en" id="k-bal">0.00</b></div>
    </div>
</div>

<div class="sp-main">
    <div class="sp-bar">
        <span class="fw-bold text-muted">من</span>
        <button class="ns-action-btn ic" id="prevDay" title="اليوم السابق"><i class="fas fa-chevron-right"></i></button>
        <input type="date" class="ns-control" id="from">
        <span class="fw-bold text-muted">إلى</span>
        <input type="date" class="ns-control" id="to">
        <button class="ns-action-btn ic" id="nextDay" title="اليوم التالي"><i class="fas fa-chevron-left"></i></button>
        <button class="ns-action-btn" id="btn-all">كل الفترة</button>
        <input type="text" class="ns-control ms-auto" id="row-search" placeholder="فلترة السطور (رقم/بيان/مستخدم)" style="width:240px">
    </div>
    <div class="sp-tabs" id="tabs">
        <button data-tab="statement" class="active">كشف الحساب<em id="c-statement"></em></button>
        <button data-tab="orders">فواتير الشراء<em id="c-orders"></em></button>
        <button data-tab="items">الأصناف<em id="c-items"></em></button>
        <button data-tab="returns">المرتجعات<em id="c-returns"></em></button>
        <button data-tab="payments">الدفعات والتحصيل<em id="c-payments"></em></button>
        <button data-tab="settlements">التسويات<em id="c-settlements"></em></button>
        <button data-tab="notes">الملحوظات<em id="c-notes"></em></button>
    </div>
    <div class="sp-body" id="tab-body"></div>
</div>

{{-- اختيار المورد F2 --}}
<div class="modal" id="pickerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <div class="modal-header ns-modal-header py-2"><h6 class="modal-title fw-bold m-0">اختيار المورد (F2)</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body p-3">
            <input type="search" class="form-control fw-bold mb-2" id="picker-search" placeholder="الاسم أو الكود أو التليفون — الأسهم ثم Enter" autocomplete="off">
            <div style="max-height:360px;overflow:auto">
                <table class="ns-items-table table mb-0"><thead><tr><th>كود</th><th>المورد</th><th>المسؤول</th><th>التليفون</th><th>الرصيد</th></tr></thead><tbody id="picker-body"></tbody></table>
            </div>
        </div>
    </div></div>
</div>

{{-- دفعة / تحصيل --}}
<div class="modal" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="payment-form">
        <div class="modal-header ns-modal-header py-2"><h6 class="modal-title fw-bold m-0" id="pay-title">دفعة للمورد</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body p-3">
            <label class="form-label fw-bold" id="pay-amount-l">المبلغ</label>
            <input type="text" inputmode="decimal" class="form-control form-control-lg text-center en num mb-3" id="pay-amount" placeholder="0.00" required>
            <div class="row g-2">
                <div class="col-6"><label class="form-label fw-bold" id="pay-method-l">من</label>
                    <select class="form-select fw-bold" id="pay-method">@foreach (\App\Support\Safe::options() as $p)<option value="{{ $p['value'] }}">{{ $p['label'] }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label fw-bold">التاريخ</label><input type="date" class="form-control" id="pay-date" required></div>
                <div class="col-12"><label class="form-label fw-bold">البيان</label><input type="text" class="form-control" id="pay-note" placeholder="مثال: دفعة تحت الحساب"></div>
            </div>
        </div>
        <div class="modal-footer justify-content-between"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><button type="submit" class="btn btn-success px-4" id="pay-submit">حفظ (Enter)</button></div>
    </form></div>
</div>

{{-- تعديل بيانات المورد --}}
<div class="modal" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="edit-form">
        <div class="modal-header ns-modal-header py-2"><h6 class="modal-title fw-bold m-0">تعديل بيانات المورد</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body p-3 row g-2">
            <div class="col-12"><label class="form-label fw-bold">اسم الشركة</label><input type="text" class="form-control" id="e-company" required></div>
            <div class="col-12"><label class="form-label fw-bold">المسؤول</label><input type="text" class="form-control" id="e-contact" required></div>
            <div class="col-6"><label class="form-label fw-bold">التليفون</label><input type="text" class="form-control en num" id="e-phone"></div>
            <div class="col-6"><label class="form-label fw-bold">العنوان</label><input type="text" class="form-control" id="e-address"></div>
        </div>
        <div class="modal-footer justify-content-between"><button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button><span><a class="btn btn-light border me-1" id="e-all">كل البيانات</a><button type="submit" class="btn btn-success px-4">حفظ</button></span></div>
    </form></div>
</div>

{{-- تسوية --}}
<div class="modal" id="settleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm"><form class="modal-content" id="settle-form">
        <div class="modal-header ns-modal-header py-2"><h6 class="modal-title fw-bold m-0">تسوية حساب المورد</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body p-3">
            <label class="form-label fw-bold small">القيمة</label><input type="text" inputmode="decimal" class="form-control text-center en num mb-2" id="settle-amount" required>
            <label class="form-label fw-bold small">النوع</label>
            <select class="form-select fw-bold mb-2" id="settle-direction"><option value="debit">خصم من مستحقات المورد (لصالحنا)</option><option value="credit">إضافة لمستحقات المورد (علينا)</option></select>
            <label class="form-label fw-bold small">السبب</label><input type="text" class="form-control mb-3" id="settle-note" placeholder="خصم مسموحات أو فرق حساب" required>
            <button type="submit" class="btn btn-success w-100">حفظ التسوية</button>
        </div>
    </form></div>
</div>

<script src="/vendor/jquery/jquery-3.6.0.min.js"></script>
<script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/js/nextstore-search.js"></script>
<script>
(() => {
    'use strict';
    const $id = id => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const modal = id => bootstrap.Modal.getOrCreateInstance($id(id));
    const LIMIT = 300;

    let suppliers = @json($initialSuppliers ?? []);
    let invoices = @json($initialPurchaseInvoices ?? []);
    let accountData = @json((object) ($initialAccountData ?? []));
    let active = suppliers.find(s => s.id === @json($activeId ?? null)) || null;
    let tab = 'statement', from = '', to = '', rowQuery = '', showAll = false, payType = 'payment';
    let pickerList = [], pickerIdx = 0, searchList = [], searchIdx = -1;

    const digits = v => String(v ?? '').replace(/[٠-٩۰-۹]/g, d => '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'.indexOf(d) % 10).replace(/٫/g, '.').replace(/٬/g, '');
    const esc = v => $('<div>').text(digits(v)).html();
    const num = v => { const n = Number(digits(v).replace(/,/g, '').trim()); return Number.isFinite(n) ? n : 0; };
    const money = v => Math.abs(num(v)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const side = v => (v >= 0 ? 'علينا ' : 'لنا ') + money(v);
    const iso = d => new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Cairo' }).format(d);
    const today = () => iso(new Date());
    const shiftDay = (v, n) => { const d = new Date((v || today()) + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };
    const dd = v => String(v || '').replace(/-/g, '/');
    const cell = v => (v ? money(v) : '');

    document.addEventListener('input', e => { if (e.target.matches('.num,#sup-search,#picker-search')) { const c = digits(e.target.value); if (c !== e.target.value) e.target.value = c; } });

    // ---- الحركات: كل سطر ليه دائن (بيزوّد اللي علينا) ومدين (بيقلله) ----
    function entries() {
        if (!active) return [];
        const st = accountData[active.id] || { entries: [] };
        const inv = invoices.map(i => ({ id: i.id, invoiceId: i.id, type: 'purchase', reference: i.paperNumber, date: i.date, amount: num(i.total), paid: num(i.paid), items: i.items || [], itemCount: i.productCount, note: i.notes, user: i.user, shiftOpen: i.shiftOpen }));
        return [...inv, ...st.entries].sort((a, b) => String(a.date).localeCompare(String(b.date)) || (a.type !== 'purchase') - (b.type !== 'purchase'));
    }
    function sides(e) {
        const v = num(e.amount);
        if (e.type === 'purchase') return [v, num(e.paid)];
        if (e.type === 'return') return [num(e.cashRefund), v]; // المرتجع النقدي = المورد رجّع فلوس، فالحساب بيقل بالمخصوم بس
        if (e.type === 'payment') return [0, v];
        if (e.type === 'collection') return [v, 0];
        if (e.type === 'settlement') return e.direction === 'debit' ? [0, v] : [v, 0];
        return [0, 0];
    }
    const delta = e => { const [cr, dr] = sides(e); return cr - dr; };
    const opening = () => num((accountData[active?.id] || {}).openingBalance);
    const inPeriod = e => (!from || e.date >= from) && (!to || e.date <= to);
    const startBalance = all => opening() + all.filter(e => from && e.date < from).reduce((s, e) => s + delta(e), 0);
    function matches(e) {
        const q = digits(rowQuery).toLocaleLowerCase('ar').trim();
        return !q || `${e.reference || ''} ${e.note || ''} ${e.method || ''} ${e.user || ''} ${(e.items || []).map(i => i.name).join(' ')}`.toLocaleLowerCase('ar').includes(q);
    }
    function totals(all) {
        const list = all.filter(inPeriod), sum = (f, t) => list.filter(e => t.includes(e.type)).reduce((s, e) => s + f(e), 0);
        const t = {
            start: startBalance(all),
            purchases: sum(e => num(e.amount), ['purchase']),
            returns: sum(e => num(e.amount), ['return']),
            payments: sum(e => (e.type === 'purchase' ? num(e.paid) : num(e.amount)), ['purchase', 'payment']),
            collections: sum(e => (e.type === 'return' ? num(e.cashRefund) : num(e.amount)), ['collection', 'return']),
            settlements: sum(e => (e.direction === 'debit' ? -1 : 1) * num(e.amount), ['settlement']),
        };
        t.balance = t.start + t.purchases - t.returns - t.payments + t.collections + t.settlements;
        return t;
    }

    // ---- العرض ----
    function table(head, rows, empty, open = '') {
        if (!rows.length && !open) return `<div class="sp-empty">${empty}</div>`;
        const cut = !showAll && rows.length > LIMIT;
        return `<table class="ns-items-table table"><thead><tr>${head.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${open}${(cut ? rows.slice(0, LIMIT) : rows).join('')}</tbody></table>`
            + (cut ? `<button class="ns-action-btn sp-more" id="btn-more">عرض الكل (${rows.length.toLocaleString('en-US')} سطر)</button>` : '');
    }
    const TAGS = { purchase: 'فاتورة شراء', return: 'مرتجع', payment: 'دفعة للمورد', collection: 'تحصيل', settlement: 'تسوية', note: 'ملحوظة' };
    const tag = t => `<span class="sp-tag">${TAGS[t] || 'حركة'}</span>`;

    const views = {
        statement(all, list) {
            let run = startBalance(all);
            const open = `<tr class="open-row"><td class="en">${from ? dd(from) : ''}</td><td></td><td class="t">${from ? 'رصيد سابق' : 'رصيد أول المدة'}</td><td></td><td></td><td class="en">${side(run)}</td></tr>`;
            const rows = [];
            list.filter(e => e.type !== 'note').forEach(e => {
                const [cr, dr] = sides(e); run += cr - dr;
                if (!matches(e)) return;
                const desc = e.type === 'purchase' ? (dr ? `مدفوع في الفاتورة ${money(dr)}` : 'آجل') : e.type === 'return' && cr ? `نقدي ${money(cr)}` : (e.method && e.type !== 'settlement' ? e.method : '');
                rows.push(`<tr class="${e.invoiceId ? 'inv' : ''}" data-inv="${esc(e.invoiceId || '')}"><td class="en">${dd(e.date)}</td><td class="en">${esc(e.reference || '')}</td><td class="t">${tag(e.type)} <small>${esc([desc, e.note].filter(Boolean).join(' · '))}</small></td><td class="en">${cell(dr)}</td><td class="en">${cell(cr)}</td><td class="en ${run < 0 ? 'neg' : ''}">${side(run)}</td></tr>`);
            });
            return table(['التاريخ', 'المستند', 'البيان', 'مدين (سداد/مرتجع)', 'دائن (مشتريات/تحصيل)', 'الرصيد'], rows, '', open);
        },
        orders: (a, l) => table(['م', 'رقم الفاتورة', 'التاريخ', 'الأصناف', 'الإجمالي', 'المدفوع', 'الآجل', 'المستخدم'], l.filter(e => e.type === 'purchase' && matches(e)).map((e, i) =>
            `<tr class="inv" data-inv="${esc(e.invoiceId)}" title="دبل كليك لفتح الفاتورة"><td class="en">${i + 1}</td><td class="en">${esc(e.reference)}</td><td class="en">${dd(e.date)}</td><td class="en">${num(e.itemCount || e.items.length)}</td><td class="en">${money(e.amount)}</td><td class="en">${money(e.paid)}</td><td class="en">${money(Math.max(0, e.amount - e.paid))}</td><td>${esc(e.user)}</td></tr>`), 'مفيش فواتير شراء في الفترة دي'),
        items: (a, l) => table(['التاريخ', 'رقم الفاتورة', 'الصنف', 'الكمية', 'الوحدة', 'سعر الشراء', 'الإجمالي'], l.filter(e => e.type === 'purchase').flatMap(e => e.items.filter(it => matches({ reference: e.reference, note: it.name })).map(it =>
            `<tr><td class="en">${dd(e.date)}</td><td class="en">${esc(e.reference)}</td><td class="t">${esc(it.name)}</td><td class="en">${num(it.quantity)}</td><td>${esc(it.unit)}</td><td class="en">${money(it.cost)}</td><td class="en">${money(num(it.quantity) * num(it.cost))}</td></tr>`)), 'مفيش أصناف في الفترة دي'),
        returns: (a, l) => table(['م', 'رقم المرتجع', 'التاريخ', 'البيان', 'القيمة', 'نقدي', 'من الحساب'], l.filter(e => e.type === 'return' && matches(e)).map((e, i) =>
            `<tr><td class="en">${i + 1}</td><td class="en">${esc(e.reference)}</td><td class="en">${dd(e.date)}</td><td class="t">${esc(e.note)}</td><td class="en">${money(e.amount)}</td><td class="en">${cell(e.cashRefund)}</td><td class="en">${cell(e.accountDeduction)}</td></tr>`), 'مفيش مرتجعات في الفترة دي'),
        payments: (a, l) => table(['م', 'رقم السند', 'التاريخ', 'النوع', 'من / إلى', 'البيان', 'المبلغ'], l.filter(e => (e.type === 'payment' || e.type === 'collection') && matches(e)).map((e, i) =>
            `<tr><td class="en">${i + 1}</td><td class="en">${esc(e.reference)}</td><td class="en">${dd(e.date)}</td><td>${tag(e.type)}</td><td>${esc(e.method || '')}</td><td class="t">${esc(e.note)}</td><td class="en">${money(e.amount)}</td></tr>`), 'مفيش دفعات في الفترة دي'),
        settlements: (a, l) => table(['م', 'التاريخ', 'النوع', 'البيان', 'القيمة'], l.filter(e => e.type === 'settlement' && matches(e)).map((e, i) =>
            `<tr><td class="en">${i + 1}</td><td class="en">${dd(e.date)}</td><td>${e.direction === 'debit' ? 'خصم لصالحنا' : 'إضافة علينا'}</td><td class="t">${esc(e.note)}</td><td class="en">${money(e.amount)}</td></tr>`), 'مفيش تسويات في الفترة دي'),
        notes: (a, l) => `<div class="p-2 text-start"><button class="ns-action-btn primary-green" id="btn-add-note"><i class="fas fa-plus"></i> ملحوظة جديدة</button></div>` + table(['م', 'التاريخ', 'الملحوظة', 'المستخدم'], l.filter(e => e.type === 'note' && matches(e)).map((e, i) =>
            `<tr><td class="en">${i + 1}</td><td class="en">${dd(e.date)}</td><td class="t">${esc(e.note)}</td><td>${esc(e.user)}</td></tr>`), 'مفيش ملحوظات'),
    };

    function render() {
        if (!active) { $id('tab-body').innerHTML = '<div class="sp-empty">مفيش موردين مسجلين</div>'; return; }
        const all = entries(), list = all.filter(inPeriod), t = totals(all);
        const s = active, real = all.reduce((x, e) => x + delta(e), opening());
        $id('i-name').textContent = s.company || s.contact || '-';
        $id('i-code').textContent = s.code || '-';
        $id('i-contact').textContent = s.contact || '-';
        $id('i-phone').textContent = s.phone || '-';
        $id('i-address').textContent = s.address || '-';
        $id('i-bal-label').textContent = real >= 0 ? 'الرصيد الحالي (علينا للمورد)' : 'الرصيد الحالي (لنا عند المورد)';
        $id('i-bal').textContent = money(real); $id('i-bal').classList.toggle('neg', real < 0);
        $id('k-open-l').textContent = from ? 'رصيد سابق' : 'رصيد أول المدة';
        [['k-open', t.start], ['k-pur', t.purchases], ['k-ret', t.returns], ['k-pay', t.payments], ['k-col', t.collections], ['k-set', t.settlements]].forEach(([k, v]) => ($id(k).textContent = (v < 0 ? '-' : '') + money(v)));
        $id('k-bal').textContent = side(t.balance);
        $id('k-bal-l').textContent = from || to ? 'رصيد آخر الفترة' : 'الرصيد';
        const cnt = f => (n => (n ? n.toLocaleString('en-US') : ''))(list.filter(f).length);
        $id('c-statement').textContent = cnt(e => e.type !== 'note');
        $id('c-orders').textContent = cnt(e => e.type === 'purchase');
        $id('c-items').textContent = (n => n || '')(list.filter(e => e.type === 'purchase').reduce((x, e) => x + e.items.length, 0));
        $id('c-returns').textContent = cnt(e => e.type === 'return');
        $id('c-payments').textContent = cnt(e => e.type === 'payment' || e.type === 'collection');
        $id('c-settlements').textContent = cnt(e => e.type === 'settlement');
        $id('c-notes').textContent = cnt(e => e.type === 'note');
        $id('btn-edit').disabled = !!s.isCash;
        $id('tab-body').innerHTML = views[tab](all, list);
    }

    // ---- تحميل مورد (بياناته هو بس) ----
    async function load(id) {
        $id('tab-body').innerHTML = '<div class="sp-empty">جاري التحميل...</div>';
        try {
            const r = await fetch('/api/suppliers/show-bootstrap?supplier=' + encodeURIComponent(id), { headers: { Accept: 'application/json' } });
            const d = await r.json();
            suppliers = d.initialSuppliers || suppliers; invoices = d.initialPurchaseInvoices || []; accountData = d.initialAccountData || {};
            active = suppliers.find(s => s.id === d.activeId) || active;
        } catch (e) { Swal.fire('تعذر تحميل حساب المورد', '', 'error'); }
        render();
    }
    function choose(s) {
        if (!s) return;
        const q = new URLSearchParams(location.search); q.set('supplier', s.id); q.delete('code');
        history.replaceState(null, '', `${location.pathname}?${q}`);
        $id('sup-search').value = ''; $id('sup-results').style.display = 'none'; showAll = false;
        active = s; load(s.id);
    }
    const supKey = s => ({ code: s.code, name: s.company || s.contact, phones: [s.phone, s.contact] });
    const findSup = q => { q = digits(q).toLocaleLowerCase('ar').trim(); return NSSearch.sort(suppliers.filter(s => `${s.code} ${s.company} ${s.contact} ${s.phone}`.toLocaleLowerCase('ar').includes(q)), q, supKey); };
    const signed = s => (s.balanceType === 'debit' ? -1 : 1) * num(s.balance);

    // ---- اختيار المورد F2 ----
    function renderPicker() {
        pickerList = findSup($id('picker-search').value); pickerIdx = 0;
        $id('picker-body').innerHTML = pickerList.map((s, i) => `<tr class="picker-row ${i ? '' : 'active'}" data-i="${i}"><td class="en">${esc(s.code)}</td><td class="t">${esc(s.company || s.contact)}</td><td>${esc(s.contact || '')}</td><td class="en">${esc(s.phone || '')}</td><td class="en ${signed(s) < 0 ? 'neg' : ''}">${side(signed(s))}</td></tr>`).join('') || '<tr><td colspan="5" class="sp-empty">مفيش مورد بالاسم ده</td></tr>';
    }
    function openPicker() { $id('picker-search').value = ''; renderPicker(); modal('pickerModal').show(); setTimeout(() => $id('picker-search').focus(), 150); }
    $id('picker-search').addEventListener('input', renderPicker);
    $id('pickerModal').addEventListener('keydown', e => {
        const rows = $id('picker-body').querySelectorAll('.picker-row'); if (!rows.length) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault(); pickerIdx = Math.max(0, Math.min(rows.length - 1, pickerIdx + (e.key === 'ArrowDown' ? 1 : -1)));
            rows.forEach((r, i) => r.classList.toggle('active', i === pickerIdx)); rows[pickerIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') { e.preventDefault(); modal('pickerModal').hide(); choose(pickerList[pickerIdx]); }
    });
    $id('picker-body').addEventListener('click', e => { const r = e.target.closest('.picker-row'); if (r) { modal('pickerModal').hide(); choose(pickerList[+r.dataset.i]); } });

    // ---- البحث السريع F3 ----
    const search = $id('sup-search'), results = $id('sup-results');
    search.addEventListener('input', () => {
        searchList = findSup(search.value).slice(0, 50); searchIdx = searchList.length ? 0 : -1;
        results.innerHTML = searchList.map((s, i) => `<div class="${i ? '' : 'active'}" data-i="${i}"><span>${esc(s.company || s.contact)}</span><span class="en text-muted">${esc(s.code)}</span></div>`).join('') || '<div>مفيش نتايج</div>';
        results.style.display = search.value.trim() ? 'block' : 'none';
    });
    search.addEventListener('keydown', e => {
        const items = results.querySelectorAll('[data-i]'); if (!items.length) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); searchIdx = Math.max(0, Math.min(items.length - 1, searchIdx + (e.key === 'ArrowDown' ? 1 : -1))); items.forEach((r, i) => r.classList.toggle('active', i === searchIdx)); }
        else if (e.key === 'Enter' && searchIdx >= 0) { e.preventDefault(); choose(searchList[searchIdx]); }
    });
    results.addEventListener('click', e => { const r = e.target.closest('[data-i]'); if (r) choose(searchList[+r.dataset.i]); });
    document.addEventListener('mousedown', e => { if (!e.target.closest('.sp-search')) results.style.display = 'none'; });

    // ---- الفلاتر والتبويبات ----
    const setRange = (f, t) => { from = f; to = t; $id('from').value = f; $id('to').value = t; showAll = false; render(); };
    const day = n => { const d = shiftDay(to || from || today(), n); setRange(d, d); };
    $id('prevDay').onclick = () => day(-1); $id('nextDay').onclick = () => day(1);
    $id('btn-all').onclick = () => setRange('', '');
    $id('from').addEventListener('change', () => { const f = $id('from').value; setRange(f, to && to < f ? f : to); });
    $id('to').addEventListener('change', () => setRange(from, $id('to').value));
    $id('row-search').addEventListener('input', e => { rowQuery = e.target.value; render(); });
    $id('tabs').addEventListener('click', e => {
        const b = e.target.closest('button'); if (!b) return;
        tab = b.dataset.tab; showAll = false;
        $id('tabs').querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b)); render();
    });
    $id('tab-body').addEventListener('click', e => {
        if (e.target.closest('#btn-more')) { showAll = true; render(); }
        if (e.target.closest('#btn-add-note')) addNote();
    });
    $id('tab-body').addEventListener('dblclick', e => {
        const r = e.target.closest('tr.inv'); if (!r) return;
        const inv = invoices.find(i => i.id === r.dataset.inv);
        if (!inv) return;
        if (!inv.shiftOpen) return Swal.fire('التعديل غير متاح', 'ما ينفعش تتعدل الفاتورة بعد قفل الوردية اللي اتسجلت فيها.', 'warning');
        location.href = `/purchases/create?edit=${encodeURIComponent(inv.id)}`;
    });

    // ---- الحركات (نفس الـ API) ----
    async function saveTx(body) {
        const r = await fetch('/api/suppliers/transactions/save', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ supplierId: active.id, ...body }) });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(d.message || 'تعذر الحفظ');
        (accountData[active.id] = accountData[active.id] || { openingBalance: active.openingBalance, entries: [] }).entries.push(d.entry);
        if (d.supplierBalance !== undefined) { active.balance = d.supplierBalance; active.balanceType = d.supplierBalanceType; }
        render();
        return d;
    }
    function needSupplier() { if (active && !active.isCash) return true; Swal.fire('اختار مورد', 'اختار مورد مسجّل الأول (F2).', 'info'); return false; }
    function openPay(type) {
        if (!needSupplier()) return;
        payType = type; $id('payment-form').reset(); $id('pay-date').value = today();
        const col = type === 'collection';
        $id('pay-title').textContent = col ? 'تحصيل من المورد' : 'دفعة للمورد';
        $id('pay-amount-l').textContent = col ? 'المبلغ المحصّل' : 'المبلغ المدفوع';
        $id('pay-method-l').textContent = col ? 'يدخل في' : 'يتدفع من';
        modal('paymentModal').show(); setTimeout(() => $id('pay-amount').focus(), 150);
    }
    $id('payment-form').addEventListener('submit', async e => {
        e.preventDefault();
        const v = num($id('pay-amount').value);
        if (v <= 0) return Swal.fire('المبلغ غلط', 'اكتب مبلغ أكبر من صفر.', 'warning');
        const btn = $id('pay-submit'); btn.disabled = true;
        try {
            await saveTx({ type: payType, amount: v, method: $id('pay-method').value, date: $id('pay-date').value || today(), note: $id('pay-note').value.trim() });
            modal('paymentModal').hide();
            Swal.fire({ title: payType === 'collection' ? 'اتسجل التحصيل' : 'اتسجلت الدفعة', icon: 'success', timer: 1100, showConfirmButton: false });
        } catch (err) { Swal.fire('تعذر الحفظ', err.message, 'error'); } finally { btn.disabled = false; }
    });
    $id('btn-settle').onclick = () => { if (!needSupplier()) return; $id('settle-form').reset(); modal('settleModal').show(); setTimeout(() => $id('settle-amount').focus(), 150); };
    $id('settle-form').addEventListener('submit', async e => {
        e.preventDefault();
        const v = num($id('settle-amount').value); if (v <= 0) return;
        try {
            await saveTx({ type: 'settlement', direction: $id('settle-direction').value, amount: v, date: today(), note: $id('settle-note').value.trim() });
            modal('settleModal').hide(); Swal.fire({ title: 'اتسجلت التسوية', icon: 'success', timer: 1100, showConfirmButton: false });
        } catch (err) { Swal.fire('خطأ', err.message, 'error'); }
    });
    async function addNote() {
        if (!needSupplier()) return;
        const r = await Swal.fire({ title: 'ملحوظة على حساب المورد', input: 'textarea', showCancelButton: true, confirmButtonText: 'حفظ', cancelButtonText: 'إلغاء' });
        if (r.isConfirmed && String(r.value || '').trim()) saveTx({ type: 'note', amount: 0, date: today(), note: String(r.value).trim() }).catch(err => Swal.fire('خطأ', err.message, 'error'));
    }
    $id('btn-edit').onclick = () => {
        if (!needSupplier()) return;
        $id('e-company').value = active.company || ''; $id('e-contact').value = active.contact || ''; $id('e-phone').value = active.phone || ''; $id('e-address').value = active.address || '';
        $id('e-all').href = `/suppliers?edit=${encodeURIComponent(active.id)}`;
        modal('editModal').show(); setTimeout(() => $id('e-company').select(), 200);
    };
    $id('edit-form').addEventListener('submit', async e => {
        e.preventDefault();
        try {
            const r = await fetch('/api/suppliers/save', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ id: active.id, code: active.code, company: $id('e-company').value.trim(), contact: $id('e-contact').value.trim(), phone: digits($id('e-phone').value.trim()), address: $id('e-address').value.trim() }) });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(d.message || 'تعذر تحديث بيانات المورد');
            if (d.suppliers) suppliers = d.suppliers;
            active = suppliers.find(s => s.id === active.id) || d.supplier || active;
            modal('editModal').hide(); render();
            Swal.fire({ title: 'اتحفظ', icon: 'success', timer: 1000, showConfirmButton: false });
        } catch (err) { Swal.fire('خطأ', err.message, 'error'); }
    });

    $id('btn-pay').onclick = () => openPay('payment');
    $id('btn-collect').onclick = () => openPay('collection');
    $id('btn-picker').onclick = openPicker;
    $id('btn-report').onclick = () => active && (location.href = `/suppliers/payments?supplier=${encodeURIComponent(active.id)}&from=show`);
    $id('btn-print').onclick = () => NextStorePagePrint.print();
    document.addEventListener('keydown', e => {
        if (document.querySelector('.modal.show') || Swal.isVisible()) return;
        if (e.key === 'F2') { e.preventDefault(); openPicker(); }
        else if (e.key === 'F3') { e.preventDefault(); search.focus(); search.select(); }
        else if (e.key === 'F4') { e.preventDefault(); openPay('payment'); }
    });

    render();
    const act = new URLSearchParams(location.search).get('action');
    if (act === 'payment' || act === 'collection') setTimeout(() => openPay(act), 250);
})();
</script>
@include('partials.page-print', ['page' => 'supplier_statement'])
<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
</body>
</html>
