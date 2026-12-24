@extends('v2.layouts.gk')
{{-- V2 · شجرة الحسابات المجمعة (قراءة فقط): شجرة / ميزان مراجعة / ميزانية / قائمة دخل --}}
@include('v2.partials._xf')
@php
    $scopeLabel = $selectedBranches->isEmpty() ? 'كل الفروع' : ($selectedBranches->count() === 1 ? $selectedBranches->first()->name : number_format($selectedBranches->count()).' فروع محددة');
    $f = $filters; $rt = $f['report_type'] ?? 'chart';
    $rootG = $accountGroups->where('level', 1)->values();
    $childG = $accountGroups->where('level', 2)->when(($f['account_parent_code'] ?? '') !== '', fn ($i) => $i->where('parent_code', $f['account_parent_code']))->values();
    $grandG = $accountGroups->where('level', 3)->when(($f['account_child_code'] ?? '') !== '', fn ($i) => $i->where('parent_code', $f['account_child_code']))
        ->when(($f['account_child_code'] ?? '') === '' && ($f['account_parent_code'] ?? '') !== '', fn ($i) => $i->filter(fn ($x) => str_starts_with($x['code'], $f['account_parent_code'])))->values();
    $m = fn ($v) => number_format((float) $v, 2);
    $labels = ['chart' => 'شجرة الحسابات', 'trial_balance' => 'ميزان المراجعة المجمع', 'balance_sheet' => 'الميزانية العمومية', 'income_statement' => 'قائمة الدخل'];
    $groupsL = ['asset' => 'الأصول', 'liability' => 'الالتزامات', 'equity' => 'حقوق الملكية', 'revenue' => 'الإيرادات', 'cost_of_sales' => 'تكلفة المبيعات', 'expense' => 'المصروفات', 'other_income' => 'إيرادات أخرى', 'other_expense' => 'مصروفات أخرى'];
    $sel = fn ($cur, $v) => (string) $cur === (string) $v ? 'selected' : '';
    $printUrl = route('main.accounting.chart.print', request()->query());
    $hasF = $selectedBranchIds !== [] || ($f['q'] ?? '') !== '' || ($f['type'] ?? '') !== '' || ($f['active'] ?? '') !== '' || ($f['account_parent_code'] ?? '') !== '' || ($f['account_child_code'] ?? '') !== '' || ($f['account_grandchild_code'] ?? '') !== '';
    // جدول بسيط: $head [label,...] ، $body [[cell,...]] ، $endCols فهارس الأعمدة الرقمية
    $tbl = function (array $head, array $body, array $endCols = [], string $empty = 'لا توجد بيانات.') {
        $h = '<table class="xf-t"><thead><tr>';
        foreach ($head as $i => $l) { $h .= '<th'.(in_array($i, $endCols) ? ' style="text-align:left"' : '').'>'.e($l).'</th>'; }
        $h .= '</tr></thead><tbody>';
        if (! $body) { $h .= '<tr><td colspan="'.count($head).'" style="text-align:center;color:#64748b">'.e($empty).'</td></tr>'; }
        foreach ($body as $r) { $h .= '<tr'.(! empty($r['_b']) ? ' style="font-weight:800;background:#f8fafc"' : '').'>'; foreach ($r['c'] as $i => $c) { $h .= '<td'.(in_array($i, $endCols) ? ' class="mono" style="text-align:left"' : '').'>'.$c.'</td>'; } $h .= '</tr>'; }
        return new \Illuminate\Support\HtmlString($h.'</tbody></table>');
    };
