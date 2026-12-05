@php $i = $st['info']; $m = fn ($v) => number_format((float) $v, 2, '.', ','); @endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>كشف حساب موحّد | NextStore</title>
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        body { margin: 0; }
        .n { font-family: Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .ps-wrap { padding: 0 12px 16px; display: grid; gap: 12px; }
        .ps-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
        .ps-k { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; }
        .ps-k span { display: block; color: #64748b; font-weight: 700; font-size: 12.5px; }
        .ps-k b { font-size: 20px; color: #17283d; }
        .ps-k.net { border: 2px solid #17283d; }
        .ps-k small { display: block; color: #64748b; font-weight: 700; }
        .d { color: #b91c1c !important; } .c { color: #119744 !important; }
        .ps-t { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #cbd5e1; font-size: 13.5px; }
        .ps-t th { background: #e9edf2; color: #475569; font-weight: 800; padding: 8px; text-align: start; position: sticky; top: 0; }
        .ps-t td { padding: 7px 8px; border-bottom: 1px solid #eef2f6; font-weight: 700; }
        .ps-t tr.note td { color: #64748b; font-style: italic; }
        .ps-t tfoot td { background: #f8fafc; font-weight: 800; }
        @media print { .ns-header .ms-auto, .no-print { display: none !important; } body { background: #fff; } .ps-t th { position: static; } }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
<div class="ns-header">
    <h1><i class="fas fa-file-invoice-dollar"></i> كشف حساب موحّد: {{ $i['customer']['name'] ?? '' }}</h1>
    <div class="ms-auto d-flex gap-2">
        <button class="ns-action-btn" onclick="print()"><i class="fas fa-print"></i> طباعة</button>
        <button class="ns-action-btn" id="btnExit"><i class="fas fa-sign-out-alt"></i> خروج (Esc)</button>
    </div>
</div>
<div class="ps-wrap">
    <div class="ps-kpis">
        <div class="ps-k"><span>حسابه كعميل #<span class="n">{{ $i['customer']['code'] ?? '' }}</span></span><b class="n {{ ($i['customer']['balance'] ?? 0) > 0 ? 'c' : (($i['customer']['balance'] ?? 0) < 0 ? 'd' : '') }}">{{ $m(abs($i['customer']['balance'] ?? 0)) }}</b><small>{{ ($i['customer']['balance'] ?? 0) > 0 ? 'عليه لك' : (($i['customer']['balance'] ?? 0) < 0 ? 'ليه عندك' : 'خالص') }}</small></div>
        <div class="ps-k"><span>حسابه كمورد #<span class="n">{{ $i['supplier']['code'] ?? '' }}</span></span><b class="n {{ ($i['supplier']['balance'] ?? 0) > 0 ? 'd' : (($i['supplier']['balance'] ?? 0) < 0 ? 'c' : '') }}">{{ $m(abs($i['supplier']['balance'] ?? 0)) }}</b><small>{{ ($i['supplier']['balance'] ?? 0) > 0 ? 'ليه عندك' : (($i['supplier']['balance'] ?? 0) < 0 ? 'عليه لك' : 'خالص') }}</small></div>
        <div class="ps-k net"><span>الصافي</span><b class="n {{ $st['net'] > 0 ? 'c' : ($st['net'] < 0 ? 'd' : '') }}">{{ $m(abs($st['net'])) }}</b><small>{{ $st['net_label'] === 'خالص' ? 'خالص' : (abs($st['net']) < 0.005 ? '' : ($st['net'] > 0 ? 'عليه لك' : 'ليه عندك')) }}</small></div>
    </div>
    <table class="ps-t">
        <thead><tr><th>التاريخ</th><th>البيان</th><th>المرجع</th><th>عليه</th><th>له</th><th>الرصيد</th></tr></thead>
        <tbody>
            <tr><td class="n">—</td><td>رصيد أول المدة (العميل − المورد)</td><td></td><td></td><td></td><td class="n {{ $st['opening'] > 0 ? 'c' : ($st['opening'] < 0 ? 'd' : '') }}">{{ $m(abs($st['opening'])) }}</td></tr>
            @forelse ($st['rows'] as $r)
                <tr class="{{ !empty($r['note']) ? 'note' : '' }}"><td class="n">{{ str_replace('-', '/', $r['date']) }}</td><td>{{ $r['text'] }}</td><td class="n">{{ $r['ref'] }}</td>
                    <td class="n">{{ $r['debit'] ? $m($r['debit']) : '' }}</td><td class="n">{{ $r['credit'] ? $m($r['credit']) : '' }}</td>
                    <td class="n {{ $r['balance'] > 0 ? 'c' : ($r['balance'] < 0 ? 'd' : '') }}">{{ $m(abs($r['balance'])) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">مفيش حركات لسه</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3">الإجمالي</td><td class="n">{{ $m(collect($st['rows'])->sum('debit')) }}</td><td class="n">{{ $m(collect($st['rows'])->sum('credit')) }}</td><td class="n {{ $st['net'] > 0 ? 'c' : ($st['net'] < 0 ? 'd' : '') }}">{{ $m(abs($st['net'])) }}</td></tr></tfoot>
    </table>
    <small class="text-muted fw-bold no-print">الرصيد بالأخضر = عليه لك، وبالأحمر = ليه عندك. "عليه" = حاجة زوّدت اللي عليه (بيع له / دفعنا له)، و"له" = حاجة قللته (شرا منه / دفع لنا).</small>
</div>
<script>document.getElementById('btnExit').onclick = () => (window.NextStoreNav ? NextStoreNav.requestClose() : history.back());</script>
<script src="/js/nextstore-nav.js"></script>
<script src="/js/nextstore-alerts.js"></script>
</body>
</html>
