{{-- V2 · كشف قطع العميل/المورد. $partyType (customer|supplier) + المتغيرات من StatementController: $pickedCustomers|$pickedSuppliers $all $from $to $docType $itemStatus $paymentStatus $perPage $hideEmpty $statements --}}
@include('v2.partials._xf')
@php
    $isC = $partyType === 'customer'; $picked = $isC ? $pickedCustomers : $pickedSuppliers; $param = $isC ? 'customer_id' : 'supplier_id'; $who = $isC ? 'العميل' : 'المورد'; $whoP = $isC ? 'العملاء' : 'الموردين';
    $docTypes = ['all' => 'كل المستندات', 'purchase' => 'فواتير الشراء', 'offer' => 'سندات العرض'] + ($isC ? ['sales' => 'فواتير المبيعات'] : []);
    $itemStatuses = ['all' => 'كل الحالات (عدا المُرجعة)', 'available' => 'متوفرة', 'reserved' => 'محجوزة', 'sold' => 'مباعة', 'returned' => 'مُرجعة'];
    $paymentStatuses = ['all' => 'الكل', 'unpaid' => 'مباعة غير مسددة', 'paid' => 'مسددة (صرف '.($isC ? 'عميل' : 'مورد').')'];
    $hasFilters = $picked->isNotEmpty() || $all || $from || $to || $docType !== 'all' || $itemStatus !== 'all' || $paymentStatus !== 'all';
    $money = fn ($v) => number_format((float) $v, 2); $dt = fn ($v) => str_replace('-', '/', (string) $v);
    $self = $isC ? 'customer-statement.items' : 'supplier-statement.items'; $mov = $isC ? 'customer-statement' : 'supplier-statement';
