const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  const r = await p.evaluate(async () => { let t = document.querySelector('meta[name=csrf-token]').content;
    const H = () => ({ 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json', 'X-Idempotency-Key': crypto.randomUUID() });
    await fetch('/api/auth/login', { method: 'POST', headers: H(), body: JSON.stringify({ username: 'admin', password: '1234' }) });
    t = ((await (await fetch('/customers')).text()).match(/csrf-token" content="([^"]+)/) || [])[1] || t;
    const post = async (u, body) => { const x = await fetch(u, { method: 'POST', headers: H(), body: JSON.stringify(body) }); return x.status + ' ' + (await x.text()).slice(0, 140); };
    const items = [[1, 'زيت عباد الشمس 1 لتر', '6221000000011', 92], [2, 'سكر أبيض 1 كيلو', '6221000000028', 40], [3, 'أرز مصري 1 كيلو', '6221000000035', 42]];
    const out = [];
    for (let i = 0; i < 6; i++) {
      const [id, name, bc, pr] = items[i % 3], q = 1 + (i % 4), tot = pr * q;
      out.push(await post('/api/pos/invoices/store', { requestId: crypto.randomUUID(), customerId: 1, customerName: 'أم كريم', fulfillment: 'استلام', priceTier: 'retail', paymentType: 'credit', paymentMethod: 'cash',
        storeSubTotal: tot, storeNetTotal: tot, externalSubTotal: 0, discount: 0, deliveryFee: 0, total: tot, paidAmount: 0, dueAmount: tot,
        items: [{ itemId: id, name, barcode: bc, buyPrice: 0, price: pr, quantity: q, quantityType: 'piece', total: tot, isExternal: false }] }));
    }
    out.push(await post('/api/customers/1/transactions', { type: 'payment', amount: 150 }));
    out.push(await post('/api/customers/1/transactions', { type: 'payment', amount: 100 }));
    for (let i = 0; i < 4; i++) { const [id, name, bc, pr] = items[i % 3];
      out.push(await post('/api/purchases/save', { supplierId: 2, supplier: 'شركة الأمل للتوزيع', paymentType: 'credit', paymentMethod: 'cash', source: 'drawer', paid: 0, invoiceDiscount: 0, invoiceExtra: 0,
        items: [{ product: { id, name, barcode: bc }, quantity: 10 + i * 5, cost: pr - 14, sell: pr }] })); }
    return out; });
  console.log(r.join('\n')); await b.close();
})();
