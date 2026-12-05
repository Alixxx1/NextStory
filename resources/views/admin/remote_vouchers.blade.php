<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>عمليات الموقع | NextStore</title>
<link href="/vendor/fonts/fonts.css" rel="stylesheet"><link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="/css/nextstore-erp.css">
<style>
    body { margin: 0; background: #e9edf2; font-family: Cairo, sans-serif; color: #1e293b; }
    .rv-top { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: #fff; border-bottom: 1px solid #cbd5e1; padding: 8px 14px; position: sticky; top: 0; z-index: 5; }
    .rv-top h1 { margin: 0; font-size: 18px; font-weight: 800; color: #17283d; } .rv-top h1 i { color: #119744; }
    .rv-top form { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .rv-top input { height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px; font: inherit; font-weight: 700; }
    .rv-btn { height: 34px; border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 6px; padding: 0 12px; font: inherit; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .rv-btn.g { background: #119744; border-color: #119744; color: #fff; } .rv-btn.r { color: #b91c1c; border-color: #fecaca; }
    .exit-btn { margin-inline-start: auto; }
    .rv-wrap { padding: 12px 14px; display: grid; gap: 12px; }
    .rv-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; overflow: auto; }
    .rv-card h2 { margin: 0; padding: 9px 12px; font-size: 15px; font-weight: 800; border-bottom: 1px solid #cbd5e1; background: #f8fafc; display: flex; gap: 10px; align-items: center; }
    .rv-kpis { display: flex; gap: 8px; flex-wrap: wrap; } .rv-kpis span { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 12px; font-weight: 700; font-size: 13px; color: #64748b; } .rv-kpis b { color: #17283d; font-family: Arial; margin-inline-start: 4px; }
    table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    th { background: #e9edf2; color: #334155; font-weight: 800; padding: 7px 10px; text-align: right; border-bottom: 1px solid #cbd5e1; white-space: nowrap; position: sticky; top: 0; }
    td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-weight: 600; vertical-align: top; }
    .num { font-family: Arial, sans-serif; direction: ltr; unicode-bidi: isolate; }
    .pill { display: inline-block; border-radius: 10px; padding: 1px 9px; font-size: 12px; font-weight: 800; background: #f1f5f9; color: #475569; }
    .pill.g { background: #dcfce7; color: #166534; } .pill.r { background: #fee2e2; color: #991b1b; } .pill.y { background: #fef3c7; color: #92400e; }
    small.m { display: block; color: #64748b; font-weight: 700; }
    .empty { text-align: center; padding: 26px; color: #64748b; font-weight: 700; }
    .msg { background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 8px 12px; border-radius: 8px; font-weight: 700; } .msg.err { background: #fee2e2; border-color: #fecaca; color: #991b1b; }
</style>    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
@php $day = fn ($d, $n) => \Illuminate\Support\Carbon::parse($d)->addDays($n)->toDateString(); @endphp
<header class="rv-top">
    <h1><i class="fa-solid fa-mobile-screen"></i> عمليات الموقع</h1>
    <form method="get">
        <a class="rv-btn" href="?from={{ $day($from, -1) }}" title="اليوم السابق"><i class="fa-solid fa-chevron-right"></i></a>
        <input type="date" name="from" value="{{ $from }}" class="num"> <span>إلى</span> <input type="date" name="to" value="{{ $to }}" class="num">
        <a class="rv-btn" href="?from={{ $day($to, 1) }}" title="اليوم التالي"><i class="fa-solid fa-chevron-left"></i></a>
        <button class="rv-btn g"><i class="fa-solid fa-magnifying-glass"></i> عرض</button>
        <input type="search" id="q" placeholder="بحث بالاسم أو الرقم..." style="width:190px">
    </form>
    @if ($cloud)<button type="button" id="pullNow" class="rv-btn"><i class="fa-solid fa-rotate"></i> هات الجديد دلوقتي</button>@endif
    <button type="button" class="rv-btn r exit-btn" id="btn-exit-remote"><i class="fa-solid fa-xmark"></i> خروج (<span class="num">Esc</span>)</button>
</header>
<main class="rv-wrap">
    @if (session('ok'))<div class="msg">{{ session('ok') }}</div>@endif
    @if (session('err'))<div class="msg err">{{ session('err') }}</div>@endif

    @if ($pending->count())
    <section class="rv-card"><h2><i class="fa-solid fa-hourglass-half"></i> سندات قديمة مستنية اعتماد هنا</h2>
        <table><tr><th>النوع</th><th>الطرف</th><th>المبلغ</th><th>عملها</th><th>ملاحظة</th><th>الوقت</th><th></th></tr>
        @foreach ($pending as $v)
        <tr><td>{{ $v->type === 'receipt' ? 'سند قبض' : 'سند صرف' }}</td><td>{{ $v->party_kind === 'customer' ? 'عميل' : 'مورد' }}: {{ $v->party_name }}</td><td class="num">{{ number_format($v->amount, 2) }}</td>
            <td>{{ $v->created_by }}</td><td>{{ $v->note }}</td><td class="num">{{ substr($v->created_at, 0, 16) }}</td>
            <td><form method="post" action="/admin/remote-vouchers/{{ $v->id }}" class="row-inline" style="display:flex;gap:6px">@csrf
                <button class="rv-btn g" name="do" value="approve">اعتماد</button><button class="rv-btn r" name="do" value="reject">رفض</button></form></td></tr>
        @endforeach</table>
    </section>
    @endif

    <div class="rv-kpis">
        @foreach ($rows->groupBy('op') as $op => $g)<span>{{ $op }} <b>{{ $g->count() }}</b> · <b>{{ number_format($g->where('state', 'approved')->sum('amount'), 2) }}</b></span>@endforeach
    </div>

    <section class="rv-card">
        <table id="tbl"><thead><tr><th>الوقت</th><th>العملية</th><th>التفاصيل</th><th>المبلغ</th><th>عملها (من الموقع)</th><th>الموافقة</th><th>الحالة</th><th>ملاحظة</th></tr></thead>
        <tbody>
        @forelse ($rows as $x)
        <tr><td class="num">{{ substr($x['at'], 0, 16) }}</td><td><b>{{ $x['op'] }}</b></td><td>{{ $x['what'] }}</td><td class="num"><b>{{ number_format($x['amount'], 2) }}</b></td>
            <td>{{ $x['by'] ?: '—' }}</td><td>{{ $x['ok_by'] && $x['ok_by'] !== $x['by'] ? $x['ok_by'] : '—' }}</td>
            <td>@php [$c, $t] = ['approved' => ['g', 'اتسجل'], 'pending' => ['y', 'مستني اعتماد'], 'rejected' => ['r', 'مرفوض'], 'failed' => ['r', 'الفرع رفضها']][$x['state']] ?? ['', $x['state']]; @endphp<span class="pill {{ $c }}">{{ $t }}</span></td>
            <td>{{ $x['note'] }}</td></tr>
        @empty<tr><td colspan="8" class="empty">مفيش عمليات من الموقع في الفترة دي.</td></tr>@endforelse
        </tbody></table>
    </section>
</main>
<script src="/js/nextstore-nav.js"></script>
<script>
// العمليات بتنزل لوحدها: أول ما الصفحة تفتح وكل 30 ثانية بنطلب الجديد من الموقع في الخلفية، والجدول بيتحدث أول ما يتغير حاجة
(() => {
    const tok = document.querySelector('meta[name=csrf-token]').content;
    const pull = () => fetch('/admin/remote-vouchers/pull', { method: 'POST', headers: { 'X-CSRF-TOKEN': tok, Accept: 'application/json' } }).catch(() => {});
    let sig = null;
    const check = async () => {
        if (document.hidden || document.querySelector('form.row-inline button:focus') || document.getElementById('q').value) return;
        const r = await fetch('/admin/remote-vouchers/state', { headers: { Accept: 'application/json' } }).then(x => x.json()).catch(() => null);
        if (!r) return;
        if (sig !== null && r.sig !== sig) location.reload();
        sig = r.sig;
    };
    document.getElementById('q').addEventListener('input', e => { const v = e.target.value.trim(); document.querySelectorAll('#tbl tbody tr').forEach(tr => tr.hidden = !!v && !tr.textContent.includes(v)); });
    document.getElementById('pullNow')?.addEventListener('click', e => { const b = e.currentTarget; pull(); b.disabled = true; setTimeout(() => b.disabled = false, 4000); });
    pull(); check();
    setInterval(check, 3000);
    setInterval(pull, 30000);
})();
</script>
</body></html>
