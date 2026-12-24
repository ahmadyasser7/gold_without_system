@extends('v2.layouts.gk')
{{-- V2 · خطابات المعرض. $exhibition $letters --}}
@php
    $ex = $exhibition; ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}#letters">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('exhibitions.letters.create', $ex) }}"><i data-ic="plus" data-s="18" data-w="2"></i>خطاب جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $letters->map(fn ($l) => ['url' => route('exhibitions.letters.show', $l), 'cells' => [e($l->letter_no), e($l->stageLabel()), e($l->typeLabel()), e($l->port_name), '<span class="ui-chip ui-chip--'.($l->status === 'issued' ? 'done' : 'wait').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($l->status === 'issued' ? 'صادر' : 'مسودة').'</span>', $l->created_at->format('Y/m/d')]])->all();
@endphp
@include('v2.partials._list', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'خطابات معرض '.$ex->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['الخطابات']],
    'count' => $letters->total(), 'countLabel' => 'خطاب', 'acts' => $acts, 'filters' => [],
    'cols' => [['l' => 'رقم الخطاب'], ['l' => 'المرحلة'], ['l' => 'الجهة'], ['l' => 'المنفذ', 'grow' => true], ['l' => 'الحالة'], ['l' => 'تاريخ الإنشاء']],
    'rows' => $rows, 'pager' => $letters, 'emptyTitle' => 'لا توجد خطابات بعد',
])
