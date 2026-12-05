/* نافذة صنف واحدة لكل الشاشات: بتفتح نموذج المخزن نفسه (/inventory/items?embed=1) فوق الشاشة الحالية.
   NSItemForm.open({ barcode }) صنف جديد | NSItemForm.open({ id }) تعديل ← Promise بالصنف المحفوظ (شكل المخزن) أو null لو اتقفلت من غير حفظ */
window.NSItemForm = {
    open(o = {}) {
        return new Promise(resolve => {
            const q = new URLSearchParams({ embed: 1 });
            o.id ? q.set('edit', o.id) : q.set('new', o.barcode || '');
            const box = document.createElement('div');
            box.style.cssText = 'position:fixed;inset:0;z-index:6000;background:rgba(15,23,42,.5)';
            box.innerHTML = `<iframe src="/inventory/items?${q}" style="width:100%;height:100%;border:0;background:transparent" allowtransparency="true"></iframe>`;
            const done = item => { window.removeEventListener('message', on); box.remove(); resolve(item || null); };
            const on = e => { if (e.source === box.firstChild.contentWindow && e.data && e.data.nsItemForm) done(e.data.item); };
            window.addEventListener('message', on);
            document.body.appendChild(box);
            box.firstChild.focus();
        });
    },
};
