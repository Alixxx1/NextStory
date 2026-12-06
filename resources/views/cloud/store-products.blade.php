<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>المنتجات | NextStore</title><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<style>.pd { max-width: 1180px; margin: 0 auto; padding: 12px 12px 60px; }</style></head>
<body class="lc cl">
<header class="lc-top sp-top">
    <a class="sp-back" href="/cloud/store" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <b style="flex:1;text-align:center;font-size:17px">المنتجات</b>
    <select id="shop" class="sl-store"></select>
</header>
<main class="pd" id="main"></main>
<div class="cl-toast" id="toast"></div>
<script src="/js/nextstore-photo.js?v={{ filemtime(public_path('js/nextstore-photo.js')) }}"></script>
<script src="/js/nextstore-products.js?v={{ filemtime(public_path('js/nextstore-products.js')) }}"></script>
<script>
const SHOPS = @json($shops), tok = document.querySelector('meta[name=csrf-token]').content, $ = id => document.getElementById(id);
let shop = +(localStorage.getItem('ns.pick.shop') || 0), toastT;
if (!SHOPS.some(s => +s.id === shop)) shop = (SHOPS[0] || {}).id;
$('shop').innerHTML = SHOPS.map(s => `<option value="${s.id}">${String(s.name).replace(/</g, '&lt;')}</option>`).join(''); $('shop').value = shop; $('shop').style.display = SHOPS.length > 1 ? '' : 'none';
function toast(m, err) { const t = $('toast'); t.textContent = m; t.className = 'cl-toast' + (err ? ' err' : ''); t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => t.style.display = 'none', 2600); }
async function call(url, opt) {
    let r; try { r = await fetch(url, opt); } catch (e) { throw new Error('مفيش إنترنت'); }
    if (r.status === 401) location.href = '/cloud';
    const d = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(d.errors ? Object.values(d.errors)[0][0] : d.message || 'حصل خطأ، جرّب تاني');
    return d;
}
const mountIt = () => NSProducts.mount($('main'), { toast,
    get: p => call('/cloud/api/store/products?' + new URLSearchParams({ shop, ...p }), { headers: { Accept: 'application/json' } }),
    post: (op, b) => { const form = b instanceof FormData; if (form) b.append('shop', shop);
        return call(`/cloud/api/store/products/${op}`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tok, ...(form ? {} : { 'Content-Type': 'application/json' }) }, body: form ? b : JSON.stringify({ shop, ...b }) }); } });
$('shop').onchange = () => { shop = +$('shop').value; localStorage.setItem('ns.pick.shop', shop); mountIt(); };
mountIt();
</script>
</body></html>
