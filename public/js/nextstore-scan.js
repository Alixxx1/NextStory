/*
 * قارئ الباركود بكاميرا الموبايل (الجرد والبيع في موقع التاجر):
 * كاميرا HD + نص الصورة بدقتها الكاملة للباركود الصغير، BarcodeDetector على أندرويد وZXing على الآيفون،
 * ولو الخطوط مش مقروءة ثانية: OCR للأرقام اللي تحت الباركود (Tesseract محلي) ومش بيتقبل غير لو طابق حاجة معروفة.
 * NSScan({ video, find(code) → شيء أو null, onHit(hit, code), onUnknown(code), onMiss(), busy() → bool, onState(on), onError(msg), ocr = true, hd = true, trigger = false })
 * trigger (البيع): الكاميرا مفتوحة بس القراية بتحصل لما تدوس زرار السكان (fire) زي زناد السكانر: ضغطة = قراية واحدة (باركود أو الأرقام)
 * لمدة 2.5 ثانية، فالتليفون ما يهنّجش ومفيش تكرار، وكل ضغطة على نفس الصنف بتزوّد واحد.
 */
// مفتاح الباركود: من غير مسافات (في باركودات متسجلة "7622202340 833")، الأرقام العربي إنجليزي؛ والصفحة بتسجل كمان من غير الأصفار اللي في الأول
window.NSScanKey = c => String(c ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\s+/g, '');
window.NSScanIndex = (map, code, val) => { const k = NSScanKey(code); if (!k) return; map.has(k) || map.set(k, val); const z = k.replace(/^0+(?=\d)/, ''); z !== k && !map.has(z) && map.set(z, val); };
window.NSScan = function (o) {
    let auto = false, burstAt = 0, stream = null, detector = null, on = false, busy = false, frameN = 0, lastBarAt = 0, ocr = null, ocrBusy = false, ocrAt = 0, burst = 0;
    // صوت سكانر خفيف ومريح
    let ac = null;
    const beep = () => { try { ac ||= new (window.AudioContext || window.webkitAudioContext)(); const t = ac.currentTime, g = ac.createGain(), x = ac.createOscillator();
        x.type = 'sine'; x.frequency.value = 1750; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.09, t + 0.01); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.09);
        x.connect(g); g.connect(ac.destination); x.start(t); x.stop(t + 0.1); navigator.vibrate?.(25); } catch (e) {} };
    const seen = { code: '', n: 0, at: 0 }, cv = document.createElement('canvas'), ocv = document.createElement('canvas');
    const load = src => new Promise(res => { const s = document.createElement('script'); s.src = src; s.onload = () => res(true); s.onerror = () => res(false); document.head.appendChild(s); });
    // رقم التحقق لـ EAN-13 / EAN-8 / UPC-A
    const eanOk = c => /^(\d{8}|\d{12,13})$/.test(c) && +c.at(-1) === (10 - [...c.slice(0, -1)].reverse().reduce((s, d, i) => s + d * (i % 2 ? 1 : 3), 0) % 10) % 10;
    const find0 = c => o.find(c) || (c.length === 12 && o.find('0' + c)) || (c.length === 13 && c[0] === '0' && o.find(c.slice(1))) || null;
    const find1 = c => { c = NSScanKey(c); return find0(c) || (/^0\d/.test(c) && find0(c.replace(/^0+(?=\d)/, ''))) || null; };
    // الباركود مقلوب (الأرقام بتتقري من الآخر للأول) ← نجرب المعكوس كمان
    const find = c => find1(c) || (/^\d+$/.test(c) && c.length > 3 ? find1([...c].reverse().join('')) : null);
    // mode 0: نص الصورة بدقتها الكاملة (الباركود الصغير)، mode 1: الصورة كلها مصغّرة (الباركود الكبير)
    function grab(v, mode, c = cv) {
        const W = v.videoWidth, H = v.videoHeight, [sw, sh] = mode ? [W, H] : [W * 0.8, H * 0.4], k = mode ? Math.min(1, 1280 / W) : 1;
        c.width = Math.round(sw * k); c.height = Math.round(sh * k);
        c.getContext('2d', { willReadFrequently: true }).drawImage(v, (W - sw) / 2, (H - sh) / 2, sw, sh, 0, 0, c.width, c.height);
        return c;
    }
    function zxing() {
        const Z = window.ZXing, hints = new Map(), reader = new Z.MultiFormatReader();
        hints.set(Z.DecodeHintType.POSSIBLE_FORMATS, ['EAN_13', 'EAN_8', 'UPC_A', 'UPC_E', 'CODE_128', 'QR_CODE'].map(f => Z.BarcodeFormat[f]));
        hints.set(Z.DecodeHintType.TRY_HARDER, true);
        reader.setHints(hints);
        const read = (c, B) => { try { return reader.decode(new Z.BinaryBitmap(new B(new Z.HTMLCanvasElementLuminanceSource(c)))).getText(); } catch (e) { return null; } finally { reader.reset(); } };
        return { async detect(c) { const t = read(c, Z.HybridBinarizer) || read(c, Z.GlobalHistogramBinarizer); return t ? [{ rawValue: t }] : []; } };
    }
    // للأرقام: مساحة أوسع (90% × 75%) عشان الأرقام ممكن تكون بعيدة شوية عن الخطوط، ومصغّرة لعرض 1000 (أسرع)
    function grabOcr(v) {
        const W = v.videoWidth, H = v.videoHeight, sw = W * 0.9, sh = H * 0.75, k = Math.min(1, 1000 / sw);
        ocv.width = Math.round(sw * k); ocv.height = Math.round(sh * k);
        const g = ocv.getContext('2d', { willReadFrequently: true }); g.filter = 'grayscale(1) contrast(1.4)';
        g.drawImage(v, (W - sw) / 2, (H - sh) / 2, sw, sh, 0, 0, ocv.width, ocv.height);
        return ocv;
    }
    async function worker() {
        if (ocr) return ocr;
        if (!window.Tesseract && !(await load('/vendor/tesseract/tesseract.min.js'))) return null;
        ocr = Tesseract.createWorker('eng', 1, { workerPath: '/vendor/tesseract/worker.min.js', corePath: '/vendor/tesseract/core', langPath: '/vendor/tesseract/lang', workerBlobURL: false })
            .then(async w => { await w.setParameters({ tessedit_char_whitelist: '0123456789 ', tessedit_pageseg_mode: '11' }); return w; }).catch(() => (ocr = null));
        return ocr;
    }
    // الأرقام اللي تحت الباركود: كل سطر أرقامه ورا بعض (6 221155 125606)، ونجرب كل جزء بطول 13/12/8
    async function digits(v) {
        const w = await worker(); if (!w || !on || o.busy()) return null;
        const { data } = await w.recognize(grabOcr(v), {}, { text: true });
        for (const line of String(data.text || '').split('\n')) {
            const d = line.replace(/\D/g, '');
            for (const L of [13, 12, 8]) for (let i = 0; i + L <= d.length; i++) { const c = d.substr(i, L); if (eanOk(c) && find(c)) return c; }
            if (d.length >= 4 && find(d)) return d;
        }
        return null;
    }
    // القبول: معروف ← فوراً (أرقام الـ OCR لازم رقم التحقق صح أو قرايتين زي بعض)، مش معروف ← قرايتين زي بعض قبل التنبيه
    function hit(code, src) {
        if (!code || o.busy()) return;
        const h = find(code), now = Date.now();
        if (src === 'bar' && !h) { seen.n = seen.code === code && now - seen.at < 2500 ? seen.n + 1 : 1; seen.code = code; seen.at = now; }
        if (o.trigger) { // ضغطة الزناد: أول قراية مطابقة تتقبل على طول
            if (!burst) return;
            if (h) { burst = 0; auto = false; beep(); return o.onHit(h, code); }
            // باركود مش موجود: لازم يتقري مرتين زي بعض (قراية واحدة غلط في خط مشوه ما تقولش "مش موجود") وفي الوقت ده الأرقام بتتجرب
            if (src === 'bar' && seen.n >= 2) { burst = 0; auto = false; return o.onUnknown(code); }
            return;
        }
        if (src !== 'bar' || h) { seen.n = seen.code === code && now - seen.at < 2500 ? seen.n + 1 : 1; seen.code = code; seen.at = now; }
        if (h && (src === 'bar' || eanOk(code) || seen.n >= 2)) { seen.code = ''; beep(); return o.onHit(h, code); }
        if (!h && src === 'bar' && seen.n === 2) o.onUnknown(code);
    }
    async function loop() {
        if (!on || o.busy() || !stream) return;
        const v = o.video;
        if (o.trigger && burst && Date.now() > burst) { burst = 0; auto ? (auto = false) : o.onMiss?.(); }
        if (o.trigger && !burst) return setTimeout(loop, 120); // مستني الزناد
        if (!busy && v.videoWidth) {
            busy = true;
            try {
                const mode = frameN++ % 2, [b] = await detector.detect(window.ZXing && !('BarcodeDetector' in window) ? grab(v, mode) : mode ? v : grab(v, 0));
                if (b) { lastBarAt = Date.now(); hit(String(b.rawValue).trim(), 'bar'); }
            } catch (e) {}
            busy = false;
        }
        // ثانية من غير ما الخطوط تتقري ← نجرب نقرا الأرقام (في الخلفية ومن غير ما نوقف قارئ الباركود)
        if ((o.trigger ? burst && Date.now() - burstAt > 250 : o.ocr !== false && Date.now() - lastBarAt > 1000) && !ocrBusy && Date.now() - ocrAt > 150) {
            ocrBusy = true; ocrAt = Date.now();
            digits(v).then(c => c && hit(c, 'ocr')).catch(() => {}).finally(() => { ocrBusy = false; });
        }
        setTimeout(loop, o.trigger || o.hd !== false ? 40 : 90);
    }
    const api = {
        get on() { return on; },
        async start() {
            if (!window.isSecureContext) return o.onError('الكاميرا تحتاج رابط https');
            // أندرويد Chrome: القارئ اللي جوه المتصفح (الأسرع). الآيفون وأي متصفح تاني: مكتبة ZXing (بتتحمّل أول مرة بس)
            if (!('BarcodeDetector' in window) && !window.ZXing && !(await load('/vendor/zxing/zxing.min.js'))) return o.onError('تعذّر تشغيل قارئ الباركود، ابحث بالاسم');
            try {
                detector ||= 'BarcodeDetector' in window ? new BarcodeDetector({ formats: (await BarcodeDetector.getSupportedFormats()).filter(f => !['data_matrix', 'aztec', 'pdf417'].includes(f)) }) : zxing();
                stream ||= await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'environment', width: { ideal: o.hd === false ? 1280 : 1920 }, height: { ideal: o.hd === false ? 720 : 1080 }, advanced: [{ focusMode: 'continuous' }] } });
                const t = stream.getVideoTracks()[0], cap = t.getCapabilities?.() || {};
                if (cap.zoom && cap.zoom.max >= 1.5) t.applyConstraints({ advanced: [{ zoom: Math.min(1.6, cap.zoom.max) }] }).catch(() => {}); // تقريب خفيف للباركود الصغير
                o.video.srcObject = stream; await o.video.play();
                on = true; lastBarAt = Date.now(); o.onState(true); loop();
                o.trigger && setTimeout(worker, 800);
                if (o.trigger) { auto = true; burstAt = Date.now(); burst = burstAt + 20000; } // أول مرة الكاميرا تفتح: القراية لوحدها، وبعدها بالزرار // قارئ الأرقام يتجهز من بدري فأول ضغطة تبقى سريعة
            } catch (e) { on = false; o.onError('تعذّر فتح الكاميرا، اسمح للموقع باستخدامها'); }
        },
        // pause: الكاميرا تفضل شغالة والقراية واقفة (نافذة مفتوحة)، غير كده بتتقفل خالص
        stop(pause) {
            if (!pause) { on = false; stream?.getTracks().forEach(t => t.stop()); stream = null; }
            o.onState(false, pause);
        },
        resume() { if (on && stream) { o.onState(true); loop(); } else api.start(); },
        // زناد السكانر: قراية واحدة خلال 2.5 ثانية
        fire() { if (!on) return api.start().then(() => on && api.fire()); seen.code = ''; auto = false; burstAt = Date.now(); burst = burstAt + 2500; },
        get firing() { return !!burst; },
    };
    // الموبايل في الخلفية ← الكاميرا تتقفل، ولما يرجع ترجع
    let wasOn = false;
    document.addEventListener('visibilitychange', () => { if (document.hidden) { wasOn = on; on && api.stop(); } else if (wasOn && !o.busy()) { wasOn = false; api.start(); } });
    return api;
};
