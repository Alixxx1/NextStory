// الشريط اللي تحت (اختصارات + حفظ) كتلة واحدة: القايمة بتسيب مكانه بارتفاعه الحقيقي، وبيختفي والكيبورد مفتوح بس (مش لمجرد إن المؤشر في خانة)
(() => {
    const dock = document.getElementById('dock'), root = document.documentElement, vv = window.visualViewport;
    new ResizeObserver(() => dock.offsetHeight && root.style.setProperty('--dock', dock.offsetHeight + 'px')).observe(dock);
    let H = 0, W = 0;
    const check = () => {
        const h = vv ? vv.height * vv.scale : innerHeight;
        if (innerWidth !== W) { W = innerWidth; H = 0; }
        H = Math.max(H, h);
        const a = document.activeElement;
        document.body.classList.toggle('typing', !!a && a.matches('input:not([type=checkbox]):not([type=radio]), textarea') && h < H * .8);
    };
    (vv || window).addEventListener('resize', check);
    ['focusin', 'focusout'].forEach(ev => document.addEventListener(ev, () => setTimeout(check, 60)));
    check();
})();
