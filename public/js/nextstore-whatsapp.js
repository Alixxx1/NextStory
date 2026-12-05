/* الإعدادات ← واتساب: الحالة والـ QR والرقم المتصل + طابور الرسايل (عرض/حذف/إعادة). الكلام كله مع السيرفر (/api/whatsapp) */
(() => {
    const $ = id => document.getElementById(id);
    if (!$('waQr')) return;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const api = (url, body) => fetch('/api/whatsapp/' + url, body === undefined ? { headers: { Accept: 'application/json' } }
        : { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
        .then(r => (r.ok ? r.json() : Promise.reject(r)));
    const ST = { pending: 'في الانتظار', sending: 'جاري الإرسال', sent: 'اتبعتت', failed: 'فشلت' };
    const REPLY = { 1: '✓ البيانات مظبوطة', 2: 'مشكلة في العنوان', 3: 'مشكلة في الأصناف' };

    // ===== محرر نص الرسالة: {key} في القيمة المحفوظة = خانة ملونة في المحرر =====
    const tpl = $('waTpl'), ed = $('waTplEditor'), val = $('waTplValue');
    const VARS = JSON.parse(tpl.dataset.vars), DEF = JSON.parse(tpl.dataset.default);
    const SAMPLE = { store: 'اسم المحل', order_no: '125', customer_name: 'أحمد', customer_code: '0450', items: '▫️ سكر · 2 كيلو · *50*\n▫️ شاي · ×1 · *35*',
        extras: 'التوصيل 15', total: '100', address: 'شارع 9 (المعادي)', notes: '', minutes: '10 دقايق', pay_pref: 'الدفع المفضّل *إنستا باي*، ولو مش متاح المحفظة، أو حاسب الطيار كاش.', instapay: '01000000000 (محمد ع.)', wallet: '01000000000 (محمد ع.)', rider_name: 'محمود', rider_phone: '01111111111', group: 'https://chat.whatsapp.com/...' };
    const varRe = new RegExp(`\\{(${Object.keys(VARS).join('|')})\\}`, 'g');
    const chip = k => `<span class="wa-var" contenteditable="false" data-v="${k}">${esc(VARS[k])}<i class="wa-x" title="شيل الخانة">×</i></span>`;
    const toHtml = t => esc(t).replace(varRe, (_, k) => chip(k)).replace(/\n/g, '<br>');
    function serialize(root) {
        let out = '';
        const walk = n => n.childNodes.forEach(c => {
            if (c.nodeType === 3) out += c.nodeValue.replace(/ /g, ' ');
            else if (c.dataset && c.dataset.v) out += `{${c.dataset.v}}`;
            else if (c.nodeName === 'BR') out += '\n';
            else { if (/^(DIV|P)$/.test(c.nodeName) && out && !out.endsWith('\n')) out += '\n'; walk(c); }
        });
        walk(root);
        return out.replace(/\n$/, '');
    }
    function preview(t) {
        return (t.trim() || DEF).split('\n').filter(l => { const ks = [...l.matchAll(varRe)].map(m => m[1]); return !ks.length || ks.some(k => String(SAMPLE[k]).trim()); })
            .map(l => l.replace(varRe, (_, k) => SAMPLE[k])).join('\n').replace(/\n{3,}/g, '\n\n');
    }
    function sync() {
        const t = serialize(ed);
        val.value = t.trim() === DEF.trim() ? '' : t; // النص الافتراضي بيتحفظ فاضي عشان أي تحديث للنص الافتراضي يوصله
        val.dispatchEvent(new Event('input', { bubbles: true }));
        $('waTplPreview').textContent = preview(t);
    }
    function insertAtCaret(html) {
        ed.focus();
        const sel = getSelection();
        if (!sel.rangeCount || !ed.contains(sel.anchorNode)) { const r = document.createRange(); r.selectNodeContents(ed); r.collapse(false); sel.removeAllRanges(); sel.addRange(r); }
        document.execCommand('insertHTML', false, html);
        sync();
    }
    // بعد ما الصفحة تملا الإعدادات (DOMContentLoaded): قبل كده المحرر كان بيعرض الافتراضي وأول تعديل يتحفظ فوق الرسالة المحفوظة
    const drawTpl = () => { ed.innerHTML = toHtml(val.value.trim() || DEF); $('waTplPreview').textContent = preview(serialize(ed)); };
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', drawTpl) : drawTpl();
    $('waVars').innerHTML = Object.entries(VARS).map(([k, l]) => `<button type="button" class="wa-var" data-add="${k}">${esc(l)}</button>`).join('');
    $('waVars').addEventListener('click', e => { const b = e.target.closest('[data-add]'); if (b) insertAtCaret(chip(b.dataset.add) + '&nbsp;'); });
    ed.addEventListener('input', sync);
    // شيل خانة: × عليها، أو Backspace/Delete والمؤشر جنبها (المتصفح ساعات ما بيمسحش العنصر المقفول)
    ed.addEventListener('mousedown', e => { const x = e.target.closest('.wa-x'); if (!x) return; e.preventDefault(); x.parentElement.remove(); sync(); });
    const isChip = n => n && n.nodeType === 1 && n.dataset && n.dataset.v;
    function chipNear(back) {
        const s = getSelection();
        if (!s.rangeCount || !s.isCollapsed) return null;
        const { startContainer: n, startOffset: o } = s.getRangeAt(0);
        if (n.nodeType === 3) return back ? (o === 0 ? n.previousSibling : null) : (o === n.nodeValue.length ? n.nextSibling : null);
        return back ? n.childNodes[o - 1] : n.childNodes[o];
    }
    ed.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); document.execCommand('insertLineBreak'); sync(); return; }
        if (e.key !== 'Backspace' && e.key !== 'Delete') return;
        const c = chipNear(e.key === 'Backspace');
        if (isChip(c)) { e.preventDefault(); c.remove(); sync(); }
    });
    // النسخ/القص بيحفظ الخانات كـ {key} واللصق بيرجّعها خانات (فتنقل الخانة من مكان لمكان)
    const clip = (e, cut) => { const sel = getSelection(); if (!sel.rangeCount) return; const box = document.createElement('div'); box.appendChild(sel.getRangeAt(0).cloneContents());
        e.clipboardData.setData('text/plain', serialize(box)); e.preventDefault(); if (cut) { sel.deleteFromDocument(); sync(); } };
    ed.addEventListener('copy', e => clip(e, false));
    ed.addEventListener('cut', e => clip(e, true));
    ed.addEventListener('paste', e => { e.preventDefault(); insertAtCaret(toHtml(e.clipboardData.getData('text/plain'))); });
    ed.addEventListener('drop', () => setTimeout(sync, 0));
    $('waTplReset').addEventListener('click', () => { ed.innerHTML = toHtml(DEF); sync(); });
    const ask = (title, text, btn) => Swal.fire({ title, text, icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: btn, cancelButtonText: 'تراجع' }).then(r => r.isConfirmed);
    let filter = '', rows = [];
    const open = new Set();
    const active = () => $('tab-whatsapp').classList.contains('active') && !document.hidden;
    const show = (id, on) => $(id).classList.toggle('d-none', !on);
    const badge = (cls, icon, text) => { $('waBadge').className = 'connection-status-badge ' + cls; $('waBadge').innerHTML = `<i class="fas fa-${icon}"></i> ${text}`; };

    function render(s) {
        const st = s.status, on = st === 'connected', box = $('waQr');
        show('waTest', on); show('waLogout', on); show('waNewQr', s.service && !on);
        if (!s.service) {
            badge('disconnected', 'plug-circle-xmark', 'خدمة واتساب مش شغالة');
            box.innerHTML = '<i class="fab fa-whatsapp text-muted fa-3x"></i>';
            $('waHint').textContent = s.configured ? 'الخدمة بتشتغل لوحدها مع البرنامج… لو الحالة فضلت كده اقفل البرنامج وافتحه تاني.'
                : 'واتساب بيشتغل من برنامج سطح المكتب على الجهاز الرئيسي.';
        } else if (on) {
            badge('connected', 'circle-check', 'متصل');
            box.innerHTML = '<i class="fab fa-whatsapp text-success" style="font-size:76px"></i>';
            $('waHint').innerHTML = `<div class="wa-phone">+${esc(s.phone)}</div>${s.name ? esc(s.name) + '<br>' : ''}فواتير التوصيل بتتبعت من الرقم ده تلقائياً. عايز تغيّر الرقم؟ دوس "تسجيل خروج" وامسح الكود الجديد من الموبايل التاني.`;
        } else if (st === 'qr' && s.qr) {
            badge('connecting', 'qrcode', 'امسح الكود');
            box.innerHTML = `<img src="${esc(s.qr)}" alt="WhatsApp QR">`;
            $('waHint').innerHTML = 'افتح واتساب على الموبايل ← <b>الأجهزة المرتبطة</b> ← <b>ربط جهاز</b> وامسح الكود. الكود بيتجدد لوحده.';
        } else if (st === 'error') {
            badge('disconnected', 'triangle-exclamation', 'فيه مشكلة');
            box.innerHTML = '<i class="fas fa-triangle-exclamation text-danger fa-3x"></i>';
            $('waHint').textContent = s.error || 'تعذر تشغيل واتساب.';
            window.NSReportError?.('whatsapp', s.error || 'تعذر تشغيل واتساب', 'settings');
        } else {
            badge('connecting', 'circle-notch fa-spin', 'جاري التجهيز');
            box.innerHTML = '<div class="spinner-border text-success"></div>';
            $('waHint').textContent = 'بنجهز واتساب… الكود هيظهر خلال ثواني.';
        }
        const c = s.counts || {};
        $('waChips').innerHTML = [['', 'الكل', c.pending + c.sending + c.failed], ['pending', 'في الانتظار', c.pending + c.sending], ['failed', 'فشلت', c.failed], ['sent', 'اتبعتت', c.sent]]
            .map(([k, t, n]) => `<button type="button" data-f="${k}" class="${k === filter ? 'on' : ''}">${t} <b class="en-digit">${n || 0}</b></button>`).join('');
    }

    function draw() {
        const list = rows.filter(r => !filter || (filter === 'pending' ? r.status === 'pending' || r.status === 'sending' : r.status === filter));
        $('waRows').innerHTML = list.map(r => `<tr class="wa-row" data-id="${r.id}" title="اضغط لعرض الرسالة">
            <td class="en-digit">${r.id}</td>
            <td>${r.kind === 'test' ? 'تجربة' : `<b class="en-digit">#${esc(r.order_no)}</b>`}</td>
            <td>${esc(r.customer_name || '')}<div class="en-digit text-muted">${r.to === 'SELF' ? 'رقم المحل' : esc(r.to)}${r.routed_owner ? ' ← اتحولت للمحل' : ''}</div></td>
            <td><span class="wa-st ${r.status}">${ST[r.status] || r.status}</span>${r.reply ? `<span class="wa-reply r${esc(r.reply)}">${REPLY[r.reply] || ''}</span>` : ''}${r.error ? `<span class="wa-err">${esc(r.error)}</span>` : ''}</td>
            <td class="en-digit">${esc(String(r.sent_at || r.created_at).slice(11, 16))}<div class="text-muted">${esc(String(r.created_at).slice(0, 10))}</div></td>
            <td class="text-nowrap">${r.status === 'failed' ? `<button type="button" class="wa-act" data-retry="${r.id}" title="إعادة إرسال"><i class="fas fa-redo"></i></button>` : ''}<button type="button" class="wa-act" data-del="${r.id}" title="حذف"><i class="fas fa-trash text-danger"></i></button></td>
        </tr>${open.has(r.id) ? `<tr><td colspan="6"><pre>${esc(r.message)}</pre></td></tr>` : ''}`).join('')
            || '<tr><td colspan="6" class="text-center text-muted fw-bold py-4">مفيش رسايل</td></tr>';
    }

    let busy = false;
    async function tick(force) {
        if (busy || (!force && !active())) return;
        busy = true;
        try { render(await api('status')); } catch (e) {}
        try { rows = (await api('queue' + (filter === 'sent' ? '?status=sent' : ''))).rows || []; draw(); } catch (e) {}
        busy = false;
    }
    const act = async (url, body, msg) => { try { await api(url, body); msg && Swal.fire({ icon: 'success', title: msg, timer: 1300, showConfirmButton: false }); } catch (e) { Swal.fire('تعذر التنفيذ', 'جرّب تاني.', 'error'); } tick(true); };

    $('waChips').addEventListener('click', e => { const b = e.target.closest('[data-f]'); if (!b) return; filter = b.dataset.f; tick(true); });
    $('waRows').addEventListener('click', async e => {
        const del = e.target.closest('[data-del]'), retry = e.target.closest('[data-retry]'), row = e.target.closest('.wa-row');
        if (del) return (await ask('حذف الرسالة؟', 'هتتشال من الطابور ومش هتتبعت.', 'حذف')) && act('delete', { ids: [+del.dataset.del] });
        if (retry) return act('retry', { ids: [+retry.dataset.retry] });
        if (row) { const id = +row.dataset.id; open.has(id) ? open.delete(id) : open.add(id); draw(); }
    });
    $('waNewQr').addEventListener('click', () => act('restart', {}));
    $('waTest').addEventListener('click', () => act('test', {}, 'اتبعتت رسالة تجربة لرقم المحل'));
    $('waLogout').addEventListener('click', async () => (await ask('تسجيل خروج من واتساب؟', 'تنبيه: من يوم 23/11 واتساب ويب اتغير وربط رقم جديد بالـ QR ممكن ما يشتغلش لحد ما مكتبة الربط تتحدث. لو خرجت دلوقتي ممكن ما تعرفش تربط تاني. الرسايل اللي في الانتظار هتستنى لحد ما تربط.', 'تسجيل خروج')) && act('logout', {}));
    $('waRetryAll').addEventListener('click', () => act('retry', {}, 'رجعت للطابور'));
    $('waClearQueue').addEventListener('click', async () => (await ask('حذف كل الطابور؟', 'كل الرسايل اللي لسه ما اتبعتتش (في الانتظار والفاشلة) هتتمسح.', 'حذف الكل')) && act('delete', { scope: 'queue' }));
    $('waGroupAll').addEventListener('click', async () => {
        if (!(await ask('تفعيل رابط الجروب للكل؟', 'كل العملاء هيرجعلهم رابط الجروب في أول 5 رسايل جاية.', 'تفعيل'))) return;
        fetch('/api/customers/all/wa-group-reset', { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } }).then(r => r.ok ? r.json() : Promise.reject())
            .then(o => Swal.fire({ icon: 'success', title: `اتفعّل لـ ${o.n} عميل`, timer: 1500, showConfirmButton: false }), () => Swal.fire('تعذر التنفيذ', '', 'error'));
    });
    $('waClearSent').addEventListener('click', async () => (await ask('مسح سجل الرسايل المبعوتة؟', 'ده سجل بس، مش هيأثر على حاجة.', 'مسح')) && act('delete', { scope: 'sent' }));
    document.querySelector('[data-target="tab-whatsapp"]')?.addEventListener('click', () => tick(true));

    tick(true);
    setInterval(tick, 3000);
})();
