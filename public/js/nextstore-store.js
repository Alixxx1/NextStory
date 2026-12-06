/* NextStore - المتجر الإلكتروني: السلة على جهاز العميل {id: كمية}، والأسعار والإتاحة من السيرفر في صفحة السلة ووقت الطلب */
const NSStore = (() => {
    const $ = id => document.getElementById(id), body = document.body, KEY = 'ns.cart.' + body.dataset.shop, ADD = 'ns.addto.' + body.dataset.shop, WSTEP = +body.dataset.wstep || 0.05;
    let redraw = null;
    const load = () => { try { const c = JSON.parse(localStorage.getItem(KEY) || '{}'); return c && typeof c === 'object' ? c : {}; } catch (e) { return {}; } };
    const save = c => { localStorage.setItem(KEY, JSON.stringify(c)); sync(); redraw && redraw(); };
    const fmt = v => (+v || 0).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    /* السايب: + / − بنفس الوزن اللي العميل ضافه أول مرة (نص كيلو ← ± نص كيلو) */
    const CH = KEY + '.step', chunks = () => { try { return JSON.parse(localStorage.getItem(CH) || '{}') || {}; } catch (e) { return {}; } };
    const chunk = (id, w) => w && +chunks()[id] || 0;
    const setChunk = (id, v) => { const m = chunks(); v ? m[id] = v : delete m[id]; localStorage.setItem(CH, JSON.stringify(m)); };
    const step = (w, id) => w ? chunk(id, w) || WSTEP : 1;
    /* + / −: القطعة واحدة، والسايب بوزنه الأول، أو 50 جرام لحد الكيلو وبعده كيلو كامل */
    const bump = (q, d, w, s) => +Math.min(1000, Math.max(0, !w ? Math.round(q) + d : s ? q + d * s : d > 0 ? q + (q >= 1 ? 1 : WSTEP) : q >= 2 ? q - 1 : q > 1 ? 1 : q - WSTEP)).toFixed(3);
    const qlabel = (q, w, unit) => {
        q = +(+q).toFixed(3);
        if (!w) return q + (unit && unit !== 'قطعة' ? ' ' + unit : '');
        const n = { 0.25: 'ربع ' + unit, 0.5: 'نص ' + unit, 0.75: 'تلت ارباع ' + unit, 1: unit, 1.5: unit + ' ونص' }[q];
        return n ? n : q < 1 ? Math.round(q * 1000) + (unit === 'لتر' ? ' مل' : ' جرام') : q + ' ' + unit;
    };
    let toastT;
    function toast(m, err, link) {
        const t = $('toast'); t.innerHTML = esc(m) + (link ? ` <a href="/cart">السلة</a>` : ''); t.className = 'toast on' + (err ? ' err' : '');
        clearTimeout(toastT); toastT = setTimeout(() => t.className = 'toast', 2600);
    }
    const stepper = (q, w, unit, id) => `<div class="stp"><button type="button" data-d="1" aria-label="زيادة"><i class="fa-solid fa-plus"></i></button><span${w ? ' data-pick title="غيّر الوزن"' : ''}>${esc(qlabel(q, w, unit))}${w ? ' <i class="fa-solid fa-pen"></i>' : ''}</span><button type="button" data-d="-1" aria-label="تقليل"><i class="fa-solid fa-${q <= step(w, id) + 1e-9 ? 'trash-can' : 'minus'}"></i></button></div>`;
    /* حركة خفيفة: الصورة بتطير للسلة، العداد بيتنطط، الأرقام بتعدّ */
    const kick = el => { el.classList.remove('kick'); void el.offsetWidth; el.classList.add('kick'); };
    function fly(from) {
        const to = [...document.querySelectorAll('[data-cart-count]')].map(b => b.parentNode).find(e => e.getClientRects().length);
        if (!to) return;
        const card = from && from.closest('article'), img = card ? card.querySelector('img') : from && from.hasAttribute('data-big') ? document.querySelector('.pd-img img') : null;
        const ok = img && img.complete && img.naturalWidth, src = ok ? img : from;
        const a = src.getBoundingClientRect(), b = to.getBoundingClientRect(), sz = ok ? Math.min(a.width, a.height, 160) : 44;
        let g; if (ok) { g = img.cloneNode(); g.className = 'fly'; g.removeAttribute('loading'); } else { g = document.createElement('div'); g.className = 'fly dot'; g.innerHTML = '<i class="fa-solid fa-basket-shopping"></i>'; } Object.assign(g.style, { left: a.left + (a.width - sz) / 2 + 'px', top: a.top + (a.height - sz) / 2 + 'px', width: sz + 'px', height: sz + 'px' });
        body.append(g);
        const dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
        g.animate([{ transform: 'none', opacity: 1 }, { transform: `translate(${dx * .45}px,${dy * .45 - 70}px) scale(.55) rotate(-8deg)`, opacity: 1, offset: .5 }, { transform: `translate(${dx}px,${dy}px) scale(.1)`, opacity: .3 }],
            { duration: 620, easing: 'cubic-bezier(.45,0,.55,1)' }).onfinish = () => { g.remove(); kick(to); };
    }
    const count = (el, v, suf = '') => {
        const from = +el.dataset.v || 0; el.dataset.v = v;
        if (!from || from === v) return el.textContent = fmt(v) + suf;
        const t0 = performance.now(), f = n => { if (el.dataset.v !== String(v)) return; const k = Math.min(1, (n - t0) / 360); el.textContent = fmt(from + (v - from) * (1 - (1 - k) ** 3)) + suf; k < 1 && requestAnimationFrame(f); };
        requestAnimationFrame(f);
    };
    const out = (el, done) => {
        const h = el.offsetHeight + 'px'; el.style.overflow = 'hidden';
        el.animate([{ opacity: 1, height: h }, { opacity: 0, transform: 'translateX(-40px)', height: h, offset: .55 }, { opacity: 0, transform: 'translateX(-40px)', height: 0, paddingTop: 0, paddingBottom: 0 }], { duration: 340, easing: 'ease-in' }).onfinish = done;
    };
    const addBtn = (big, w) => `<button class="${big ? 'btn wide' : 'btn-add'}" data-add><i class="fa-solid fa-${w ? 'scale-balanced' : 'basket-shopping'}"></i> ${w ? 'اختار الوزن' : 'أضف للسلة'}</button>`;

    /* الأصناف السايبة: نافذة "حدد الكمية" بأوزان جاهزة من أقل كمية و+/− ، والإجمالي قدام العميل قبل ما يضيف */
    const sheet = document.createElement('div'), WS = [0.05, 0.1, 0.2, 0.25, 0.5, 0.75, 1, 1.5, 2].filter(v => v >= WSTEP - 1e-9);
    sheet.className = 'wsheet'; sheet.hidden = true;
    sheet.innerHTML = '<div class="ws-box" role="dialog" aria-modal="true"><div class="ws-h"><div><b id="wsName"></b><small id="wsKilo"></small></div><button type="button" data-wclose aria-label="إغلاق"><i class="fa-solid fa-xmark"></i></button></div><p class="ws-t">حدد الكمية اللي محتاجها</p><div class="ws-chips" id="wsChips"></div><p class="ws-t">أو اكتب الوزن</p><div class="ws-cust"><button type="button" data-wd="1" aria-label="زيادة"><i class="fa-solid fa-plus"></i></button><input id="wsIn" inputmode="decimal" autocomplete="off" aria-label="الوزن"><div class="ws-u" id="wsU"><button type="button" data-u="g"></button><button type="button" data-u="k"></button></div><button type="button" data-wd="-1" aria-label="تقليل"><i class="fa-solid fa-minus"></i></button></div><button type="button" class="btn wide big" id="wsOk"></button><button type="button" class="ws-del" id="wsDel" hidden>شيله من السلة</button></div>';
    body.append(sheet);
    let ws = null;
    function pick(a) {
        const q = +load()[a.dataset.act] || 0;
        ws = { src: a, id: a.dataset.act, unit: a.dataset.unit, price: +a.dataset.price || 0, had: q, q: q || WSTEP };
        $('wsName').textContent = a.dataset.name || ''; $('wsKilo').textContent = 'سعر ال' + ws.unit + ' ' + fmt(ws.price) + ' ج.م';
        $('wsChips').innerHTML = WS.map(v => `<button type="button" data-w="${v}"><b>${esc(qlabel(v, 1, ws.unit))}</b><small>${fmt(v * ws.price)} ج.م</small></button>`).join('');
        sheet.querySelector('[data-u=g]').textContent = ws.unit === 'لتر' ? 'مل' : 'جرام'; sheet.querySelector('[data-u=k]').textContent = ws.unit;
        $('wsDel').hidden = !q; wsDraw(); sheet.hidden = false; body.style.overflow = 'hidden';
    }
    function wsDraw(typing) {
        if (!typing) { ws.u = ws.q < 1 ? 'g' : 'k'; $('wsIn').value = ws.u === 'g' ? Math.round(ws.q * 1000) : +ws.q.toFixed(3); }
        sheet.querySelectorAll('[data-u]').forEach(b => b.classList.toggle('on', b.dataset.u === ws.u));
        sheet.querySelectorAll('[data-w]').forEach(b => b.classList.toggle('on', Math.abs(b.dataset.w - ws.q) < 1e-6));
        const low = !(ws.q >= WSTEP - 1e-9);
        $('wsOk').disabled = low;
        $('wsOk').innerHTML = low ? 'أقل كمية ' + esc(qlabel(WSTEP, 1, ws.unit)) : `${ws.had ? 'تعديل الكمية' : 'أضف للسلة'} <span>${fmt(ws.q * ws.price)} ج.م</span>`;
    }
    /* الوزن المكتوب بالجرام أو الكيلو (أرقام عربي و٫ مقبولة) */
    const typed = () => { const v = parseFloat($('wsIn').value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٫,]/g, '.')) || 0; ws.q = +Math.min(1000, ws.u === 'g' ? v / 1000 : v).toFixed(3); wsDraw(true); };
    $('wsIn').addEventListener('input', typed);
    $('wsIn').addEventListener('keydown', e => e.key === 'Enter' && !$('wsOk').disabled && $('wsOk').click());
    const wsClose = () => { sheet.hidden = true; body.style.overflow = ''; ws = null; };
    sheet.addEventListener('click', e => {
        const t = e.target, b = t.closest('[data-w],[data-wd]');
        if (t === sheet || t.closest('[data-wclose]')) return wsClose();
        if (b) { ws.q = b.dataset.w ? +b.dataset.w : Math.max(WSTEP, bump(ws.q, +b.dataset.wd, 1)); return wsDraw(); }
        const u = t.closest('[data-u]'); if (u) { ws.u = u.dataset.u; typed(); return $('wsIn').focus(); }
        if (t.closest('#wsOk,#wsDel')) {
            const c = load(), del = t.closest('#wsDel');
            if (del) delete c[ws.id]; else c[ws.id] = +ws.q.toFixed(3);
            if (del) setChunk(ws.id); else if (!ws.had) setChunk(ws.id, c[ws.id]);
            const m = del ? 'اتشال من السلة' : (ws.had ? 'الكمية بقت ' : 'اتضاف ') + qlabel(ws.q, 1, ws.unit) + (ws.had ? '' : ' للسلة');
            const src = !del && !ws.had && ws.src;
            save(c); wsClose(); toast(m, 0, !del); src && fly(src);
        }
    });

    /** كل زرار "أضف للسلة" بيتحول عداد (+ الكمية −) لو الصنف في السلة */
    function sync() {
        const c = load(), n = Object.keys(c).length;
        document.querySelectorAll('[data-cart-count]').forEach(b => { if (b.textContent != n && !b.hidden && n) kick(b); b.textContent = n; b.hidden = !n; });
        document.querySelectorAll('[data-act]:not(.ln)').forEach(a => {
            const q = +c[a.dataset.act] || 0, w = a.dataset.weight === '1', key = q + '';
            if (a.dataset.q === key) return;
            const was = +a.dataset.q || 0; a.dataset.q = key;
            a.innerHTML = q ? stepper(q, w, a.dataset.unit, a.dataset.act) + (a.hasAttribute('data-big') ? '<a href="/cart" class="btn">السلة</a>' : '') : addBtn(a.hasAttribute('data-big'), w);
            if (q) a.querySelector(was ? '.stp span' : '.stp').classList.add(was ? 'pop' : 'in');
        });
    }
    function change(id, w, d) {
        const c = load(), q = bump(+c[id] || 0, d, w, chunk(id, w));
        if (q > 1e-9) c[id] = +q.toFixed(3); else { delete c[id]; setChunk(id); }
        save(c); return q;
    }

    document.addEventListener('click', e => {
        const t = e.target, act = t.closest('[data-act]');
        if (act && act.dataset.weight === '1' && t.closest('[data-add],[data-pick]')) pick(act);
        else if (act && t.closest('[data-add]')) { fly(act); change(act.dataset.act, act.dataset.weight === '1', 1); toast('اتضاف للسلة', 0, 1); }
        else if (act && t.closest('[data-d]')) {
            const w = act.dataset.weight === '1', d = +t.closest('[data-d]').dataset.d, go = () => change(act.dataset.act, w, d);
            act.classList.contains('ln') && d < 0 && (+load()[act.dataset.act] || 0) <= step(w, act.dataset.act) + 1e-9 ? out(act, go) : go();
        }
        const open = t.closest('[data-open]');
        if (open) { $(open.dataset.open).hidden = false; body.style.overflow = 'hidden'; }
        if (t.closest('[data-close]') || t.classList.contains('drawer')) { document.querySelectorAll('.drawer').forEach(d => d.hidden = true); body.style.overflow = ''; }
        if (t.closest('[data-toggle-search]') || (t.matches('.sh.searching .search'))) { const h = document.querySelector('.sh'), on = h.classList.toggle('searching'), i = h.querySelector('.search input'); body.classList.toggle('s-open', on); on ? i.focus() : i.blur(); }
        if (t.closest('[data-totop]')) scrollTo(0, 0);
        const rail = t.closest('[data-rail]');
        if (rail) { const box = rail.closest('.sec').querySelector('[data-rail-box]'); box.scrollBy({ left: -rail.dataset.rail * box.clientWidth * 0.8 }); }
        const more = t.closest('[data-more] button');
        if (more) { more.parentNode.classList.remove('cut'); more.hidden = true; }
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && ws) wsClose(); if (e.key === 'Escape') document.querySelectorAll('.drawer').forEach(d => { d.hidden = true; body.style.overflow = ''; }); });
    addEventListener('storage', e => e.key === KEY && sync());
    addEventListener('scroll', () => document.querySelector('[data-totop]').classList.toggle('on', scrollY > 600), { passive: true });
    /* اقتراحات البحث وانت بتكتب (الأقسام + الأصناف بصورها وسعرها)، والأسهم وEnter بيتنقلوا فيها */
    (() => {
        const f = document.querySelector('.sh .search'); if (!f) return;
        const inp = f.querySelector('input'), box = document.createElement('div'); box.className = 'sugg'; box.hidden = true; f.append(box);
        let t, k = -1, ctl;
        const close = () => { box.hidden = true; k = -1; };
        const links = () => [...box.querySelectorAll('a')];
        const mark = () => links().forEach((a, j) => a.classList.toggle('on', j === k));
        /* فهرس الأصناف بيتحمّل أول ما البحث يتفتح، وبعدها الاقتراحات من التليفون نفسه مع كل حرف (الأرقام/الباركود من السيرفر) */
        let idx = null, loading = null;
        const AR = { 'أ': 'ا', 'إ': 'ا', 'آ': 'ا', 'ٱ': 'ا', 'ة': 'ه', 'ى': 'ي', 'ئ': 'ي', 'ؤ': 'و', 'ـ': '' };
        const norm = v => v.replace(/[ً-ْٰ]/g, '').replace(/[أإآٱةىئؤـ]/g, c => AR[c]).toLowerCase();
        const loadIdx = () => loading || (loading = fetch('/search-index').then(r => r.ok ? r.json() : Promise.reject()).then(d => { idx = d.items; inp.value.trim() && inp.dispatchEvent(new Event('input')); }).catch(() => { loading = null; }));
        const local = q => {
            const ws = norm(q).split(/\s+/).filter(Boolean), nq = ws.join(' ');
            const found = idx.filter(i => ws.every(w => i.n.includes(w))).sort((a, b) => b.n.startsWith(ws[0]) - a.n.startsWith(ws[0]) || b.ok - a.ok);
            const items = found.slice(0, 8), all = [...new Set(idx.map(i => i.cat).filter(Boolean))];
            const cats = all.filter(c => norm(c).includes(nq)).slice(0, 3);
            const cs = [...new Set(items.map(i => i.cat).filter(Boolean).concat(cats))].slice(0, 3);
            const similar = idx.filter(i => i.ok && cs.includes(i.cat) && !items.includes(i)).sort(() => Math.random() - .5).slice(0, 6);
            return { cats, items, similar };
        };
        inp.addEventListener('focus', loadIdx, { once: true });
        inp.addEventListener('input', () => {
            clearTimeout(t); const q = inp.value.trim(); if (!q) return close();
            if (idx && !/^\d+$/.test(q)) return show(local(q), q);
            t = setTimeout(async () => {
                ctl && ctl.abort(); ctl = new AbortController();
                const d = await fetch('/suggest?q=' + encodeURIComponent(q), { signal: ctl.signal }).then(r => r.json()).catch(() => null);
                if (!d || q !== inp.value.trim()) return;
                show(d, q);
            }, 120);
        });
        function show(d, q) {
                const all = '/products?q=' + encodeURIComponent(q);
                box.innerHTML = (d.cats.length ? `<div class="sg-cats">${d.cats.map(c => `<a href="/c/${encodeURIComponent(c)}"><i class="fa-solid fa-layer-group"></i> ${esc(c)}</a>`).join('')}</div>` : '')
                    + (d.items.length ? d.items.map(i => `<a href="/p/${i.id}" class="sg-i"><span class="sg-im"><i class="fa-solid fa-leaf"></i>${i.image ? `<img src="${esc(i.image)}" alt="" loading="lazy">` : ''}</span><span class="sg-n">${esc(i.name)}<small>${i.weight ? 'سعر ال' + esc(i.unit) : esc(i.unit)}</small></span><b>${fmt(i.price)} ج.م${i.old ? `<s>${fmt(i.old)}</s>` : ''}</b></a>`).join('')
                        + `<a href="${all}" class="sg-all">كل النتايج عن "${esc(q)}"</a>` : `<p class="sg-none">مفيش منتج بالاسم ده، جرّب كلمة تانية.</p>`)
                    + (d.similar && d.similar.length ? `<div class="sg-sim"><h6>منتجات مشابهة</h6><div>${d.similar.map(i => `<a href="/p/${i.id}"><span class="sg-im"><i class="fa-solid fa-leaf"></i>${i.image ? `<img src="${esc(i.image)}" alt="" loading="lazy">` : ''}</span><span>${esc(i.name)}</span><b>${fmt(i.price)} ج.م</b></a>`).join('')}</div></div>` : '');
                k = -1; box.hidden = false;
        }
        inp.addEventListener('keydown', e => {
            if (box.hidden) return; const l = links();
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); k = (k + 1 + (e.key === 'ArrowDown' ? 1 : l.length) + l.length + 1) % (l.length + 1) - 1; mark(); }
            else if (e.key === 'Enter' && k >= 0 && l[k]) { e.preventDefault(); l[k].click(); close(); }
            else if (e.key === 'Escape') close();
        });
        inp.addEventListener('focus', () => box.innerHTML && inp.value.trim() && (box.hidden = false));
        document.addEventListener('click', e => { if (!f.contains(e.target)) close(); else if (e.target.closest('.sugg a')) close(); });
        f.addEventListener('submit', close);
    })();
    /* تجهيز محتوى الصفحة (أول فتح وبعد كل تنقل من غير إعادة تحميل) */
    let timers = [];
    function init() {
        timers.forEach(clearInterval); timers = [];
        document.querySelectorAll('[data-more]').forEach(d => { const p = d.querySelector('p'); d.classList.add('cut'); if (p.scrollHeight > p.clientHeight + 4) d.querySelector('button').hidden = false; else d.classList.remove('cut'); });
        /* البانرات: كل 5 ثواني، والأسهم والنقط والسحب على الموبايل */
        document.querySelectorAll('[data-slider]').forEach(s => {
            const track = s.querySelector('.hero-track'), n = track.children.length, dots = [...s.querySelectorAll('[data-go]')];
            let i = 0, timer, x0 = null;
            const go = k => { i = (k + n) % n; track.style.transform = `translateX(${i * 100}%)`; dots.forEach((d, j) => d.classList.toggle('on', j === i)); clearInterval(timer); if (n > 1) timers.push(timer = setInterval(() => go(i + 1), 5000)); };
            s.addEventListener('click', e => { const b = e.target.closest('[data-dir],[data-go]'); if (b) go(b.dataset.go !== undefined ? +b.dataset.go : i + +b.dataset.dir); });
            s.addEventListener('touchstart', e => x0 = e.touches[0].clientX, { passive: true });
            s.addEventListener('touchend', e => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(i + (dx > 0 ? 1 : -1)); x0 = null; });
            go(0);
        });
        document.querySelectorAll('main img').forEach(im => im.complete && im.naturalWidth && im.classList.add('ok'));
        body.classList.toggle('has-bar', !!document.querySelector('.pd-buy'));
        redraw = null; sync();
        const co = $('checkout'); if (co) cartPage(+co.dataset.min || 0);
        orderPage(); addBar(); feed();
    }
    /* كل المنتجات/القسم/البحث: الـ48 اللي بعدهم بيتحمّلوا لوحدهم قبل ما توصل آخر الصفحة، وأرقام الصفحات للي من غير JS وجوجل */
    let feedObs;
    function feed() {
        feedObs?.disconnect();
        const g = document.querySelector('[data-next]'); if (!g) return;
        document.querySelector('.pages')?.remove();
        const s = document.createElement('div'); s.className = 'feed'; g.after(s);
        let busy = false;
        const more = async () => {
            if (busy || !g.dataset.next) return; busy = true; s.classList.add('on');
            try {
                const r = await fetch(g.dataset.next, { headers: { 'X-NS-Nav': '1' } }); if (!r.ok) throw 0;
                g.insertAdjacentHTML('beforeend', await r.text());
                const n = r.headers.get('X-Next'); g.dataset.next = n ? g.dataset.next.replace(/page=\d+/, 'page=' + n) : '';
                const sh = document.querySelector('[data-shown]'); if (sh) sh.textContent = g.children.length;
                sync();
                if (!n) { feedObs.disconnect(); s.remove(); } else { feedObs.unobserve(s); feedObs.observe(s); } // لو لسه قريب يكمّل
            } catch { s.textContent = 'النت بطيء، انزل تاني'; }
            busy = false; s.classList.remove('on');
        };
        (feedObs = new IntersectionObserver(e => e[0].isIntersecting && more(), { rootMargin: '900px 0px' })).observe(s);
    }
    /* الصور بتظهر بنعومة فوق خلفية بتلمع لحد ما تحمّل */
    document.addEventListener('load', e => e.target.tagName === 'IMG' && e.target.classList.add('ok'), true);
    document.addEventListener('error', e => e.target.tagName === 'IMG' && e.target.classList.add('ok', 'bad'), true);

    /* التنقل من غير إعادة تحميل: الصفحة بتتجاب في الخلفية ويتبدّل المحتوى بس، وكروت فاضية بتلمع لو النت بطيء */
    const cache = new Map(), main = document.querySelector('main'), bar = document.createElement('div');
    bar.className = 'nbar'; body.append(bar);
    const same = u => u.origin === location.origin && !/^\/(storage|checkout)/.test(u.pathname) && !u.hash;
    const get = url => { if (!cache.has(url)) cache.set(url, fetch(url, { headers: { 'X-NS-Nav': '1' } }).then(r => r.ok ? r.text() : Promise.reject(r.status)).catch(e => { cache.delete(url); throw e; })); return cache.get(url); };
    const skeleton = path => {
        const card = '<div class="sk-card"><i class="sk sk-img"></i><i class="sk sk-l"></i><i class="sk sk-s"></i><i class="sk sk-b"></i></div>';
        if (path.startsWith('/p/')) return '<div class="pd sk-pd"><i class="sk sk-img"></i><div><i class="sk sk-l"></i><i class="sk sk-h"></i><i class="sk sk-s"></i><i class="sk sk-s"></i><i class="sk sk-b"></i></div></div>';
        if (path === '/cart') return '<i class="sk sk-head"></i><div class="box">' + '<i class="sk sk-row"></i>'.repeat(4) + '</div>';
        return (path === '/' ? '<i class="sk sk-hero"></i>' : '<i class="sk sk-head"></i>') + '<div class="grid sk-grid">' + card.repeat(10) + '</div>';
    };
    let navId = 0;
    async function nav(url, push) {
        const u = new URL(url, location.href), id = ++navId;
        document.querySelectorAll('.drawer').forEach(d => d.hidden = true); body.style.overflow = ''; document.querySelector('.sh').classList.remove('searching'); body.classList.remove('s-open');
        bar.className = 'nbar run';
        const prev = main.innerHTML, y = scrollY;
        const slow = setTimeout(() => { if (id === navId) { main.innerHTML = skeleton(u.pathname); scrollTo(0, 0); } }, 180);
        try {
            const html = await get(u.href);
            if (id !== navId) return;
            const doc = new DOMParser().parseFromString(html, 'text/html'), m = doc.querySelector('main');
            if (!m) throw 0;
            clearTimeout(slow); cache.delete(u.href);
            if (push) history.pushState({ ns: 1 }, '', u.href);
            main.innerHTML = m.innerHTML; document.title = doc.title;
            ['.sh-nav', '.tabbar'].forEach(sel => { const n = doc.querySelector(sel); if (n) document.querySelector(sel).innerHTML = n.innerHTML; });
            const q = doc.querySelector('.search input'); document.querySelector('.search input').value = q ? q.value : '';
            if (push) scrollTo(0, 0);
            main.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 200, easing: 'ease-out' });
            init();
        } catch (e) {
            clearTimeout(slow);
            if (id !== navId) return;
            if (typeof e === 'number') return location.href = u.href; // صفحة مش موجودة/خطأ: نفتحها عادي
            if (main.querySelector('.sk')) { main.innerHTML = prev; init(); scrollTo(0, y); }
            toast('النت مقطوع أو بطيء، جرّب تاني', 1);
        } finally { if (id === navId) bar.className = 'nbar done'; }
    }
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.hasAttribute('download')) return;
        const u = new URL(a.href, location.href);
        if (!same(u)) return;
        e.preventDefault();
        if (u.href !== location.href) nav(u.href, true); else scrollTo(0, 0);
    });
    document.addEventListener('submit', e => {
        const f = e.target;
        if (e.defaultPrevented || (f.method || 'get').toLowerCase() !== 'get') return;
        e.preventDefault();
        const u = new URL(f.getAttribute('action') || location.pathname, location.href);
        u.search = new URLSearchParams(new FormData(f)).toString();
        nav(u.href, true);
    });
    document.addEventListener('change', e => { if (e.target.matches('select[data-nav]')) e.target.form.requestSubmit(); });
    /* تحميل مسبق لما الصباع أو الماوس يقرّب من اللينك (الضغطة بتفتح على طول) */
    const pre = e => { const a = e.target.closest && e.target.closest('a[href]'); if (!a || a.target) return; const u = new URL(a.href, location.href); if (same(u) && u.pathname !== '/cart' && u.href !== location.href) get(u.href).catch(() => {}); };
    document.addEventListener('mouseover', pre, { passive: true });
    document.addEventListener('touchstart', pre, { passive: true });
    addEventListener('popstate', () => nav(location.href, false));
    history.replaceState({ ns: 1 }, '');

    /* صفحة السلة: الأسعار والإتاحة من السيرفر، والطلب بيتبعت JSON */
    function cartPage(minOrder) {
        const form = $('orderForm'), zone = form.querySelector('[name=zone]');
        let items = {}, total = 0, sub = 0, first = 1, prevQ = {};
        async function load_() {
            const ids = Object.keys(load());
            if (ids.length) { try { items = (await (await fetch('/cart/prices?ids=' + ids.join(','))).json()).items || {}; } catch (e) { toast('مفيش إنترنت، جرّب تاني', 1); } }
            draw();
        }
        function draw() {
            const c = load(), ids = Object.keys(c);
            $('checkout').hidden = $('mbar').hidden = !ids.length; $('cartEmpty').hidden = !!ids.length; body.classList.toggle('has-bar', !!ids.length);
            $('cartPill').hidden = !ids.length; $('cartPill').textContent = ids.length + ' منتج';
            if (!ids.length) return;
            sub = 0;
            $('cartRows').innerHTML = ids.map((id, n) => {
                const it = items[id], q = +c[id];
                if (!it) return `<div class="ln bad"><span class="ln-img"><span class="ph">؟</span></span><div class="ln-name"><b>منتج مش موجود على المتجر</b><small>اتشال من المتجر، احذفه من السلة</small></div><span></span><span></span><button class="ln-del" data-del="${id}" aria-label="حذف"><i class="fa-solid fa-trash-can"></i></button></div>`;
                const tot = it.available ? q * it.price : 0; sub += tot;
                return `<div class="ln${it.available ? '' : ' bad'}" style="--i:${n}" data-act="${id}" data-weight="${it.weight ? 1 : 0}" data-unit="${esc(it.unit)}" data-price="${it.price}" data-name="${esc(it.name)}" data-q="${q}">
                    <a href="/p/${id}" class="ln-img">${it.image ? `<img src="${esc(it.image)}" alt="">` : `<span class="ph">${esc(it.name[0])}</span>`}</a>
                    <div class="ln-name"><b>${esc(it.name)}</b><small>${it.available ? fmt(it.price) + ' ج.م / ' + esc(it.unit) : 'خلص من المحل، احذفه من السلة'}</small></div>
                    ${it.available ? stepper(q, it.weight, it.unit, id) : '<span></span>'}<span class="ln-tot">${fmt(tot)}</span>
                    <button class="ln-del" data-del="${id}" aria-label="حذف"><i class="fa-solid fa-trash-can"></i></button></div>`;
            }).join('');
            $('cartRows').classList.toggle('enter', !!first); first && setTimeout(() => $('cartRows').classList.remove('enter'), 900); first = 0;
            ids.forEach(id => { if (prevQ[id] && prevQ[id] !== +c[id]) { const l = $('cartRows').querySelector(`[data-act="${id}"]`); l && l.querySelectorAll('.stp span,.ln-tot').forEach(e => e.classList.add('pop')); } });
            prevQ = Object.fromEntries(ids.map(id => [id, +c[id]]));
            const opt = zone && zone.selectedOptions[0], fee = opt && opt.value ? +opt.dataset.fee || 0 : 0;
            total = sub + fee;
            $('sumCount').textContent = `(${ids.length})`; count($('sumSub'), sub);
            $('sumFee').textContent = zone && !opt.value ? 'اختار المنطقة' : fee ? fmt(fee) : 'مجاني';
            $('sumZone').textContent = opt && opt.value ? '(' + opt.textContent.split(' — ')[0] + (form.place.value ? ' - ' + form.place.value : '') + ')' : '';
            count($('sumTotal'), total, ' ج.م'); count($('mTotal'), total, ' ج.م'); $('xTotal').textContent = fmt(total);
            if (minOrder && $('minBar')) {
                const left = minOrder - sub; $('minBar').classList.toggle('ok', left <= 0);
                $('minText').textContent = left > 0 ? `فاضل ${fmt(left)} ج.م وتوصل لأقل طلب (${fmt(minOrder)})` : 'طلبك عدّى الحد الأدنى';
                $('minFill').style.width = Math.min(100, sub / minOrder * 100) + '%';
            }
        }
        $('cartRows').addEventListener('click', e => {
            const del = e.target.closest('[data-del]');
            if (del) out(del.closest('.ln'), () => { const c = load(); delete c[del.dataset.del]; save(c); });
        });
        $('clearCart').addEventListener('click', () => { if (confirm('تفضّي السلة كلها؟')) out($('cartRows'), () => { localStorage.removeItem(KEY); $('cartRows').removeAttribute('style'); sync(); draw(); }); });
        /* المنطقة ليها أماكن جواها (بوابات/مجاورات) ← اختيار المكان إجباري */
        const places = keep => {
            const opt = zone.selectedOptions[0], list = opt && opt.value ? JSON.parse(opt.dataset.places || '[]') : [], sel = form.place, old = keep ? keep : sel.value;
            $('placeBox').hidden = !list.length; sel.required = !!list.length;
            sel.innerHTML = '<option value="">اختار المكان</option>' + list.map(p => `<option${p === old ? ' selected' : ''}>${esc(p)}</option>`).join('');
        };
        zone && zone.addEventListener('change', () => { places(); draw(); });
        form.place && form.place.addEventListener('change', draw);
        /* الدفع بالتحويل: رقم المحل + صورة الوصل بتتصغّر على التليفون (1280 بكسل JPEG) قبل ما تترفع */
        let receipt = '';
        const payPick = () => { const o = form.querySelector('[name=pay]:checked'), x = o && o.value !== 'cash';
            $('xfer').hidden = !x; if (!x) return;
            $('xName').textContent = 'على ' + o.closest('.pay-o').querySelector('b').textContent; $('xTo').textContent = o.dataset.to; $('xWho').textContent = o.dataset.name ? 'باسم ' + o.dataset.name : ''; };
        form.addEventListener('change', e => e.target.name === 'pay' && payPick()); payPick();
        $('xCopy').onclick = () => { navigator.clipboard && navigator.clipboard.writeText($('xTo').textContent); toast('اتنسخ الرقم'); };
        const upShow = () => { $('upPick').hidden = !!receipt; $('upDone').hidden = !receipt; $('upBox').classList.toggle('ok', !!receipt); receipt && $('upBox').classList.remove('bad'); };
        $('upDel').onclick = () => { receipt = ''; $('rcpt').value = ''; upShow(); };
        $('upImg').onclick = () => { const w = document.createElement('div'); w.className = 'zoom'; w.innerHTML = `<img src="${receipt}" alt="">`; w.onclick = () => w.remove(); body.append(w); };
        $('rcpt').onchange = async () => {
            const f = $('rcpt').files[0]; if (!f) return;
            try {
                const img = await createImageBitmap(f), k = Math.min(1, 1280 / Math.max(img.width, img.height)), c = document.createElement('canvas');
                c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                receipt = c.toDataURL('image/jpeg', 0.72); $('upImg').src = receipt; upShow();
            } catch (e) { toast('الملف ده مش صورة', 1); }
        };
        const saved = (() => { try { return JSON.parse(localStorage.getItem('ns.buyer') || '{}'); } catch (e) { return {}; } })();
        ['name', 'phone', 'address', 'zone'].forEach(k => { if (saved[k] && form[k]) form[k].value = saved[k]; });
        if (zone) places(saved.place);
        form.addEventListener('input', e => e.target.classList.remove('bad'));
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const f = Object.fromEntries(new FormData(form)), c = load(), btns = document.querySelectorAll('[form=orderForm]');
            if (addTo) return document.querySelector('.ln.bad') ? toast('احذف المنتجات اللي مش متاحة الأول', 1) : addSend(c, btns);
            f.phone = (f.phone || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '');
            const miss = ['name', 'phone', 'zone', 'place', 'address'].filter(k => form[k] && (k !== 'place' || form.place.required) && !String(f[k] || '').trim());
            if (f.phone && !/^01[0125][0-9]{8}$/.test(f.phone)) miss.push('phone');
            if (miss.length) { miss.forEach(k => form[k].classList.add('bad')); form[miss[0]].focus(); return toast(miss[0] === 'phone' && f.phone ? 'رقم الموبايل لازم 11 رقم ويبدأ بـ 01' : 'كمّل بيانات التوصيل', 1); }
            if (form.querySelector('[name=slot]') && !f.slot) { const w = form.querySelector('.when'); w.classList.add('bad'); w.scrollIntoView({ block: 'center' }); return toast('اختار الوقت اللي يناسبك للتوصيل', 1); }
            f.payer = (f.payer || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '');
            if (f.pay && f.pay !== 'cash' && !/^01[0125][0-9]{8}$/.test(f.payer)) { form.payer.classList.add('bad'); form.payer.focus(); return toast(f.payer ? 'الرقم لازم 11 رقم ويبدأ بـ 01' : 'اكتب الرقم اللي هتحوّل منه', 1); }
            if (f.pay && f.pay !== 'cash' && !receipt) { $('upBox').classList.add('bad'); $('upBox').scrollIntoView({ block: 'center' }); return toast('ارفع صورة وصل التحويل', 1); }
            if (minOrder && sub < minOrder) return toast(`أقل طلب ${fmt(minOrder)} ج.م`, 1);
            if (document.querySelector('.ln.bad')) return toast('احذف المنتجات اللي مش متاحة الأول', 1);
            btns.forEach(b => { b.disabled = true; b.dataset.t = b.textContent; b.textContent = 'بيتبعت…'; });
            try {
                const r = await fetch('/checkout', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ ...f, receipt: f.pay && f.pay !== 'cash' ? receipt : '', items: Object.entries(c).map(([i, q]) => ({ i: +i, q })) }) });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) { if (d.drop) await load_(); if (d.errors) Object.keys(d.errors).forEach(k => form[k] && form[k].classList && form[k].classList.add('bad')); if (d.errors && d.errors.receipt) $('upBox').classList.add('bad'); throw new Error(r.status === 419 ? 'الصفحة قديمة، اعمل تحديث وجرّب تاني' : d.message || (r.status === 429 ? 'استنى شوية وجرّب تاني' : 'الطلب ما اتبعتش، جرّب تاني')); }
                localStorage.setItem('ns.buyer', JSON.stringify({ name: f.name, phone: f.phone, address: f.address, zone: f.zone || '', place: f.place || '' }));
                localStorage.removeItem(KEY); sync(); nav(d.url, true);
            } catch (x) { toast(x.message === 'Failed to fetch' ? 'مفيش إنترنت، جرّب تاني' : x.message, 1); btns.forEach(b => { b.disabled = false; b.textContent = b.dataset.t; }); }
        });
        /* زيادة على طلب لسه ما خرجش: نفس السلة، من غير بيانات/دفع، و"تم" بتضيفها على الطلب */
        const addTo = (() => { try { return JSON.parse(localStorage.getItem(ADD) || 'null'); } catch (e) { return null; } })();
        if (addTo) {
            body.classList.add('add-mode'); $('addBox').hidden = false; $('addNo').textContent = addTo.no;
            document.querySelectorAll('[form=orderForm]').forEach(b => b.textContent = 'تم — ضيف على الطلب');
            $('addCancel').onclick = () => { localStorage.removeItem(ADD); nav('/o/' + addTo.code, true); };
        }
        async function addSend(c, btns) {
            btns.forEach(b => { b.disabled = true; b.dataset.t = b.textContent; b.textContent = 'بيتبعت…'; });
            try {
                const r = await fetch('/o/' + addTo.code + '/add', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ items: Object.entries(c).map(([i, q]) => ({ i: +i, q })) }) });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) { if (d.drop) await load_(); if (r.status === 422 && /خرج/.test(d.message || '')) localStorage.removeItem(ADD); throw new Error(d.message || 'ما اتبعتش، جرّب تاني'); }
                localStorage.removeItem(ADD); localStorage.removeItem(KEY); sync(); toast('اتضافت على طلبك'); nav(d.url, true);
            } catch (x) { toast(x.message === 'Failed to fetch' ? 'مفيش إنترنت، جرّب تاني' : x.message, 1); btns.forEach(b => { b.disabled = false; b.textContent = b.dataset.t; }); }
        }
        redraw = () => Object.keys(load()).some(id => !items[id]) ? load_() : draw(); load_(); // صنف جديد من المقترحات تحت ← أسعاره الأول (وإلا أقل طلب ما يتحدّثش)
    }

    /* صفحة الطلب: "زوّد على طلبك" ← السلة في وضع الزيادة، وتواصل مع الدعم */
    /* طلباتي السابقة: أكواد الطلبات محفوظة على الجهاز (آخر 30)، والحالة من السيرفر، و"اطلبه تاني" بيحط نفس الأصناف في السلة */
    const MINE = 'ns.orders.' + body.dataset.shop;
    const mine = () => { try { return JSON.parse(localStorage.getItem(MINE) || '[]').filter(c => /^[a-z0-9]{10}$/.test(c)); } catch (e) { return []; } };
    async function myOrders() {
        const el = $('myOrders'); if (!el) return;
        const codes = mine(), empty = '<div class="box empty"><i class="fa-solid fa-receipt"></i><h2>مفيش طلبات لسه</h2><p>أول ما تطلب من الجهاز ده، طلباتك هتظهر هنا وتقدر تتابعها أو تطلبها تاني.</p><a href="/products" class="btn">ابدأ التسوق</a></div>';
        if (!codes.length) return el.innerHTML = empty;
        const r = await fetch('/orders/lookup', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ codes }) }).catch(() => null);
        const d = r && r.ok ? await r.json() : null;
        if (!d) return el.innerHTML = '<div class="box empty"><p>الطلبات ما اتحمّلتش، اتأكد من النت وجرّب تاني.</p></div>';
        if (!d.orders.length) return el.innerHTML = empty;
        const cls = { done: 'g', cancelled: 'r', out: 'b' };
        el.innerHTML = d.orders.map(o => `<article class="box mo"><a href="/o/${o.code}" class="mo-h"><span><small>طلب رقم</small><b dir="ltr">${esc(o.no)}</b></span><span class="mo-st ${cls[o.status] || 'y'}">${esc(o.label)}</span></a>
            <p class="mo-it">${o.items.slice(0, 4).map(i => esc(i.name)).join('، ')}${o.items.length > 4 ? ` و${o.items.length - 4} كمان` : ''}</p>
            <div class="mo-f"><span>${new Date(o.at.replace(' ', 'T')).toLocaleDateString('ar-EG-u-nu-latn', { day: 'numeric', month: 'long' })} · ${o.items.length} صنف</span><b>${fmt(o.total)} ج.م</b></div>
            <div class="mo-b"><a href="/o/${o.code}" class="btn ghost">تفاصيل الطلب</a><button type="button" class="btn" data-again="${o.code}">اطلبه تاني</button></div></article>`).join('');
        el.onclick = e => {
            const b = e.target.closest('[data-again]'); if (!b) return;
            const o = d.orders.find(x => x.code === b.dataset.again), c = load();
            o.items.forEach(i => c[i.i] = +((c[i.i] || 0) + i.q).toFixed(3));
            localStorage.removeItem(ADD); save(c); nav('/cart', true);
        };
    }
    function orderPage() {
        const oc = document.querySelector('[data-order-code]');
        if (oc) { const l = mine().filter(c => c !== oc.dataset.orderCode); l.unshift(oc.dataset.orderCode); localStorage.setItem(MINE, JSON.stringify(l.slice(0, 30))); }
        /* صفحة الطلب بتتحدّث لوحدها لما المحل يغيّر الحالة أو يلغيه أو يبعت رسالة */
        clearInterval(orderPage.t);
        if (oc && !oc.hasAttribute('data-final')) orderPage.t = setInterval(async () => {
            const now = document.querySelector('[data-order-code]'); if (!now || now.dataset.orderCode !== oc.dataset.orderCode) return clearInterval(orderPage.t);
            if (document.hidden) return;
            const html = await fetch(location.href, { cache: 'no-store' }).then(r => r.ok ? r.text() : '').catch(() => '');
            const n = html && new DOMParser().parseFromString(html, 'text/html').querySelector('[data-order-sig]');
            if (n && n.dataset.orderSig !== now.dataset.orderSig) { await nav(location.href, false); toast(n.hasAttribute('data-final') && /اتلغ|ملغ/.test(n.textContent) ? 'المحل لغى الطلب، السبب مكتوب في الصفحة' : 'طلبك اتحدّث'); }
        }, 20000);
        myOrders();
        const b = document.querySelector('[data-add-to]');
        if (b) b.onclick = () => { localStorage.setItem(ADD, JSON.stringify({ code: b.dataset.addTo, no: b.dataset.no })); localStorage.removeItem(KEY); sync(); nav('/products', true); };
        const f = $('supForm'); if (!f || f.dataset.on) return; f.dataset.on = 1;
        f.addEventListener('submit', async e => {
            e.preventDefault(); const d0 = Object.fromEntries(new FormData(f)), btn = f.querySelector('button');
            d0.phone = (d0.phone || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, ''); d0.order = (d0.order || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).trim();
            if (!d0.order || !d0.phone || !d0.message.trim()) return toast('كمّل رقم الطلب والموبايل والمشكلة', 1);
            btn.disabled = true;
            try {
                const r = await fetch('/support', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(d0) });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(d.message || 'ما اتبعتش، جرّب تاني');
                toast(d.message); nav(d.url, true);
            } catch (x) { toast(x.message, 1); } finally { btn.disabled = false; }
        });
    }
    /* شريط "بتزوّد على طلبك" في كل الصفحات */
    function addBar() {
        let a = null; try { a = JSON.parse(localStorage.getItem(ADD) || 'null'); } catch (e) {}
        let bar = $('addBar');
        if (!a || location.pathname === '/cart') return void (bar && bar.remove());
        if (!bar) { bar = document.createElement('a'); bar.id = 'addBar'; bar.href = '/cart'; bar.className = 'addbar'; document.querySelector('header').after(bar); }
        bar.innerHTML = `بتزوّد على طلبك رقم <b>${esc(a.no)}</b> — ضيف اللي عايزه وافتح السلة واضغط "تم"`;
    }
    init();
    return { toast };
})();
