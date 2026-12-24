{{-- صفحة عرض مستند V2 عامة. المتغيرات: $sec $secUrl? $crumbs $note? $acts(HTML) $info(HTML)? $kpis [[l,v,cls?]]? $tables [[t, cols[[l,e?]], rows[[HTML…]], foot?[HTML…], empty?]]? $extra(HTML)? $title? --}}
@include('v2.accounting.reports._rcss')
@include('v2.partials._xf')
@section('title', $title ?? end($crumbs)[0])
@section('gk_bar')
@include('v2.partials._bar', ['sec' => $sec, 'secUrl' => $secUrl ?? route('dashboard'), 'crumbs' => $crumbs, 'note' => $note ?? null, 'acts' => $acts ?? ''])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if (session('error'))<div class="xf-err">{{ session('error') }}</div>@endif
  @if (! empty($info))<div class="xf-card" style="padding:8px 14px;display:flex;gap:6px 24px;flex-wrap:wrap;font-size:13px">{!! $info !!}</div>@endif
  @if (! empty($kpis))<div class="rp-kpis" style="max-width:980px;width:100%;margin-inline:auto">@foreach ($kpis as $k)<div class="rp-kpi {{ $k[2] ?? '' }}"><small>{{ $k[0] }}</small><b class="mono">{{ $k[1] }}</b></div>@endforeach</div>@endif
  @foreach ($tables ?? [] as $t)
    <section class="xf-card"><h2>{{ $t['t'] }} <span class="xf-h" style="margin-inline-start:6px">· {{ count($t['rows']) }}</span></h2>
      <table class="xf-t"><thead><tr>@foreach ($t['cols'] as $c)<th class="{{ ! empty($c['e']) ? 'e' : '' }}">{{ $c['l'] }}</th>@endforeach</tr></thead><tbody>
        @forelse ($t['rows'] as $r)<tr>@foreach ($r as $i => $cell)<td class="{{ ! empty($t['cols'][$i]['e']) ? 'e mono' : '' }}">{!! $cell !!}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($t['cols']) }}" style="text-align:center;color:#667;padding:12px">{{ $t['empty'] ?? 'لا توجد بيانات.' }}</td></tr>@endforelse
      </tbody>@if (! empty($t['foot']))<tfoot><tr>@foreach ($t['foot'] as $i => $cell)<td class="{{ ! empty($t['cols'][$i]['e']) ? 'e mono' : '' }}" style="font-weight:600;border-top:2px solid #dde">{!! $cell !!}</td>@endforeach</tr></tfoot>@endif</table></section>
  @endforeach
  @isset($extra){!! $extra !!}@endisset
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> رجوع</span>{!! $keys ?? '' !!}@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  document.addEventListener('keydown', function (e) { var b = document.getElementById('bBack'); if (e.key === 'Escape' && b && !document.querySelector('.vd:not([hidden])')) location.href = b.href; });
});
</script>
@endpush
