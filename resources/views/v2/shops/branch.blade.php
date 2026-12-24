@extends('v2.layouts.gk')
{{-- V2 · فرع المحل + عقد الإيجار. $shop $branch $lease --}}
@include('v2.partials._xf')
@php
    $sl = ['paid' => ['مدفوعة', 'done'], 'due' => ['مستحقة', 'wait'], 'upcoming' => ['قادمة', 'neutral']];
    $lw = $branch->linked_workspace_id ? \App\Models\Workspace::find($branch->linked_workspace_id) : null; $rented = $branch->isRented(); $dt = fn ($v) => $v ? str_replace('-', '/', $v->toDateString()) : '';
@endphp
@section('title', $branch->name.' - '.$shop->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('main.shops.show', $shop) }}">مخطط {{ $shop->name }} <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($rented)<button type="submit" form="fL" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $lease ? 'حفظ العقد' : 'إنشاء العقد' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الإدارة العامة', 'secUrl' => route('main.shops.index'), 'crumbs' => [['المحلات والأفرع', route('main.shops.index')], [$shop->name, route('main.shops.show', $shop)], [$branch->name]], 'note' => $rented ? 'مؤجَّر'.($lease ? ($lease->isActive() ? ' — العقد ساري' : ' — العقد منتهٍ أو لم يبدأ') : '') : 'مملوك', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('status'))<div class="xf-err" style="background:#ecfdf5;border-color:#a7f3d0;color:#065f46">{{ session('status') }}</div>@endif
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  @unless ($rented)<section class="xf-card"><p>هذا فرع مملوك نعمل به @if ($lw) — مرتبط بمساحة العمل «{{ $lw->name }}» @else — غير مرتبط بمساحة عمل بعد (يُحدَّد من المخطط) @endif.</p></section>
  @else
  <form id="fL" method="POST" action="{{ route('main.shops.branches.lease.update', [$shop, $branch]) }}" style="display:contents">@csrf @method('PUT')
    <section class="xf-card"><h2>{{ $lease ? 'بيانات العقد' : 'إنشاء عقد إيجار' }}</h2><div class="xf-g">
      <div class="xf-f"><label>المستأجر <b>*</b></label><input name="tenant_name" required value="{{ old('tenant_name', $lease?->tenant_name) }}"></div>
      <div class="xf-f"><label>جوال المستأجر</label><input name="tenant_phone" dir="ltr" value="{{ old('tenant_phone', $lease?->tenant_phone) }}"></div>
      <div class="xf-f"><label>الإيجار الشهري (ر.س) <b>*</b></label><input name="monthly_rent" type="text" class="xn" inputmode="decimal" required value="{{ old('monthly_rent', $lease?->monthly_rent) }}"></div>
      <div class="xf-f"><label>بداية العقد <b>*</b></label><input name="start_date" type="text" class="xd" inputmode="numeric" placeholder="yyyy/mm/dd" required value="{{ str_replace('-', '/', old('start_date', $dt($lease?->start_date))) }}"></div>
      <div class="xf-f"><label>نهاية العقد <b>*</b></label><input name="end_date" type="text" class="xd" inputmode="numeric" placeholder="yyyy/mm/dd" required value="{{ str_replace('-', '/', old('end_date', $dt($lease?->end_date))) }}"></div>
      <div class="xf-f"><label>يوم الاستحقاق من الشهر <b>*</b></label><input name="due_day" type="text" class="xn" inputmode="numeric" required value="{{ old('due_day', $lease?->due_day ?? 1) }}"></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes', $lease?->notes) }}</textarea></div></div>
      <p class="xf-h">حفظ العقد يولّد جدول الدفعات الشهرية. الدفعات المسددة لا تتغير. تسجيل فقط — لا قيود محاسبية.</p></section>
  </form>
  @if ($lease)
  <section class="xf-card"><div style="display:flex;justify-content:space-between;align-items:center"><h2 style="margin:0">جدول الدفعات</h2>
    <form method="POST" action="{{ route('main.shops.branches.lease.destroy', [$shop, $branch, $lease]) }}" data-confirm="حذف العقد وجدول دفعاته؟">@csrf @method('DELETE')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">حذف العقد</button></form></div>
    <table class="xf-t"><thead><tr><th>الاستحقاق</th><th>المبلغ</th><th>الحالة</th><th>تاريخ السداد</th><th>إجراء</th></tr></thead><tbody>
    @foreach ($lease->payments as $pay) @php [$l, $c] = $sl[$pay->status()]; @endphp
      <tr><td class="mono">{{ $pay->due_date->format('Y/m/d') }}</td><td>{{ number_format($pay->amount, 2) }}</td><td><span class="ui-chip ui-chip--{{ $c }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $l }}</span></td><td class="mono">{{ $pay->paid_at?->format('Y/m/d') ?? '—' }}</td>
        <td>@if ($pay->paid_at)<form method="POST" action="{{ route('main.shops.payments.unpay', [$shop, $branch, $pay]) }}" style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">إلغاء السداد</button></form>
          @else<form method="POST" action="{{ route('main.shops.payments.pay', [$shop, $branch, $pay]) }}" style="display:inline-flex;gap:6px">@csrf @method('PATCH')<input type="text" class="xd" name="paid_at" inputmode="numeric" value="{{ today()->format('Y/m/d') }}" style="width:110px;height:26px"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">تسجيل دفعة</button></form>@endif</td></tr>
    @endforeach</tbody></table></section>
  @endif
  @endunless
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> رجوع</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  document.addEventListener('keydown', function (e) { var fl = document.getElementById('fL'); if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && fl) { e.preventDefault(); fl.requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; }); });</script>
@endpush
