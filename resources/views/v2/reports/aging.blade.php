@extends('v2.layouts.gk')
{{-- V2 · تقرير أعمار الديون. $asOf $summary $suppliers $customerCredits $customerDebits --}}
@include('v2.partials._xf')
@php
    $q = array_filter(['as_of' => $asOf, 'sections' => ['suppliers', 'customer_credits', 'customer_debits']]);
    $bk = ['0-30 يوم' => 'done', '31-60 يوم' => 'neutral', '61-90 يوم' => 'wait', 'أكثر من 90 يوم' => 'alert', 'بدون تاريخ' => 'neutral'];
    $sec = fn ($rows, $route, $param, $empty) => $rows->map(fn ($r) => ['<a href="'.route($route, [$param => [$r['id']]]).'">'.e($r['name']).'</a>'.(($r['type'] ?? '') === 'supplier' && ($r['is_reversed'] ?? false) ? ' <span class="xf-h">رصيد مدين لنا</span>' : ''),
        number_format($r['balance'], 2), e($r['last_activity'] ?? '—'), '<span class="ui-chip ui-chip--'.($bk[$r['bucket']] ?? 'neutral').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($r['bucket']).'</span>'])->values()->all();
    $cols = [['l' => 'الاسم'], ['l' => 'الرصيد', 'e' => 1], ['l' => 'آخر حركة'], ['l' => 'الفئة العمرية']];
    ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('dashboard') }}">الرئيسية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('reports.aging.print', $q) }}">طباعة</a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('reports.aging.export', $q) }}">تصدير Excel</a>
@php
    $acts = ob_get_clean();
    $info = '<form method="GET" style="display:flex;gap:8px;align-items:center"><span>حتى تاريخ</span><input type="text" class="xd" name="as_of" inputmode="numeric" placeholder="yyyy/mm/dd" value="'.e(str_replace('-', '/', (string) $asOf)).'" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 6px;width:120px"><button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">تطبيق</button>'.($asOf ? '<a href="'.route('reports.aging').'">إلغاء</a>' : '').'</form>';
@endphp
@include('v2.partials._doc', ['sec' => 'التقارير', 'secUrl' => route('dashboard'), 'title' => 'تقرير أعمار الديون', 'crumbs' => [['التقارير'], ['أعمار الديون']], 'acts' => $acts, 'info' => $info,
    'note' => 'مَن عليه فلوس ومنذ متى — مرتبة حسب مدة عدم الحركة',
    'kpis' => [['الموردون (ر.س) — '.number_format($summary['suppliers_count']).' مورد', number_format($summary['suppliers_total'], 2)], ['دائنو سندات العرض — '.number_format($summary['customer_credits_count']).' عميل', number_format($summary['customer_credits_total'], 2)], ['مدينون — '.number_format($summary['customer_debits_count']).' عميل', number_format($summary['customer_debits_total'], 2)]],
    'tables' => [['t' => 'الموردون — '.$suppliers->count(), 'cols' => $cols, 'rows' => $sec($suppliers, 'supplier-statement', 'supplier_id', ''), 'empty' => 'لا يوجد موردون بأرصدة مفتوحة.'],
        ['t' => 'دائنون سندات العرض — '.$customerCredits->count(), 'cols' => $cols, 'rows' => $sec($customerCredits, 'customer-statement', 'customer_id', ''), 'empty' => 'لا يوجد عملاء بأرصدة دائنة.'],
        ['t' => 'مدينون — '.$customerDebits->count(), 'cols' => $cols, 'rows' => $sec($customerDebits, 'customer-statement', 'customer_id', ''), 'empty' => 'لا يوجد عملاء بأرصدة مدينة.']]])
