{{-- أخطاء الفروع: كل خطأ سطر بعدّاد (نفس الخطأ ما يتكررش)، وبيرجع "جديد" لو اتعلّم "اتحل" وحصل تاني --}}
@php $S = ['new' => ['r', 'جديد'], 'seen' => ['y', 'اتشاف'], 'fixed' => ['g', 'اتحل']]; $K = ['server' => 'السيرفر', 'page' => 'صفحة', 'whatsapp' => 'واتساب']; @endphp
<div class="lc-head"><h1>أخطاء الفروع</h1><p>أي خطأ بيحصل في برنامج أي فرع (السيرفر، الصفحات، واتساب) بيوصل هنا مع النبضة: اسم المحل والفرع والنسخة وعدد المرات.</p></div>
<form class="cl-bar" method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
    @foreach (['new' => 'جديد', 'seen' => 'اتشاف', 'fixed' => 'اتحل', 'all' => 'الكل'] as $k => $n)
        <a class="chip {{ $errState === $k ? 'on' : '' }}" href="?s={{ $k }}{{ request('store') ? '&store=' . (int) request('store') : '' }}">{{ $n }} <b class="num">{{ $k === 'all' ? $errCounts->sum() : ($errCounts[$k] ?? 0) }}</b></a>
    @endforeach
    <select name="store" onchange="this.form.submit()" style="height:36px"><option value="">كل الفروع</option>@foreach ($errStores as $s)<option value="{{ $s->id }}" @selected(request('store') == $s->id)>{{ $s->name }}{{ $s->branch_name ? ' · ' . $s->branch_name : '' }}</option>@endforeach</select>
    <input type="hidden" name="s" value="{{ $errState }}">
</form>
<div class="lc-card"><table class="rt">
    <thead><tr><th>المحل</th><th>الخطأ</th><th>النوع</th><th>المرات</th><th>آخر مرة</th><th>النسخة</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    @forelse ($errs as $e)
        <tr><td data-l="المحل"><b>{{ $e->store }}</b>@if ($e->branch_name)<small style="display:block">{{ $e->branch_name }}</small>@endif @if ($e->merchant)<small style="display:block">{{ $e->merchant }}</small>@endif</td>
            <td data-l="الخطأ" style="max-width:520px;white-space:normal;word-break:break-word"><span class="num" style="direction:ltr;unicode-bidi:plaintext;display:block">{{ $e->message }}</span>@if ($e->location)<small class="num" style="display:block;color:#64748b;direction:ltr;unicode-bidi:plaintext">{{ $e->location }}</small>@endif</td>
            <td data-l="النوع">{{ $K[$e->kind] ?? $e->kind }}</td><td data-l="المرات" class="num">{{ $e->hits }}</td>
            <td data-l="آخر مرة" class="num">{{ substr($e->last_at, 0, 16) }}<small style="display:block">أول مرة {{ substr($e->first_at, 0, 16) }}</small></td>
            <td data-l="النسخة" class="num">{{ $e->version }}</td>
            <td data-l="الحالة"><span class="pill {{ $S[$e->status][0] ?? '' }}">{{ $S[$e->status][1] ?? $e->status }}</span></td>
            <td><form method="post" action="{{ $base }}/errors/{{ $e->id }}" style="display:flex;gap:6px">@csrf
                @if ($e->status !== 'seen')<button class="btn-w sm" name="do" value="seen">اتشاف</button>@endif
                @if ($e->status !== 'fixed')<button class="btn-g sm" name="do" value="fixed">اتحل</button>@endif
                <button class="btn-w sm" name="do" value="delete" onclick="return confirm('مسح الخطأ ده؟')" style="color:#b91c1c">مسح</button></form></td></tr>
    @empty
        <tr><td colspan="8" class="lc-empty">مفيش أخطاء {{ $errState === 'new' ? 'جديدة' : '' }} ✔</td></tr>
    @endforelse
    </tbody></table></div>
