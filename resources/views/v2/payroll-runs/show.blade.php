@extends('v2.layouts.gk')
{{-- V2 · مسيّر رواتب — بنفس هيكل صفحات العرض المعتمدة (dv-sheet): تنبيه حالة + شريط بيانات + جدول سطور + شريط إجماليات سفلي. $payrollRun --}}
@php
    $pr = $payrollRun; $draft = $pr->status === 'draft'; $L = $pr->lines; $XC = $pr->columns;
    $xv = fn ($line, $c) => (float) (optional($line->extraAmounts->firstWhere('payroll_run_column_id', $c->id))->amount ?? 0);
    $xTot = fn ($c) => $L->sum(fn ($l) => $xv($l, $c));
    $tXA = $XC->where('kind', 'addition')->sum(fn ($c) => $xTot($c)); $tXD = $XC->where('kind', 'deduction')->sum(fn ($c) => $xTot($c));
    $tG = $L->sum('gross_amount'); $tS = $L->sum('gosi_employee_amount'); $tA = $L->sum('advance_deduction'); $tL = $L->sum('late_penalty_deduction'); $tO = $L->sum('other_deduction'); $tN = $L->sum('net_amount');
    $tBase = $L->sum('base_salary'); $tAl = $L->sum(fn ($l) => $l->housing_allowance + $l->transport_allowance + $l->meal_allowance + $l->phone_allowance); $tCom = $L->sum('commission_amount');
    $neg = $L->contains(fn ($l) => (float) $l->net_amount < 0);
    $n2 = fn ($v) => number_format((float) $v, 2);
    $period = $pr->period_start->format('Y/m/d').' — '.$pr->period_end->format('Y/m/d');
