@extends('v2.layouts.gk')
{{-- V2 · ميزان المراجعة. المتغيرات: $childrenByParent $balances $totalDebit $totalCredit $differenceDetails $from $to --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $dash = fn ($n) => abs((float) $n) > 0.004 ? number_format((float) $n, 2) : '—';
    $diff = round($totalDebit - $totalCredit, 2);
    $ok = abs($diff) <= 0.01;
    $hasActivity = fn ($a) => ($balances[$a->id]['debit'] ?? 0) != 0 || ($balances[$a->id]['credit'] ?? 0) != 0;
    $roots = $childrenByParent->get(0, collect())->filter($hasActivity);
    $rows = [];
    $walk = function ($acc, $depth) use (&$walk, &$rows, $childrenByParent, $hasActivity, $balances) {
        $kids = $childrenByParent->get($acc->id, collect())->filter($hasActivity);
        $b = $balances[$acc->id] ?? ['debit' => 0, 'credit' => 0];
        $rows[] = ['a' => $acc, 'd' => $depth, 'k' => $kids->count(), 'dr' => $b['debit'], 'cr' => $b['credit'], 'net' => round($b['debit'] - $b['credit'], 2)];
        foreach ($kids as $k) { $walk($k, $depth + 1); }
    };
    foreach ($roots as $r) { $walk($r, 0); }
    $q = array_filter(['from' => $from, 'to' => $to]);
    $dd = $differenceDetails;
    $ddTotal = round((float) ($dd['total'] ?? 0), 2);
    $levels = \App\Http\Controllers\FinancialReportController::TRIAL_BALANCE_LEVELS;
@endphp
@include('v2.accounting.reports._rcss')
@section('title', 'ميزان المراجعة')

@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'ميزان المراجعة', 'rnote' => count($rows).' حساب', 'rtools' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bFold">طيّ الكل</button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bUnfold">فتح الكل</button><span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--soft fsa-act lst-b" id="bXls" href="#">Excel</a><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="#" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>'])
@endsection

@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <form class="rp-card rp-flt" id="flt" method="GET" action="{{ route('accounting.reports.trial-balance') }}">
    <div><label for="f-from">من تاريخ</label><input class="rp-in mono" id="f-from" name="from" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $from) }}"></div>
    <div><label for="f-to">إلى تاريخ</label><input class="rp-in mono" id="f-to" name="to" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $to) }}"></div>
    <div><label for="lvl">مستوى الطباعة/التصدير</label><select class="rp-in" id="lvl"><option value="">كل التفاصيل</option>@foreach ($levels as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <button type="submit" class="ui-btn ui-btn--primary">تحديث</button>
    @if ($from || $to)<a class="ui-btn ui-btn--plain" href="{{ route('accounting.reports.trial-balance') }}">إعادة التعيين</a>@endif
  </form>

  <div class="rp-kpis">
    <div class="rp-kpi"><small>إجمالي المدين</small><b class="mono">{{ $fmt($totalDebit) }}</b></div>
    <div class="rp-kpi"><small>إجمالي الدائن</small><b class="mono">{{ $fmt($totalCredit) }}</b></div>
    <div class="rp-kpi {{ $ok ? 'ok' : 'bad' }}"><small>الفرق</small><b class="mono">{{ $fmt($diff) }}</b></div>
    <div class="rp-kpi {{ $ok ? 'ok' : 'bad' }}" style="display:flex;align-items:center"><b>{{ $ok ? 'الميزان متوازن ✓' : 'الميزان غير متوازن' }}</b></div>
  </div>

  @unless ($ok)
    <div class="rp-alert"><b>الميزان غير متوازن بفرق {{ $fmt($diff) }}.</b>
      @if ($ddTotal != 0) الأسباب المعروفة تفسّر {{ $fmt($ddTotal) }} منه. @endif
      @if (($dd['hidden_accounts'] ?? collect())->isNotEmpty() || ($dd['unbalanced_entries'] ?? collect())->isNotEmpty())
        <ul style="margin:4px 0 0;padding-inline-start:18px">
          @foreach ($dd['hidden_accounts'] ?? [] as $h)<li>حساب حيازة مستبعد <b class="mono">{{ $h['code'] }}</b> {{ $h['name'] }} — مدين {{ $fmt($h['debit']) }} / دائن {{ $fmt($h['credit']) }}</li>@endforeach
          @foreach ($dd['unbalanced_entries'] ?? [] as $en)<li>قيد غير متوازن <a class="mono" href="{{ route('accounting.journal-entries.show', $en['id']) }}">{{ $en['entry_no'] }}</a> — الفرق {{ $fmt($en['difference']) }}</li>@endforeach
        </ul>
      @endif
    </div>
  @endunless

  <section class="rp-card rp-scroll">
    @if (! count($rows))
      <p class="dim" style="padding:30px;text-align:center">لا توجد حسابات لها حركة خلال هذه الفترة.</p>
    @else
    <table class="rp-t" id="grid">
      <thead><tr><th style="width:130px">الكود</th><th>الحساب</th><th class="e" style="width:140px">مدين</th><th class="e" style="width:140px">دائن</th><th class="e" style="width:150px">الرصيد مدين</th><th class="e" style="width:150px">الرصيد دائن</th></tr></thead>
      <tbody id="tb">
        @foreach ($rows as $i => $r)
          <tr class="{{ $r['a']->is_group ? 'g' : '' }}" data-i="{{ $i }}" data-d="{{ $r['d'] }}" data-k="{{ $r['k'] }}">
            <td class="mono" style="padding-inline-start:{{ 10 + $r['d'] * 18 }}px">@if ($r['k'])<button type="button" class="tg" aria-label="طي/فتح">▾</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $r['a']->code }}</td>
            <td>{{ $r['a']->name_ar }}@if (! $r['a']->is_active) <span class="dim">· معطّل</span>@endif</td>
            <td class="e mono">{{ $dash($r['dr']) }}</td><td class="e mono">{{ $dash($r['cr']) }}</td>
            <td class="e mono">{{ $r['net'] > 0 ? $fmt($r['net']) : '—' }}</td><td class="e mono">{{ $r['net'] < 0 ? $fmt(-$r['net']) : '—' }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot><tr><td colspan="2">الإجمالي (الحسابات التفصيلية)</td><td class="e mono">{{ $fmt($totalDebit) }}</td><td class="e mono">{{ $fmt($totalCredit) }}</td><td class="e mono">{{ $diff > 0 ? $fmt($diff) : '—' }}</td><td class="e mono">{{ $diff < 0 ? $fmt(-$diff) : '—' }}</td></tr></tfoot>
    </table>
    @endif
  </section>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  ['#f-from', '#f-to'].forEach(function (s) { var el = $(s); el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; }); });
  function urls() {
    var q = new URLSearchParams(); ['from', 'to'].forEach(function (k) { var v = $('#f-' + k).value.replace(/\//g, '-'); if (v) q.set(k, v); }); if ($('#lvl').value) q.set('level', $('#lvl').value);
    var s = q.toString(); $('#bPrint').href = @json(route('accounting.reports.trial-balance.print')) + (s ? '?' + s : ''); $('#bXls').href = @json(route('accounting.reports.trial-balance.export')) + (s ? '?' + s : '');
  }
  urls(); $$('#f-from,#f-to,#lvl').forEach(function (e) { e.addEventListener('input', urls); e.addEventListener('change', urls); });
  /* طي/فتح الفروع: صف مخفي إذا كان أي سلف له مطويًا */
  var rows = $$('#tb tr'), folded = {};
  function apply() {
    var stack = [];
    rows.forEach(function (r) {
      var d = +r.dataset.d; while (stack.length && stack[stack.length - 1].d >= d) stack.pop();
      r.hidden = stack.some(function (s) { return s.f; });
      stack.push({ d: d, f: !!folded[r.dataset.i] });
      var t = r.querySelector('.tg'); if (t) t.textContent = folded[r.dataset.i] ? '◂' : '▾';
    });
  }
  $('#tb') && $('#tb').addEventListener('click', function (e) { var t = e.target.closest('.tg'); if (!t) return; var i = t.closest('tr').dataset.i; folded[i] = !folded[i]; apply(); });
  $('#bFold').addEventListener('click', function () { rows.forEach(function (r) { if (+r.dataset.k) folded[r.dataset.i] = true; }); apply(); });
  $('#bUnfold').addEventListener('click', function () { folded = {}; apply(); });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); window.open($('#bPrint').href, '_blank'); } });
});
</script>
@endpush
