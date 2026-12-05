/* NSItemFind: باركود صنف في بحث الأرشيف ← كل الفواتير اللي فيها الصنف (الميزان بوزنه: نفس الوزن فوق) */
window.NSItemFind = (() => {
    const digits = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\s+/g, '');
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const qty = q => { const n = Number(q) || 0; return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/0+$/, ''); };
    const grams = w => w < 1 ? `${Math.round(w * 1000)} جرام` : `${qty(w)} كيلو`;
    // باركود = أرقام بس من 6 خانات فأكتر (رقم الطلب أقصر، والمبلغ فيه كسور)
    const isCode = v => /^\d{6,20}$/.test(digits(v));
    async function find(v) {
        const r = await fetch('/api/orders/archive?item=' + encodeURIComponent(digits(v)), { headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error('تعذر البحث');
        return r.json();
    }
    const lines = (o, m) => (o.items || []).filter(l => m.ids.includes(Number(l.item_id)));
    const cell = (o, m) => lines(o, m).map(l => `<b>${esc(l.name)}</b> × <span class="en-digit">${qty(l.qty)}</span>`).join('، ');
    function banner(el, d, onClear) {
        if (!d) { el.style.display = 'none'; el.innerHTML = ''; return; }
        const m = d.item_match, n = (d.orders || []).length, ex = (d.orders || []).filter(o => o.item_exact).length;
        el.style.display = '';
        el.innerHTML = m
            ? `<i class="fas fa-barcode"></i> فواتير فيها <b>${esc(m.name)}</b>${m.weight ? ` · الوزن <b class="en-digit">${grams(m.weight)}</b> (${ex ? `<b class="en-digit">${ex}</b> بنفس الوزن فوق` : 'مفيش فاتورة بنفس الوزن بالظبط'})` : ''} · <b class="en-digit">${n}</b> فاتورة${n >= 300 ? ' (آخر 300)' : ''} <button type="button" class="nsif-x">✕ رجوع</button>`
            : `<i class="fas fa-barcode"></i> ${esc(d.message || 'الباركود ده مش متسجل')} <button type="button" class="nsif-x">✕</button>`;
        el.querySelector('.nsif-x').onclick = onClear;
    }
    const css = document.createElement('style');
    css.textContent = '.nsif-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:#f0faf4;border:1px solid #bfe5cd;color:#14532d;border-radius:8px;padding:7px 12px;font-weight:700;font-size:13.5px}.nsif-bar .nsif-x{margin-inline-start:auto;border:1px solid #cbd5e1;background:#fff;border-radius:6px;padding:2px 10px;font-weight:700;color:#334155}tr.nsif-exact>td{background:#ecfdf3!important}';
    document.head.appendChild(css);
    return { isCode, digits, find, cell, banner };
})();
