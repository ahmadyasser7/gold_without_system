<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تقرير اليوم — {{ $report['date'] }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Cairo', sans-serif; color: #1F2937; font-size: 12px; margin: 0; padding: 16px; }
        h1 { font-size: 20px; margin: 0 0 2px; color: #7F1D2D; }
        .sub { color: #6B7280; margin-bottom: 14px; }
        .cards { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-bottom: 14px; }
        .card { border: 1px solid #D1D5DB; border-radius: 8px; padding: 8px 10px; }
        .card small { display: block; color: #6B7280; font-size: 10.5px; }
        .card b { font-size: 15px; }
        h2 { font-size: 13px; margin: 14px 0 4px; border-bottom: 2px solid #7F1D2D; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #D1D5DB; padding: 4px 7px; text-align: right; }
        th { background: #F3F4F6; font-size: 11px; }
        td.n, th.n { text-align: left; font-variant-numeric: tabular-nums; }
        tfoot td { font-weight: 800; background: #F9FAFB; }
        .note { font-size: 11px; color: #92400E; margin: 3px 0; }
        .empty { color: #9CA3AF; text-align: center; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
@php
    $t = $report['totals'];
    $methods = \App\Services\DailyActivityReportService::METHOD_LABELS;
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<h1>تقرير اليوم</h1>
<div class="sub">{{ \Illuminate\Support\Carbon::parse($report['date'])->locale('ar')->dayName.' '.\Illuminate\Support\Carbon::parse($report['date'])->format('Y/m/d') }}@if (! empty($setting?->company_name)) — {{ $setting->company_name }}@endif</div>

<div class="cards" style="grid-template-columns: repeat({{ $report['with_purchases'] ? 5 : 4 }}, 1fr)">
    <div class="card"><small>المبيعات (صافي بعد المرتجع)</small><b>{{ $fmt($t['net_sales']) }}</b></div>
    @if ($report['with_purchases'])
        <div class="card"><small>المشتريات</small><b>{{ $fmt($t['purchases']) }}</b></div>
    @endif
    <div class="card"><small>المقبوض</small><b>{{ $fmt($t['receipts']) }}</b></div>
    <div class="card"><small>المصروف</small><b>{{ $fmt($t['payments']) }}</b></div>
    <div class="card"><small>صافي حركة النقد</small><b>{{ $fmt($t['net_cash']) }}</b></div>
</div>

<h2>المبيعات ({{ $report['sales']->count() }})</h2>
<table>
    <thead><tr><th>الفاتورة</th><th>العميل</th><th>الدفع</th><th class="n">قبل الضريبة</th><th class="n">الضريبة</th><th class="n">الإجمالي</th></tr></thead>
    <tbody>
        @forelse ($report['sales'] as $x)
            <tr><td>{{ $x->invoice_no }}</td><td>{{ $x->partyName() }}</td><td>{{ $x->report_payment['label'] }}@if ($x->report_payment['detail'])<br><small>{{ $x->report_payment['detail'] }}</small>@endif</td><td class="n">{{ $fmt($x->subtotal) }}</td><td class="n">{{ $fmt($x->tax) }}</td><td class="n">{{ $fmt($x->total) }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">لا مبيعات</td></tr>
        @endforelse
    </tbody>
    @if ($report['sales']->isNotEmpty())
        <tfoot><tr><td colspan="5">إجمالي المبيعات</td><td class="n">{{ $fmt($t['sales']) }}</td></tr></tfoot>
    @endif
</table>
@if ($report['sales_returns']->isNotEmpty())
    <div class="note">مرتجعات المبيعات ({{ $report['sales_returns']->count() }}): {{ $fmt($t['sales_returns']) }} —
        @foreach ($report['sales_returns'] as $ret){{ $ret->return_no }} ({{ $fmt($ret->report_amount) }})@if (! $loop->last)، @endif @endforeach
    </div>
@endif

@if ($report['with_purchases'])
    <h2>المشتريات ({{ $report['purchases']->count() }})</h2>
    <table>
        <thead><tr><th>الفاتورة</th><th>الجهة</th><th>الدفع</th><th class="n">قبل الضريبة</th><th class="n">الضريبة</th><th class="n">الإجمالي</th></tr></thead>
        <tbody>
            @forelse ($report['purchases'] as $x)
                <tr><td>{{ $x->invoice_no }}</td><td>{{ $x->partyName() }}</td><td>{{ $x->report_payment['label'] }}@if ($x->report_payment['detail'])<br><small>{{ $x->report_payment['detail'] }}</small>@endif</td><td class="n">{{ $fmt($x->subtotal) }}</td><td class="n">{{ $fmt($x->tax_amount) }}</td><td class="n">{{ $fmt($x->total) }}</td></tr>
            @empty
                <tr><td colspan="6" class="empty">لا مشتريات</td></tr>
            @endforelse
        </tbody>
        @if ($report['purchases']->isNotEmpty())
            <tfoot><tr><td colspan="5">إجمالي المشتريات</td><td class="n">{{ $fmt($t['purchases']) }}</td></tr></tfoot>
        @endif
    </table>
    @if ($report['purchase_returns']->isNotEmpty())
        <div class="note">مرتجعات المشتريات ({{ $report['purchase_returns']->count() }}):
            @foreach ($report['purchase_returns'] as $ret){{ $ret->return_no }}@if (! $loop->last)، @endif @endforeach
        </div>
    @endif
@endif

@foreach ([['receipts', 'سندات القبض', $t['receipts'], $report['receipts_by_method']], ['payments', 'سندات الصرف', $t['payments'], $report['payments_by_method']]] as [$key, $title, $total, $by])
    <h2>{{ $title }} ({{ $report[$key]->count() }})
        @foreach ($by as $m)<span style="font-weight:600;font-size:11px;color:#6B7280"> — {{ $m['label'] }}: {{ $fmt($m['total']) }}</span>@endforeach
    </h2>
    <table>
        <thead><tr><th>السند</th><th>الجهة</th><th>الدفع</th><th class="n">المبلغ</th></tr></thead>
        <tbody>
            @forelse ($report[$key] as $x)
                <tr><td>{{ $x->voucher_no }}</td><td>{{ \App\Services\DailyActivityReportService::voucherParty($x) }}</td><td>{{ $methods[$x->method] ?? $x->method }}</td><td class="n">{{ $fmt($x->amount) }}</td></tr>
            @empty
                <tr><td colspan="4" class="empty">لا سندات</td></tr>
            @endforelse
        </tbody>
        @if ($report[$key]->isNotEmpty())
            <tfoot><tr><td colspan="3">الإجمالي</td><td class="n">{{ $fmt($total) }}</td></tr></tfoot>
        @endif
    </table>
@endforeach

<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
</body>
</html>
