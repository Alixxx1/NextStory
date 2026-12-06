/* NSProducts: صفحة "المنتجات" (موقع التاجر على التليفون + صفحة الموقع في الكاشير): كل الأصناف بفلاتر
   الكل/على الموقع/مش على الموقع/بصورة + بحث وقسم، والضغط على الصنف ← "ربط" (صورة بالكاميرا أو ملف ثم نشر) أو تغيير الصورة أو شيله.
   NSProducts.mount(el, {get: params => json, post: (op, body|FormData) => json, toast, img: url => url}) — op: link | update */
(function () {
    const css = `.nsp{font-family:'IBM Plex Sans Arabic',sans-serif;font-weight:400}.nsp .tb{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}
.nsp .ch{display:flex;gap:6px;flex-wrap:wrap}.nsp .ch button{height:34px;border:1px solid #cbd5e1;background:#fff;border-radius:4px;padding:0 12px;font:inherit;font-weight:500;color:#334155;transition:background .15s,color .15s}
.nsp .ch button b{font-weight:500;font-variant-numeric:tabular-nums;color:#64748b;margin-inline-start:6px}.nsp .ch button.on{background:#17283d;border-color:#17283d;color:#fff}.nsp .ch button.on b{color:#cbd5e1}
.nsp .tb input,.nsp .tb select{height:36px;border:1px solid #cbd5e1;border-radius:4px;padding:0 10px;font:inherit;font-size:16px;background:#fff;min-width:0}.nsp .tb input{flex:1 1 200px}.nsp .tb select{flex:0 1 190px}
.nsp .gr{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}
.nsp .cd{background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:8px;text-align:start;font:inherit;cursor:pointer;display:flex;flex-direction:column;gap:4px;animation:nspIn .28s ease both;animation-delay:calc(var(--i,0)*18ms);transition:border-color .15s,transform .15s}
.nsp .cd:hover{border-color:#119744;transform:translateY(-1px)}.nsp .cd .im{aspect-ratio:1;border-radius:4px;background:#f8fafc;display:grid;place-items:center;overflow:hidden;color:#94a3b8;font-size:12px}
.nsp .cd img{width:100%;height:100%;object-fit:contain;animation:nspFade .3s ease}.nsp .cd .nm{font-weight:500;font-size:14px;line-height:1.35;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;min-height:2.7em}
.nsp .cd .pr{font-variant-numeric:tabular-nums;color:#475569;font-size:13px}.nsp .cd .st{font-size:12px;font-weight:500;color:#94a3b8}.nsp .cd .st.on{color:#119744}.nsp .cd.flash{animation:nspPop .5s ease}
.nsp .more{display:block;margin:14px auto;height:38px;border:1px solid #cbd5e1;background:#fff;border-radius:4px;padding:0 18px;font:inherit;font-weight:500}.nsp .empty{text-align:center;color:#64748b;padding:40px}
.nsp-sh{position:fixed;inset:0;z-index:4000;background:rgba(15,23,42,.45);display:flex;align-items:center;justify-content:center;padding:14px;animation:nspFade .18s ease}
.nsp-sh .bx{background:#fff;border-radius:6px;width:min(440px,100%);max-height:94vh;overflow:auto;padding:14px;display:grid;gap:10px;animation:nspUp .22s ease;font-family:'IBM Plex Sans Arabic',sans-serif}
.nsp-sh .big{aspect-ratio:1;background:#f8fafc;border-radius:6px;display:grid;place-items:center;color:#94a3b8;overflow:hidden}.nsp-sh .big img{width:100%;height:100%;object-fit:contain}
.nsp-sh h3{margin:0;font-size:17px;font-weight:600}.nsp-sh .mt{color:#64748b;font-size:13px;font-variant-numeric:tabular-nums}.nsp-sh .ac{display:flex;flex-wrap:wrap;gap:8px}
.nsp-sh button{height:42px;border-radius:4px;border:1px solid #cbd5e1;background:#fff;font:inherit;font-weight:500;padding:0 14px;flex:1 1 auto}.nsp-sh button.g{background:#119744;border-color:#119744;color:#fff}.nsp-sh button.r{color:#b91c1c;border-color:#fecaca}
.nsp-sh button:disabled{opacity:.6}.nsp-sh .note{font-size:13px;color:#64748b}
@media(max-width:640px){.nsp .gr{grid-template-columns:repeat(2,minmax(0,1fr))}.nsp-sh{align-items:flex-end;padding:0}.nsp-sh .bx{width:100%;border-radius:10px 10px 0 0}}
@keyframes nspIn{from{opacity:0;transform:translateY(6px)}}@keyframes nspFade{from{opacity:0}}@keyframes nspUp{from{transform:translateY(24px);opacity:.4}}@keyframes nspPop{40%{border-color:#119744;transform:scale(1.03)}}
@media(prefers-reduced-motion:reduce){.nsp .cd,.nsp .cd img,.nsp-sh,.nsp-sh .bx{animation:none}}`;
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => (+v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
    const F = [['', 'الكل', 'all'], ['on', 'على الموقع', 'on'], ['off', 'مش على الموقع', 'off'], ['img', 'بصورة', 'img']];

    function mount(root, o) {
        if (!document.getElementById('nsp-css')) { const s = document.createElement('style'); s.id = 'nsp-css'; s.textContent = css; document.head.appendChild(s); }
        const st = { f: '', q: '', cat: '', page: 1, rows: [], total: 0 }, toast = o.toast || alert, pic = u => esc(o.img ? o.img(u) : u);
        root.innerHTML = `<div class="nsp"><div class="tb"><div class="ch"></div><input type="search" placeholder="بحث بالاسم أو الباركود"><select><option value="">كل الأقسام</option></select></div><div class="gr"></div><button class="more" hidden>اعرض أكتر</button></div>`;
        const $ = s => root.querySelector(s), ch = $('.ch'), gr = $('.gr'), more = $('.more');
        let seq = 0, qT = 0;
        async function load(reset) {
            if (reset) { st.page = 1; st.rows = []; }
            const my = ++seq, d = await o.get({ f: st.f, q: st.q, cat: st.cat, page: st.page }).catch(x => { toast(x.message, 1); return null; });
            if (!d || my !== seq) return;
            const from = st.rows.length; st.rows = st.rows.concat(d.rows); st.total = d.total;
            ch.innerHTML = F.map(([k, t, s]) => `<button data-f="${k}" class="${k === st.f ? 'on' : ''}">${t}<b>${(d.stats || {})[s] ?? ''}</b></button>`).join('');
            const sel = $('select'); if (sel.options.length < 2) sel.innerHTML += d.cats.map(c => `<option value="${esc(c.name ?? '-')}">${esc(c.name || 'من غير قسم')} (${c.n})</option>`).join('');
            if (reset) gr.innerHTML = '';
            gr.insertAdjacentHTML('beforeend', d.rows.map((r, i) => card(r, from + i, i)).join(''));
            if (!st.rows.length) gr.innerHTML = '<div class="empty">مفيش أصناف هنا</div>';
            more.hidden = st.rows.length >= st.total;
        }
        const card = (r, i, k) => `<button class="cd" data-i="${i}" style="--i:${Math.min(k, 20)}"><span class="im">${r.image ? `<img src="${pic(r.image)}" alt="" loading="lazy">` : 'من غير صورة'}</span>
            <span class="nm">${esc(r.name)}</span><span class="pr">${money(r.price)} ج / ${esc(r.unit)}</span><span class="st ${r.on ? 'on' : ''}">${r.on ? 'على الموقع' : 'مش على الموقع'}</span></button>`;
        const redraw = i => { const old = gr.querySelector(`[data-i="${i}"]`); if (!old) return; old.outerHTML = card(st.rows[i], i, 0); gr.querySelector(`[data-i="${i}"]`).classList.add('flash'); };

        function sheet(i) {
            const r = st.rows[i], w = document.createElement('div'); w.className = 'nsp-sh';
            const draw = (note = '') => w.innerHTML = `<div class="bx"><div class="big">${r.image ? `<img src="${pic(r.image)}" alt="">` : 'من غير صورة'}</div>
                <h3>${esc(r.name)}</h3><div class="mt">${money(r.price)} ج / ${esc(r.unit)} · ${esc(r.cat || 'من غير قسم')}${r.barcode ? ' · ' + esc(r.barcode) : ''}</div>
                <div class="note">${note || (r.on ? 'الصنف ظاهر على الموقع.' : r.image ? 'ليه صورة ومش ظاهر على الموقع.' : 'صوّره عشان يظهر على الموقع.')}</div>
                <div class="ac">${r.on ? '<button data-a="photo">تغيير الصورة</button><button class="r" data-a="off">شيله من الموقع</button>'
                    : (r.image ? '<button class="g" data-a="link">ربط بالصورة دي</button><button data-a="photo">صورة جديدة</button>' : `<button class="g" data-a="photo">ربط${window.NSPhoto && NSPhoto.phone ? ' (صوّر الصنف)' : ' (اختار صورة)'}</button>`)}
                <button data-a="x">رجوع</button></div></div>`;
            draw(); document.body.appendChild(w);
            const close = () => w.remove();
            w.onclick = async e => {
                if (e.target === w) return close(); const b = e.target.closest('[data-a]'); if (!b) return; const a = b.dataset.a;
                if (a === 'x') return close();
                try {
                    if (a === 'photo') {
                        const blob = await NSPhoto.take({ name: r.name }); if (!blob) return;
                        r.image = URL.createObjectURL(blob); draw('بيترفع…'); w.querySelectorAll('button').forEach(x => x.disabled = true);
                        const fd = new FormData(); fd.append('id', r.id); fd.append('file', blob, 'p.' + (blob.type === 'image/webp' ? 'webp' : 'jpg'));
                        Object.assign(r, { image: (await o.post('link', fd)).url, on: true }); toast('اتربط واتنشر على الموقع');
                    } else if (a === 'link') { b.disabled = true; Object.assign(r, { image: (await o.post('link', { id: r.id })).url, on: true }); toast('اتنشر على الموقع'); }
                    else if (a === 'off') { if (!confirm('تشيل الصنف ده من الموقع؟')) return; b.disabled = true; await o.post('update', { ids: [r.id], do: 'unpublish' }); r.on = false; toast('اتشال من الموقع'); }
                    redraw(i); close();
                } catch (x) { draw(x.message); toast(x.message, 1); }
            };
            w.onkeydown = e => e.key === 'Escape' && close();
        }

        ch.onclick = e => { const b = e.target.closest('[data-f]'); if (b) { st.f = b.dataset.f; load(true); } };
        $('input').oninput = e => { clearTimeout(qT); qT = setTimeout(() => { st.q = e.target.value.trim(); load(true); }, 250); };
        $('select').onchange = e => { st.cat = e.target.value; load(true); };
        gr.onclick = e => { const c = e.target.closest('.cd'); if (c) sheet(+c.dataset.i); };
        more.onclick = () => { st.page++; load(false); };
        load(true);
        return { reload: () => load(true) };
    }
    window.NSProducts = { mount };
})();
