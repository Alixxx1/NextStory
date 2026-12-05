@php
    $sz = [\App\Support\ServerReport::class, 'size'];
    $lvl = fn ($p) => $p === null ? '' : ($p >= 80 ? 'r' : ($p >= 65 ? 'y' : 'g'));
    $fc = $sr['fc'];
    $t = $sr['tot'];
    $rng = [1 => 'آخر 24 ساعة', 7 => 'آخر 7 أيام', 30 => 'آخر 30 يوم'];
@endphp
<div class="lc-head">
    <h1>تحليل السيرفر</h1>
    <div class="lc-tools chips">@foreach ($rng as $k => $n)<a class="chip {{ $sr['days'] === $k ? 'on' : '' }}" href="?d={{ $k }}">{{ $n }}</a>@endforeach</div>
    <p>{{ $sr['vps']['name'] }} · {{ $sr['vps']['ram_gb'] }}GB RAM · {{ $sr['vps']['cpu'] }} vCPU · {{ $sr['vps']['disk_gb'] }}GB NVMe · <span class="num">{{ $sr['vps']['price'] }}</span> ج/شهر
        · آخر قراءة: {{ $sr['last'] ? $ago($sr['last']->at) : 'لسه' }} · <span class="num">{{ number_format($sr['samples']) }}</span> قراءة في الفترة</p>
</div>

<section class="lc-card">
    <h2><i class="fa-solid fa-list-check"></i> المطلوب عمله <small>محسوب من الأرقام تلقائياً</small></h2>
    <div class="sv-recs">
        @foreach ($sr['recs'] as [$c, $ic, $title, $txt])
        <div class="sv-rec {{ $c }}"><i class="fa-solid fa-{{ $ic }}"></i><div><b>{{ $title }}</b><span>{{ $txt }}</span></div></div>
        @endforeach
    </div>
</section>

<div class="sv-grid g2">
    <section class="lc-card">
        <h2><i class="fa-solid fa-server"></i> الاستخدام مقابل الباقة</h2>
        <div class="sv-meters">
            @foreach ($sr['use'] as [$name, $pct, $a, $b])
            <div class="sv-meter"><div class="sv-mh"><b>{{ $name }}</b><span class="num {{ $lvl($pct) ? 'txt-' . $lvl($pct) : '' }}">{{ $pct === null ? '—' : round($pct, 1) . '%' }}</span></div>
                <div class="sv-bar"><i class="{{ $lvl($pct) }}" style="width:{{ min(100, max(0, (float) $pct)) }}%"></i><em style="right:80%"></em></div>
                <small>{{ $a }} · {{ $b }}</small></div>
            @endforeach
        </div>
    </section>
    <section class="lc-card">
        <h2><i class="fa-solid fa-arrow-trend-up"></i> امتى نحتاج نرقّي؟</h2>
        <div class="sv-fc">
            <div class="sv-big"><span>السيرفر الحالي يستحمل تقريباً</span><b class="num">{{ $fc['cap'] !== null ? '~' . number_format($fc['cap']) : '—' }}</b><span>فرع{{ $fc['by'] ? ' (أول حد هيخلص: ' . $fc['by'] . ')' : '' }}</span></div>
            <div class="sc-meta">
                <div><span>فروع شغالة دلوقتي</span><b class="num">{{ $fc['n'] }}</b></div>
                <div><span>فروع جديدة في الشهر</span><b class="num">{{ $fc['grow'] }}</b></div>
                <div><span>الترقية مطلوبة بعد</span><b>{{ $fc['cap'] === null ? 'محتاج بيانات أكتر' : ($fc['months'] === null ? 'مفيش نمو محسوب' : ($fc['months'] < 1 ? 'دلوقتي' : '~' . $fc['months'] . ' شهر')) }}</b></div>
                <div><span>الديسك يوصل 80% بعد</span><b>{{ $fc['diskDays'] === null ? 'مش بيزيد' : '~' . $fc['diskDays'] . ' يوم' }}</b></div>
            </div>
            @if ($fc['caps'])<small class="sv-note">حد كل مورد: @foreach ($fc['caps'] as $k => $v){{ $k }} <span class="num">~{{ number_format($v) }}</span>@if (!$loop->last) · @endif @endforeach — تقدير: الرام من استهلاك آخر 7 أيام (كل فرع زيادة ≈ 20MB)، والمعالج والعمّال من زمن الرد وطلبات الفرع في ساعة الذروة، وبيبقى أدق كل ما الفروع تزيد.</small>@endif
            <div class="sv-plans">
                <div><b>{{ $sr['vps']['name'] }}</b><span>{{ $sr['vps']['ram_gb'] }}GB · {{ $sr['vps']['cpu'] }} vCPU</span><em class="num">{{ $sr['vps']['price'] }} ج</em><small>الحالي</small></div>
                <i class="fa-solid fa-arrow-left"></i>
                <div class="nx"><b>{{ $sr['vps']['next'] }}</b><span>8GB · رام الضعف</span><em class="num">{{ $sr['vps']['next_price'] }} ج</em><small>+{{ $sr['vps']['next_price'] - $sr['vps']['price'] }} ج/شهر</small></div>
            </div>
        </div>
    </section>
