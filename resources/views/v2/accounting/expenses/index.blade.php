@extends('v2.layouts.gk')
{{-- V2 · المصروفات (وحدة «المصروفات»). المتغيرات: $expenses $search $status $summary $cashAccounts $expenseAccounts $filters --}}
@php
    $rp = 'accounting.expenses.';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $canNew = current_employee_can_route($rp.'store'); $canPost = current_employee_can_route($rp.'post'); $canCancel = current_employee_can_route($rp.'cancel');
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $counts = ['all' => $summary['total'], 'draft' => $summary['draft']];
    $url = fn (array $o = []) => route($rp.'index', array_filter(array_merge(['search' => $search ?: null, 'status' => $status !== 'all' ? $status : null, 'account' => $filters['account'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']], $o), fn ($v) => $v !== null && $v !== ''));
    $page = $expenses->currentPage(); $last = max(1, $expenses->lastPage());
@endphp
@include('v2.accounting.reports._lcss')
@section('title', 'المصروفات')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="الحسابات"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>الحسابات</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">المصروفات</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">المصروفات</span> <span class="lst-count"><b class="mono">{{ $summary['total'] }}</b>مصروف</span></h1></div>
      <span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        @if ($canPost)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPost">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
        @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bCancel">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
        @if ($canNew)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>مصروف جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-tabs" role="group"><div class="lst-seg">
    @foreach (['all' => 'الكل', 'draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'] as $k => $l)<a class="lst-tab{{ $status === $k ? ' is-on' : '' }}" href="{{ $url(['status' => $k === 'all' ? null : $k]) }}">{{ $l }}@isset($counts[$k]) <b>{{ $counts[$k] }}</b>@endisset</a>@endforeach
  </div>
  </div>
  <div class="lst-body"><section class="lst-card" aria-label="المصروفات">
    <div class="tt-bar tt-bar--one"><form method="GET" action="{{ route($rp.'index') }}" style="display:flex;gap:6px;align-items:center">@if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
        <input class="ui-input ui-input--soft" type="search" name="search" id="f-q" value="{{ $search }}" placeholder="الرقم أو البيان أو المورد…" style="height:22px;font-size:12px;width:210px;border:1px solid #c9d2e0;background:#fff;border-radius:3px;padding:0 8px">
        <select name="account" onchange="this.form.submit()" style="height:22px;font-size:12px;max-width:200px;border:1px solid #c9d2e0;background:#fff;border-radius:3px"><option value="">كل الحسابات</option>@foreach ($expenseAccounts as $a)<option value="{{ $a->id }}" @selected((string) $filters['account'] === (string) $a->id)>{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select>
        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" onchange="this.form.submit()" style="height:22px;font-size:12px;border:1px solid #c9d2e0;border-radius:3px"><input type="date" name="date_to" value="{{ $filters['date_to'] }}" onchange="this.form.submit()" style="height:22px;font-size:12px;border:1px solid #c9d2e0;border-radius:3px">
      </form>
      <span class="lst-dim">المرحَّل: <b class="mono">{{ $fmt($summary['posted_amount']) }}</b> · الضريبة: <b class="mono">{{ $fmt($summary['posted_vat']) }}</b> · من الصناديق: <b class="mono">{{ $fmt($summary['posted_total']) }}</b> ر.س</span>
      <nav class="tt-pager tt-pager--mini"><span class="tt-pager__info">صفحة {{ $page }} من {{ $last }}</span><div class="tt-pager__btns">@if ($page > 1)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page - 1]) }}">›</a>@endif @if ($page < $last)<a class="tt-pg tt-pg--ico" href="{{ $url(['page' => $page + 1]) }}">‹</a>@endif</div></nav></div>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($expenses->count())
      <table class="ui-table lst-grid" id="grid">
        <thead><tr><th>الرقم</th><th>التاريخ</th><th class="lst-grow">البيان</th><th>حساب المصروف</th><th>الصندوق</th><th>المورد</th><th class="is-end">الصافي</th><th class="is-end">الضريبة</th><th class="is-end">الإجمالي (ر.س)</th><th>الحالة</th></tr></thead>
        <tbody id="tb">
          @foreach ($expenses as $e)
            @php [$sl, $st] = $stl[$e->status] ?? [$e->status, 'neutral']; @endphp
            <tr class="lst-row" data-no="{{ $e->expense_no }}" data-posted="{{ $e->status === 'posted' ? 1 : 0 }}" data-post="{{ $canPost && $e->status === 'draft' ? route($rp.'post', $e) : '' }}" data-cancel="{{ $canCancel && $e->status !== 'canceled' ? route($rp.'cancel', $e) : '' }}">
              <td class="mono">{{ $e->expense_no }}</td><td class="mono">{{ $e->expense_date?->format('Y/m/d') }}</td><td class="lst-grow">{{ $e->description }}</td><td>{{ $e->expenseAccount?->name_ar }}</td><td>{{ $e->cashAccount?->name }}</td><td>{{ $e->vendor_name ?: '—' }}</td>
              <td class="is-end mono">{{ $fmt($e->amount) }}</td><td class="is-end mono">{{ $fmt($e->vat_amount) }}</td><td class="is-end mono"><b>{{ $fmt($e->total) }}</b></td>
              <td><span class="ui-chip ui-chip--{{ $st }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $sl }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
      @else
        <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد مصروفات{{ $search !== '' || $status !== 'all' ? ' مطابقة' : ' بعد' }}</b><br>سجّل مصروفًا يُدفع من الصندوق على حساب مصروفات.</p></div></div>
      @endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $expenses->count() }} من {{ $expenses->total() }} مصروف · الصفحة <span class="mono">{{ $page }}</span></span><span class="lst-foot__sp"></span></div>
  </section></div>
