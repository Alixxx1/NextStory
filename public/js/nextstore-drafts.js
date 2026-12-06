/* الفواتير اللي ما اتحفظتش: Electron بيكتبها على الهارد (ملف لكل فاتورة)، والمتصفح في localStorage */
(function () {
    'use strict';
    const api = window.electronAPI && window.electronAPI.draftSave ? window.electronAPI : null;
    const LS = 'ns.drafts';
    const lsAll = () => { try { return JSON.parse(localStorage.getItem(LS) || '{}'); } catch (e) { return {}; } };
    const lsPut = o => { try { localStorage.setItem(LS, JSON.stringify(o)); } catch (e) { /* ignore */ } };
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) }).then(r => r.ok ? r.json() : null).catch(() => null);
    let chain = Promise.resolve();
    const queue = fn => (chain = chain.then(fn, fn));

    const D = window.NSDrafts = {
        save: (id, draft) => id && queue(() => api ? api.draftSave(id, JSON.stringify(draft)) : lsPut({ ...lsAll(), [id]: draft })),
        remove: id => id && queue(() => { if (api) return api.draftRemove(id); const o = lsAll(); delete o[id]; lsPut(o); }),
        all: async () => { await chain; const l = api ? await api.draftList() : Object.values(lsAll()); return (l || []).filter(d => d && d.id).sort((a, b) => String(b.at).localeCompare(String(a.at))); },
        list: async () => (await D.all()).filter(d => !String(d.id).startsWith('pur-')), // فواتير البيع بس
        purchase: async () => (await D.all()).find(d => String(d.id).startsWith('pur-')) || null, // آخر فاتورة مشتريات ما اتحفظتش
        get: async id => (await D.list()).find(d => d.id === id) || null,

        /** يشيل اللي اتحفظ فعلاً على السيرفر، ويرجّع الباقي */
        pending: async (exclude = []) => {
            const l = (await D.list()).filter(d => !exclude.includes(d.id));
            if (!l.length) return [];
            const r = await post('/api/pos/drafts/check', { ids: l.map(d => d.id) });
            const saved = new Set((r && r.saved) || []);
            saved.forEach(id => D.remove(id));
            return l.filter(d => !saved.has(d.id));
        },

        prompt: async (exclude = []) => {
            const l = await D.pending(exclude);
            if (!l.length || document.getElementById('nsDrafts')) return;
            const p2 = n => String(n).padStart(2, '0');
            const time = s => { const d = new Date(s); return isNaN(d) ? '-' : `${p2(d.getHours() % 12 || 12)}:${p2(d.getMinutes())} ${d.getHours() < 12 ? 'AM' : 'PM'} · ${d.getDate()}/${d.getMonth() + 1}`; };
            const box = document.createElement('div');
            box.id = 'nsDrafts';
            box.className = 'ns-drafts';
            box.innerHTML = `<div class="nd-card" role="dialog">
                <div class="nd-head"><b>فواتير ما اتحفظتش</b><span>البرنامج اتقفل قبل ما تتحفظ (كهربا أو فصل). افتحها وكمّلها أو امسحها.</span></div>
                <table><thead><tr><th>الكاشير</th><th>الوقت</th><th>أصناف</th><th>الإجمالي</th><th></th></tr></thead><tbody>
                ${l.map(d => `<tr data-id="${esc(d.id)}"><td>${esc(d.by || '-')}</td><td class="nd-n" dir="ltr" style="text-align:right">${esc(time(d.at))}</td><td class="nd-n">${Number(d.count) || 0}</td><td class="nd-n">${Number(d.total || 0).toFixed(2)}</td>
                    <td class="nd-act"><button class="nd-open">فتح</button><button class="nd-del">مسح</button></td></tr>`).join('')}
                </tbody></table>
                <div class="nd-foot"><button class="nd-later">بعدين</button></div></div>`;
            document.body.appendChild(box);
            const close = () => box.remove();
            box.addEventListener('click', async e => {
                const tr = e.target.closest('tr[data-id]'), d = tr && l.find(x => x.id === tr.dataset.id);
                if (e.target.classList.contains('nd-later') || e.target === box) return close();
                if (!d) return;
                if (e.target.classList.contains('nd-open')) return (location.href = '/pos/sales?draft=' + encodeURIComponent(d.id));
                if (e.target.classList.contains('nd-del')) {
                    const ok = window.Swal ? (await Swal.fire({ title: 'تمسح الفاتورة دي؟', text: `${d.count} صنف بإجمالي ${Number(d.total || 0).toFixed(2)} — المسح بيتسجل في التنبيهات الأمنية`, icon: 'warning', showCancelButton: true, confirmButtonText: 'امسح', cancelButtonText: 'لا', confirmButtonColor: '#dc2626' })).isConfirmed : confirm('تمسح الفاتورة دي؟');
                    if (!ok) return;
                    await post('/api/pos/drafts/discard', { by: d.by, count: d.count, total: d.total, at: d.at });
                    await D.remove(d.id);
                    tr.remove();
                    if (!box.querySelector('tr[data-id]')) close();
                }
            });
            document.addEventListener('keydown', function k(e) { if (e.key === 'Escape' && document.body.contains(box)) { e.stopImmediatePropagation(); close(); document.removeEventListener('keydown', k, true); } }, true);
        },
    };
})();
