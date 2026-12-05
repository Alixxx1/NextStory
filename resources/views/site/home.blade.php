@php
    $latest = $releases->first();
    $older = $releases->slice(1);
    $waUrl = $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode('عايز أجرب NextStore') : null;
    $desc = 'NextStore برنامج كاشير وإدارة محلات للسوبر ماركت والعطارة: مراقبة الكاشير لحظياً، درج لكل كاشير بعجزه، صافي ربحك الحقيقي، جرد بالموبايل، ومتابعة المحل من موبايلك. شغال من غير نت.';
    $feats = [
        ['bell', 'مراقبة الكاشير لحظياً', 'لو الكاشير مسح صنف بعد ما ضربه أو غيّر السعر، جهازك إنت بيرن في نفس الثانية.'],
        ['cash-register', 'درج لكل كاشير', 'كل كاشير ليه حساب لوحده: المفروض في درجه كام، عدّ كام، ناقص كام، ويتخصم من مرتبه.'],
        ['scale-balanced', 'صافي ربحك الحقيقي', 'مش الربح اللي على الورق. الربح بعد المصروفات والبضاعة اللي اتسرقت أو باظت.'],
        ['mobile-screen-button', 'الجرد بالموبايل', 'صبيانك يجردوا المحل بكاميرا الموبايل، من غير ما تقفل ولا البيع يقف.'],
        ['house-signal', 'المحل من موبايلك', 'إنت في البيت، وشايف كل فرع باع كام ودرجه فيه كام والنواقص.'],
        ['file-shield', 'فواتير ما بتضيعش', 'الكهربا قطعت والفاتورة مفتوحة؟ ترجع زي ما هي أول ما تفتح البرنامج.'],
        ['motorcycle', 'التوصيل والطيارين', 'كل طيار أخد كام أوردر ومعاه كام فلوس، والعميل بتوصله الفاتورة على الواتساب.'],
        ['wifi', 'شغال من غير نت', 'النت قطع؟ عادي. وعندك كذا كاشير؟ كلهم شايفين نفس المخزن لحظتها.'],
    ];
    $bars = [38, 52, 44, 66, 58, 79, 71, 92, 84, 100, 88, 96];
    $profit = [['ربح المبيعات', 40000, 'g'], ['المصروفات', -7000, 'r'], ['عجز الجرد', -5500, 'r'], ['الصافي الحقيقي', 27500, 'n']];
    $ai = ['كلّم عم سيد: عليه 3,200 من 40 يوم', 'اطلب سكر 10 كيلو: هيخلص بكرة', 'اعمل عرض على الشاي: راكد من 3 أسابيع', 'الكاشير التاني: 3 تعديلات سعر النهارده'];
    $rel = fn ($r) => trim((string) $r->notes) === '' ? [] : preg_replace('/^[\s\-•*]+/u', '', preg_split('/\R+/u', trim($r->notes)));
    $v = fn ($f) => $f . '?v=' . @filemtime(public_path($f));
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>NextStore | برنامج الكاشير اللي بيقولك الحقيقة</title>
<meta name="description" content="{{ $desc }}">
<link rel="canonical" href="{{ url('/') }}">
<meta property="og:type" content="website"><meta property="og:site_name" content="NextStore"><meta property="og:locale" content="ar_EG">
<meta property="og:title" content="NextStore | البرنامج اللي بيقولك الحقيقة"><meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ url('/') }}"><meta property="og:image" content="{{ url('/brand/og.jpg') }}"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="#17283d">
<link rel="icon" href="/brand/logo-32.png" type="image/png"><link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
<link href="/vendor/fonts/fonts.css" rel="stylesheet"><link href="/vendor/fontawesome/css/all.min.css" rel="stylesheet"><link href="{{ $v('/css/nextstore-site.css') }}" rel="stylesheet">
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'NextStore POS', 'operatingSystem' => 'Windows', 'applicationCategory' => 'BusinessApplication', 'inLanguage' => 'ar', 'description' => $desc, 'image' => url('/brand/logo-512.png'), 'softwareVersion' => $latest->version ?? null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script>document.documentElement.classList.add('js')</script><script defer src="{{ $v('/js/nextstore-site.js') }}"></script>
</head>
<body>
<div class="st-progress" aria-hidden="true"></div>
<header class="st-top"><div class="st-in">
    <a class="st-brand" href="/"><img src="/brand/logo-64.png" width="38" height="38" alt="NextStore"><b>NextStore</b></a>
    <nav><a href="#feats">المميزات</a><a href="#ai">التحليل الذكي</a><a href="#download">التحميل</a><a class="st-btn w sm" href="/cloud">دخول التجار</a></nav>
