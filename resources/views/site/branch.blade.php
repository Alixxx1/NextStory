<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>الموقع | NextStore</title>
<link href="/vendor/fonts/fonts.css" rel="stylesheet"><link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="/css/nextstore-erp.css">
<link rel="stylesheet" href="/css/nextstore-site-branch.css?v={{ @filemtime(public_path('css/nextstore-site-branch.css')) }}">
<link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp sb-page">
<header class="sb-top">
    <span class="sb-logo"></span>
    <div class="sb-ttl"><h1>الموقع</h1><small>{{ $shop }}</small></div>
    <span class="sb-link {{ $linked ? 'on' : '' }}"><i></i>{{ $linked ? 'مربوط بالموقع' : 'الفرع مش مربوط بالموقع' }}</span>
    <span class="sb-sync" id="sync"></span>
    <button type="button" class="sb-btn" id="refresh">تحديث</button>
    <button type="button" class="sb-btn exit-btn" onclick="window.NextStoreNav ? NextStoreNav.requestClose() : history.back()">خروج</button>
</header>
<div class="sb-main">
    <aside class="sb-menu" id="menu">
        <small>الطلبات</small>
        <button data-v="new" class="on"><i class="fas fa-inbox"></i><span>الطلبات الجديدة</span><b data-c="new"></b></button>
        <button data-v="open"><i class="fas fa-box-open"></i><span>طلبات شغالة</span><b data-c="open"></b></button>
        <button data-v="done"><i class="fas fa-circle-check"></i><span>اتسلّمت</span></button>
        <button data-v="cancelled"><i class="fas fa-ban"></i><span>اتلغت</span></button>
        <small>الموقع</small>
        <button data-v="info"><i class="fas fa-store"></i><span>بيانات الموقع</span></button>
        <button data-v="zones"><i class="fas fa-map-location-dot"></i><span>مناطق التوصيل</span></button>
        <button data-v="pay"><i class="fas fa-wallet"></i><span>طرق الدفع</span></button>
        <button data-v="arrival"><i class="fas fa-bell"></i><span>لما الطلب يوصل</span></button>
        <a class="sb-visit" id="openSite" href="#" target="_blank" rel="noopener" hidden><i class="fas fa-arrow-up-right-from-square"></i><span>فتح الموقع زي العميل</span></a>
    </aside>
    <main class="sb-body" id="body"></main>
</div>
<div class="sb-toast" id="toast" hidden></div>

<template id="tOrder">
    <div class="od-head"><button type="button" class="sb-btn" data-a="back">رجوع</button><div class="od-no"><small>طلب رقم</small><h2></h2></div><span class="od-st"></span><span class="od-inv"></span><span class="od-code"></span></div>
    <div class="od-alert" hidden></div>
    <div class="od-grid">
        <section class="sb-card od-items">
            <h3>الأصناف <small>عدّل الكمية أو امسح اللي خلص، أو ضيف صنف من المخزن</small></h3>
            <table class="sb-t"><thead><tr><th>الصنف</th><th class="n">الرصيد</th><th class="n">الكمية</th><th class="n">السعر</th><th class="n">الإجمالي</th><th></th></tr></thead><tbody></tbody></table>
            <div class="od-add"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="إضافة صنف من المخزن (اسم أو باركود)" autocomplete="off"><div class="od-res" hidden></div></div>
            <div class="od-sum"><span>الأصناف <b data-s="sub"></b></span><span>التوصيل <b data-s="del"></b></span><span class="t">الإجمالي <b data-s="tot"></b></span></div>
            <div class="od-chg" hidden></div>
        </section>
        <section class="od-side">
            <div class="sb-card od-who"></div>
            <div class="sb-card od-pay"></div>
            <div class="sb-card od-msg">
                <h3>رسالة للعميل</h3>
                <div class="od-hist"></div>
                <textarea rows="5" placeholder="الرسالة بتظهر للعميل في صفحة طلبه على الموقع"></textarea>
                <div class="od-row"><button type="button" class="sb-btn" data-a="auto">رسالة بالتعديلات</button><button type="button" class="sb-btn" data-a="wa">واتساب</button><button type="button" class="sb-btn g" data-a="send">إرسال على الموقع</button></div>
            </div>
        </section>
    </div>
    <div class="od-bar"></div>
