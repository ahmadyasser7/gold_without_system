@extends('v2.layouts.gk')
{{-- V2 · ميزان المراجعة (بنمط كشف الحساب/القوائم المعتمد). المتغيرات: $childrenByParent $balances $totalDebit $totalCredit $differenceDetails $from $to --}}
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
@push('head')
@include('v2.parties._css')
<style>
.gk-root .st-fp{width:auto;gap:12px;align-items:flex-end}.gk-root .st-fp .ui-field--date{width:170px;flex:none}.gk-root .st-fp .ui-date__chev{display:none}
.gk-root .st-fp .ui-field--lvl{width:190px;flex:none}
.gk-root .tb-sum .ok b{color:#16856b}.gk-root .tb-sum .bad b{color:#c4293a}
.gk-root .tb-sum .pill{margin-inline-start:auto;font-weight:600;font-size:12.5px}
.gk-root .tb-sum .pill.ok{color:#16856b}.gk-root .tb-sum .pill.bad{color:#c4293a}
.gk-root .tb-alert{margin:8px 10px 0;padding:7px 12px;border-radius:4px;font-size:12.5px;border:1px solid #f0b4bb;background:#fdecee;color:#8a1a28}
.gk-root .tb-t{table-layout:fixed;width:100%}
.gk-root .tb-t thead th{position:sticky;top:0;z-index:2}
.gk-root .tb-t tfoot td{position:sticky;bottom:0;z-index:2;background:#f6f8fa;font-weight:700;border-top:1px solid var(--c-line)}
.gk-root .tb-t tr.g td{font-weight:700;background:#fafbfc}
.gk-root .tb-t .tg{border:0;background:none;cursor:pointer;width:18px;color:#777;padding:0}
.gk-root .tb-t th,.gk-root .tb-t td{white-space:nowrap}
.gk-root .st-blk .tb-t th:nth-child(n),.gk-root .st-blk .tb-t td:nth-child(n){width:150px!important;white-space:nowrap}.gk-root .st-blk .tb-t th:nth-child(2),.gk-root .st-blk .tb-t td:nth-child(2){width:auto!important}
.gk-root .dim{color:#888}
</style>
@endpush
@section('title', 'ميزان المراجعة')

@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'ميزان المراجعة', 'rnote' => count($rows).' حساب', 'rtools' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bFold">طيّ الكل</button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bUnfold">فتح الكل</button><span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--soft fsa-act lst-b" id="bXls" href="#">Excel</a><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="#" target="_blank">طباعة <kbd class="p3-kbd" dir="ltr">Ctrl+P</kbd></a>'])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#fff">
  <div class="st-sum tb-sum">
    <div>إجمالي المدين <b class="mono">{{ $fmt($totalDebit) }}</b></div><div>إجمالي الدائن <b class="mono">{{ $fmt($totalCredit) }}</b></div>
    <div class="{{ $ok ? 'ok' : 'bad' }}">الفرق <b class="mono">{{ $fmt($diff) }}</b></div>
    <div>الحسابات <b class="mono">{{ count($rows) }}</b></div>
    <div class="pill {{ $ok ? 'ok' : 'bad' }}">{{ $ok ? 'الميزان متوازن ✓' : 'الميزان غير متوازن' }}</div>
  </div>
  <form class="st-flt" id="flt" method="GET" action="{{ route('accounting.reports.trial-balance') }}">
    <button type="button" class="ui-btn ui-btn--soft" id="fbtn" aria-expanded="false">تصفية ▾</button>
    <span class="st-rng" dir="ltr">{{ ($from || $to) ? str_replace('-', '/', (string) $from).' – '.str_replace('-', '/', (string) $to) : 'كل الفترات' }}</span>
    @if ($from || $to)<a class="ui-btn ui-btn--plain" href="{{ route('accounting.reports.trial-balance') }}">إعادة التعيين</a>@endif
    <div class="st-fp" id="fp" hidden>
      <div class="ui-field ui-field--date"><label for="f-from" class="ui-field__label">من تاريخ</label><input id="f-from" name="from" value="{{ str_replace('-', '/', (string) $from) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <div class="ui-field ui-field--date"><label for="f-to" class="ui-field__label">إلى تاريخ</label><input id="f-to" name="to" value="{{ str_replace('-', '/', (string) $to) }}" class="ui-input ui-input--soft mono" type="text" data-date></div>
      <div class="ui-field ui-field--lvl"><label for="lvl" class="ui-field__label">مستوى الطباعة/التصدير</label><div class="ui-field__control"><select class="ui-input ui-input--soft" id="lvl"><option value="">كل التفاصيل</option>@foreach ($levels as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div></div>
      <button type="submit" class="ui-btn ui-btn--primary" id="apply">تطبيق</button>
    </div>
  </form>

  @unless ($ok)
    <div class="tb-alert"><b>الميزان غير متوازن بفرق {{ $fmt($diff) }}.</b>
      @if ($ddTotal != 0) الأسباب المعروفة تفسّر {{ $fmt($ddTotal) }} منه. @endif
      @if (($dd['hidden_accounts'] ?? collect())->isNotEmpty() || ($dd['unbalanced_entries'] ?? collect())->isNotEmpty())
        <ul style="margin:4px 0 0;padding-inline-start:18px">
          @foreach ($dd['hidden_accounts'] ?? [] as $h)<li>حساب حيازة مستبعد <b class="mono">{{ $h['code'] }}</b> {{ $h['name'] }} — مدين {{ $fmt($h['debit']) }} / دائن {{ $fmt($h['credit']) }}</li>@endforeach
          @foreach ($dd['unbalanced_entries'] ?? [] as $en)<li>قيد غير متوازن <a class="mono" href="{{ route('accounting.journal-entries.show', $en['id']) }}">{{ $en['entry_no'] }}</a> — الفرق {{ $fmt($en['difference']) }}</li>@endforeach
        </ul>
      @endif
    </div>
  @endunless

  <div class="st-body">
    @if (! count($rows))
      <div class="st-empty">لا توجد حسابات لها حركة خلال هذه الفترة.</div>
    @else
    <section class="st-blk st-single">
    <table class="ui-table lst-grid tb-t" id="grid">
      <thead><tr><th>الكود</th><th>الحساب</th><th class="is-end">مدين</th><th class="is-end">دائن</th><th class="is-end">الرصيد مدين</th><th class="is-end">الرصيد دائن</th></tr></thead>
      <tbody id="tb">
        @foreach ($rows as $i => $r)
          <tr class="{{ $r['a']->is_group ? 'g' : '' }}" data-i="{{ $i }}" data-d="{{ $r['d'] }}" data-k="{{ $r['k'] }}">
            <td class="mono" style="padding-inline-start:{{ 10 + $r['d'] * 18 }}px">@if ($r['k'])<button type="button" class="tg" aria-label="طي/فتح">▾</button>@else<span style="display:inline-block;width:18px"></span>@endif{{ $r['a']->code }}</td>
            <td>{{ $r['a']->name_ar }}@if (! $r['a']->is_active) <span class="dim">· معطّل</span>@endif</td>
            <td class="is-end mono">{{ $dash($r['dr']) }}</td><td class="is-end mono">{{ $dash($r['cr']) }}</td>
            <td class="is-end mono">{{ $r['net'] > 0 ? $fmt($r['net']) : '—' }}</td><td class="is-end mono">{{ $r['net'] < 0 ? $fmt(-$r['net']) : '—' }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot><tr><td colspan="2">الإجمالي (الحسابات التفصيلية)</td><td class="is-end mono">{{ $fmt($totalDebit) }}</td><td class="is-end mono">{{ $fmt($totalCredit) }}</td><td class="is-end mono">{{ $diff > 0 ? $fmt($diff) : '—' }}</td><td class="is-end mono">{{ $diff < 0 ? $fmt(-$diff) : '—' }}</td></tr></tfoot>
    </table>
    </section>
    @endif
  </div>
  <div class="st-bar"><span>الحسابات التي لها حركة فقط · القيود المرحَّلة · أرصدة الحسابات الأب مجمَّعة من فروعها.</span><span class="sp"></span></div>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var fp = $('#fp'), fb = $('#fbtn');
  fb.addEventListener('click', function (e) { e.stopPropagation(); fp.hidden = !fp.hidden; fb.setAttribute('aria-expanded', String(!fp.hidden)); });
  document.addEventListener('mousedown', function (e) { if (!fp.hidden && !e.target.closest('#fp, #fbtn, [class*="ui-date"]')) { fp.hidden = true; fb.setAttribute('aria-expanded', 'false'); } });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: 'ميزان المراجعة' }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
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