</div>

@if ($canNew)
<div class="vd" id="dlg" hidden>
  <form method="POST" action="{{ route($rp.'store') }}" autocomplete="off">@csrf
    <h3>مصروف جديد</h3>
    <div class="b">
      <div class="full"><label>البيان <b style="color:#c4293a">*</b></label><input type="text" name="description" maxlength="255" required id="e-desc"></div>
      <div><label>حساب المصروف <b style="color:#c4293a">*</b></label><select name="expense_account_id" required><option value="">اختر…</option>@foreach ($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select></div>
      <div><label>الصندوق <b style="color:#c4293a">*</b></label><select name="cash_account_id" required>@if ($cashAccounts->count() !== 1)<option value="">اختر…</option>@endif @foreach ($cashAccounts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div><label>التاريخ <b style="color:#c4293a">*</b></label><input type="text" name="expense_date" id="e-date" class="mono" placeholder="yyyy/mm/dd" required></div>
      <div><label>المبلغ (ر.س) <b style="color:#c4293a">*</b></label><input type="number" step="0.01" min="0.01" name="amount" id="e-amt" class="mono" dir="ltr" lang="en" required></div>
      <div><label>الضريبة</label><select name="tax_mode" id="e-tax">@foreach (\App\Models\Expense::TAX_MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div><label>الصافي · الضريبة · الإجمالي</label><input type="text" id="e-prev" class="mono" readonly tabindex="-1" style="background:#f4f6f9"></div>
      <div><label>المورد <span class="lst-dim">(اختياري)</span></label><input type="text" name="vendor_name" maxlength="150"></div>
      <div><label>الرقم الضريبي للمورد</label><input type="text" name="vendor_vat_number" maxlength="20" dir="ltr" class="mono"></div>
      <div class="full"><label>رقم الفاتورة / المرجع</label><input type="text" name="reference" maxlength="100"></div>
      <div class="full"><label>ملاحظات</label><textarea name="notes" maxlength="1000"></textarea></div>
    </div>
    <div class="a">@if ($canPost)<button class="ui-btn ui-btn--primary" type="submit" name="post_now" value="1">حفظ وترحيل</button>@endif<button class="ui-btn ui-btn--{{ $canPost ? 'soft' : 'primary' }}" type="submit">حفظ كمسودة</button><button class="ui-btn ui-btn--plain" type="button" id="tX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form method="POST" id="fAct" action="#" hidden>@csrf @method('PATCH')</form>
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>@if ($canNew)<span><kbd dir="ltr">Ins</kbd> مصروف جديد</span>@endif @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 3600); @elseif (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  var rows = function () { return $$('#tb tr.lst-row'); }, cur = null;
  function setBtn(id, on) { var b = $(id); if (b) b.classList.toggle('lst-dis', !on); }
  function select(r) { rows().forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (!r) return; r.classList.add('is-sel'); setBtn('#bPost', !!r.dataset.post); setBtn('#bCancel', !!r.dataset.cancel); }
  rows().forEach(function (r) { r.addEventListener('click', function () { select(r); }); });
  function act(url, msg) { if (!url || !window.confirm(msg)) return; var f = $('#fAct'); f.action = url; f.submit(); }
  function cancelMsg() { return cur.dataset.posted === '1' ? 'إلغاء المصروف المرحَّل ' + cur.dataset.no + ' بقيد عكسي بنفس تاريخه؟' : 'إلغاء المسودة ' + cur.dataset.no + '؟'; }
  var on = function (id, fn) { var b = $(id); if (b) b.addEventListener('click', fn); };
  on('#bPost', function () { if (cur) act(cur.dataset.post, 'ترحيل المصروف ' + cur.dataset.no + '؟'); });
  on('#bCancel', function () { if (cur) act(cur.dataset.cancel, cancelMsg()); });
  var dlg = $('#dlg');
  function today() { var d = new Date(); return d.getFullYear() + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + ('0' + d.getDate()).slice(-2); }
  function r2(n) { return Math.round(n * 100) / 100; }
  function prev() { var a = r2(parseFloat($('#e-amt').value) || 0), t = $('#e-tax').value, net = a, vat = 0, tot = a; if (t === 'inclusive') { vat = r2(a * 0.15 / 1.15); net = r2(a - vat); } else if (t === 'exclusive') { vat = r2(a * 0.15); tot = r2(a + vat); } $('#e-prev').value = net.toFixed(2) + ' · ' + vat.toFixed(2) + ' · ' + tot.toFixed(2); }
  function open() { if (!dlg) return; $('#e-date').value = today(); prev(); dlg.hidden = false; $('#e-desc').focus(); }
  on('#bNew', open); if ($('#tX')) $('#tX').addEventListener('click', function () { dlg.hidden = true; });
  if ($('#e-amt')) { $('#e-amt').addEventListener('input', prev); $('#e-tax').addEventListener('change', prev); }
  if ($('#e-date')) { $('#e-date').addEventListener('input', function () { var el = this, d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; }); }
  if (dlg) dlg.querySelector('form').addEventListener('submit', function () { $('#e-date').value = $('#e-date').value.replace(/\//g, '-'); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (dlg) dlg.hidden = true; return; } if (dlg && !dlg.hidden) return;
    var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return;
    var rs = rows(), i = rs.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); select(rs[Math.min(rs.length - 1, i + 1)]); } else if (e.key === 'ArrowUp') { e.preventDefault(); select(rs[Math.max(0, i - 1)]); }
    else if (e.key === 'Insert') { e.preventDefault(); open(); } else if (e.key === 'F9' && cur && cur.dataset.post) { e.preventDefault(); act(cur.dataset.post, 'ترحيل المصروف ' + cur.dataset.no + '؟'); }
    else if (e.key === 'Delete' && cur && cur.dataset.cancel) { e.preventDefault(); act(cur.dataset.cancel, cancelMsg()); }
  });
  if (rows()[0]) select(rows()[0]);
});
</script>
@endpush
