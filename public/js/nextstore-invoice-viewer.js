(function () {
    'use strict';
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const num = v => Number(v) || 0;
    const money = v => { const n = num(v); return (Number.isInteger(n) ? String(n) : n.toFixed(2)); };
    const qty = v => String(Number(num(v).toFixed(3)));
    let current = null;
    let options = {};

    function metrics(o) {
        const gross = num(o.grossTotal), service = num(o.service), disc = num(o.invoiceDiscount);
        const rounding = num(o.rounding);
        const net = gross + service - disc + rounding, returns = num(o.returnsValue), paid = num(o.paid), cost = num(o.cost);
        return { gross, service, disc, rounding, net, returns, paid, cost, itemDisc: num(o.itemDiscount), due: Math.max(0, net - returns - paid), profit: net - returns - cost };
    }

    const lineTotal = it => num(it.total) || num(it.qty) * num(it.price);
    /** الفاتورة بعد المرتجع: الأصناف بالكمية الباقية (اللي رجع كله بيتشال) والإجمالي = الصافي − المرتجع */
    function afterReturns(o) {
        const m = metrics(o);
        const items = (o.items || []).map(it => ({ ...it, left: num(it.qty) - num(it.returned_qty) })).filter(it => it.left > 0.0005)
            .map(it => ({ name: it.name, unit: Number.isInteger(num(it.left)) ? 'قطعة' : 'كيلو', price: it.price, quantity: Number(it.left.toFixed(3)), total: Math.round(lineTotal(it) * it.left / (num(it.qty) || 1) * 100) / 100 }));
        const total = Math.max(0, Math.round((m.net - m.returns) * 100) / 100);
        const sub = items.reduce((s, x) => s + x.total, 0);
        const disc = Math.max(0, Math.round((sub + m.service - total) * 100) / 100); // الخصم بعد المرتجع (عشان الإجمالي يطابق)
        const paid = Math.min(m.paid, total);
        return { items, subtotal: sub, discount: disc, total, paid, due: Math.max(0, Math.round((total - paid) * 100) / 100) };
    }

    function card(title, strong, lines) {
        return `<div class="iv-card"><h6>${title}</h6><div class="iv-strong">${strong}</div>${lines.filter(Boolean).map(l => `<div class="iv-line">${l}</div>`).join('')}</div>`;
    }

    function row(label, value, cls = '') {
        return `<div class="iv-row ${cls}"><span>${label}</span><b class="en-digit">${value}</b></div>`;
    }

    function render(o) {
        const m = metrics(o);
        const items = Array.isArray(o.items) ? o.items : [];
        const isCash = !o.customerId;
        $('ivTitle').innerHTML = `فاتورة رقم <span class="en-digit">#${esc(o.orderNo)}</span>`;
        $('ivHeadTotal').textContent = `${money(m.net)} ج.م`;
        $('ivChips').innerHTML = [
            `<span class="iv-chip">${esc(o.orderType || 'استلام')}</span>`,
            o.status === 'suspended' ? '<span class="iv-chip is-warn">معلقة</span>' : '',
            o.deleted ? '<span class="iv-chip is-danger">ملغاة</span>' : '',
            m.returns > 0 ? '<span class="iv-chip is-warn">عليها مرتجع</span>' : ''
        ].join('');
        $('ivCards').innerHTML = [
            card('العميل', `${esc(o.customerName || 'عميل نقدي')}${o.customerVip ? ' <b style="background:#17283d;color:#f5c518;border-radius:4px;padding:0 5px;font:800 11px Arial">VIP</b>' : ''}${o.customerCode ? ` <span class="text-muted en-digit" style="font-size:12px">#${esc(o.customerCode)}</span>` : ''}`, [
                o.customerPhone ? `<i class="fas fa-phone ms-1 text-muted"></i><span class="en-digit">${esc(o.customerPhone)}</span>` : '',
                o.customerAddress ? `<i class="fas fa-location-dot ms-1 text-muted"></i>${esc(o.customerAddress)}${o.customerZone ? ` (${esc(o.customerZone)})` : ''}` : ''
            ]),
            card('الإنشاء', `<span class="en-digit">${esc(o.createdAt || '—')}</span>`, [`بواسطة: ${esc(o.createdBy || '—')}`, o.createdDevice && o.createdDevice !== '—' ? `الجهاز: ${esc(o.createdDevice)}` : '']),
            card('الإغلاق', o.closedAt ? `<span class="en-digit">${esc(o.closedAt)}</span>` : 'لم تُغلق', [o.confirmedBy ? `بواسطة: ${esc(o.confirmedBy)}` : '']),
            card('التوصيل والخزنة', esc(o.courier || 'بدون مندوب'), [o.courierPhone ? `تليفون الطيار: <span class="en-digit">${esc(o.courierPhone)}</span>` : '', `الخزنة: ${esc(o.safe || '—')}`, o.shift ? `الوردية: ${esc(o.shift)}` : ''])
        ].join('');
        $('ivNote').innerHTML = [
            o.deleted && o.cancelReason ? `<div class="iv-note" style="background:#fef2f2;border-color:#fecaca;color:#991b1b"><i class="fas fa-ban ms-1"></i> أُلغيت بواسطة ${esc(o.cancelledBy || '—')}: ${esc(o.cancelReason)}</div>` : '',
            o.note ? `<div class="iv-note"><i class="fas fa-note-sticky ms-1"></i> ${esc(o.note)}</div>` : ''
        ].join('');
        // عليها مرتجع: الشاشة نصين — الفاتورة الأصلية ← بعد المرتجع
        const hasRet = m.returns > 0 && items.some(it => num(it.returned_qty) > 0);
        $('ivSplit').hidden = !hasRet; $('ivSingle').hidden = hasRet;
        if (hasRet) {
            const after = afterReturns(o);
            $('ivBefore').innerHTML = items.map(it => `<tr class="${num(it.returned_qty) > 0 ? 'iv-hit' : ''}"><td class="iv-name">${esc(it.name)}</td><td class="en-digit">${qty(it.qty)}</td><td class="en-digit">${money(it.price)}</td><td class="en-digit fw-bold">${money(lineTotal(it))}</td></tr>`).join('');
            $('ivAfter').innerHTML = items.map(it => { const left = num(it.qty) - num(it.returned_qty), r = num(it.returned_qty);
                return `<tr class="${left <= 0.0005 ? 'iv-gone' : r > 0 ? 'iv-hit' : ''}"><td class="iv-name">${esc(it.name)}${r > 0 ? `<small class="iv-retq">رجع <span class="en-digit">${qty(r)}</span></small>` : ''}</td><td class="en-digit">${left <= 0.0005 ? '0' : qty(left)}</td><td class="en-digit">${money(it.price)}</td><td class="en-digit fw-bold">${money(lineTotal(it) * Math.max(0, left) / (num(it.qty) || 1))}</td></tr>`; }).join('');
            $('ivBeforeTotal').textContent = `${money(m.net)} ج.م`;
            $('ivAfterTotal').textContent = `${money(after.total)} ج.م`;
            $('ivRetTotal').textContent = `${money(m.returns)} ج.م`;
        }
        $('ivItems').innerHTML = items.length ? items.map((it, i) => `<tr>
                <td class="en-digit">${i + 1}</td>
                <td class="iv-name">${esc(it.name)}${it.is_external ? '<span class="iv-ext">خوارج</span>' : ''}</td>
                <td class="iv-cat">${esc(it.category_name || '—')}</td>
                <td class="en-digit text-muted">${esc(it.barcode || '—')}</td>
                <td class="en-digit">${qty(it.qty)}</td>
                <td class="en-digit ${num(it.returned_qty) > 0 ? 'iv-returned' : 'text-muted'}">${num(it.returned_qty) > 0 ? qty(it.returned_qty) : '—'}</td>
                <td class="en-digit">${money(it.price)}</td>
                <td class="en-digit fw-bold">${money(it.total || num(it.qty) * num(it.price))}</td>
            </tr>`).join('') : '<tr><td colspan="8" class="py-5 text-muted">لا توجد أصناف مسجلة في هذه الفاتورة</td></tr>';
        const units = items.reduce((s, it) => s + num(it.qty), 0);
        $('ivSummary').innerHTML = `
            <h6><i class="fas fa-receipt ms-1 text-muted"></i> ملخص الفاتورة</h6>
            ${row('عدد الأصناف', items.length)}
            ${row('عدد الوحدات', qty(units))}
            <div class="iv-sep"></div>
            ${row('الإجمالي', `${money(m.gross)} ج.م`)}
            ${m.itemDisc > 0 ? row('خصم الأصناف', `${money(m.itemDisc)} ج.م`, 'is-minus') : ''}
            ${m.disc > 0 ? row('خصم الفاتورة', `${money(m.disc)} ج.م`, 'is-minus') : ''}
            ${m.service > 0 ? row('رسوم التوصيل', `${money(m.service)} ج.م`) : ''}
            ${m.rounding ? row('فرق التقريب', `${m.rounding > 0 ? '+' : ''}${money(m.rounding)} ج.م`) : ''}
            <div class="iv-total"><span>صافي الفاتورة</span><b class="en-digit">${money(m.net)} ج.م</b></div>
            ${row('المدفوع', `${money(m.paid)} ج.م`)}
            ${m.due > 0 ? row('المتبقي (آجل)', `${money(m.due)} ج.م`, 'is-minus') : ''}
            ${m.returns > 0 ? row('المرتجع', `${money(m.returns)} ج.م`, 'is-minus') + `<div class="iv-total" style="background:#eef2ff;border-color:#c7d2fe"><span style="color:#3730a3">الفاتورة بعد المرتجع</span><b class="en-digit" style="color:#3730a3">${money(Math.max(0, m.net - m.returns))} ج.م</b></div>` : ''}
            ${options.showProfits ? `<div class="iv-sep"></div>${row('التكلفة', `${money(m.cost)} ج.م`)}${row('الربح', `${money(m.profit)} ج.م`, 'iv-profit')}` : ''}`;
        $('ivBtnReturn').disabled = Boolean(o.deleted) || o.status === 'suspended';
        $('ivBtnCustomer').disabled = isCash;
        $('ivBtnCost').classList.toggle('d-none', typeof options.onEditCost !== 'function');
    }

    async function printCopy() {
        const o = current, btn = $('ivBtnPrint');
        if (!o || btn.disabled) return;
        const m = metrics(o);
        const label = (icon, text, done) => { btn.innerHTML = `<i class="fas ${icon}"></i> <span>${text}</span>${done ? '' : ' <kbd>P</kbd>'}`; btn.classList.toggle('is-done', !!done); };
        btn.disabled = true;
        label('fa-spinner fa-spin', 'جاري الطباعة...', true);
        try {
            const head = {
                number: o.orderNo, date: o.createdAt, cashier: o.createdBy, vip: !!o.customerVip, customerCode: o.orderType === 'توصيل' ? o.customerCode : '', dispatchCode: o.orderType === 'توصيل' ? (window.NextStoreDispatch ? NextStoreDispatch.code(o.orderNo) : '99' + String(o.orderNo).padStart(8, '0')) : '',
                customerName: o.customerId ? o.customerName : '', customerPhone: o.customerPhone, customerAddress: o.customerAddress, customerBalanceBefore: null, customerBalanceAfter: null };
            // عليها مرتجع ← النسخة المطبوعة هي الفاتورة بعد المرتجع
            const a = m.returns > 0 ? afterReturns(o) : null;
            await window.NextStoreReceipt.printSales(a ? { ...head, items: a.items, subtotal: a.subtotal, discount: a.discount, deliveryFee: m.service, total: a.total, totalBeforeRounding: a.total, rounding: 0, paid: a.paid, due: a.due }
                : { ...head, items: (o.items || []).map(it => ({ name: it.name, unit: Number.isInteger(num(it.qty)) ? 'قطعة' : 'كيلو', price: it.price, quantity: it.qty, total: lineTotal(it) })),
                    subtotal: m.gross, discount: m.disc, deliveryFee: m.service, total: m.net, totalBeforeRounding: m.net - m.rounding, rounding: m.rounding, paid: m.paid, due: m.due },
                { titleText: a ? 'نسخة فاتورة (بعد المرتجع)' : 'نسخة فاتورة' });
            label('fa-check', 'اتبعتت للطابعة', true);
        } catch (error) {
            if (window.Swal) Swal.fire('تعذرت الطباعة', error.message || 'تحقق من إعدادات الطابعة.', 'error');
        }
        setTimeout(() => { btn.disabled = false; label('fa-print', 'طباعة نسخة'); }, 1500);
    }

    function modal() {
        return bootstrap.Modal.getOrCreateInstance($('nsInvoiceViewer'));
    }

    document.addEventListener('DOMContentLoaded', () => {
        $('ivBtnPrint').addEventListener('click', printCopy);
        $('ivBtnReturn').addEventListener('click', () => current && (window.location.href = `/pos/returns/partial?invoice=${encodeURIComponent(current.orderNo)}`));
        $('ivBtnCustomer').addEventListener('click', () => current && current.customerId && (window.location.href = `/customers/show?id=${encodeURIComponent(current.customerId)}`));
        $('ivBtnCost').addEventListener('click', () => current && options.onEditCost && options.onEditCost(current));
        // P (أو ح بالكيبورد العربي) يطبع نسخة وانت فاتح الفاتورة
        $('nsInvoiceViewer').addEventListener('keydown', e => {
            if (['p', 'P', 'ح'].includes(e.key) && !/INPUT|TEXTAREA/.test(e.target.tagName)) { e.preventDefault(); printCopy(); }
        });
        $('nsInvoiceViewer').addEventListener('shown.bs.modal', () => $('ivBtnPrint').focus());
    });

    window.NextStoreInvoiceViewer = {
        open(order, opts = {}) {
            if (!order) return;
            current = order;
            options = opts;
            render(order);
            modal().show();
        },
        refresh(order) {
            if (current && order && String(order.id) === String(current.id)) { current = order; render(order); }
        },
        hide() { modal().hide(); }
    };
})();
