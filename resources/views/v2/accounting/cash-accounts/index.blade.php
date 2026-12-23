@extends('v2.layouts.gk')
{{-- V2 · الصناديق والحسابات البنكية. المتغيرات: $accounts $summary $defaultLabels $ledgerAccounts --}}
@php
    $rp = 'accounting.cash-accounts.';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $canNew = current_employee_can_route($rp.'store');
    $canEdit = current_employee_can_route($rp.'update');
    $typeL = ['cash' => 'نقدي (صندوق)', 'bank' => 'بنكي'];
@endphp
@include('v2.accounting.reports._lcss')
@section('title', 'الصناديق والبنوك')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">الصناديق والبنوك</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">الصناديق والبنوك</span> <span class="lst-count"><b class="mono">{{ $summary['total'] }}</b>حساب</span>@if ($summary['issues'])<span class="lst-note">{{ $summary['issues'] }} تحتاج مراجعة</span>@endif</h1></div>
      <span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        @if ($canEdit)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bEdit">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></button>@endif
        @if ($canNew)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>صندوق جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="الصناديق">
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($accounts->count())
      <table class="ui-table lst-grid" id="grid">
        <thead><tr><th class="lst-grow">الاسم</th><th>النوع</th><th>الحساب المحاسبي</th><th>افتراضي</th><th class="is-end">الرصيد التشغيلي</th><th class="is-end">رصيد الدفتر</th><th>الحالة</th></tr></thead>
        <tbody id="tb">
          @foreach ($accounts as $a)
            @php
                $issue = is_null($a->ledger_balance) || ($a->balances_distinct && abs($a->operational_balance - $a->ledger_balance) > 0.01);
                $df = $defaultLabels[$a->id] ?? [];
            @endphp
            <tr class="lst-row" data-id="{{ $a->id }}" data-name="{{ $a->name }}" data-type="{{ $a->type }}" data-ledger="{{ $a->ledger_account_id }}" data-open="{{ $a->opening_balance }}" data-active="{{ $a->is_active ? 1 : 0 }}" data-fc="{{ in_array('افتراضي النقد', $df) ? 1 : 0 }}" data-fk="{{ in_array('افتراضي الشبكة', $df) ? 1 : 0 }}" data-ft="{{ in_array('افتراضي التحويل', $df) ? 1 : 0 }}" data-update="{{ $canEdit && ! $a->exhibition_id ? route($rp.'update', $a) : '' }}">
              <td class="lst-grow">{{ $a->name }}@if ($a->exhibition_id) <span class="lst-dim">· صندوق معرض</span>@endif</td>
              <td>{{ $typeL[$a->type] ?? $a->type }}</td>
              <td>@if ($a->ledgerAccount)<span class="mono">{{ $a->ledgerAccount->code }}</span> · {{ $a->ledgerAccount->name_ar }}@else<span class="lst-dim">غير مربوط</span>@endif</td>
              <td>{{ implode('، ', $df) ?: '—' }}</td>
              <td class="is-end mono">{{ $a->balances_distinct ? $fmt($a->operational_balance) : '—' }}</td>
              <td class="is-end mono">{{ is_null($a->ledger_balance) ? '—' : $fmt($a->ledger_balance) }}</td>
              <td>@if ($issue)<span class="ui-chip ui-chip--alert"><span class="ui-chip__dot" aria-hidden="true"></span>{{ is_null($a->ledger_balance) ? 'غير مربوط' : 'فرق بين الرصيدين' }}</span>@elseif (! $a->is_active)<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>معطّل</span>@else<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>نشط</span>@endif</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr><td colspan="4">إجمالي الأرصدة التشغيلية</td><td class="is-end mono">{{ $fmt($summary['total_balance']) }}</td><td colspan="2"></td></tr></tfoot>
      </table>
      @else
        <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد صناديق بعد</b><br>أضف صندوقًا نقديًا أو حسابًا بنكيًا وارِبطه بحساب محاسبي.</p></div></div>
      @endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $accounts->count() }} حساب</span><span class="lst-foot__sp"></span></div>
  </section></div>
</div>