</template>

<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
<script>
(() => {
    const $ = (s, el = document) => el.querySelector(s), $$ = (s, el = document) => [...el.querySelectorAll(s)];
    const body = $('#body'), esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = n => (+n || 0).toFixed(2), qf = n => String(+(+n).toFixed(3));
    const H = () => ({ 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content });
    const toast = (t, bad) => { const e = $('#toast'); e.textContent = t; e.className = 'sb-toast' + (bad ? ' bad' : ''); e.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(() => e.hidden = true, 3200); };
    async function api(url, data, method) {
        const r = await fetch(url, data === undefined && !method ? { headers: H() } : { method: method || 'POST', headers: H(), body: JSON.stringify(data || {}) });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(j.message || 'حصل خطأ');
        return j;
    }
    const STC = { new: 'y', seen: 'y', ready: 'g', out: 'g', done: '', cancelled: 'r' };
    let view = 'new', S = null, cur = null;

    /* ===== قوايم الطلبات ===== */
    async function list(v) {
        const d = await api('/api/site/orders?tab=' + v);
        Object.entries(d.counts).forEach(([k, n]) => { const b = $(`[data-c="${k}"]`); if (b) b.textContent = n || ''; });
        if (view !== v || cur) return;
        const title = $(`[data-v="${v}"]`).firstChild.textContent.trim();
        const k = d.stats, kpi = (t, v, c = '') => `<div class="kp ${c}"><small>${t}</small><b>${v}</b></div>`;
        body.innerHTML = `<div class="kpis">${kpi('طلبات جديدة', k.new, 'y')}${kpi('بيتجهّز', k.ready)}${kpi('خرج مع الطيار', k.out)}${kpi('طلبات النهارده', k.today)}${kpi('قيمة طلبات النهارده', fmt(k.today_total), 'g')}</div>
            <div class="sb-h"><h2>${title}</h2><input type="search" class="sb-q" placeholder="بحث برقم الطلب أو الاسم أو التليفون"></div>
            <div class="sb-card"><table class="sb-t click"><thead><tr><th>رقم الطلب</th><th>العميل</th><th>المنطقة</th><th>الدفع</th><th class="n">الإجمالي</th><th>الحالة</th><th>الوقت</th></tr></thead><tbody>${d.orders.map(o => `
            <tr data-id="${o.id}" class="${o.unseen ? 'unseen' : ''}"><td class="n no">${esc(o.no)}${o.edit ? '<small class="tg">العميل زوّد</small>' : ''}</td><td>${esc(o.name)}<small dir="ltr">${esc(o.phone)}</small></td><td>${esc(o.zone || '')}</td>
            <td>${esc(o.pay)}${o.pay_status === 'pending' ? '<small class="r">التحويل محتاج مراجعة</small>' : ''}</td><td class="n">${fmt(o.total)}</td><td><span class="st ${STC[o.status]}">${esc(o.status_label)}</span>${o.dirty ? '<small class="r">لسه ما اتبعتش للموقع</small>' : ''}</td><td class="n">${esc(String(o.at || '').slice(5, 16))}</td></tr>`).join('') || '<tr><td colspan="7" class="empty">مفيش طلبات هنا</td></tr>'}</tbody></table></div>`;
        const q = $('.sb-q'); q.value = list.q || ''; q.oninput = () => { list.q = q.value; $$('tbody tr[data-id]').forEach(tr => tr.hidden = !tr.textContent.includes(q.value.trim())); }; q.oninput();
    }
    body.addEventListener('click', e => { const tr = e.target.closest('tr[data-id]'); if (tr && !cur) open(+tr.dataset.id); });

    /* ===== الطلب: تعديل/رسالة/تحويل/فاتورة/طباعة ===== */
    async function open(id) {
        try { const d = await api('/api/site/orders/' + id); cur = d.order; cur.shop = d.shop; drawOrder(); history.replaceState(null, '', '/site?order=' + id); } catch (e) { toast(e.message, 1); }
    }
    const editable = () => !cur.invoice_no && !['done', 'cancelled'].includes(cur.status);
    function changes() {
        const o = Object.fromEntries(cur.original.map(l => [l.i, l])), n = Object.fromEntries(cur.items.map(l => [l.i, l])), out = [];
        cur.original.forEach(l => { if (!n[l.i]) out.push(`- ${l.name}: خلص، اتشال من الطلب`); else if (+n[l.i].q !== +l.q) out.push(`- ${l.name}: ${qf(n[l.i].q)} بدل ${qf(l.q)}`); });
        cur.items.forEach(l => { if (!o[l.i]) out.push(`- اتضاف: ${l.name} (${qf(l.q)})`); });
        return out;
    }
    function drawOrder() {
        body.innerHTML = $('#tOrder').innerHTML;
        const o = cur, ed = editable();
        $('.od-head h2').textContent = o.no; $('.od-code').textContent = 'كود الموقع ' + o.code;
        $('.od-alert').hidden = !o.cust_edit_at; $('.od-alert').textContent = o.cust_edit_at ? 'العميل زوّد على الطلب من الموقع — الزيادة متعلّمة في آخر الأصناف واتطبعت ورقة بيها' : '';
        $('.od-st').innerHTML = `<span class="st ${STC[o.status]}">${esc(o.status_label)}</span>`;
        $('.od-inv').innerHTML = o.invoice_no ? 'الفاتورة اتسجلت' : '';
        $('.od-items tbody').innerHTML = o.items.map((l, k) => `<tr class="${l.c ? 'added ' : ''}${l.stock !== null && l.stock < l.q ? 'short' : ''}"><td>${esc(l.name)}${l.c ? '<small class="tg">زيادة من العميل</small>' : ''}</td>
            <td class="n ${l.stock !== null && l.stock <= 0 ? 'neg' : ''}">${l.stock === null ? '-' : l.stock <= 0 ? 'خلص' : qf(l.stock)}</td>
            <td class="n">${ed ? `<span class="qb"><button type="button" data-q="-1" data-k="${k}">−</button><input data-k="${k}" value="${qf(l.q)}" inputmode="decimal"><button type="button" data-q="1" data-k="${k}">+</button></span>` : qf(l.q)} <small>${esc(l.unit || '')}</small></td>
            <td class="n">${fmt(l.price)}</td><td class="n">${fmt(l.q * l.price)}</td><td>${ed ? `<button type="button" class="del" data-del="${k}" title="امسح الصنف">✕</button>` : ''}</td></tr>`).join('');
        const sub = o.items.reduce((s, l) => s + l.q * l.price, 0);
        $('[data-s=sub]').textContent = fmt(sub); $('[data-s=del]').textContent = fmt(o.delivery); $('[data-s=tot]').textContent = fmt(sub + o.delivery);
        const ch = changes(); $('.od-chg').hidden = !ch.length; $('.od-chg').innerHTML = ch.length ? '<b>التعديلات</b>' + ch.map(esc).join('<br>') : '';
        $('.od-add').hidden = !ed;
        $('.od-who').innerHTML = `<h3>العميل</h3><p><b>${esc(o.name)}</b></p><p dir="ltr" class="ph">${esc(o.phone)}</p><p>${esc(o.address)}</p>${o.zone ? `<p>المنطقة: <b>${esc(o.zone)}</b></p>` : ''}${o.note ? `<p class="m">ملاحظة العميل: ${esc(o.note)}</p>` : ''}<p class="m">${esc(String(o.at || '').slice(0, 16))}</p>`;
        const pi = o.pay_info || {};
        $('.od-pay').innerHTML = `<h3>الدفع</h3><p><b>${esc(o.pay)}</b></p>${pi.payer ? `<p>حوّل من: <b dir="ltr">${esc(pi.payer)}</b></p>` : ''}` + (o.pay_status === 'pending' ? `
            ${o.receipt ? `<a class="sb-btn" target="_blank" href="/api/site/orders/${o.id}/receipt">صورة الوصل</a>` : ''}
            <div class="od-row"><input data-p="amount" placeholder="المبلغ اللي وصل" inputmode="decimal" value="${fmt(o.total)}"><input data-p="ref" placeholder="رقم العملية"><input data-p="sender" placeholder="من (اسم/رقم)" value="${esc(pi.payer || '')}"></div>
            <div class="od-row"><button type="button" class="sb-btn g" data-a="payok">التحويل وصل</button><input data-p="reason" placeholder="سبب الرفض"><button type="button" class="sb-btn r" data-a="payno">رفض</button></div>`
            : o.pay_status === 'confirmed' ? `<p class="ok">التحويل اتأكد: ${fmt(pi.amount)}${pi.ref ? ' · ' + esc(pi.ref) : ''}${pi.sender ? ' · ' + esc(pi.sender) : ''}</p>`
            : o.pay_status === 'rejected' ? `<p class="r">التحويل اترفض: ${esc(pi.reason || '')}</p>` : '<p class="m">كاش مع الطيار</p>');
        $('.od-hist').innerHTML = (o.messages || []).map(m => `<p class="${m.from === 'c' ? 'c' : ''}"><em>${m.from === 'c' ? 'من العميل' : 'من المحل'}</em><span>${esc(m.t).replace(/\n/g, '<br>')}</span><small>${esc(m.at)}</small></p>`).join('') || '<p class="m">مفيش رسايل اتبعتت</p>';
        const done = ['done', 'cancelled'].includes(o.status), btn = (a, t, c = '') => `<button type="button" class="sb-btn ${c}" data-a="${a}">${t}</button>`;
        $('.od-bar').innerHTML = (ed ? btn('save', 'حفظ التعديلات') : '') + btn('print', o.invoice_no ? 'طباعة الفاتورة' : 'طباعة للتجهيز')
            + (!o.invoice_no && ['new', 'seen'].includes(o.status) ? btn('ready', 'تأكيد الطلب') : '')
            + (!o.invoice_no && !done ? btn('invoice', 'تسجيل الفاتورة وطباعة', 'g') : '')
            + (o.status === 'out' ? btn('done', 'اتسلّم للعميل', 'g') : '')
            + (!o.invoice_no && !done ? btn('cancel', 'إلغاء الطلب', 'r') : '');
        $('.od-items').oninput = e => { const k = e.target.dataset.k; if (k !== undefined && e.target.tagName === 'INPUT') { const v = parseFloat(String(e.target.value).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))); if (v > 0) { cur.items[k].q = v; drawSum(); } } };
        $('.od-items').onchange = e => e.target.dataset.k !== undefined && e.target.tagName === 'INPUT' && drawOrder();
        wireAdd();
    }
    function drawSum() { const sub = cur.items.reduce((s, l) => s + l.q * l.price, 0); $('[data-s=sub]').textContent = fmt(sub); $('[data-s=tot]').textContent = fmt(sub + cur.delivery); }
    function wireAdd() {
        const inp = $('.od-add input'), res = $('.od-res'); let t;
        inp.oninput = () => { clearTimeout(t); t = setTimeout(async () => {
            const q = inp.value.trim(); if (!q) return void (res.hidden = true);
            const d = await api('/api/site/items?q=' + encodeURIComponent(q)).catch(() => []);
            res.innerHTML = d.map((x, k) => `<button type="button" data-k="${k}"><span>${esc(x.name)}</span><small class="${x.stock <= 0 ? 'neg' : ''}">رصيد ${qf(x.stock)}</small><b>${fmt(x.price)}</b></button>`).join('') || '<p class="m">مفيش صنف بالاسم ده</p>';
            res.hidden = false; res.onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; const x = d[b.dataset.k];
                const ex = cur.items.find(l => l.i === x.i && !l.c); ex ? ex.q++ : cur.items.push({ i: x.i, name: x.name, unit: x.unit, q: 1, price: x.price, stock: x.stock }); inp.value = ''; res.hidden = true; drawOrder(); };
        }, 120); };
    }
    async function save(extra, msg) {
        const d = await api('/api/site/orders/' + cur.id, Object.assign(editable() ? { items: cur.items.map(({ i, name, unit, q, price, c }) => ({ i, name, unit, q, price, c })) } : {}, extra));
        cur = Object.assign(d.order, { shop: cur.shop }); drawOrder(); toast(msg || d.message, /مقطوع/.test(d.message));
    }
    async function printOrder() {
        const d = await api('/api/site/orders/' + cur.id + '/print');
        await printRc(d.receipt, d.title, d.settings);
    }
    async function printRc(rc, title, settings) {
        window.NextStoreReceiptConfig = { settings };
        const load = s => new Promise(r => { const e = document.createElement('script'); e.src = s; e.onload = e.onerror = r; document.head.appendChild(e); });
        if (!window.NextStoreReceipt) for (const s of ['/vendor/qrcode/qrcode.js', '/js/nextstore-printer.js', '/js/nextstore-receipt.js']) await load(s);
        await window.NextStoreReceipt.printSales(rc, { titleText: title });
    }
    const autoMsg = () => { const ch = changes(), tot = cur.items.reduce((s, l) => s + l.q * l.price, 0) + cur.delivery;
        return `أهلاً ${cur.name}، بخصوص طلبك رقم ${cur.no}${cur.shop ? ' من ' + cur.shop : ''}:\n` + (ch.length ? ch.join('\n') + `\nالإجمالي بعد التعديل: ${fmt(tot)} ج.م` : 'طلبك اتأكد وبيتجهّز.'); };
    const waUrl = t => { const to = (d => d.startsWith('20') ? d : d.startsWith('0') ? '2' + d : '20' + d)(String(cur.phone).replace(/\D/g, ''));
        return window.electronAPI ? `whatsapp://send?phone=${to}&text=${encodeURIComponent(t)}` : `https://wa.me/${to}?text=${encodeURIComponent(t)}`; };

    body.addEventListener('click', async e => {
        if (!cur) return;
        const q = e.target.closest('[data-q]'), del = e.target.closest('[data-del]'), a = e.target.closest('[data-a]')?.dataset.a;
        if (q) { const l = cur.items[q.dataset.k], step = /كيلو|لتر/.test(l.unit) ? 0.25 : 1; l.q = Math.max(step, +(l.q + step * q.dataset.q).toFixed(3)); return drawOrder(); }
        if (del) { cur.items.splice(del.dataset.del, 1); return drawOrder(); }
        if (!a) return;
        const btn = e.target.closest('button'); if (btn) btn.disabled = true;
        const msgBox = $('.od-msg textarea'), pv = k => $(`[data-p="${k}"]`)?.value.trim();
        try {
            if (a === 'back') { cur = null; history.replaceState(null, '', '/site'); return void go(view); }
            if (a === 'auto') { msgBox.value = autoMsg(); return msgBox.focus(); }
            if (a === 'wa') { const t = msgBox.value.trim() || autoMsg(); return void window.open(waUrl(t), '_blank'); }
            if (a === 'send') { if (!msgBox.value.trim()) return toast('اكتب الرسالة الأول', 1); await save({ message: msgBox.value.trim() }, 'الرسالة اتبعتت للعميل على الموقع'); return; }
            if (a === 'save') return await save({});
            if (a === 'ready') { await save({ status: 'ready' }, 'الطلب اتأكد وبيتجهّز'); return await printOrder(); }
            if (a === 'print') return await printOrder();
            if (a === 'invoice') {
                if (editable() && changes().length) await save({});
                if (!confirm(`تسجيل فاتورة توصيل بـ ${$('[data-s=tot]').textContent} ج.م وخصم الأصناف من المخزن؟`)) return;
                const d = await api('/api/site/orders/' + cur.id + '/invoice', {});
                cur = Object.assign(d.order, { shop: cur.shop }); drawOrder(); toast(d.message);
                return await printRc(d.receipt, 'طلب من الموقع', d.settings);
            }
            if (a === 'done') return await save({ status: 'done' }, 'الطلب اتقفل: اتسلّم');
            if (a === 'cancel') { const r = prompt('سبب الإلغاء (العميل هيشوفه)'); if (!r || !r.trim()) return; return await save({ status: 'cancelled', note: r.trim() }, 'الطلب اتلغى'); }
            if (a === 'payok') return await save({ pay: { do: 'confirm', amount: pv('amount'), ref: pv('ref'), sender: pv('sender') } }, 'التحويل اتأكد والصورة اتمسحت');
            if (a === 'payno') { if (!pv('reason')) return toast('اكتب سبب الرفض', 1); return await save({ pay: { do: 'reject', reason: pv('reason') } }, 'التحويل اترفض'); }
        } catch (err) { toast(err.message, 1); } finally { if (btn && btn.isConnected) btn.disabled = false; }
    });

    /* ===== بيانات الموقع / المناطق / الدفع / لما الطلب يوصل ===== */
    async function loadS() { S = await api('/api/site/settings'); if (S.url) { $('#openSite').href = S.preview || S.url; $('#openSite').hidden = false; } return S; }
    const field = (k, label, v, attrs = '') => `<label class="f"><span>${label}</span><input data-k="${k}" value="${esc(v ?? '')}" ${attrs}></label>`;
    const chk = (k, label, v, hint = '') => `<label class="ck"><input type="checkbox" data-k="${k}" ${v ? 'checked' : ''}><span>${label}${hint ? `<small>${hint}</small>` : ''}</span></label>`;
    async function settings(v) {
        body.innerHTML = '<div class="empty">بيحمّل من الموقع...</div>';
        try { S || await loadS(); } catch (e) { body.innerHTML = `<div class="sb-card empty">${esc(e.message)}</div>`; return; }
        const s = S.set, sh = S.shop, p = S.pay;
        const html = {
            info: `<div class="shop-card" style="--c:${esc(s.color)}"><span class="sc-logo">${sh.logo ? `<img src="${esc(sh.logo)}" alt="" onerror="this.replaceWith(document.createTextNode('${esc((sh.name || '?')[0])}'))">` : esc((sh.name || '?')[0])}</span>
                <div><b>${esc(sh.name)}</b><a href="${esc(S.preview || S.url)}" target="_blank" rel="noopener" dir="ltr">${esc(S.url)}</a></div>
                <span class="sc-st ${s.open ? 'on' : ''}">${s.open ? 'الموقع بياخد طلبات' : 'الطلبات مقفولة'}</span></div>
                <div class="grp"><section class="sb-card"><h3>بيانات المحل</h3><div class="sb-form">${field('name', 'اسم المحل على الموقع', sh.name)}${field('address', 'العنوان', sh.address)}<label class="f w"><span>عن المحل</span><textarea data-k="about" rows="3">${esc(s.about)}</textarea></label></div></section>
                <section class="sb-card"><h3>التواصل</h3><div class="sb-form">${field('phone', 'التليفون', sh.phone, 'dir="ltr"')}${field('whatsapp', 'واتساب', sh.whatsapp, 'dir="ltr"')}${field('email', 'الإيميل', s.email, 'dir="ltr"')}</div></section>
                <section class="sb-card"><h3>الطلبات</h3><div class="sb-form">${field('min_order', 'أقل طلب (ج.م)', s.min_order, 'inputmode="decimal"')}
                <label class="f"><span>أقل كمية للسايب</span><select data-k="weight_step">${[[0.05, '50 جرام'], [0.1, '100 جرام'], [0.25, 'ربع كيلو']].map(([x, t]) => `<option value="${x}" ${+s.weight_step === x ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
                ${field('delivery_note', 'ملاحظة التوصيل', s.delivery_note)}${chk('hours_on', 'مواعيد التوصيل', s.hours_on, 'اللي يطلب برّه المواعيد بيتقاله إن الطلب هيوصل بكرا ويختار الساعة')}${field('hours_from', 'التوصيل من', s.hours_from || '10:00', 'type="time"')}${field('hours_to', 'لحد', s.hours_to || '23:00', 'type="time"')}<span></span>${chk('open', 'الموقع بياخد طلبات', s.open, 'لو قفلته العملاء يشوفوا المنتجات ومش هيقدروا يطلبوا')}${chk('sell_out', 'اعرض الأصناف اللي رصيدها خلص', s.sell_out)}</div></section>
                <section class="sb-card"><h3>الشكل</h3><div class="sb-form"><label class="f"><span>لون الموقع</span><input type="color" data-k="color" value="${esc(s.color)}"></label><p class="m">اللوجو والبانرات بيتغيروا من موقع التاجر.</p></div></section></div>`,
            zones: `<div class="sb-h"><h2>مناطق التوصيل</h2><small>مناطق الفرع بتنزل الموقع لوحدها بسعرها، وتقدر تغيّر سعرها على الموقع أو تقفلها أو تضيف أماكن جواها</small></div>
                <div class="sb-card"><table class="sb-t"><thead><tr><th>شغالة</th><th>المنطقة</th><th class="n">سعر الفرع</th><th class="n">سعر الموقع</th><th>الأماكن جوه المنطقة (افصل بـ ،)</th><th></th></tr></thead><tbody>${S.zones.map((z, k) => `
                <tr data-z="${k}"><td><input type="checkbox" data-zk="on" ${z.on ? 'checked' : ''}></td><td>${z.branch ? esc(z.name) : `<input data-zk="name" value="${esc(z.name)}">`}</td><td class="n">${z.branch ? fmt(z.branch_fee) : '-'}</td>
                <td class="n"><input data-zk="fee" value="${z.fee}" inputmode="decimal" class="sm"></td><td><input data-zk="places" value="${esc(z.places.join('، '))}" placeholder="مثلاً: ل، ع، البوابة الرابعة"></td>
                <td>${z.branch ? '' : `<button type="button" class="del" data-zdel="${k}">✕</button>`}</td></tr>`).join('')}</tbody></table>
                <div class="od-row pad"><button type="button" class="sb-btn" id="zAdd">منطقة للموقع بس</button></div></div>`,
            pay: `<div class="sb-h"><h2>طرق الدفع</h2><small>العميل بيحوّل على الرقم ويرفع سكرين التحويل، وانت بتأكد من شاشة الطلب</small></div><div class="grp">
                <section class="sb-card pm"><h3><i class="fas fa-money-bill-wave"></i>الدفع عند الاستلام</h3><div class="sb-form one">${chk('pay.cash', 'مفعّل', p.cash, 'العميل بيدفع كاش للطيار')}</div></section>
                <section class="sb-card pm"><h3><i class="fas fa-building-columns"></i>إنستا باي</h3><div class="sb-form one">${chk('pay.instapay.on', 'مفعّل', p.instapay.on)}${field('pay.instapay.to', 'رقم أو عنوان إنستا باي', p.instapay.to, 'dir="ltr" placeholder="name@instapay"')}${field('pay.instapay.name', 'الاسم اللي هيظهر للعميل', p.instapay.name)}</div></section>
                <section class="sb-card pm"><h3><i class="fas fa-mobile-screen"></i>محفظة (فودافون كاش)</h3><div class="sb-form one">${chk('pay.wallet.on', 'مفعّل', p.wallet.on)}${field('pay.wallet.to', 'رقم المحفظة', p.wallet.to, 'dir="ltr" inputmode="numeric" placeholder="01xxxxxxxxx"')}${field('pay.wallet.name', 'الاسم اللي هيظهر للعميل', p.wallet.name)}</div></section></div>`,
            arrival: `<div class="sb-h"><h2>لما الطلب يوصل</h2></div><div class="sb-card sb-form one">
                <label class="rd"><input type="radio" name="arr" value="notify" ${S.on_arrival !== 'print' ? 'checked' : ''}><span>إشعار في شاشة البيع<small>كارت "طلب جديد من الموقع" بنغمة، والضغط عليه يفتح الطلب</small></span></label>
                <label class="rd"><input type="radio" name="arr" value="print" ${S.on_arrival === 'print' ? 'checked' : ''}><span>يتطبع على طول للتجهيز + الإشعار<small>ورقة التجهيز بتطلع على الطابعة الرئيسية أول ما الطلب يوصل</small></span></label></div>`,
        }[v];
        body.innerHTML = html + `<div class="od-bar"><button type="button" class="sb-btn g" id="sSave">حفظ</button></div>`;
        $('#zAdd') && ($('#zAdd').onclick = () => { collectZones(); S.zones.push({ key: 'w' + Date.now(), name: '', branch: false, fee: 0, places: [], on: true }); settings('zones'); });
        body.onclick = e => { const d = e.target.closest('[data-zdel]'); if (d) { collectZones(); S.zones.splice(d.dataset.zdel, 1); settings('zones'); } };
        $('#sSave').onclick = async () => {
            const b = $('#sSave'); b.disabled = true;
            try {
                if (v === 'arrival') { const d = await api('/api/site/settings', { on_arrival: $('[name=arr]:checked').value }); S.on_arrival = $('[name=arr]:checked').value; return toast(d.message); }
                $$('[data-k]').forEach(i => { const val = i.type === 'checkbox' ? i.checked : i.value, path = i.dataset.k.split('.'); const root = path[0] === 'pay' ? S : ['name', 'phone', 'whatsapp', 'address'].includes(path[0]) ? S.shop : S.set;
                    let o = root; path.slice(0, -1).forEach(k => o = o[k]); o[path.at(-1)] = val; });
                if (v === 'zones') collectZones();
                const d = await api('/api/site/settings', { ...S.set, name: S.shop.name, phone: S.shop.phone, whatsapp: S.shop.whatsapp, address: S.shop.address, pay: S.pay,
                    zones: S.zones.map(z => ({ key: z.key, name: z.name, on: z.on, fee: z.fee === '' ? null : +z.fee, places: z.places })) });
                Object.assign(S, d); toast('اتحفظ على الموقع'); settings(v);
            } catch (e) { toast(e.message, 1); } finally { b.disabled = false; }
        };
    }
    function collectZones() { $$('[data-z]').forEach(tr => { const z = S.zones[tr.dataset.z], g = k => $(`[data-zk="${k}"]`, tr);
        z.on = g('on').checked; z.fee = g('fee').value; z.places = g('places').value.split(/[،,]/).map(x => x.trim()).filter(Boolean); if (g('name')) z.name = g('name').value.trim(); }); }

    function go(v) {
        view = v; cur = null; $$('#menu button').forEach(b => b.classList.toggle('on', b.dataset.v === v));
        ['new', 'open', 'done', 'cancelled'].includes(v) ? list(v).catch(e => toast(e.message, 1)) : settings(v);
    }
    $('#menu').onclick = e => { const b = e.target.closest('[data-v]'); if (b) { history.replaceState(null, '', '/site'); go(b.dataset.v); } };
    $('#refresh').onclick = async () => { $('#sync').textContent = 'بيسأل الموقع...'; const d = await api('/api/site/refresh', {}).catch(() => ({})); $('#sync').textContent = d.ok ? 'اتحدّث ' + new Date().toLocaleTimeString('en-GB').slice(0, 5) : 'الموقع مش بيرد'; cur ? open(cur.id) : go(view); };
    const oid = new URLSearchParams(location.search).get('order');
    oid ? (list('new'), open(+oid)) : go('new');
    setInterval(() => !cur && ['new', 'open'].includes(view) ? list(view).catch(() => {}) : list('new').catch(() => {}), 4000); // الجديد بيظهر لوحده
    loadS().catch(() => {});
})();
</script>
</body></html>
