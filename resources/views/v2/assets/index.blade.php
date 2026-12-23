@extends('v2.layouts.gk')
{{-- V2 · الأصول الثابتة. المتغيرات: $assets $summary $editingAsset $accounts $accumulatedDepreciationAccounts $depreciationExpenseAccounts $cashAccounts --}}
@php
    $rp = 'assets.';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $canNew = current_employee_can_route($rp.'store'); $canEdit = current_employee_can_route($rp.'update'); $canDel = current_employee_can_route($rp.'destroy');
    $opts = fn ($list, $lbl) => $list->map(fn ($a) => '<option value="'.$a->id.'">'.e($lbl($a)).'</option>')->implode('');
    $accLbl = fn ($a) => $a->code.' — '.$a->name_ar;
@endphp
@include('v2.accounting.reports._lcss')
@section('title', 'الأصول الثابتة')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">الأصول الثابتة</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">الأصول الثابتة</span> <span class="lst-count"><b class="mono">{{ $summary['count'] }}</b>أصل</span></h1></div>
      <span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        <button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bOpen">فتح / إهلاك <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>
        @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
        @if ($canDel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bDel">حذف <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
        @if ($canNew)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>أصل جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="الأصول">
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($assets->count())
      <table class="ui-table lst-grid" id="grid">
        <thead><tr><th class="lst-grow">اسم الأصل</th><th>الحساب</th><th>تاريخ الشراء</th><th class="is-end">التكلفة</th><th>العمر</th><th>النسبة</th><th class="is-end">مجمع الإهلاك</th><th class="is-end">صافي القيمة</th></tr></thead>
        <tbody id="tb">
          @foreach ($assets as $a)
            <tr class="lst-row" data-id="{{ $a->id }}" data-name="{{ $a->name }}" data-href="{{ route($rp.'show', $a) }}" data-acc="{{ $a->accounting_account_id }}" data-accum="{{ $a->accumulated_depreciation_account_id }}" data-exp="{{ $a->depreciation_expense_account_id }}" data-cash="{{ $a->cash_account_id }}" data-date="{{ $a->purchase_date->format('Y/m/d') }}" data-cost="{{ $num($a->cost) }}" data-res="{{ $num($a->residual_value) }}" data-life="{{ $num($a->useful_life_years) }}" data-rate="{{ $num($a->depreciation_rate) }}" data-notes="{{ $a->notes }}"
                data-update="{{ $canEdit ? route($rp.'update', $a) : '' }}" data-del="{{ $canDel ? route($rp.'destroy', $a) : '' }}">
              <td class="lst-grow">{{ $a->name }}</td><td>{{ $a->accountingAccount->name_ar ?? '—' }}</td><td class="mono">{{ $a->purchase_date->format('Y/m/d') }}</td><td class="is-end mono">{{ $fmt($a->cost) }}</td><td>{{ $num($a->useful_life_years) }} سنة</td><td>{{ $num($a->depreciation_rate) }}٪</td><td class="is-end mono">{{ $fmt($a->accumulatedDepreciation()) }}</td><td class="is-end mono">{{ $fmt($a->netBookValue()) }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">الإجمالي</td><td class="is-end mono">{{ $fmt($summary['total_cost']) }}</td><td colspan="3"></td><td class="is-end mono">{{ $fmt($summary['total_book_value']) }}</td></tr></tfoot>
      </table>
      @else
        <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد أصول ثابتة بعد</b><br>سجّل أول أصل ليُرحَّل قيد شرائه تلقائيًا.</p></div></div>
      @endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $assets->count() }} أصل</span><span class="lst-foot__sp"></span></div>
  </section></div>
</div>

