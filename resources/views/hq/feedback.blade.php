{{-- اقتراحات ومشاكل الفروع: بتتكتب من نافذة "حول" في البرنامج وبتوصل مع النبضة --}}
@php $S = ['new' => ['r', 'جديد'], 'seen' => ['y', 'اتشاف'], 'done' => ['g', 'اتعمل']]; $T = ['idea' => ['b', 'اقتراح ميزة'], 'bug' => ['r', 'مشكلة']]; @endphp
<div class="lc-head"><h1>اقتراحات الفروع</h1><p>اللي الفروع بتكتبه في نافذة "حول" في البرنامج (ميزة عايزينها أو مشكلة مضايقاهم): المحل والفرع واسم اللي كتب ورقمه لو سابه.</p></div>
<form class="cl-bar" method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
    @foreach (['new' => 'جديد', 'seen' => 'اتشاف', 'done' => 'اتعمل', 'all' => 'الكل'] as $k => $n)
        <a class="chip {{ $fbState === $k ? 'on' : '' }}" href="?s={{ $k }}{{ $fbType ? '&t=' . $fbType : '' }}">{{ $n }} <b class="num">{{ $k === 'all' ? $fbCounts->sum() : ($fbCounts[$k] ?? 0) }}</b></a>
    @endforeach
    <select name="t" onchange="this.form.submit()" style="height:36px"><option value="">اقتراحات ومشاكل</option><option value="idea" @selected($fbType === 'idea')>اقتراحات بس</option><option value="bug" @selected($fbType === 'bug')>مشاكل بس</option></select>
    <input type="hidden" name="s" value="{{ $fbState }}">
</form>
<div class="lc-card"><table class="rt">
    <thead><tr><th>المحل</th><th>النوع</th><th>الرسالة</th><th>كتبها</th><th>الوقت</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    @forelse ($fbs as $f)
        <tr><td data-l="المحل"><b>{{ $f->store }}</b>@if ($f->branch_name)<small style="display:block">{{ $f->branch_name }}</small>@endif @if ($f->merchant)<small style="display:block">{{ $f->merchant }}</small>@endif</td>
            <td data-l="النوع"><span class="pill {{ $T[$f->type][0] ?? '' }}">{{ $T[$f->type][1] ?? $f->type }}</span></td>
            <td data-l="الرسالة" style="max-width:520px;white-space:pre-wrap;word-break:break-word;unicode-bidi:plaintext">{{ $f->message }}</td>
            <td data-l="كتبها">{{ $f->by_name ?: '—' }}@php $ph = $f->phone ?: $f->merchant_phone; @endphp
                @if ($ph)<a class="num" style="display:block" href="https://wa.me/{{ preg_replace('/^0/', '20', preg_replace('/\D/', '', $ph)) }}" target="_blank" rel="noopener noreferrer">{{ $ph }}</a>@endif</td>
            <td data-l="الوقت" class="num">{{ substr($f->sent_at ?? $f->created_at, 0, 16) }}<small style="display:block">نسخة {{ $f->version }}</small></td>
            <td data-l="الحالة"><span class="pill {{ $S[$f->status][0] ?? '' }}">{{ $S[$f->status][1] ?? $f->status }}</span></td>
            <td><form method="post" action="{{ $base }}/feedback/{{ $f->id }}" style="display:flex;gap:6px">@csrf
                @if ($f->status !== 'seen')<button class="btn-w sm" name="do" value="seen">اتشاف</button>@endif
                @if ($f->status !== 'done')<button class="btn-g sm" name="do" value="done">اتعمل</button>@endif
                <button class="btn-w sm" name="do" value="delete" onclick="return confirm('مسح الرسالة دي؟')" style="color:#b91c1c">مسح</button></form></td></tr>
    @empty
        <tr><td colspan="7" class="lc-empty">مفيش رسايل {{ $fbState === 'new' ? 'جديدة' : '' }}</td></tr>
    @endforelse
    </tbody></table></div>
