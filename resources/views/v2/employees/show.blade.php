{{-- V2 · ملف الموظف (صفحة جديدة) — من docs/design-proposals/employees/show (A-1-employee).
     هوية + 4 مؤشرات + تبويبات (كشف الحساب · السلف · العمولات · البيانات والراتب · الصلاحيات · سجل النشاط).
     بيانات App\Support\V2EmployeeData::profile — قراءة فقط من الجداول الحالية (القيود المرحَّلة/سندات الصرف/العمولات/النشاط). --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2EmployeeData as D;
    $P = D::profile($employee, request());
    $e = $P['e'];
    $isAdmin = (bool) current_employee()?->is_admin;
    $isSelf = $e->id === current_employee()?->id;
    $canEdit = current_employee_can_route('employees.edit');
    $canToggle = current_employee_can_route('employees.toggle-active') && ! $isSelf;
    $canStmt = current_employee_can_route('employee-statement');
    $canAdv = current_employee_can_route('employees.advances');
    $canLog = current_employee_can_route('settings.activity-log');
    $perm = $P['perm'];
    $bal = $P['balance'];
    $balLbl = fn ($b) => abs($b) < 0.005 ? '' : ($b > 0 ? 'عليه' : 'له');
    $permChip = $perm['mode'] === 'admin' ? ['مدير النظام', 'done'] : ($perm['mode'] === 'restricted' ? ['مقيّد · '.$perm['pages'].' صفحة', 'wait'] : ['بلا صلاحيات', 'neutral']);
    $initial = mb_substr($e->name, 0, 1);
    $sub = trim(($e->employee_code ? $e->employee_code : '').($e->role ? ($e->employee_code ? ' · ' : '').$e->role->name : ''));
    $favTitle = 'ملف '.$e->name;
    $stmtQs = array_filter(['employee_id' => [$e->id], 'from' => $P['from'], 'to' => $P['to']]);
    $tabs = [['statement', 'كشف الحساب', $P['stmt']->count()], ['advances', 'السلف', $P['advances']->count()], ['comm', 'العمولات', $P['commissions']->count()], ['data', 'البيانات والراتب', null], ['access', 'الصلاحيات', null], ['activity', 'سجل النشاط', $P['recent']->count()]];
    $voucherSt = ['draft' => ['مسودة', 'neutral'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'cancelled'], 'cancelled' => ['ملغى', 'cancelled']];
    $actChip = ['created' => ['done', 'إنشاء'], 'updated' => ['wait', 'تعديل'], 'deleted' => ['cancelled', 'حذف'], 'login' => ['done', 'دخول'], 'logout' => ['neutral', 'خروج'], 'excel_import' => ['neutral', 'استيراد']];
    $wsNames = [];
    if ($isAdmin && $e->account_id) {
        $wsNames = app(\App\Services\WorkspaceAccessService::class)->accessibleWorkspaceNames(auth()->user(), [(int) $e->account_id], \App\Support\CurrentWorkspace::id())[$e->account_id] ?? [];
    }
    $hdr = fn ($ico, $t, $extra = '') => '<div class="ui-table__head"><div class="ui-table__title--icon"><span class="ui-hico" aria-hidden="true">'.D::ic($ico, 16).'</span><h2 class="ui-table__title">'.$t.'</h2></div>'.$extra.'</div>';
    $dateF = fn ($id, $name, $l, $v) => '<div class="ui-field ui-field--date"><label for="'.$id.'" class="ui-field__label">'.$l.'</label><input type="text" id="'.$id.'" name="'.$name.'" data-date class="ui-input ui-input--soft mono" value="'.e(str_replace('-', '/', (string) $v)).'" autocomplete="off"></div>';
    $kv = fn (array $a) => '<dl class="kv">'.collect($a)->map(fn ($x) => '<div><dt>'.$x[0].'</dt><dd'.(! empty($x[2]) ? ' class="mono"' : '').'>'.$x[1].'</dd></div>')->implode('').'</dl>';
@endphp

@push('head')
@include('v2.employees._css')
@endpush

@section('title', 'ملف '.$e->name)

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'emp',
    'back' => route('employees.index'),
    'titleHtml' => '<span id="hN">'.e($e->name).'</span> <span class="ui-chip ui-chip--'.($e->is_active ? 'done' : 'neutral').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($e->is_active ? 'نشط' : 'موقوف').'</span>',
    'subText' => $sub,
])
@endsection

