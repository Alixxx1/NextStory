/* طابعة الموبايل (طابعة جيب بلوتوث BLE بأوامر ESC/POS) من المتصفح على أندرويد (كروم) — والآيفون: طباعة المتصفح/PDF.
   الفاتورة بتترسم صورة (canvas) فالعربي بيطلع سليم على أي طابعة، وبتتبعت سطور نقط (GS v 0) على دفعات صغيرة.
   NSBT.connect() ← اختيار الطابعة مرة واحدة (بتتفتكر) · NSBT.print(receipt) ← طباعة · NSBT.paper('58'|'80') */
(() => {
    const SERVICES = ['000018f0-0000-1000-8000-00805f9b34fb', '0000ff00-0000-1000-8000-00805f9b34fb', '0000ffe0-0000-1000-8000-00805f9b34fb',
        'e7810a71-73ae-499d-8c15-faa9aef0c3f2', '49535343-fe7d-4ae5-8fa9-9fafd205e455', '0000fee7-0000-1000-8000-00805f9b34fb', '0000ae30-0000-1000-8000-00805f9b34fb'];
    const LS = k => { try { return localStorage.getItem('ns.bt.' + k); } catch (e) { return null; } };
    const SS = (k, v) => { try { v == null ? localStorage.removeItem('ns.bt.' + k) : localStorage.setItem('ns.bt.' + k, v); } catch (e) {} };
    let dev = null, ch = null;
    const sleep = ms => new Promise(r => setTimeout(r, ms));

    async function writable(server) {
        for (const svc of await server.getPrimaryServices()) {
            for (const c of await svc.getCharacteristics()) if (c.properties.writeWithoutResponse || c.properties.write) return c;
        }
        throw new Error('الطابعة دي مش بتستقبل طباعة بلوتوث (مش ESC/POS BLE)');
    }
    async function open(d) {
        dev = d; const server = await d.gatt.connect(); ch = await writable(server);
        d.addEventListener('gattserverdisconnected', () => { ch = null; });
        SS('name', d.name || 'طابعة بلوتوث'); SS('id', d.id); return d.name || 'طابعة بلوتوث';
    }
    async function ensure() {
        if (ch && dev && dev.gatt.connected) return;
        if (dev) { try { return void await open(dev); } catch (e) {} }
        if (navigator.bluetooth.getDevices) { // الطابعة اللي اتربطت قبل كده: من غير ما نسأل تاني
            const d = (await navigator.bluetooth.getDevices()).find(x => x.id === LS('id'));
            if (d) { try { return void await open(d); } catch (e) {} }
        }
        await open(await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: SERVICES }));
    }
    async function send(bytes) {
        const n = 180; // حجم الدفعة المناسب لأغلب طابعات BLE
        for (let i = 0; i < bytes.length; i += n) {
            const part = bytes.slice(i, i + n);
            ch.properties.writeWithoutResponse ? await ch.writeValueWithoutResponse(part) : await ch.writeValue(part);
            await sleep(ch.properties.writeWithoutResponse ? 12 : 2);
        }
    }

    // ===== رسم الفاتورة صورة بعرض الورق (58مم = 384 نقطة، 80مم = 576) =====
    function render(r) {
        const W = NSBT.paper() === '80' ? 576 : 384, pad = 6, fs = W > 400 ? 24 : 20, lh = Math.round(fs * 1.45);
        const c = document.createElement('canvas'), g = c.getContext('2d');
        const font = (w, s = fs) => `${w} ${s}px Cairo, Tahoma, Arial, sans-serif`;
        const wrap = (t, max, f) => { g.font = f; const out = []; let line = ''; for (const w of String(t ?? '').split(/\s+/)) { const tl = line ? line + ' ' + w : w; if (g.measureText(tl).width > max && line) { out.push(line); line = w; } else line = tl; } out.push(line); return out; };
        const ops = []; let y = pad;
        const text = (t, { a = 'center', f = font('700'), x } = {}) => { for (const l of wrap(t, W - pad * 2, f)) { ops.push(['t', l, a, f, x, y]); y += lh; } };
        const row = (rt, lt, f = font('700')) => { ops.push(['r', rt, lt, f, y]); y += lh; };
        const hr = () => { ops.push(['h', y + 4]); y += 10; };
        text(r.shop || '', { f: font('900', fs + 6) });
        if (r.title) text(r.title, { f: font('800') });
        hr();
        if (r.no) row('رقم الفاتورة', String(r.no));
        row('التاريخ', r.date || new Date().toLocaleString('en-GB', { hour12: true }).replace(',', ''));
        if (r.customer) row('العميل', r.customer);
        hr();
        for (const l of r.lines || []) { text(l.n, { a: 'right', f: font('800') }); row(`${l.q} × ${l.p}`, String(l.t), font('600', fs - 2)); }
        hr();
        if (r.discount) row('خصم', String(r.discount));
        if (r.fee) row('توصيل', String(r.fee));
        row('الإجمالي', String(r.total), font('900', fs + 4));
        if (r.due) { row('المدفوع', String(r.paid || 0)); row('آجل على الحساب', String(r.due), font('900')); }
        if (r.footer) { hr(); text(r.footer, { f: font('600', fs - 2) }); }
        y += lh * 2; // ورق فاضي قبل القص
        c.width = W; c.height = Math.ceil(y);
        g.fillStyle = '#fff'; g.fillRect(0, 0, W, c.height); g.fillStyle = '#000'; g.direction = 'rtl'; g.textBaseline = 'top';
        for (const o of ops) {
            if (o[0] === 'h') { g.fillRect(pad, o[1], W - pad * 2, 2); continue; }
            if (o[0] === 't') { g.font = o[3]; g.textAlign = o[2] === 'right' ? 'right' : 'center'; g.fillText(o[1], o[2] === 'right' ? W - pad : W / 2, o[5]); continue; }
            g.font = o[3]; g.textAlign = 'right'; g.fillText(o[1], W - pad, o[4]); g.textAlign = 'left'; g.direction = 'ltr'; g.fillText(o[2], pad, o[4]); g.direction = 'rtl';
        }
        return c;
    }
    // صورة ← أوامر ESC/POS (أبيض وأسود، دفعات 128 سطر عشان الطابعات الصغيرة ما تتخنقش)
    function raster(c) {
        const W = c.width, H = c.height, bw = W / 8, px = c.getContext('2d').getImageData(0, 0, W, H).data, out = [0x1b, 0x40];
        for (let y0 = 0; y0 < H; y0 += 128) {
            const h = Math.min(128, H - y0);
            out.push(0x1d, 0x76, 0x30, 0, bw & 255, bw >> 8, h & 255, h >> 8);
            for (let y = y0; y < y0 + h; y++) for (let b = 0; b < bw; b++) {
                let v = 0;
                for (let k = 0; k < 8; k++) { const i = (y * W + b * 8 + k) * 4; if (px[i] * .3 + px[i + 1] * .59 + px[i + 2] * .11 < 150) v |= 0x80 >> k; }
                out.push(v);
            }
        }
        out.push(0x1b, 0x64, 3, 0x1d, 0x56, 1); // تغذية + قص (لو الطابعة فيها قطاعة)
        return new Uint8Array(out);
    }
    // الآيفون/المتصفح من غير بلوتوث: الفاتورة صورة في نافذة طباعة (طابعة واي فاي أو حفظ PDF)
    function browserPrint(c) {
        const w = window.open('', '_blank');
        if (!w) throw new Error('المتصفح منع نافذة الطباعة، اسمح بالنوافذ المنبثقة');
        w.document.write(`<!doctype html><title>فاتورة</title><style>@page{margin:0}body{margin:0;display:flex;justify-content:center}img{width:${NSBT.paper() === '80' ? 72 : 48}mm}</style><img src="${c.toDataURL()}" onload="setTimeout(()=>print(),200)">`);
        w.document.close();
    }

    window.NSBT = {
        supported: !!navigator.bluetooth,
        name: () => LS('name'),
        paper: v => (v ? (SS('paper', v), v) : LS('paper') || '58'),
        linked: () => !!LS('name'),
        forget() { SS('name', null); SS('id', null); try { dev && dev.gatt.disconnect(); } catch (e) {} dev = ch = null; },
        // الآيفون (من غير بلوتوث في المتصفح): الربط معناه طباعة المتصفح/PDF
        async connect() { if (!navigator.bluetooth) { SS('name', 'طباعة المتصفح / PDF'); return LS('name'); } dev = ch = null; await open(await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: SERVICES })); return LS('name'); },
        render, bytes: c => raster(c),
        async print(r) {
            const c = render(r);
            if (!navigator.bluetooth) return browserPrint(c);
            await ensure(); await send(raster(c));
        },
    };
})();
