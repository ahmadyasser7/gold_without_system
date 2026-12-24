@extends('v2.layouts.gk')
{{-- V2 · الإدارة العامة: مقارنة الفروع. $selectedBranches $branches $selectedBranchIds $totals $rows --}}
@php
    $scopeLabel = $selectedBranches->isEmpty() ? 'كل الفروع' : ($selectedBranches->count() === 1 ? $selectedBranches->first()->name : number_format($selectedBranches->count()).' فروع محددة');
    $n = fn ($v) => number_format($v, 0);
    $tbl = $rows->map(fn ($r) => ['cells' => [
        '<b>'.e($r['workspace']->name).'</b>', $n($r['sales_today']), $n($r['sales_month']), $n($r['purchases_month']), $n($r['cash_balance']),
        $n($r['inventory_value']).' <small style="color:#94a3b8">/ '.number_format($r['inventory_count']).' قطعة</small>',
        number_format($r['customers']).' / '.number_format($r['suppliers']), number_format($r['employees']),
        '<form method="POST" action="'.route('workspaces.switch').'" style="margin:0">'.csrf_field().'<input type="hidden" name="workspace_id" value="'.(int) $r['workspace']->id.'"><button type="submit" class="ui-btn ui-btn--soft fsa-act lst-b" style="height:24px;padding:0 12px;font-size:12px">دخول</button></form>',
    ]])->all();
    $foot = ['الإجمالي — '.$scopeLabel, $n($totals['sales_today']), $n($totals['sales_month']), $n($totals['purchases_month']), $n($totals['cash_balance']), $n($totals['inventory_value']), '', '', ''];
@endphp
@include('v2.partials._list', ['sec' => 'الإدارة العامة', 'secUrl' => route('dashboard'), 'title' => 'الإدارة العامة', 'crumbs' => [['نظرة عامة على '.$scopeLabel]],
    'count' => $totals['branches_count'], 'countLabel' => 'فرع نشط', 'note' => 'قراءة فقط · '.now()->format('Y/m/d').' · ر.س',
    'filters' => [['t' => 'select', 'name' => 'branch_ids[]', 'v' => $selectedBranchIds[0] ?? '', 'opts' => ['' => 'كل الفروع'] + $branches->pluck('name', 'id')->all()]],
    'cols' => [['l' => 'الفرع', 'grow' => 1], ['l' => 'مبيعات اليوم', 'e' => 1], ['l' => 'مبيعات الشهر', 'e' => 1], ['l' => 'مشتريات الشهر', 'e' => 1], ['l' => 'رصيد الصناديق', 'e' => 1], ['l' => 'قيمة المخزون (التكلفة)', 'e' => 1], ['l' => 'عملاء / موردون'], ['l' => 'موظفون'], ['l' => '']],
    'rows' => $tbl, 'foot' => $foot, 'emptyTitle' => 'ما فيه فروع بعد', 'emptyHint' => 'أنشئ أول مساحة عمل فرعية من «اختيار الشركة» لتبدأ ترى إحصائياتها هنا.'])
