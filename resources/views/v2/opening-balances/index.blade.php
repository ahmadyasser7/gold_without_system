@extends('v2.layouts.gk')
{{-- V2 · مستندات الرصيد الافتتاحي. المتغيرات: $entries $search $type $status $sort $perPage $summary $customerOptions $supplierOptions $employeeOptions --}}
@php
    $canNew = current_employee_can_route('opening-balances.store');
    $canImport = current_employee_can_route('opening-balances.import.upload');
    $canPost = current_employee_can_route('opening-balances.post');
    $canCancel = current_employee_can_route('opening-balances.cancel');
    $typeL = ['customers' => 'عملاء', 'suppliers' => 'موردون', 'employees' => 'موظفون'];
    $stL = ['draft' => ['مسودة', 'wait'], 'posted' => ['مُرحّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $opts = [
        'customers' => $customerOptions->map(fn ($c) => ['id' => $c->id, 'n' => trim(($c->number ? $c->number.' · ' : '').$c->name)])->values(),
        'suppliers' => $supplierOptions->map(fn ($c) => ['id' => $c->id, 'n' => trim(($c->number ? $c->number.' · ' : '').$c->name)])->values(),
        'employees' => $employeeOptions->map(fn ($c) => ['id' => $c->id, 'n' => $c->name])->values(),
    ];
@endphp
@include('v2.accounting.reports._lcss')
@push('head')<style>.gk-root .ob-l{display:grid;grid-template-columns:1fr 110px 120px 28px;gap:6px;align-items:center;margin-bottom:6px;position:relative}.gk-root .ob-l input,.gk-root .ob-l select{height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;width:100%;box-sizing:border-box}.ob-pop{position:absolute;inset-inline:0;top:30px;z-index:90;background:#fff;border:1px solid #c9d2e0;border-radius:3px;max-height:180px;overflow:auto;box-shadow:0 6px 18px rgba(0,0,0,.15);font-size:12.5px}.ob-pop div{padding:4px 8px;cursor:pointer}.ob-pop div:hover,.ob-pop div.on{background:#e7f3f2}.gk-root .vd>form.wide{width:min(94%,640px)}.gk-root .lst-flt{display:flex;gap:8px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--c-line);font-size:12.5px;flex-wrap:wrap}.gk-root .lst-flt input,.gk-root .lst-flt select{height:26px;border:1px solid #c9d2e0;border-radius:3px;font:inherit;padding:0 6px}</style>@endpush
@section('title', 'الرصيد الافتتاحي')
@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="المحاسبة"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M4 20h16M6 20V10l6-5 6 5v10M10 20v-5h4v5"></path></svg><span>المحاسبة</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">الرصيد الافتتاحي</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page">
      <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">الرصيد الافتتاحي</span> <span class="lst-count"><b class="mono">{{ $summary['count'] }}</b>مستند</span><span class="lst-note">{{ $summary['draft'] }} مسودة · {{ $summary['posted'] }} مرحّل · {{ $summary['canceled'] }} ملغى</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts">
        @if ($canPost)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bPost">ترحيل <kbd class="dv-k" dir="ltr">F9</kbd></button>@endif
        @if ($canCancel)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b lst-dis" id="bCancel">إلغاء <kbd class="dv-k" dir="ltr">Del</kbd></button>@endif
        @if ($canImport)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bImp">استيراد Excel</button>@endif
        @if ($canNew)<span class="dv-sep" aria-hidden="true"></span><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew"><i data-ic="plus" data-s="18" data-w="2"></i>مستند افتتاحي <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection
@section('gk_main')
<div class="cmp-sub lst-page" id="page">
  <div class="lst-body"><section class="lst-card" aria-label="المستندات">
    <form method="GET" class="lst-flt"><input type="search" name="search" value="{{ $search }}" placeholder="رقم المستند…">
      <select name="type"><option value="all">كل الأطراف</option>@foreach ($typeL as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ $l }}</option>@endforeach</select>
      <select name="status"><option value="all">كل الحالات</option>@foreach ($stL as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l[0] }}</option>@endforeach</select>
      <select name="sort"><option value="newest" @selected($sort === 'newest')>الأحدث أولًا</option><option value="oldest" @selected($sort === 'oldest')>الأقدم أولًا</option></select>
      <button class="ui-btn ui-btn--soft fsa-act lst-b" type="submit">تطبيق</button>
      @if ($search !== '' || $type !== 'all' || $status !== 'all' || $sort !== 'newest')<a class="ui-btn ui-btn--plain fsa-act lst-b" href="{{ route('opening-balances.index') }}">إعادة تعيين</a>@endif
    </form>
    <div class="lst-scroll tt-on" id="scroll" tabindex="0" data-nav-stop>
      @if ($entries->count())
      <table class="ui-table lst-grid" id="grid"><thead><tr><th>رقم المستند</th><th>النوع</th><th>تاريخ الإنشاء</th><th>عدد الأسطر</th><th class="is-end">إجمالي المبالغ (ر.س)</th><th class="lst-grow">الحالة</th></tr></thead><tbody id="tb">
        @foreach ($entries as $e)
        <tr class="lst-row" data-status="{{ $e->status }}" data-post="{{ route('opening-balances.post', $e) }}" data-cancel="{{ route('opening-balances.cancel', $e) }}">
          <td class="mono">{{ $e->entry_no }}</td><td>{{ $typeL[$e->entry_type] ?? $e->entry_type }}</td><td class="mono">{{ $e->created_at->format('Y/m/d H:i') }}</td><td class="mono">{{ $e->lines_count }}</td><td class="is-end mono">{{ number_format((float) ($e->lines_sum_debit ?? 0) + (float) ($e->lines_sum_credit ?? 0), 2) }}</td>
          <td class="lst-grow"><span class="ui-chip ui-chip--{{ $stL[$e->status][1] }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $stL[$e->status][0] }}</span></td></tr>
        @endforeach</tbody></table>
      @else<div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon"><i data-ic="list" data-s="28" data-w="1.6"></i></span><p><b style="color:var(--c-ink)">لا توجد مستندات افتتاحية</b><br>أنشئ مستندًا جديدًا أو استورده من Excel.</p></div></div>@endif
    </div>
    <div class="lst-foot"><span class="lst-foot__info">{{ $entries->total() }} مستند</span><span class="lst-foot__sp"></span>@if ($entries->hasPages())<span>{{ $entries->links() }}</span>@endif</div>
  </section></div>