@endphp
@section('title', 'شجرة الحسابات المجمعة')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard', $selectedBranchQuery) }}">لوحة الإدارة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ $printUrl }}" target="_blank" rel="noopener">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الإدارة العامة', 'secUrl' => route('dashboard'), 'crumbs' => [['شجرة الحسابات المجمعة']], 'note' => $labels[$rt].' · '.$scopeLabel.' · قراءة فقط', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  <form method="GET" action="{{ route('main.accounting.chart') }}" class="xf-card" id="fFilter">
    <div class="xf-g">
      <div class="xf-f"><label>القسم</label><select name="report_type">@foreach ($labels as $k => $l)<option value="{{ $k }}" {{ $sel($rt, $k) }}>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>بحث</label><input type="search" name="q" value="{{ $f['q'] }}" placeholder="الكود أو اسم الحساب"></div>
      <div class="xf-f"><label>القسم الرئيسي</label><select name="account_parent_code"><option value="">كل الأقسام</option>@foreach ($rootG as $g)<option value="{{ $g['code'] }}" {{ $sel($f['account_parent_code'] ?? '', $g['code']) }}>{{ $g['code'] }} — {{ $g['name_ar'] }}</option>@endforeach</select></div>
      <div class="xf-f"><label>الفرعي</label><select name="account_child_code"><option value="">الكل</option>@foreach ($childG as $g)<option value="{{ $g['code'] }}" {{ $sel($f['account_child_code'] ?? '', $g['code']) }}>{{ $g['code'] }} — {{ $g['name_ar'] }}</option>@endforeach</select></div>
      <div class="xf-f"><label>التفصيلي</label><select name="account_grandchild_code"><option value="">الكل</option>@foreach ($grandG as $g)<option value="{{ $g['code'] }}" {{ $sel($f['account_grandchild_code'] ?? '', $g['code']) }}>{{ $g['code'] }} — {{ $g['name_ar'] }}</option>@endforeach</select></div>
      <div class="xf-f"><label>نوع الحساب</label><select name="type"><option value="">كل الأنواع</option>@foreach ($accountTypes as $k => $l)<option value="{{ $k }}" {{ $sel($f['type'], $k) }}>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>الحالة</label><select name="active"><option value="">الكل</option><option value="1" {{ $sel($f['active'], '1') }}>نشط</option><option value="0" {{ $sel($f['active'], '0') }}>متوقف</option></select></div>
      <div class="xf-f full"><label>الفروع <span class="xf-h" style="display:inline">(بدون تحديد = الكل)</span></label>
        <div style="display:flex;flex-wrap:wrap;gap:6px 16px">@foreach ($branches as $b)<label class="xf-ck"><input type="checkbox" name="branch_ids[]" value="{{ $b->id }}" @checked(in_array((int) $b->id, $selectedBranchIds, true))> {{ $b->name }}</label>@endforeach</div></div>
    </div>
    <div style="display:flex;gap:8px;margin-top:8px"><button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">تطبيق</button>@if ($hasF)<a href="{{ route('main.accounting.chart') }}" class="ui-btn ui-btn--soft fsa-act lst-b">إلغاء الفلتر</a>@endif</div>
  </form>

  <section class="xf-card"><div class="xf-g" style="grid-template-columns:repeat(5,1fr)">
    @foreach ([['الحسابات', number_format($summary['accounts'])], ['الفروع', number_format($summary['branches'])], ['إجمالي المدين', $m($summary['debit'])], ['إجمالي الدائن', $m($summary['credit'])], ['الصافي', $m($summary['net'])]] as [$l, $v])
      <div><div class="xf-h">{{ $l }}</div><div style="font-size:16px;font-weight:800" class="mono">{{ $v }}</div></div>
    @endforeach</div></section>

  @if ($rt === 'trial_balance')
    @php
        $tb = collect($financialStatements['trial_balance']); $dt = round((float) $tb->sum('debit'), 2); $ct = round((float) $tb->sum('credit'), 2); $df = round($dt - $ct, 2);
        $body = $tb->map(fn ($r) => ['c' => [e($r['code']), e($r['name_ar']), $m($r['debit']), $m($r['credit']), $m($r['balance'])]])->all();
        $body[] = ['_b' => 1, 'c' => ['', 'الإجماليات'.(abs($df) > 0.01 ? ' — الفرق '.$m($df) : ''), $m($dt), $m($ct), '']];
    @endphp
    <section class="xf-card"><h2>{{ $labels[$rt] }}</h2>{!! $tbl(['الكود', 'الحساب', 'مدين', 'دائن', 'الرصيد'], $body, [2, 3, 4]) !!}</section>
  @elseif ($rt === 'balance_sheet')
    @php
        $bs = $financialStatements['balance_sheet'];
        $assetRows = collect($bs->get('asset', collect()));
        $ncA = $assetRows->filter(fn ($r) => str_starts_with((string) $r['code'], '11') || str_contains((string) $r['name_ar'], 'غير المتداولة') || str_contains((string) $r['name_ar'], 'غير متداولة') || str_contains((string) $r['name_ar'], 'الثابت') || str_contains((string) $r['name_ar'], 'ثابتة'))->values();
        $cA = $assetRows->reject(fn ($r) => $ncA->contains('code', $r['code']))->values();
        $liabRows = collect($bs->get('liability', collect()));
        $ncL = $liabRows->filter(fn ($r) => str_contains((string) $r['name_ar'], 'غير المتداولة') || str_contains((string) $r['name_ar'], 'غير متداولة') || str_contains((string) $r['name_ar'], 'طويلة الأجل') || str_contains((string) $r['name_ar'], 'طويل الأجل') || str_contains((string) $r['name_ar'], 'قروض طويلة') || str_contains((string) $r['name_ar'], 'قرض طويل'))->values();
        $cL = $liabRows->reject(fn ($r) => $ncL->contains('code', $r['code']))->values();
        $eqRows = collect($bs->get('equity', collect()));
        $pp = round((float) data_get($financialStatements, 'income_statement.totals.net_profit', 0), 2);
        if (abs($pp) > 0.001) { $eqRows->push(['code' => '', 'name_ar' => $pp >= 0 ? 'صافي ربح الفترة' : 'صافي خسارة الفترة', 'balance' => $pp]); }
        $leTotal = round($liabRows->sum('balance') + $eqRows->sum('balance'), 2);
        $bd = round($assetRows->sum('balance') - $leTotal, 2);
        $secFn = function ($title, $rows) use ($tbl, $m) {
            if ($rows->isEmpty()) { return ''; }
            $body = $rows->map(fn ($r) => ['c' => [e($r['code']), e($r['name_ar']), $m($r['balance'])]])->all();
            $body[] = ['_b' => 1, 'c' => ['', 'إجمالي '.$title, $m($rows->sum('balance'))]];
            return '<section class="xf-card"><h2>'.e($title).'</h2>'.$tbl(['الكود', 'البند', 'الرصيد'], $body, [2]).'</section>';
        };
    @endphp
    {!! $secFn('الموجودات المتداولة', $cA) !!}{!! $secFn('الموجودات غير المتداولة', $ncA) !!}
    <section class="xf-card"><b>إجمالي الموجودات: <span class="mono">{{ $m($assetRows->sum('balance')) }}</span></b></section>
    {!! $secFn('المطلوبات المتداولة', $cL) !!}{!! $secFn('المطلوبات غير المتداولة', $ncL) !!}{!! $secFn('حقوق الملكية', $eqRows) !!}
    <section class="xf-card"><b>إجمالي المطلوبات وحقوق الملكية: <span class="mono">{{ $m($leTotal) }}</span></b>
      <div class="xf-h" style="margin-top:6px;{{ abs($bd) > 0.01 ? 'color:#b45309;font-weight:700' : '' }}">{{ abs($bd) > 0.01 ? 'فرق يحتاج مراجعة: ' : 'المبلغ الفارق: ' }}<span class="mono">{{ $m($bd) }}</span></div></section>
  @elseif ($rt === 'income_statement')
    @foreach ($financialStatements['income_statement']['rows'] as $gt => $rows)
      @php $body = collect($rows)->map(fn ($r) => ['c' => [e($r['code']), e($r['name_ar']), $m($r['balance'])]])->all(); @endphp
      <section class="xf-card"><h2>{{ $groupsL[$gt] ?? $gt }}</h2>{!! $tbl(['الكود', 'البند', 'الرصيد'], $body, [2]) !!}</section>
    @endforeach
    <section class="xf-card"><div class="xf-g" style="grid-template-columns:repeat(2,1fr)">
      <div><div class="xf-h">مجمل الربح</div><div style="font-size:16px;font-weight:800" class="mono">{{ $m($financialStatements['income_statement']['totals']['gross_profit']) }}</div></div>
      <div><div class="xf-h">صافي الربح</div><div style="font-size:16px;font-weight:800" class="mono">{{ $m($financialStatements['income_statement']['totals']['net_profit']) }}</div></div></div></section>
  @else
    @php
        $body = collect($accounts)->map(fn ($a) => ['c' => [e($a['workspace_name']), '<span class="mono">'.e($a['code']).'</span>', e($a['name_ar']).($a['is_group'] ? ' <small style="color:#94a3b8">(مجموعة)</small>' : ''),
            e($accountTypes[$a['account_type']] ?? $a['account_type']), $a['normal_balance'] === 'debit' ? 'مدين' : 'دائن',
            '<span class="ui-chip ui-chip--'.($a['is_active'] ? 'done' : 'neutral').'"><span class="ui-chip__dot"></span>'.($a['is_active'] ? 'نشط' : 'متوقف').'</span>',
            $m($a['debit']), $m($a['credit']), $m($a['net'])]])->all();
    @endphp
    <section class="xf-card"><h2>الحسابات حسب الفرع</h2>{!! $tbl(['الفرع', 'الكود', 'الحساب', 'النوع', 'طبيعة الرصيد', 'الحالة', 'مدين', 'دائن', 'الصافي'], $body, [6, 7, 8], 'لا توجد حسابات مطابقة.') !!}</section>
  @endif
</div>
@endsection
@push('v2_scripts')
<script>document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test((document.activeElement || {}).tagName || '')) { var b = document.getElementById('bBack'); if (b) location.href = b.href; } });</script>
@endpush