@section('gk_main')
<div class="cmp-sub emp-prof lst-sec lst-sec--employees cmp-d" id="page">
  <section class="emp-id" aria-label="{{ $e->name }}"><div class="emp-id__who"><span class="emp-id__av" aria-hidden="true">{{ $initial }}</span>
    <div class="emp-id__t"><h2>{{ $e->name }}</h2><p>@if ($e->employee_code)<span class="mono">{{ $e->employee_code }}</span> · @endif{{ $e->role?->name ?? 'بدون دور' }} · <span class="mono" dir="ltr">{{ $e->displayEmail() ?: 'بلا بريد' }}</span></p><span class="ui-chip ui-chip--{{ $e->is_active ? 'done' : 'neutral' }}"><span class="ui-chip__dot" aria-hidden="true"></span>{{ $e->is_active ? 'نشط' : 'موقوف' }}</span> <span class="ui-chip ui-chip--{{ $permChip[1] }}" id="permChip">{{ $permChip[0] }}</span></div>
    <div class="emp-id__acts">
      @if ($canAdv)<a href="{{ route('employees.advances', ['employee_id' => $e->id]) }}" class="ui-btn ui-btn--primary" id="bAdv">{!! D::ic('wallet', 16) !!}سلفة جديدة</a>@endif
      @if ($isAdmin)<a href="{{ route('employees.access.edit', $e) }}" class="ui-btn ui-btn--soft" id="bKey" title="الصلاحيات (Alt+K)">{!! D::ic('key', 16) !!}الصلاحيات</a>@endif
      @if ($canStmt && current_employee_can_route('employee-statement.print'))<a href="{{ route('employee-statement.print', $stmtQs) }}" target="_blank" class="ui-btn ui-btn--soft">{!! D::ic('print', 16) !!}طباعة الكشف</a>@endif
      @if ($canToggle)<button type="button" class="ui-btn ui-btn--plain" id="bStop">{!! D::ic('ban', 14) !!}{{ $e->is_active ? 'إيقاف' : 'تفعيل' }}</button>@endif
      @if ($canEdit)<a href="{{ route('employees.edit', $e) }}" class="ui-btn ui-btn--plain" id="bEdit" title="تعديل (Ctrl+Enter)">{!! D::ic('edit', 14) !!}تعديل</a>@endif
    </div></div>
   <div class="emp-kp" aria-label="ملخص">
    <div><span class="emp-kp__l">رصيد سلف الموظف</span><b class="emp-kp__v">{{ D::fmt(abs($bal)) }}@if ($balLbl($bal))<span class="erp-bal-lbl"> {{ $balLbl($bal) }}</span>@endif</b><span class="emp-kp__s">ر.س · من القيود المرحَّلة (مدين − دائن)</span></div>
    <div><span class="emp-kp__l">إجمالي الراتب الشهري</span><b class="emp-kp__v">{{ D::fmt($P['total']) }}</b><span class="emp-kp__s">ر.س · أساسي وبدلات</span></div>
    <div><span class="emp-kp__l">صافي العمولات</span><b class="emp-kp__v">{{ D::fmt($P['commissionTotal']) }}</b><span class="emp-kp__s">ر.س · {{ $P['commissions']->count() }} عمولة مسجّلة</span></div>
    <div><span class="emp-kp__l">آخر دخول</span><b class="emp-kp__v mono" style="font-size:16px" dir="ltr">{{ $P['lastLogin'] ? $P['lastLogin']->created_at->format('Y/m/d H:i') : '—' }}</b><span class="emp-kp__s">{{ $P['logCount'] }} عملية في السجل</span></div>
   </div></section>
  <section class="emp-pane" id="statement" aria-label="ملف الموظف"><div class="emp-tabs" role="tablist" id="tabs" aria-label="أقسام ملف الموظف">
    @foreach ($tabs as [$tk, $tl, $tn])<button type="button" role="tab" data-t="{{ $tk }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $tl }}@if ($tn !== null)<span class="p4-tabcount">{{ $tn }}</span>@endif</button>@endforeach
   </div>
   <div class="emp-pane__b" id="pane">

    {{-- كشف الحساب --}}
    <div data-pane="statement">
     {!! $hdr('doc', 'كشف حساب الموظف') !!}
     <form class="erp-toolbar erp-noprint" id="stf" method="GET" action="{{ route('employees.show', $e) }}" role="search" aria-label="فترة الكشف">{!! $dateF('s-from', 'from', 'من تاريخ', $P['from']) !!}{!! $dateF('s-to', 'to', 'إلى تاريخ', $P['to']) !!}<div class="erp-toolbar__sp"><a href="{{ route('employees.show', $e) }}#statement" class="ui-btn ui-btn--plain">{!! D::ic('copy', 14) !!}إعادة ضبط</a>@if ($canStmt && current_employee_can_route('employee-statement.print'))<a href="{{ route('employee-statement.print', $stmtQs) }}" target="_blank" class="ui-btn ui-btn--plain">{!! D::ic('print', 14) !!}طباعة الكشف</a>@endif</div></form>
     <div class="tt-bar tt-bar--one"><button class="tt-btn tt-fold" type="button">⚙ خيارات الجدول</button><span class="tt-seg" role="group" aria-label="كثافة العرض"><button type="button" data-v="roomy" aria-pressed="true">مريح</button><button type="button" data-v="compact" aria-pressed="false">مضغوط</button></span>@if ($canStmt && current_employee_can_route('employee-statement.export'))<a class="tt-btn" href="{{ route('employee-statement.export', $stmtQs) }}">تصدير Excel</a>@endif</div>
     <div class="ui-table-wrap tt-on" id="stw"><table class="ui-table p5-stmt p5-lines" style="min-width:940px"><thead><tr><th>التاريخ</th><th>المستند</th><th>النوع</th><th>البيان</th><th class="is-end">مدين (ر.س)</th><th class="is-end">دائن (ر.س)</th><th class="is-end">الصافي</th></tr></thead><tbody>
      @if ($P['from'])<tr class="is-open"><td class="is-item mono">{{ D::date($P['from']) }}</td><td><span class="mono">—</span></td><td>—</td><td class="p5-wrap is-wide">رصيد مُرحَّل من فترة سابقة</td><td class="is-end mono">—</td><td class="is-end mono">—</td><td class="is-end"><span class="mono">{{ D::fmt(abs($P['opening'])) }}</span><span class="erp-bal-lbl">{{ $balLbl($P['opening']) }}</span></td></tr>@endif
      @forelse ($P['stmt'] as $r)
       <tr><td class="is-item mono">{{ D::date($r['date']) }}</td><td><span class="mono">{{ $r['ref_no'] ?: '—' }}</span></td><td>@if ($r['type'])<span class="ui-chip ui-chip--{{ str_contains($r['type'], 'صرف') ? 'done' : 'neutral' }}">{{ $r['type'] }}</span>@else—@endif</td><td class="p5-wrap is-wide">{{ $r['note'] ?: '—' }}</td><td class="is-end mono">{{ $r['debit'] ? D::fmt($r['debit']) : '—' }}</td><td class="is-end mono">{{ $r['credit'] ? D::fmt($r['credit']) : '—' }}</td><td class="is-end"><span class="mono">{{ D::fmt(abs($r['running'])) }}</span><span class="erp-bal-lbl">{{ $balLbl($r['running']) }}</span></td></tr>
      @empty
       <tr><td colspan="7" class="lst-dim" style="text-align:center;padding:18px">لا توجد حركات{{ $P['from'] || $P['to'] ? ' في هذه الفترة' : ' مرحَّلة لهذا الموظف' }}.</td></tr>
      @endforelse
     </tbody><tfoot><tr><td colspan="4">إجمالي الفترة · الرصيد الختامي</td><td class="is-end mono">{{ D::fmt($P['debit']) }}</td><td class="is-end mono">{{ D::fmt($P['credit']) }}</td><td class="is-end"><span class="mono">{{ D::fmt(abs($P['opening'] + $P['debit'] - $P['credit'])) }}</span><span class="erp-bal-lbl">{{ $balLbl($P['opening'] + $P['debit'] - $P['credit']) }}</span></td></tr></tfoot></table></div>
     <p class="p3-note" style="margin:8px 4px">{!! D::ic('info') !!} من القيود المرحَّلة فقط: السلفة المصروفة مدين، وما يُسدَّد أو يُخصم من الراتب دائن. الصافي: «عليه» = سلفة قائمة على الموظف، «له» = مستحق للموظف.</p>
    </div>

    {{-- السلف --}}
    <div data-pane="advances" hidden>
     {!! $hdr('wallet', 'سلف الموظف') !!}
     <div class="ui-table-wrap tt-on"><table class="ui-table p5-stmt p5-lines"><thead><tr><th>التاريخ</th><th>السند</th><th>الصندوق</th><th class="is-end">المبلغ</th><th>الحالة</th><th>البيان</th></tr></thead><tbody>
      @forelse ($P['advances'] as $v)
       @php $st = $voucherSt[$v->status] ?? [$v->status, 'neutral']; @endphp
       <tr><td class="mono">{{ D::date($v->voucher_date) }}</td><td class="mono">{{ $v->voucher_no ?: '—' }}</td><td>{{ $v->cashAccount?->name ?? '—' }}</td><td class="is-end mono">{{ D::fmt($v->amount) }}</td><td><span class="ui-chip ui-chip--{{ $st[1] }}"><span class="ui-chip__dot"></span>{{ $st[0] }}</span></td><td>{{ $v->notes ?: '—' }}</td></tr>
      @empty
       <tr><td colspan="6" class="lst-dim" style="text-align:center;padding:18px">لا توجد سلف مصروفة لهذا الموظف.</td></tr>
      @endforelse
     </tbody></table></div>
     <p class="p3-note" style="margin:8px 4px">{!! D::ic('info') !!} «سلفة جديدة» تفتح صفحة سلف الموظفين مع هذا الموظف محدَّدًا لإضافة سلفة سريعة. السداد والخصم من الراتب يظهران في كشف الحساب.</p>
    </div>

    {{-- العمولات --}}
    <div data-pane="comm" hidden>
     {!! $hdr('check', 'عمولات المبيعات') !!}
     <div class="ui-table-wrap tt-on"><table class="ui-table p5-stmt p5-lines"><thead><tr><th>الفاتورة</th><th>التاريخ</th><th class="is-end">إجمالي الفاتورة</th><th>الطريقة</th><th class="is-end">العمولة</th><th class="is-end">المرتجع</th></tr></thead><tbody>
      @forelse ($P['commissions'] as $c)
       <tr><td class="mono">@if ($c->salesInvoice && current_employee_can_route('sales-invoices.show'))<a class="erp-link mono" href="{{ route('sales-invoices.show', $c->salesInvoice) }}">{{ $c->salesInvoice->invoice_no }}</a>@else{{ $c->salesInvoice?->invoice_no ?? '—' }}@endif</td><td class="mono">{{ D::date($c->salesInvoice?->posted_at ?? $c->created_at) }}</td><td class="is-end mono">{{ D::fmt($c->salesInvoice?->total ?? 0) }}</td><td>{{ $P['methods'][$c->method] ?? $c->method }}</td><td class="is-end mono">{{ D::fmt($c->amount) }}</td><td class="is-end mono">{{ (float) $c->reversed_amount ? D::fmt($c->reversed_amount) : '—' }}</td></tr>
      @empty
       <tr><td colspan="6" class="lst-dim" style="text-align:center;padding:18px">لا توجد عمولات مسجّلة بعد.</td></tr>
      @endforelse
     </tbody></table></div>
    </div>

    {{-- البيانات والراتب --}}
    <div data-pane="data" hidden>
     {!! $hdr('user', 'البيانات والراتب') !!}
     <h3 class="sub">الحساب</h3>
     {!! $kv([['رمز الموظف', e($e->employee_code ?: '—'), 1], ['البريد الإلكتروني', e($e->displayEmail() ?: '—'), 1], ['الدور', e($e->role?->name ?? 'بدون دور')], ['الحالة', $e->is_active ? 'نشط' : 'موقوف'], ['مساحات العمل', $wsNames ? e(implode('، ', $wsNames)) : '—'], ['آخر دخول', $P['lastLogin'] ? $P['lastLogin']->created_at->format('Y/m/d H:i') : '—', 1]]) !!}
     <h3 class="sub">الراتب والبدلات</h3>
     {!! $kv([['الراتب الأساسي', D::fmt($e->base_salary), 1], ['بدل السكن', D::fmt($e->housing_allowance), 1], ['بدل النقل', D::fmt($e->transport_allowance), 1], ['بدل الوجبات', D::fmt($e->meal_allowance), 1], ['بدل الهاتف', D::fmt($e->phone_allowance), 1], ['إجمالي الراتب الشهري', D::fmt($P['total']), 1],
        ['التأمينات (GOSI)', $e->gosi_enabled ? 'مفعّلة · موظف '.D::fmt($e->gosi_employee_percent).'% · شركة '.D::fmt($e->gosi_company_percent).'%' : 'غير مفعّلة'],
        ['التأمين الطبي', $e->medical_insurance_enabled ? 'محمَّل على الموظف · '.D::fmt($e->medical_insurance_monthly_cost).' ر.س شهريًا' : 'غير محمَّل على الموظف'],
        ['العمولة', $e->commissionSetting?->enabled ? e($P['methods'][$e->commissionSetting->method] ?? 'مفعّلة') : 'غير مفعّلة']]) !!}
    </div>

    {{-- الصلاحيات --}}
    <div data-pane="access" hidden>
     {!! $hdr('shield', 'الصلاحيات والنطاق', '<span class="ui-chip ui-chip--'.$permChip[1].'" style="margin-inline-start:8px">'.$permChip[0].($perm['mode'] === 'restricted' ? ' من '.$P['pagesTotal'] : '').'</span><span style="flex:1"></span>'.($isAdmin ? '<a href="'.route('employees.access.edit', $e).'" class="ui-btn ui-btn--soft">'.D::ic('key', 14).'تعديل الصلاحيات</a>' : '')) !!}
     <div class="em-g3">@foreach ($P['perTab'] as $g)<div class="em-gc"><b>{{ $g['label'] }}</b><span class="n mono">{{ $perm['mode'] === 'admin' ? $g['total'] : $g['allowed'] }} <span style="font-size:12px;font-weight:400;color:#566070">من {{ $g['total'] }}</span></span><span>{{ ($perm['mode'] === 'admin' ? $g['total'] : $g['allowed']) ? 'صفحات مسموحة' : 'لا صفحات مسموحة' }}</span></div>@endforeach</div>
     <h3 class="sub">النطاق</h3>
     {!! $kv([['المستودعات المسموحة', $e->is_admin ? 'كل المستودعات (مدير النظام)' : ($e->allowedWarehouses->isNotEmpty() ? e($e->allowedWarehouses->pluck('name')->implode(' · ')) : 'لا مستودعات')], ['الصناديق النقدية المسموحة', $e->is_admin ? 'كل الصناديق (مدير النظام)' : ($e->allowedCashAccounts->isNotEmpty() ? e($e->allowedCashAccounts->pluck('name')->implode(' · ')) : 'لا صناديق')], ['الدور', e($e->role?->name ?? 'بدون دور')], ['مدير النظام', $e->is_admin ? 'نعم' : 'لا']]) !!}
    </div>

    {{-- سجل النشاط --}}
    <div data-pane="activity" hidden>
     {!! $hdr('history', 'آخر نشاط الموظف', '<span style="flex:1"></span>'.($canLog ? '<a href="'.route('settings.activity-log', ['employee_id' => $e->id]).'" class="ui-btn ui-btn--soft">فتح سجل النشاط كاملًا</a>' : '')) !!}
     <div class="ui-table-wrap tt-on"><table class="ui-table p5-stmt p5-lines"><thead><tr><th>الوقت</th><th>النوع</th><th>العملية</th><th>التفصيل</th></tr></thead><tbody>
      @forelse ($P['recent'] as $l)
       @php $c = $actChip[$l->action] ?? ['neutral', $l->actionLabel()]; @endphp
       <tr><td class="mono">{{ $l->created_at->isToday() ? $l->created_at->format('H:i') : $l->created_at->format('Y/m/d H:i') }}</td><td><span class="ui-chip ui-chip--{{ $c[0] }}"><span class="ui-chip__dot"></span>{{ $c[1] }}</span></td><td>{{ $l->description }}</td><td>{{ D::summarize($l->properties) ?: '—' }}</td></tr>
      @empty
       <tr><td colspan="4" class="lst-dim" style="text-align:center;padding:18px">لا يوجد نشاط مسجّل لهذا الموظف.</td></tr>
      @endforelse
     </tbody></table></div>
    </div>
   </div></section>
