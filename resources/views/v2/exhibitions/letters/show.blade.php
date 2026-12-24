@extends('v2.layouts.gk')
{{-- V2 · خطاب معرض. $letter --}}
@php
    $l = $letter; $ex = $l->exhibition; $draft = $l->status === 'draft';
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.letters.index', $ex) }}">الخطابات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.letters.print', $l) }}" target="_blank">طباعة / PDF</a>
@if ($draft)
  <span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.letters.edit', $l) }}">تعديل</a>
  <form method="POST" action="{{ route('exhibitions.letters.destroy', $l) }}" data-confirm="حذف هذا الخطاب نهائيًا؟" style="display:inline">@csrf @method('DELETE')<button type="submit" class="ui-btn ui-btn--soft fsa-act lst-b">حذف</button></form>
  <form method="POST" action="{{ route('exhibitions.letters.issue', $l) }}" data-confirm="اعتماد الخطاب كصادر يمنع أي تعديل لاحق. متابعة؟" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--primary fsa-act lst-b">اعتماد كصادر</button></form>
@endif
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.($draft ? 'wait' : 'done').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($draft ? 'مسودة' : 'صادر').'</span><span>المرحلة: <b>'.e($l->stageLabel()).'</b></span><span>الجهة: <b>'.e($l->typeLabel()).'</b></span><span>المنفذ: <b>'.e($l->port_name).'</b></span><span class="mono">'.$l->created_at->format('Y/m/d').'</span>';
    ob_start();
@endphp
<section class="xf-card"><h2>نص الخطاب</h2><div dir="rtl" style="white-space:pre-wrap;font-size:13.5px;line-height:1.9;background:#fafbfc;border:1px solid var(--c-line);border-radius:4px;padding:12px 16px">{{ $l->content }}</div></section>
@include('exhibitions.letters.partials.snapshot-table', ['letter' => $l])
@php $extra = ob_get_clean(); @endphp
@include('v2.partials._doc', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'خطاب '.$l->letter_no,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['الخطابات', route('exhibitions.letters.index', $ex)], [$l->letter_no]],
    'acts' => $acts, 'info' => $info, 'extra' => $extra,
])
