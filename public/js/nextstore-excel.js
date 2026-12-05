/* تصدير Excel حقيقي (.xlsx) من غير نت: NSExcel.save('عملاء', ['الكود', 'الاسم'], [[...], ...])
   مكتبة SheetJS المحلية بتتحمّل أول مرة بس، والشيت يمين لشمال */
window.NSExcel = {
    lib() {
        return window.XLSX ? Promise.resolve(window.XLSX) : new Promise((ok, no) => {
            const s = document.createElement('script'); s.src = '/vendor/xlsx/xlsx.full.min.js';
            s.onload = () => ok(window.XLSX); s.onerror = () => no(new Error('تعذر تحميل مكتبة Excel')); document.head.appendChild(s);
        });
    },
    async save(name, head, rows) {
        const X = await this.lib();
        const ws = X.utils.aoa_to_sheet([head, ...rows]);
        ws['!cols'] = head.map((h, i) => ({ wch: Math.min(45, Math.max(String(h).length, ...rows.map(r => String(r[i] ?? '').length)) + 2) }));
        const wb = X.utils.book_new(); wb.Workbook = { Views: [{ RTL: true }] };
        X.utils.book_append_sheet(wb, ws, String(name).slice(0, 30));
        X.writeFile(wb, `${name}-${new Date().toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' })}.xlsx`);
    },
};