@if ($canNew || $canEdit)
<div class="vd" id="dlg" hidden>
  <form method="POST" action="{{ route($rp.'store') }}" id="fC" autocomplete="off">@csrf
    <input type="hidden" name="_method" id="c-method" value="PUT" disabled>
    <h3 id="cT">صندوق جديد</h3>
    <div class="b">
      <div class="full"><label>الاسم <b style="color:#c4293a">*</b></label><input type="text" name="name" id="c-name" required maxlength="100"></div>
      <div><label>النوع</label><select name="type" id="c-type"><option value="cash">نقدي (صندوق)</option><option value="bank">بنكي</option></select></div>
      <div><label>الرصيد الافتتاحي</label><input type="number" step="0.01" name="opening_balance" id="c-open" value="0" dir="ltr" lang="en"></div>
      <div class="full"><label>الحساب المحاسبي المرتبط</label><select name="ledger_account_id" id="c-ledger"><option value="">— غير مربوط —</option>@foreach ($ledgerAccounts as $la)<option value="{{ $la->id }}">{{ $la->code }} — {{ $la->name_ar }}</option>@endforeach</select></div>
      <div class="full"><label>افتراضي لـ</label>
        <label class="ck" data-f="cash"><input type="checkbox" name="default_for_cash" value="1" id="c-fc"> النقد</label>
        <label class="ck" data-f="bank"><input type="checkbox" name="default_for_card" value="1" id="c-fk"> الشبكة</label>
        <label class="ck" data-f="bank"><input type="checkbox" name="default_for_transfer" value="1" id="c-ft"> التحويل</label></div>
      <div class="full"><label class="ck"><input type="checkbox" name="is_active" value="1" id="c-act" checked> نشط</label></div>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit" id="cOk">حفظ</button><button class="ui-btn ui-btn--plain" type="button" id="cX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@endsection
@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>@if ($canNew)<span><kbd dir="ltr">Ins</kbd> جديد</span>@endif @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3600); @endif
  var rows = function () { return $$('#tb tr.lst-row'); }, cur = null;
  function select(r) { rows().forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (!r) return; r.classList.add('is-sel'); var b = $('#bEdit'); if (b) b.classList.toggle('lst-dis', !r.dataset.update); }
  rows().forEach(function (r) { r.addEventListener('click', function () { select(r); }); r.addEventListener('dblclick', function () { select(r); edit(); }); });
  var dlg = $('#dlg'); if (!dlg) return;
  function flags() { var t = $('#c-type').value; $$('[data-f]').forEach(function (l) { l.hidden = l.dataset.f !== t; }); }
  $('#c-type').addEventListener('change', flags);
  function open(r) {
    var d = r ? r.dataset : {}; $('#fC').reset();
    $('#c-name').value = d.name || ''; $('#c-type').value = d.type || 'cash'; $('#c-open').value = d.open || 0; $('#c-ledger').value = d.ledger || '';
    $('#c-fc').checked = d.fc === '1'; $('#c-fk').checked = d.fk === '1'; $('#c-ft').checked = d.ft === '1'; $('#c-act').checked = r ? d.active === '1' : true;
    $('#fC').action = r ? d.update : @json(route($rp.'store')); $('#c-method').disabled = !r; $('#cT').textContent = r ? 'تعديل ' + d.name : 'صندوق جديد'; flags(); dlg.hidden = false; $('#c-name').focus();
  }
  function edit() { if (cur && cur.dataset.update) open(cur); }
  var n = $('#bNew'); if (n) n.addEventListener('click', function () { open(null); });
  var e = $('#bEdit'); if (e) e.addEventListener('click', edit);
  $('#cX').addEventListener('click', function () { dlg.hidden = true; });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') { dlg.hidden = true; return; } if (!dlg.hidden) return;
    var rs = rows(), i = rs.indexOf(cur);
    if (ev.key === 'ArrowDown') { ev.preventDefault(); select(rs[Math.min(rs.length - 1, i + 1)]); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); select(rs[Math.max(0, i - 1)]); }
    else if (ev.key === 'Insert' && n) { ev.preventDefault(); open(null); } else if (ev.key === 'F3') { ev.preventDefault(); edit(); }
  });
  if (rows()[0]) select(rows()[0]);
});
</script>
@endpush
