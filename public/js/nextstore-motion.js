/* NSMotion: أرقام الكروت (.rp-kpi b أو [data-ns-count]) بتعدّ من قيمتها اللي فاتت للجديدة في 450ms (requestAnimationFrame بس).
   بيشتغل لوحده بـ MutationObserver، ومقفول لو الجهاز طالب حركة أقل. للتقارير بس، مش للبيع. */
(() => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const SEL = '.rp-kpi b, [data-ns-count]', last = new Map(), done = new WeakMap(), NUM = /-?[\d,]*\.?\d+/;
    const keyOf = el => el.dataset.nsCount || el.closest('.rp-kpi')?.querySelector('span')?.textContent || '';
    const run = el => {
        const txt = el.textContent, m = txt.match(NUM);
        if (!m || done.get(el) === txt) return;
        const to = parseFloat(m[0].replace(/,/g, '')), key = keyOf(el), from = last.has(key) ? last.get(key) : 0;
        last.set(key, to); done.set(el, txt);
        if (from === to || !isFinite(to)) return;
        const dec = (m[0].split('.')[1] || '').length, fmt = v => txt.replace(NUM, v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }));
        const t0 = performance.now(), step = now => {
            const k = Math.min(1, (now - t0) / 450), e = 1 - (1 - k) ** 3;
            el.textContent = k < 1 ? fmt(from + (to - from) * e) : txt; done.set(el, el.textContent);
            if (k < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && (n.matches(SEL) ? run(n) : n.querySelectorAll(SEL).forEach(run)))))
        .observe(document.documentElement, { childList: true, subtree: true });
    addEventListener('DOMContentLoaded', () => document.querySelectorAll(SEL).forEach(run));
})();
