<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>مرتجع مبيعات | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { height: 100vh; overflow: hidden; display: flex; flex-direction: column; margin: 0; padding: 10px 12px; gap: 8px; }
        body.swal2-height-auto { height: 100vh !important; } /* التنبيه كان بيقصّر الصفحة وراه */
        .num { font-family: Arial, sans-serif; direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums; }
        .rt-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; }
        .rt-head { display: flex; align-items: center; gap: 14px; padding: 8px 14px; flex-wrap: wrap; }
        .rt-head h1 { font-size: 18px; font-weight: 800; color: #17283d; margin: 0; }
        .rt-head h1 i { color: #119744; }
        .rt-meta { display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; font-weight: 700; color: #64748b; }
        .rt-meta b { color: #0f172a; }
        .rt-btn { height: 38px; padding: 0 14px; border: 1px solid #cbd5e1; border-radius: 7px; background: #fff; color: #1e293b; font-weight: 800; font-size: 13.5px; }
        .rt-btn:hover:not(:disabled) { background: #f8fafc; border-color: #94a3b8; }
        .rt-btn:disabled { opacity: .45; }
        .rt-btn.main { background: #119744; border-color: #119744; color: #fff; height: 48px; font-size: 16px; }
        .rt-btn.main:hover:not(:disabled) { background: #0d7a36; }
        .rt-work { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr 320px; gap: 8px; }
        .rt-list { display: grid; grid-template-rows: minmax(0, 1.25fr) minmax(0, 1fr); gap: 8px; min-height: 0; }
        .rt-box { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
        .rt-title { display: flex; align-items: center; gap: 8px; padding: 7px 12px; border-bottom: 1px solid #e2e8f0; font-weight: 800; font-size: 14px; color: #17283d; }
        .rt-title small { color: #64748b; font-weight: 700; }
        .rt-title.red { color: #b91c1c; background: #fef2f2; border-color: #fecaca; }
        .rt-bar { display: flex; gap: 8px; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        .rt-bar input { flex: 1; min-width: 0; height: 38px; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0 12px; font-weight: 700; }
        .rt-bar input:focus { outline: 2px solid #119744; outline-offset: -1px; }
        .rt-scroll { overflow: auto; flex: 1; min-height: 0; }
        .rt-table { width: 100%; border-collapse: collapse; font-size: 14px; user-select: none; }
        .rt-table th { position: sticky; top: 0; z-index: 1; background: #e9edf2; color: #334155; font-size: 12.5px; font-weight: 800; padding: 7px 8px; text-align: center; white-space: nowrap; }
        .rt-table td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; text-align: center; font-weight: 700; color: #0f172a; white-space: nowrap; }
        .rt-table th.nm, .rt-table td.nm { text-align: right; white-space: normal; width: 100%; }
        .rt-table tr[data-i] { cursor: pointer; }
        .rt-table tr[data-i]:hover td { background: #f8fafc; }
        .rt-table tr.on td { background: #fef2f2; }
        .rt-table tr.cur td { box-shadow: inset 0 1px #119744, inset 0 -1px #119744; }
        .rt-table tr.done { cursor: default; }
        .rt-table tr.done td { color: #94a3b8; background: #f8fafc; }
        .rt-ext { display: inline-block; font-size: 11.5px; font-weight: 500; color: #64748b; margin-inline-start: 6px; }
        #rtRows tr.ext td { color: #94a3b8; }
        .rt-del { display: flex; align-items: center; gap: 6px; cursor: pointer; } .rt-del input { width: 16px; height: 16px; accent-color: #119744; }
        .rt-old { display: inline-block; font-size: 11.5px; font-weight: 800; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 5px; padding: 0 6px; margin-inline-start: 6px; }
        .rt-ic { width: 32px; height: 30px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #334155; }
        .rt-ic:hover { background: #f1f5f9; } .rt-ic.del { color: #dc2626; }
        .rt-val { color: #dc2626 !important; min-width: 84px; }
        /* نافذة الكمية */
        .rq .modal-content { border: 1px solid #cbd5e1; border-radius: 10px; }
        .rq .modal-header { background: #17283d; color: #fff; padding: 10px 14px; }
        .rq .modal-header h6 { margin: 0; font-weight: 800; font-size: 15px; }
        .rq-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-bottom: 12px; }
        .rq-info div { border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px; text-align: center; }
        .rq-info span { display: block; font-size: 12px; color: #64748b; font-weight: 700; }
        .rq-info b { font-size: 16px; }
        .rq-step { display: flex; align-items: stretch; border: 1px solid #94a3b8; border-radius: 9px; overflow: hidden; height: 58px; }
        .rq-step button { width: 58px; border: 0; background: #f1f5f9; font: 800 24px Arial; color: #17283d; }
        .rq-step button:hover { background: #e2e8f0; }
        .rq-step input { flex: 1; min-width: 0; border: 0; text-align: center; font: 800 28px Arial; }
        .rq-step input:focus { outline: none; background: #f0fdf4; }
        .rq-val { display: flex; justify-content: space-between; margin: 10px 2px 0; font-weight: 800; color: #64748b; }
        .rq-val b { color: #dc2626; font-size: 18px; }
        .rt-side { display: flex; flex-direction: column; min-height: 0; padding: 12px; gap: 8px; }
        .rt-sum { display: flex; justify-content: space-between; align-items: baseline; font-weight: 700; font-size: 14px; color: #64748b; padding: 6px 0; border-bottom: 1px solid #e2e8f0; }
        .rt-sum b { color: #0f172a; font-size: 16px; }
        .rt-big { border: 1px solid #fecaca; background: #fef2f2; border-radius: 8px; padding: 8px 12px; }
        .rt-big span { font-weight: 800; font-size: 13px; color: #991b1b; }
        .rt-big b { display: block; font-size: 30px; line-height: 1.2; color: #dc2626; }
        .rt-hint { font-size: 12px; font-weight: 700; color: #64748b; line-height: 1.9; }
        .rt-hint kbd { background: #fff; color: #334155; border: 1px solid #cbd5e1; font-family: Arial, sans-serif; }
        .rt-empty { padding: 40px; text-align: center; color: #64748b; font-weight: 700; }
        @media (max-width: 900px) { .rt-work { grid-template-columns: 1fr 250px; } .rt-big b { font-size: 24px; } }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
    <header class="rt-card rt-head">
        <h1><i class="fas fa-rotate-left"></i> <span id="rtTitle">مرتجع مبيعات</span></h1>
        <div class="rt-meta">
            <span>فاتورة <b class="num" id="rtNo">—</b></span><span>العميل <b id="rtCust">—</b></span>
            <span>التاريخ <b class="num" id="rtDate">—</b></span><span>الكاشير <b id="rtCashier">—</b></span>
        </div>
        <button type="button" class="rt-btn ms-auto" id="btnExitReturn"><i class="fas fa-xmark"></i> خروج (Esc)</button>
    </header>
    <div id="rtMsg"></div>

    <main class="rt-work">
        <section class="rt-list">
            <div class="rt-card rt-box">
                <div class="rt-bar">
                    <input id="rtSearch" autocomplete="off" placeholder="امسح باركود الصنف اللي راجع، أو اكتب اسمه (F3)">
                    <button type="button" class="rt-btn" id="rtAll" style="border-color:#119744;color:#119744">إرجاع الفاتورة كلها (الكمية كلها)</button>
                </div>
                <div class="rt-scroll">
                    <table class="rt-table">
                        <thead><tr><th class="nm">أصناف الفاتورة — دوس على الصنف اللي راجع</th><th>السعر</th><th>المباع</th><th>المتاح للإرجاع</th></tr></thead>
                        <tbody id="rtRows"><tr><td colspan="4" class="rt-empty">جاري تحميل الفاتورة...</td></tr></tbody>
                    </table>
                </div>
            </div>
            <div class="rt-card rt-box">
                <div class="rt-title red"><i class="fas fa-rotate-left"></i> الأصناف المرتجعة <small id="rtBackHint"></small>
                    <button type="button" class="rt-btn ms-auto" id="rtClear" style="height:30px">مسح الكل</button></div>
                <div class="rt-scroll">
                    <table class="rt-table">
                        <thead><tr><th class="nm">الصنف</th><th>الكمية الراجعة</th><th>السعر</th><th>قيمة المرتجع</th><th></th></tr></thead>
                        <tbody id="rtBack"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <aside class="rt-card rt-side">
            <div class="rt-sum"><span>إجمالي الفاتورة</span><b class="num" id="rtTotal">0.00</b></div>
            <div class="rt-sum" id="rtOldRow" hidden><span>رجع منها قبل كده</span><b class="num" id="rtOld">0.00</b></div>
            <div class="rt-big"><span>قيمة المرتجع ده (<span id="rtCount">0</span> صنف)</span><b class="num" id="rtNow">0.00</b></div>
            <label class="rt-sum" id="rtDelRow" hidden><span class="rt-del"><input type="checkbox" id="rtDel"> رجّع التوصيل كمان</span><b class="num" id="rtDelV">0.00</b></label>
            <div class="rt-sum" id="rtCreditRow" hidden><span>يتخصم من حساب العميل</span><b class="num" id="rtCredit">0.00</b></div>
            <div class="rt-sum"><span>يرجع للعميل نقدي</span><b class="num" id="rtCash">0.00</b></div>
            <div class="rt-sum"><span>الفاتورة بعد المرتجع</span><b class="num text-success" id="rtAfter">0.00</b></div>
            <div class="rt-hint mt-auto"><kbd>↑</kbd> <kbd>↓</kbd> تنقّل · <kbd>Enter</kbd> أو دوسة على الصنف = الكمية · <kbd>F10</kbd> تنفيذ</div>
            <button type="button" class="rt-btn main" id="rtSave"><i class="fas fa-check"></i> تنفيذ المرتجع (F10)</button>
            <button type="button" class="rt-btn" id="rtPrint"><i class="fas fa-print"></i> طباعة الفاتورة المحدثة</button>
        </aside>
    </main>

    <div class="modal rq" id="rqModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered" style="max-width:420px"><div class="modal-content">
        <div class="modal-header"><h6 id="rqName">إرجاع صنف</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="rq-info"><div><span>المباع</span><b class="num" id="rqSold"></b></div><div><span>رجع قبل كده</span><b class="num" id="rqOld"></b></div><div><span>المتاح</span><b class="num text-success" id="rqMax"></b></div></div>
            <label class="fw-bold mb-1" style="font-size:13px;color:#475569">الكمية الراجعة <span id="rqUnit"></span></label>
            <div class="rq-step"><button type="button" data-q="1">+</button><input id="rqQty" class="num" inputmode="decimal" autocomplete="off"><button type="button" data-q="-1">−</button></div>
            <div class="rq-val"><span>قيمة المرتجع</span><b class="num" id="rqVal">0.00</b></div>
        </div>
        <div class="modal-footer justify-content-between"><button type="button" class="rt-btn" id="rqAllBtn">الكمية كلها</button>
            <span><button type="button" class="rt-btn" data-bs-dismiss="modal">إلغاء</button> <button type="button" class="rt-btn" id="rqOk" style="background:#119744;border-color:#119744;color:#fff">تأكيد (Enter)</button></span></div>
    </div></div></div>

    <script src="/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script>
    (() => {
        'use strict';
        const $ = id => document.getElementById(id);
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const money = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const r3 = v => Math.round(v * 1000) / 1000;
        // الأرقام إنجليزي دايماً حتى لو الكيبورد عربي (خانة number كانت بتعرضها ١٢٣ على ويندوز عربي)
        const digits = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٫,،]/g, '.').replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1');
        const params = new URLSearchParams(location.search);
        const invoiceNo = params.get('invoice') || '', wantedReturn = params.get('return_id') || 'new';
        let invoice = null, editing = null, lines = [], cur = -1, saving = false;

        const fatal = m => { $('rtMsg').innerHTML = `<div class="alert alert-danger fw-bold mb-0 py-2">${esc(m)}</div>`; $('rtRows').innerHTML = '<tr><td colspan="4" class="rt-empty">مفيش فاتورة معروضة.</td></tr>'; ['rtSave', 'rtPrint', 'rtAll', 'rtClear'].forEach(i => $(i).disabled = true); };
        async function load() {
            if (!invoiceNo) return fatal('يرجى تحديد رقم الفاتورة المطلوب إرجاعها.');
            try {
                const res = await fetch(`/api/returns/invoice-details?invoice=${encodeURIComponent(invoiceNo)}`, { headers: { Accept: 'application/json' } });
                const out = await res.json().catch(() => ({}));
                if (!res.ok || !out.invoice) throw new Error(out.message || 'تعذر تحميل الفاتورة.');
                invoice = out.invoice; init();
            } catch (e) { fatal(e.message === 'Failed to fetch' ? 'مفيش اتصال بالجهاز الرئيسي، حاول تاني.' : e.message); }
        }

        function init() {
            const trx = (invoice.returnTransactions || []).filter(t => !t.deleted);
            editing = wantedReturn === 'new' ? null : trx.find(t => [t.id, t.dbId].some(x => String(x) === wantedReturn)) || null;
            if (wantedReturn !== 'new' && !editing) $('rtMsg').innerHTML = '<div class="alert alert-warning fw-bold mb-0 py-2">المرتجع المطلوب مش موجود، تقدر تسجّل مرتجع جديد.</div>';
            const others = trx.filter(t => t !== editing), qtyIn = (items, id) => (items || []).reduce((s, i) => s + (String(i.id) === id ? Number(i.quantity) || 0 : 0), 0);
            lines = invoice.items.map(i => {
                const id = String(i.id), old = r3(others.reduce((s, t) => s + qtyIn(t.items, id), 0)), sold = Number(i.quantity) || 0;
                return { id, name: i.name, barcode: String(i.barcode || ''), price: Number(i.netPrice ?? i.price) || 0, sold, old, whole: !!i.whole, ext: !!i.isExternal, max: i.isExternal ? 0 : Math.max(0, r3(sold - old)), qty: editing ? r3(qtyIn(editing.items, id)) : 0 };
            });
            // التوصيل: اللي لسه ما رجعش في مرتجع تاني، والخانة متعلّمة لو المرتجع اللي بيتعدّل كان رجّعه
            invoice.deliveryLeft = Math.max(0, Number(invoice.deliveryFee || 0) - others.reduce((s, t) => s + Number(t.deliveryRefund || 0), 0));
            $('rtDelRow').hidden = !invoice.deliveryLeft; $('rtDelV').textContent = money(invoice.deliveryLeft);
            $('rtDel').checked = !!(editing && Number(editing.deliveryRefund) > 0);
            invoice.otherReturns = others.reduce((s, t) => s + Number(t.total || 0), 0);
            invoice.creditLeft = invoice.customerId ? Math.max(0, Number(invoice.dueAmount || 0) - others.reduce((s, t) => s + Number(t.accountCredit || 0), 0)) : 0;
            $('rtTitle').textContent = editing ? `تعديل مرتجع ${editing.id}` : 'مرتجع مبيعات';
            $('rtNo').textContent = '#' + invoice.number; $('rtCust').textContent = invoice.customerName || 'عميل نقدي';
            $('rtDate').textContent = invoice.createdTime || invoice.createdAt; $('rtCashier').textContent = invoice.cashier || '—';
            $('rtTotal').textContent = money(invoice.total);
            cur = lines.findIndex(l => l.max > 0);
            draw();
        }

        const qn = v => String(Number(Number(v).toFixed(3)));
        function draw() {
            const word = digitsOrText($('rtSearch').value), shown = l => !word || l.name.includes(word) || l.barcode.includes(word);
            $('rtRows').innerHTML = lines.map((l, i) => shown(l) ? `<tr data-i="${i}" class="${l.ext ? 'ext' : l.max <= 0 ? 'done' : l.qty > 0 ? 'on' : ''} ${i === cur ? 'cur' : ''}">
                <td class="nm">${esc(l.name)}${l.ext ? '<span class="rt-ext">خوارج · مش بيترجع</span>' : l.old ? `<span class="rt-old">${l.max <= 0 ? 'رجع كله' : `رجع قبل كده <span class="num">${qn(l.old)}</span>`}</span>` : ''}</td>
                <td class="num">${money(l.price)}</td><td class="num">${qn(l.sold)}</td><td class="num">${l.max <= 0 ? '—' : qn(l.max - l.qty)}</td></tr>` : '').join('') || '<tr><td colspan="4" class="rt-empty">مفيش صنف بالاسم ده في الفاتورة.</td></tr>';
            const back = lines.map((l, i) => [l, i]).filter(([l]) => l.qty > 0);
            $('rtBack').innerHTML = back.map(([l, i]) => `<tr data-b="${i}"><td class="nm">${esc(l.name)}</td><td class="num">${qn(l.qty)}</td><td class="num">${money(l.price)}</td><td class="num rt-val">${money(l.qty * l.price)}</td>
                <td><button type="button" class="rt-ic" data-edit title="تعديل الكمية"><i class="fas fa-pen"></i></button> <button type="button" class="rt-ic del" data-del title="شيله من المرتجع"><i class="fas fa-trash"></i></button></td></tr>`).join('')
                || '<tr><td colspan="5" class="rt-empty" style="padding:22px">لسه ما اخترتش أصناف — دوس على الصنف اللي فوق</td></tr>';
            $('rtBackHint').textContent = back.length ? `(${back.length} صنف)` : '';
            totals();
        }
        const digitsOrText = v => String(v || '').trim().replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));

        function totals() {
            const del = $('rtDel').checked ? invoice.deliveryLeft : 0;
            const now = Math.round(lines.reduce((s, l) => s + Math.round(l.qty * l.price * 100), 0) + Math.round(del * 100)) / 100, credit = Math.min(now, invoice.creditLeft);
            $('rtCount').textContent = lines.filter(l => l.qty > 0).length; $('rtNow').textContent = money(now);
            $('rtOldRow').hidden = !invoice.otherReturns; $('rtOld').textContent = money(invoice.otherReturns);
            $('rtCreditRow').hidden = !credit; $('rtCredit').textContent = money(credit); $('rtCash').textContent = money(now - credit);
            $('rtAfter').textContent = money(Math.max(0, invoice.total - invoice.otherReturns - now));
            $('rtSave').disabled = saving || !now;
        }
        const set = (i, qty) => { const l = lines[i]; if (l && l.max > 0) { l.qty = Math.min(l.max, Math.max(0, r3(Number(qty) || 0))); draw(); } };
        const toast = (title, icon = 'info') => Swal.fire({ toast: true, position: 'top', icon, title, showConfirmButton: false, timer: 2000 });

        // نافذة الكمية
        const rq = bootstrap.Modal.getOrCreateInstance($('rqModal')); let rqI = -1;
        const rqNum = () => Number(digits($('rqQty').value)) || 0;
        const rqShow = () => { const l = lines[rqI]; $('rqVal').textContent = money(Math.min(rqNum(), l.max) * l.price); };
        function openQty(i, start) {
            const l = lines[i]; if (!l) return;
            if (l.ext) return toast('ده صنف خوارج من برّه المحل، ومش بيترجع', 'warning');
            if (l.max <= 0) return toast('الصنف ده رجع كله قبل كده');
            cur = rqI = i; draw();
            $('rqName').textContent = l.name; $('rqSold').textContent = qn(l.sold); $('rqOld').textContent = qn(l.old); $('rqMax').textContent = qn(l.max);
            $('rqUnit').textContent = l.whole ? '(عدد صحيح)' : '';
            $('rqQty').value = qn(start ?? (l.qty || Math.min(1, l.max))); rqShow();
            $('rqModal').addEventListener('shown.bs.modal', () => { $('rqQty').focus(); $('rqQty').select(); }, { once: true });
            rq.show();
        }
        function rqConfirm() {
            const l = lines[rqI], v = r3(rqNum());
            if (v > l.max) return toast(`أقصى كمية ترجع من الصنف ده ${qn(l.max)}`, 'warning'), $('rqQty').select();
            if (l.whole && !Number.isInteger(v)) return toast('الصنف ده بالقطعة: الكمية عدد صحيح', 'warning'), $('rqQty').select();
            set(rqI, v); rq.hide();
        }
        $('rqQty').addEventListener('input', () => { const v = digits($('rqQty').value); if (v !== $('rqQty').value) $('rqQty').value = v; rqShow(); });
        $('rqModal').addEventListener('click', e => { const b = e.target.closest('[data-q]'); if (b) { $('rqQty').value = qn(Math.max(0, Math.min(lines[rqI].max, rqNum() + Number(b.dataset.q)))); rqShow(); $('rqQty').focus(); } });
        $('rqModal').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); rqConfirm(); } });
        $('rqOk').onclick = rqConfirm;
        $('rqAllBtn').onclick = () => { $('rqQty').value = qn(lines[rqI].max); rqShow(); $('rqQty').focus(); };
        $('rqModal').addEventListener('hidden.bs.modal', () => $('rtSearch').focus());

        $('rtRows').addEventListener('click', e => { const tr = e.target.closest('tr[data-i]'); if (tr && invoice) openQty(Number(tr.dataset.i)); });
        $('rtBack').addEventListener('click', e => {
            const tr = e.target.closest('tr[data-b]'); if (!tr) return;
            const i = Number(tr.dataset.b);
            if (e.target.closest('[data-del]')) return set(i, 0);
            openQty(i);
        });
        const focusQty = i => openQty(i);

        const move = d => { for (let i = cur + d; i >= 0 && i < lines.length; i += d) if (lines[i].max > 0 && document.querySelector(`tr[data-i="${i}"]`)) { cur = i; draw(); return document.querySelector(`tr[data-i="${i}"]`).scrollIntoView({ block: 'nearest' }); } };
        $('rtSearch').addEventListener('input', draw);
        $('rtSearch').addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); const first = document.querySelector('#rtRows tr[data-i]:not(.done)'); if (first) { cur = Number(first.dataset.i); draw(); e.target.blur(); } return; }
            if (e.key !== 'Enter' || !invoice) return;
            e.preventDefault();
            const v = digitsOrText(e.target.value); if (!v) return;
            const same = lines.map((l, i) => [l, i]).filter(([l]) => l.barcode && (l.barcode === v || /^\d+$/.test(v) && l.barcode.replace(/^0+/, '') === v.replace(/^0+/, '')));
            const hit = same.find(([l]) => l.qty < l.max) || same[0];
            const found = hit ? [hit] : lines.map((l, i) => [l, i]).filter(([l]) => l.name.includes(v));
            if (!found.length) { e.target.select(); return toast('الصنف ده مش في الفاتورة', 'warning'); }
            if (found.length > 1) return focusQty(found[0][1]);
            const [l, i] = found[0]; e.target.value = '';
            if (l.ext) { draw(); return toast('ده صنف خوارج من برّه المحل، ومش بيترجع', 'warning'); }
            if (l.max <= 0) { draw(); return toast('الصنف ده رجع كله قبل كده'); }
            if (hit && l.qty >= l.max) { draw(); return toast(`الصنف ده متاح منه ${l.max} بس ومتسجلين`); }
            if (hit) { cur = i; set(i, l.qty + 1); toast(`${l.name}: ${qn(lines[i].qty)}`, 'success'); return e.target.focus(); } // سكان ورا سكان
            focusQty(i);
        });
        document.addEventListener('keydown', e => {
            if (document.querySelector('.swal2-popup:not(.swal2-toast)')) return;
            if (e.key === 'F10') { e.preventDefault(); return $('rtSave').click(); }
            if (e.key === 'F3') { e.preventDefault(); return $('rtSearch').focus(), $('rtSearch').select(); }
            if (document.querySelector('.modal.show') || e.target === $('rtSearch') || e.target.matches('input')) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); move(e.key === 'ArrowDown' ? 1 : -1); }
            else if (e.key === 'Enter' && !e.target.matches('button')) { e.preventDefault(); openQty(cur); }
        });
        // الفاتورة كلها = أصناف المحل بس (الخوارج من برّه ما بترجعش) + التوصيل
        $('rtAll').onclick = () => { if (invoice) { lines.forEach(l => l.qty = l.max); $('rtDel').checked = invoice.deliveryLeft > 0; draw(); if (lines.some(l => l.ext)) toast('الخوارج من برّه المحل، ما اترجعتش', 'info'); } };
        $('rtClear').onclick = () => { if (invoice) { lines.forEach(l => l.qty = 0); $('rtDel').checked = false; draw(); $('rtSearch').focus(); } };
        $('rtDel').onchange = totals;

        // الحفظ في قاعدة البيانات
        $('rtSave').onclick = async () => {
            const frac = lines.findIndex(l => l.whole && l.qty > 0 && !Number.isInteger(l.qty)); // بالقطعة: الكسر بيفضل مكتوب لحد هنا (كان بيتشال ويتلزق الرقم اللي بعده)
            if (frac >= 0) { await Swal.fire({ icon: 'warning', title: 'راجع الكمية', text: `${lines[frac].name} بالقطعة: الكمية المرتجعة لازم عدد صحيح.`, confirmButtonText: 'تمام' }); return focusQty(frac); }
            const items = lines.filter(l => l.qty > 0).map(l => ({ id: l.id, quantity: l.qty }));
            if (!invoice || saving || !items.length) return invoice && !items.length && toast('اختار صنف واحد على الأقل', 'warning');
            saving = true; $('rtSave').disabled = true;
            try {
                const out = await nsFetchWithApproval('/api/returns/partial/save', { method: 'POST', body: JSON.stringify({ invoiceNumber: invoice.number, returnId: editing ? editing.id : 'new', items, refundDelivery: $('rtDel').checked && invoice.deliveryLeft > 0 }) }, `مرتجع على الفاتورة #${invoice.number}`);
                invoice = out.invoice; saving = false; lines.forEach(l => l.qty = 0); $('rtDel').checked = false; // اتحفظ: مفيش حاجة تضيع
                await afterReturnSaved(out.returnId, Boolean(editing));
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'المرتجع ما اتحفظش', text: e.message === 'Failed to fetch' ? 'مفيش اتصال بالجهاز الرئيسي، حاول تاني.' : e.message, confirmButtonColor: '#119744', confirmButtonText: 'تمام' });
            } finally { saving = false; totals(); }
        };

        // أسئلة ما بعد الحفظ: حفظ فقط أو طباعة ← إيصال المرتجع؟ ← الفاتورة المحدثة؟ ← الرجوع لمكانك
        const ask = (title, text, yes, no, icon = 'question') => Swal.fire({
            icon, title, text, showCancelButton: true, reverseButtons: true, focusConfirm: true,
            confirmButtonText: yes, cancelButtonText: no, confirmButtonColor: '#119744', cancelButtonColor: '#64748b'
        }).then(r => r.isConfirmed);

        async function afterReturnSaved(returnId, wasEdit) {
            const wantsPrint = await ask(
                wasEdit ? 'تم تعديل المرتجع' : `تم تسجيل المرتجع ${returnId}`,
                'رجعت الكميات للمخزن. تحب تطبع ولا تكتفي بالحفظ؟',
                '<i class="fas fa-print ms-1"></i> طباعة', 'حفظ فقط', 'success'
            );
            if (wantsPrint) {
                if (await ask('إيصال المرتجع', 'طباعة إيصال بالأصناف اللي رجعت بس؟', 'طباعة الإيصال', 'لا')) {
                    printReceipt(() => printReturnReceipt(returnId));
                }
                if (await ask('الفاتورة بعد المرتجع', 'طباعة الفاتورة محدثة بعد خصم المرتجع؟', 'طباعة الفاتورة', 'لا')) {
                    printReceipt(printUpdatedInvoice);
                }
            }
            leaveOrStay();
        }

        // الطباعة في الخلفية: الشاشة ما تستناش الطابعة
        const printReceipt = fn => Promise.resolve().then(fn).catch(error =>
            Swal.fire({ icon: 'error', title: 'تعذرت الطباعة', text: error.message || 'تحقق من إعدادات الطابعة.', confirmButtonColor: '#dc3545' }));

        function baseReceiptData() {
            return {
                date: [invoice.createdAt, invoice.createdTime && invoice.createdTime.slice(11)].filter(Boolean).join(' '),
                cashier: invoice.cashier,
                customerName: invoice.customerId ? invoice.customerName : '',
                customerPhone: invoice.customerPhone, customerAddress: invoice.customerAddress,
                customerBalanceBefore: null, customerBalanceAfter: null
            };
        }
        const unitOf = qty => Number.isInteger(Number(qty)) ? 'قطعة' : 'كيلو';
        function nowLabel() {
            const d = new Date(), p = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours() % 12 || 12)}:${p(d.getMinutes())}${d.getHours() < 12 ? 'AM' : 'PM'}`;
        }

        function printReturnReceipt(returnId) {
            const trx = (invoice.returnTransactions || []).find(r => String(r.id) === String(returnId)) || { items: [], total: 0 };
            const extraRows = [];
            if (Number(trx.deliveryRefund) > 0) extraRows.push(['منها التوصيل', `${Number(trx.deliveryRefund).toFixed(2)} ج.م`]);
            if (Number(trx.cashRefund) > 0) extraRows.push(['مردود نقداً', `${Number(trx.cashRefund).toFixed(2)} ج.م`]);
            if (Number(trx.accountCredit) > 0) extraRows.push(['خصم من حساب العميل', `${Number(trx.accountCredit).toFixed(2)} ج.م`]);
            return NextStoreReceipt.printSales({
                ...baseReceiptData(),
                number: returnId,
                date: nowLabel(),
                items: trx.items.map(it => ({ name: it.name, unit: unitOf(it.quantity), price: it.price, quantity: it.quantity, total: it.total })),
                subtotal: trx.total, total: trx.total, totalLabel: 'إجمالي المرتجع',
                paid: null, due: 0, extraRows
            }, { titleText: 'إيصال مرتجع', headerText: `عن فاتورة رقم ${invoice.number}`, compact: true });
        }

        function printUpdatedInvoice() {
            const items = invoice.items.map(it => {
                const qty = Number((Number(it.quantity) - Number(it.returnedQty || 0)).toFixed(3));
                return { name: it.name, unit: unitOf(qty), price: it.price, quantity: qty, total: qty * Number(it.price) };
            }).filter(it => it.quantity > 0);
            const returned = Number(invoice.returnedTotal) || 0;
            const total = Math.max(0, (Number(invoice.total) || 0) - returned);
            return NextStoreReceipt.printSales({
                ...baseReceiptData(),
                number: invoice.number,
                items,
                subtotal: items.reduce((s, it) => s + it.total, 0),
                discount: invoice.discount, deliveryFee: invoice.deliveryFee,
                total, totalLabel: 'الإجمالي بعد المرتجع',
                paid: invoice.paidAmount, due: invoice.dueAmount,
                extraRows: returned ? [['قيمة الفاتورة الأصلية', `${Number(invoice.total).toFixed(2)} ج.م`], ['إجمالي المرتجعات', `${returned.toFixed(2)} ج.م`]] : []
            }, { titleText: 'فاتورة محدثة بعد المرتجع' });
        }

        // لو الشاشة اتفتحت من صفحة تانية نرجع لها، ولو اتفتحت مباشرة نفضل فيها بالفاتورة المحدثة
        function leaveOrStay() {
            if (document.referrer && new URL(document.referrer).origin === location.origin && !document.referrer.includes('/returns/partial')) history.back();
            else { history.replaceState(null, '', `?invoice=${encodeURIComponent(invoice.number)}`); editing ? location.reload() : init(); }
        }
        $('rtPrint').onclick = () => invoice && printReceipt(printUpdatedInvoice);
        // الخروج (Esc / زرار الخروج / X) من nextstore-nav: بيسأل بس لو فيه كميات متحددة ولسه ما اتحفظتش
        window.nsDirty = () => lines.some(l => l.qty > 0) && !saving && !(editing && lines.every(l => l.qty === r3((editing.items.find(i => String(i.id) === l.id) || {}).quantity || 0)));
        window.nsExitText = 'المرتجع لسه ما اتحفظش. هل تريد الخروج؟';
        load().then(() => $('rtSearch').focus());
    })();
    </script>
    <script src="/js/nextstore-approval.js"></script>
    @include('partials.receipt-kit')
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
