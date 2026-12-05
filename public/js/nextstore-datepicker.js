/* NSDatePicker: أي input[type=date|month] (حتى اللي بيتضاف بعدين) بيبقى خانة بأرقام إنجليزية 2026/12/05 + نافذة يوم/شهر/سنة.
   الكود بيقرا ويكتب .value بصيغة ISO زي الأول (2026-12-05)، و"تم" بيبعت input + change. مستقل (ممكن يتحط في أي صفحة). */
(() => {
    if (window.NSDatePicker) return;
    const VD = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const pad = n => String(n).padStart(2, '0');
    const dim = (y, m) => new Date(y, m, 0).getDate();
    const WD = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    const isMonth = el => el.dataset.nsdp === 'month';
    function parse(s, month) {
        s = String(s || '').trim().replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
        let m = s.match(/^(\d{4})(\d{2})(\d{2})?$/) || s.match(/^(\d{4})\D(\d{1,2})(?:\D(\d{1,2}))?/), y, mo, d;
        if (m) [y, mo, d] = [+m[1], +m[2], +(m[3] || 1)];
        else if ((m = s.match(/^(\d{1,2})\D(\d{1,2})\D(\d{4})$/))) [y, mo, d] = [+m[3], +m[2], +m[1]];
        else return null;
        if (month) d = 1;
        return mo >= 1 && mo <= 12 && d >= 1 && d <= dim(y, mo) && y > 1000 ? { y, m: mo, d } : null;
    }
    const fmt = (o, month, sep) => o ? `${o.y}${sep}${pad(o.m)}` + (month ? '' : `${sep}${pad(o.d)}`) : '';

    const css = `.ns-dp-in{background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='%2364748b' stroke-width='1.6'%3E%3Crect x='1.5' y='2.5' width='11' height='10' rx='1.5'/%3E%3Cpath d='M1.5 5.5h11M4.5 1v3M9.5 1v3'/%3E%3C/svg%3E") no-repeat left 8px center!important;padding-left:28px!important;font-family:Arial,sans-serif!important;font-weight:700;cursor:pointer;letter-spacing:.3px}
.ns-dp-pop{display:none;position:fixed;z-index:5100;width:392px;max-width:calc(100vw - 16px);background:#fff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.18);padding:12px;direction:rtl;font-family:Cairo,Tahoma,sans-serif;color:#0f172a;user-select:none}
.ns-dp-pop.open{display:block}
.ns-dp-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px}
.ns-dp-head b{font-size:14px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ns-dp-prev{background:#f0faf4;color:#0d7a36;border-radius:6px;padding:3px 10px;font-weight:700;font-size:13px;white-space:nowrap}
.ns-dp-prev bdi{font-family:Arial,sans-serif;font-weight:700}
.ns-dp-body{display:grid;grid-template-columns:1fr 104px 66px;gap:10px}
.ns-dp-body small{display:block;font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px}
.ns-dp-g{display:grid;gap:2px}.ns-dp-g.d{grid-template-columns:repeat(7,1fr)}.ns-dp-g.m{grid-template-columns:repeat(3,1fr);gap:4px}
.ns-dp-g i{font-style:normal;font-size:10px;color:#94a3b8;text-align:center;font-weight:700}
.ns-dp-pop button{border:1px solid transparent;background:none;border-radius:6px;font:700 13px Arial,sans-serif;color:#1e293b;height:28px;padding:0;cursor:pointer}
.ns-dp-pop button:hover{background:#f1f5f9}
.ns-dp-g.m button{height:38px;border-color:#e2e8f0;font-size:14px}
.ns-dp-pop button.t{border-color:#119744}
.ns-dp-pop button.on,.ns-dp-pop button.on:hover{background:#119744;border-color:#119744;color:#fff}
.ns-dp-y{height:214px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:6px;display:flex;flex-direction:column;padding:2px;scrollbar-width:thin}
.ns-dp-y button{flex:none}
.ns-dp-act{display:flex;gap:6px;margin-top:10px}
.ns-dp-act button{flex:1;height:34px;border-color:#cbd5e1;font-family:Cairo,Tahoma,sans-serif}
.ns-dp-act button.ok{background:#119744;border-color:#119744;color:#fff}.ns-dp-act button.ok:hover{background:#0d7a36}
.ns-dp-pop.mo .ns-dp-days{display:none}.ns-dp-pop.mo{width:220px}.ns-dp-pop.mo .ns-dp-body{grid-template-columns:1fr 66px}
@media(max-width:420px){.ns-dp-body{grid-template-columns:1fr 92px 60px;gap:6px}}`;

    let pop, cur = null, sel = null, lastDown = null;
    function build() {
        const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
        pop = document.createElement('div');
        pop.className = 'ns-dp-pop ns-dp-overlay';
        pop.setAttribute('role', 'dialog');
        pop.innerHTML = `<div class="ns-dp-head"><b></b><span class="ns-dp-prev"></span></div>
            <div class="ns-dp-body"><div class="ns-dp-days"><small>اليوم</small><div class="ns-dp-g d"></div></div>
            <div><small>الشهر</small><div class="ns-dp-g m">${Array.from({ length: 12 }, (_, i) => `<button type="button" data-m="${i + 1}">${i + 1}</button>`).join('')}</div></div>
            <div><small>السنة</small><div class="ns-dp-y"></div></div></div>
            <div class="ns-dp-act"><button type="button" data-today>النهارده</button><button type="button" data-close>إلغاء</button><button type="button" class="ok" data-ok>تم (Enter)</button></div>`;
        pop.addEventListener('mousedown', e => e.preventDefault()); // الفوكس يفضل في الخانة
        pop.addEventListener('click', e => {
            const b = e.target.closest('button'); if (!b) return;
            if (b.dataset.d) sel.d = +b.dataset.d;
            else if (b.dataset.m) sel.m = +b.dataset.m;
            else if (b.dataset.y) sel.y = +b.dataset.y;
            else if ('today' in b.dataset) { const t = new Date(); sel = { y: t.getFullYear(), m: t.getMonth() + 1, d: t.getDate() }; return apply(); }
            else if ('close' in b.dataset) return close();
            else if ('ok' in b.dataset) return apply();
            draw();
        });
        pop.addEventListener('dblclick', e => e.target.closest('[data-d]') && apply());
        document.body.appendChild(pop);
    }
    function draw(scrollYear) {
        sel.d = Math.min(sel.d, dim(sel.y, sel.m));
        const t = new Date(), first = (new Date(sel.y, sel.m - 1, 1).getDay() + 1) % 7; // الأسبوع يبدأ السبت
        const isT = (y, m, d) => y === t.getFullYear() && m === t.getMonth() + 1 && d === t.getDate();
        pop.querySelector('.ns-dp-g.d').innerHTML = 'سحنثرخج'.split('').map(c => `<i>${c}</i>`).join('') + '<span></span>'.repeat(first)
            + Array.from({ length: dim(sel.y, sel.m) }, (_, i) => `<button type="button" data-d="${i + 1}" class="${i + 1 === sel.d ? 'on' : isT(sel.y, sel.m, i + 1) ? 't' : ''}">${i + 1}</button>`).join('');
        pop.querySelectorAll('[data-m]').forEach(b => b.classList.toggle('on', +b.dataset.m === sel.m));
        const yb = pop.querySelector('.ns-dp-y'), ty = t.getFullYear();
        if (!yb.children.length || +yb.dataset.max < sel.y || +yb.dataset.min > sel.y) {
            const min = Math.min(ty - 80, sel.y - 5), max = Math.max(ty + 15, sel.y + 5);
            Object.assign(yb.dataset, { min, max });
            yb.innerHTML = Array.from({ length: max - min + 1 }, (_, i) => `<button type="button" data-y="${max - i}">${max - i}</button>`).join('');
        }
        yb.querySelectorAll('[data-y]').forEach(b => b.classList.toggle('on', +b.dataset.y === sel.y));
        if (scrollYear) { const on = yb.querySelector('.on'); on && (yb.scrollTop = on.offsetTop - yb.clientHeight / 2 + 14); }
        const month = isMonth(cur);
        pop.querySelector('.ns-dp-prev').innerHTML = (month ? '' : WD[new Date(sel.y, sel.m - 1, sel.d).getDay()] + ' ') + `<bdi>${fmt(sel, month, '/')}</bdi>`;
    }
    function open(el) {
        if (el.disabled || el.readOnly) return;
        pop || build();
        cur = el;
        const t = new Date();
        sel = parse(VD.get.call(el), isMonth(el)) || { y: t.getFullYear(), m: t.getMonth() + 1, d: t.getDate() };
        pop.classList.toggle('mo', isMonth(el));
        const lbl = (el.labels && el.labels[0] && el.labels[0].textContent) || el.getAttribute('aria-label') || el.title || '';
        pop.querySelector('.ns-dp-head b').textContent = lbl.trim().replace(/[:*]$/, '').slice(0, 30) || (isMonth(el) ? 'اختر الشهر' : 'اختر التاريخ');
        (el.closest('.modal,dialog') || document.body).appendChild(pop); // جوه المودال عشان focus trap بتاع بوتستراب
        pop.classList.add('open');
        draw(true);
        const a = [el, lastDown, document.activeElement].find(x => x && x.getBoundingClientRect && x.getBoundingClientRect().width && x !== document.body), h = pop.offsetHeight, w = pop.offsetWidth;
        const r = a ? a.getBoundingClientRect() : { top: innerHeight / 2 - h / 2 - 6, bottom: innerHeight / 2 - h / 2 - 6, right: innerWidth / 2 + w / 2 };
        pop.style.top = `${r.bottom + 6 + h > innerHeight && r.top > h + 6 ? r.top - h - 6 : Math.max(8, Math.min(r.bottom + 6, innerHeight - h - 8))}px`;
        pop.style.left = `${Math.max(8, Math.min(innerWidth - w - 8, r.right - w))}px`;
    }
    function close() { pop && pop.classList.remove('open'); cur = null; }
    function apply() {
        const el = cur; let v = fmt(sel, isMonth(el), '-');
        if (el.min && v < el.min) v = el.min;
        if (el.max && v > el.max) v = el.max;
        close();
        el.value = v;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function move(days, months) {
        const d = new Date(sel.y, sel.m - 1 + (months || 0), months ? Math.min(sel.d, dim(sel.y, sel.m + months)) : sel.d + days);
        sel = { y: d.getFullYear(), m: d.getMonth() + 1, d: d.getDate() };
        draw(true);
    }

    function enhance(el) {
        if (Object.prototype.hasOwnProperty.call(el, 'value') || el.dataset.nsdp === 'off') return;
        const month = el.dataset.nsdp ? el.dataset.nsdp === 'month' : el.type === 'month';
        const v = VD.get.call(el);
        el.dataset.nsdp = month ? 'month' : 'date';
        if (el.type !== 'text') el.type = 'text';
        Object.defineProperty(el, 'value', {
            configurable: true,
            get() { return fmt(parse(VD.get.call(this), month), month, '-'); },
            set(x) { const o = parse(x, month); VD.set.call(this, o ? fmt(o, month, '/') : (x == null ? '' : String(x))); },
        });
        el.showPicker = () => open(el);
        el.value = v;
        el.autocomplete = 'off';
        el.inputMode = 'numeric';
        el.placeholder || (el.placeholder = month ? 'YYYY/MM' : 'YYYY/MM/DD');
        el.classList.add('ns-dp-in');
    }
    const scan = root => {
        if (root.nodeType !== 1) return;
        if (root.matches('input[type=date],input[type=month],input[data-nsdp]')) enhance(root);
        root.querySelectorAll && root.querySelectorAll('input[type=date],input[type=month],input[data-nsdp]').forEach(enhance);
    };

    document.addEventListener('mousedown', e => { lastDown = e.target; if (cur && !pop.contains(e.target) && e.target !== cur) close(); }, true);
    document.addEventListener('click', e => { const el = e.target; if (el.dataset && el.dataset.nsdp && el !== cur && el.matches('input')) open(el); });
    document.addEventListener('change', e => { const el = e.target; if (e.isTrusted && el.dataset && el.dataset.nsdp && Object.prototype.hasOwnProperty.call(el, 'value')) el.value = el.value; }, true); // كتابة يدوية ← تنسيق
    document.addEventListener('input', e => { if (e.isTrusted && e.target === cur) { const o = parse(VD.get.call(cur), isMonth(cur)); o && (sel = o, draw(true)); } });
    document.addEventListener('keydown', e => {
        const el = e.target;
        if (!cur) {
            if (el.dataset && el.dataset.nsdp && (e.key === 'F4' || (e.altKey && e.key === 'ArrowDown'))) { e.preventDefault(); open(el); }
            return;
        }
        const k = { ArrowLeft: [1], ArrowRight: [-1], ArrowDown: [7], ArrowUp: [-7], PageDown: [0, 1], PageUp: [0, -1] }[e.key];
        if (e.key === 'Escape') close();
        else if (e.key === 'Enter') apply();
        else if (k && !isMonth(cur)) move(k[0], k[1]);
        else if (k) move(0, k[0] > 0 ? 1 : -1);
        else if (e.key === 'Tab') return close();
        else return;
        e.preventDefault(); e.stopPropagation();
    }, true);
    document.addEventListener('formdata', e => { // إرسال فورم عادي: القيمة ISO
        e.target.querySelectorAll('input[data-nsdp][name]').forEach(el => { if (e.target.querySelectorAll(`[name="${CSS.escape(el.name)}"]`).length === 1) e.formData.set(el.name, el.value); });
    }, true);

    const start = () => { scan(document.body); new MutationObserver(ms => ms.forEach(m => m.type === 'attributes' ? scan(m.target) : m.addedNodes.forEach(scan))).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['type'] }); };
    document.body ? start() : document.addEventListener('DOMContentLoaded', start);
    window.NSDatePicker = { open, close, enhance, parse };
})();
