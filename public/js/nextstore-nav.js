/* التحكم المركزي في الإغلاق: ESC يقفل أعلى نافذة مفتوحة، ولو مفيش يخرج من الصفحة (بتأكيد لو في بيانات)،
   وفي الشاشة الرئيسية يسأل عن الخروج من البرنامج. زرار X بتاع Electron بيعدّي من هنا (requestClose). */
(() => {
    const HOME = ['/pos/archive', '/'];
    const isHome = () => HOME.includes(location.pathname);
    const EXIT_BTN = '[id^="btn-exit"],[id^="btnExit"],.exit-btn,.btn-exit-screen';
    const POPUPS = '.modal.show,.ns-modal-backdrop.open,.custom-modal-backdrop,.quick-modal-backdrop,[class*="modal"][class*="open"],[class*="overlay"][class*="show"],[class*="overlay"][class*="open"],[id*="Overlay"],[id*="overlay"],[id*="Modal"],[id*="modal"]';
    let dirty = false, dlg = null;

    // الهوية: أيقونة جوه زرار فيه كلام بتتعلّم ns-ico-x و nextstore-identity.css بيخفيها (الأسهم والتحميل بيفضلوا)
    const BTN = 'button, a.btn, .btn, [role=button], .btn-top-link';
    const icoMark = root => (root.matches && root.matches('i') ? [root] : root.querySelectorAll('i')).forEach(i => { const b = i.closest(BTN); if (b && !/caret|chevron|angle|arrow|spin/.test(i.className) && b.textContent.trim()) i.classList.add('ns-ico-x'); });
    icoMark(document);
    new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && icoMark(n)))).observe(document.documentElement, { childList: true, subtree: true });

    // ---- سلسلة الصفحات: الخروج يرجّع للصفحة اللي قبلها بالترتيب، وآخرها الشاشة الرئيسية ----
    // المرجع دايماً الأرشيف الرئيسي (/pos/archive) في أول السلسلة؛ نفس الصفحة (بأي باراميترات) ما تتكررش فمفيش لفّ بين صفحتين،
    // والصفحات اللي جوه iframe (نافذة الصنف مثلاً) ما تلمسش السلسلة لأنها بتشارك نفس الـ sessionStorage
    const cur = location.pathname + location.search, HOME_URL = '/pos/archive';
    let stack = [];
    try { stack = JSON.parse(sessionStorage.getItem('ns.nav') || '[]'); } catch (e) {}
    if (!Array.isArray(stack)) stack = [];
    if (window.top === window) {
        const path = u => String(u).split('?')[0];
        const at = stack.findIndex(u => path(u) === location.pathname);
        if (isHome()) stack = [cur];
        else if (at >= 0) stack = stack.slice(0, at).concat(cur);
        else stack.push(cur);
        if (!stack.length || !HOME.includes(path(stack[0]))) stack.unshift(HOME_URL);
        try { sessionStorage.setItem('ns.nav', JSON.stringify(stack.slice(0, 1).concat(stack.slice(1).slice(-29)))); } catch (e) {}
    }
    const backTarget = () => (stack.length > 1 ? stack[stack.length - 2] : HOME_URL);

    // ---- بيانات غير محفوظة: أي تعديل في حقل (غير البحث/الفلاتر) لحد أول حفظ ناجح ----
    document.addEventListener('input', e => {
        const t = e.target;
        if (!e.isTrusted || !t.matches || !t.matches('input,textarea,select') || t.type === 'search' || t.type === 'file') return;
        if (/search|filter|date|barcode|find|query/i.test(`${t.id} ${t.name} ${t.className}`)) return;
        dirty = true;
    }, true);
    const _fetch = window.fetch;
    // منع التكرار: مفتاح جديد لكل عملية إرسال؛ الضغطة المزدوجة وإعادة الإرسال بعد قطع الشبكة بياخدوا نفس المفتاح
    // (فالسيرفر بيرجّع الرد الأول)، وبعد ما العملية تنجح بثانيتين المفتاح بيتشال فأي عملية جديدة مقصودة بتتسجل عادي حتى لو مطابقة
    const idemKeys = new Map();
    const newKey = () => (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random().toString(36).slice(2));
    // شبكة أمان: أي حفظ/حذف فشل والصفحة سكتت (كود قديم بيبلع الخطأ) ← رسالة حمرا تحت بالسبب بدل ما تفتكر إنه اتحفظ
    const QUIET = /\/api\/(auth|security|whatsapp|count-lock|pos\/(client-error|drafts|print-jobs|whatsapp|feedback))/;
    function failNote(res) {
        const before = document.querySelector('.swal2-popup');
        setTimeout(async () => {
            const pop = document.querySelector('.swal2-popup');
            if (dlg || (pop && pop !== before) || (pop && !pop.classList.contains('swal2-toast') && !pop.querySelector('.swal2-loader'))) return; // الصفحة قالت بنفسها
            const m = res ? String((await res.json().catch(() => ({}))).message || '') : '';
            let box = document.getElementById('nsFailNote');
            if (!box) { box = document.createElement('div'); box.id = 'nsFailNote'; box.style.cssText = 'position:fixed;bottom:18px;left:50%;transform:translateX(-50%);z-index:2147482000;background:#b91c1c;color:#fff;font:800 14px/1.7 Cairo,Tahoma,sans-serif;direction:rtl;padding:9px 18px;border-radius:8px;max-width:min(560px,92vw);pointer-events:none'; document.body.appendChild(box); }
            box.textContent = 'العملية ما اتنفذتش: ' + (/[\u0600-\u06FF]/.test(m) ? m : res ? 'راجع البيانات وحاول تاني.' : 'مفيش اتصال بالجهاز الرئيسي.');
            clearTimeout(box.t); box.t = setTimeout(() => box.remove(), 6000);
        }, 700);
    }
    window.fetch = function (url, opts) {
        let sig = null;
        if (opts && /^(POST|PUT|PATCH|DELETE)$/i.test(opts.method || '') && typeof opts.body === 'string' && !/\/api\/(auth|security)\//.test(String(url))) {
            const headers = new Headers(opts.headers || {});
            if (!headers.has('X-Idempotency-Key')) {
                sig = `${opts.method} ${url} ${opts.body}`;
                idemKeys.has(sig) || idemKeys.set(sig, newKey());
                headers.set('X-Idempotency-Key', idemKeys.get(sig));
                arguments[1] = { ...opts, headers };
            }
        }
        const p = _fetch.apply(this, arguments);
        sig && p.then(r => { if (r.ok) setTimeout(() => idemKeys.delete(sig), 2000); }).catch(() => {}); // قطع الشبكة: المفتاح يفضل لإعادة المحاولة
        if (opts && /^(POST|PUT|PATCH|DELETE)$/i.test(opts.method || '')) p.then(r => { if (r.ok) dirty = false; else if (r.status !== 401 && !QUIET.test(String(url))) failNote(r.clone()); }, e => { if (e.name !== 'AbortError' && !QUIET.test(String(url))) failNote(null); });
        return p;
    };
    const hasData = () => { try { return dirty || (typeof window.nsDirty === 'function' && !!window.nsDirty()); } catch (e) { return dirty; } };

    // ---- نافذة تأكيد خفيفة (Enter موافق / Esc إلغاء) ----
    function confirmBox(text, okLabel, onOk) {
        if (dlg) return;
        dlg = document.createElement('div');
        dlg.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:2147483000;display:flex;align-items:center;justify-content:center;font-family:Cairo,Tahoma,sans-serif;direction:rtl';
        dlg.innerHTML = `<div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;width:min(420px,92vw);overflow:hidden">
            <div style="background:#17283d;color:#fff;padding:10px 16px;font-weight:800">تأكيد الخروج</div>
            <div style="padding:18px 16px;font-weight:700;color:#0f172a;line-height:1.8">${text}</div>
            <div style="display:flex;gap:8px;justify-content:flex-start;padding:0 16px 16px">
                <button type="button" data-ok style="height:38px;padding:0 18px;border-radius:7px;border:1px solid #fecaca;background:#fff;color:#dc2626;font-weight:800;cursor:pointer">${okLabel} (Enter)</button>
                <button type="button" data-no style="height:38px;padding:0 18px;border-radius:7px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;font-weight:800;cursor:pointer">بقاء (Esc)</button></div></div>`;
        const close = () => { dlg && dlg.remove(); dlg = null; };
        dlg.querySelector('[data-ok]').onclick = () => { close(); onOk(); };
        dlg.querySelector('[data-no]').onclick = close;
        document.body.appendChild(dlg);
        dlg.querySelector('[data-ok]').focus();
    }

    // ---- أعلى نافذة مفتوحة ----
    const shown = el => {
        const s = getComputedStyle(el), r = el.getBoundingClientRect();
        return s.display !== 'none' && s.visibility !== 'hidden' && +s.opacity > 0 && r.width > 80 && r.height > 80 && (el.classList.contains('modal') || s.position === 'fixed' || s.position === 'absolute');
    };
    function topPopup() {
        if (window.Swal && Swal.isVisible && Swal.isVisible() && document.querySelector('.swal2-popup:not(.swal2-toast)')) return { swal: true };
        // نستبعد خلفية/حاوية بوتستراب بس (modal-backdrop بالظبط)، مش ns-modal-backdrop و custom-modal-backdrop اللي هي النوافذ نفسها
        const vis = [...document.querySelectorAll(POPUPS)].filter(el => el !== dlg && !el.classList.contains('modal-backdrop') && !el.classList.contains('modal-dialog') && shown(el));
        vis.sort((a, b) => (parseInt(getComputedStyle(a).zIndex) || 0) - (parseInt(getComputedStyle(b).zIndex) || 0));
        return vis.length ? { el: vis[vis.length - 1] } : null;
    }
    function closePopup(p) {
        if (p.swal) return Swal.close();
        const el = p.el;
        if (el.classList.contains('modal') && window.bootstrap) return bootstrap.Modal.getOrCreateInstance(el).hide();
        const btn = el.querySelector('[data-bs-dismiss="modal"],.btn-close,[data-close],.modal-close,[id*="Close"],[id*="close"],[id*="Cancel"],[id*="cancel"],[class*="close"]');
        if (btn) return btn.click();
        ['open', 'show', 'active', 'is-open'].forEach(c => el.classList.remove(c));
        if (getComputedStyle(el).display !== 'none') el.style.display = 'none';
    }

    // ---- الخروج ----
    function leavePage(discard) { if (discard === true && typeof window.nsOnDiscard === 'function') { try { window.nsOnDiscard(); } catch (e) {} } location.href = backTarget(); }
    function quitApp() { window.electronAPI && electronAPI.quit ? electronAPI.quit() : (location.href = '/logout'); }
    function requestExit() {
        if (isHome()) return confirmBox('هل أنت متأكد أنك تريد الخروج من البرنامج؟', 'خروج', quitApp);
        if (!hasData()) return leavePage();
        confirmBox(window.nsExitText || 'هل تريد الخروج من هذه الصفحة؟<br><small style="color:#dc2626">سيؤدي ذلك إلى فقد البيانات غير المحفوظة.</small>', 'خروج', () => leavePage(true));
    }

    // history.back() القديم في بعض الصفحات كان بيرجّع لصفحة متصفح عشوائية (لفّ)؛ دلوقتي بيمشي على السلسلة
    if (window.top === window) try { history.back = () => leavePage(); } catch (e) {}
    window.NextStoreNav = { requestClose() { if (dlg) return true; const p = topPopup(); if (p) closePopup(p); else requestExit(); return true; } };

    const keys = window.NS_NAV_KEYS !== false; // شاشة البيع بتدير ESC بنفسها
    // أزرار الخروج في الصفحات بتمر على نفس المنطق
    document.addEventListener('click', e => {
        const b = e.target.closest && e.target.closest(EXIT_BTN);
        if (keys && b && !dlg) { e.preventDefault(); e.stopImmediatePropagation(); requestExit(); }
    }, true);
    window.addEventListener('keydown', e => {
        if (dlg) { // نافذة التأكيد مفتوحة
            if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); dlg.querySelector('[data-no]').click(); }
            else if (e.key === 'Enter') { e.preventDefault(); e.stopImmediatePropagation(); dlg.querySelector('[data-ok]').click(); }
            return;
        }
        // بوتستراب بيقفل نافذته قبل ما هاندلر الصفحة يشتغل، فبنسجل هنا (capture) إن كان في نافذة مفتوحة وقت الضغط
        if (e.key === 'Escape') window.nsEscHadPopup = !!topPopup();
        if (!keys || e.key !== 'Escape' || e.defaultPrevented) return;
        const t = e.target;
        if (t && t.matches && t.matches('input,textarea') && t.value && !t.readOnly && !t.closest(POPUPS) && (t.type === 'search' || /search|find|query/i.test(`${t.id} ${t.name} ${t.className}`))) { // أول Esc يمسح البحث
            e.preventDefault(); e.stopImmediatePropagation(); t.value = ''; t.dispatchEvent(new Event('input', { bubbles: true })); return;
        }
        e.preventDefault(); e.stopImmediatePropagation();
        const p = topPopup();
        p ? closePopup(p) : requestExit();
    }, true);
    // تركيز تلقائي ثابت في أي نافذة (بوتستراب/نوافذ الصفحات/SweetAlert) بعد ما تتفتح فعلاً: على الأجهزة البطيئة الأنيميشن كان بيخلّص بعد ما الصفحة تحط الفوكس
    // (فيروح الفوكس للنافذة نفسها) ← بنحط المؤشر على أول خانة ونحدد اللي فيها، من غير ما نلمس خانة الصفحة لو هي حطّته صح
    (() => {
        const FIELD = '[autofocus],input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]):not([type=file]):not([disabled]):not([readonly]),textarea:not([disabled]):not([readonly])';
        const vis = el => el.offsetWidth > 0 && el.offsetHeight > 0;
        const give = root => {
            const a = document.activeElement;
            if (a && root.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return; // الصفحة حطّت الفوكس صح
            const el = [...root.querySelectorAll(FIELD)].find(vis);
            if (el) { el.focus({ preventScroll: true }); el.select && el.type !== 'date' && el.select(); }
        };
        const later = root => { give(root); setTimeout(() => root.isConnected && give(root), 80); };
        document.addEventListener('shown.bs.modal', e => later(e.target));
        new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => {
            if (n.nodeType === 1 && n.classList.contains('swal2-container') && n.querySelector('.swal2-input,.swal2-textarea')) setTimeout(() => n.isConnected && give(n.querySelector('.swal2-popup')), 30);
        }))).observe(document.body, { childList: true });
    })();
    // منتقي التاريخ الموحد لكل الصفحات (حتى المستقلة)
    if (!window.NSNum && !document.querySelector('script[src*="nextstore-num"]')) document.head.appendChild(Object.assign(document.createElement('script'), { src: '/js/nextstore-num.js?v=1' })); // خانات الأرقام (٫ ، وأرقام عربي)
    if (!window.NSDatePicker && !document.querySelector('script[src*="nextstore-datepicker"]')) document.head.appendChild(Object.assign(document.createElement('script'), { src: '/js/nextstore-datepicker.js' }));
})();
