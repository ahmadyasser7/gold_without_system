{{-- V2 · أنواع البطاقات (رسوم الشبكة) — من التصميم المعتمد docs/design-proposals/settings/card-types (CardTypeController). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $favTitle = 'أنواع البطاقات';
    $canCreate = current_employee_can_route('settings.card-types.store');
    $editing = request()->filled('edit') ? $cardTypes->firstWhere('id', (int) request('edit')) : null;
    $reopen = $errors->any() && old('_form') ? ['mode' => old('_form'), 'id' => old('_edit'), 'v' => collect(old())->only(['name', 'fee_percentage', 'fee_fixed', 'accounting_account_id', 'is_active'])->all()] : null;
@endphp

@section('title', 'أنواع البطاقات')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['أنواع البطاقات', null]],
    'titleHtml' => '<span class="sr-only">أنواع البطاقات</span> <span class="lst-count" id="cnt">'.$cardTypes->count().' أنواع</span>',
    'actsHtml' => ($canCreate && $cardFeesEnabled) ? '<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">'.S::ic('plus').' نوع بطاقة <kbd class="dv-k" dir="ltr">Ins</kbd></button>' : '',
])
@endsection

@section('gk_keys')@if ($cardFeesEnabled && $canCreate)<span><kbd dir="ltr">Ins</kbd> نوع بطاقة</span>@endif<span><kbd dir="ltr">Esc</kbd> إغلاق الحوار</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<form id="fToggle" style="display:none" method="POST" action="{{ route('settings.card-types.toggle') }}">@csrf @method('PUT')<input type="hidden" name="card_fees_enabled" id="tgVal" value="{{ $cardFeesEnabled ? 0 : 1 }}"></form>
<div class="x-card"><div class="x-row"><div><b>تفعيل رسوم البطاقات</b><span class="d">@if ($cardFeesEnabled)مفعّل: تُعرَّف الأنواع أدناه بنسبتها ومبلغها الثابت وحسابها، وتُحتسب الرسوم على مبيعات الشبكة وتُقيَّد في الحساب المحدد.@else ملغى: تظهر في الفاتورة تسميات ثابتة (بطاقة، مدى، فيزا، ماستر كارد) بدون حساب رسوم.@endif</span></div><input type="checkbox" class="x-tg" id="tgFees" role="switch" aria-label="تفعيل رسوم البطاقات" @checked($cardFeesEnabled)></div></div>
@if ($cardFeesEnabled)
<section class="x-card"><h3>{!! S::ic('card') !!}قائمة أنواع البطاقات<span class="sp"></span></h3>
<table class="ui-table lst-grid"><thead><tr><th class="w">الاسم</th><th>نسبة الرسوم</th><th>مبلغ ثابت</th><th>الحساب المحاسبي</th><th>الحالة</th><th></th></tr></thead><tbody id="tb">
@forelse ($cardTypes as $c)
<tr data-id="{{ $c->id }}" data-name="{{ $c->name }}" data-pct="{{ $c->fee_percentage + 0 }}" data-fix="{{ $c->fee_fixed + 0 }}" data-acc="{{ $c->accounting_account_id }}" data-act="{{ $c->is_active ? 1 : 0 }}">
<td class="w"><b>{{ $c->name }}</b></td><td class="mono">{{ number_format((float) $c->fee_percentage, 2) }}%</td><td class="mono">{{ number_format((float) $c->fee_fixed, 2) }} ر.س</td><td>{{ $c->accountingAccount?->code }} — {{ $c->accountingAccount?->name_ar }}</td>
<td>{!! $c->is_active ? '<span class="x-chip c-ok">مفعّل</span>' : '<span class="x-chip c-n">موقوف</span>' !!}</td>
<td>@if (current_employee_can_route('settings.card-types.update'))<button class="x-lnk ed" type="button">تعديل</button> · @endif @if (current_employee_can_route('settings.card-types.destroy'))<button class="x-lnk dng del" type="button">حذف</button>@endif</td></tr>
@empty
<tr><td colspan="6" style="padding:18px;text-align:center;color:#6b7893">لا توجد أنواع بطاقات بعد. ابدأ بإضافة أول نوع (مثل فيزا أو مدى) وحدّد نسبة رسومه.</td></tr>
@endforelse
</tbody></table></section>
<form id="fDel" method="POST" hidden>@csrf @method('DELETE')</form>
@endif
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  var ACCS = @json($accounts->map(fn ($a) => ['id' => $a->id, 'l' => $a->code.' — '.$a->name_ar])->values());
  var STORE = @json(route('settings.card-types.store')), UPD = @json(route('settings.card-types.update', ':id'));
  var CSRF = @json(csrf_token()), REOPEN = @json($reopen), ERR = @json($errors->getMessages());
  var X = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  function err(k) { return ERR[k] ? '<p class="x-err">' + X(ERR[k][0]) + '</p>' : ''; }
  $('#tgFees').addEventListener('change', function () { $('#tgVal').value = this.checked ? 1 : 0; $('#fToggle').submit(); });
  function openDlg(mode, row) {
    var edit = mode === 'edit', v = row || { name: '', pct: '0.00', fix: '0.00', acc: '', act: 1 };
    var old = REOPEN && REOPEN.mode === mode ? REOPEN.v : null;
    if (old) v = { name: old.name || '', pct: old.fee_percentage || '0', fix: old.fee_fixed || '0', acc: old.accounting_account_id || '', act: old.is_active ? 1 : 0, id: REOPEN.id };
    var d = document.createElement('div'); d.className = 'ac-dlg'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-modal', 'true');
    var opts = '<option value="">اختر حساب...</option>' + ACCS.map(function (a) { return '<option value="' + a.id + '"' + (String(a.id) === String(v.acc) ? ' selected' : '') + '>' + X(a.l) + '</option>'; }).join('');
    d.innerHTML = '<form method="POST" action="' + (edit ? UPD.replace(':id', v.id) : STORE) + '" novalidate><h3>' + (edit ? 'تعديل: ' + X(v.name) : 'إضافة نوع بطاقة') + '</h3><div class="b">' +
      '<input type="hidden" name="_token" value="' + CSRF + '">' + (edit ? '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="_edit" value="' + v.id + '">' : '') + '<input type="hidden" name="_form" value="' + mode + '">' +
      '<div class="full x-f"><label class="x-l">الاسم<i>*</i></label><input class="x-i" name="name" value="' + X(v.name) + '" placeholder="مثال: فيزا">' + err('name') + '</div>' +
      '<div class="x-f"><label class="x-l">نسبة الرسوم (%)</label><input class="x-i mono" dir="ltr" inputmode="decimal" name="fee_percentage" value="' + X(v.pct) + '">' + err('fee_percentage') + '</div>' +
      '<div class="x-f"><label class="x-l">مبلغ ثابت لكل عملية (ر.س)</label><input class="x-i mono" dir="ltr" inputmode="decimal" name="fee_fixed" value="' + X(v.fix) + '">' + err('fee_fixed') + '</div>' +
      '<div class="full x-f"><label class="x-l">الحساب المحاسبي (مصروف الرسوم)<i>*</i></label><select class="x-i" name="accounting_account_id">' + opts + '</select>' + err('accounting_account_id') + '</div>' +
      (edit ? '<label class="full" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1"' + (String(v.act) === '1' ? ' checked' : '') + '> مفعّل</label>' : '') +
      '</div><div class="a"><button type="submit" class="ui-btn ui-btn--primary">حفظ <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button type="button" class="ui-btn ui-btn--plain" data-x>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form>';
    document.querySelector('.gk-root').appendChild(d);
    var close = function () { d.remove(); document.removeEventListener('keydown', key, true); };
    var key = function (e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); } else if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); d.querySelector('form').submit(); } };
    document.addEventListener('keydown', key, true);
    d.querySelector('[data-x]').addEventListener('click', close);
    d.addEventListener('mousedown', function (e) { if (e.target === d) close(); });
    d.querySelector('input[name=name]').focus();
  }
  if ($('#bNew')) $('#bNew').addEventListener('click', function () { openDlg('create'); });
  function rowData(tr) { return { id: tr.dataset.id, name: tr.dataset.name, pct: tr.dataset.pct, fix: tr.dataset.fix, acc: tr.dataset.acc, act: tr.dataset.act }; }
  $$('#tb .ed').forEach(function (b) { b.addEventListener('click', function () { openDlg('edit', rowData(b.closest('tr'))); }); });
  $$('#tb .del').forEach(function (b) { b.addEventListener('click', function () {
    var tr = b.closest('tr'); GkUi.confirm('هل تريد حذف نوع البطاقة «' + tr.dataset.name + '»؟', { ok: 'حذف', tone: 'danger' }).then(function (ok) { if (ok) { var f = $('#fDel'); f.action = UPD.replace(':id', tr.dataset.id); f.submit(); } });
  }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Insert' && $('#bNew') && !dlgOpen() && !typing(e.target)) { e.preventDefault(); $('#bNew').click(); } });
  if (REOPEN) { if (REOPEN.mode === 'edit') { var t = $('#tb tr[data-id="' + REOPEN.id + '"]'); openDlg('edit', t ? rowData(t) : { id: REOPEN.id }); } else openDlg('create'); }
  else if (@json($editing ? $editing->id : null)) { var t2 = $('#tb tr[data-id="{{ $editing?->id }}"]'); if (t2) openDlg('edit', rowData(t2)); }
  GkNav.init({ root: '#page', modal: dlgOpen });
});
</script>
@endpush
