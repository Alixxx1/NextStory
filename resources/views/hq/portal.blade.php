<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<title>لوحة المالك | NextStore HQ</title><meta name="robots" content="noindex"></head>
<body class="lc">
@php
    $pn = $plans->pluck('name', 'key');
    $tabs = ['requests' => ['inbox', 'طلبات التفعيل'], 'merchants' => ['users', 'التجار'], 'stores' => ['shop', 'المتاجر'], 'shops' => ['store', 'المتاجر الإلكترونية'], 'plans' => ['tags', 'الخطط والأسعار'], 'server' => ['server', 'تحليل السيرفر'], 'errors' => ['bug', 'أخطاء الفروع'], 'feedback' => ['lightbulb', 'اقتراحات الفروع'],'releases' => ['download', 'الإصدارات'], 'account' => ['user-gear', 'حسابي']];
    $states = ['active' => ['g', 'نشط'], 'soon' => ['y', 'قرب ينتهي'], 'expired' => ['r', 'منتهي'], 'suspended' => ['r', 'موقوف']];
    $ago = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->locale('ar')->diffForHumans() : 'لم تتم';
    $initial = fn ($n) => mb_substr(trim((string) $n) ?: '؟', 0, 1);
    $stale = fn ($t) => !$t || strtotime($t) < time() - 3600; // فرع ما ظهرش من ساعة
@endphp
<header class="lc-top">
    <a class="lc-brand" href="{{ $base }}/requests"><img class="lc-logo" src="/brand/logo-64.png" alt="NextStore"><div>NextStore HQ<small>لوحة المالك</small></div></a>
    <nav class="lc-nav">
        @foreach ($tabs as $k => [$ic, $n])
        <a href="{{ $base }}/{{ $k }}" class="{{ $tab === $k ? 'on' : '' }}"><i class="fa-solid fa-{{ $ic }}"></i>{{ $n }}@if ($k === 'requests' && $newCount)<span class="lc-badge">{{ $newCount }}</span>@endif</a>
        @endforeach
    </nav>
    <form method="post" action="{{ $base }}/logout" class="lc-user">@csrf<span><i class="fa-solid fa-circle-user"></i> {{ $admin->username ?? 'المالك' }}</span><button class="lc-out"><i class="fa-solid fa-arrow-right-from-bracket"></i> خروج</button></form>
</header>

