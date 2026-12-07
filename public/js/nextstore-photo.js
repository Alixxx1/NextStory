/* NSPhoto: صورة صنف للموقع. التليفون = كاميرا بإطار (أخضر لو الصنف جوه، أحمر لو خارج، وبيطوّل للأصناف الطويلة)
   + شيل الخلفية لأبيض؛ الكمبيوتر = اختيار ملف. الناتج دايماً مربع أبيض 800 والصنف في النص (contain) WebP/JPEG.
   NSPhoto.take() ← Blob، وNSPhoto.queue/pending/done طابور IndexedDB عشان الصورة ما تضيعش لو النت فصل أو الصفحة اتقفلت. */
(function () {
    const OUT = 800, WORK = 1000, isPhone = matchMedia('(pointer:coarse)').matches && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    const css = `.nsph{position:fixed;inset:0;z-index:6000;background:#000;display:flex;flex-direction:column;font-family:inherit;color:#fff}
.nsph video,.nsph .pv{flex:1;min-height:0;width:100%;object-fit:cover}.nsph .pv{object-fit:contain;background:#fff}
.nsph .fr{position:absolute;border:3px solid #22c55e;border-radius:10px;box-shadow:0 0 0 100vmax rgba(0,0,0,.35);transition:all .25s;pointer-events:none}
.nsph .fr.out{border-color:#ef4444}.nsph .fr.none{border-color:#fff}
.nsph .tip{position:absolute;top:14px;inset-inline:0;text-align:center;font-size:15px;text-shadow:0 1px 3px #000}
.nsph .bar{display:flex;gap:10px;justify-content:center;align-items:center;padding:14px;background:#0f172a}
.nsph button{height:46px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font:inherit;font-size:14px;padding:0 10px;white-space:nowrap;flex:1;max-width:160px}
.nsph button.g{background:#119744;border-color:#119744;color:#fff}.nsph .shot{flex:0 0 70px;width:70px;height:70px;border-radius:50%;border:5px solid #fff;background:#22c55e;padding:0}
.nsph .busy{position:absolute;inset:0;display:grid;place-items:center;background:rgba(0,0,0,.5);font-size:16px}`;
    let styled = false;
    const el = (h) => { const d = document.createElement('div'); d.innerHTML = h; return d.firstElementChild; };
    const canvas = (w, h) => { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; };
    const dist = (d, i, r, g, b) => Math.abs(d[i] - r) + Math.abs(d[i + 1] - g) + Math.abs(d[i + 2] - b);

    /* لون الخلفية = أكتر لون متكرر على حواف الصورة */
    function bgColor(d, w, h) {
        const hist = new Map(); let best = [255, 255, 255], top = 0;
        const add = (x, y) => { const i = (y * w + x) * 4, k = (d[i] >> 4) << 8 | (d[i + 1] >> 4) << 4 | d[i + 2] >> 4, v = (hist.get(k) || [0, 0, 0, 0]);
            v[0]++; v[1] += d[i]; v[2] += d[i + 1]; v[3] += d[i + 2]; hist.set(k, v); if (v[0] > top) { top = v[0]; best = v; } };
        const s = Math.max(1, (w / 80) | 0);
        for (let x = 0; x < w; x += s) { add(x, 0); add(x, h - 1); add(x, (h * .03) | 0); add(x, (h * .97) | 0); }
        for (let y = 0; y < h; y += s) { add(0, y); add(w - 1, y); add((w * .03) | 0, y); add((w * .97) | 0, y); }
        return [best[1] / best[0], best[2] / best[0], best[3] / best[0]];
    }
    /* حدود الصنف (اللي مختلف عن الخلفية) في صورة صغيرة، للإطار الحي */
    function box(d, w, h) {
        const [r, g, b] = bgColor(d, w, h), rows = new Uint16Array(h), cols = new Uint16Array(w); let n = 0;
        for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) if (dist(d, (y * w + x) * 4, r, g, b) > 70) { rows[y]++; cols[x]++; n++; }
        if (n < w * h * .03) return null;
        const span = (a, min) => { let s = 0, e = a.length - 1; while (s < e && a[s] < min) s++; while (e > s && a[e] < min) e--; return [s, e]; };
        const [y0, y1] = span(rows, w * .04), [x0, x1] = span(cols, h * .04);
        return { x0: x0 / w, x1: (x1 + 1) / w, y0: y0 / h, y1: (y1 + 1) / h };
    }
    /* شيل الخلفية: ملء من الحواف بالألوان القريبة من الخلفية (بيستحمل الضل والتدرّج)، وحافة ناعمة */
    function cutout(c) {
        const w = c.width, h = c.height, x = c.getContext('2d'), im = x.getImageData(0, 0, w, h), d = im.data, [r, g, b] = bgColor(d, w, h);
        const m = new Uint8Array(w * h), st = new Int32Array(w * h); let sp = 0;
        const push = (p, q) => { if (m[p]) return; const i = p * 4; if (dist(d, i, r, g, b) < 95 && (q < 0 || dist(d, i, d[q * 4], d[q * 4 + 1], d[q * 4 + 2]) < 22)) { m[p] = 1; st[sp++] = p; } };
        for (let i = 0; i < w; i++) { push(i, -1); push((h - 1) * w + i, -1); } for (let i = 0; i < h; i++) { push(i * w, -1); push(i * w + w - 1, -1); }
        while (sp) { const p = st[--sp], px = p % w; if (px > 0) push(p - 1, p); if (px < w - 1) push(p + 1, p); if (p >= w) push(p - w, p); if (p < w * (h - 1)) push(p + w, p); }
        let bg = 0; for (let i = 0; i < m.length; i++) bg += m[i];
        if (bg < w * h * .08 || bg > w * h * .97) return null; // الخلفية مش واضحة: نسيب الصورة زي ما هي
        const a = new Float32Array(w * h); // تنعيم الحافة 2 بكسل
        for (let y = 0; y < h; y++) for (let xx = 0; xx < w; xx++) { let s = 0, n = 0; for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) { const yy = y + dy, X = xx + dx; if (yy >= 0 && yy < h && X >= 0 && X < w) { s += m[yy * w + X]; n++; } } a[y * w + xx] = s / n; }
        let x0 = w, x1 = 0, y0 = h, y1 = 0;
        for (let p = 0; p < m.length; p++) { const k = a[p], i = p * 4; d[i] += (255 - d[i]) * k; d[i + 1] += (255 - d[i + 1]) * k; d[i + 2] += (255 - d[i + 2]) * k;
            if (k < .5) { const px = p % w, py = (p / w) | 0; if (px < x0) x0 = px; if (px > x1) x1 = px; if (py < y0) y0 = py; if (py > y1) y1 = py; } }
        x.putImageData(im, 0, 0);
        return { x0, y0, x1: x1 + 1, y1: y1 + 1 };
    }
    /* مربع أبيض 800 والصنف في النص من غير مط */
    function square(src, b) {
        b = b || { x0: 0, y0: 0, x1: src.width, y1: src.height };
        const bw = b.x1 - b.x0, bh = b.y1 - b.y0, pad = Math.max(bw, bh) * .06, sc = (OUT - 2 * (OUT * .04)) / Math.max(bw + 2 * pad, bh + 2 * pad);
        const o = canvas(OUT, OUT), x = o.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, OUT, OUT); x.imageSmoothingQuality = 'high';
        x.drawImage(src, b.x0, b.y0, bw, bh, (OUT - bw * sc) / 2, (OUT - bh * sc) / 2, bw * sc, bh * sc); return o;
    }
    const blob = (c) => new Promise(res => c.toBlob(b => b && b.type === 'image/webp' ? res(b) : c.toBlob(res, 'image/jpeg', .86), 'image/webp', .85));
    function work(src, sw, sh) { const s = Math.min(1, WORK / Math.max(sw, sh)), c = canvas(Math.round(sw * s), Math.round(sh * s)); c.getContext('2d').drawImage(src, 0, 0, c.width, c.height); return c; }
    async function process(src, sw, sh, removeBg) {
        const c = work(src, sw, sh), plain = square(c);
        if (!removeBg) return { cut: null, plain };
        const k = canvas(c.width, c.height); k.getContext('2d').drawImage(c, 0, 0); const b = cutout(k);
        return { cut: b ? square(k, b) : null, plain };
    }
    /* raw: الصورة زي ما هي (لحد 1600) والسيرفر هو اللي بيشيل الخلفية ويقص */
    function rawBlob(src, sw, sh) { const s = Math.min(1, 1600 / Math.max(sw, sh)), c = canvas(Math.round(sw * s), Math.round(sh * s)); c.getContext('2d').drawImage(src, 0, 0, c.width, c.height); return new Promise(r => c.toBlob(r, 'image/jpeg', .9)); }
    const fileImage = (f) => new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = () => rej(new Error('الصورة دي مش مقروءة')); i.src = URL.createObjectURL(f); });
    const pick = (capture) => new Promise(res => { const i = document.createElement('input'); i.type = 'file'; i.accept = 'image/*'; if (capture) i.capture = 'environment'; i.onchange = () => res(i.files[0] || null); i.click(); });

    /* معاينة: بالخلفية البيضا (افتراضي) أو الأصلية، واستخدم/صورة تانية */
    function review(w, r) {
        return new Promise(res => {
            let useCut = !!r.cut; const show = () => w.querySelector('.pv').src = (useCut ? r.cut : r.plain).toDataURL('image/jpeg', .9);
            w.innerHTML = `<div style="flex:1;min-height:0;display:flex"><img class="pv" alt=""></div><div class="tip" style="color:#0f172a;text-shadow:none">${r.cut ? '' : 'الخلفية مش واضحة فاتسابت زي ما هي'}</div>
                <div class="bar">${r.cut ? '<button data-t>الخلفية الأصلية</button>' : ''}<button data-again>صورة تانية</button><button class="g" data-ok>استخدم الصورة</button></div>`;
            show(); w.onclick = async e => { const t = e.target.closest('button'); if (!t) return;
                if (t.hasAttribute('data-t')) { useCut = !useCut; t.textContent = useCut ? 'الخلفية الأصلية' : 'خلفية بيضا'; return show(); }
                if (t.hasAttribute('data-again')) return res(null);
                if (t.hasAttribute('data-ok')) res(await blob(useCut ? r.cut : r.plain)); };
        });
    }

    async function camera(name, raw) {
        if (!styled) { document.head.appendChild(el(`<style>${css}</style>`)); styled = true; }
        const w = el('<div class="nsph"></div>'); document.body.appendChild(w);
        let stream = null, timer = 0;
        const stop = () => { clearInterval(timer); stream && stream.getTracks().forEach(t => t.stop()); stream = null; };
        try {
            for (;;) {
                w.innerHTML = `<video playsinline muted autoplay></video><div class="fr none"${raw ? ' hidden' : ''}></div><div class="tip">${name ? name + '<br>' : ''}${raw ? 'قرّب من الصنف وخلّيه في النص، والخلفية بتتشال لوحدها' : 'خلّي الصنف جوه الإطار على خلفية سادة'}</div>
                    <div class="bar"><button data-x>إلغاء</button><button class="shot" data-shot aria-label="صوّر"></button><button data-file>من الصور</button></div>`;
                const v = w.querySelector('video'), fr = w.querySelector('.fr'), tip = w.querySelector('.tip');
                try { stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false }); }
                catch (e) { stop(); w.remove(); const f = await pick(true); return f ? (raw ? fileImage(f).then(i => rawBlob(i, i.naturalWidth, i.naturalHeight)) : fromFile(f, true)) : null; }
                v.srcObject = stream; await v.play().catch(() => {});
                if (raw) {
                    const act = await new Promise(res => w.onclick = e => { const t = e.target.closest('button'); if (t) res(t.hasAttribute('data-shot') ? 'shot' : t.hasAttribute('data-file') ? 'file' : 'x'); });
                    if (act === 'x') { stop(); w.remove(); return null; }
                    if (act === 'file') { stop(); const f = await pick(false); if (!f) continue; w.remove(); const i = await fileImage(f); return rawBlob(i, i.naturalWidth, i.naturalHeight); }
                    const out = await rawBlob(v, v.videoWidth, v.videoHeight); stop(); w.remove(); return out;
                }
                /* الإطار: مربع أو طويل حسب الصنف، أخضر جوه / أحمر برّه */
                let tall = false, votes = 0; const sm = canvas(96, 96), sx = sm.getContext('2d', { willReadFrequently: true });
                const place = () => { const W = v.clientWidth, H = v.clientHeight, s = Math.min(W, H) * .72, fw = tall ? s * .55 : s, fh = tall ? Math.min(H * .78, s * 1.45) : s;
                    Object.assign(fr.style, { width: fw + 'px', height: fh + 'px', left: (W - fw) / 2 + 'px', top: (H - fh) / 2 + 'px' }); return { W, H, fw, fh }; };
                place();
                timer = setInterval(() => {
                    if (!v.videoWidth) return; const vw = v.videoWidth, vh = v.videoHeight, g = place();
                    const sc = Math.max(g.W / vw, g.H / vh), ox = (vw * sc - g.W) / 2, oy = (vh * sc - g.H) / 2; // object-fit:cover
                    sm.width = 96; sm.height = Math.round(96 * vh / vw); sx.drawImage(v, 0, 0, sm.width, sm.height);
                    const b = box(sx.getImageData(0, 0, sm.width, sm.height).data, sm.width, sm.height);
                    if (!b) { fr.className = 'fr none'; return; }
                    const L = b.x0 * vw * sc - ox, R = b.x1 * vw * sc - ox, T = b.y0 * vh * sc - oy, B = b.y1 * vh * sc - oy, tol = 8;
                    const fl = (g.W - g.fw) / 2, ft = (g.H - g.fh) / 2, inside = L >= fl - tol && R <= fl + g.fw + tol && T >= ft - tol && B <= ft + g.fh + tol;
                    fr.className = 'fr' + (inside ? '' : ' out');
                    const want = (B - T) / Math.max(1, R - L) > 1.45; votes = want !== tall ? votes + 1 : 0; if (votes >= 4) { tall = want; votes = 0; }
                }, 150);
                const act = await new Promise(res => w.onclick = e => { const t = e.target.closest('button'); if (t) res(t.hasAttribute('data-shot') ? 'shot' : t.hasAttribute('data-file') ? 'file' : 'x'); });
                if (act === 'x') { stop(); w.remove(); return null; }
                let r;
                if (act === 'file') { stop(); const f = await pick(false); if (!f) continue; const i = await fileImage(f); w.innerHTML = '<div class="busy">بتتجهّز…</div>'; r = await process(i, i.naturalWidth, i.naturalHeight, true); }
                else { const vw = v.videoWidth, vh = v.videoHeight, c = canvas(vw, vh); c.getContext('2d').drawImage(v, 0, 0); stop(); w.innerHTML = '<div class="busy">بتتجهّز…</div>';
                    await new Promise(x => setTimeout(x, 30)); r = await process(c, vw, vh, true); }
                const out = await review(w, r); if (out) { w.remove(); return out; }
            }
        } catch (e) { stop(); w.remove(); throw e; }
    }
    async function fromFile(f, removeBg) {
        const i = await fileImage(f), r = await process(i, i.naturalWidth, i.naturalHeight, removeBg);
        if (!removeBg) return blob(r.plain);
        if (!styled) { document.head.appendChild(el(`<style>${css}</style>`)); styled = true; }
        const w = el('<div class="nsph"></div>'); document.body.appendChild(w); const out = await review(w, r); w.remove(); return out;
    }

    /* طابور IndexedDB: الصورة بتتحفظ على الجهاز قبل الرفع وبتتمسح بعده */
    const db = () => new Promise((res, rej) => { const q = indexedDB.open('ns-photos', 1); q.onupgradeneeded = () => q.result.createObjectStore('q', { keyPath: 'k' }); q.onsuccess = () => res(q.result); q.onerror = () => rej(q.error); });
    const tx = async (mode, fn) => { const d = await db(); return new Promise((res, rej) => { const t = d.transaction('q', mode), s = t.objectStore('q'), r = fn(s); t.oncomplete = () => res(r && r.result); t.onerror = () => rej(t.error); }); };

    window.NSPhoto = {
        phone: isPhone,
        /* {name} ← Blob أو null لو اتلغى */
        take: (o = {}) => isPhone ? camera(o.name, o.raw) : pick(false).then(f => !f ? null : o.raw ? fileImage(f).then(i => rawBlob(i, i.naturalWidth, i.naturalHeight)) : fromFile(f, false)),
        file: fromFile,
        queue: (k, blob, meta) => tx('readwrite', s => s.put({ k, blob, meta, at: Date.now() })),
        pending: () => tx('readonly', s => s.getAll()).then(r => r || []),
        done: (k) => tx('readwrite', s => s.delete(k)),
    };
})();
