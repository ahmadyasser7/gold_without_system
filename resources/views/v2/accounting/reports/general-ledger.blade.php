@extends('v2.layouts.gk')
{{-- V2 · دفتر الأستاذ. المتغيرات: $accounts $ledgers $accountIds $from $to $partyType $partyInput $partyLedger $partyOptions --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $dash = fn ($n) => (float) $n > 0 ? number_format((float) $n, 2) : '—';
    $accJs = $accounts->map(fn ($a) => ['id' => $a->id, 'c' => $a->code, 'n' => $a->name_ar])->values();
    $printQ = array_filter(['account_id' => $accountIds->all(), 'from' => $from, 'to' => $to, 'party_type' => $partyLedger ? $partyType : null, 'party' => $partyLedger ? $partyInput : null]);
    $has = $ledgers->isNotEmpty() || $partyLedger;
@endphp
@include('v2.accounting.reports._rcss')
@push('head')
<style>
.gk-root .gl-chips{display:flex;flex-wrap:wrap;gap:4px;min-height:26px;align-items:center}
.gk-root .gl-chip{background:#e8f0ff;border:1px solid #b6ccf5;border-radius:12px;padding:1px 8px;font-size:12px;display:inline-flex;gap:6px;align-items:center}
.gk-root .gl-chip button{border:0;background:none;cursor:pointer;color:#555;padding:0}
.jf-pop{font-family:inherit;position:fixed;z-index:80;background:#fff;border:1px solid #9fb0c8;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.18);max-height:240px;overflow:auto;font-size:12.5px}.jf-pop[hidden]{display:none}
.jf-pop div{padding:3px 8px;cursor:pointer;white-space:nowrap}.jf-pop div.on{background:#e4eeff}.jf-pop div b{margin-inline-end:6px}
</style>
@endpush
@section('title', 'دفتر الأستاذ')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'دفتر الأستاذ', 'rtools' => $has ? '<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bPrint" href="'.e(route('accounting.reports.general-ledger.print', $printQ)).'" target="_blank">طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>' : ''])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <form class="rp-card rp-flt" id="flt" method="GET" action="{{ route('accounting.reports.general-ledger') }}">
    <div style="flex:1;min-width:320px"><label>الحسابات <span class="dim">(اكتب الكود أو الاسم ثم Enter؛ يمكن اختيار أكثر من حساب)</span></label>
      <div class="gl-chips" id="chips"></div><input class="rp-in" id="acq" type="text" placeholder="ابحث عن حساب…" autocomplete="off" style="width:100%;margin-top:4px"><div id="hid"></div></div>
    <div><label for="f-from">من تاريخ</label><input class="rp-in mono rp-date" id="f-from" name="from" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $from) }}"></div>
    <div><label for="f-to">إلى تاريخ</label><input class="rp-in mono rp-date" id="f-to" name="to" type="text" placeholder="yyyy/mm/dd" value="{{ str_replace('-', '/', (string) $to) }}"></div>
    <div><label for="pt">حركة طرف</label><select class="rp-in" id="pt" name="party_type"><option value="">—</option><option value="customer"@selected($partyType === 'customer')>عميل</option><option value="supplier"@selected($partyType === 'supplier')>مورد</option></select></div>
    <div><label for="pp">الطرف (رقم أو اسم)</label><input class="rp-in" id="pp" name="party" list="plist" value="{{ $partyInput }}" autocomplete="off" style="min-width:200px"><datalist id="plist"></datalist></div>
    <button type="submit" class="ui-btn ui-btn--primary">عرض</button>
    @if ($has)<a class="ui-btn ui-btn--plain" href="{{ route('accounting.reports.general-ledger') }}">إعادة التعيين</a>@endif
  </form>

  @unless ($has)
    <div class="rp-card" style="padding:40px;text-align:center"><p class="dim" style="margin:0">اختر حسابًا أو أكثر (أو طرفًا) ثم اضغط «عرض» لاستعراض الحركة.</p></div>
  @endunless

  @foreach ($ledgers as $l)
    <section class="rp-card">
      <h3 class="rp-h"><span class="mono">{{ $l['account']->code }}</span> — {{ $l['account']->name_ar }} <span class="dim">· {{ $l['rows']->count() }} حركة</span></h3>
      <table class="rp-t"><thead><tr><th style="width:110px">التاريخ</th><th style="width:150px">رقم القيد</th><th>الوصف</th><th class="e" style="width:140px">مدين</th><th class="e" style="width:140px">دائن</th><th class="e" style="width:150px">الرصيد</th></tr></thead>
      <tbody>
        @if ($from)<tr class="g"><td colspan="5">رصيد افتتاحي</td><td class="e mono">{{ $fmt($l['opening_balance']) }}</td></tr>@endif
        @forelse ($l['rows'] as $r)<tr><td class="mono">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('Y/m/d') }}</td><td class="mono">{{ $r['entry_no'] }}</td><td>{{ $r['description'] }}</td><td class="e mono">{{ $dash($r['debit']) }}</td><td class="e mono">{{ $dash($r['credit']) }}</td><td class="e mono">{{ $fmt($r['running_balance']) }}</td></tr>
        @empty<tr><td colspan="6" class="dim" style="text-align:center">لا توجد حركات بهذه الفترة</td></tr>@endforelse
      </tbody>
      @if ($l['rows']->isNotEmpty())<tfoot><tr data-testid="gl-account-totals"><td colspan="3">الإجمالي / الرصيد الختامي</td><td class="e mono">{{ $fmt($l['total_debit']) }}</td><td class="e mono">{{ $fmt($l['total_credit']) }}</td><td class="e mono">{{ $fmt($l['closing_balance']) }}</td></tr></tfoot>@endif
      </table>
    </section>
  @endforeach

  @if ($partyLedger)
    @php $pl = $partyLedger; @endphp
    <section class="rp-card">
      <h3 class="rp-h">حركة {{ $pl['type'] === 'customer' ? 'العميل' : 'المورد' }}: #{{ $pl['party']->number }} — {{ $pl['party']->name }} <span class="dim">· {{ $pl['rows']->count() }} حركة · {{ $pl['type'] === 'customer' ? 'الرصيد = مدين − دائن' : 'الرصيد = دائن − مدين' }}</span></h3>
      <table class="rp-t"><thead><tr><th style="width:110px">التاريخ</th><th style="width:150px">المرجع</th><th>النوع</th><th>الحساب</th><th>ملاحظات</th><th class="e" style="width:120px">مدين</th><th class="e" style="width:120px">دائن</th><th class="e" style="width:130px">الرصيد</th></tr></thead>
      <tbody>
        @if ($from)<tr class="g"><td colspan="7">رصيد افتتاحي</td><td class="e mono">{{ $fmt($pl['opening']) }}</td></tr>@endif
        @forelse ($pl['rows'] as $r)<tr><td class="mono">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('Y/m/d') }}</td><td class="mono">{{ $r['ref_no'] }}</td><td>{{ $r['type'] }}</td><td>{{ $r['account'] ?? '—' }}</td><td>{{ $r['note'] }}</td><td class="e mono">{{ $dash($r['debit']) }}</td><td class="e mono">{{ $dash($r['credit']) }}</td><td class="e mono">{{ $fmt($r['running_balance']) }}</td></tr>
        @empty<tr><td colspan="8" class="dim" style="text-align:center">لا توجد حركات بهذه الفترة</td></tr>@endforelse
      </tbody>
      @if ($pl['rows']->isNotEmpty())<tfoot><tr><td colspan="5">الإجمالي / الرصيد الختامي</td><td class="e mono">{{ $fmt($pl['debit']) }}</td><td class="e mono">{{ $fmt($pl['credit']) }}</td><td class="e mono" data-testid="party-ledger-closing">{{ $fmt($pl['closing']) }}</td></tr></tfoot>@endif
      </table>
    </section>
  @endif
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Enter</kbd> إضافة الحساب</span><span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endsection
@include('v2.accounting.reports._rscripts')
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); };
  var ACC = @json($accJs), SEL = @json($accountIds->all()), PARTY = @json(['customer' => $partyOptions['customer']->map(fn ($p) => $p->number.' — '.$p->name)->values(), 'supplier' => $partyOptions['supplier']->map(fn ($p) => $p->number.' — '.$p->name)->values()]);
  var byId = {}; ACC.forEach(function (a) { byId[a.id] = a; });
  function draw() {
    $('#chips').innerHTML = SEL.map(function (id) { var a = byId[id]; return a ? '<span class="gl-chip"><b class="mono">' + a.c + '</b>' + a.n + '<button type="button" data-x="' + id + '" aria-label="إزالة">✕</button></span>' : ''; }).join('');
    $('#hid').innerHTML = SEL.map(function (id) { return '<input type="hidden" name="account_id[]" value="' + id + '">'; }).join('');
  }
  $('#chips').addEventListener('click', function (e) { var b = e.target.closest('[data-x]'); if (b) { SEL = SEL.filter(function (i) { return String(i) !== b.dataset.x; }); draw(); } });
  var pop = document.createElement('div'); pop.className = 'jf-pop'; pop.hidden = true; document.body.appendChild(pop); var list = [], sel = 0, inp = $('#acq');
  function show() { var q = inp.value.trim().toLowerCase(); list = ACC.filter(function (a) { return SEL.indexOf(a.id) < 0 && (!q || (a.c + ' ' + a.n).toLowerCase().indexOf(q) > -1); }).slice(0, 60); sel = 0; pop.innerHTML = list.map(function (a, i) { return '<div data-i="' + i + '"' + (i ? '' : ' class="on"') + '><b class="mono">' + a.c + '</b>' + a.n + '</div>'; }).join('') || '<div class="dim">لا نتائج</div>'; var r = inp.getBoundingClientRect(); pop.style.left = r.left + 'px'; pop.style.top = (r.bottom + 2) + 'px'; pop.style.minWidth = Math.max(300, r.width) + 'px'; pop.hidden = false; }
  function add(i) { var a = list[i]; if (!a) return; SEL.push(a.id); inp.value = ''; pop.hidden = true; draw(); }
  inp.addEventListener('focus', show); inp.addEventListener('input', show); inp.addEventListener('blur', function () { setTimeout(function () { pop.hidden = true; }, 150); });
  pop.addEventListener('mousedown', function (e) { var d = e.target.closest('[data-i]'); if (d) { e.preventDefault(); add(+d.dataset.i); inp.focus(); } });
  inp.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, Math.min(list.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1))); [].forEach.call(pop.children, function (d, i) { d.classList.toggle('on', i === sel); }); }
    else if (e.key === 'Enter') { e.preventDefault(); if (!pop.hidden && list.length) add(sel); else $('#flt').submit(); }
    else if (e.key === 'Escape') { pop.hidden = true; }
  });
  function plist() { var t = $('#pt').value; $('#plist').innerHTML = (PARTY[t] || []).map(function (s) { return '<option value="' + s.replace(/"/g, '&quot;') + '">'; }).join(''); }
  $('#pt').addEventListener('change', plist); plist(); draw();
});
</script>
@endpush
