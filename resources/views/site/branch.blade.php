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
        <button data-v="look"><i class="fas fa-images"></i><span>الشكل والبانرات</span></button>
        <button data-v="products"><i class="fas fa-box"></i><span>المنتجات</span></button>
        <button data-v="cats"><i class="fas fa-layer-group"></i><span>التصنيفات</span></button>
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
<script src="/js/nextstore-motion.js?v={{ @filemtime(public_path('js/nextstore-motion.js')) }}"></script>
<script src="/js/nextstore-photo.js?v={{ @filemtime(public_path('js/nextstore-photo.js')) }}"></script>
<script src="/js/nextstore-products.js?v={{ @filemtime(public_path('js/nextstore-products.js')) }}"></script>
<input type="file" id="upFile" accept="image/png,image/jpeg,image/webp" hidden>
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

    /* ===== قوايم الطلبات: من برّه تستلم/تطبع/تخرّج/تقفل/تلغي من غير ما تفتح الطلب ===== */
    async function list(v) {
        const d = await api('/api/site/orders?tab=' + v);
        Object.entries(d.counts).forEach(([k, n]) => { const b = $(`[data-c="${k}"]`); if (b) b.textContent = n || ''; });
        if (view !== v || cur) return;
        const sig = v + JSON.stringify(d); if (list.sig === sig && $('.sb-t')) return; // نفس الداتا: ما نعيدش الرسم (الحركة والبحث يفضلوا)
        const first = !list.sig || !list.sig.startsWith(v + '{') || !$('.sb-t'); list.sig = sig;
        const title = $(`[data-v="${v}"]`).firstChild.textContent.trim();
        const k = d.stats, kpi = (key, t, n, c = '', money) => `<div class="kp ${c}"><small>${t}</small><b data-ns-count="site-${key}">${money ? fmt(n) : n}</b></div>`;
        const qa = o => { const b = (a, t, c = '') => `<button type="button" class="qa ${c}" data-qa="${a}" data-oid="${o.id}">${t}</button>`;
            return (['new', 'seen'].includes(o.status) && !o.invoice_no ? b('ready', 'استلام') + b('readyp', 'استلام وطباعة', 'g') : '')
                + (o.status === 'ready' && !o.invoice_no ? b('print', 'طباعة') + b('out', 'خرج مع الطيار', 'g') : '')
                + (o.status === 'out' ? b('print', 'طباعة') + b('done', 'اتسلّم', 'g') : '')
                + (!o.invoice_no && !['done', 'cancelled'].includes(o.status) ? b('cancel', 'إلغاء', 'r') : ''); };
        body.innerHTML = `<div class="kpis${first ? ' enter' : ''}">${kpi('new', 'طلبات جديدة', k.new, 'y')}${kpi('ready', 'بيتجهّز', k.ready)}${kpi('out', 'خرج مع الطيار', k.out)}${kpi('today', 'طلبات النهارده', k.today)}${kpi('total', 'قيمة طلبات النهارده', k.today_total, 'g', 1)}</div>
            <div class="sb-h"><h2>${title}</h2><input type="search" class="sb-q" placeholder="بحث برقم الطلب أو الاسم أو التليفون"></div>
            <div class="sb-card"><table class="sb-t click${first ? ' enter' : ''}"><thead><tr><th>رقم الطلب</th><th>العميل</th><th>المنطقة</th><th>الدفع</th><th class="n">الإجمالي</th><th>الحالة</th><th>الوقت</th><th></th></tr></thead><tbody>${d.orders.map((o, i) => `
            <tr data-id="${o.id}" class="${o.unseen ? 'unseen' : ''}" style="--i:${Math.min(i, 14)}"><td class="n no">${esc(o.no)}${o.edit ? '<small class="tg">العميل زوّد</small>' : ''}</td><td>${esc(o.name)}<small dir="ltr">${esc(o.phone)}</small></td><td>${esc(o.zone || '')}</td>
            <td>${esc(o.pay)}${o.pay_status === 'pending' ? '<small class="r">التحويل محتاج مراجعة</small>' : ''}</td><td class="n">${fmt(o.total)}</td><td><span class="st ${STC[o.status]}">${esc(o.status_label)}</span>${o.dirty ? '<small class="r">لسه ما اتبعتش للموقع</small>' : ''}</td><td class="n">${esc(String(o.at || '').slice(5, 16))}</td>
            <td class="qas">${qa(o)}</td></tr>`).join('') || '<tr><td colspan="8" class="empty">مفيش طلبات هنا</td></tr>'}</tbody></table></div>`;
        const q = $('.sb-q'); q.value = list.q || ''; q.oninput = () => { list.q = q.value; $$('tbody tr[data-id]').forEach(tr => tr.hidden = !tr.textContent.includes(q.value.trim())); }; q.oninput();
    }
    body.addEventListener('click', async e => {
        if (cur) return;
        const b = e.target.closest('[data-qa]');
        if (!b) { const tr = e.target.closest('tr[data-id]'); return void (tr && open(+tr.dataset.id)); }
        const id = b.dataset.oid, a = b.dataset.qa, row = b.closest('tr'), no = row.querySelector('.no').firstChild.textContent, tot = row.children[4].textContent;
        b.disabled = true;
        try {
            if (a === 'ready') { await api('/api/site/orders/' + id, { status: 'ready' }); toast(`طلب ${no} اتستلم وبيتجهّز`); }
            if (a === 'readyp' || a === 'print') { const d = await api('/api/site/orders/' + id + '/print' + (a === 'readyp' ? '?receive=1' : '')); await printRc(d.receipt, d.title, d.settings); a === 'readyp' && toast(`طلب ${no} اتستلم وبيتجهّز`); }
            if (a === 'out') { if (!await ask(`طلب ${no} خرج مع الطيار؟`, `فاتورة توصيل بـ ${tot} ج.م والأصناف بتتخصم من المخزن، والعميل يشوف "خرج مع الطيار". (لو الطيار هيعمل سكان للورقة مش محتاج الزرار ده)`)) return; toast((await api('/api/site/orders/' + id + '/invoice', {})).message); }
            if (a === 'done') { await api('/api/site/orders/' + id, { status: 'done' }); toast(`طلب ${no} اتسلّم للعميل`); }
            if (a === 'cancel') { const r = await ask('إلغاء الطلب ' + no, 'سبب الإلغاء (العميل هيشوفه في صفحة طلبه)', { reasons: CANCEL }); if (!r) return; await api('/api/site/orders/' + id, { status: 'cancelled', note: r }); toast(`طلب ${no} اتلغى`); }
            list.sig = ''; list(view);
        } catch (err) { toast(err.message, 1); } finally { if (b.isConnected) b.disabled = false; }
    });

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
        $('.od-inv').innerHTML = o.invoice_no ? 'الفاتورة اتسجلت' : o.status === 'ready' ? 'الطيار يعمل سكان لباركود الورقة ← الفاتورة بتتسجل والطلب يخرج' : '';
        const done = ['done', 'cancelled'].includes(o.status), btn = (a, t, c = '') => `<button type="button" class="sb-btn ${c}" data-a="${a}">${t}</button>`;
        $('.od-bar').innerHTML = (ed ? btn('save', 'حفظ التعديلات') : '') + btn('print', o.invoice_no ? 'طباعة الفاتورة' : 'طباعة للتجهيز')
            + (!o.invoice_no && ['new', 'seen'].includes(o.status) ? btn('ready', 'استلام الطلب') + btn('readyp', 'استلام وطباعة', 'g') : '')
            + (!o.invoice_no && !done ? btn('out', 'خرج مع الطيار') + btn('invoice', 'تسجيل الفاتورة وطباعة', 'g') : '')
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
    /* نافذة تأكيد/سبب/اسم جوه الصفحة (prompt بتاع المتصفح مش شغال في البرنامج) ← true أو النص المكتوب، أو null لو رجع */
    const CANCEL = ['العميل طلب طلب تاني', 'العميل لغى الطلب', 'الأصناف خلصت', 'مش بنوصّل للمنطقة دي'];
    function ask(title, text, o = {}) {
        return new Promise(done => {
            const w = document.createElement('div'), typed = o.reasons || o.input !== undefined; w.className = 'sb-ask';
            w.innerHTML = `<div class="box"><h3>${esc(title)}</h3><p>${esc(text)}</p>${o.reasons ? `<div class="chips">${o.reasons.map(r => `<button type="button" data-r>${esc(r)}</button>`).join('')}</div>` : ''}
                ${o.reasons ? '<textarea rows="2" placeholder="أو اكتب السبب"></textarea>' : o.input !== undefined ? `<input type="text" value="${esc(o.input)}">` : ''}
                <div class="od-row"><button type="button" class="sb-btn ${o.reasons ? 'r' : 'g'}" data-ok>${esc(o.ok || (o.reasons ? 'إلغاء الطلب' : 'تمام'))}</button><button type="button" class="sb-btn" data-no>رجوع</button></div></div>`;
            document.body.appendChild(w);
            const t = w.querySelector('textarea,input'), end = v => { w.classList.add('out'); setTimeout(() => w.remove(), 160); document.removeEventListener('keydown', key, true); done(v); };
            const ok = () => { if (!typed) return end(true); const v = t.value.trim(); if (!v) { t.focus(); return toast(o.reasons ? 'اختار أو اكتب سبب الإلغاء' : 'اكتب الاسم', 1); } end(v); };
            const key = e => { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); end(null); } else if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ok(); } };
            document.addEventListener('keydown', key, true);
            w.onclick = e => { const r = e.target.closest('[data-r]'); if (r) { t.value = r.textContent; w.querySelectorAll('[data-r]').forEach(b => b.classList.toggle('on', b === r)); }
                if (e.target.closest('[data-ok]')) ok(); if (e.target.closest('[data-no]') || e.target === w) end(null); };
            (t || w.querySelector('[data-ok]')).focus(); t && t.select && o.input && t.select();
        });
    }
    async function save(extra, msg) {
        const d = await api('/api/site/orders/' + cur.id, Object.assign(editable() ? { items: cur.items.map(({ i, name, unit, q, price, c }) => ({ i, name, unit, q, price, c })) } : {}, extra));
        cur = Object.assign(d.order, { shop: cur.shop }); drawOrder(); toast(msg || d.message, /مقطوع/.test(d.message));
    }
    async function printOrder(receive) {
        const d = await api('/api/site/orders/' + cur.id + '/print' + (receive ? '?receive=1' : ''));
        if (d.order) { cur = Object.assign(d.order, { shop: cur.shop }); drawOrder(); }
        await printRc(d.receipt, d.title, d.settings);
    }
    async function printRc(rc, title, settings) {
        window.NextStoreReceiptConfig = { settings };
        const load = s => new Promise(r => { const e = document.createElement('script'); e.src = s; e.onload = e.onerror = r; document.head.appendChild(e); });
        if (!window.NextStoreReceipt) for (const s of ['/vendor/qrcode/qrcode.js', '/vendor/jsbarcode/JsBarcode.all.min.js', '/js/nextstore-printer.js', '/js/nextstore-receipt.js']) await load(s);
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
            if (a === 'ready' || a === 'readyp') { if (editable() && changes().length) await save({}); if (a === 'ready') return await save({ status: 'ready' }, 'الطلب اتستلم وبيتجهّز'); await printOrder(1); return toast('الطلب اتستلم وبيتجهّز'); }
            if (a === 'print') return await printOrder();
            if (a === 'invoice' || a === 'out') {
                if (editable() && changes().length) await save({});
                if (!await ask(a === 'out' ? 'الطلب خرج من غير سكان؟' : 'تسجيل الفاتورة وطباعة؟', `فاتورة توصيل بـ ${$('[data-s=tot]').textContent} ج.م والأصناف بتتخصم من المخزن، والعميل يشوف "خرج مع الطيار".`)) return;
                const d = await api('/api/site/orders/' + cur.id + '/invoice', {});
                cur = Object.assign(d.order, { shop: cur.shop }); drawOrder(); toast(d.message);
                return a === 'invoice' && await printRc(d.receipt, 'طلب من الموقع', d.settings);
            }
            if (a === 'done') return await save({ status: 'done' }, 'الطلب اتقفل: اتسلّم');
            if (a === 'cancel') { const r = await ask('إلغاء الطلب ' + cur.no, 'سبب الإلغاء (العميل هيشوفه في صفحة طلبه)', { reasons: CANCEL }); if (!r) return; return await save({ status: 'cancelled', note: r }, 'الطلب اتلغى'); }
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
            look: v === 'look' ? lookHtml() : '',
            arrival: `<div class="sb-h"><h2>لما الطلب يوصل</h2></div><div class="sb-card sb-form one">
                <label class="rd"><input type="radio" name="arr" value="notify" ${S.on_arrival !== 'print' ? 'checked' : ''}><span>إشعار في شاشة البيع<small>كارت "طلب جديد من الموقع" بنغمة، والضغط عليه يفتح الطلب</small></span></label>
                <label class="rd"><input type="radio" name="arr" value="print" ${S.on_arrival === 'print' ? 'checked' : ''}><span>يتطبع على طول للتجهيز + الإشعار<small>ورقة التجهيز بتطلع على الطابعة الرئيسية أول ما الطلب يوصل</small></span></label></div>`,
        }[v];
        body.innerHTML = html + `<div class="od-bar"><button type="button" class="sb-btn g" id="sSave">حفظ</button></div>`;
        $('#zAdd') && ($('#zAdd').onclick = () => { collectZones(); S.zones.push({ key: 'w' + Date.now(), name: '', branch: false, fee: 0, places: [], on: true }); settings('zones'); });
        body.onclick = e => { const d = e.target.closest('[data-zdel]'); if (d) { collectZones(); S.zones.splice(d.dataset.zdel, 1); settings('zones'); } };
        v === 'look' && lookWire();
        $('#sSave').onclick = async () => {
            const b = $('#sSave'); b.disabled = true;
            try {
                if (v === 'arrival') { const d = await api('/api/site/settings', { on_arrival: $('[name=arr]:checked').value }); S.on_arrival = $('[name=arr]:checked').value; return toast(d.message); }
                $$('[data-k]').forEach(i => { const val = i.type === 'checkbox' ? i.checked : i.value, path = i.dataset.k.split('.'); const root = path[0] === 'pay' ? S : ['name', 'phone', 'whatsapp', 'address'].includes(path[0]) ? S.shop : S.set;
                    let o = root; path.slice(0, -1).forEach(k => o = o[k]); o[path.at(-1)] = val; });
                if (v === 'zones') collectZones();
                if (v === 'look') collectBanners();
                const d = await api('/api/site/settings', { ...S.set, name: S.shop.name, phone: S.shop.phone, whatsapp: S.shop.whatsapp, address: S.shop.address, pay: S.pay,
                    zones: S.zones.map(z => ({ key: z.key, name: z.name, on: z.on, fee: z.fee === '' ? null : +z.fee, places: z.places })),
                    ...(v === 'look' ? { banners: S.banners.map(({ image, title, text, link }) => ({ image, title, text, link })) } : {}) });
                Object.assign(S, d); toast('اتحفظ على الموقع'); settings(v);
            } catch (e) { toast(e.message, 1); } finally { b.disabled = false; }
        };
    }
    /* ===== الشكل والبانرات + التصنيفات: نفس إدارة موقع التاجر (الصور على سيرفر الموقع) ===== */
    const pic = u => u && u.startsWith('/') && !u.startsWith('//') ? ((S && S.base) || '') + u : u;
    const COLORS = ['#119744', '#0f766e', '#1d4ed8', '#b45309', '#be123c', '#6d28d9', '#17283d'];
    const links = cur => { const l = [['/offers', 'العروض'], ['/products', 'كل المنتجات'], ...((S && S.cats) || []).map(c => ['/c/' + encodeURIComponent(c), 'قسم ' + c])];
        if (cur && !l.some(x => x[0] === cur)) l.unshift([cur, decodeURIComponent(cur)]);
        return '<option value="">من غير رابط</option>' + l.map(([u, t]) => `<option value="${esc(u)}" ${u === cur ? 'selected' : ''}>${esc(t)}</option>`).join(''); };
    const lookHtml = () => { const sh = S.shop, s = S.set;
        return `<div class="sb-h"><h2>الشكل والبانرات</h2><small>بيظهر في الموقع أول ما تحفظ</small></div>
        <div class="grp"><section class="sb-card"><h3>اللوجو</h3><div class="lk-logo"><span class="sc-logo" style="--c:${esc(s.color)}">${sh.logo ? `<img src="${esc(pic(sh.logo))}" alt="">` : esc((sh.name || '?')[0])}</span>
            <div><button type="button" class="sb-btn" data-up="logo">${sh.logo ? 'تغيير اللوجو' : 'رفع لوجو'}</button><small class="m">PNG بخلفية شفافة أحسن، 4 ميجا بالكتير</small></div></div></section>
        <section class="sb-card"><h3>لون الموقع</h3><div class="lk-colors">${COLORS.map(c => `<button type="button" data-color="${c}" style="--c:${c}" class="${s.color === c ? 'on' : ''}" aria-label="${c}"></button>`).join('')}<input type="color" data-k="color" value="${esc(s.color)}" aria-label="لون تاني"></div></section></div>
        <section class="sb-card"><h3>البانرات <small>الصور اللي بتلف في أول صفحة الموقع، بالترتيب ده</small></h3>
        ${S.banners.map((b, i) => `<div class="lk-bn" data-b="${i}" style="--i:${i}"><img src="${esc(pic(b.url))}" alt=""><div class="lk-f"><input data-bk="title" value="${esc(b.title || '')}" placeholder="العنوان (اختياري)" maxlength="80"><input data-bk="text" value="${esc(b.text || '')}" placeholder="سطر تحت العنوان (اختياري)" maxlength="150"><select data-bk="link">${links(b.link)}</select></div>
            <div class="lk-mv"><button type="button" data-mv="-1" title="لفوق" ${i ? '' : 'disabled'}>↑</button><button type="button" data-mv="1" title="لتحت" ${i < S.banners.length - 1 ? '' : 'disabled'}>↓</button><button type="button" class="del" data-rm title="شيل البانر">✕</button></div></div>`).join('') || '<div class="empty">مفيش بانرات، والموقع بيعرض اسم المحل مكانها</div>'}
        <div class="od-row pad"><button type="button" class="sb-btn" data-up="banner" ${S.banners.length >= 8 ? 'disabled' : ''}>إضافة بانر</button><small class="m">المقاس الأنسب 1600×700، والصورة بتتقص من الجناب على الموبايل</small></div></section>`; };
    const collectBanners = () => $$('[data-b]').forEach(r => { const b = S.banners[r.dataset.b]; $$('[data-bk]', r).forEach(i => b[i.dataset.bk] = i.value); });
    async function upload(url, fields) {
        const f = $('#upFile'); f.value = '';
        const file = await new Promise(r => { f.onchange = () => r(f.files[0]); f.click(); }); if (!file) return null;
        const fd = new FormData(); fd.append('file', file); Object.entries(fields).forEach(([k, v]) => fd.append(k, v));
        toast('بيترفع...');
        const r = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content }, body: fd });
        const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || 'الصورة ما اترفعتش');
        return j;
    }
    function lookWire() {
        body.onclick = async e => {
            const t = e.target.closest('button'); if (!t) return;
            const bi = t.closest('[data-b]') ? +t.closest('[data-b]').dataset.b : -1;
            collectBanners();
            try {
                if (t.dataset.up) { const d = await upload('/api/site/web/upload', { type: t.dataset.up }); if (!d) return; const keep = S.banners; await loadS();
                    if (t.dataset.up === 'banner') S.banners = keep.concat(S.banners.filter(b => !keep.some(k => k.image === b.image))); else S.banners = keep; toast(d.message); return settings('look'); }
                if (t.dataset.color) { S.set.color = t.dataset.color; return settings('look'); }
                if (t.dataset.mv) { const j = bi + +t.dataset.mv; [S.banners[bi], S.banners[j]] = [S.banners[j], S.banners[bi]]; return settings('look'); }
                if (t.hasAttribute('data-rm')) { if (!await ask('تشيل البانر ده؟', 'هيتشال من الموقع لما تحفظ.', { ok: 'شيله' })) return; S.banners.splice(bi, 1); return settings('look'); }
            } catch (x) { toast(x.message, 1); }
        };
    }

    let C = null, cOpen = null, cItems = [];
    async function cats() {
        body.innerHTML = '<div class="empty">بيحمّل من الموقع...</div>';
        try {
            S || await loadS();
            if (!cats.u) { cats.u = 1; const u = await api('/api/site/unify?auto=1', {}).catch(() => null); if (u && !u.skipped) toast(u.message); } // أول مرة بعد التحديث: أقسام الكاشير بتاخد أقسام الموقع
            C = await api('/api/site/web/cats');
        } catch (e) { body.innerHTML = `<div class="sb-card empty">${esc(e.message)}</div>`; return; }
        if (view !== 'cats') return;
        cOpen === null ? drawCats() : openCat(cOpen);
    }
    function drawCats() {
        const miss = C.cats.filter(c => !c.image).length;
        body.innerHTML = `<div class="sb-h"><h2>التصنيفات</h2><small>القسم من غير صورة مش بيظهر في الموقع. اضغط على القسم عشان تغيّر قسم أو وحدة أي صنف فيه</small><button type="button" class="sb-btn" data-unify title="كل صنف في الكاشير ياخد قسمه اللي في الموقع">توحيد أقسام الكاشير مع الموقع</button></div>`
            + (miss ? `<div class="od-alert">${miss} قسم من غير صورة: ضيف صورة عشان يظهروا في الموقع</div>` : '')
            + `<div class="ct-grid">${C.cats.map((c, i) => `<div class="ct ${c.image ? '' : 'miss'}" data-c="${esc(c.name)}" style="--i:${Math.min(i, 24)}"><button type="button" class="ct-im" data-cimg title="${c.image ? 'غيّر الصورة' : 'ضيف صورة'}">${c.image ? `<img src="${esc(pic(c.image))}" alt="">` : '<span>+ صورة</span>'}</button>
                <button type="button" class="ct-nm" data-copen><b>${esc(c.name)}</b><small>${c.n} صنف${c.image ? '' : ' · مش ظاهر في الموقع'}</small></button><button type="button" class="sb-btn" data-cren>تعديل</button></div>`).join('')}
                ${C.none ? `<div class="ct miss" data-c=""><span class="ct-im"><span>؟</span></span><button type="button" class="ct-nm" data-copen><b>من غير قسم</b><small>${C.none} صنف</small></button></div>` : ''}</div>`;
    }
    async function openCat(name) {
        cOpen = name; body.innerHTML = '<div class="empty">بيحمّل...</div>';
        try { cItems = (await api('/api/site/web/cat-items?cat=' + encodeURIComponent(name))).items; } catch (e) { cOpen = null; drawCats(); return toast(e.message, 1); }
        const units = C.units;
        body.innerHTML = `<div class="sb-h"><button type="button" class="sb-btn" data-cback>رجوع للتصنيفات</button><h2>${esc(name || 'من غير قسم')}</h2><small id="ciCount">${cItems.length} صنف · غيّر القسم أو الوحدة وبيتحفظ على طول في الموقع والكاشير</small></div>
            <div class="sb-card"><table class="sb-t ct-t enter"><thead><tr><th></th><th>الصنف</th><th class="n">السعر</th><th>القسم</th><th>الوحدة</th><th></th></tr></thead><tbody>${cItems.map((i, k) => `
            <tr data-i="${i.id}" style="--i:${Math.min(k, 14)}"><td class="ti">${i.image ? `<img src="${esc(pic(i.image))}" alt="">` : ''}</td><td>${esc(i.name)}</td><td class="n">${fmt(i.price)}</td>
            <td><select data-ic>${i.category ? '' : '<option value="">— اختار القسم —</option>'}${C.cats.map(c => `<option ${c.name === i.category ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}<option value="+">+ قسم جديد...</option></select></td><td><select data-iu>${(units.includes(i.unit) ? units : [i.unit, ...units]).map(u => `<option ${u === i.unit ? 'selected' : ''}>${esc(u)}</option>`).join('')}</select></td><td class="stt"></td></tr>`).join('') || '<tr><td colspan="6" class="empty">مفيش أصناف</td></tr>'}</tbody></table></div>`;
    }
    function catsWire() {
        body.onchange = async e => {
            const t = e.target, r = t.closest('[data-i]'); if (!r || !t.matches('[data-ic],[data-iu]')) return;
            const it = cItems.find(x => x.id === +r.dataset.i), d = { item: it.id };
            if (t.matches('[data-ic]')) {
                let v = t.value.trim();
                if (v === '+') { v = (await ask('قسم جديد', `«${it.name}» هيتنقل للقسم الجديد في الموقع والكاشير`, { input: '', ok: 'نقل' })) || ''; if (!v) { t.value = it.category || ''; return; } }
                if (!v || v === it.category) return; d.category = v;
            } else d.unit = t.value;
            const st = $('.stt', r); st.className = 'stt run'; st.textContent = '...';
            try {
                const x = await api('/api/site/web/item-fix', d); Object.assign(it, d.category ? { category: d.category } : { unit: d.unit });
                if (d.category && d.category !== cOpen) { // اتنقل لقسم تاني: بيتشال من هنا
                    toast(`«${it.name}» اتنقل لقسم ${d.category}`); r.classList.add('gone'); cItems = cItems.filter(x => x !== it);
                    setTimeout(() => r.remove(), 260); $('#ciCount').textContent = `${cItems.length} صنف · غيّر القسم أو الوحدة وبيتحفظ على طول في الموقع والكاشير`;
                    if (!C.cats.some(c => c.name === d.category)) C.cats.push({ name: d.category, n: 1 });
                } else { st.className = 'stt ok'; st.textContent = '✓'; st.title = x.message; toast(x.message); }
            } catch (x) { st.className = 'stt no'; st.textContent = '!'; t.value = d.category ? (it.category || '') : it.unit; toast(x.message, 1); }
        };
        body.onclick = async e => {
            const t = e.target.closest('button'); if (!t) return;
            if (t.hasAttribute('data-cback')) { cOpen = null; return cats(); }
            if (t.hasAttribute('data-unify')) { if (!await ask('توحيد الأقسام', 'كل صنف في الكاشير هياخد قسمه اللي في الموقع، والأقسام الناقصة هتتعمل في الكاشير. الأسعار والكميات ما بتتلمسش.', { ok: 'توحيد' })) return; try { toast((await api('/api/site/unify', {})).message); } catch (x) { toast(x.message, 1); } return; }
            const name = t.closest('[data-c]') ? t.closest('[data-c]').dataset.c : null;
            try {
                if (t.hasAttribute('data-copen')) return await openCat(name);
                if (t.hasAttribute('data-cimg')) { const d = await upload('/api/site/web/cat-image', { cat: name }); if (d) { toast(d.message); cats(); } return; }
                if (t.hasAttribute('data-cren')) return editCat(C.cats.find(c => c.name === name));
            } catch (x) { toast(x.message, 1); }
        };
    }

    // تعديل القسم: الاسم والصورة في نافذة واحدة، والاسم الجديد بيتطبق على كل أصنافه في الموقع والكاشير
    function editCat(c) {
        const w = document.createElement('div'); w.className = 'sb-ask';
        w.innerHTML = `<div class="box"><h3>تعديل القسم</h3><p>الاسم الجديد بيتطبق على كل أصناف القسم (${c.n} صنف) في الموقع والكاشير</p>
            <div class="ce-im">${c.image ? `<img src="${esc(pic(c.image))}" alt="">` : '<span>من غير صورة</span>'}<button type="button" class="sb-btn" data-img>${c.image ? 'تغيير الصورة' : 'ضيف صورة'}</button></div>
            <input type="text" value="${esc(c.name)}"><div class="od-row"><button type="button" class="sb-btn g" data-ok>حفظ</button><button type="button" class="sb-btn" data-no>رجوع</button></div></div>`;
        document.body.appendChild(w);
        const inp = $('input', w), end = () => { w.classList.add('out'); setTimeout(() => w.remove(), 160); cats(); };
        inp.select();
        w.onclick = async e => {
            const b = e.target.closest('button'); if (e.target === w || b?.hasAttribute('data-no')) return end(); if (!b) return;
            try {
                if (b.hasAttribute('data-img')) { const d = await upload('/api/site/web/cat-image', { cat: c.name }); if (d) { toast(d.message); c.image = d.url; $('.ce-im', w).firstElementChild.outerHTML = `<img src="${esc(pic(d.url))}" alt="">`; } return; }
                const to = inp.value.trim(); if (!to) return inp.focus();
                if (to !== c.name) toast((await api('/api/site/web/cat-rename', { from: c.name, to })).message);
                end();
            } catch (x) { toast(x.message, 1); }
        };
        w.onkeydown = e => { if (e.key === 'Enter' && e.target === inp) $('[data-ok]', w).click(); if (e.key === 'Escape') { e.stopPropagation(); end(); } };
    }

    /* المنتجات: نفس شاشة موقع التاجر (nextstore-products.js) عن طريق /api/site/web/* */
    async function products() {
        if (!S) await loadS().catch(() => {});
        body.innerHTML = '<div class="sb-h"><h2>المنتجات</h2></div><div id="pd"></div>';
        NSProducts.mount($('#pd'), { toast, img: pic,
            get: p => api('/api/site/web/products?' + new URLSearchParams(p)),
            post: async (op, b) => { if (!(b instanceof FormData)) return api('/api/site/web/products-' + op, b);
                const r = await fetch('/api/site/web/products-' + op, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content }, body: b });
                const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || 'الصورة ما اترفعتش'); return j; } });
    }

    function collectZones() { $$('[data-z]').forEach(tr => { const z = S.zones[tr.dataset.z], g = k => $(`[data-zk="${k}"]`, tr);
        z.on = g('on').checked; z.fee = g('fee').value; z.places = g('places').value.split(/[،,]/).map(x => x.trim()).filter(Boolean); if (g('name')) z.name = g('name').value.trim(); }); }

    function go(v) {
        view = v; cur = null; body.onclick = body.onchange = null; list.sig = ''; $$('#menu button').forEach(b => b.classList.toggle('on', b.dataset.v === v));
        body.classList.remove('swap'); void body.offsetWidth; body.classList.add('swap');
        if (v === 'cats') { cOpen = null; catsWire(); return void cats(); }
        if (v === 'products') return void products();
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
