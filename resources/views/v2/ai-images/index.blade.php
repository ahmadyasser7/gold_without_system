{{-- V2 · سجل توليد الصور بالذكاء الاصطناعي. المتغيرات: $generations (مقسّمة) $status $summary --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .wh{flex:1 1 0;min-height:0;height:100%;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .wh-card{min-height:240px;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line);flex:1;overflow:auto}
.gk-root .wh-card table{width:100%;border-collapse:collapse}.gk-root .wh-card th,.gk-root .wh-card td{white-space:nowrap}.gk-root .wh-card td.w,.gk-root .wh-card th.w{width:100%;white-space:normal}
.gk-root .wh-card td{height:27px}.gk-root .wh-card tbody tr{cursor:default}.gk-root .wh-card tr.cur td{background:#d9e8ff!important}
.gk-root .wh-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#f1f3f6;color:#475569}.gk-root .wh-chip.in{background:#e7f6ee;color:#1b7a43}.gk-root .wh-chip.out{background:#fdecee;color:#c4293a}
.gk-root .wh-foot{display:flex;gap:18px;align-items:center;padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px 10px;font-size:12.5px}.gk-root .wh-foot .sp{flex:1}
.gk-root .gb-sum{display:flex;gap:0;margin:8px 10px 0;background:#fff;border:1px solid var(--c-line)}.gk-root .gb-sum div{flex:1;padding:8px 14px;border-inline-start:1px solid var(--c-line)}.gk-root .gb-sum div:first-child{border-inline-start:0}.gk-root .gb-sum small{display:block;color:var(--c-muted);font-size:12px}.gk-root .gb-sum b{font-size:16px}
.gk-root a.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root [hidden]{display:none!important}
.gk-root .wh-tabs{display:flex;gap:8px;align-items:center;padding:8px 10px 0;flex-wrap:wrap}
.gk-root .wh-seg{display:inline-flex;flex-wrap:wrap}.gk-root .wh-seg a{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 12px;font-size:12.5px;color:var(--c-muted);text-decoration:none}.gk-root .wh-seg a.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .ai-b{display:inline-block;border-radius:10px;padding:0 8px;font-size:11px;line-height:18px;background:#f1f3f6;color:#475569}.gk-root .ai-b.run{background:#e6f1fb;color:#1a5f9e}.gk-root .ai-b.ok{background:#e7f6ee;color:#1b7a43}.gk-root .ai-b.warn{background:#fff3e0;color:#b54708}.gk-root .ai-b.bad{background:#fdecee;color:#c4293a}
.gk-root .ai-d td{background:#f7f8fa!important;white-space:normal!important;padding:10px 14px!important;height:auto!important}
.gk-root .ai-d img{width:160px;height:160px;object-fit:cover;border:1px solid #d5d9e0;border-radius:4px;float:inline-start;margin-inline-end:14px}
.gk-root .ai-d form{display:inline}
.gk-root .gb-neg{color:#c4293a}.gk-root .gb-pos{color:#1b7a43}
.gk-root .wh-pg{padding:6px 14px;background:#fff;border:1px solid var(--c-line);border-top:0;margin:0 10px;font-size:12.5px}
</style>
@endpush

@php
    $badges = [
        'pending' => ['بانتظار البدء', ''], 'analyzing' => ['محلل الصورة يعمل', 'run'], 'prompting' => ['مهندس البرومبت يعمل', 'run'], 'generating' => ['منفذ الصورة يعمل', 'run'],
        'reviewing' => ['مراقب الجودة يعمل', 'run'], 'completed' => ['مكتمل ومقبول', 'ok'], 'rejected' => ['رفضته المراجعة', 'warn'], 'failed' => ['فشل', 'bad'],
    ];
    $running = ['pending', 'analyzing', 'prompting', 'generating', 'reviewing'];
    $canApply = current_employee_can_route('items.ai-images.apply');
@endphp

@section('title', 'سجل توليد الصور بالذكاء الاصطناعي')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('ai-images.index') }}" class="cmp-bar__page" aria-current="page">توليد الصور بالذكاء الاصطناعي</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">سجل توليد الصور</span> <span class="lst-count"><b class="mono">{{ $generations->total() }}</b>محاولة</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts"><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bToggle">عرض/إخفاء التفاصيل <kbd class="dv-k" dir="ltr">Enter</kbd></button></div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="wh">
  <div class="gb-sum">
    <div><small>إجمالي المحاولات</small><b class="mono">{{ number_format($summary['total']) }}</b></div>
    <div><small>قيد التنفيذ الآن</small><b class="mono" style="color:#1a5f9e">{{ number_format($summary['in_progress']) }}</b></div>
    <div><small>مكتملة</small><b class="mono gb-pos">{{ number_format($summary['completed']) }}</b></div>
    <div><small>فشلت أو رُفضت</small><b class="mono gb-neg">{{ number_format($summary['failed_or_rejected']) }}</b></div>
  </div>
  <div class="wh-tabs"><span class="wh-seg">
    <a href="{{ route('ai-images.index') }}" class="{{ $status === 'all' ? 'on' : '' }}">الكل</a>
    @foreach ($badges as $k => $b)<a href="{{ route('ai-images.index', ['status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $b[0] }}</a>@endforeach
  </span></div>
  <div class="wh-card">
    <table class="ui-table lst-grid">
      <thead><tr><th>القطعة</th><th class="w">الصنف</th><th>الحالة</th><th class="is-end">التكلفة التقديرية</th><th>التاريخ</th></tr></thead>
      <tbody id="tb">
      @forelse ($generations as $g)
        @php $b = $badges[$g->status] ?? [$g->statusLabel(), '']; @endphp
        <tr data-gen="{{ $g->id }}">
          <td><b class="mono">{{ $g->item->item_code ?? '#'.$g->jewelry_item_id }}</b></td>
          <td class="w">{{ $g->item->category->name ?? '—' }}</td>
          <td><span class="ai-b {{ $b[1] }}">{{ $b[0] }}</span></td>
          <td class="is-end mono" dir="ltr">${{ number_format((float) $g->estimated_cost_usd, 4) }}</td>
          <td class="mono" dir="ltr">{{ $g->created_at->format('Y/m/d h:i A') }}</td>
        </tr>
        <tr class="ai-d" id="gd-{{ $g->id }}" hidden>
          <td colspan="5">
            @if ($g->status === 'completed' && $g->generated_image_path)
              <img src="{{ \Illuminate\Support\Facades\Storage::url($g->generated_image_path) }}" alt="الصورة المولّدة">
              <p style="margin:0 0 8px">{{ $g->review_notes }}</p>
              @if ($canApply)
                <form method="POST" action="{{ route('items.ai-images.apply', [$g->jewelry_item_id, $g->id]) }}">@csrf<input type="hidden" name="mode" value="replace"><button class="ui-btn ui-btn--soft ui-btn--sm" type="submit">استبدال الصور الحالية</button></form>
                <form method="POST" action="{{ route('items.ai-images.apply', [$g->jewelry_item_id, $g->id]) }}">@csrf<input type="hidden" name="mode" value="add"><button class="ui-btn ui-btn--primary ui-btn--sm" type="submit">إضافة كصورة جديدة</button></form>
              @endif
              <a class="ui-btn ui-btn--plain ui-btn--sm" href="{{ route('items.show', $g->jewelry_item_id) }}">فتح القطعة</a>
              <div style="clear:both"></div>
            @elseif ($g->status === 'rejected')
              <span class="gb-neg">⚠ {{ $g->review_notes ?: 'رفض مراقب الجودة النتيجة.' }}</span>
            @elseif ($g->status === 'failed')
              <span class="gb-neg">✕ {{ $g->error_message ?: 'فشل التوليد لسبب غير معروف.' }}</span>
            @else
              <span class="lst-dim">لسا قيد التنفيذ — حدّث الصفحة بعد شوي لمتابعة الحالة.</span>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5" style="text-align:center;padding:40px" class="lst-dim">لا توجد محاولات توليد بعد. جرّب توليد صورة جديدة من صفحة القطعة.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if ($generations->hasPages())<div class="wh-pg">{{ $generations->links() }}</div>@endif
  <div class="wh-foot"><span>{{ $generations->count() }} من {{ $generations->total() }} محاولة</span><span class="sp"></span><span class="lst-dim">انقر صفًا لعرض نتيجته</span></div>
</div></div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل</span>
  <span><kbd dir="ltr">Enter</kbd> عرض/إخفاء التفاصيل</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @endif
  var rows = [].slice.call(document.querySelectorAll('#tb tr[data-gen]')), cur = null, bt = document.getElementById('bToggle');
  function sel(r) { rows.forEach(function (x) { x.classList.remove('cur'); }); cur = r; if (!r) return; r.classList.add('cur'); r.scrollIntoView({ block: 'nearest' }); bt.classList.remove('lst-dis'); }
  function tog() { if (!cur) return; var d = document.getElementById('gd-' + cur.dataset.gen); d.hidden = !d.hidden; }
  rows.forEach(function (r) { r.addEventListener('click', function () { sel(r); tog(); }); });
  bt.addEventListener('click', tog);
  document.addEventListener('keydown', function (e) {
    if (GkUi.dialogOpen()) return; var t = e.target; if (t && t.matches && t.matches('input,textarea,select,button,a')) return; var i = rows.indexOf(cur);
    if (e.key === 'ArrowDown') { e.preventDefault(); sel(rows[Math.min(rows.length - 1, i + 1)]); } else if (e.key === 'ArrowUp') { e.preventDefault(); sel(rows[Math.max(0, i - 1)]); } else if (e.key === 'Enter') { tog(); }
  });
});
</script>
@endpush