</div>
@if ($canToggle)<form id="stopForm" method="POST" action="{{ route('employees.toggle-active', $e) }}">@csrf @method('PATCH')</form>@endif
@endsection

@section('gk_keys')
  @if ($canEdit)<span><kbd dir="ltr">Ctrl+Enter</kbd> تعديل</span>@endif
  @if ($canStmt)<span><kbd dir="ltr">F9</kbd> كشف الحساب</span>@endif
  @if ($isAdmin)<span><kbd dir="ltr">Alt+K</kbd> الصلاحيات</span>@endif
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
@include('v2.employees._common-js')
  var KEYS = ['statement', 'advances', 'comm', 'data', 'access', 'activity'];
  var cur = (location.hash || '').replace('#', ''); if (KEYS.indexOf(cur) < 0) cur = 'statement';
  function show(t, push) {
    cur = t;
    $$('#tabs [role=tab]').forEach(function (b) { b.setAttribute('aria-selected', String(b.dataset.t === t)); });
    $$('#pane [data-pane]').forEach(function (p) { p.hidden = p.dataset.pane !== t; });
    if (push !== false) { try { history.replaceState(null, '', '#' + t); } catch (e) {} }
  }
  $$('#tabs [role=tab]').forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.t); }); });
  show(cur, false);
  window.addEventListener('hashchange', function () { var t = (location.hash || '').replace('#', ''); if (KEYS.indexOf(t) > -1 && t !== cur) show(t, false); });

  /* كثافة جدول الكشف */
  var seg = $('#pane .tt-seg');
  if (seg) seg.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; $('#stw').classList.toggle('tt-compact', b.dataset.v === 'compact'); $$('button', seg).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); });
  /* فترة الكشف: التطبيق عند اختيار تاريخ */
  ['#s-from', '#s-to'].forEach(function (s) { var i = $(s); if (i) i.addEventListener('change', function () { var f = $('#stf'); f.action = f.action.split('#')[0] + '#statement'; f.submit(); }); });

  var stop = $('#bStop');
  if (stop) stop.addEventListener('click', async function () {
    var ok = await GkUi.confirm(@json($e->is_active ? 'سيُوقَف الموظف فلا يستطيع الدخول، ويبقى كشفه وسجله. يمكنك تفعيله لاحقًا. متابعة؟' : 'سيُفعَّل الموظف ويستطيع الدخول. متابعة؟'), { ok: @json($e->is_active ? 'إيقاف' : 'تفعيل'), tone: 'warn' });
    if (ok) $('#stopForm').submit();
  });
  GkNav.init({ root: '#page', modal: dlgOpen, stops: '.emp-id__acts a, .emp-id__acts button' });
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen() || typing(e.target)) return;
    if (e.code === 'F9' && !e.ctrlKey) { e.preventDefault(); show('statement'); return; }
    if (e.altKey && !e.ctrlKey && e.code === 'KeyK') { var k = $('#bKey'); if (k) { e.preventDefault(); location.href = k.href; } return; }
    if (e.ctrlKey && e.key === 'Enter' && !(e.target.matches && e.target.matches('a,button'))) { var ed = $('#bEdit'); if (ed) { e.preventDefault(); location.href = ed.href; } }
    if (e.key === 'Escape') { e.preventDefault(); location.href = @json(route('employees.index')); }
  });
});
</script>
@endpush