</div></header>

<main>
    <section class="st-hero">
        <div class="st-bg" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="st-in">
            <div class="st-hero-t">
                <span class="st-kicker"><b class="st-live"></b> شغال دلوقتي في محلات سوبر ماركت وعطارة</span>
                <h1>البرنامج اللي <em>بيقولك الحقيقة</em></h1>
                <p>كاشير وإدارة محلات مش بيبيع ويشتري وبس: بيقولك مين مسح صنف، الدرج ناقص كام، وصافي ربحك الحقيقي. وإنت في البيت.</p>
                <div class="st-cta">
                    @if ($waUrl)<a class="st-btn g" href="{{ $waUrl }}" target="_blank" rel="noopener">كلمنا واتساب</a>@endif
                    <a class="st-btn o" href="#download">تحميل البرنامج</a>
                    <a class="st-btn o" href="/cloud">دخول التجار</a>
                </div>
            </div>

            <div class="st-dash" aria-hidden="true">
                <div class="d-head"><b>مبيعات النهارده</b><span class="d-pill">مباشر</span></div>
                <div class="d-big num" data-count="48650">0</div>
                <div class="d-sub">جنيه · <span class="up">+18%</span> عن امبارح</div>
                <div class="d-bars">@foreach ($bars as $i => $h)<span style="--h:{{ $h }}%;--i:{{ $i }}"></span>@endforeach</div>
                <svg class="d-line" viewBox="0 0 300 80" preserveAspectRatio="none"><path d="M0 70 L25 62 L50 66 L75 48 L100 52 L125 36 L150 40 L175 24 L200 30 L225 14 L250 20 L275 8 L300 12" /></svg>
                <div class="d-row">
                    <div><small>الدرج</small><b class="num" data-count="12340">0</b></div>
                    <div><small>الفواتير</small><b class="num" data-count="186">0</b></div>
                    <div><small>صافي الربح</small><b class="num" data-count="9120">0</b></div>
                </div>
                <div class="d-toast"><i class="fa-solid fa-bell"></i><div><b>حذف صنف بعد الضرب</b><small>فاتورة 1543 · الكاشير 2 · من ثانية</small></div></div>
            </div>
        </div>
    </section>

    <section class="st-stats"><div class="st-in">
        @foreach ([[1, 'ثانية', 'والتنبيه عندك'], [0, 'فاتورة', 'بتضيع لو الكهربا قطعت'], [100, '%', 'شغال من غير نت'], [24, 'ساعة', 'المحل قدامك على الموبايل']] as [$n, $u, $t])
        <div class="rv"><b class="num" data-count="{{ $n }}">0</b><span>{{ $u }}</span><small>{{ $t }}</small></div>
        @endforeach
    </div></section>

    <section class="st-sec" id="feats"><div class="st-in">
        <h2 class="rv">اللي مش هتلاقيه في برنامج تاني</h2>
        <div class="st-feats">
            @foreach ($feats as $i => [$ic, $t, $d])
            <article class="st-f rv" style="--d:{{ $i % 4 }}"><span class="st-fi"><i class="fa-solid fa-{{ $ic }}"></i></span><h3>{{ $t }}</h3><p>{{ $d }}</p></article>
            @endforeach
        </div>
    </div></section>

    <section class="st-sec dark" id="ai"><div class="st-in st-split">
        <div class="rv">
            <h2>تحليل ذكي لفرعك كل يوم</h2>
            <p class="st-lead">البرنامج بيقرا مبيعاتك ومخزنك وديون العملاء، ويطلعلك درجة صحة الفرع وخطة النهارده بالأسامي: مين تكلمه، إيه تطلبه، وإيه تعمل عليه عرض.</p>
            <ul class="st-ai">@foreach ($ai as $i => $t)<li style="--d:{{ $i }}">{{ $t }}</li>@endforeach</ul>
        </div>
        <div class="st-brain rv" aria-hidden="true">
            <svg viewBox="0 0 320 320">
                <g class="net">
                    @foreach ([[60, 80, 160, 160], [260, 70, 160, 160], [40, 220, 160, 160], [270, 240, 160, 160], [160, 30, 160, 160], [160, 295, 160, 160], [60, 80, 160, 30], [260, 70, 270, 240], [40, 220, 160, 295]] as $i => [$x1, $y1, $x2, $y2])
                    <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" style="--i:{{ $i }}" />
                    @endforeach
                    @foreach ([[60, 80], [260, 70], [40, 220], [270, 240], [160, 30], [160, 295]] as $i => [$x, $y])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="7" style="--i:{{ $i }}" />
                    @endforeach
                </g>
                <circle class="ring-bg" cx="160" cy="160" r="70" />
                <circle class="ring" cx="160" cy="160" r="70" pathLength="100" />
            </svg>
            <div class="st-score"><b class="num" data-count="86">0</b><small>صحة الفرع</small></div>
        </div>
    </div></section>

    <section class="st-sec" id="profit"><div class="st-in st-split rev">
        <div class="rv">
            <h2>كسبت 40 ألف؟ طب في جيبك كام؟</h2>
            <p class="st-lead">البرامج التانية بتوريك ربح المبيعات بس. NextStore بيطرح المصروفات وعجز الجرد ويوريك اللي فعلاً فاضل لك.</p>
        </div>
        <div class="st-fall rv">
            @php $run = 0; @endphp
            @foreach ($profit as $i => [$t, $n, $c])
            @php [$s, $run] = $n < 0 ? [$run + $n, $run + $n] : [0, $c === 'n' ? $run : $n]; @endphp
            <div class="fl {{ $c }}" style="--w:{{ abs($n) / 400 }}%;--s:{{ $s / 400 }}%;--d:{{ $i }}"><span>{{ $t }}</span><i></i><b class="num" data-count="{{ $n }}">0</b></div>
            @endforeach
        </div>
    </div></section>

    <section class="st-sec alt" id="download"><div class="st-in">
        <h2 class="rv">تحميل البرنامج</h2>
        @if ($latest)
        <div class="st-latest rv">
            <div class="st-latest-h">
                <div><span class="st-tag">آخر إصدار</span><b class="num">{{ $latest->version }}</b><small class="num">{{ substr($latest->created_at, 0, 10) }} · {{ \App\Support\Releases::mb($latest->size) }} · Windows 10/11</small></div>
                <a class="st-btn g lg" href="/download/{{ $latest->version }}">تحميل الإصدار <span class="num">{{ $latest->version }}</span></a>
            </div>
            @if ($rel($latest))<ul>@foreach ($rel($latest) as $ln)<li>{{ $ln }}</li>@endforeach</ul>@endif
        </div>
        @if ($older->isNotEmpty())
        <details class="st-old">
            <summary>الإصدارات القديمة <span class="num">({{ $older->count() }})</span><i class="fa-solid fa-chevron-down"></i></summary>
            <div class="st-rels">
                @foreach ($older as $r)
                <article class="st-rel">
                    <div class="st-rel-h"><b class="num">{{ $r->version }}</b><small class="num">{{ substr($r->created_at, 0, 10) }} · {{ \App\Support\Releases::mb($r->size) }}</small><a href="/download/{{ $r->version }}">تحميل</a></div>
                    @if ($rel($r))<ul>@foreach ($rel($r) as $ln)<li>{{ $ln }}</li>@endforeach</ul>@endif
                </article>
                @endforeach
            </div>
        </details>
        @endif
        @else
        <p class="st-empty">رابط التحميل هينزل هنا قريب.@if ($waUrl) لحد ما ينزل <a href="{{ $waUrl }}" target="_blank" rel="noopener">كلمنا واتساب</a> ونبعتهولك.@endif</p>
        @endif
        <p class="st-note">بعد التسطيب البرنامج بيطلب التفعيل، وإحنا بنظبطهولك ونعلّم الكاشير.</p>
    </div></section>
</main>

<footer class="st-foot"><div class="st-in">
    <span>NextStore © {{ date('Y') }}</span>
    <nav>@if ($waUrl)<a href="{{ $waUrl }}" target="_blank" rel="noopener">واتساب</a>@endif<a href="/cloud">دخول التجار</a></nav>
</div></footer>
</body>
</html>