</div>

@if ($canNew)
<div class="vd" id="dlgNew" hidden>
  <form method="POST" action="{{ route('opening-balances.store') }}" class="wide" id="fNew">@csrf
    <h3>مستند رصيد افتتاحي جديد</h3>
    <div class="b" style="display:block">
      <div style="display:flex;gap:16px;margin-bottom:10px;font-size:13px">@foreach ($typeL as $k => $l)<label class="ck" style="display:flex;gap:5px;align-items:center"><input type="radio" name="entry_type" value="{{ $k }}" @checked(old('entry_type', 'customers') === $k)> {{ $l }}</label>@endforeach</div>
      <div id="lines"></div>
      <button type="button" class="ui-btn ui-btn--soft" id="addL" style="height:28px">+ إضافة سطر</button>
      <div style="margin:8px 0;font-size:13px">الإجمالي: <b class="mono" id="tot">0.00</b> ر.س</div>
      <label>ملاحظات</label><textarea name="notes" maxlength="1000" style="width:100%;box-sizing:border-box;height:54px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px">{{ old('notes') }}</textarea>
    </div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">حفظ كمسودة <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button><button class="ui-btn ui-btn--plain" type="button" data-x>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
@if ($canImport)
<div class="vd" id="dlgImp" hidden>
  <form method="POST" action="{{ route('opening-balances.import.upload') }}" enctype="multipart/form-data">@csrf
    <h3>استيراد رصيد افتتاحي من Excel</h3>
    <div class="b" style="display:block"><div style="display:flex;gap:16px;margin-bottom:8px;font-size:13px">@foreach ($typeL as $k => $l)<label style="display:flex;gap:5px;align-items:center"><input type="radio" name="entry_type" value="{{ $k }}" class="itype" @checked($k === 'customers')> {{ $l }}</label>@endforeach</div>
      <p style="margin:0 0 8px;font-size:12.5px"><a id="tpl" href="{{ route('opening-balances.import.template', 'customers') }}">تحميل قالب فارغ بالأعمدة الصحيحة</a></p>
      <input type="file" name="excel_file" accept=".xlsx,.xls" required style="font-size:12.5px">
      <p class="dim" style="margin:8px 0 0;font-size:12px">«رقم/اسم الطرف» لازم يطابق عميلًا أو موردًا موجودًا بالضبط. تراجع الصفوف قبل التأكيد.</p></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">رفع ومعاينة</button><button class="ui-btn ui-btn--plain" type="button" data-x>إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endif