<main class="lc-wrap">
    @include('license._msg')
    @if (!empty($defaultPass))<div class="lc-msg err"><i class="fa-solid fa-triangle-exclamation"></i><span>باسورد لوحة المالك لسه الافتراضي. غيّره دلوقتي من <a href="{{ $base }}/account">حسابي</a>.</span></div>@endif

    @if (in_array($tab, ['requests', 'stores', 'merchants'], true))
    <section class="kpis">
        @foreach ([['b', 'shop', 'كل المتاجر', $stats['total']], ['g', 'circle-check', 'نشط', $stats['active'] + $stats['soon']], ['y', 'hourglass-half', 'ينتهي خلال 7 أيام', $stats['soon']],
                   ['r', 'circle-xmark', 'منتهي / موقوف', $stats['expired'] + $stats['suspended']], ['b', 'cloud', 'Cloud Pro', $stats['cloud']], ['y', 'inbox', 'طلبات جديدة', $stats['pending']],
                   ['g', 'sack-dollar', 'الدخل الشهري المتوقع', number_format($stats['mrr']) . ' ج']] as [$c, $ic, $t, $v])
        <div class="kpi {{ $c }}"><i class="fa-solid fa-{{ $ic }}"></i><div><span>{{ $t }}</span><b>{{ $v }}</b></div></div>
        @endforeach
    </section>
    @endif

    @if ($tab === 'requests')
    <div class="lc-head">
        <h1>طلبات التفعيل</h1>
        <div class="lc-tools chips" data-filter="#reqs">
            @foreach (['' => 'الكل', 'pending' => 'جديد', 'approved' => 'تمت الموافقة', 'rejected' => 'مرفوض'] as $k => $n)
            <button type="button" class="chip {{ $k === '' ? 'on' : '' }}" data-v="{{ $k }}">{{ $n }} <b>{{ $k === '' ? $rows->count() : $rows->where('status', $k)->count() }}</b></button>
            @endforeach
        </div>
    </div>
    <section class="cards" id="reqs">
        @forelse ($rows as $r)
        <article class="sc {{ $r->status === 'pending' ? 'pending' : '' }}" data-s="{{ $r->status }}">
            <div class="sc-h"><span class="sc-av">{{ $initial($r->store_name) }}</span>
                <div class="sc-t"><b>{{ $r->store_name }}</b><small>{{ $r->owner }} · <span class="num">{{ $r->phone }}</span></small></div>
                @php $parent = ($r->role ?? 'main') === 'client' ? \Illuminate\Support\Facades\DB::table('hq_stores')->where('fingerprint', $r->parent_fp)->first() : null; @endphp
                <span class="pill {{ ($r->role ?? 'main') === 'client' ? 'b' : '' }}">{{ ($r->role ?? 'main') === 'client' ? 'جهاز تابع' : 'جهاز رئيسي' }}</span>
                <span class="pill {{ ['pending' => 'y', 'approved' => 'g', 'rejected' => 'r'][$r->status] ?? '' }}">{{ ['pending' => 'جديد', 'approved' => 'تمت الموافقة', 'rejected' => 'مرفوض'][$r->status] ?? $r->status }}</span>
            </div>
            <div class="sc-meta">
                <div><span>رقم الطلب</span><b class="num">#{{ $r->id }}</b></div>
                <div><span>وقت الطلب</span><b>{{ $ago($r->created_at) }}</b></div>
                <div style="grid-column:1/-1"><span>العنوان</span><b>{{ $r->address ?: '—' }}</b></div>
            </div>
            <details><summary>بصمة الجهاز</summary><code class="fp">{{ $r->fingerprint }}</code></details>
            @if ($r->status === 'pending')
            <div class="sc-act">
                <form method="post" action="{{ $base }}/requests/{{ $r->id }}/approve" class="sc-row">@csrf
                    <select name="plan" aria-label="الخطة">@foreach (['trial', 'monthly', 'yearly', 'lifetime'] as $k)<option value="{{ $k }}" @selected($k === 'monthly')>{{ $pn[$k] ?? $k }}</option>@endforeach</select>
                    <select name="tier" aria-label="الباقة" class="only-main"><option value="local_pos">Local POS</option><option value="cloud_pro">Cloud Pro</option></select>
                </div><div class="sc-row">
                    @if (($r->role ?? 'main') === 'client')
                    <span class="lc-msg {{ $parent ? 'ok' : 'err' }}" style="flex:1">{{ $parent ? 'كاشير تابع لفرع: ' . ($parent->branch_name ?: $parent->name) : 'الجهاز الرئيسي بتاعه مش متسجل' }}</span>
                    @if ($parent)<button class="btn-g"><i class="fa-solid fa-check"></i> تفعيل الجهاز</button>@endif
                    @else
                    @php $guess = \App\Support\Hq::guessMerchant($r->phone); @endphp
                    <select name="attach" aria-label="نوع الجهاز" onchange="this.form.querySelectorAll('.only-main').forEach(x => x.hidden = !!this.value)" style="flex-basis:100%">
                        <option value="">جهاز رئيسي (فرع لوحده)</option>
                        @foreach ($branches as $b)<option value="{{ $b->id }}" @selected(false)>كاشير تابع لـ {{ $b->merchant ?: '—' }} ← {{ $b->branch_name ?: $b->name }}</option>@endforeach
                    </select>
                    <select name="merchant_id" aria-label="التاجر" class="only-main"><option value="">تاجر جديد: {{ $r->owner }}</option>@foreach ($merchants as $m)<option value="{{ $m->id }}" @selected($guess === (int) $m->id)>فرع لـ {{ $m->name }} ({{ $m->phone }})</option>@endforeach</select>
                    <input name="branch" value="{{ $r->store_name }}" aria-label="اسم الفرع" placeholder="اسم الفرع" class="only-main">
                    <button class="btn-g"><i class="fa-solid fa-check"></i> تفعيل</button>
                    @endif
                </form>
                <form method="post" action="{{ $base }}/requests/{{ $r->id }}/reject" class="sc-row" onsubmit="return confirm('رفض طلب {{ addslashes($r->store_name) }}؟')">@csrf<button class="btn-r sm"><i class="fa-solid fa-xmark"></i> رفض الطلب</button></form>
            </div>
            @endif
        </article>
        @empty
        <div class="lc-card"><div class="lc-empty"><i class="fa-solid fa-inbox"></i> لا توجد طلبات تفعيل.</div></div>
        @endforelse
    </section>

    @elseif ($tab === 'stores')
    <div class="lc-head">
        <h1>المتاجر</h1>
        <div class="lc-tools">
            <label class="search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="q" placeholder="اسم المتجر أو التليفون أو المالك"></label>
            <div class="chips" data-filter="#stores">
                <button type="button" class="chip on" data-v="">الكل <b>{{ $stats['total'] }}</b></button>
                @foreach ($states as $k => [$c, $n])<button type="button" class="chip" data-v="{{ $k }}">{{ $n }} <b>{{ $stats[$k] }}</b></button>@endforeach
            </div>
        </div>
    </div>
    <section class="cards" id="stores">
        @forelse ($rows as $s)
        @php
            $k = \App\Http\Controllers\Admin\HqPortalController::state($s);
            $days = $s->expires_at ? (int) floor((strtotime($s->expires_at) - time()) / 86400) : null;
        @endphp
        <article class="sc" data-s="{{ $k }}" data-q="{{ mb_strtolower($s->name . ' ' . $s->owner . ' ' . $s->phone) }}">
            <div class="sc-h"><span class="sc-av">{{ $initial($s->name) }}</span>
                <div class="sc-t"><b>{{ $s->name }}</b><small>{{ $s->owner ?: '—' }} · <span class="num">{{ $s->phone ?: '—' }}</span></small></div>
                <span class="pill {{ $states[$k][0] }}">{{ $states[$k][1] }}</span>
            </div>
            <div class="sc-meta">
                <div><span>الخطة</span><b>{{ $pn[$s->plan] ?? $s->plan }}</b></div>
                @php $cl = \App\Support\Hq::addon($s, 'cloud'); $ws = \App\Support\Hq::addon($s, 'website'); @endphp
                <div><span>الاشتراكات</span><b><span class="pill">البرنامج</span>
                    @if ($s->tier === 'cloud_pro')<span class="pill {{ $cl ? 'b' : 'r' }}">Cloud Pro {{ $cl ? '✓' : 'خلص' }}</span>@endif
                    @if ($s->website)<span class="pill {{ $ws ? 'g' : 'r' }}">الموقع {{ $ws ? '✓' : 'خلص' }}</span>@endif</b></div>
                <div><span>ينتهي</span><b class="num">{{ $s->expires_at ? substr($s->expires_at, 0, 10) : 'بلا انتهاء' }}</b>
                    @if ($days !== null)<span class="sc-left {{ $days < 0 ? 'r' : ($days <= 7 ? 'y' : 'g') }}">{{ $days < 0 ? 'منتهي من ' . abs($days) . ' يوم' : 'باقي ' . $days . ' يوم' }}</span>@endif</div>
                <div><span>آخر ظهور / مزامنة</span><b>{{ $ago($s->last_seen_at ?? $s->last_sync_at) }}</b></div>
            </div>
            <details><summary>بيانات الربط</summary>
                @if ($s->store_uuid)<div style="margin-top:6px">كود المتجر (Cloud)</div><code class="fp">{{ $s->store_uuid }}</code>@endif
                <div style="margin-top:6px">api_token</div><code class="fp">{{ $s->api_token ?: '—' }}</code>
                <div style="margin-top:6px">البصمة</div><code class="fp">{{ $s->fingerprint }}</code>
                <form method="post" action="{{ $base }}/stores/{{ $s->id }}" class="sc-row" style="margin-top:8px">@csrf
                    <select name="merchant_id" aria-label="التاجر">@foreach ($merchants as $m)<option value="{{ $m->id }}" @selected($m->id == $s->merchant_id)>{{ $m->name }}</option>@endforeach</select>
                    <input name="branch_name" value="{{ $s->branch_name }}" placeholder="اسم الفرع" aria-label="اسم الفرع">
                    <button class="btn-w sm" name="do" value="branch">حفظ التاجر والفرع</button>
                </form>
            </details>
            <form method="post" action="{{ $base }}/stores/{{ $s->id }}" class="sc-act">@csrf
                <div class="sc-row">
                    <select name="plan" aria-label="مدة التجديد"><option value="monthly">شهري</option><option value="yearly">سنوي</option><option value="lifetime">مدى الحياة</option></select>
                    <button class="btn-g" name="do" value="renew"><i class="fa-solid fa-rotate"></i> تجديد</button>
                </div>
                <div class="sc-row">
                    <input type="date" name="expires_at" class="num" aria-label="تاريخ الانتهاء" value="{{ $s->expires_at ? substr($s->expires_at, 0, 10) : '' }}">
                    <button class="btn-w" name="do" value="expiry"><i class="fa-regular fa-calendar"></i> ضبط الانتهاء</button>
                </div>
                <div class="sc-row">
                </div>
                @foreach (['cloud' => ['Cloud Pro (شهري)', $s->tier === 'cloud_pro', $s->cloud_until], 'website' => ['المتجر الإلكتروني', (bool) $s->website, $s->website_until]] as $ak => [$an, $aon, $auntil])
                <div class="sc-row">
                    <b style="font-size:12.5px;min-width:130px">{{ $an }}</b>
                    <small class="num" style="flex:1">{{ $aon ? ($auntil ? 'لحد ' . substr($auntil, 0, 10) : 'بلا انتهاء') : 'مش مشترك' }}</small>
                    <select name="{{ $ak }}_months" aria-label="المدة" onchange="this.form.months.value = this.value">@foreach ([1 => 'شهر', 3 => '3 شهور', 6 => '6 شهور', 12 => 'سنة'] as $mv => $ml)<option value="{{ $mv }}">{{ $ml }}</option>@endforeach @if ($aon)<option value="0">إلغاء الاشتراك</option>@endif</select>
                    <button class="btn-w sm" name="do" value="{{ $ak }}" onclick="this.form.months.value = this.form.{{ $ak }}_months.value">{{ $aon ? 'تجديد' : 'تفعيل' }}</button>
                </div>
                @endforeach
                <input type="hidden" name="months" value="1">
                <div class="sc-row">
                    <button class="btn-w sm" type="button" data-copy="{{ \App\Support\Hq::code($s) }}"><i class="fa-regular fa-copy"></i> نسخ كود التفعيل</button>
                    @if ($s->tier === 'cloud_pro')<button class="btn-w sm" name="do" value="rotate" onclick="return confirm('تغيير مفتاح المزامنة لـ {{ addslashes($s->name) }}؟ استخدمه لو شاكك إن المفتاح اتسرق. الجهاز الرئيسي هياخد الجديد لوحده.')"><i class="fa-solid fa-key"></i> تغيير مفتاح المزامنة</button>@endif
                    <button class="{{ $s->status === 'suspended' ? 'btn-g' : 'btn-r' }} sm" name="do" value="{{ $s->status === 'suspended' ? 'resume' : 'suspend' }}" style="margin-inline-start:auto"
                        @if ($s->status !== 'suspended') onclick="return confirm('إيقاف {{ addslashes($s->name) }}؟ البرنامج هيتقفل عنده.')" @endif>
                        <i class="fa-solid fa-{{ $s->status === 'suspended' ? 'play' : 'ban' }}"></i> {{ $s->status === 'suspended' ? 'تشغيل' : 'إيقاف' }}</button>
                </div>
            </form>
        </article>
        @empty
        <div class="lc-card"><div class="lc-empty"><i class="fa-solid fa-shop"></i> لا توجد متاجر بعد. المتاجر بتظهر هنا بعد الموافقة على طلب التفعيل.</div></div>
        @endforelse
        <div class="lc-card" id="noHit" hidden><div class="lc-empty">مفيش متاجر مطابقة.</div></div>
    </section>

    @elseif ($tab === 'merchants')
    <div class="lc-head">
        <h1>التجار</h1>
        <div class="lc-tools"><label class="search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="q" placeholder="اسم التاجر أو التليفون أو الفرع"></label><div class="chips" data-filter="#merchants"><button type="button" class="chip on" data-v="">الكل <b>{{ $rows->count() }}</b></button><button type="button" class="chip" data-v="warn">فيه فرع مختفي <b>{{ $rows->filter(fn ($m) => $m->branches->contains(fn ($b) => $stale($b->last_seen_at)))->count() }}</b></button></div></div>
    </div>
    <section class="cards wide" id="merchants">
        @forelse ($rows as $m)
        @php $warn = $m->branches->contains(fn ($b) => $stale($b->last_seen_at)); @endphp
        <article class="sc" data-s="{{ $warn ? 'warn' : '' }}" data-q="{{ mb_strtolower($m->name . ' ' . $m->phone . ' ' . $m->branches->pluck('branch_name')->implode(' ')) }}">
            <div class="sc-h"><span class="sc-av">{{ $initial($m->name) }}</span>
                <div class="sc-t"><b>{{ $m->name }}</b><small><span class="num">{{ $m->phone ?: '—' }}</span> · {{ $m->branches->count() }} فرع · {{ $m->branches->sum(fn ($b) => $b->devices->count()) }} جهاز</small></div>
                @if ($warn)<span class="pill r">فرع مختفي</span>@endif
            </div>
            @foreach ($m->branches as $b)
            @php $k = \App\Http\Controllers\Admin\HqPortalController::state($b); @endphp
            <div class="br">
                <div class="br-h"><b>{{ $b->branch_name ?: $b->name }}</b>
                    <span class="pill {{ $states[$k][0] }}">{{ $states[$k][1] }}</span>
                    <span class="pill {{ $b->tier === 'cloud_pro' ? 'b' : '' }}">{{ \App\Support\License::TIERS[$b->tier] ?? $b->tier }}</span>
                    @if ($b->app_version)<span class="pill num">v{{ $b->app_version }}</span>@endif
                </div>
                <div class="sc-meta">
                    <div><span>آخر ظهور</span><b class="{{ $stale($b->last_seen_at) ? 'txt-r' : '' }}">{{ $ago($b->last_seen_at) }}</b></div>
                    <div><span>آخر رفع للسحابة</span><b>{{ $b->tier === 'cloud_pro' ? $ago($b->last_sync_at) : '—' }}</b>@if ($b->synced_until)<small class="num">الداتا لحد {{ substr($b->synced_until, 0, 16) }}</small>@endif</div>
                    <div><span>ينتهي</span><b class="num">{{ $b->expires_at ? substr($b->expires_at, 0, 10) : 'بلا انتهاء' }}</b></div>
                </div>
                <table class="rt dev"><thead><tr><th>الجهاز</th><th>المستخدم / الاسم</th><th>IP</th><th>آخر ظهور</th><th>الترخيص</th></tr></thead><tbody>
                    @forelse ($b->devices as $d)
                    <tr><td data-l="الجهاز">{{ $d->role === 'master' ? 'رئيسي' : 'تابع' }}</td><td data-l="الاسم">{{ $d->name }}@if ($d->dup_at && strtotime($d->dup_at) > time() - 7 * 86400)<br><span class="pill r" title="نفس ترخيص الجهاز ده شغال من أكتر من جهاز في نفس الوقت">شغال من أكتر من جهاز: <span class="num">{{ $d->dup_ips }}</span></span>@endif</td><td data-l="IP" class="num">{{ $d->ip ?: '—' }}</td><td data-l="آخر ظهور" class="{{ $stale($d->last_seen_at) ? 'txt-r' : '' }}">{{ $ago($d->last_seen_at) }}</td>
                        <td data-l="الترخيص">@if ($d->role === 'master')<span class="pill">ترخيص الفرع</span>@elseif ($d->plan)
                            <span class="pill {{ ['active' => 'g', 'suspended' => 'r', 'removed' => 'r'][$d->status] ?? '' }}">{{ ['active' => 'شغال', 'suspended' => 'موقوف', 'removed' => 'محذوف'][$d->status] ?? $d->status }}</span>
                            <small class="num">{{ $d->expires_at ? substr($d->expires_at, 0, 10) : 'بلا انتهاء' }}</small>
                            <form method="post" action="{{ $base }}/devices/{{ $d->id }}" class="sc-row" style="margin-top:4px">@csrf
                                <select name="plan" aria-label="المدة">@foreach (['monthly', 'yearly', 'lifetime'] as $k)<option value="{{ $k }}">{{ $pn[$k] ?? $k }}</option>@endforeach</select>
                                <button name="do" value="renew" class="btn-w sm">تجديد</button>
                                <button name="do" value="{{ $d->status === 'active' ? 'suspend' : 'resume' }}" class="btn-w sm">{{ $d->status === 'active' ? 'إيقاف' : 'تشغيل' }}</button>
                            </form>
                        @else<small>مش متفعّل (نسخة قديمة)</small>@endif</td></tr>
                    @empty<tr><td colspan="5">لسه ما بعتش نبضة</td></tr>@endforelse
                </tbody></table>
            </div>
            @endforeach
            @php $acc = $accounts[$m->id] ?? null; @endphp
            <details {{ $acc ? '' : 'open' }}><summary>حساب الموقع (Cloud Pro) {!! $acc ? '· <span class="num">' . e($acc->username) . '</span>' : '· <b class="txt-r">مفيش حساب</b>' !!}</summary>
                <form method="post" action="{{ $base }}/merchants/{{ $m->id }}/account" class="sc-row" style="margin-top:8px">@csrf
                    <input name="username" value="{{ $acc->username ?? '' }}" required minlength="3" placeholder="اسم المستخدم" class="num" aria-label="اسم المستخدم" autocomplete="off">
                    <input name="password" type="text" {{ $acc ? '' : 'required' }} minlength="6" placeholder="{{ $acc ? 'باسورد جديد (اختياري)' : 'الباسورد' }}" class="num" aria-label="الباسورد" autocomplete="off">
                    <button class="btn-g sm">حفظ</button>
                </form>
                <small>الدخول من <span class="num">/cloud</span>@if ($acc) · آخر دخول {{ $ago($acc->last_login_at) }}@endif</small>
            </details>
            <details><summary>تعديل بيانات التاجر</summary>
                <form method="post" action="{{ $base }}/merchants/{{ $m->id }}" class="sc-row" style="margin-top:8px">@csrf
                    <input name="name" value="{{ $m->name }}" required aria-label="الاسم"><input name="phone" value="{{ $m->phone }}" class="num" aria-label="التليفون"><input name="note" value="{{ $m->note }}" placeholder="ملاحظة" aria-label="ملاحظة">
                    <button class="btn-w sm">حفظ</button>
                </form>
            </details>
            <details><summary class="txt-r">حذف التاجر نهائياً</summary>
                <form method="post" action="{{ $base }}/merchants/{{ $m->id }}/delete" class="sc-row" style="margin-top:8px" onsubmit="return confirm('هيتحذف التاجر وكل فروعه وأجهزته وطلبات التفعيل وداتا الموقع. متأكد؟')">@csrf
                    <input name="confirm" required placeholder="اكتب اسم التاجر للتأكيد: {{ $m->name }}" aria-label="تأكيد الحذف">
                    <button class="btn-w sm" style="color:#b91c1c;border-color:#fecaca">حذف</button>
                </form>
                <small>الأجهزة بتفضل شغالة بترخيصها لحد ما يتشال من عليها، وبعدها بتطلب تفعيل جديد يظهر هنا.</small>
            </details>
        </article>
        @empty
        <div class="lc-card"><div class="lc-empty"><i class="fa-solid fa-users"></i> لا يوجد تجار بعد.</div></div>
        @endforelse
        <div class="lc-card" id="noHit" hidden><div class="lc-empty">مفيش تجار مطابقين.</div></div>
    </section>

    @elseif ($tab === 'server')
    @include('hq.server')

    @elseif ($tab === 'shops')
    @include('hq.shops')

    @elseif ($tab === 'releases')
    @include('hq.releases')

    @elseif ($tab === 'errors')
    @include('hq.errors')
    @elseif ($tab === 'feedback')
    @include('hq.feedback')

    @elseif ($tab === 'plans')
    <div class="lc-head"><h1>الخطط والأسعار</h1><p>الأسعار دي بتظهر في طلبات التفعيل وبتتحسب في الدخل الشهري المتوقع.</p></div>
    <form class="lc-card" method="post" action="{{ $base }}/plans">@csrf
        <h2><i class="fa-solid fa-tags"></i> الخطط</h2>
        <table class="rt">
            <thead><tr><th>الكود</th><th>الاسم</th><th>المدة</th><th>السعر (ج)</th></tr></thead>
            <tbody>
            @foreach ($plans as $p)
            <tr><td data-l="الكود" class="num">{{ $p->key }}</td>
                <td data-l="الاسم"><input name="p[{{ $p->key }}][name]" value="{{ $p->name }}" required></td>
                <td data-l="المدة">{{ $p->days ? $p->days . ' يوم' : 'بلا انتهاء' }}</td>
                <td data-l="السعر (ج)"><input name="p[{{ $p->key }}][price]" value="{{ $p->price + 0 }}" type="number" step="0.01" min="0" class="num" style="max-width:140px"></td></tr>
            @endforeach
            </tbody>
        </table>
        <div class="lc-body" style="border-top:1px solid var(--soft)"><button class="btn-g" style="justify-self:start"><i class="fa-solid fa-floppy-disk"></i> حفظ الأسعار</button></div>
    </form>

    @else
    <div class="lc-head"><h1>حسابي</h1><p>بيانات دخول لوحة المالك.</p></div>
    <form class="lc-card" method="post" action="{{ $base }}/account" style="max-width:480px;width:100%">@csrf
        <h2><i class="fa-solid fa-user-gear"></i> بيانات الدخول</h2>
        <div class="lc-body">
            <label>الإيميل<input name="email" type="email" value="{{ $admin->email }}" required class="num"></label>
            <label>اسم المستخدم<input name="username" value="{{ $admin->username }}" required></label>
            <label>كلمة مرور جديدة (سيبها فاضية لو مش هتغيرها)<input name="password" type="password" minlength="8" autocomplete="new-password"></label>
            <button class="btn-g" style="justify-self:start"><i class="fa-solid fa-floppy-disk"></i> حفظ</button>
        </div>
    </form>
    @endif