</div>

<section class="kpis">
    @foreach ([['b', 'arrow-right-arrow-left', 'طلبات الفترة', number_format($t['hits'])], ['b', 'calendar-day', 'متوسط في اليوم', number_format($t['per_day'])],
               ['g', 'stopwatch', 'متوسط زمن الرد', $t['ms'] . 'ms'], [$t['hits'] && $t['e5'] / $t['hits'] > .01 ? 'r' : 'g', 'bug', 'أخطاء السيرفر 5xx', $t['e5']],
               ['y', 'ban', 'مرفوض 4xx', $t['hits'] ? round(100 * $t['e4'] / $t['hits'], 1) . '%' : '0%'], ['y', 'bolt', 'أعلى ساعة', number_format($t['peak_hour'])]] as [$c, $ic, $n, $v])
    <div class="kpi {{ $c }}"><i class="fa-solid fa-{{ $ic }}"></i><div><span>{{ $n }}</span><b>{{ $v }}</b></div></div>
    @endforeach
</section>

<div class="sv-grid g2">
    @foreach ([['req', 'chart-column', 'الطلبات ' . ($sr['days'] === 1 ? 'بالساعة' : 'باليوم'), 'كل طلب وصل لارافيل'], ['cpu', 'microchip', 'المعالج %', 'متوسط كل فترة'],
               ['ram', 'memory', 'الرامات %', 'من غير كاش الملفات'], ['fpm', 'people-line', 'عمّال PHP المشغولين', 'الحد ' . ($sr['last']->fpm_max ?? '?')],
               ['disk', 'hard-drive', 'الديسك %', ''], ['net', 'network-wired', 'الشبكة Mbps', 'داخل + خارج']] as [$id, $ic, $n, $s])
    <section class="lc-card"><h2><i class="fa-solid fa-{{ $ic }}"></i> {{ $n }} <small>{{ $s }}</small></h2><div class="sv-chart" id="ch-{{ $id }}"></div></section>
    @endforeach
</div>

