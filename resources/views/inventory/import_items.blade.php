@extends('layouts.master')
@section('title', 'استيراد الأصناف من Excel | NextStore')
@section('content')
<script src="/vendor/xlsx/xlsx.full.min.js"></script>
<style>
    .workspace:has(.imp) { display: flex; min-height: 0; min-width: 0; padding: 10px 14px; overflow: hidden; }
    .imp { width: 100%; height: 100%; display: flex; flex-direction: column; gap: 10px; min-height: 0; font-family: Cairo, Tahoma, sans-serif; color: #0f172a; }
    .imp .n { font-family: Arial, sans-serif; font-weight: 700; }
    .imp-head { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 14px; flex: none; }
    .imp-head h1 { font-size: 17px; font-weight: 800; margin: 0; color: #17283d; }
    .imp-head p { margin: 0; font-size: 12.5px; color: #64748b; font-weight: 600; }
    .imp-head .sp { margin-inline-start: auto; display: flex; gap: 6px; }
    .imp-btn { height: 36px; padding: 0 14px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; border-radius: 7px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; cursor: pointer; }
    .imp-btn:hover { background: #f8fafc; border-color: #94a3b8; color: #1e293b; }
    .imp-btn i { color: #64748b; }
    .imp-btn.ok { background: #119744; border-color: #119744; color: #fff; }
    .imp-btn.ok:hover { background: #0d7a36; }
    .imp-btn.ok i { color: #fff; }
    .imp-btn:disabled { opacity: .45; cursor: not-allowed; }
    .imp-grid { flex: 1; min-height: 0; display: grid; grid-template-columns: 340px 1fr; gap: 10px; }
    .imp-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    .imp-card > h2 { font-size: 13px; font-weight: 800; color: #17283d; margin: 0; padding: 9px 12px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px; }
    .imp-card > h2 small { margin-inline-start: auto; color: #64748b; font-weight: 700; }
    .imp-side { padding: 10px 12px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; }
    .imp-drop { border: 1.5px dashed #94a3b8; border-radius: 8px; padding: 14px 10px; text-align: center; cursor: pointer; background: #f8fafc; font-weight: 700; font-size: 13px; color: #334155; }
    .imp-drop:hover, .imp-drop.over { border-color: #119744; background: #f0faf4; }
    .imp-drop i { font-size: 22px; color: #119744; display: block; margin-bottom: 4px; }
    .imp-map { display: grid; grid-template-columns: 112px 1fr; gap: 5px 8px; align-items: center; font-size: 12.5px; font-weight: 700; color: #475569; }
    .imp-map b { color: #dc2626; }
    .imp select, .imp input[type=text] { height: 32px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12.5px; font-weight: 700; padding: 0 8px; background: #fff; width: 100%; min-width: 0; }
    .imp select.on { border-color: #119744; background: #f0faf4; color: #0d7a36; }
    .imp select:focus, .imp input:focus { outline: none; border-color: #119744; box-shadow: 0 0 0 3px rgba(17,151,68,.12); }
    .imp-lbl { font-size: 12px; font-weight: 800; color: #17283d; margin-bottom: 4px; }
    .imp-seg { display: flex; border: 1px solid #cbd5e1; border-radius: 7px; overflow: hidden; }
    .imp-seg label { flex: 1; margin: 0; cursor: pointer; }
    .imp-seg input { display: none; }
    .imp-seg span { display: block; text-align: center; padding: 5px 4px; font-size: 12px; font-weight: 700; color: #475569; border-inline-start: 1px solid #e2e8f0; }
    .imp-seg label:first-child span { border: 0; }
    .imp-seg input:checked + span { background: #17283d; color: #fff; }
    .imp-hint { font-size: 11.5px; color: #64748b; font-weight: 600; margin-top: 4px; line-height: 1.6; }
    .imp-kpis { display: flex; gap: 6px; padding: 8px 12px; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; }
    .imp-kpi { border: 1px solid #e2e8f0; border-radius: 7px; padding: 3px 12px; font-size: 12.5px; font-weight: 700; color: #475569; background: #fff; cursor: pointer; display: flex; gap: 6px; align-items: center; }
    .imp-kpi b { font-family: Arial, sans-serif; color: #0f172a; }
    .imp-kpi.on { border-color: #17283d; box-shadow: inset 0 -2px 0 #17283d; }
    .imp-kpi.val { margin-inline-start: auto; cursor: default; background: #f8fafc; }
    .imp-wrap { flex: 1; overflow: auto; min-height: 0; }
    .imp-t { width: 100%; border-collapse: collapse; font-size: 13px; }
    .imp-t th { background: #e9edf2; color: #334155; font-weight: 800; padding: 7px 8px; position: sticky; top: 0; z-index: 1; white-space: nowrap; border-bottom: 1px solid #cbd5e1; text-align: right; }
    .imp-t td { padding: 5px 8px; border-bottom: 1px solid #eef2f5; white-space: nowrap; font-weight: 600; }
    .imp-t td.n, .imp-t th.n { text-align: center; }
    .imp-t tr.err td { background: #fef2f2; }
    .imp-t .old { color: #94a3b8; font-size: 11.5px; }
    .imp-st { display: inline-block; font-size: 11.5px; font-weight: 800; border-radius: 5px; padding: 1px 8px; border: 1px solid; }
    .imp-st.new { color: #0d7a36; background: #f0faf4; border-color: #bfe5cd; }
    .imp-st.upd { color: #1e40af; background: #eff6ff; border-color: #bfdbfe; }
    .imp-st.err { color: #b91c1c; background: #fff; border-color: #fecaca; }
    .imp-note { color: #b45309; font-size: 12px; font-weight: 700; white-space: normal; min-width: 140px; }
    .imp-t tr.err .imp-note { color: #b91c1c; }
    .imp-empty { padding: 60px 10px; text-align: center; color: #64748b; font-weight: 700; }
    .imp-foot { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
    .imp-foot span { font-size: 12.5px; font-weight: 700; color: #475569; }
    .imp-foot .imp-btn { margin-inline-start: auto; }
    @media (max-width: 900px) { .imp-grid { grid-template-columns: 1fr; } }
</style>

<div class="imp">
    <header class="imp-head">
        <div>
            <h1>استيراد أصناف من Excel</h1>
            <p>ارفع الملف، اربط الأعمدة، راجع الأصناف الجديدة والمتحدّثة، وبعدين احفظ.</p>
        </div>
        <div class="sp">
            <button type="button" class="imp-btn" id="impTemplate"><i class="fa-solid fa-download"></i> نموذج فاضي</button>
            <a href="/inventory/items" class="imp-btn"><i class="fa-solid fa-boxes-stacked"></i> أصناف المخزن</a>
        </div>
    </header>

    <div class="imp-grid">
        <section class="imp-card">
            <h2>1. الملف والأعمدة <small class="n" id="impFileInfo"></small></h2>
            <div class="imp-side">
                <div class="imp-drop" id="impDrop"><i class="fa-solid fa-file-arrow-up"></i><span id="impFileName">اضغط أو اسحب ملف (xlsx / xls / csv)</span></div>
                <input type="file" id="impFile" accept=".xlsx,.xls,.csv" hidden>
                <div class="imp-map" id="impMap"></div>
                <div>
                    <div class="imp-lbl">الكمية اللي في الملف</div>
                    <div class="imp-seg">
                        <label><input type="radio" name="qtyMode" value="add" checked><span>تتضاف على الرصيد</span></label>
                        <label><input type="radio" name="qtyMode" value="set"><span>هي الرصيد</span></label>
                        <label><input type="radio" name="qtyMode" value="skip"><span>تجاهلها</span></label>
                    </div>
                    <div class="imp-hint">الكمية بتدخل المخزن كحركة "رصيد افتتاحي / تسوية استيراد" بسعر الشراء اللي في الملف، فقيمة المخزون ومتوسط التكلفة بيتحسبوا صح.</div>
                </div>
                <div class="imp-map">
                    <span>التصنيف لو فاضي</span><input type="text" id="impDefCat" list="impCats" value="عام">
                    <span>الوحدة لو فاضية</span><input type="text" id="impDefUnit" list="impUnits" value="قطعة">
                </div>
                <datalist id="impCats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                <datalist id="impUnits"><option value="قطعة"><option value="كيلو"><option value="لتر"><option value="علبة"><option value="كرتونة"><option value="باكت"></datalist>
            </div>
        </section>

        <section class="imp-card">
            <h2>2. المراجعة قبل الحفظ</h2>
            <div class="imp-kpis" id="impKpis"></div>
            <div class="imp-wrap">
                <table class="imp-t">
                    <thead><tr><th class="n">#</th><th>الحالة</th><th>الباركود</th><th>اسم الصنف</th><th>التصنيف</th><th>الوحدة</th><th class="n">الكمية</th><th class="n">سعر الشراء</th><th class="n">سعر البيع</th><th class="n">جملة</th><th>ملاحظة</th></tr></thead>
                    <tbody id="impRows"><tr><td colspan="11" class="imp-empty">ارفع ملف الإكسيل عشان تظهر الأصناف هنا</td></tr></tbody>
                </table>
            </div>
            <div class="imp-foot">
                <span id="impStatus">الأعمدة اللي مش مربوطة مش بتتغير في الأصناف الموجودة.</span>
                <button type="button" class="imp-btn ok" id="impSave" disabled><i class="fa-solid fa-check"></i> <span>حفظ (F10)</span></button>
            </div>
        </section>
    </div>
</div>

<script>
(() => {
    const EXISTING = @json($existing); // [id, barcode, name, qty, cost, price, category, unit]
    const byBarcode = new Map(), byName = new Map();
    EXISTING.forEach(e => { e[1] && byBarcode.set(String(e[1]).trim(), e); byName.set(String(e[2]).trim(), e); });
    const FIELDS = [
        ['barcode', 'الباركود', ['باركود', 'الباركود', 'barcode', 'كود', 'الكود', 'code']],
        ['name', 'اسم الصنف', ['اسم الصنف', 'أسم الصنف', 'الصنف', 'الاسم', 'المنتج', 'name', 'item']],
        ['category', 'التصنيف', ['التصنيف', 'المجموعة', 'المجموعه', 'القسم', 'category']],
        ['unit', 'الوحدة', ['الوحدة', 'الوحده', 'unit']],
        ['qty', 'الكمية', ['الكمية', 'الكميه', 'الرصيد', 'العدد', 'qty', 'quantity']],
        ['buy_price', 'سعر الشراء', ['سعر الشراء', 'الشراء', 'التكلفة', 'التكلفه', 'cost']],
        ['retail_price', 'سعر البيع', ['سعر البيع', 'البيع', 'السعر', 'قطاعي', 'سعر القطاعي', 'price']],
        ['semi_wholesale_price', 'سعر نص جملة', ['نص جملة', 'سعر نص جملة', 'نصف جملة']],
        ['wholesale_price', 'سعر الجملة', ['سعر الجملة', 'جملة', 'الجملة', 'wholesale']],
        ['min_stock', 'حد الطلب', ['حد الطلب', 'الحد الأدنى', 'النواقص', 'min']],
    ];
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const digits = s => String(s ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).trim();
    const num = v => { const s = digits(v).replace(/[,٬\s]/g, '').replace('٫', '.'); if (s === '') return null; const n = Number(s.replace(/[^0-9.\-]/g, '')); return Number.isFinite(n) ? n : NaN; };
    const fmt = n => n == null ? '' : Number(n).toLocaleString('en-US', { maximumFractionDigits: 3 });
    let headers = [], raw = [], rows = [], view = 'all';

    $('impMap').innerHTML = FIELDS.map(([k, label]) => `<span>${label}${k === 'name' ? ' <b>*</b>' : ''}</span><select data-f="${k}" disabled><option value="">— مش موجود —</option></select>`).join('');

    function readFile(file) {
        $('impFileName').textContent = file.name;
        const fr = new FileReader();
        fr.onload = e => {
            let matrix = [];
            try {
                const wb = XLSX.read(new Uint8Array(e.target.result), { type: 'array' });
                matrix = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, defval: '', raw: false });
            } catch (err) { return Swal.fire('الملف ده مش مقروء', 'اتأكد إنه ملف Excel أو CSV سليم.', 'error'); }
            const h = matrix.findIndex(r => (r || []).filter(c => String(c).trim() !== '').length >= 2);
            if (h < 0) return Swal.fire('الملف فاضي', 'مفيش صف فيه أسماء أعمدة.', 'warning');
            headers = matrix[h].map((t, i) => String(t).trim() || `عمود ${i + 1}`);
            raw = matrix.slice(h + 1).filter(r => (r || []).some(c => String(c).trim() !== ''));
            $('impFileInfo').textContent = `${raw.length} سطر`;
            document.querySelectorAll('#impMap select').forEach(sel => {
                const kw = FIELDS.find(f => f[0] === sel.dataset.f)[2];
                sel.innerHTML = '<option value="">— مش موجود —</option>' + headers.map((t, i) => `<option value="${i}">${esc(t)}</option>`).join('');
                const norm = s => s.replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').toLowerCase();
                let i = headers.findIndex(t => kw.some(k => norm(t) === norm(k)));
                if (i < 0) i = headers.findIndex(t => kw.some(k => norm(k).length > 3 && norm(t).includes(norm(k))));
                sel.value = i < 0 ? '' : String(i);
                sel.disabled = false;
            });
            // عمود واحد ما يتربطش بخانتين: الأدق (بالظبط) يكسب
            const used = new Set();
            document.querySelectorAll('#impMap select').forEach(sel => { if (sel.value !== '' && used.has(sel.value)) sel.value = ''; else if (sel.value !== '') used.add(sel.value); });
            build();
        };
        fr.readAsArrayBuffer(file);
    }

    function build() {
        const map = {};
        document.querySelectorAll('#impMap select').forEach(sel => { map[sel.dataset.f] = sel.value === '' ? null : +sel.value; sel.classList.toggle('on', sel.value !== ''); });
        const qtyMode = document.querySelector('[name=qtyMode]:checked').value, seen = new Map();
        rows = raw.map((r, idx) => {
            const g = k => map[k] == null ? '' : String(r[map[k]] ?? '').trim();
            const o = { line: idx + 1, name: g('name'), barcode: digits(g('barcode')).replace(/\.0+$/, ''), category: g('category'), unit: g('unit'), notes: [] };
            ['qty', 'buy_price', 'retail_price', 'semi_wholesale_price', 'wholesale_price', 'min_stock'].forEach(k => { o[k] = map[k] == null ? null : num(g(k)); });
            // كل سطر في الملف = صنف لوحده (من غير دمج ولا تجاهل): من غير اسم ← "بدون اسم"، وباركود مكرر في الملف ← باركود تلقائي جديد
            if (!o.name) { o.name = 'بدون اسم'; o.notes.push('من غير اسم (اتسجل "بدون اسم")'); }
            o.name = o.name.slice(0, 190);
            if (o.barcode && seen.has(o.barcode)) { o.notes.push(`الباركود ${o.barcode} مكرر مع سطر ${seen.get(o.barcode)} (اتعمل له باركود جديد)`); o.barcode = ''; }
            else if (o.barcode) seen.set(o.barcode, o.line);
            const ex = o.barcode ? byBarcode.get(o.barcode) : null;
            o.ex = ex || null;
            o.err = '';
            ['qty', 'buy_price', 'retail_price', 'semi_wholesale_price', 'wholesale_price', 'min_stock'].forEach(k => {
                const bad = Number.isNaN(o[k]) || (k !== 'qty' && o[k] < 0);
                if (bad) { o.notes.push(FIELDS.find(f => f[0] === k)[1] + ' مش رقم مفهوم (اتساب فاضي)'); o[k] = null; }
            });
            if (o.qty < 0) o.notes.push('كمية بالسالب');
            if (!o.err) {
                const cost = o.buy_price ?? (ex ? ex[4] : null), price = o.retail_price ?? (ex ? ex[5] : null);
                if (cost != null && price != null && price > 0 && cost > price) o.notes.push('الشراء أكبر من البيع');
                if (!ex && !o.retail_price) o.notes.push('من غير سعر بيع');
                if (o.qty > 0 && qtyMode !== 'skip' && cost == null) o.notes.push('كمية من غير سعر شراء (التكلفة 0)');
                if (ex && o.barcode && ex[2] !== o.name) o.notes.push(`الاسم هيتغير من: ${ex[2]}`);
                o.newQty = o.qty == null || qtyMode === 'skip' ? null : (qtyMode === 'set' ? o.qty : (ex ? ex[3] : 0) + o.qty);
                o.value = o.newQty == null ? 0 : (o.newQty - (ex ? ex[3] : 0)) * (cost || 0);
            }
            return o;
        });
        rows.forEach(o => { if (o.err) return; const ex = o.ex, cost = o.buy_price ?? (ex ? ex[4] : null);
            o.newQty = o.qty == null || qtyMode === 'skip' ? null : (qtyMode === 'set' ? o.qty : (ex ? ex[3] : 0) + o.qty);
            o.value = o.newQty == null ? 0 : (o.newQty - (ex ? ex[3] : 0)) * (cost || 0); });
        render();
    }

    function render() {
        const ok = rows.filter(r => !r.err), c = { all: rows.length, new: ok.filter(r => !r.ex).length, upd: ok.filter(r => r.ex).length, err: rows.length - ok.length };
        const value = ok.reduce((s, r) => s + r.value, 0);
        $('impKpis').innerHTML = [['all', 'الكل'], ['new', 'جديد'], ['upd', 'تحديث'], ['err', 'أخطاء']].map(([k, t]) => `<button type="button" class="imp-kpi ${view === k ? 'on' : ''}" data-v="${k}">${t} <b>${c[k]}</b></button>`).join('')
            + `<span class="imp-kpi val">قيمة الكمية الداخلة <b>${fmt(Math.round(value * 100) / 100)}</b> ج.م</span>`;
        const list = rows.filter(r => view === 'all' || (view === 'err' ? r.err : !r.err && (view === 'new') === !r.ex));
        $('impRows').innerHTML = list.length ? list.slice(0, 1500).map(r => {
            const ex = r.ex, st = r.err ? '<span class="imp-st err">خطأ</span>' : ex ? '<span class="imp-st upd">تحديث</span>' : '<span class="imp-st new">جديد</span>';
            const was = (v, old) => ex && v != null && old != null && +old !== +v ? ` <span class="old">(كان ${fmt(old)})</span>` : '';
            const qty = r.newQty == null ? (ex ? `<span class="old">${fmt(ex[3])}</span>` : '') : fmt(r.newQty) + (ex ? ` <span class="old">(كان ${fmt(ex[3])})</span>` : '');
            return `<tr class="${r.err ? 'err' : ''}"><td class="n">${r.line}</td><td>${st}</td><td class="n">${esc(r.barcode) || (ex ? '' : '<span class="old">تلقائي</span>')}</td><td>${esc(r.name)}</td>
                <td>${esc(r.category || (ex ? ex[6] : $('impDefCat').value))}</td><td>${esc(r.unit || (ex ? ex[7] : $('impDefUnit').value))}</td><td class="n">${qty}</td>
                <td class="n">${fmt(r.buy_price)}${was(r.buy_price, ex && ex[4])}</td><td class="n">${fmt(r.retail_price)}${was(r.retail_price, ex && ex[5])}</td><td class="n">${fmt(r.wholesale_price)}</td>
                <td class="imp-note">${esc(r.err || r.notes.join('، '))}</td></tr>`;
        }).join('') : `<tr><td colspan="11" class="imp-empty">${rows.length ? 'مفيش سطور هنا' : (raw.length ? 'اربط عمود "اسم الصنف" عشان تظهر الأصناف' : 'ارفع ملف الإكسيل عشان تظهر الأصناف هنا')}</td></tr>`;
        $('impSave').disabled = !ok.length;
        $('impSave').querySelector('span').textContent = ok.length ? `حفظ ${ok.length} صنف (F10)` : 'حفظ (F10)';
        $('impStatus').textContent = `كل سطر في الملف (${rows.length}) هيتسجل صنف لوحده. ` + 'الأعمدة اللي مش مربوطة مش بتتغير في الأصناف الموجودة.';
    }

    async function save() {
        const ok = rows.filter(r => !r.err);
        if (!ok.length || $('impSave').disabled) return;
        const qtyMode = document.querySelector('[name=qtyMode]:checked').value;
        const q = await Swal.fire({ title: 'حفظ الاستيراد؟', html: `جديد: <b>${ok.filter(r => !r.ex).length}</b> — تحديث: <b>${ok.filter(r => r.ex).length}</b>`, icon: 'question', showCancelButton: true, confirmButtonText: 'حفظ', cancelButtonText: 'رجوع', confirmButtonColor: '#119744' });
        if (!q.isConfirmed) return;
        $('impSave').disabled = true;
        const batch = new Date().toISOString().replace(/\D/g, '').slice(2, 14), tot = { created: 0, updated: 0, stockValue: 0, skipped: [] };
        const pick = r => Object.fromEntries(Object.entries({ name: r.name, barcode: r.barcode, category: r.category, unit: r.unit, qty: r.qty, buy_price: r.buy_price, retail_price: r.retail_price, semi_wholesale_price: r.semi_wholesale_price, wholesale_price: r.wholesale_price, min_stock: r.min_stock }).filter(([, v]) => v !== null && v !== ''));
        try {
            for (let i = 0; i < ok.length; i += 200) {
                $('impStatus').textContent = `جاري الحفظ... ${Math.min(i + 200, ok.length)} / ${ok.length}`;
                const res = await fetch('/api/inventory/import-items/process', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ rows: ok.slice(i, i + 200).map(pick), qtyMode, batch, defaultCategory: $('impDefCat').value, defaultUnit: $('impDefUnit').value }),
                });
                const out = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(out.message || 'حصل خطأ أثناء الحفظ');
                ['created', 'updated', 'stockValue'].forEach(k => tot[k] += +out[k] || 0);
                tot.skipped.push(...(out.skipped || []));
            }
            await Swal.fire({ icon: 'success', title: 'تم الاستيراد', confirmButtonColor: '#119744', confirmButtonText: 'أصناف المخزن',
                html: `أصناف جديدة: <b>${tot.created}</b><br>أصناف اتحدثت: <b>${tot.updated}</b><br>قيمة الكمية الداخلة: <b>${fmt(Math.round(tot.stockValue * 100) / 100)}</b> ج.م`
                    + (tot.skipped.length ? `<div style="margin-top:8px;color:#b45309;font-size:13px">ملاحظات: ${tot.skipped.map(esc).join('<br>')}</div>` : '') });
            location.href = '/inventory/items';
        } catch (e) {
            Swal.fire('ما اتحفظش', e.message, 'error');
            $('impSave').disabled = false;
            $('impStatus').textContent = 'الحفظ وقف — الأجزاء اللي قبل الخطأ اتحفظت.';
        }
    }

    const drop = $('impDrop');
    drop.onclick = () => $('impFile').click();
    $('impFile').onchange = e => e.target.files[0] && readFile(e.target.files[0]);
    drop.ondragover = e => { e.preventDefault(); drop.classList.add('over'); };
    drop.ondragleave = () => drop.classList.remove('over');
    drop.ondrop = e => { e.preventDefault(); drop.classList.remove('over'); e.dataTransfer.files[0] && readFile(e.dataTransfer.files[0]); };
    document.querySelectorAll('#impMap select, [name=qtyMode]').forEach(el => el.addEventListener('change', build));
    ['impDefCat', 'impDefUnit'].forEach(id => $(id).addEventListener('input', render));
    $('impKpis').onclick = e => { const b = e.target.closest('[data-v]'); if (b) { view = b.dataset.v; render(); } };
    $('impSave').onclick = save;
    document.addEventListener('keydown', e => { if (e.key === 'F10') { e.preventDefault(); save(); } });
    $('impTemplate').onclick = () => {
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([FIELDS.map(f => f[1]), ['6221234567890', 'مثال: شاي 250 جرام', 'مشروبات', 'قطعة', 24, 38.5, 45, '', 42, 5]]), 'الأصناف');
        XLSX.writeFile(wb, 'نموذج استيراد الأصناف.xlsx');
    };
})();
</script>
@endsection