</main>

<script>
(() => {
    // فلترة الكروت بالحالة (chips) + البحث في المتاجر
    const q = document.getElementById('q');
    document.querySelectorAll('[data-filter]').forEach(bar => {
        const list = document.querySelector(bar.dataset.filter);
        const apply = () => {
            const v = bar.querySelector('.chip.on')?.dataset.v || '', s = (q?.value || '').trim().toLowerCase();
            let n = 0;
            list.querySelectorAll('.sc').forEach(c => { const ok = (!v || c.dataset.s === v) && (!s || (c.dataset.q || '').includes(s)); c.hidden = !ok; n += ok; });
            const none = document.getElementById('noHit'); if (none) none.hidden = n > 0 || !list.querySelector('.sc');
        };
        bar.addEventListener('click', e => { const b = e.target.closest('.chip'); if (!b) return; bar.querySelectorAll('.chip').forEach(x => x.classList.toggle('on', x === b)); apply(); });
        q?.addEventListener('input', apply);
    });
    // نسخ كود التفعيل (ولو النسخ مش متاح على http يظهر للنسخ اليدوي)
    document.addEventListener('click', async e => {
        const b = e.target.closest('[data-copy]'); if (!b) return;
        try { await navigator.clipboard.writeText(b.dataset.copy); const t = b.innerHTML; b.innerHTML = '<i class="fa-solid fa-check"></i> اتنسخ'; setTimeout(() => b.innerHTML = t, 1500); }
        catch (err) { prompt('كود التفعيل', b.dataset.copy); }
    });
})();
</script>
</body></html>