<form id="fAct" method="POST" hidden>@csrf @method('PATCH')</form>
@endsection
@section('gk_keys')<span><kbd dir="ltr">↑↓</kbd> تنقّل</span>@if ($canNew)<span><kbd dir="ltr">Ins</kbd> مستند جديد</span>@endif @if ($canPost)<span><kbd dir="ltr">F9</kbd> ترحيل</span>@endif @if ($canCancel)<span><kbd dir="ltr">Del</kbd> إلغاء</span>@endif @endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, OPTS = @json($opts), rows = [].slice.call(document.querySelectorAll('#tb tr')), cur = null;
  @if (session('status')) GkUi.toast(@json(session('status')), 3400); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3600); @elseif ($errors->any()) GkUi.toast(@json($errors->first()), 4200); @endif
  function sel(r) { rows.forEach(function (x) { x.classList.remove('is-sel'); }); cur = r; var d = r && r.dataset.status === 'draft'; if (r) { r.classList.add('is-sel'); r.scrollIntoView({ block: 'nearest' }); }
    ['#bPost', '#bCancel'].forEach(function (s) { var b = $(s); if (b) b.classList.toggle('lst-dis', !d); }); }
  rows.forEach(function (r) { r.addEventListener('click', function () { sel(r); }); }); if (rows[0]) sel(rows[0]);
  function act(kind) { if (!cur || cur.dataset.status !== 'draft') return; if (!confirm(kind === 'post' ? 'هل تريد ترحيل هذا المستند؟ لا يمكن تعديله بعد الترحيل.' : 'هل تريد إلغاء هذا المستند؟')) return; var f = $('#fAct'); f.action = cur.dataset[kind]; f.submit(); }
  if ($('#bPost')) $('#bPost').addEventListener('click', function () { act('post'); }); if ($('#bCancel')) $('#bCancel').addEventListener('click', function () { act('cancel'); });
  var dN = $('#dlgNew'), dI = $('#dlgImp');
  document.querySelectorAll('[data-x]').forEach(function (b) { b.addEventListener('click', function () { b.closest('.vd').hidden = true; }); });
  if (dI) { $('#bImp').addEventListener('click', function () { dI.hidden = false; }); document.querySelectorAll('.itype').forEach(function (r) { r.addEventListener('change', function () { $('#tpl').href = @json(url('/opening-balances/import/template')) + '/' + r.value; }); }); }
  if (dN) {
    var L = $('#lines'), n = 0;
    function type() { return dN.querySelector('input[name=entry_type]:checked').value; }
    function total() { var t = 0; L.querySelectorAll('.am').forEach(function (a) { t += parseFloat(a.value) || 0; }); $('#tot').textContent = t.toFixed(2); }
    function addLine() {
      var i = n++, d = document.createElement('div'); d.className = 'ob-l';
      d.innerHTML = '<div style="position:relative"><input type="text" class="nm" placeholder="ابحث بالاسم أو الرقم…" autocomplete="off"><input type="hidden" class="pid" name="lines[' + i + '][party_id]"></div><select name="lines[' + i + '][direction]"><option value="debit">مدين</option><option value="credit">دائن</option></select><input type="text" inputmode="decimal" class="am" name="lines[' + i + '][amount]" placeholder="0.00"><button type="button" class="ui-btn ui-btn--plain" title="حذف" style="height:28px;padding:0 8px">×</button>';
      L.appendChild(d); var nm = d.querySelector('.nm'), pid = d.querySelector('.pid'), pop = null, am = d.querySelector('.am');
      function close() { if (pop) { pop.remove(); pop = null; } }
      function show() { close(); var q = nm.value.trim().toLowerCase(), list = OPTS[type()].filter(function (o) { return !q || o.n.toLowerCase().indexOf(q) > -1; }).slice(0, 40); pop = document.createElement('div'); pop.className = 'ob-pop';
        list.forEach(function (o) { var x = document.createElement('div'); x.textContent = o.n; x.addEventListener('mousedown', function (e) { e.preventDefault(); nm.value = o.n; pid.value = o.id; close(); am.focus(); }); pop.appendChild(x); }); if (!list.length) { pop.innerHTML = '<div>لا نتائج</div>'; } nm.parentNode.appendChild(pop); }
      nm.addEventListener('input', function () { pid.value = ''; show(); }); nm.addEventListener('focus', show); nm.addEventListener('blur', function () { setTimeout(close, 120); });
      am.addEventListener('input', function () { am.value = am.value.replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).replace(/[٫,]/g, '.'); total(); });
      d.querySelector('button').addEventListener('click', function () { if (L.children.length > 1) { d.remove(); total(); } });
      return nm;
    }
    function reset() { L.innerHTML = ''; n = 0; addLine(); total(); }
    dN.querySelectorAll('input[name=entry_type]').forEach(function (r) { r.addEventListener('change', reset); });
    $('#addL').addEventListener('click', function () { addLine().focus(); });
    $('#fNew').addEventListener('submit', function (e) { var bad = [].some.call(L.querySelectorAll('.pid'), function (p) { return !p.value; }); if (bad) { e.preventDefault(); GkUi.toast('اختر الطرف من القائمة لكل سطر', 3200); } });
    function openN() { reset(); dN.hidden = false; L.querySelector('.nm').focus(); } $('#bNew').addEventListener('click', openN);
    @if ($errors->any() && ! $errors->has('excel_file')) openN(); @endif
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (dN && !dN.hidden) dN.hidden = true; if (dI && !dI.hidden) dI.hidden = true; return; }
    if (dN && !dN.hidden) { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); $('#fNew').requestSubmit(); } return; } if (dI && !dI.hidden) return;
    var t = e.target.tagName; if (t === 'INPUT' || t === 'SELECT' || t === 'TEXTAREA') return;
    if (e.key === 'Insert' && dN) { e.preventDefault(); $('#bNew').click(); } else if (e.key === 'F9') { e.preventDefault(); act('post'); } else if (e.key === 'Delete') { act('cancel'); }
    else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var i = rows.indexOf(cur); i = e.key === 'ArrowDown' ? Math.min(rows.length - 1, i + 1) : Math.max(0, i - 1); if (rows[i]) sel(rows[i]); }
  });
});
</script>
@endpush
