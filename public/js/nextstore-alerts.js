/* تنبيهات أمنية: NSSecurity.report() بيسجل حدث مشبوه، ولو المستخدم مدير بيظهر له تنبيه مرة واحدة على أي شاشة */
(() => {
    // إشعار التحديث للمدير (السيرفر بيرد 403 لغير المدير): مرة كل 3 ساعات، وبيختفي لحد النسخة اللي بعدها لو اتقفل
    const updKey = 'ns.updDismiss';
    async function updCheck() {
        if (document.getElementById('nsUpd') || /\/settings/.test(location.pathname)) return;
        try {
            const info = await window.electronAPI?.getAppInfo?.().catch(() => null);
            const r = await fetch('/api/system/update/check' + (info && info.shellVersion ? '?device=' + encodeURIComponent(info.shellVersion) : ''), { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const d = await r.json();
            if (d.pending && !d.newer && !updCheck.retried) { updCheck.retried = 1; return void setTimeout(updCheck, 25000); } // السؤال لسه شغال في الخلفية
            if (!d.newer || localStorage.getItem(updKey) === d.latest.version) return;
            const b = document.createElement('div'); b.id = 'nsUpd';
            b.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:4000;background:#17283d;color:#fff;border-radius:10px;padding:10px 14px;font:700 13.5px Cairo,Arial;display:flex;gap:10px;align-items:center;box-shadow:0 4px 14px rgba(0,0,0,.2)';
            b.innerHTML = `<i class="fas fa-cloud-arrow-down" style="color:#4ade80"></i><span>نسخة جديدة <b dir="ltr">${String(d.latest.version).replace(/[<>&]/g, '')}</b> متاحة</span><a href="/settings#tab-update" style="background:#119744;color:#fff;border-radius:6px;padding:3px 10px;text-decoration:none">تحديث</a><button type="button" style="background:none;border:0;color:#94a3b8;font-size:18px" aria-label="إغلاق">✕</button>`;
            b.querySelector('button').onclick = () => { try { localStorage.setItem(updKey, d.latest.version); } catch (e) {} b.remove(); };
            document.body.appendChild(b);
        } catch (e) { /* مفيش نت: نحاول بعدين */ }
    }
    setTimeout(updCheck, 8000); setInterval(updCheck, 3 * 3600 * 1000);

    // F11 = فتح الدرج من أي صفحة للمدير بس (السيرفر بيقرر ويسجّل)، وشاشة البيع ليها F11 بتاعها للكاشير
    const drawerToast = (t, ok) => {
        const d = document.createElement('div');
        d.style.cssText = `position:fixed;top:14px;left:50%;transform:translateX(-50%);z-index:6000;background:${ok ? '#119744' : '#b91c1c'};color:#fff;border-radius:8px;padding:8px 16px;font:700 14px Cairo,Arial`;
        d.textContent = t; document.body.appendChild(d); setTimeout(() => d.remove(), 2600);
    };
    let drawerBusy = false;
    document.addEventListener('keydown', async e => {
        if (e.key !== 'F11' || e.shiftKey || e.ctrlKey || e.altKey || /^\/pos\/sales/.test(location.pathname) || !document.querySelector('meta[name="csrf-token"]')) return;
        e.preventDefault();
        if (drawerBusy) return;
        const api = window.electronAPI;
        if (!api || !api.openDrawer) return drawerToast('فتح الدرج شغال في برنامج الكاشير بس', false);
        drawerBusy = true;
        try {
            const r = await fetch('/api/pos/drawer/open', { method: 'POST', headers: H(), body: JSON.stringify({ page: document.title }) });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) return drawerToast(d.message || 'فتح الدرج من هنا للمدير بس', false);
            const x = await api.openDrawer(d.printer || '').catch(() => ({ ok: false }));
            drawerToast(x && x.ok ? 'تم فتح الدرج' : 'الدرج ما اتفتحش: اتأكد إن الدرج متوصل بالطابعة الأساسية', !!(x && x.ok));
        } catch (err) { drawerToast('تعذر فتح الدرج', false); } finally { drawerBusy = false; }
    });
    const H = () => ({
 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' });
    window.NSSecurity = {
        report(type, details = {}, amount = null, ref = null) {
            try { fetch('/api/security/event', { method: 'POST', keepalive: true, headers: H(), body: JSON.stringify({ type, details, amount, ref }) }); } catch (e) {}
        },
    };

    // أخطاء الصفحة ← سيرفر المالك (مع النبضة): نفس الخطأ مرة واحدة في الصفحة، و5 بالكتير
    const sentErr = new Set();
    window.NSReportError = (kind, m, w = location.pathname) => {
        m = String(m || '').slice(0, 600); if (!m || sentErr.has(kind + m) || sentErr.size >= 5) return; sentErr.add(kind + m);
        try { fetch('/api/pos/client-error', { method: 'POST', keepalive: true, headers: H(), body: JSON.stringify({ kind, m, w: String(w).slice(0, 200) }) }); } catch (e) {}
    };
    window.addEventListener('error', e => e.message && !/ResizeObserver|Script error/.test(e.message) && NSReportError('page', e.message, location.pathname + ' ' + (e.filename || '').split('/').pop() + ':' + (e.lineno || '')));
    window.addEventListener('unhandledrejection', e => { const m = e.reason && (e.reason.message || String(e.reason)); m && !/Failed to fetch|NetworkError|aborted/i.test(m) && NSReportError('page', m); });
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const shown = new Set();
    let timer = null;
    // تنبيه هادي: كارت صغير فوق في النص بيدخل من اليمين ويقعد 3 ثواني ويخرج شمال لوحده، من غير صوت ومن غير ما يوقف الشغل.
    // الأنواع اللي محتاجة رد (STICKY، زي كوبون خصم بيتحدد في المحل) بنغمة خفيفة وبتفضل لحد ما المدير يقفلها.
    const STICKY = ['coupon_discount'];
    function chime() {
        try {
            const c = new (window.AudioContext || window.webkitAudioContext)(), g = c.createGain();
            g.gain.setValueAtTime(0.12, c.currentTime); g.gain.exponentialRampToValueAtTime(0.001, c.currentTime + 0.9); g.connect(c.destination);
            [[660, 0], [880, 0.14]].forEach(([f, t]) => { const o = c.createOscillator(); o.type = 'sine'; o.frequency.value = f; o.connect(g); o.start(c.currentTime + t); o.stop(c.currentTime + t + 0.5); });
            setTimeout(() => c.close(), 1200);
        } catch (e) {}
        try { window.electronAPI?.attention?.(); } catch (e) {}
    }
    const ack = ids => fetch('/api/security/ack', { method: 'POST', headers: H(), body: JSON.stringify({ ids }) }).catch(() => {});
    function stack() {
        let st = document.getElementById('nsToasts');
        if (!st) {
            st = document.createElement('div'); st.id = 'nsToasts';
            st.style.cssText = 'position:fixed;top:10px;left:50%;transform:translateX(-50%);z-index:2147482000;display:grid;gap:8px;width:min(440px,94vw);pointer-events:none;font-family:Cairo,Tahoma,sans-serif;direction:rtl';
            document.body.appendChild(st);
        }
        return st;
    }
    function toast(a) {
        const sticky = STICKY.includes(a.type), red = a.severity === 'danger' || a.severity === 'high';
        const d = document.createElement('div');
        d.style.cssText = `pointer-events:auto;background:#fff;border:1px solid #cbd5e1;border-inline-start:4px solid ${sticky ? '#d97706' : red ? '#dc2626' : '#119744'};border-radius:9px;padding:9px 12px;box-shadow:0 6px 18px rgba(15,23,42,.14);display:flex;gap:10px;align-items:flex-start;cursor:pointer;transform:translateX(70vw);opacity:0;transition:transform .45s ease,opacity .45s ease`;
        const det = Object.entries(a.details || {}).slice(0, 3).map(([k, v]) => esc(isNaN(k) ? k + ': ' : '') + esc(typeof v === 'object' ? JSON.stringify(v) : v)).join(' · ');
        d.innerHTML = `<div style="flex:1;min-width:0"><div style="font-weight:800;color:#0f172a;font-size:14px">${esc(a.title)}</div>
            <div style="font-size:12.5px;color:#475569;font-weight:600;margin-top:2px">${esc(a.user || '')}${a.amount ? ` · <b style="font-family:Arial">${a.amount}</b>` : ''}${a.ref ? ` · رقم <b style="font-family:Arial">${esc(a.ref)}</b>` : ''}${det ? '<br>' + det : ''}</div></div>
            ${sticky ? '<button aria-label="إغلاق" style="border:0;background:#f1f5f9;border-radius:6px;width:28px;height:28px;font-size:15px;cursor:pointer;color:#334155">✕</button>' : ''}`;
        const out = () => { d.style.transform = 'translateX(-70vw)'; d.style.opacity = '0'; setTimeout(() => d.remove(), 460); };
        d.onclick = e => { if (e.target.closest('button')) { ack([a.id]); return out(); } location.href = '/admin/security-alerts'; };
        stack().appendChild(d);
        requestAnimationFrame(() => requestAnimationFrame(() => { d.style.transform = 'none'; d.style.opacity = '1'; }));
        if (sticky) return chime();
        let t = setTimeout(out, 3400);
        d.onmouseenter = () => clearTimeout(t); d.onmouseleave = () => { t = setTimeout(out, 1500); };
    }
    function render(list) {
        list.forEach(toast);
        const quiet = list.filter(a => !STICKY.includes(a.type)).map(a => a.id);
        quiet.length && ack(quiet); // اتعرض = اتشاف (بيفضل في سجل التنبيهات)
    }

    // الاشتراك قرب يخلص (10 أيام): بيظهر للمدير بعد كل دخول/وردية/عملية مهمة
    function licNotice(l) {
        let seen = '';
        try { seen = localStorage.getItem('ns.licSeen') || ''; } catch (e) {}
        if (!l || l.nudge === seen || document.getElementById('nsLicBox')) return;
        const d = document.createElement('div');
        d.id = 'nsLicBox';
        d.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:2147481000;width:min(400px,92vw);background:#fff;border:1px solid #cbd5e1;border-top:4px solid #d97706;border-radius:8px;font-family:Cairo,Tahoma,sans-serif;direction:rtl;padding:12px 14px;box-shadow:0 6px 20px rgba(15,23,42,.18)';
        d.innerHTML = `<div style="font-weight:800;color:#92400e"><i class="fas fa-clock"></i> اشتراك البرنامج قرب يخلص</div>
            <div style="font-size:13.5px;color:#334155;font-weight:600;margin:6px 0 10px">فاضل <b style="color:#b45309">${l.days === 1 ? 'يوم واحد' : l.days === 2 ? 'يومين' : `<span style="font-family:Arial;font-size:16px">${l.days}</span> أيام`}</b> والاشتراك يخلص يوم <b style="font-family:Arial;direction:ltr;unicode-bidi:isolate">${esc(l.expires)}</b>. جدّد الاشتراك علشان البرنامج ما يقفلش.</div>
            <div style="display:flex;gap:8px"><button style="height:34px;padding:0 16px;border-radius:7px;border:0;background:#119744;color:#fff;font-weight:800;cursor:pointer">تمام</button>
            <a href="/license/status" style="height:34px;padding:0 14px;border-radius:7px;border:1px solid #cbd5e1;color:#1e293b;font-weight:800;text-decoration:none;display:inline-flex;align-items:center">تفاصيل الاشتراك</a></div>`;
        d.querySelector('button').onclick = () => { try { localStorage.setItem('ns.licSeen', l.nudge); } catch (e) {} d.remove(); };
        document.body.appendChild(d);
    }

    // جرد بقفل: شريط أحمر على كل الشاشات + فتح للطوارئ بباسورد المدير (لو الجرد اتعتمد والنت فاصل)
    function countLock(l) {
        let bar = document.getElementById('nsCountLock');
        if (!l) { if (bar) { bar.remove(); document.body.style.paddingTop = ''; } return; }
        if (bar) return;
        bar = document.createElement('div');
        bar.id = 'nsCountLock';
        bar.style.cssText = 'position:fixed;top:0;inset-inline:0;z-index:2147483000;background:#b91c1c;color:#fff;font-family:Cairo,Tahoma,sans-serif;direction:rtl;display:flex;align-items:center;gap:10px;padding:8px 14px;font-weight:800;font-size:14px';
        bar.innerHTML = `<i class="fas fa-lock"></i><span style="flex:1">${esc(l.name)} شغال: البيع وأي عمليات موقوفة لحد ما المدير يعتمد الجرد من الموبايل.</span>
            <button style="height:30px;padding:0 12px;border-radius:6px;border:1px solid #fff;background:none;color:#fff;font:inherit;font-size:12.5px;cursor:pointer">فتح للطوارئ</button>`;
        bar.querySelector('button').onclick = async () => {
            const msg = 'فتح البيع من غير ما الجرد يتعتمد بيتسجل تنبيه أمني. استخدمه بس لو الجرد اتعتمد والجهاز مش واصل للنت.';
            const pass = window.Swal ? (await Swal.fire({ title: 'دخّل باسورد المدير', text: msg, input: 'password', showCancelButton: true, confirmButtonText: 'فتح البيع', cancelButtonText: 'إلغاء', confirmButtonColor: '#b91c1c' })).value
                : prompt('دخّل باسورد المدير - ' + msg);
            if (!pass) return;
            const r = await fetch('/api/count-lock/override', { method: 'POST', headers: H(), body: JSON.stringify({ password: pass }) }).then(x => x.json()).catch(() => ({}));
            if (!r.ok) return window.Swal ? Swal.fire({ icon: 'error', title: r.message || 'حصل خطأ' }) : alert(r.message || 'حصل خطأ');
            location.reload();
        };
        document.body.appendChild(bar);
        document.body.style.paddingTop = '46px';
    }

    // فواتير الموبايل: الجهاز الرئيسي بيطبعها بنفس قالب البرنامج (الحجز من السيرفر، فبتتطبع مرة واحدة حتى لو فيه أكتر من نافذة)
    const load = src => new Promise(res => { const s = document.createElement('script'); s.src = src; s.onload = s.onerror = res; document.head.appendChild(s); });
    let printing = false;
    async function remotePrint() {
        if (printing) return;
        printing = true;
        try {
            const j = await fetch('/api/pos/print-jobs/claim', { method: 'POST', headers: H() }).then(r => r.json());
            if (!j.jobs || !j.jobs.length) return;
            if (!window.NextStoreReceipt) {
                window.NextStoreReceiptConfig = window.NextStoreReceiptConfig || { settings: j.settings };
                for (const s of ['/vendor/qrcode/qrcode.js', '/js/nextstore-printer.js', '/js/nextstore-receipt.js']) await load(s);
            }
            for (const job of j.jobs) {
                let failed = false;
                for (const [rc, opt] of job.prints || [[job.receipt, { titleText: 'فاتورة من الموبايل' }]]) { try { await window.NextStoreReceipt.printSales(rc, opt); } catch (e) { failed = true; } }
                job.id && fetch(`/api/pos/print-jobs/${job.id}/done`, { method: 'POST', headers: H(), body: JSON.stringify({ failed }) }).catch(() => {});
            }
        } catch (e) {} finally { printing = false; }
    }

    // طلب جديد من المتجر الإلكتروني: كارت ثابت تحت يمين بنغمة مرة لكل طلب، لحد ما حد يفتح الطلب (الضغط ← صفحة الموقع على الطلب)
    const siteSeen = new Set(); let siteRang = 0;
    function bell() { // جرس طلب الموقع: أعلى من التنبيه العادي وبيتكرر كل 30 ثانية لحد ما حد يفتح الطلب
        try {
            const c = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.55].forEach(t0 => [[988, 0], [1319, 0.12], [1568, 0.24]].forEach(([f, t]) => {
                const o = c.createOscillator(), g = c.createGain(); o.type = 'triangle'; o.frequency.value = f;
                g.gain.setValueAtTime(0.32, c.currentTime + t0 + t); g.gain.exponentialRampToValueAtTime(0.001, c.currentTime + t0 + t + 0.4);
                o.connect(g); g.connect(c.destination); o.start(c.currentTime + t0 + t); o.stop(c.currentTime + t0 + t + 0.42);
            }));
            setTimeout(() => c.close(), 1600);
        } catch (e) {}
        try { window.electronAPI?.attention?.(); } catch (e) {}
    }
    function siteNotice(list) {
        let b = document.getElementById('nsSite');
        const fresh = (list || []).some(o => !siteSeen.has(o.id + (o.edit ? 'e' : '')));
        document.querySelectorAll('[data-site-count]').forEach(c => { c.hidden = !(list && list.length); c.textContent = (list || []).length; fresh && c.classList.add('pulse'); });
        if (!list || !list.length || location.pathname === '/site') return void (b && b.remove());
        if (fresh || Date.now() - siteRang > 30000) { list.forEach(o => siteSeen.add(o.id + (o.edit ? 'e' : ''))); siteRang = Date.now(); bell(); }
        if (!b) {
            b = document.createElement('a'); b.id = 'nsSite';
            b.style.cssText = 'position:fixed;bottom:110px;right:14px;z-index:4500;background:#fff;border:1px solid #cbd5e1;border-inline-start:4px solid #119744;border-radius:6px;padding:10px 14px;font:400 13.5px "IBM Plex Sans Arabic",Cairo,Arial;color:#0f172a;text-decoration:none;display:grid;gap:3px;min-width:250px;direction:rtl';
            document.body.appendChild(b);
        }
        const o = list[0];
        b.href = '/site?order=' + o.id;
        b.innerHTML = `<b style="font-weight:600">${list.length > 1 ? list.length + ' طلبات من الموقع محتاجة تشوفها' : o.edit ? 'العميل زوّد على الطلب رقم ' + esc(o.no) : 'طلب جديد من الموقع رقم ' + esc(o.no)}</b><span style="color:#475569">${esc(o.name)}${o.zone ? ' · ' + esc(o.zone) : ''} · <b dir="ltr" style="font-weight:600;font-variant-numeric:tabular-nums">${(+o.total).toFixed(2)}</b></span><span style="color:#119744;font-weight:500">افتح الطلب</span>`;
    }

    let busy = false;
    async function poll() {
        if (busy) return;
        busy = true;
        try {
            const r = await fetch('/api/security/pending', { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const j = await r.json();
            countLock(j.count_lock);
            if (j.print) remotePrint();
            siteNotice(j.site);
            if (!j.manager) return; // الكاشير: شريط الجرد وطباعة فواتير الموبايل بس
            licNotice(j.license);
            const fresh = j.alerts.filter(a => !shown.has(a.id));
            if (!fresh.length) return;
            fresh.forEach(a => shown.add(a.id));
            render(fresh);
        } catch (e) {} finally { busy = false; }
    }

    // كل ثانيتين (حتى والبرنامج متصغر): أي حذف/تعديل من الكاشير يوصل للمدير في نفس اللحظة تقريباً
    if (!location.pathname.startsWith('/login')) { poll(); timer = setInterval(poll, 2000); }
})();