@endphp
@section('title', 'كشف قطع '.$who)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route($mov) }}">الحركات المالية <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($picked->isNotEmpty() || $all)<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route($self.'.print', request()->query()) }}">طباعة</a>@endif
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'تقارير الحسابات', 'secUrl' => route($mov), 'crumbs' => [['كشف قطع '.$who]], 'acts' => $acts])
@endsection
@section('gk_main')
@push('head')<style>.gk-root .it-pop{position:absolute;z-index:20;background:#fff;border:1px solid #c9d2e0;border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:240px;overflow:auto;min-width:300px}.gk-root .it-pop button{display:flex;width:100%;justify-content:space-between;gap:8px;padding:5px 10px;border:0;background:none;font:inherit;font-size:13px;cursor:pointer;text-align:start}.gk-root .it-pop button:hover{background:#f0f6ff}.gk-root .it-chip{display:inline-flex;gap:6px;align-items:center;border:1px solid #c9d2e0;border-radius:12px;padding:2px 8px;margin:2px;background:#f6f9ff;font-size:12.5px;cursor:pointer}</style>@endpush
<div class="cmp-sub xf-page" id="page">
  <form id="fIt" method="GET" action="{{ route($self) }}" style="display:contents">
    <section class="xf-card"><h2>بحث وتصفية</h2><div class="xf-g">
      <div class="xf-f full" style="position:relative"><label>{{ $whoP }} <label class="xf-ck" style="display:inline-flex;margin-inline-start:12px"><input type="checkbox" name="all" value="1" id="all" @checked($all)> كشف كامل لجميع {{ $whoP }}</label></label>
        <div id="pbody"><input type="search" id="psr" autocomplete="off" placeholder="اكتب رقم أو اسم {{ $who }}…"><div class="it-pop" id="ppop" hidden></div>
          <div id="pins">@foreach ($picked as $p)<input type="hidden" name="{{ $param }}[]" value="{{ $p->id }}">@endforeach</div>
          <div id="pchips">@foreach ($picked as $p)<span class="it-chip" data-id="{{ $p->id }}">{{ $p->name }} <span class="mono">#{{ $p->number }}</span> ×</span>@endforeach</div></div></div>
      <div class="xf-f"><label>نوع المستند</label><select name="doc_type">@foreach ($docTypes as $k => $l)<option value="{{ $k }}" @selected($docType === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>حالة القطعة</label><select name="item_status_filter">@foreach ($itemStatuses as $k => $l)<option value="{{ $k }}" @selected($itemStatus === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>السداد</label><select name="payment_status_filter">@foreach ($paymentStatuses as $k => $l)<option value="{{ $k }}" @selected($paymentStatus === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>من تاريخ</label><input type="text" class="xd" name="from" inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dt($from) }}"></div>
      <div class="xf-f"><label>إلى تاريخ</label><input type="text" class="xd" name="to" inputmode="numeric" placeholder="yyyy/mm/dd" value="{{ $dt($to) }}"></div>
      <div class="xf-f"><label>قطعة لكل صفحة</label><select name="per_page">@foreach ([25, 50, 100, 200] as $s)<option value="{{ $s }}" @selected($perPage === $s)>{{ $s }}</option>@endforeach</select></div>
      <label class="xf-ck"><input type="checkbox" name="hide_empty" value="1" @checked($hideEmpty)> إخفاء {{ $whoP }} بدون قطع مطابقة</label></div>
      <div style="display:flex;gap:8px;margin-top:8px"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">عرض القطع</button>@if ($hasFilters)<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route($self) }}">إعادة تعيين</a>@endif</div></section>
  </form>
  @if ($all)<p class="xf-h">{{ $hideEmpty ? $whoP.' الذين لديهم قطع مطابقة للتصفية: ' : 'كل '.$whoP.': ' }}<b>{{ $statements->count() }}</b></p>@endif
  @forelse ($statements as $st) @php $party = $st[$partyType]; $s = $st['summary']; $rows = $st['rows']; @endphp
    <section class="xf-card"><h2>{{ $party->name }} <span class="xf-h">رقم {{ $who }}: {{ $party->number }}@if ($party->phone) — {{ $party->phone }}@endif</span></h2>
      <p class="xf-h">المتوفرة {{ $s['count_available'] }} · {{ $money($s['cost_available']) }} — المحجوزة {{ $s['count_reserved'] }} — المُرجعة {{ $s['count_returned'] }} · {{ $money($s['cost_returned']) }} — المباعة {{ $s['count_sold'] }} · {{ $money($s['cost_sold']) }} — صرف {{ $s['count_paid_out'] }} · {{ $money($s['cost_paid_out']) }} — مباعة غير مسددة {{ $s['count_sold_unpaid'] }} · {{ $money($s['cost_sold_unpaid']) }}</p>
      @if ($rows->isEmpty())<p class="xf-h">لا توجد قطع مسجّلة مطابقة لهذه التصفية.</p>
      @else<div style="overflow:auto"><table class="xf-t"><thead><tr><th>التاريخ</th><th>المستند</th><th>كود القطعة</th><th>الاسم</th><th>العيار</th><th>الوزن (جم)</th><th>التكلفة</th><th>حالة القطعة</th><th>السداد</th></tr></thead><tbody>
        @foreach ($rows as $r)<tr><td class="mono">{{ $r['date'] ?? '—' }}</td><td>{{ $r['doc_type'] }} <span class="mono">{{ $r['doc_no'] }}</span></td><td class="mono">{{ $r['item_code'] }}</td><td>{{ $r['item_name'] ?: '—' }}</td><td>{{ $r['karat'] ?: '—' }}</td><td>{{ $r['weight_g'] > 0 ? number_format($r['weight_g'], 3) : '—' }}</td><td>{{ $money($r['cost']) }}</td><td>{{ $r['status_label'] }}</td>
          <td>{{ ! $r['is_origin'] ? '—' : ($r['payout_status'] === 'paid' ? 'مسدد' : ($r['current_status'] === 'sold' ? 'غير مسدد' : '—')) }}</td></tr>@endforeach</tbody></table></div>
        @if ($rows->hasPages())<div style="margin-top:8px">{{ $rows->onEachSide(1)->links() }}</div>@endif @endif</section>
  @empty
    <section class="xf-card"><h2>{{ $all ? 'لا يوجد '.$whoP.' لديهم قطع مطابقة' : 'اختر '.$who.' واحدًا أو أكثر لعرض قطعهم المسجّلة' }}</h2><p class="xf-h">{{ $all ? 'غيّر الحالة أو السداد أو الفترة وأعد المحاولة.' : 'استخدم مربع البحث، أو فعّل «كشف كامل لجميع '.$whoP.'».' }}</p></section>
  @endforelse
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, url = @json(route($isC ? 'customers.search' : 'suppliers.search')), param = @json($param), t;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function tog() { $('#pbody').hidden = $('#all').checked; } $('#all').addEventListener('change', tog); tog();
  function bind(ch) { ch.addEventListener('click', function () { var i = $('#pins input[value="' + ch.dataset.id + '"]'); if (i) i.remove(); ch.remove(); }); }
  document.querySelectorAll('#pchips .it-chip').forEach(bind);
  $('#psr').addEventListener('input', function () { clearTimeout(t); var q = this.value.trim(), pop = $('#ppop'); if (!q) { pop.hidden = true; return; } t = setTimeout(function () {
    fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (l) { pop.innerHTML = ''; (l || []).slice(0, 12).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<span>' + esc(x.name) + '</span><span class="mono">#' + esc(x.number || x.id) + '</span>';
      b.onclick = function () { pop.hidden = true; $('#psr').value = ''; if ($('#pins input[value="' + x.id + '"]')) return; var i = document.createElement('input'); i.type = 'hidden'; i.name = param + '[]'; i.value = x.id; $('#pins').appendChild(i); var c = document.createElement('span'); c.className = 'it-chip'; c.dataset.id = x.id; c.innerHTML = esc(x.name) + ' ×'; bind(c); $('#pchips').appendChild(c); };
      pop.appendChild(b); }); if (!pop.children.length) pop.innerHTML = '<div class="xf-h" style="padding:8px">لا نتائج</div>'; pop.hidden = false; }); }, 250); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = $('#bBack').href; });
});
</script>
@endpush
