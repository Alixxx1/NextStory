/* NextStore - طباعة كوبونات الخصم: رسيت 80/58 (كل كوبون قصّة لوحده) أو كروت على شيت A4 (10) / A5 (8).
   b = بيانات الدفعة {name,type,value,maxDiscount,minTotal,expiresAt}، codes = ['77...'] */
window.NSCoupons = (() => {
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const n = v => String(Number(Number(v || 0).toFixed(2)));
    const group = c => String(c).replace(/(\d{4})(?=\d)/g, '$1 ');
    const settings = () => (window.NextStoreReceiptConfig || {}).settings || {};
    const big = b => b.type === 'percent' ? `${n(b.value)}%` : b.type === 'amount' ? `${n(b.value)}<small style="font-size:.45em"> ج.م</small>` : '<span style="font-size:.6em">خصم خاص</span>';
    const terms = b => [`صالح لحد <span dir="ltr">${esc(b.expiresAt)}</span>`, b.minTotal > 0 ? `على فاتورة ${n(b.minTotal)} ج.م أو أكتر` : '',
        b.maxDiscount > 0 && b.type !== 'amount' ? `أقصى خصم ${n(b.maxDiscount)} ج.م` : '', 'يُستخدم مرة واحدة'].filter(Boolean);
    const font = s => `${esc(s.print_font_family || 'Tahoma')},Arial,sans-serif`;
    const SHEETS = { a4: { cols: 2, rows: 5, w: 95, h: 54, q: 34, fs: 13, pw: 210, top: 13 }, a5: { cols: 2, rows: 4, w: 68, h: 48, q: 27, fs: 10.5, pw: 148, top: 9 } };

    // كوبون رسيت: إطار متقطع، اسم المحل، قيمة الخصم كبيرة، QR والكود، والشروط
    function roll(b, code, s, paper) {
        const tiny = paper === '58mm';
        const logo = s.show_logo && s.receipt_logo ? `<img src="${esc(s.receipt_logo)}" alt="" style="display:block;margin:0 auto 2px;width:${tiny ? 22 : 28}mm;max-height:18mm;object-fit:contain">` : '';
        return `<article dir="rtl" style="font-family:${font(s)};color:#000;text-align:center;padding:1mm">
            <div style="border:1.5px dashed #000;border-radius:3mm;padding:2.5mm 2mm">
                ${logo}<div style="font-weight:800;font-size:${tiny ? 13 : 15}px">${esc(s.shop_name || '')}</div>
                <div style="display:inline-block;background:#000;color:#fff;font-weight:800;font-size:12px;padding:1px 12px;border-radius:10px;margin:3px 0">كوبون خصم</div>
                <div style="font:900 ${tiny ? 30 : 38}px Arial,sans-serif;line-height:1.1">${big(b)}</div>
                ${b.name ? `<div style="font-size:11px;font-weight:700">${esc(b.name)}</div>` : ''}
                <div style="margin:2mm 0 1mm">${NextStoreReceipt.qr(code, tiny ? 26 : 32)}</div>
                <div style="font:700 ${tiny ? 12 : 14}px Arial,sans-serif;letter-spacing:1px;direction:ltr">${group(code)}</div>
                <div style="border-top:1px solid #000;margin-top:2mm;padding-top:1.5mm;font-size:${tiny ? 10 : 11}px;line-height:1.5">${terms(b).join(' · ')}</div>
            </div></article>`;
    }

    // كارت للشيت: النص يمين و QR شمال، وشريط كحلي على الجنب
    function card(b, code, s, p) {
        return `<div style="width:${p.w}mm;height:${p.h}mm;box-sizing:border-box;border:1px dashed #64748b;border-inline-start:3mm solid #17283d;border-radius:2.5mm;padding:3mm;display:flex;gap:3mm;overflow:hidden;font-family:${font(s)};font-size:${p.fs}px;color:#000;direction:rtl">
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;justify-content:space-between;text-align:right">
                <div><div style="font-weight:800;font-size:1.05em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(s.shop_name || '')}</div>
                    <div style="font-size:.8em;font-weight:700;color:#334155">كوبون خصم${b.name ? ` · ${esc(b.name)}` : ''}</div></div>
                <div style="font:900 2.6em Arial,sans-serif;line-height:1;color:#17283d">${big(b)}</div>
                <div style="font-size:.72em;line-height:1.45">${terms(b).join('<br>')}</div>
            </div>
            <div style="flex:none;width:${p.q}mm;display:flex;flex-direction:column;justify-content:center;align-items:center;gap:1mm">
                ${NextStoreReceipt.qr(code, p.q)}<div style="font:700 .72em Arial,sans-serif;direction:ltr;white-space:nowrap">${group(code)}</div>
            </div></div>`;
    }

    function sheet(b, codes, s, paper) {
        const p = SHEETS[paper], per = p.cols * p.rows;
        return Array.from({ length: Math.ceil(codes.length / per) }, (_, i) => `<div style="width:${p.pw}mm;padding-top:${p.top}mm;display:grid;grid-template-columns:repeat(${p.cols},${p.w}mm);grid-auto-rows:${p.h}mm;justify-content:center;${i ? 'page-break-before:always' : ''}">
            ${codes.slice(i * per, (i + 1) * per).map(c => card(b, c, s, p)).join('')}</div>`).join('');
    }

    function html(b, codes, paper) {
        const s = settings();
        return SHEETS[paper] ? sheet(b, codes, s, paper) : codes.map((c, i) => `<div style="${i ? 'page-break-before:always' : ''}">${roll(b, c, s, paper)}</div>`).join('');
    }

    // الرول: في البرنامج كل كوبون طباعة لوحدها (القص بعد كل واحد)، وفي المتصفح كله مرة واحدة
    async function print(b, codes, paper, printer) {
        const s = settings();
        if (SHEETS[paper]) return window.NextStorePrinter.silentPrint({ html: html(b, codes, paper), paper, printerName: printer || '', margins: {}, fontFamily: s.print_font_family });
        const base = { paper, fontFamily: s.print_font_family, fontSize: s.print_font_size, printerName: printer || s.printer_primary, backupPrinterName: s.printer_backup,
            useBackupOnFailure: s.printer_backup_auto, pageWidth: s.page_width_px, margins: { left: s.margin_left, right: s.margin_right, top: s.margin_top, bottom: s.margin_bottom }, settings: s };
        if (!window.electronAPI) return window.NextStorePrinter.silentPrint({ ...base, html: html(b, codes, paper) });
        for (const c of codes) await window.NextStorePrinter.silentPrint({ ...base, html: roll(b, c, s, paper) });
    }

    return { html, print, group, roll, card };
})();
