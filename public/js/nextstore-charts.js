/* NSChart: رسم بياني SVG خفيف من غير مكتبات (أعمدة أو خط بمساحة) + خط حد اختياري + تلميح عند المرور.
   NSChart(el, {t:[ms...], v:[...], type:'bar'|'line', max, unit, limit, day:true, fmt, extra, fit}) — القيم السالبة بتنزل تحت الصفر */
(() => {
    const NS = 'http://www.w3.org/2000/svg', C = { line: '#119744', bar: '#1e3a5f', grid: '#e2e8f0', ink: '#64748b', limit: '#b91c1c' };
    const el = (n, a, p) => { const e = document.createElementNS(NS, n); for (const k in a) e.setAttribute(k, a[k]); p && p.appendChild(e); return e; };
    const pad = n => String(n).padStart(2, '0');
    const fmtT = (ms, day) => { const d = new Date(ms); return day ? pad(d.getHours()) + ':' + pad(d.getMinutes()) : pad(d.getDate()) + '/' + pad(d.getMonth() + 1); };
    const fmtV = (v, u) => v == null ? '—' : (Math.abs(v) >= 1000 ? Math.round(v).toLocaleString('en') : +v.toFixed(v < 10 ? 2 : 1)) + (u || '');
    const nice = m => { const p = 10 ** Math.floor(Math.log10(m || 1)), f = m / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * p; };

    window.NSChart = (box, o) => {
        const draw = () => {
            box.innerHTML = '';
            const W = Math.max(260, box.clientWidth), H = o.h || 190, L = 44, R = 10, T = 12, B = 24, w = W - L - R, h = H - T - B, n = o.v.length;
            const vals = o.v.filter(v => v != null), mn = Math.min(...vals), mx = Math.max(...vals), gap = (mx - mn) * .15 || Math.abs(mx) * .05 || 1;
            // fit: المحور على مدى البيانات بس (تغيرات صغيرة على أرقام كبيرة تبان)
            const fit = o.fit && vals.length, max = fit ? mx + gap : o.max || nice(Math.max(...vals, o.limit || 0, 1) * 1.1), lo = fit ? mn - gap : Math.min(0, ...vals) < 0 ? -nice(-mn * 1.1) : 0;
            const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, width: W, height: H, role: 'img' }, box);
            const y = v => T + h - ((v - lo) / (max - lo)) * h, x = i => L + (o.type === 'bar' ? (i + 0.5) * w / n : (n < 2 ? w / 2 : i * w / (n - 1)));
            for (let k = 0; k <= 4; k++) { const v = lo + (max - lo) * k / 4; el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), stroke: C.grid }, svg); el('text', { x: L - 6, y: y(v) + 4, 'text-anchor': 'end', fill: C.ink, 'font-size': 11 }, svg).textContent = fmtV(v, o.unit); }
            const step = Math.max(1, Math.ceil(n / Math.floor(w / 70)));
            o.t.forEach((t, i) => i % step === 0 && (el('text', { x: x(i), y: H - 6, 'text-anchor': 'middle', fill: C.ink, 'font-size': 11 }, svg).textContent = fmtT(t, o.day)));
            if (!vals.length) { el('text', { x: L + w / 2, y: T + h / 2, 'text-anchor': 'middle', fill: C.ink, 'font-size': 13, 'font-weight': 700 }, svg).textContent = 'لسه مفيش بيانات'; return; }
            if (o.type === 'bar') {
                const bw = Math.min(o.barMax || 1e9, Math.max(2, w / n - 2));
                o.v.forEach((v, i) => v && el('rect', { x: x(i) - bw / 2, y: Math.min(y(v), y(0)), width: bw, height: Math.abs(y(0) - y(v)), rx: Math.min(4, bw / 2), fill: C.bar }, svg));
            } else {
                let d = '', seg = [];
                const base = y(Math.max(lo, Math.min(0, max))), flush = () => { if (seg.length) { el('path', { d: `M${seg[0][0]},${base}L${seg.map(p => p.join(',')).join('L')}L${seg[seg.length - 1][0]},${base}Z`, fill: C.line, opacity: .1 }, svg); d += 'M' + seg.map(p => p.join(',')).join('L'); seg = []; } };
                o.v.forEach((v, i) => v == null ? flush() : seg.push([x(i).toFixed(1), y(v).toFixed(1)])); flush();
                el('path', { d, fill: 'none', stroke: C.line, 'stroke-width': 2, 'stroke-linejoin': 'round' }, svg);
            }
            if (o.limit) { el('line', { x1: L, x2: W - R, y1: y(o.limit), y2: y(o.limit), stroke: C.limit, 'stroke-dasharray': '5 4' }, svg); el('text', { x: W - R, y: y(o.limit) - 4, 'text-anchor': 'end', fill: C.limit, 'font-size': 11, 'font-weight': 700 }, svg).textContent = 'الحد ' + o.limit + (o.unit || ''); }
            // التلميح: أقرب نقطة للماوس
            const cross = el('line', { y1: T, y2: T + h, stroke: '#94a3b8', visibility: 'hidden' }, svg), dot = el('circle', { r: 4, fill: C.line, stroke: '#fff', 'stroke-width': 2, visibility: 'hidden' }, svg);
            const tip = document.createElement('div'); tip.className = 'ch-tip'; tip.hidden = true; box.appendChild(tip);
            const hit = el('rect', { x: L, y: T, width: w, height: h, fill: 'transparent' }, svg);
            hit.addEventListener('mousemove', e => {
                const r = svg.getBoundingClientRect(), px = (e.clientX - r.left) * W / r.width;
                const i = Math.max(0, Math.min(n - 1, Math.round(o.type === 'bar' ? (px - L) / (w / n) - 0.5 : (px - L) / (w / Math.max(1, n - 1)))));
                const v = o.v[i];
                cross.setAttribute('x1', x(i)); cross.setAttribute('x2', x(i)); cross.setAttribute('visibility', 'visible');
                if (v != null && o.type !== 'bar') { dot.setAttribute('cx', x(i)); dot.setAttribute('cy', y(v)); dot.setAttribute('visibility', 'visible'); }
                tip.innerHTML = `<small>${fmtT(o.t[i], o.day)}${o.day ? '' : ' ' + new Date(o.t[i]).getFullYear()}</small><b>${(o.fmt || fmtV)(v, o.unit)}</b>${o.extra ? o.extra(i) : ''}`;
                tip.hidden = false; tip.style.left = Math.min(r.width - tip.offsetWidth, Math.max(0, x(i) * r.width / W - tip.offsetWidth / 2)) + 'px';
            });
            hit.addEventListener('mouseleave', () => { tip.hidden = true; cross.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); });
        };
        draw(); box._nsDraw = draw; // إعادة الرسم لنفس المكان ما بتزوّدش مستمع resize
        if (!box._nsResize) { let to; box._nsResize = () => { clearTimeout(to); to = setTimeout(() => box._nsDraw(), 150); }; addEventListener('resize', box._nsResize); }
    };
})();
