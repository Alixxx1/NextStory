<article @class(['pc', 'wide' => $wide ?? false, 'off' => !$it['available']])>
    <a href="/p/{{ $it['id'] }}" class="pc-img">@if ($it['image'])<img src="{{ $it['image'] }}" alt="{{ $it['name'] }}" loading="lazy">@else<span class="ph">{{ mb_substr($it['name'], 0, 1) }}</span>@endif
        <span class="bdgs">@if (!$it['available'])<em class="bdg out">خلصان</em>@elseif ($it['off'])<em class="bdg sale">خصم {{ $it['off'] }}%</em>@endif @if ($it['weight'])<em class="bdg wt">سايب</em>@endif @if ($it['badge'])<em class="bdg hot">{{ $it['badge'] }}</em>@elseif ($it['featured'])<em class="bdg feat">مميز</em>@endif</span></a>
    <div class="pc-body">
        <a href="/p/{{ $it['id'] }}" class="pc-name">{{ $it['name'] }}</a>
        @if ($it['weight'])<div class="price wt"><b>{{ number_format($it['price'] * $it['show'], 2) }} <i>ج.م</i></b><em>{{ \App\Support\WebShop::qty($it['show'], $it['unit']) }}</em></div>
            @if ($it['show'] < 1 || $it['old'])<small class="per">@if ($it['show'] < 1)ال{{ $it['unit'] }} {{ number_format($it['price'], 2) }}@endif @if ($it['old']) <s>{{ number_format($it['old'], 2) }}</s>@endif</small>@endif
        @else<div class="price"><b>{{ number_format($it['price'], 2) }} <i>ج.م</i></b>@if ($it['old'])<s>{{ number_format($it['old'], 2) }}</s>@endif<small>/ {{ $it['unit'] }}</small></div>@endif
        @if ($it['available'])<div class="pc-act" data-act="{{ $it['id'] }}" data-weight="{{ $it['weight'] ? 1 : 0 }}" data-unit="{{ $it['unit'] }}" data-price="{{ $it['price'] }}" data-name="{{ $it['name'] }}"><button class="btn-add" data-add><i class="fa-solid fa-{{ $it['weight'] ? 'scale-balanced' : 'basket-shopping' }}"></i> {{ $it['weight'] ? 'اختار الوزن' : 'أضف للسلة' }}</button></div>
        @else<div class="pc-act"><button class="btn-add" disabled>مش متوفر حالياً</button></div>@endif
    </div>
</article>
