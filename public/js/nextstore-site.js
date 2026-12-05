// الموقع العام: ظهور الأقسام مع السكرول، عدّاد الأرقام، وشريط التقدم فوق
(() => {
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fmt = n => Math.round(n).toLocaleString('en-US');
    const count = el => {
        const to = +el.dataset.count;
        if (still || !to) { el.textContent = fmt(to); return; }
        const t0 = performance.now(), dur = 1600;
        const step = t => { const k = Math.min(1, (t - t0) / dur); el.textContent = fmt(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); };
        requestAnimationFrame(step);
    };
    const io = new IntersectionObserver(es => es.forEach(e => {
        if (!e.isIntersecting) return;
        e.target.classList.add('in');
        e.target.querySelectorAll('[data-count]').forEach(count);
        if (e.target.matches('[data-count]')) count(e.target);
        io.unobserve(e.target);
    }), { threshold: .2 });
    document.querySelectorAll('.rv, .st-dash').forEach(el => io.observe(el));
    const bar = document.querySelector('.st-progress'), h = document.documentElement;
    const prog = () => bar.style.setProperty('--p', h.scrollTop / Math.max(1, h.scrollHeight - h.clientHeight));
    addEventListener('scroll', prog, { passive: true }); prog();
})();
