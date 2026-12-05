<div class="lc-head">
    <h1>الإصدارات</h1>
    <p>اللي هنا بيظهر في الصفحة الرئيسية <a href="/" target="_blank">nextstoreapp.com</a> للتحميل. الأحدث = أعلى رقم إصدار ظاهر@if ($latest) (دلوقتي <b class="num">{{ $latest->version }}</b>)@endif. لينك ثابت للأحدث: <code class="num">/download</code> · للبرنامج: <code class="num">/api/releases/latest</code></p>
</div>
@php($fl = $fleet ?? collect())
<section class="lc-card" style="margin-bottom:14px">
    <h2><i class="fa-solid fa-code-branch"></i> نسخ الفروع
        <small>{{ $fl->count() }} فرع · @foreach ($fl->groupBy(fn ($s) => $s->app_version ?: 'غير معروف')->sortKeysDesc() as $ver => $g)<span class="pill num">{{ $ver }}: {{ $g->count() }}</span> @endforeach</small></h2>
    <div class="cl-seg" id="flSeg" style="margin:8px 0"><button data-f="all" class="on">الكل</button><button data-f="behind">لسه ما حدّثش ({{ $fl->where('behind', true)->count() }})</button><button data-f="ok">على آخر نسخة ({{ $fl->where('behind', false)->count() }})</button></div>
    <table class="rt" id="flTable"><thead><tr><th>التاجر</th><th>الفرع</th><th>النسخة</th><th>آخر ظهور</th></tr></thead><tbody>
        @foreach ($fl as $s)
        <tr data-behind="{{ $s->behind ? 1 : 0 }}"><td data-l="التاجر">{{ $s->merchant ?: '—' }}</td><td data-l="الفرع">{{ $s->branch_name ?: $s->name }}</td>
            <td data-l="النسخة"><span class="pill num" style="{{ $s->behind ? 'background:#fef2f2;color:#b91c1c' : 'background:#ecfdf3;color:#0d7a36' }}">{{ $s->app_version ?: 'غير معروف' }}</span>@if ($s->behind && ($latest ?? null)) <small style="color:#b91c1c">← {{ $latest->version }}</small>@endif</td>
            <td data-l="آخر ظهور" class="num">{{ $s->last_seen_at ? \Illuminate\Support\Str::limit((string) $s->last_seen_at, 16, '') : '—' }}</td></tr>
        @endforeach
    </tbody></table>
    <script>document.getElementById('flSeg').onclick = e => { const b = e.target.closest('[data-f]'); if (!b) return; document.querySelectorAll('#flSeg button').forEach(x => x.classList.toggle('on', x === b));
        document.querySelectorAll('#flTable tbody tr').forEach(tr => tr.hidden = b.dataset.f !== 'all' && (b.dataset.f === 'behind') !== (tr.dataset.behind === '1')); };</script>
</section>

<div class="sv-grid g2">
    <form class="lc-card" method="post" action="{{ $base }}/releases" id="relForm">@csrf
        <h2><i class="fa-solid fa-cloud-arrow-up"></i> رفع إصدار جديد</h2>
        <div class="lc-body">
            <label>ملف التسطيب (.exe)<input type="file" id="relFile" accept=".exe" required></label>
            <label>رقم الإصدار<input name="version" id="relVer" value="{{ old('version') }}" required placeholder="1.0.12" class="num" pattern="\d+(\.\d+){1,3}[A-Za-z0-9\-]*"></label>
            <label>الجديد في الإصدار (سطر لكل ميزة)<textarea name="notes" rows="5" maxlength="3000">{{ old('notes') }}</textarea></label>
            <label class="rel-chk"><input type="checkbox" name="hidden" value="1"> مخفي (يترفع بس ما يظهرش في الموقع لحد ما تظهره)</label>
            <input type="hidden" name="upload" id="relUp">
            <div class="sv-bar" id="relBar" hidden><i class="g" style="width:0"></i></div>
            <small id="relMsg" class="num"></small>
            <button class="btn-g" style="justify-self:start" id="relBtn"><i class="fa-solid fa-upload"></i> رفع ونشر</button>
        </div>
    </form>
    <form class="lc-card" method="post" action="{{ $base }}/releases">@csrf
        <h2><i class="fa-brands fa-whatsapp"></i> رقم الواتساب في الموقع</h2>
        <div class="lc-body">
            <label>زرار "كلمنا واتساب" بيفتح الرقم ده برسالة جاهزة<input name="whatsapp" value="{{ $wa }}" placeholder="01xxxxxxxxx" class="num" inputmode="tel"></label>
            <button class="btn-g" style="justify-self:start"><i class="fa-solid fa-floppy-disk"></i> حفظ</button>
        </div>
    </form>