<div class="sv-grid g2">
    <section class="lc-card">
        <h2><i class="fa-solid fa-route"></i> أكتر الطلبات <small>{{ $rng[$sr['days']] }}</small></h2>
        <table class="rt"><thead><tr><th>الطلب</th><th>العدد</th><th>النسبة</th><th>زمن الرد</th><th>أخطاء</th></tr></thead><tbody>
            @forelse ($sr['paths']->take(12) as $p)
            <tr><td data-l="الطلب"><b>{{ $p->label }}</b>@if ($p->label !== $p->path)<br><small class="num">{{ $p->path }}</small>@endif</td><td data-l="العدد" class="num">{{ number_format($p->hits) }}</td>
                <td data-l="النسبة"><div class="sv-share"><i style="width:{{ $p->share }}%"></i><span class="num">{{ $p->share }}%</span></div></td>
                <td data-l="زمن الرد" class="num {{ $p->ms > 800 ? 'txt-r' : '' }}">{{ $p->ms }}ms</td><td data-l="أخطاء" class="num {{ $p->e5 ? 'txt-r' : '' }}">{{ $p->err ?: '—' }}</td></tr>
            @empty <tr><td colspan="5" class="lc-empty">لسه مفيش طلبات متسجلة</td></tr> @endforelse
        </tbody></table>
    </section>
    <section class="lc-card">
        <h2><i class="fa-solid fa-store"></i> نصيب كل فرع وتاجر</h2>
        <table class="rt"><thead><tr><th>الاسم</th><th>النوع</th><th>الطلبات</th><th>النسبة</th><th>مرفوض</th></tr></thead><tbody>
            @forelse ($sr['who']->take(15) as $w)
            <tr><td data-l="الاسم"><b>{{ $w->name }}</b></td><td data-l="النوع"><span class="pill {{ $w->kind === 'فرع' ? 'b' : '' }}">{{ $w->kind }}</span></td><td data-l="الطلبات" class="num">{{ number_format($w->hits) }}</td>
                <td data-l="النسبة"><div class="sv-share"><i style="width:{{ $w->share }}%"></i><span class="num">{{ $w->share }}%</span></div></td><td data-l="مرفوض" class="num">{{ $w->err ?: '—' }}</td></tr>
            @empty <tr><td colspan="5" class="lc-empty">لسه مفيش طلبات من فروع</td></tr> @endforelse
        </tbody></table>
    </section>
</div>

<div class="sv-grid g3">
    @foreach ([['memory', 'الرامات بتروح فين', $sr['ram'], $sr['last']->mem_total ?? 0], ['hard-drive', 'الديسك بيروح فين', $sr['disk'], $sr['last']->disk_total ?? 0]] as [$ic, $n, $rows, $of])
    <section class="lc-card"><h2><i class="fa-solid fa-{{ $ic }}"></i> {{ $n }} <small>من {{ $sz($of) }}</small></h2>
        <div class="sv-meters">@forelse ($rows as $k => $b)
            <div class="sv-meter"><div class="sv-mh"><b>{{ $k }}</b><span class="num">{{ $sz($b) }}</span></div><div class="sv-bar"><i class="n" style="width:{{ $of ? min(100, 100 * $b / $of) : 0 }}%"></i></div></div>
        @empty <p class="lc-empty">لسه مفيش قراءة</p> @endforelse</div>
    </section>
    @endforeach
    <section class="lc-card"><h2><i class="fa-solid fa-database"></i> أكبر جداول الداتابيز</h2>
        <table class="rt"><thead><tr><th>الجدول</th><th>الحجم</th><th>الصفوف</th></tr></thead><tbody>
            @forelse ($sr['tables'] as $tb)<tr><td data-l="الجدول" class="num">{{ $tb->n }}</td><td data-l="الحجم" class="num">{{ $sz($tb->b) }}</td><td data-l="الصفوف" class="num">~{{ number_format($tb->r) }}</td></tr>
            @empty <tr><td colspan="3" class="lc-empty">متاح على MySQL بس</td></tr> @endforelse
        </tbody></table>
    </section>
</div>

<script src="/js/nextstore-charts.js?v=1"></script>
<script>
(() => {
    const R = @json($sr['res']), Q = @json($sr['req']), day = {{ $sr['days'] === 1 ? 'true' : 'false' }};
    const C = (id, o) => NSChart(document.getElementById('ch-' + id), Object.assign({ t: R.t, day, type: 'line' }, o));
    C('req', { t: Q.t, v: Q.hits, type: 'bar', day, extra: i => Q.err[i] ? `<small>أخطاء/مرفوض: ${Q.err[i]}</small>` : '' });
    C('cpu', { v: R.cpu, max: 100, unit: '%', limit: 70 });
    C('ram', { v: R.ram, max: 100, unit: '%', limit: 80 });
    C('fpm', { v: R.fpm, limit: {{ (int) ($sr['last']->fpm_max ?? 0) }} || undefined });
    C('disk', { v: R.disk, max: 100, unit: '%', limit: 80 });
    C('net', { v: R.net, unit: '' });
})();
</script>
