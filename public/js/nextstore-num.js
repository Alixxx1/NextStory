// خانات الأرقام في كل الصفحات: أرقام عربي ← إنجليزي، والعلامة العشرية بأي شكل (٫ ، ز و = مفتاح النقطة/الفاصلة والكيبورد عربي) ← نقطة.
// من غيرها "١٫٥" كانت بتتقري 1 أو 15 أو "كمية غير صحيحة" حسب الصفحة. الفاصلة "," نقطة برضو (1,5 = واحد ونص)، إلا في خانات الفلوس لو بعدها 3 أرقام (1,500 = ألف وخمسمية).
(() => {
    if (window.NSNum) return;
    const YES = /qty|quant|price|cost|amount|total|paid|balance|disc|fee|salary|percent|factor|weight|limit|stock|commission|bonus|deduct|allowance|numeric|\bnum\b|rate|profit|hours|days|accrued|\bsal|count/i, STRONG = /rate|price|amount|qty|cost|hours|days|salary/i;
    const NO = /phone|tel|mobile|code|barcode|search|date|name|note|address|pass|paper|link|url|national|account|card|tax|user|scan|find|query|filter/i;
    const isNum = el => {
        if (!el || el.tagName !== 'INPUT' || el.readOnly || !/^(text|number|tel|)$/.test(el.type)) return false;
        const id = `${el.id} ${el.name}`;
        if (el.type === 'number' || el.inputMode === 'decimal') return true;
        if (el.type === 'tel' || (NO.test(id + ' ' + el.placeholder) && !STRONG.test(id))) return false;
        return YES.test(id) || /numeric|qty|num-input|\bnum\b|price|amount/i.test(el.className);
    };
    const latin = s => String(s ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/٬/g, '').replace(/[٫،زو]/g, '.');
    const comma = s => !s.includes(',') ? s : /^-?\d{1,3}(,\d{3})+(\.\d*)?$/.test(s.trim()) && !/^-?0,/.test(s.trim()) ? s.replace(/,/g, '') : s.includes('.') ? s.replace(/,/g, '') : s.replace(',', '.').replace(/,/g, '');
    const MONEY = /price|cost|amount|total|paid|balance|disc|fee|salary|commission|bonus|deduct|allowance/i, QTY = /qty|quant|weight|stock|factor/i;
    const money = el => MONEY.test(`${el.id} ${el.name} ${el.className} ${el.dataset.f || ''}`) && !QTY.test(`${el.id} ${el.name}`);
    const set = (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); };
    document.addEventListener('beforeinput', e => {
        const el = e.target;
        if (!e.data || !isNum(el)) return;
        const t = latin(e.data).replace(/,/g, '.');
        if (t === e.data && t !== '.') return;
        if (t === e.data && !(el.type !== 'number' && el.value.includes('.') && !el.value.slice(el.selectionStart, el.selectionEnd).includes('.'))) return;
        e.preventDefault();
        if (e.data.includes(',')) el.nsComma = true;
        const sel = el.type === 'number' ? '' : el.value.slice(el.selectionStart, el.selectionEnd);
        if (t === '.' && el.value.includes('.') && !sel.includes('.')) { // نقطة تانية: 1,500,000 ← ألوف، وغير كده تتجاهل
            if (el.nsComma && money(el) && /^[1-9]\d{0,2}\.\d{3}$/.test(el.value)) set(el, el.value.replace('.', ''));
            return;
        }
        document.execCommand('insertText', false, t);
    }, true);
    const settle = el => { // فاصلة في خانة فلوس وبعدها 3 أرقام = ألوف (1,500)، وفي الكميات كسر (1,250 كيلو)
        if (!el || !el.nsComma) return;
        el.nsComma = false;
        if (isNum(el) && money(el) && /^[1-9]\d{0,2}\.\d{3}$/.test(el.value)) set(el, el.value.replace('.', ''));
    };
    document.addEventListener('focusout', e => settle(e.target), true);
    window.addEventListener('keydown', e => { if (['Enter', 'Tab', 'F9', 'F10', 'F12', 'ArrowUp', 'ArrowDown'].includes(e.key)) settle(e.target); }, true);
    document.addEventListener('paste', e => { // لصق: نفس التحويل
        const el = e.target; if (!isNum(el)) return;
        const raw = (e.clipboardData || window.clipboardData).getData('text').trim(), v = comma(latin(raw));
        if (v !== raw && /^-?[\d.]+$/.test(v)) { e.preventDefault(); document.execCommand('insertText', false, v); }
    }, true);
    window.NSNum = { parse: v => { const n = parseFloat(comma(latin(v)).replace(/[^\d.\-]/g, '')); return Number.isFinite(n) ? n : 0; }, isNum };
})();