</div>

<section class="lc-card">
    <h2><i class="fa-solid fa-code-branch"></i> كل الإصدارات <small>{{ $rels->count() }}</small></h2>
    <table class="rt">
        <thead><tr><th>الإصدار</th><th>التاريخ</th><th>الحجم</th><th>التحميلات</th><th>الحالة</th><th>الجديد</th><th></th></tr></thead>
        <tbody>
        @forelse ($rels as $r)
        <tr>
            <td data-l="الإصدار"><b class="num">{{ $r->version }}</b></td>
            <td data-l="التاريخ" class="num">{{ substr($r->created_at, 0, 10) }}</td>
            <td data-l="الحجم" class="num">{{ \App\Support\Releases::mb($r->size) }}</td>
            <td data-l="التحميلات" class="num">{{ number_format($r->downloads) }}</td>
            <td data-l="الحالة">@if ($r->hidden)<span class="pill">مخفي</span>@elseif ($latest && $latest->id === $r->id)<span class="pill g">الأحدث</span>@else<span class="pill b">ظاهر</span>@endif</td>
            <td data-l="الجديد"><form method="post" action="{{ $base }}/releases/{{ $r->id }}" class="rel-notes">@csrf<input type="hidden" name="do" value="notes">
                <textarea name="notes" rows="2" maxlength="3000">{{ $r->notes }}</textarea><button class="btn-w" title="حفظ"><i class="fa-solid fa-floppy-disk"></i></button></form></td>
            <td data-l="">
                <div class="sc-row">
                    <a class="btn-w" href="/download/{{ $r->version }}" title="تحميل"><i class="fa-solid fa-download"></i></a>
                    <form method="post" action="{{ $base }}/releases/{{ $r->id }}">@csrf<input type="hidden" name="do" value="toggle"><button class="btn-w">{{ $r->hidden ? 'إظهار' : 'إخفاء' }}</button></form>
                    <form method="post" action="{{ $base }}/releases/{{ $r->id }}" onsubmit="return confirm('حذف الإصدار {{ $r->version }} وملفه نهائياً؟')">@csrf<input type="hidden" name="do" value="delete"><button class="btn-r"><i class="fa-solid fa-trash"></i></button></form>
                </div>
            </td>
        </tr>
        @empty
        <tr><td colspan="7"><div class="lc-empty">لسه مفيش إصدارات مرفوعة.</div></td></tr>
        @endforelse
        </tbody>
    </table>
</section>

<script>
// الملف بيترفع أجزاء 8MB (Cloudflare بيرفض أي طلب أكبر من 100MB)، ولو جزء فشل بيعيد من آخر حجم السيرفر أكّده
(() => {
    const f = document.getElementById('relForm'), file = document.getElementById('relFile'), bar = document.querySelector('#relBar i'), msg = document.getElementById('relMsg'), btn = document.getElementById('relBtn');
    const csrf = f.querySelector('[name=_token]').value, CH = 8 * 1024 * 1024, mb = n => (n / 1048576).toFixed(1);
    file.addEventListener('change', () => { const m = (file.files[0]?.name || '').match(/(\d+\.\d+\.\d+)/); const v = document.getElementById('relVer'); if (m && !v.value) v.value = m[1]; });
    f.addEventListener('submit', async e => {
        if (document.getElementById('relUp').value) return;
        e.preventDefault();
        const fl = file.files[0]; if (!fl) return;
        const id = [...crypto.getRandomValues(new Uint8Array(16))].map(b => b.toString(16).padStart(2, '0')).join('');
        btn.disabled = true; document.getElementById('relBar').hidden = false;
        let off = 0, tries = 0;
        while (off < fl.size) {
            const fd = new FormData(); fd.append('upload', id); fd.append('offset', off); fd.append('chunk', fl.slice(off, off + CH), 'c');
            try {
                const res = await fetch('{{ $base }}/releases/chunk', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
                if (res.status !== 200 && res.status !== 409) throw new Error(res.status);
                off = (await res.json()).size; tries = 0;
            } catch (err) {
                if (++tries > 5) { msg.textContent = 'الرفع وقف (' + err.message + '). جرّب تاني.'; btn.disabled = false; return; }
                await new Promise(r => setTimeout(r, 2000 * tries));
            }
            bar.style.width = (off / fl.size * 100) + '%'; msg.textContent = mb(off) + ' / ' + mb(fl.size) + ' MB';
        }
        msg.textContent = 'اترفع، بيتسجل...';
        document.getElementById('relUp').value = id; f.submit();
    });
})();
</script>