@if ($canNew || $canEdit)
<div class="vd" id="dlg" hidden>
  <form method="POST" action="{{ route($rp.'store') }}" id="fA" autocomplete="off">@csrf
    <input type="hidden" name="_method" id="a-method" value="PUT" disabled>
    <h3 id="aT">أصل جديد</h3>
    <div class="b">
      <div class="full"><label>اسم الأصل <b style="color:#c4293a">*</b></label><input type="text" name="name" id="a-name" maxlength="150" required></div>
      <div class="full"><label>حساب الأصل (أصول غير متداولة) <b style="color:#c4293a">*</b></label><select name="accounting_account_id" id="a-acc" required><option value="">اختر…</option>{!! $opts($accounts, $accLbl) !!}</select></div>
      <div><label>حساب مجمع الإهلاك <b style="color:#c4293a">*</b></label><select name="accumulated_depreciation_account_id" id="a-accum" required><option value="">اختر…</option>{!! $opts($accumulatedDepreciationAccounts, $accLbl) !!}</select></div>
      <div><label>حساب مصروف الإهلاك <b style="color:#c4293a">*</b></label><select name="depreciation_expense_account_id" id="a-exp" required><option value="">اختر…</option>{!! $opts($depreciationExpenseAccounts, $accLbl) !!}</select></div>
      <div><label>مصدر الدفع (صندوق/بنك) <b style="color:#c4293a">*</b></label><select name="cash_account_id" id="a-cash" required><option value="">اختر…</option>{!! $opts($cashAccounts, fn ($c) => $c->name) !!}</select></div>
      <div><label>تاريخ الشراء <b style="color:#c4293a">*</b></label><input type="text" class="mono" name="purchase_date" id="a-date" placeholder="yyyy/mm/dd" required></div>
      <div><label>تكلفة الأصل (ر.س) <b style="color:#c4293a">*</b></label><input type="number" step="0.01" min="0.01" class="mono" dir="ltr" lang="en" name="cost" id="a-cost" required></div>
      <div><label>القيمة المتبقية (الخردة)</label><input type="number" step="0.01" min="0" class="mono" dir="ltr" lang="en" name="residual_value" id="a-res" value="0" required></div>
      <div><label>العمر الإنتاجي (سنة) <b style="color:#c4293a">*</b></label><input type="number" step="0.1" min="0.1" max="100" class="mono" dir="ltr" lang="en" name="useful_life_years" id="a-life" required></div>
      <div><label>نسبة الإهلاك السنوية ٪ <b style="color:#c4293a">*</b></label><input type="number" step="0.01" min="0.01" max="100" class="mono" dir="ltr" lang="en" name="depreciation_rate" id="a-rate" required></div>
      <div class="full"><label>ملاحظات</label><textarea name="notes" id="a-notes" maxlength="1000"></textarea></div>
      <div id="w-adj" class="full" hidden style="display:none;grid-template-columns:1fr 2fr;gap:8px 12px"><div><label>تاريخ سريان التعديل <b style="color:#c4293a">*</b></label><input type="text" class="mono" name="adjustment_date" id="a-adj" placeholder="yyyy/mm/dd" disabled></div><div><label>سبب التعديل <b style="color:#c4293a">*</b> (10 أحرف)</label><input type="text" name="correction_reason" id="a-reason" minlength="10" maxlength="1000" disabled></div></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit" id="aOk">حفظ وترحيل قيد الشراء</button><button class="ui-btn ui-btn--plain" type="button" id="aX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form method="POST" id="fDel" action="#" hidden>@csrf @method('DELETE')</form>
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span><span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>@if ($canNew)<span><kbd dir="ltr">Ins</kbd> أصل جديد</span>@endif @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif @if ($canDel)<span><kbd dir="ltr">Del</kbd> حذف</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 3000); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  var rows = function () { return $$('#tb tr.lst-row'); }, cur = null;
  function setBtn(id, on) { var b = $(id); if (b) b.classList.toggle('lst-dis', !on); }
  function select(r) { rows().forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (!r) return; r.classList.add('is-sel'); setBtn('#bOpen', true); setBtn('#bEdit', !!r.dataset.update); setBtn('#bDel', !!r.dataset.del); }
  rows().forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { location.href = r.dataset.href; }); });
  var dlg = $('#dlg');
  function pad(d) { return d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; }
  function today() { var d = new Date(); return d.getFullYear() + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + ('0' + d.getDate()).slice(-2); }
  ['#a-date', '#a-adj'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('input', function () { el.value = pad(el.value.replace(/\D/g, '').slice(0, 8)); }); });
  function open(r) {
    if (!dlg) return; var d = r ? r.dataset : {}; $('#fA').reset();
    $('#a-name').value = d.name || ''; $('#a-acc').value = d.acc || ''; $('#a-accum').value = d.accum || ''; $('#a-exp').value = d.exp || ''; $('#a-cash').value = d.cash || '';
    $('#a-date').value = d.date || today(); $('#a-cost').value = d.cost || ''; $('#a-res').value = d.res || 0; $('#a-life').value = d.life || ''; $('#a-rate').value = d.rate || ''; $('#a-notes').value = d.notes || '';
    var w = $('#w-adj'); w.hidden = !r; w.style.display = r ? 'grid' : 'none'; $('#a-adj').disabled = !r; $('#a-reason').disabled = !r; $('#a-adj').value = r ? today() : ''; $('#a-reason').value = ''; $('#a-reason').required = !!r;
    $('#fA').action = r ? d.update : @json(route($rp.'store')); $('#a-method').disabled = !r; $('#aT').textContent = r ? 'تعديل ' + d.name : 'أصل جديد'; $('#aOk').textContent = r ? 'حفظ التعديل' : 'حفظ وترحيل قيد الشراء';
    dlg.hidden = false; $('#a-name').focus();
  }
  $('#a-life') && $('#a-life').addEventListener('input', function () { var l = +this.value; if (l > 0 && !$('#a-rate').dataset.touched) $('#a-rate').value = Math.round(10000 / l) / 100; });
  $('#a-rate') && $('#a-rate').addEventListener('input', function () { this.dataset.touched = '1'; });
  function edit() { if (cur && cur.dataset.update) open(cur); }
  function del() { if (!cur || !cur.dataset.del) return; if (!window.confirm('حذف الأصل «' + cur.dataset.name + '» سينشئ قيدًا عكسيًا يلغي أثره المحاسبي. متابعة؟')) return; var f = $('#fDel'); f.action = cur.dataset.del; f.submit(); }
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  on('#bNew', function () { open(null); }); on('#bEdit', edit); on('#bDel', del); on('#bOpen', function () { if (cur) location.href = cur.dataset.href; }); on('#aX', function () { dlg.hidden = true; });
  if ($('#fA')) $('#fA').addEventListener('submit', function () { ['#a-date', '#a-adj'].forEach(function (s) { var el = $(s); if (el.value) el.value = el.value.replace(/\//g, '-'); }); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (dlg) dlg.hidden = true; return; } if (dlg && !dlg.hidden) return;
    var rs = rows(), i = rs.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rs[Math.min(rs.length - 1, i + 1)]); } else if (e.key === 'ArrowUp') { e.preventDefault(); select(rs[Math.max(0, i - 1)]); }
    else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && cur) { e.preventDefault(); location.href = cur.dataset.href; }
    else if (e.key === 'Insert' && $('#bNew')) { e.preventDefault(); open(null); } else if (e.key === 'F3') { e.preventDefault(); edit(); } else if (e.key === 'Delete') { e.preventDefault(); del(); }
  });
  @if ($editingAsset) var er = $$('#tb tr.lst-row').filter(function (r) { return r.dataset.id === @json((string) $editingAsset->id); })[0]; if (er) { select(er); edit(); } @endif
  if (rows()[0] && !cur) select(rows()[0]);
});
</script>
@endpush
