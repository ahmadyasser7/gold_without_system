{{-- قائمة V2 عامة: شريط علوي + فلاتر GET + جدول + تذييل/ترقيم. المتغيرات:
  $sec $secUrl? $crumbs $count? $countLabel? $note? $acts (HTML) $filters [[t:q|select, name, v, ph?, empty?, opts?]] $cols [[l, e?(نهاية), grow?]]
  $rows [[url?, cells[HTML…], ch?(بيانات سطر)]] $pager? $emptyTitle $emptyHint $keys? (HTML) $title --}}
@include('v2.accounting.reports._lcss')
@include('v2.partials._xf')
@section('title', $title ?? end($crumbs)[0])
@section('gk_bar')
@include('v2.partials._bar', ['sec' => $sec, 'secUrl' => $secUrl ?? route('dashboard'), 'crumbs' => $crumbs, 'count' => $count ?? null, 'countLabel' => $countLabel ?? '', 'note' => $note ?? null, 'acts' => $acts ?? ''])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card">
    @if (! empty($filters))
    <form method="GET" class="lst-flt" style="display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);font-size:12.5px;flex-wrap:wrap">
      @foreach ($filters as $f)
        @if ($f['t'] === 'q')<input type="search" name="{{ $f['name'] }}" value="{{ $f['v'] ?? '' }}" placeholder="{{ $f['ph'] ?? 'بحث…' }}" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 8px;width:210px">
        @elseif ($f['t'] === 'date')<label>{{ $f['l'] }} <input type="text" class="xd" name="{{ $f['name'] }}" value="{{ $f['v'] ?? '' }}" placeholder="yyyy/mm/dd" inputmode="numeric" style="height:26px;width:104px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 6px"></label>
        @else<select name="{{ $f['name'] }}" style="height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit">@foreach ($f['opts'] as $k => $l)<option value="{{ $k }}" @selected((string) ($f['v'] ?? '') === (string) $k)>{{ $l }}</option>@endforeach</select>@endif
      @endforeach
      <button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">تطبيق</button>
    </form>
    @endif
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if (count($rows))
      <table class="ui-table lst-grid" id="grid"><thead><tr>@foreach ($cols as $c)<th class="{{ ! empty($c['e']) ? 'is-end' : '' }}{{ ! empty($c['grow']) ? ' lst-grow' : '' }}">{{ $c['l'] }}</th>@endforeach</tr></thead><tbody id="tb">
        @foreach ($rows as $r)<tr class="lst-row" @if (! empty($r['url'])) data-url="{{ $r['url'] }}" @endif>@foreach ($r['cells'] as $i => $cell)<td class="{{ ! empty($cols[$i]['e']) ? 'is-end mono' : '' }}{{ ! empty($cols[$i]['grow']) ? ' lst-grow' : '' }}">{!! $cell !!}</td>@endforeach</tr>@endforeach
      </tbody>@if (! empty($foot))<tfoot><tr>@foreach ($foot as $i => $cell)<td class="{{ ! empty($cols[$i]['e']) ? 'is-end mono' : '' }}">{!! $cell !!}</td>@endforeach</tr></tfoot>@endif</table>
      @else<div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">{{ $emptyTitle ?? 'لا توجد بيانات' }}</b><br>{{ $emptyHint ?? '' }}</p></div></div>@endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ isset($pager) && $pager ? $pager->total() : count($rows) }} {{ $countLabel ?? 'سجل' }}</span><span class="lst-foot__sp"></span>@if (isset($pager) && $pager && $pager->hasPages())<span>{{ $pager->onEachSide(1)->links() }}</span>@endif</div>
  </section></div>
</div>
@isset($extra){!! $extra !!}@endisset
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑↓</kbd> تنقّل</span><span><kbd dir="ltr">Ctrl+Enter</kbd> فتح</span>{!! $keys ?? '' !!}@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var rows = [].slice.call(document.querySelectorAll('#tb tr')), cur = null;
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3800); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  function sel(r) { rows.forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; if (r) { r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' }); } }
  rows.forEach(function (r) { r.addEventListener('click', function (e) { if (e.target.closest('a,button,form')) return; sel(r); }); r.addEventListener('dblclick', function (e) { if (r.dataset.url && !e.target.closest('a,button,form')) location.href = r.dataset.url; }); }); if (rows[0]) sel(rows[0]);
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  document.addEventListener('keydown', function (e) {
    var t = e.target.tagName; if (t === 'INPUT' || t === 'SELECT' || t === 'TEXTAREA') return;
    var b = document.getElementById('bNew'), back = document.getElementById('bBack');
    if (e.key === 'Insert' && b) { e.preventDefault(); b.click(); }
    else if (e.key === 'Escape' && back) { location.href = back.href; }
    else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var i = rows.indexOf(cur); i = e.key === 'ArrowDown' ? Math.min(rows.length - 1, i + 1) : Math.max(0, i - 1); if (rows[i]) sel(rows[i]); }
    else if (e.key === 'Enter' && e.ctrlKey && cur && cur.dataset.url) { location.href = cur.dataset.url; }
  });
});
</script>
@endpush