@endphp
@push('head')
<style>
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .dv-sheet>.dv-bot{position:static}
html .gk-root .pv2 .cmp-shell__main:has(>.dv-sheet){padding-bottom:0!important}
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell{height:auto!important;flex:1 1 auto}
[hidden]{display:none!important}
.gk-root .pr-in{width:96px;height:22px;box-sizing:border-box;border:1px solid #c9d2e0;border-radius:3px;font:inherit;font-size:12.5px;padding:0 6px;text-align:end;background:#fff}
.gk-root .pr-in:focus{outline:0;border-color:#155eef;box-shadow:0 0 0 2px #e8f0ff}
.gk-root .pr-neg{color:#b91c1c}
.gk-root .pr-x{border:0;background:none;color:#b91c1c;cursor:pointer;font-size:14px;line-height:1;padding:0 0 0 4px}
.gk-root .pr-xh--addition{color:#16856b}.gk-root .pr-xh--deduction{color:#b4540a}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px;display:flex;flex-direction:column;gap:5px}.gk-root .vd .b label{font-size:12.5px}
.gk-root .vd .b input,.gk-root .vd .b select{height:30px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;font-size:13px;padding:0 8px;background:#fff}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
.gk-root #grid td.n,.gk-root #grid th.n{white-space:nowrap;width:1%}.gk-root #grid td:nth-child(3){width:auto}
</style>
@endpush
@section('title', 'مسيّر رواتب '.$pr->period_start->format('Y-m-d'))
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('employees.index') }}" class="cmp-bar__sec" aria-label="الموظفون"><i data-ic="users" data-s="16"></i><span>الموظفون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('payroll-runs.index') }}" class="cmp-bar__page" id="crList">مسيرات الرواتب</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <i data-ic="chev-left" data-s="14" data-w="2" data-c="cbt__chev"></i>
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span>مسيّر رواتب</span> <span class="mono dv-no">{{ $period }}</span> <span class="dv-chip{{ $draft ? '' : ' dv-chip--ok' }}">{{ $draft ? 'مسودة' : 'مُرحّل' }}</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          <a class="ui-btn ui-btn--soft dv-b" target="_blank" id="bPrint" href="{{ route('payroll-runs.print', $pr) }}" title="طباعة (Ctrl+P)">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>
          <a class="ui-btn ui-btn--soft dv-b" id="bBack" href="{{ route('payroll-runs.index') }}" title="القائمة (Esc)">المسيرات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if ($draft)
            <span class="dv-sep" aria-hidden="true"></span>
            <button type="button" class="ui-btn ui-btn--soft dv-b" id="bAddCol" title="إضافة عمود (إضافة للراتب أو خصم منه)">+ إضافة عمود</button>
            <form method="POST" action="{{ route('payroll-runs.destroy', $pr) }}" data-confirm="حذف هذا المسيّر نهائيًا؟" style="display:inline">@csrf @method('DELETE')<button class="ui-btn ui-btn--danger dv-b dv-dng" type="submit">حذف المسيّر</button></form>
            <button type="submit" form="payrollLinesForm" class="ui-btn ui-btn--soft dv-b" id="bSave">حفظ التعديلات <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
            <form method="POST" action="{{ route('payroll-runs.post', $pr) }}" data-confirm="اعتماد وترحيل هذا المسيّر؟ هذا الإجراء نهائي." style="display:inline">@csrf @method('PATCH')<button class="ui-btn ui-btn--primary dv-b" type="submit">اعتماد وترحيل</button></form>
          @endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star" id="bFav" title="إضافة إلى المفضلة" aria-label="المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub dv dv-sheet" id="sv">
  @if (session('error') || $errors->any())
    <div class="dv-ban dv-ban--err" role="alert"><span class="dv-ico dv-ico--w">!</span><span><b>تعذّرت العملية:</b> {{ session('error') ?? $errors->first() }}</span></div>
  @endif
  @if ($draft)
    <div class="dv-ban dv-ban--info" role="status"><span class="dv-ico">i</span><span><b>مسودة:</b> راجع الخصومات (سلف، غرامات تأخير، أخرى) قبل الاعتماد والترحيل — احفظ التعديلات أولًا ثم اعتمد.</span></div>
  @else
    <div class="dv-ban dv-ban--lock" role="status"><span class="dv-ico">●</span><span><b>مسيّر مُرحَّل:</b> بتاريخ {{ optional($pr->posted_at)->format('Y/m/d H:i') }} بواسطة {{ $pr->postedBy->name ?? '—' }} — للقراءة فقط.</span></div>
  @endif
  <div class="dv-ban dv-ban--err" role="alert" data-neg @if (! $neg) hidden @endif><span class="dv-ico dv-ico--w">!</span><span><b>تنبيه:</b> يوجد موظف صافيه سالب — لن يُقبل الحفظ ولا الترحيل حتى تُصحَّح الخصومات.</span></div>

  <section class="dv-card dv-info" aria-label="بيانات المسيّر" style="margin:0 10px">
    <div class="dv-v"><span>الفترة</span><b class="mono">{{ $period }}</b></div>
    <div class="dv-v"><span>الحالة</span><b>{{ $draft ? 'مسودة' : 'مُرحّل' }}</b></div>
    <div class="dv-v"><span>عدد الموظفين</span><b class="mono">{{ $L->count() }}</b></div>
    <div class="dv-v"><span>أنشأه</span><b>{{ $pr->createdBy->name ?? '—' }}</b></div>
    @if (! $draft && $pr->journalEntry)<div class="dv-v"><span>القيد</span><b>@if (current_employee_can_route('accounting.journal-entries.show'))<a class="dv-lnk mono" href="{{ route('accounting.journal-entries.show', $pr->journalEntry) }}">{{ $pr->journalEntry->entry_no }}</a>@else<span class="mono">{{ $pr->journalEntry->entry_no }}</span>@endif</b></div>@endif
  </section>

  @if ($draft)@foreach ($XC as $c)<form id="fDelCol{{ $c->id }}" method="POST" action="{{ route('payroll-runs.columns.destroy', [$pr, $c]) }}" data-confirm="حذف العمود «{{ $c->name }}» وكل مبالغه؟" hidden>@csrf @method('DELETE')</form>@endforeach @endif
  <form id="payrollLinesForm" method="POST" action="{{ route('payroll-runs.update', $pr) }}" hidden>@csrf @method('PUT')</form>
  <div class="dv-body">
    <section class="dv-card dv-lines" aria-label="سطور الرواتب">
      <div class="dv-lines__w" id="gridW"><table class="dv-grid" id="grid" style="min-width:1100px;table-layout:auto">
        <thead><tr><th class="dv-ix">#</th><th>الرمز</th><th>الموظف</th><th class="n">الراتب الأساسي</th><th class="n">البدلات</th><th class="n">العمولة</th><th class="n">الإجمالي</th><th class="n">التأمينات</th><th class="n">خصم سلفة</th><th class="n">غرامات تأخير</th><th class="n">خصومات أخرى</th>@foreach ($XC as $c)<th class="n pr-xh pr-xh--{{ $c->kind }}" title="{{ $c->account->name_ar ?? '' }}">{{ $c->isAddition() ? '+' : '−' }} {{ $c->name }}@if ($draft)<button type="submit" form="fDelCol{{ $c->id }}" class="pr-x" title="حذف العمود" aria-label="حذف العمود">×</button>@endif</th>@endforeach<th class="n">الصافي</th></tr></thead>
        <tbody>
        @foreach ($L as $line) @php $al = $line->housing_allowance + $line->transport_allowance + $line->meal_allowance + $line->phone_allowance; @endphp
          <tr tabindex="0" class="{{ $loop->first ? 'sel' : '' }}" data-line data-gross="{{ $line->gross_amount }}" data-gosi="{{ $line->gosi_employee_amount }}" data-advance="{{ $line->advance_deduction }}" data-late="{{ $line->late_penalty_deduction }}" data-other="{{ $line->other_deduction }}">
            <td class="dv-ix mono">{{ $loop->iteration }}</td>
            <td class="mono" dir="ltr">{{ $line->employee->employee_code ?: '—' }}</td><td>{{ $line->employee->name }}</td>
            <td class="n mono">{{ $n2($line->base_salary) }}</td><td class="n mono">{{ $n2($al) }}</td><td class="n mono">{{ $n2($line->commission_amount) }}</td><td class="n mono">{{ $n2($line->gross_amount) }}</td><td class="n mono">{{ $n2($line->gosi_employee_amount) }}</td>
            @foreach (['advance_deduction' => 'advance', 'late_penalty_deduction' => 'late', 'other_deduction' => 'other'] as $col => $k)
              <td class="n mono">@if ($draft)<input type="text" class="pr-in" inputmode="decimal" data-in="{{ $k }}" form="payrollLinesForm" name="{{ $col }}[{{ $line->id }}]" value="{{ old($col.'.'.$line->id, $line->$col) }}">@else{{ $n2($line->$col) }}@endif</td>
            @endforeach
            @foreach ($XC as $c)<td class="n mono">@if ($draft)<input type="text" class="pr-in" inputmode="decimal" data-in="x{{ $c->id }}" data-xk="{{ $c->kind }}" form="payrollLinesForm" name="extra[{{ $line->id }}][{{ $c->id }}]" value="{{ old('extra.'.$line->id.'.'.$c->id, $xv($line, $c)) }}">@else{{ $n2($xv($line, $c)) }}@endif</td>@endforeach
            <td data-net class="n mono"><b>{{ $n2($line->net_amount) }}</b></td>
          </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">الإجمالي · {{ $L->count() }} موظف</td><td class="n mono">{{ $n2($tBase) }}</td><td class="n mono">{{ $n2($tAl) }}</td><td class="n mono">{{ $n2($tCom) }}</td><td class="n mono">{{ $n2($tG) }}</td><td class="n mono">{{ $n2($tS) }}</td><td class="n mono" data-total-advances>{{ $n2($tA) }}</td><td class="n mono" data-total-late>{{ $n2($tL) }}</td><td class="n mono" data-total-other>{{ $n2($tO) }}</td>@foreach ($XC as $c)<td class="n mono" data-total-x="{{ $c->id }}">{{ $n2($xTot($c)) }}</td>@endforeach<td class="n mono" data-total-net>{{ $n2($tN) }}</td></tr></tfoot>
      </table></div>
      <div class="dv-gfoot"><span>{{ $L->count() }} موظف</span><span class="dv-gfoot__sp"></span><span class="dv-faint">{{ $draft ? 'عدّل السلف والغرامات والخصومات في الخانات — الصافي يُحسب فورًا' : 'للقراءة فقط' }}</span></div>
    </section>
  </div>

  <div class="dv-bot" id="bot" aria-label="إجماليات المسيّر">
    <div class="dv-bot__c" id="botc">
      <span class="dv-bot__sp"></span>
      <div class="dv-totals"><div><span>الرواتب والبدلات والعمولات</span><b class="mono">{{ $n2($tG) }}</b></div><div><span>إجمالي الخصومات</span><b class="mono" data-b-ded>{{ $n2($tS + $tA + $tL + $tO + $tXD) }}</b></div>@if ($XC->where('kind', 'addition')->count())<div><span>إضافات مخصّصة</span><b class="mono" data-b-add>{{ $n2($tXA) }}</b></div>@endif</div>
      <span class="dv-bsep" aria-hidden="true"></span>
      <div class="dv-grand"><span>صافي المستحق للموظفين</span><b class="mono"><span data-b-net>{{ $n2($tN) }}</span> <small>ر.س</small></b></div>
    </div>
  </div>
</div>
@if ($draft)
<div class="vd" id="dlgCol" hidden>
  <form method="POST" action="{{ route('payroll-runs.columns.store', $pr) }}">@csrf
    <h3>إضافة عمود للمسيّر</h3>
    <div class="b">
      <label>اسم العمود</label><input type="text" name="name" id="colName" maxlength="80" required placeholder="مثال: مخالفة مرورية، مكافأة، عمولة إضافية…">
      <label>النوع</label><select name="kind" id="colKind"><option value="deduction">خصم من الراتب (استقطاع)</option><option value="addition">إضافة للراتب</option></select>
      <label>الحساب المحاسبي</label><select name="accounting_account_id" required><option value="">— اختر الحساب —</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select>
      <p class="lst-dim" id="colHint" style="margin:6px 0 0;font-size:12px">الخصم يُسجَّل دائنًا على هذا الحساب (مثل إيراد مخالفات أو ذمة)، والإضافة مدينًا عليه (مصروف).</p>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">إضافة العمود</button><button class="ui-btn ui-btn--plain" type="button" id="colX">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span><span><kbd dir="ltr">Esc</kbd> المسيرات</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  var GOSI = {{ (float) $tS }}, rows = [].slice.call(document.querySelectorAll('[data-line]')), warn = document.querySelector('[data-neg]');
  function num(v) { return parseFloat(String(v == null ? '' : v).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).replace(/,/g, '')) || 0; }
  function fmt(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function set(sel, t) { document.querySelectorAll(sel).forEach(function (e) { e.textContent = t; }); }
  function recalc() { var s = { net: 0, advance: 0, late: 0, other: 0, xa: 0, xd: 0 }, XT = {}, any = false;
    rows.forEach(function (r) { var v = {}; ['advance', 'late', 'other'].forEach(function (k) { var i = r.querySelector('[data-in="' + k + '"]'); v[k] = i ? num(i.value) : num(r.dataset[k]); s[k] += v[k]; });
      var xa = 0, xd = 0; [].forEach.call(r.querySelectorAll('[data-xk]'), function (i) { var a = num(i.value), id = i.dataset.in.slice(1); XT[id] = (XT[id] || 0) + a; if (i.dataset.xk === 'addition') xa += a; else xd += a; });
      var net = Math.round((num(r.dataset.gross) - num(r.dataset.gosi) - v.advance - v.late - v.other + xa - xd) * 100) / 100, c = r.querySelector('[data-net]'); c.innerHTML = '<b>' + fmt(net) + '</b>'; c.classList.toggle('pr-neg', net < 0); if (net < 0) any = true; s.net += net; s.xa += xa; s.xd += xd; });
    Object.keys(XT).forEach(function (id) { set('[data-total-x="' + id + '"]', fmt(XT[id])); });
    set('[data-b-add]', fmt(s.xa));
    set('[data-total-net],[data-b-net]', fmt(s.net)); set('[data-total-advances]', fmt(s.advance)); set('[data-total-late]', fmt(s.late)); set('[data-total-other]', fmt(s.other)); set('[data-b-ded]', fmt(GOSI + s.advance + s.late + s.other + s.xd)); warn.hidden = !any; }
  document.querySelectorAll('[data-in]').forEach(function (i) { i.addEventListener('input', recalc); });
  var dc = document.getElementById('dlgCol'), ba = document.getElementById('bAddCol');
  if (ba && dc) { ba.addEventListener('click', function () { dc.hidden = false; document.getElementById('colName').focus(); }); document.getElementById('colX').addEventListener('click', function () { dc.hidden = true; });
    document.getElementById('colKind').addEventListener('change', function () { document.getElementById('colHint').textContent = this.value === 'addition' ? 'الإضافة تُسجَّل مدينة على هذا الحساب (مصروف) وتزيد صافي الموظف.' : 'الخصم يُسجَّل دائنًا على هذا الحساب (مثل إيراد مخالفات أو ذمة) ويقلّل صافي الموظف.'; }); }
  var f = document.getElementById('payrollLinesForm'), bp = document.getElementById('bPrint');
  document.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && e.key.toLowerCase() === 's' && f && document.querySelector('[data-in]')) { e.preventDefault(); f.requestSubmit(); }
    else if (mod && e.code === 'KeyP') { e.preventDefault(); window.open(bp.href, '_blank'); }
    else if (e.key === 'Escape' && dc && !dc.hidden) { dc.hidden = true; }
    else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href;
  });
  function paintFav() { if (!window.V2) return; var o = V2.favs().some(function (x) { return x.url === V2.currentUrl(); }); document.getElementById('favT').textContent = o ? 'في المفضلة' : 'للمفضلة'; document.getElementById('bFav').classList.toggle('is-on', o); }
  document.getElementById('bFav').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (x) { return x.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'مسيّر رواتب {{ $pr->period_start->format('Y/m') }}' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
});
</script>
@endpush
