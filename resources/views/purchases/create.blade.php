<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>فاتورة مشتريات | NextStore SaaS</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { height: 100vh; margin: 0; display: flex; flex-direction: column; overflow: hidden; background: #eef2f5; font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif; }
        .en { direction: ltr; unicode-bidi: plaintext; }
        .bar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; background: #fff; border: 1px solid #d5dde6; border-radius: 10px; margin: 10px 12px 0; padding: 8px 14px; }
        .bar h5 { margin: 0; font-weight: 600; color: #17283d; }
        .bar label { font-size: 12px; font-weight: 500; color: #64748b; margin: 0 0 2px; display: block; }
        .bar .form-control, .bar .form-select { height: 34px; font-weight: 500; }
        .sup-box { flex: 1; min-width: 260px; display: flex; align-items: center; gap: 10px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 5px 12px; cursor: pointer; background: #f8fafc; }
        .sup-box.ok { background: #ecfdf3; border-color: #86d6a5; }
        .sup-box .pick { border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 3px 10px; font-weight: 600; font-size: 13px; color: #1e293b; }
        .sup-box .bal { font-weight: 600; font-size: 13px; }
        .side .row-s.sep { border-top: 1px solid #e2e8f0; padding-top: 8px; }
        kbd { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 0 5px; }
        .work { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr 300px; gap: 10px; padding: 10px 12px; }
        .card-box { background: #fff; border: 1px solid #d5dde6; border-radius: 10px; display: flex; flex-direction: column; min-height: 0; }
        .search-wrap { position: relative; padding: 10px; border-bottom: 1px solid #e2e8f0; }
        .results { position: absolute; z-index: 20; inset-inline: 10px; top: 56px; max-height: 360px; overflow-y: auto; background: #fff; border: 1px solid #94a3b8; border-radius: 8px; display: none; box-shadow: 0 8px 20px rgba(15,23,42,.12); }
        /* نتايج البحث جدول: كل معلومة في عمودها من غير ما حاجة تدخل على حاجة */
        .gt { display: grid; align-items: center; column-gap: 10px; padding: 7px 12px; border-bottom: 1px solid #eef2f6; font-weight: 500; font-size: 13.5px; }
        .gt > span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .gt > .n { direction: ltr; text-align: center; }
        .gt.hd { position: sticky; top: 0; z-index: 1; background: #e9edf2; color: #475569; font-size: 12px; font-weight: 600; padding: 6px 12px; }
        .gt.hd > span { text-align: center; } .gt.hd > span:first-child, .gt.hd > .s { text-align: start; }
        [data-i].gt { cursor: pointer; } [data-i].gt.on, [data-i].gt:hover { background: #dcfce7; }
        .results .gt { grid-template-columns: minmax(150px, 1fr) 130px 70px 90px 90px; }
        #supList .gt { grid-template-columns: 64px minmax(140px, 1fr) 130px 130px; }
        .gt .d { color: #dc2626; } .gt .c { color: #119744; } .gt .z { color: #94a3b8; } /* أحمر = عليك فلوس له، أخضر = ليك فلوس عنده */
        .gt .hint { display: inline-block; margin-inline-start: 5px; padding: 0 5px; border-radius: 4px; font: 700 10.5px Cairo, sans-serif; background: currentColor; }
        .gt .d .hint { background: #fee2e2; color: #b91c1c; } .gt .c .hint { background: #dcfce7; color: #0d7a36; }
        .gt .neg { color: #dc2626; }
        .tbl-wrap { flex: 1; overflow: auto; }
        table { width: 100%; }
        thead th { position: sticky; top: 0; background: #e9edf2; color: #334155; font-size: 13px; padding: 8px; text-align: center; border-bottom: 1px solid #cbd5e1; z-index: 2; }
        tbody td { padding: 5px 6px; text-align: center; border-bottom: 1px solid #e2e8f0; font-size: 14px; font-weight: 600; }
        tbody td input { height: 32px; text-align: center; font-weight: 500; }
        .side { padding: 12px; gap: 8px; display: flex; flex-direction: column; overflow-y: auto; }
        .side .row-s { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-weight: 500; font-size: 14px; }
        .side .row-s input, .side .row-s select { width: 150px; height: 32px; font-weight: 500; text-align: center; text-align-last: center; padding: 2px 8px; }
        .side .row-s .disc { display: flex; width: 150px; } .side .row-s .disc input { width: auto; flex: 1; min-width: 0; border-radius: 0 6px 6px 0; } .side .row-s .disc select { width: 52px; padding: 2px; border-radius: 6px 0 0 6px; border-inline-start: 0; }
        tbody tr.done td { background: #f3fbf6; } tbody tr.done td:first-child { color: #119744; }
        .total { background: #17283d; color: #fff; border-radius: 8px; padding: 8px 12px; font-size: 20px; font-weight: 600; display: flex; justify-content: space-between; }
        .btn-save { height: 44px; font-weight: 600; font-size: 16px; }
        .hint { font-size: 12px; color: #64748b; padding: 0 14px 8px; }
        #supOverlay { position: fixed; inset: 0; background: rgba(15, 23, 42, .45); display: none; align-items: center; justify-content: center; z-index: 50; }
        #supOverlay .box { width: min(680px, 94vw); background: #fff; border-radius: 10px; overflow: hidden; }
        #supList { max-height: 340px; overflow-y: auto; }
        #supList .empty { padding: 14px; text-align: center; color: #64748b; font-weight: 500; }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">

<div class="bar">
    <h5><i class="fas fa-cart-plus text-success me-2"></i>فاتورة مشتريات</h5>
    <div><label>رقم الفاتورة</label><span class="en fw-bold text-danger" id="codeLbl">#{{ $initialNextCode }}</span></div>
    <div><label>رقم فاتورة المورد (أرقام فقط)</label><input class="form-control en" id="paperNo" inputmode="numeric" maxlength="20" style="width:150px"></div>
    <div><label>التاريخ</label><input type="date" class="form-control en" id="invDate" style="width:150px"></div>
    <div class="sup-box" id="supBox" title="F2"><i class="fas fa-truck-field text-secondary fs-5"></i>
        <div class="flex-grow-1"><small class="text-muted d-block fw-bold" style="font-size:11px">المورد (اضغط F2)</small><b id="supName">اختر المورد...</b></div>
        <span class="bal" id="supBal"></span><span class="pick">اختيار (F2)</span></div>
    <button class="btn btn-light border fw-bold ms-auto" id="btnExit"><i class="fas fa-sign-out-alt me-1"></i> خروج (Esc)</button>
</div>

<div class="work">
    <div class="card-box">
        <div class="search-wrap">
            <div class="d-flex gap-2"><input class="form-control form-control-lg fw-bold" id="itemSearch" placeholder="ابحث بالاسم أو الباركود في كل أصناف المخزن (F3)..." autocomplete="off"><button type="button" class="btn btn-outline-success fw-bold text-nowrap" id="btnNewItem" title="F4"><i class="fas fa-plus me-1"></i> صنف جديد (F4)</button></div>
            <div class="results" id="results"></div>
        </div>
        <div class="tbl-wrap"><table>
            <thead><tr><th style="width:40px">#</th><th>الصنف</th><th style="width:140px">الوحدة</th><th style="width:100px">الكمية</th><th style="width:110px">سعر شراء القطعة</th><th style="width:100px">خصم</th><th style="width:120px">الإجمالي</th><th style="width:110px">سعر البيع</th><th style="width:44px"></th></tr></thead>
            <tbody id="rows"></tbody>
        </table></div>
        <div class="hint"><kbd>↑</kbd> <kbd>↓</kbd> <kbd>Enter</kbd> لإضافة صنف • <kbd>F2</kbd> المورد • <kbd>F3</kbd> البحث • <kbd>F10</kbd> حفظ • اشتريت بالكرتونة؟ اختار الوحدة واكتب العدد، واكتب سعر القطعة أو الإجمالي والتاني يتحسب</div>
    </div>

    <div class="card-box side">
        <div class="row-s"><span>الأصناف</span><b class="en" id="sCount">0</b></div>
        <div class="row-s"><span>الإجمالي قبل الخصم</span><b class="en" id="sSub">0.00</b></div>
        <div class="row-s"><span>خصم على الفاتورة</span><div class="disc"><input class="form-control en" id="invDisc" value="0" inputmode="decimal"><select class="form-select" id="discMode" title="مبلغ أو نسبة"><option value="amount">ج</option><option value="pct">%</option></select></div></div>
        <div class="row-s"><span>مصاريف إضافية</span><input class="form-control en" id="invExtra" value="0" inputmode="decimal"></div>
        <div class="total"><span>الصافي</span><span class="en" id="sTotal">0.00</span></div>
        <div class="row-s sep"><span>الدفع</span><select class="form-select" id="payType"><option value="cash">نقدي</option><option value="credit">آجل</option></select></div>
        <div class="row-s" id="paidRow" style="display:none"><span>المدفوع</span><input class="form-control en" id="paid" value="0" inputmode="decimal"></div>
        <div class="row-s"><span>طريقة الدفع</span><select class="form-select" id="payMethod"><option value="cash">كاش</option><option value="wallet">محفظة</option><option value="instapay">انستا باي</option><option value="bank-transfer">تحويل بنكي</option></select></div>
        <div class="row-s"><span>اتدفع من</span><select class="form-select" id="source">@foreach ($places as $p)<option value="{{ $p['value'] }}">{{ $p['label'] }}</option>@endforeach</select></div>
        <div class="row-s"><span>المتبقي على المورد</span><b class="en text-danger" id="sRemain">0.00</b></div>
        <button class="btn btn-success btn-save mt-auto" id="btnSave"><i class="fas fa-save me-1"></i> حفظ الفاتورة (F10)</button>
    </div>
</div>

<div id="supOverlay"><div class="box">
    <div class="p-3 text-white fw-bold d-flex align-items-center" style="background:#17283d"><span><i class="fas fa-truck me-2"></i>اختر المورد <small class="text-white-50">— مورد جديد؟ اضغط F2</small></span>
        <button type="button" id="supClose" class="ms-auto btn btn-sm text-white fw-bold" style="border:1px solid rgba(255,255,255,.35)" title="إغلاق (Esc) — تقدر تختار المورد بعدين من F2">✕ إغلاق</button></div>
    <div class="p-3"><input class="form-control form-control-lg fw-bold mb-2" id="supSearch" placeholder="ابحث باسم المورد أو التليفون أو الكود..." autocomplete="off"><div id="supList"></div></div>
</div></div>

<script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/js/nextstore-supplier-add.js"></script>
<script src="/js/nextstore-item-form.js"></script>
<script src="/js/nextstore-drafts.js"></script>
    <script src="/js/nextstore-search.js"></script>
    <script>
(() => {
    const $ = id => document.getElementById(id);
    const digits = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
    const norm = v => digits(v).replace(/[ً-ٰٟـ]/g, '').toLowerCase().trim();
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const num = v => window.NSNum ? NSNum.parse(v) : parseFloat(digits(v).replace(/[٫،]/g, '.').replace(/,/g, '.').replace(/[^\d.\-]/g, '')) || 0; // 1,5 و ١٫٥ = واحد ونص (كانت بتتقري 15)
    const money = v => (Math.round(v * 100) / 100).toFixed(2);
    const q3 = v => +(+v || 0).toFixed(3), n2 = v => +(+v || 0).toFixed(2); // الكمية لـ 3 أرقام والفلوس لـ 2 (من غير 12.958333 تملا الخانة)
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const products = @json($initialProducts).map(p => ({ ...p, _k: norm(p.name + ' ' + p.barcode + ' ' + (p.altBarcodes || '')) }));
    const qtyOf = r => r.n * r.f, line = r => Math.max(0, qtyOf(r) * r.cost - r.disc);
    let suppliers = @json($initialSuppliers).map(s => ({ id: s.id, code: s.code, name: s.company || s.contact, phone: s.phone, isCash: s.isCash, balance: s.balance || 0 }));
    let supplier = null, rows = [], editingId = null, hits = [], hitIdx = 0, supHits = [], supIdx = 0;
    const DKEY = 'ns.purDraft'; let draftId = crypto.randomUUID ? crypto.randomUUID() : String(Date.now());
    const NSPurToast = t => Swal.isVisible() || Swal.fire({ toast: true, position: 'top', icon: 'warning', title: t, timer: 2200, showConfirmButton: false });
    window.nsDirty = () => rows.length > 0;
    const EMPTY = '<tr><td colspan="9" class="text-muted py-5">ابحث عن صنف وأضفه للفاتورة — الصنف هيتسجل على المورد المختار</td></tr>';

    $('invDate').value = new Date().toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' });
    $('paperNo').addEventListener('input', e => { e.target.value = digits(e.target.value).replace(/\D/g, ''); });

    // ---- المورد ----
    const supOpen = () => $('supOverlay').style.display === 'flex';
    function renderSup() {
        const q = norm($('supSearch').value);
        supHits = suppliers.filter(s => norm(`${s.code} ${s.name} ${s.phone}`).includes(q));
        supHits = NSSearch.sort(supHits, q, s => ({ code: s.code, name: s.name, phones: [s.phone] })).slice(0, 100);
        supIdx = 0;
        $('supList').innerHTML = supHits.length ? '<div class="gt hd"><span>الكود</span><span class="s">المورد</span><span>التليفون</span><span>الرصيد</span></div>' + supHits.map((s, i) => `<div class="gt ${i ? '' : 'on'}" data-i="${i}"><span class="n">${esc(s.code)}</span><span title="${esc(s.name)}">${esc(s.name)}</span><span class="n">${esc(s.phone || '—')}</span>${s.isCash || !s.balance ? '<span class="n z">—</span>' : `<span class="n ${s.balance > 0 ? 'd' : 'c'}">${money(Math.abs(s.balance))}<small class="hint">${s.balance > 0 ? 'عليك' : 'لك'}</small></span>`}</div>`).join('')
            : '<div class="empty">لا يوجد مورد بهذا الاسم — اضغط F2 لإضافته</div>';
    }
    function openSup() { $('supOverlay').style.display = 'flex'; $('supSearch').value = ''; renderSup(); $('supSearch').focus(); }
    function closeSup() { $('supOverlay').style.display = 'none'; }
    function pickSup(s) {
        supplier = s; $('supName').textContent = s.name; $('supBox').classList.add('ok'); closeSup(); keep();
        $('supBal').textContent = s.isCash ? 'نقدي' : `${money(Math.abs(s.balance))} ${s.balance > 0 ? 'علينا' : s.balance < 0 ? 'لنا' : ''}`;
        $('payType').querySelector('[value="credit"]').disabled = !!s.isCash; // المورد النقدي ما عليهوش آجل
        if (!editingId || s.isCash) { $('payType').value = s.isCash ? 'cash' : 'credit'; totals(); } // مورد حقيقي ← آجل افتراضياً
        $('itemSearch').focus();
    }
    function moveSup(d) { const el = $('supList').querySelectorAll('[data-i]'); if (!supHits.length) return; el[supIdx]?.classList.remove('on'); supIdx = (supIdx + d + supHits.length) % supHits.length; el[supIdx].classList.add('on'); el[supIdx].scrollIntoView({ block: 'nearest' }); }
    async function addSup() {
        const typed = $('supSearch').value; closeSup();
        const s = await NextStoreSupplierAdd(typed);
        if (!s) return openSup();
        const o = { id: String(s.id), code: s.code, name: s.company || s.contact, phone: s.phone, balance: (s.balanceType === 'debit' ? -1 : 1) * (+s.balance || 0) };
        suppliers.push(o); pickSup(o);
    }
    $('supBox').onclick = openSup;
    $('supClose').onclick = closeSup; // الاختيار بيفتح لوحده أول الصفحة: لازم يتقفل بزرار أو بالضغط برّه
    $('supOverlay').addEventListener('mousedown', e => { if (e.target === $('supOverlay')) closeSup(); });
    $('supSearch').addEventListener('input', renderSup);
    $('supList').addEventListener('click', e => { const d = e.target.closest('[data-i]'); if (d) pickSup(supHits[+d.dataset.i]); });

    // ---- الأصناف: بحث في كل المخزن ----
    function renderHits() {
        const q = norm($('itemSearch').value);
        if (!q) { $('results').style.display = 'none'; return; }
        const words = q.split(/\s+/);
        const nm = p => norm(p.name), rank = p => nm(p) === q ? 0 : nm(p).startsWith(q) ? 1 : nm(p).includes(q) ? 2 : 3; // المطابق بالظبط أولاً
        hits = products.filter(p => words.every(w => p._k.includes(w))).sort((a, b) => rank(a) - rank(b)).slice(0, 60); hitIdx = 0;
        $('results').style.display = 'block';
        $('results').innerHTML = hits.length ? '<div class="gt hd"><span class="s">الصنف</span><span>الباركود</span><span>الرصيد</span><span>سعر الشراء</span><span>سعر البيع</span></div>'
            + hits.map((p, i) => `<div class="gt ${i ? '' : 'on'}" data-i="${i}"><span title="${esc(p.name)}">${esc(p.name)}</span><span class="n">${esc(p.barcode || '—')}</span><span class="n ${+p.stock <= 0 ? 'neg' : ''}">${q3(p.stock)}</span><span class="n">${money(p.lastPurchasePrice || 0)}</span><span class="n">${money(p.salePrice || 0)}</span></div>`).join('')
            : '<div class="text-muted" style="padding:10px 12px;font-weight:500">لا توجد أصناف مطابقة — اضغط Enter أو F4 لتسجيل صنف جديد</div>';
    }
    // صنف مش موجود ← نفس نافذة تسجيل الصنف بتاعة المخزن، وبعد الحفظ بيتضاف للفاتورة
    async function newProduct(barcode = '') {
        const it = await NSItemForm.open({ barcode }); if (!it) return $('itemSearch').focus();
        const subs = it.subUnits || [], p = { id: String(it.id), name: it.name, category: it.categoryName || 'عام', barcode: it.barcode || '', unit: it.unit || 'قطعة', quantityType: ['كيلو', 'لتر'].includes(it.unit) ? 'weight' : 'piece',
            stock: +it.qty || 0, lastPurchasePrice: +it.lastBuyPrice || 0, salePrice: +it.retailPrice || 0, description: it.description || '', packs: subs.filter(u => +u.factor > 1), altBarcodes: subs.map(u => u.barcode).join(' ') };
        p._k = norm(p.name + ' ' + p.barcode + ' ' + p.altBarcodes); products.unshift(p); addItem(p);
    }
    function moveHit(d) { const el = $('results').querySelectorAll('[data-i]'); if (!hits.length) return; el[hitIdx]?.classList.remove('on'); hitIdx = (hitIdx + d + hits.length) % hits.length; el[hitIdx].classList.add('on'); el[hitIdx].scrollIntoView({ block: 'nearest' }); }
    function addItem(p) {
        const ex = rows.find(r => r.p.id === p.id), scanned = (p.packs || []).find(u => u.barcode && u.barcode === digits($('itemSearch').value).trim()); // باركود كرتونة/علبة
        if (ex) ex.n += 1; else rows.push({ p, n: 1, f: scanned ? +scanned.factor : 1, cost: p.lastPurchasePrice || 0, disc: 0, sell: p.salePrice || 0 });
        $('itemSearch').value = ''; $('results').style.display = 'none'; draw();
        const i = rows.findIndex(r => r.p.id === p.id); document.querySelector(`[data-r="${i}"][data-f="n"]`)?.select();
    }
    $('itemSearch').addEventListener('input', renderHits);
    $('btnNewItem').onclick = () => newProduct(digits($('itemSearch').value).trim().replace(/\D/g, '') === digits($('itemSearch').value).trim() ? digits($('itemSearch').value).trim() : '');
    $('results').addEventListener('click', e => { const d = e.target.closest('[data-i]'); if (d) addItem(hits[+d.dataset.i]); });

    function draw() {
        $('rows').innerHTML = rows.length ? rows.map((r, i) => `<tr class="${r.ok ? 'done' : ''}"><td class="en">${i + 1}</td><td class="text-start">${esc(r.p.name)}</td>
            <td>${(r.p.packs || []).length ? `<select class="form-select form-select-sm fw-bold" data-r="${i}" data-f="f"><option value="1">${esc(r.p.unit)}</option>${r.p.packs.map(u => `<option value="${+u.factor}"${+u.factor === r.f ? ' selected' : ''}>${esc(u.name)} ×${+u.factor}</option>`).join('')}</select>` : esc(r.p.unit)}
                <small class="en text-muted d-block" id="pq${i}">${r.f > 1 ? `= ${q3(qtyOf(r))} ${esc(r.p.unit)}` : ''}</small></td>
            ${['n', 'cost', 'disc'].map(f => `<td><input class="form-control" data-r="${i}" data-f="${f}" value="${f === 'n' ? q3(r.n) : n2(r[f])}" inputmode="decimal"></td>`).join('')}
            <td><input class="form-control fw-bold" data-r="${i}" data-f="tot" value="${money(line(r))}" inputmode="decimal"></td>
            <td><input class="form-control" data-r="${i}" data-f="sell" value="${n2(r.sell)}" inputmode="decimal"></td>
            <td><button class="btn btn-sm text-danger" data-del="${i}"><i class="fas fa-trash"></i></button></td></tr>`).join('') : EMPTY;
        totals();
    }
    const discAmount = sub => Math.min(sub, $('discMode').value === 'pct' ? sub * Math.min(100, num($('invDisc').value)) / 100 : num($('invDisc').value));
    function totals() {
        const sub = rows.reduce((a, r) => a + line(r), 0);
        const total = Math.max(0, sub - discAmount(sub)) + num($('invExtra').value);
        const credit = $('payType').value === 'credit';
        $('paidRow').style.display = credit ? 'flex' : 'none';
        $('sCount').textContent = rows.length; $('sSub').textContent = money(sub); $('sTotal').textContent = money(total);
        if (credit && num($('paid').value) > total + 0.004) { $('paid').value = money(total); NSPurToast(`المدفوع ما ينفعش يعدّي إجمالي الفاتورة (${money(total)})`); } // آجل: أقصاه الإجمالي
        $('sRemain').textContent = money(credit ? Math.max(0, total - Math.min(total, num($('paid').value))) : 0);
        keep();
        return total;
    }
    $('rows').addEventListener('input', e => {
        const f = e.target.dataset.f; if (!f) return;
        const i = +e.target.dataset.r, r = rows[i], cell = k => document.querySelector(`[data-r="${i}"][data-f="${k}"]`);
        if (r.ok) { r.ok = false; e.target.closest('tr').classList.remove('done'); }
        if (f === 'f') { r.f = num(e.target.value) || 1; return draw(); }
        if (f === 'tot') { r.cost = qtyOf(r) > 0 ? Math.round((num(e.target.value) + r.disc) / qtyOf(r) * 10000) / 10000 : r.cost; cell('cost').value = n2(r.cost); } // الإجمالي ← سعر القطعة (بيتحفظ بدقته وبيتعرض مقرّب)
        else { r[f] = num(e.target.value); cell('tot').value = money(line(r)); }
        $('pq' + i).textContent = r.f > 1 ? `= ${q3(qtyOf(r))} ${r.p.unit}` : ''; totals();
    });
    $('rows').addEventListener('click', e => { const b = e.target.closest('[data-del]'); if (b) { rows.splice(+b.dataset.del, 1); draw(); } });
    ['invDisc', 'invExtra', 'payType', 'paid', 'discMode'].forEach(id => $(id).addEventListener('input', totals));
    // Enter في سطر الصنف = خلصت السطر: علامة خضرا والمؤشر يرجع للبحث (زي F3)
    $('rows').addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !e.target.dataset.f) return;
        e.preventDefault();
        const i = +e.target.dataset.r, r = rows[i];
        if (!(qtyOf(r) > 0)) return document.querySelector(`[data-r="${i}"][data-f="n"]`)?.select();
        r.ok = true; draw(); $('itemSearch').focus(); $('itemSearch').select();
    });
    $('rows').innerHTML = EMPTY;

    // سعر الشراء أو البيع اتغير لصنف له عبوات ← لازم تراجع سعر كل عبوة قبل الحفظ
    async function reviewPacks() {
        const list = [];
        rows.forEach((r, ri) => {
            const cost = qtyOf(r) > 0 ? line(r) / qtyOf(r) : r.cost, old = r.p.lastPurchasePrice || 0;
            if (!(r.p.packs || []).length || (Math.abs(cost - old) < 0.005 && Math.abs(r.sell - (r.p.salePrice || 0)) < 0.005)) { r.packs = null; return; }
            r.p.packs.forEach(u => list.push({ ri, u, f: +u.factor, cost, old, sell: r.sell, keep: (r.packs || []).find(x => x.name === u.name && +x.factor === +u.factor) }));
        });
        if (!list.length) return true;
        const ok = await Swal.fire({
            title: 'راجع سعر العبوات', width: 760, confirmButtonText: 'تأكيد الأسعار وحفظ الفاتورة', confirmButtonColor: '#119744', showCancelButton: true, cancelButtonText: 'رجوع للفاتورة', allowOutsideClick: false,
            html: `<div class="text-muted fw-bold mb-2" style="font-size:13px">سعر الصنف اتغير، فسعر العلبة/الكرتونة لازم يتراجع. السعر المقترح محافظ على نفس نسبة ربحك.</div>
                <table class="table table-sm table-bordered align-middle" style="font-size:13.5px"><thead><tr><th>الصنف</th><th>العبوة</th><th>تكلفتها كانت</th><th>بقت</th><th>سعرها الحالي</th><th style="width:120px">السعر الجديد</th><th>القطعة بكام</th></tr></thead><tbody>
                ${list.map((x, i) => { const oc = x.old * x.f, nc = x.cost * x.f, sug = x.keep ? x.keep.price : (oc > 0 && +x.u.price > 0 ? +x.u.price * nc / oc : nc);
                    return `<tr><td class="text-start">${esc(rows[x.ri].p.name)}</td><td>${esc(x.u.name)} ×${x.f}</td><td class="en">${money(oc)}</td><td class="en fw-bold ${nc > oc ? 'text-danger' : 'text-success'}">${money(nc)}</td><td class="en">${money(+x.u.price || 0)}</td>
                    <td><input class="form-control en fw-bold text-center" data-pk="${i}" value="${money(sug)}" inputmode="decimal"></td><td class="en" id="pkp${i}">${money(sug / x.f)}</td></tr>`; }).join('')}
                </tbody></table>`,
            didOpen: el => { el.querySelectorAll('[data-pk]').forEach(inp => inp.addEventListener('input', () => { const x = list[+inp.dataset.pk], v = num(inp.value); el.querySelector('#pkp' + inp.dataset.pk).textContent = money(v / x.f); inp.classList.toggle('is-invalid', v < x.cost * x.f); })); el.querySelector('[data-pk]').select(); },
            preConfirm: () => { const v = [...Swal.getHtmlContainer().querySelectorAll('[data-pk]')].map(i => num(i.value)); return v.every(p => p > 0) ? v : Swal.showValidationMessage('اكتب سعر لكل عبوة'); },
        });
        if (!ok.isConfirmed) return false;
        rows.forEach(r => { r.packs = null; });
        list.forEach((x, i) => (rows[x.ri].packs = rows[x.ri].packs || []).push({ name: x.u.name, factor: x.f, price: ok.value[i] }));
        return true;
    }

    // ---- الحفظ ----
    async function save() {
        if (!supplier) { await Swal.fire('اختر المورد', 'اضغط F2 لاختيار المورد أو إضافته.', 'warning'); return openSup(); }
        if (!rows.length) return Swal.fire('الفاتورة فارغة', 'أضف صنف واحد على الأقل.', 'warning');
        const bad = rows.findIndex(r => !(qtyOf(r) > 0) || !(r.cost >= 0));
        const frac = rows.findIndex(r => r.p.quantityType !== 'weight' && !Number.isInteger(Math.round(qtyOf(r) * 1000) / 1000)); // بالقطعة: عدد صحيح (الكيلو/اللتر بكسور)
        if (frac >= 0) { await Swal.fire('راجع الكمية', `"${rows[frac].p.name}" بال${rows[frac].p.unit}: الكمية لازم عدد صحيح.`, 'warning'); return document.querySelector(`[data-r="${frac}"][data-f="n"]`)?.select(); }
        if (bad >= 0) { await Swal.fire('راجع الكمية', `اكتب كمية أكبر من صفر للصنف "${rows[bad].p.name}"، أو امسحه من الفاتورة.`, 'warning'); return document.querySelector(`[data-r="${bad}"][data-f="n"]`)?.select(); }
        if (!await reviewPacks()) return;
        const total = totals(), credit = $('payType').value === 'credit';
        const paidNow = credit ? Math.min(total, num($('paid').value)) : total, remain = total - paidNow, opt = id => $(id).selectedOptions[0].text;
        const line2 = (k, v, cls = '') => `<tr><td class="text-muted fw-bold">${k}</td><td class="en fw-bold ${cls}">${v}</td></tr>`;
        const sure = await Swal.fire({ title: 'ملخص الفاتورة', confirmButtonText: 'حفظ (Enter)', confirmButtonColor: '#119744', showCancelButton: true, cancelButtonText: 'رجوع', focusConfirm: true,
            html: `<table class="table table-sm mb-0 text-start" style="font-size:15px">${line2('المورد', esc(supplier.name))}${line2('عدد الأصناف', rows.length)}${line2('صافي الفاتورة', money(total) + ' ج.م')}
                ${line2('الدفع', credit ? 'آجل' : 'نقدي')}${paidNow > 0 ? line2('المدفوع', `${money(paidNow)} ج.م — ${opt('payMethod')} من ${opt('source')}`) : ''}
                ${remain > 0 ? line2('يتضاف على حساب المورد', money(remain) + ' ج.م', 'text-danger') : line2('حساب المورد', 'مفيش متبقي', 'text-success')}</table>` });
        if (!sure.isConfirmed) return;
        $('btnSave').disabled = true;
        try {
            const res = await fetch('/api/purchases/save', {
                method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Idempotency-Key': 'pur-' + draftId }, // نفس المفتاح لو اتبعتت تاني بعد فصل = مرة واحدة
                body: JSON.stringify({
                    id: editingId, paperNumber: $('paperNo').value || null, date: $('invDate').value, supplierId: supplier.id, supplier: supplier.name,
                    paymentType: $('payType').value, paymentMethod: $('payMethod').value, source: $('source').value,
                    invoiceDiscount: Math.round(discAmount(rows.reduce((a, r) => a + line(r), 0)) * 100) / 100, invoiceExtra: num($('invExtra').value), paid: credit ? Math.min(total, num($('paid').value)) : total,
                    items: rows.map(r => ({ product: { id: r.p.id, name: r.p.name, category: r.p.category, barcode: r.p.barcode, unit: r.p.unit, quantityType: r.p.quantityType, description: r.p.description }, quantity: qtyOf(r), cost: r.cost, discount: r.disc, sell: r.sell, originalSell: r.p.salePrice, packs: r.packs || undefined })),
                }),
            });
            const out = await res.json();
            if (!res.ok) return Swal.fire('تعذر الحفظ', out.message || Object.values(out.errors || {}).flat().join(' - ') || 'خطأ', 'error');
            drop(); await Swal.fire({ icon: 'success', title: 'تم حفظ الفاتورة', timer: 1200, showConfirmButton: false });
            // أسعار العملاء الخاصة اللي بقت أقل من التكلفة بعد الشراء ده (الميزة مقفولة ← فاضي)
            const low = await fetch('/api/pos/customer-prices/below-cost?items=' + rows.map(r => r.p.id).join(','), { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : {}).catch(() => ({}));
            if ((low.rows || []).length) await Swal.fire({ icon: 'warning', title: `${low.rows.length} سعر خاص لعملاء بقى أقل من التكلفة`, confirmButtonText: 'تمام',
                html: `<div style="max-height:300px;overflow:auto"><table class="table table-sm fw-bold text-start"><tr><th>العميل</th><th>الصنف</th><th>سعره</th><th>التكلفة</th></tr>${low.rows.map(x => `<tr><td>${esc(x.customer)}</td><td>${esc(x.item)}</td><td class="en text-danger">${money(x.price)}</td><td class="en">${money(x.cost)}</td></tr>`).join('')}</table></div><small class="text-muted fw-bold">عدّل سعرهم من شاشة البيع (عدّل السعر ← "سعر دايم").</small>` });
            location.href = '/purchases/create';
        } catch (e) { Swal.fire('الفاتورة ما اتحفظتش', 'مفيش اتصال بالجهاز الرئيسي. الفاتورة محفوظة على الجهاز ده ومش هتضيع، اضغط حفظ تاني أول ما الشبكة ترجع.', 'warning'); }
        finally { $('btnSave').disabled = false; }
    }
    $('btnSave').onclick = save;
    $('btnExit').onclick = () => { location.href = '/purchases/invoices'; };

    // ---- الكيبورد ----
    document.addEventListener('keydown', e => {
        if (supOpen()) {
            if (e.key === 'F2') { e.preventDefault(); addSup(); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); moveSup(1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); moveSup(-1); }
            else if (e.key === 'Enter') { e.preventDefault(); if (supHits[supIdx]) pickSup(supHits[supIdx]); }
            else if (e.key === 'Escape') { e.preventDefault(); closeSup(); }
            return;
        }
        if (Swal.isVisible()) return;
        const inSearch = e.target === $('itemSearch') && $('results').style.display === 'block';
        if (e.key === 'F2') { e.preventDefault(); openSup(); }
        else if (e.key === 'F3') { e.preventDefault(); $('itemSearch').focus(); $('itemSearch').select(); }
        else if (e.key === 'F10') { e.preventDefault(); save(); }
        else if (inSearch && e.key === 'ArrowDown') { e.preventDefault(); moveHit(1); }
        else if (inSearch && e.key === 'ArrowUp') { e.preventDefault(); moveHit(-1); }
        else if (e.key === 'F4') { e.preventDefault(); $('btnNewItem').click(); }
        else if (e.target === $('itemSearch') && e.key === 'Enter') { e.preventDefault(); const t = digits($('itemSearch').value).trim(); if (inSearch && hits[hitIdx]) addItem(hits[hitIdx]); else if (t) newProduct(/^\d+$/.test(t) ? t : ''); }
        else if (e.key === 'Tab' && !e.shiftKey && e.target === $('itemSearch') && rows.length) { e.preventDefault(); $('results').style.display = 'none'; document.querySelector(`[data-r="${rows.length - 1}"][data-f="n"]`)?.select(); }
        else if (e.key === 'Escape') { e.preventDefault(); $('btnExit').click(); }
    });

    // ---- تعديل فاتورة موجودة ----
    const editQ = new URLSearchParams(location.search).get('edit');
    if (editQ) fetch('/api/purchases/bootstrap?edit=' + encodeURIComponent(editQ), { headers: { Accept: 'application/json' } }).then(r => r.json()).then(d => {
        const inv = d.editingInvoice; if (!inv) return;
        editingId = inv.id; $('codeLbl').textContent = '#' + inv.code; $('paperNo').value = digits(inv.paperNumber).replace(/\D/g, ''); $('invDate').value = inv.date;
        supplier = suppliers.find(s => String(s.id) === String(inv.supplierId)) || { id: inv.supplierId, name: inv.supplier };
        $('supName').textContent = supplier.name; $('supBox').classList.add('ok'); closeSup();
        $('invDisc').value = inv.invoiceDiscount; $('invExtra').value = inv.invoiceExtra; $('payType').value = inv.paymentType; $('paid').value = inv.paid;
        $('payMethod').value = inv.paymentMethod === 'credit' ? 'cash' : inv.paymentMethod; $('source').value = inv.source;
        rows = inv.items.map(i => ({ p: products.find(p => String(p.id) === String(i.product.id)) || i.product, n: i.quantity, f: 1, cost: i.cost, disc: i.discount, sell: i.sell })); draw();
    });
    else restore().then(back => back || setTimeout(openSup, 200));

    /* الفاتورة المفتوحة بتتحفظ على الجهاز ده مع كل تغيير (فصل الشبكة/الكهربا ما يضيّعهاش):
       Electron = ملف على الهارد (NSDrafts بـ pur-)، والمتصفح localStorage */
    function snap() {
        return { id: 'pur-' + draftId, kind: 'purchase', at: new Date().toISOString(), editingId, supplier, rows: rows.map(r => ({ ...r, p: { ...r.p, _k: undefined } })),
            f: Object.fromEntries(['paperNo', 'invDate', 'invDisc', 'invExtra', 'payType', 'paid', 'payMethod', 'source', 'discMode'].map(k => [k, $(k).value])) };
    }
    function keep() { clearTimeout(keep.t); keep.t = setTimeout(() => { if (!rows.length && !supplier) return; const d = snap();
        try { localStorage.setItem(DKEY, JSON.stringify(d)); } catch (e) {} if (window.NSDrafts) NSDrafts.save(d.id, d); }, 250); }
    function drop() { clearTimeout(keep.t); localStorage.removeItem(DKEY); if (window.NSDrafts) NSDrafts.remove('pur-' + draftId); }
    async function restore() {
        let d = null; try { d = JSON.parse(localStorage.getItem(DKEY) || 'null'); } catch (e) {}
        if (window.NSDrafts && NSDrafts.purchase) { const f = await NSDrafts.purchase(); if (f && (!d || f.at > d.at)) d = f; }
        if (!d || !(d.rows || []).length) return false;
        const ok = await Swal.fire({ title: 'فيه فاتورة مشتريات ما اتحفظتش', icon: 'info', confirmButtonText: 'رجّعها', confirmButtonColor: '#119744', showDenyButton: true, denyButtonText: 'امسحها', allowOutsideClick: false,
            html: `${esc(d.supplier ? d.supplier.name : 'من غير مورد')} · ${d.rows.length} صنف<br><small class="text-muted en">${esc(new Date(d.at).toLocaleString('en-GB'))}</small>` });
        if (!ok.isConfirmed) { draftId = String(d.id).replace(/^pur-/, ''); drop(); draftId = crypto.randomUUID ? crypto.randomUUID() : String(Date.now()); return false; }
        draftId = String(d.id).replace(/^pur-/, ''); editingId = d.editingId || null; if (editingId) $('codeLbl').textContent = 'تعديل';
        Object.entries(d.f || {}).forEach(([k, v]) => { if ($(k)) $(k).value = v; });
        if (d.supplier) { supplier = d.supplier; $('supName').textContent = supplier.name; $('supBox').classList.add('ok'); $('payType').querySelector('[value="credit"]').disabled = !!supplier.isCash; if (supplier.isCash) $('payType').value = 'cash'; }
        rows = d.rows.map(r => ({ ...r, p: { ...r.p, _k: norm(r.p.name + ' ' + r.p.barcode + ' ' + (r.p.altBarcodes || '')) } })); draw(); $('itemSearch').focus();
        return true;
    }
})();
</script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
