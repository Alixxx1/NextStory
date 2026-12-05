/* تحديث لحظي من غير ريفرش: NSLive.watch('orders,suspended', reload) — كل 3 ثواني سؤال صغير "اتغير حاجة؟"،
   وreload بتتنادي بس لما حاجة تتغير فعلاً (من الجهاز ده أو أي جهاز تاني)، ومش وانت فاتح نافذة أو الصفحة مستخبية */
window.NSLive = {
    watch(tables, reload, every = 3000) {
        let last = null, busy = false;
        const tick = async () => {
            if (busy || document.hidden || document.querySelector('.modal.show, .swal2-container')) return;
            busy = true;
            try {
                const r = await fetch('/api/pos/live?t=' + encodeURIComponent(tables), { headers: { Accept: 'application/json' } });
                const s = r.ok ? JSON.stringify(await r.json()) : null;
                if (s && last !== null && s !== last) await reload();
                if (s) last = s;
            } catch (e) {}
            busy = false;
        };
        tick();
        setInterval(tick, every);
        document.addEventListener('visibilitychange', tick);
    },
};
