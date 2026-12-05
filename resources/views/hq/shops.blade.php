@php
    $st = ['on' => ['g', 'شغال'], 'idle' => ['y', 'نايم 7 أيام'], 'soon' => ['b', 'معاينة بس'], 'closed' => ['r', 'مقفول'], 'off' => ['r', 'الاشتراك خلص'], 'lib' => ['', 'مكتبة صور']];
    $cnt = $shops->countBy('state');
@endphp
<div class="lc-head">
    <h1>المتاجر الإلكترونية</h1>
    <p>أي فرع تفعّل له "المتجر الإلكتروني" من <a href="{{ $base }}/stores">المتاجر</a> بيتعمل له متجر هنا على <b class="num">*.{{ $domain }}</b>. غيّر العنوان وابعت الرابط للتاجر.
        @unless ($storeOn)<br><b style="color:#b91c1c">المتاجر لسه مقفولة للكل (STORE_ENABLED=false): الرابط بيفتح "قريباً" وصفحة المعاينة بس اللي شغالة.</b>@endunless</p>
    <div class="lc-tools">
        <label class="search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="q" placeholder="اسم المتجر أو العنوان أو التاجر"></label>
        <div class="chips" data-filter="#wshops">
            <button type="button" class="chip on" data-v="">الكل <b>{{ $shops->count() }}</b></button>
            @foreach ($st as $k => [$c, $n])@if ($cnt[$k] ?? 0)<button type="button" class="chip" data-v="{{ $k }}">{{ $n }} <b>{{ $cnt[$k] }}</b></button>@endif @endforeach
        </div>
    </div>
</div>
<section class="kpis">
    @foreach ([['g', 'store', 'متاجر شغالة', $cnt['on'] ?? 0], ['y', 'moon', 'نايمة', $cnt['idle'] ?? 0], ['b', 'bag-shopping', 'طلبات النهارده', $shops->sum('today')],
               ['b', 'calendar-week', 'طلبات 7 أيام', $shops->sum('week')], ['g', 'eye', 'زيارات 24 ساعة', number_format($shops->sum('v_day'))], ['y', 'hard-drive', 'مساحة الصور', number_format($shops->sum('mb'), 1) . ' MB']] as [$c, $ic, $t, $v])
    <div class="kpi {{ $c }}"><i class="fa-solid fa-{{ $ic }}"></i><div><span>{{ $t }}</span><b class="num">{{ $v }}</b></div></div>
    @endforeach
</section>
<section class="cards" id="wshops">
    @forelse ($shops as $w)
    @php $s = $w->s; @endphp
    <article class="sc" data-s="{{ $w->state }}" data-q="{{ mb_strtolower($s->name . ' ' . $s->slug . ' ' . $w->merchant . ' ' . ($w->hq->branch_name ?? '')) }}">
        <div class="sc-h">@if ($s->logo)<img class="sc-av" src="/storage/{{ $s->logo }}" alt="" style="object-fit:contain;background:#fff">@else<span class="sc-av">{{ $initial($s->name) }}</span>@endif
            <div class="sc-t"><b>{{ $s->name }}</b><small>{{ $w->merchant ?: '—' }}@if ($w->hq?->branch_name) · {{ $w->hq->branch_name }}@endif</small></div>
            <span class="pill {{ $st[$w->state][0] }}">{{ $st[$w->state][1] }}</span>
        </div>
        <form method="post" action="{{ $base }}/shops/{{ $s->id }}" class="sc-row ws-slug">@csrf<input type="hidden" name="do" value="slug">
            <input name="slug" value="{{ $s->slug }}" class="num" dir="ltr" required pattern="[a-z0-9][a-z0-9\-]{1,38}[a-z0-9]" aria-label="عنوان المتجر"><span class="num" dir="ltr">.{{ $domain }}</span>
            <button class="btn-w sm">حفظ العنوان</button>
        </form>
        <div class="sc-row">
            <button type="button" class="btn-g sm" data-copy="{{ $w->url }}">نسخ رابط المتجر</button>
            <a class="btn-w sm" href="{{ $w->url }}" target="_blank" rel="noopener">فتح</a>
            <button type="button" class="btn-w sm" data-copy="{{ $w->preview }}">نسخ رابط المعاينة</button>
        </div>
        <div class="sc-meta">
            @foreach (['طلبات النهارده' => $w->today, 'طلبات 7 أيام' => $w->week, 'طلبات 30 يوم' => $w->month, 'مبيعات 30 يوم' => number_format($w->sales) . ' ج',
                       'زيارات 24 ساعة' => number_format($w->v_day), 'زيارات 7 أيام' => number_format($w->v_week), 'على الموقع' => $w->on_site . ' صنف', 'أصناف الفرع' => $w->items,
                       'بصورة' => $w->pics, 'المساحة' => $w->mb . ' MB'] as $l => $v)<div><span>{{ $l }}</span><b class="num">{{ $v }}</b></div>@endforeach
            <div><span>آخر طلب</span><b>{{ $w->last_order ? $ago($w->last_order) : 'لسه' }}</b></div>
            @if ($w->hq)<div><span>الاشتراك لحد</span><b class="num">{{ $w->hq->website_until ? substr($w->hq->website_until, 0, 10) : '—' }}</b>@unless ($w->cloud)<span class="sc-left y">محتاج Cloud Pro عشان الأصناف توصل</span>@endunless</div>@endif
        </div>
        @if ($w->state !== 'lib')
        <details><summary>نسخ الشكل لـ «{{ $s->name }}» من متجر تاني</summary>
            <form method="post" action="{{ $base }}/shops/{{ $s->id }}" class="sc-row" style="margin-top:8px" onsubmit="return confirm('هيتنسخ اللوجو والبانرات والألوان والأقسام من «' + this.from.selectedOptions[0].text + '» إلى «{{ $s->name }}»، ويتربط كل صنف ليه صورة في المكتبة. تكمّل؟')">@csrf
                <input type="hidden" name="do" value="copy">
                <select name="from" aria-label="انسخ من">@foreach ($shops->sortBy(fn ($o) => $o->state !== 'lib') as $o)@if ($o->s->id !== $s->id)<option value="{{ $o->s->id }}">{{ $o->s->name }} ({{ $o->s->slug }})</option>@endif @endforeach</select>
                <button class="btn-w sm">انسخ هنا</button>
            </form>
        </details>
        @endif
        @if ($w->hq)
        <form method="post" action="{{ $base }}/shops/{{ $s->id }}" class="sc-row">@csrf<input type="hidden" name="do" value="active">
            <button class="{{ $s->active ? 'btn-w' : 'btn-g' }} sm">{{ $s->active ? 'قفل المتجر مؤقتاً' : 'فتح المتجر' }}</button>
        </form>
        @endif
    </article>
    @empty
    <div class="lc-empty">مفيش متاجر لسه. فعّل "المتجر الإلكتروني" لأي فرع من المتاجر.</div>
    @endforelse
</section>
