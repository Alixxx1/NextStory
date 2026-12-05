const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  const r = await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    const h = { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' };
    await fetch('/api/auth/login', { method: 'POST', headers: h, body: JSON.stringify({ username: 'admin', password: '1234' }) });
    const out = [];
    const ppl = [['محمود سعيد', '01012345671', 'كاشير', 6000], ['أحمد فتحي', '01112345672', 'عامل مخزن', 5000], ['سارة علي', '01212345673', 'كاشير', 6500], ['كريم عادل', '01512345674', 'طيار', 4500], ['منى حسن', '01012345675', 'محاسب', 8000]];
    const page = await (await fetch('/employees/create')).text(); const t2 = (page.match(/csrf-token" content="([^"]+)/) || [])[1] || t;
    for (const [i, x] of ppl.entries()) { const res = await fetch('/api/employees/save', { method: 'POST', headers: { ...h, 'X-CSRF-TOKEN': t2 }, body: JSON.stringify({ code: 'EMP-00' + (i + 1), name: x[0], phone: x[1], jobTitle: x[2], baseSalary: x[3], workHours: 8, shift: 'الوردية الصباحية', hireDate: '2026-10-01' }) }); out.push(res.status + ' ' + (await res.text()).slice(0, 120)); }
    return out; });
  console.log(r.join('\n')); await b.close();
})();
