{{-- V2 · نموذج الموظف (إنشاء/تعديل) — من docs/design-proposals/employees/form (A-1-employee-form).
     المتغيرات من EmployeeController: create ← $variantDefinitions $roles ؛ edit ← + $employee $commissionEntries $workspaceAccess $accountWorkspaceNames.
     نفس حقول V1 وقواعد التحقق وحفظ store/update (إرسال عادي POST؛ أخطاء الخادم تُعرض داخل الصفحة وشارة ! على القسم).
     الصلاحيات تُدار من صفحتها المنفصلة (employees.access.edit) كما اليوم؛ التخزين الجديد (جوال/مسمى/حدود…) خارج النطاق. --}}
@php
    use App\Support\V2EmployeeData as D;
    $edit = isset($employee) && $employee->exists;
    $emp = $edit ? $employee : null;
    $isAdmin = (bool) current_employee()?->is_admin;
    $isSelf = $edit && $employee->id === current_employee()?->id;
    $codeLocked = $edit && filled($employee->employee_code);
    $cs = $edit ? $employee->commissionSetting : null;
    $variantDefinitions = $variantDefinitions ?? collect();
    $workspaceAccess = $workspaceAccess ?? [];
    $commissionEntries = $commissionEntries ?? collect();
    $perm = $edit ? D::permState($employee->loadMissing(['role.pagePermissions', 'pagePermissions'])) : null;
    $v = fn ($k, $d = '') => old($k, $emp?->{$k} ?? $d);
    $num = fn ($k, $d = 0) => number_format((float) old($k, $emp?->{$k} ?? $d), 2);
    $numOrBlank = fn ($k, $src) => ($x = old($k, $src)) === null || $x === '' ? '' : number_format((float) $x, 2);
    $err = fn ($k) => $errors->first($k);
    $bad = fn ($k) => $errors->has($k) ? ' is-bad" aria-invalid="true' : '';
    // أقسام فيها أخطاء → أول قسم معيب هو الحالي
    $errSecs = collect($errors->keys())->map(fn ($k) => D::sectionOfError($k))->unique()->values();
    $hasWs = $edit && $isAdmin && count($workspaceAccess) > 0;
    $startSec = $errSecs->first() ?? 'data';
    $gosiOn = (bool) old('gosi_enabled', $emp?->gosi_enabled ?? false);
    $medOn = (bool) old('medical_insurance_enabled', $emp?->medical_insurance_enabled ?? false);
    $commOn = (bool) old('commission_enabled', $cs?->enabled ?? false);
    $commMethod = old('commission_method', $cs?->method ?? '');
    $commMethodLbl = \App\Models\EmployeeCommissionSetting::METHODS[$commMethod] ?? '';
    $sections = ['data' => 'البيانات والدخول', 'hr' => 'الراتب والتأمينات', 'comm' => 'العمولة'] + ($hasWs ? ['ws' => 'مساحات العمل'] : []);
    $title = $edit ? 'تعديل موظف · '.$employee->name : 'موظف جديد';
    $favTitle = $title;
    $fld = function ($id, $name, $label, $val, $o = []) use ($errors, $err) {
        $mono = ! empty($o['mono']);
        $has = $errors->has($name);

        return '<div class="ui-field"'.(! empty($o['full']) ? ' style="grid-column:1/-1"' : '').'><label for="'.$id.'" class="ui-field__label">'.$label.'</label><div class="ui-field__control"><input id="'.$id.'" name="'.$name.'" type="'.($o['type'] ?? 'text').'" class="ui-input ease'.($mono ? ' mono' : '').($has ? ' is-bad' : '').'"'
            .(! empty($o['ltr']) ? ' style="direction:ltr"' : '').' value="'.e($val).'"'.(! empty($o['ph']) ? ' placeholder="'.e($o['ph']).'"' : '').(! empty($o['dis']) ? ' disabled' : '').(! empty($o['num']) ? ' data-num inputmode="decimal"' : '').(! empty($o['attr']) ? ' '.$o['attr'] : '').($has ? ' aria-invalid="true"' : '')
            .(! empty($o['auto']) ? ' autocomplete="'.$o['auto'].'"' : '').'>'
            .(! empty($o['eye']) ? '<button type="button" class="cmp-login__eye" data-eye="'.$id.'" aria-label="إظهار كلمة المرور" tabindex="-1">'.D::ic('eye', 20).'</button>' : '')
            .'</div>'.($has ? '<p class="em-err">'.e($err($name)).'</p>' : '').'</div>';
    };
    $sw = fn ($id, $name, $t, $s, $on) => '<label class="usr-spr"><span class="usr-spr__t"><b>'.$t.'</b><small>'.$s.'</small></span><input type="hidden" name="'.$name.'" value="0"><input type="checkbox" role="switch" class="usr-sw" id="'.$id.'" name="'.$name.'" value="1"'.($on ? ' checked' : '').'></label>';
@endphp

@push('head')
@include('v2.employees._css')
@endpush

@section('title', $title)

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'emp',
    'back' => route('employees.index'),
    'titleHtml' => '<span id="ttl">'.e($title).'</span> '.($edit
        ? '<span class="ui-chip ui-chip--'.($employee->is_active ? 'done' : 'neutral').'" id="stChip"><span class="ui-chip__dot" aria-hidden="true"></span>'.($employee->is_active ? 'نشط' : 'موقوف').'</span>'
        : '<span class="ui-chip ui-chip--wait" id="stChip" title="لم يُحفظ بعد"><span class="ui-chip__dot" aria-hidden="true"></span>لم يُحفظ</span>'),
    'subText' => 'حساب دخول الموظف وراتبه وعمولته.',
    'actsHtml' => (($edit && ! $isSelf && current_employee_can_route('employees.toggle-active'))
            ? '<button type="submit" form="stopForm" class="ui-btn ui-btn--plain" id="bStop">'.D::ic('ban', 14).($employee->is_active ? 'إيقاف الموظف' : 'تفعيل الموظف').'</button>' : '')
        .'<a href="'.route('employees.index').'" class="ui-btn ui-btn--plain" id="bBack">'.D::ic('back', 14, 2).'العودة إلى الموظفين</a>',
])
@endsection

@section('gk_main')
<div class="cmp-sub usr-page usr-form lst-sec lst-sec--employees cmp-d" id="page">
 <div id="banner">@if ($errors->any())<div class="usr-ban is-err" role="alert">{!! D::ic('info', 16) !!}<p><b>تعذّر الحفظ: راجع الحقول المظلّلة بالأحمر ({{ $errors->count() }}).</b></p></div>@endif</div>
 <form class="usr-formf" id="eform" method="POST" action="{{ $edit ? route('employees.update', $employee) : route('employees.store') }}" novalidate autocomplete="off">
  @csrf
  @if ($edit)@method('PUT')@endif
  <div class="usr-lay">
   <nav class="usr-rail" aria-label="أقسام الموظف" id="rail">
    @php $n = 0; @endphp
    @foreach ($sections as $k => $l)
      @php $n++; @endphp
      <button type="button" class="usr-it" data-s="{{ $k }}" data-errs="{{ $errSecs->contains($k) ? 1 : 0 }}"><span class="usr-it__n">{{ $n }}</span><span class="usr-it__t">{{ $l }}<small></small></span></button>
    @endforeach
    @if ($edit && $isAdmin)
      <a class="usr-it" href="{{ route('employees.access.edit', $employee) }}"><span class="usr-it__n">{{ $n + 1 }}</span><span class="usr-it__t">الصلاحيات والنطاق<small>{{ $perm['mode'] === 'admin' ? 'مدير النظام' : ($perm['mode'] === 'restricted' ? 'مقيّد · '.$perm['pages'].' صفحة' : 'بلا صلاحيات') }}</small></span></a>
    @else
      <button type="button" class="usr-it" disabled><span class="usr-it__n">{{ $n + 1 }}</span><span class="usr-it__t">الصلاحيات والنطاق<small>{{ $edit ? 'لمدير النظام فقط' : 'تُحدَّد بعد الحفظ' }}</small></span></button>
    @endif
   </nav>
   <div class="usr-main">
    {{-- 1) البيانات والدخول --}}
    <section class="usr-sec" data-s="data" aria-label="بيانات الموظف"><div class="usr-pn"><h2>{!! D::ic('user') !!}بيانات الموظف والدخول</h2>
     <div class="usr-fg" id="fData">
      {!! $fld('f-name', 'name', 'الاسم الكامل *', old('name', $emp?->name ?? '')) !!}
      {!! $fld('f-code', 'employee_code', 'رمز الموظف (3 أرقام — اختياري)', old('employee_code', $emp?->employee_code ?? ''), ['mono' => 1, 'ph' => 'مثال: 101', 'dis' => $codeLocked, 'ltr' => 1, 'attr' => 'maxlength="3" inputmode="numeric" pattern="\d{3}"']) !!}
      {!! $fld('f-email', 'email', 'البريد الإلكتروني', old('email', $emp ? $emp->displayEmail() : ''), ['ltr' => 1, 'full' => 1, 'ph' => 'يكفي الرمز إن لم يكن له بريد', 'type' => 'email']) !!}
      <div class="ui-field"><label for="f-role" class="ui-field__label">الدور</label><div class="ui-field__control"><select id="f-role" name="role_id" class="ui-input"><option value="">بدون دور</option>@foreach ($roles as $r)<option value="{{ $r->id }}"@selected((string) old('role_id', $emp?->role_id ?? '') === (string) $r->id)>{{ $r->name }}</option>@endforeach</select></div>@if ($errors->has('role_id'))<p class="em-err">{{ $err('role_id') }}</p>@endif</div>
      <div class="ui-field"><label class="ui-field__label">حالة الحساب</label><div class="ui-field__control" style="display:flex;align-items:center;height:var(--ui-h,24px)"><label class="usr-ck"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"@checked((bool) old('is_active', $emp?->is_active ?? true))> حساب مفعّل (يستطيع الدخول)</label></div></div>
      {!! $fld('f-pw', 'password', $edit ? 'كلمة مرور جديدة' : 'كلمة المرور *', '', ['ltr' => 1, 'eye' => 1, 'type' => 'password', 'auto' => 'new-password', 'ph' => $edit ? 'اتركها فارغة إن لم ترد تغييرها' : '']) !!}
      {!! $fld('f-pw2', 'password_confirmation', $edit ? 'تأكيد كلمة المرور' : 'تأكيد كلمة المرور *', '', ['ltr' => 1, 'eye' => 1, 'type' => 'password', 'auto' => 'new-password']) !!}
     </div>
     <p class="usr-note usr-note--pad usr-note--ic">{!! D::ic('info') !!}<span>{{ $edit ? 'رمز الموظف يُقفل بعد حفظه. يدخل الموظف بالبريد أو بالرمز مع كلمة المرور.' : '8 أحرف على الأقل. يُنشأ للموظف حسابان آليان في الشجرة: سلفة وراتب مستحق.' }}</span></p></div></section>

    {{-- 2) الراتب والتأمينات --}}
    <section class="usr-sec" data-s="hr" aria-label="الراتب والتأمينات" hidden>
     <div class="usr-pn"><h2>{!! D::ic('wallet') !!}الراتب والبدلات (شهريًا)</h2>
      <div class="usr-fg">
       {!! $fld('f-base', 'base_salary', 'الراتب الأساسي (ر.س) *', $num('base_salary'), ['mono' => 1, 'num' => 1]) !!}
       {!! $fld('f-house', 'housing_allowance', 'بدل السكن (ر.س)', $num('housing_allowance'), ['mono' => 1, 'num' => 1]) !!}
       {!! $fld('f-trans', 'transport_allowance', 'بدل النقل (ر.س)', $num('transport_allowance'), ['mono' => 1, 'num' => 1]) !!}
       {!! $fld('f-meal', 'meal_allowance', 'بدل الوجبات (ر.س)', $num('meal_allowance'), ['mono' => 1, 'num' => 1]) !!}
       {!! $fld('f-phone', 'phone_allowance', 'بدل الهاتف (ر.س)', $num('phone_allowance'), ['mono' => 1, 'num' => 1]) !!}
      </div>
      <div class="em-tot"><small>تُنسخ إلى سطر المسير وقت حسابه، وتغييرها لا يمسّ مسيرًا مرحَّلًا.</small><span class="sp"></span><div><small>إجمالي الراتب الشهري</small><br><b class="mono" id="grand">0.00</b> <i>ر.س</i></div></div></div>
     <div class="usr-pn"><h2>{!! D::ic('shield') !!}التأمينات الاجتماعية (GOSI)</h2>
      {!! $sw('gosi', 'gosi_enabled', 'احتساب التأمينات الاجتماعية', 'تُخصم حصة الموظف في المسير وتُسجَّل حصة الشركة ضمن التكلفة.', $gosiOn) !!}
      <div class="usr-fg" id="gosiF"{{ $gosiOn ? '' : ' hidden' }}>
       {!! $fld('f-gosie', 'gosi_employee_percent', 'نسبة خصم الموظف (%)', $numOrBlank('gosi_employee_percent', $emp?->gosi_employee_percent), ['mono' => 1, 'num' => 1]) !!}
       {!! $fld('f-gosic', 'gosi_company_percent', 'نسبة تحمّل الشركة (%)', $numOrBlank('gosi_company_percent', $emp?->gosi_company_percent), ['mono' => 1, 'num' => 1]) !!}
      </div></div>
     <div class="usr-pn"><h2>{!! D::ic('plusc') !!}التأمين الطبي</h2>
      {!! $sw('med', 'medical_insurance_enabled', 'تحميل تكلفة التأمين الطبي على الموظف', 'تُخصم التكلفة الشهرية من صافي الراتب.', $medOn) !!}
      <div class="usr-fg" id="medF"{{ $medOn ? '' : ' hidden' }}>
       {!! $fld('f-med', 'medical_insurance_monthly_cost', 'التكلفة الشهرية (ر.س)', $numOrBlank('medical_insurance_monthly_cost', $emp?->medical_insurance_monthly_cost), ['mono' => 1, 'num' => 1]) !!}
      </div></div></section>

    {{-- 3) العمولة --}}
    <section class="usr-sec" data-s="comm" aria-label="العمولة" hidden>
     <div class="usr-pn"><h2>{!! D::ic('check') !!}عمولة المبيعات</h2>
      {!! $sw('comm', 'commission_enabled', 'تفعيل العمولة لهذا الموظف', 'تُحتسب عند ترحيل فاتورة البيع التي يُسجَّل باسمه.', $commOn) !!}
      <div class="usr-fg" id="commF"{{ $commOn ? '' : ' hidden' }}>
       <div class="ui-field"><label for="f-meth" class="ui-field__label">طريقة الاحتساب</label><div class="ui-field__control"><select id="f-meth" name="commission_method" class="ui-input ui-input--soft"><option value="">اختر طريقة…</option>@foreach (\App\Models\EmployeeCommissionSetting::METHODS as $mk => $ml)<option value="{{ $mk }}"@selected($commMethod === $mk)>{{ $ml }}</option>@endforeach</select></div>@if ($errors->has('commission_method'))<p class="em-err">{{ $err('commission_method') }}</p>@endif</div>
       <span data-m="invoice_percent" style="display:contents">{!! $fld('f-pct', 'commission_invoice_percent', 'النسبة من إجمالي الفاتورة (%)', $numOrBlank('commission_invoice_percent', $cs?->invoice_percent), ['mono' => 1, 'num' => 1]) !!}</span>
       <span data-m="profit_percent" style="display:contents">{!! $fld('f-profit', 'commission_profit_percent', 'النسبة من الربح (%)', $numOrBlank('commission_profit_percent', $cs?->profit_percent), ['mono' => 1, 'num' => 1]) !!}</span>
       <span data-m="fixed_per_invoice" style="display:contents">{!! $fld('f-fixed', 'commission_fixed_per_invoice', 'مبلغ ثابت لكل فاتورة (ريال)', $numOrBlank('commission_fixed_per_invoice', $cs?->fixed_per_invoice), ['mono' => 1, 'num' => 1]) !!}</span>
       <span data-m="gem_rates" style="display:contents">{!! $fld('f-gold', 'commission_gold_rate', 'سعر جرام الذهب (ريال)', $numOrBlank('commission_gold_rate', $cs?->gold_rate), ['mono' => 1, 'num' => 1]) !!}
       @foreach ($variantDefinitions as $vd)
        @php $ex = optional($cs?->variantRates?->firstWhere('variant_definition_id', $vd->id))->rate; @endphp
        {!! $fld('f-vr'.$vd->id, 'commission_variant_rates['.$vd->id.']', $vd->name.($vd->unit ? ' ('.$vd->unit.')' : ''), $numOrBlank('commission_variant_rates.'.$vd->id, $ex), ['mono' => 1, 'num' => 1]) !!}
       @endforeach</span>
      </div>
      <p class="usr-note usr-note--pad usr-note--ic">{!! D::ic('info') !!}<span>يظهر من الحقول ما يخص طريقة الاحتساب المختارة فقط، وتبقى بقية القيم محفوظة. «حسب وزن الذهب ونوع الحجر» تفتح سعر الجرام وجدول نسب المتغيّرات الرقمية.@if ($variantDefinitions->isEmpty()) لا توجد متغيرات أحجار رقمية معرّفة بعد — أضفها من تعريفات المتغيرات.@endif</span></p></div>
     @if ($edit)
     <div class="usr-pn"><h2>{!! D::ic('list') !!}آخر عمولات مسجّلة</h2><div class="usr-scroll"><table class="usr-g"><thead><tr><th>الفاتورة</th><th>التاريخ</th><th class="is-end">إجمالي الفاتورة</th><th class="is-end">العمولة</th></tr></thead><tbody>
      @forelse ($commissionEntries as $c)
       <tr><td class="mono">{{ $c->salesInvoice?->invoice_no ?? '—' }}</td><td class="mono">{{ D::date($c->salesInvoice?->posted_at ?? $c->created_at) }}</td><td class="is-end mono">{{ D::fmt($c->salesInvoice?->total ?? 0) }}</td><td class="is-end mono">{{ D::fmt($c->amount) }}</td></tr>
      @empty
       <tr><td colspan="4" class="lst-dim" style="text-align:center;padding:10px">لا توجد عمولات مسجّلة بعد.</td></tr>
      @endforelse</tbody></table></div></div>
     @endif
    </section>

    {{-- 4) مساحات العمل (تعديل، لمدير النظام) --}}
    @if ($hasWs)
    <section class="usr-sec" data-s="ws" aria-label="مساحات العمل" hidden>
     <div class="usr-pn"><h2>{!! D::ic('box') !!}الوصول لمساحات عمل أخرى</h2>
      <p class="usr-note usr-note--pad">فعّل مساحة لإضافته إليها بدور خاص بها، أو اختر «بدون دور» ليظهر في المساحة للرواتب فقط دون دخول. صلاحياته هناك وراتبه وبدلاته وتأميناته لكل مساحة مستقلة. يظهر هذا القسم لمدير النظام فقط.</p>
      @if ($errors->has('workspace_access'))<p class="em-err" style="padding:0 12px">{{ $errors->first('workspace_access') }}</p>@endif
      <div class="usr-scroll"><table class="usr-g em-ws-t"><thead><tr><th>المساحة</th><th>الوصول الحالي</th><th>الدور فيها</th><th class="is-end">تفعيل</th></tr></thead><tbody>
      @foreach ($workspaceAccess as $ws)
       @php
        $wid = $ws['id'];
        $locked = $ws['is_owner'];
        $enabled = (bool) old("workspace_access.$wid.enabled", $ws['enabled']);
        $roleValue = (string) old("workspace_access.$wid.role", $ws['role']);
        $activeValue = (bool) old("workspace_access.$wid.active", $ws['active']);
        $pf = fn (string $key) => "workspace_access.$wid.payroll.$key";
        $pv = fn (string $key, $default = '') => old($pf($key), $ws['payroll'][$key] ?? $default);
        $pn = fn (string $key) => "workspace_access[$wid][payroll][$key]";
        $gOn = (bool) old($pf('gosi_enabled'), $ws['payroll']['gosi_enabled'] ?? false);
        $mOn = (bool) old($pf('medical_insurance_enabled'), $ws['payroll']['medical_insurance_enabled'] ?? false);
       @endphp
       <tr data-ws="{{ $wid }}" data-roles-url="{{ route('employees.workspace-access.roles', $wid) }}"><td><b>{{ $ws['name'] }}</b></td>
        <td>@if ($locked)<span class="usr-faint">مالك هذه المساحة — لا يُدار وصوله من هنا.</span>@elseif ($ws['linked'])<span class="usr-chip usr-chip--ok"><i aria-hidden="true"></i>لديه وصول حاليًا</span>@elseif ($ws['payroll_only'] ?? false)<span class="usr-chip usr-chip--mut">للرواتب فقط</span>@else<span class="usr-chip usr-chip--mut">لا وصول</span>@endif</td>
        <td>@unless ($locked)<div class="ui-field"><div class="ui-field__control"><select id="wsr-{{ $wid }}" name="workspace_access[{{ $wid }}][role]" class="ui-input ui-input--soft" data-ws-role><option value="">— اختر —</option><option value="none"@selected($roleValue === 'none')>بدون دور (للرواتب فقط)</option><option value="admin"@selected($roleValue === 'admin')>مدير كامل</option>@foreach ($ws['roles'] as $r)<option value="{{ $r['id'] }}"@selected($roleValue === (string) $r['id'])>{{ $r['name'] }}</option>@endforeach</select></div></div>@if ($errors->has("workspace_access.$wid.role"))<p class="em-err">{{ $errors->first("workspace_access.$wid.role") }}</p>@endif @endunless</td>
        <td class="is-end"><input type="hidden" name="workspace_access[{{ $wid }}][enabled]" value="0"@disabled($locked)><input type="checkbox" role="switch" class="usr-sw" name="workspace_access[{{ $wid }}][enabled]" value="1" data-ws-toggle aria-label="تفعيل الوصول لمساحة {{ $ws['name'] }}"@checked($enabled)@disabled($locked)></td></tr>
       @unless ($locked)
       <tr class="em-wsx" data-wsx="{{ $wid }}" hidden><td colspan="4">
        <div class="usr-fg" data-ws-active-wrap><label class="usr-ck" style="grid-column:1/-1"><input type="hidden" name="workspace_access[{{ $wid }}][active]" value="0"><input type="checkbox" name="workspace_access[{{ $wid }}][active]" value="1"@checked($activeValue)> نشط في هذه المساحة</label></div>
        <div class="usr-fg" style="margin-top:6px">
         @foreach (['base_salary' => 'الراتب الأساسي', 'housing_allowance' => 'بدل سكن', 'transport_allowance' => 'بدل انتقال', 'meal_allowance' => 'بدل وجبة', 'phone_allowance' => 'بدل هاتف'] as $pk => $pl)
          {!! $fld('wsp-'.$wid.'-'.$pk, $pn($pk), $pl.' (ر.س)', $numOrBlank($pf($pk), $ws['payroll'][$pk] ?? 0), ['mono' => 1, 'num' => 1]) !!}
         @endforeach
        </div>
        <div class="usr-fg" style="margin-top:6px">
         <label class="usr-ck"><input type="hidden" name="{{ $pn('gosi_enabled') }}" value="0"><input type="checkbox" name="{{ $pn('gosi_enabled') }}" value="1" data-ws-pay="gosi"@checked($gOn)> التأمينات الاجتماعية (GOSI)</label>
         <span data-ws-pf="gosi" style="display:contents"@if (! $gOn) hidden @endif>
          {!! $fld('wsp-'.$wid.'-ge', $pn('gosi_employee_percent'), 'نسبة خصم الموظف (%)', $numOrBlank($pf('gosi_employee_percent'), $ws['payroll']['gosi_employee_percent'] ?? null), ['mono' => 1, 'num' => 1]) !!}
          {!! $fld('wsp-'.$wid.'-gc', $pn('gosi_company_percent'), 'نسبة تحمّل الشركة (%)', $numOrBlank($pf('gosi_company_percent'), $ws['payroll']['gosi_company_percent'] ?? null), ['mono' => 1, 'num' => 1]) !!}</span>
        </div>
        <div class="usr-fg" style="margin-top:6px">
         <label class="usr-ck"><input type="hidden" name="{{ $pn('medical_insurance_enabled') }}" value="0"><input type="checkbox" name="{{ $pn('medical_insurance_enabled') }}" value="1" data-ws-pay="med"@checked($mOn)> تأمين طبي</label>
         <span data-ws-pf="med" style="display:contents"@if (! $mOn) hidden @endif>{!! $fld('wsp-'.$wid.'-mc', $pn('medical_insurance_monthly_cost'), 'التكلفة الشهرية (ر.س)', $numOrBlank($pf('medical_insurance_monthly_cost'), $ws['payroll']['medical_insurance_monthly_cost'] ?? null), ['mono' => 1, 'num' => 1]) !!}</span>
        </div>
        <p class="usr-note" data-ws-preview style="margin-top:6px">اختر دورًا لمعاينة ما يستطيع فعله في هذه المساحة.</p>
       </td></tr>
       @endunless
      @endforeach
      </tbody></table></div></div></section>
    @endif
   </div></div>
   <div class="usr-stk"><span class="usr-stk__step"><small id="stepT"></small><b id="stepN">1</b></span>
    <span class="usr-stk__sum"><span>الصلاحيات <b id="sPerm">{{ $edit ? ($perm['mode'] === 'admin' ? 'مدير النظام' : ($perm['mode'] === 'restricted' ? 'مقيّد · '.$perm['pages'].' صفحة' : 'بلا صلاحيات')) : 'تُحدَّد بعد الحفظ' }}</b></span><span>إجمالي الراتب <b class="mono" id="sSal">0.00</b></span><span>العمولة <b id="sCom">{{ $commOn ? 'مفعّلة' : 'غير مفعّلة' }}</b></span></span>
    <a class="usr-b usr-b--soft" href="{{ route('employees.index') }}" id="bCancel">إلغاء</a><button class="usr-b usr-b--pri" type="submit" id="bSave">حفظ الموظف <kbd class="usr-kbd">Ctrl+S</kbd></button><a class="usr-b usr-b--soft usr-b--x" href="{{ route('employees.index') }}" aria-label="إلغاء">{!! D::ic('x', 16, 2) !!}</a></div>
 </form></div>
@if ($edit)<form id="stopForm" method="POST" action="{{ route('employees.toggle-active', $employee) }}">@csrf @method('PATCH')</form>@endif
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
  <span><kbd dir="ltr">Ctrl+Enter</kbd> التالي</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
@include('v2.employees._common-js')
  var SECS = @json(array_keys($sections)), LABELS = @json($sections), EDIT = @json($edit), START = @json($startSec);
  var cur = START;
  var ERR = {}; $$('#rail [data-s]').forEach(function (b) { ERR[b.dataset.s] = b.dataset.errs === '1'; });
  var num = function (s) { return parseFloat(String(s || '0').replace(/,/g, '')) || 0; };
  var SUB = { data: function () { return ERR.data ? 'تحتاج مراجعة' : (EDIT ? 'مكتملة' : ($('#f-name').value.trim() ? 'مكتملة' : 'غير مكتملة')); },
    hr: function () { return 'إجمالي ' + $('#grand').textContent + ' ر.س'; },
    comm: function () { if (!$('#comm').checked) return 'غير مفعّلة'; var m = $('#f-meth').value, v = function (i) { return $(i).value || '0'; };
      return m === 'invoice_percent' ? 'نسبة من الفاتورة ' + v('#f-pct') + '%' : m === 'profit_percent' ? 'نسبة من الربح ' + v('#f-profit') + '%' : m === 'fixed_per_invoice' ? 'مبلغ ثابت ' + v('#f-fixed') + ' ر.س' : m === 'gem_rates' ? 'حسب الوزن والحجر' : 'مفعّلة'; },
    ws: function () { var n = $$('[data-ws-toggle]:checked').length; return n ? n + ' مساحة مفعّلة' : 'لا مساحات'; } };
  function rail() {
    SECS.forEach(function (k, i) {
      var b = $('#rail [data-s="' + k + '"]'); if (!b) return;
      var bad = ERR[k], done = !bad && (k === 'hr' || (k === 'data' && (EDIT || $('#f-name').value.trim())) || (k === 'comm' && $('#comm').checked) || (k === 'ws' && $$('[data-ws-toggle]:checked').length));
      b.classList.toggle('is-on', cur === k); b.classList.toggle('is-bad', !!bad); b.classList.toggle('is-done', !!done);
      b.querySelector('.usr-it__n').textContent = bad ? '!' : (done ? '✓' : (i + 1));
      b.querySelector('small').textContent = SUB[k]();
    });
    var i = SECS.indexOf(cur); $('#stepT').textContent = 'القسم ' + (i + 1) + ' من ' + SECS.length; $('#stepN').textContent = i + 1;
  }
  function show(k) { cur = k; $$('.usr-sec').forEach(function (s) { s.hidden = s.dataset.s !== cur; }); rail(); }
  $$('#rail button[data-s]').forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.s); }); });

  function recalc() {
    var g = ['#f-base', '#f-house', '#f-trans', '#f-meal', '#f-phone'].reduce(function (s, i) { return s + num($(i).value); }, 0);
    $('#grand').textContent = fmt(g); $('#sSal').textContent = fmt(g); rail();
  }
  ['#f-base', '#f-house', '#f-trans', '#f-meal', '#f-phone'].forEach(function (i) { $(i).addEventListener('input', recalc); });
  ['#f-pct', '#f-profit', '#f-fixed'].forEach(function (i) { $(i).addEventListener('input', rail); });
  $('#gosi').addEventListener('change', function (e) { $('#gosiF').hidden = !e.target.checked; });
  $('#med').addEventListener('change', function (e) { $('#medF').hidden = !e.target.checked; });
  function commUi() { var on = $('#comm').checked, m = $('#f-meth').value; $('#commF').hidden = !on; $('#sCom').textContent = on ? 'مفعّلة' : 'غير مفعّلة'; $$('#commF [data-m]').forEach(function (s) { s.hidden = s.dataset.m !== m; }); rail(); }
  $('#comm').addEventListener('change', commUi); $('#f-meth').addEventListener('change', commUi);

  /* ---- إظهار كلمة المرور ---- */
  $$('[data-eye]').forEach(function (b) { b.addEventListener('click', function () { var i = $('#' + b.dataset.eye); i.type = i.type === 'password' ? 'text' : 'password'; }); });
  $('#f-name').addEventListener('input', rail);

  /* ---- مساحات العمل: لوحة التفعيل + معاينة الدور ---- */
  var cache = {};
  function loadRoles(url) { if (!cache[url]) cache[url] = fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) { var m = {}; (d.roles || []).forEach(function (r) { m[String(r.id)] = r; }); return m; }); return cache[url]; }
  function preview(tr, x) {
    var role = tr.querySelector('[data-ws-role]'), box = x.querySelector('[data-ws-preview]'); if (!role) return; var v = role.value;
    if (!v) { box.textContent = 'اختر دورًا لمعاينة ما يستطيع فعله في هذه المساحة.'; return; }
    if (v === 'none') { box.textContent = 'بدون دور: يظهر في موظفي المساحة وفي مسيّر رواتبها بالراتب المضبوط أعلاه، ولا يستطيع دخولها ولا يملك أي صلاحية فيها.'; return; }
    if (v === 'admin') { box.textContent = 'مدير كامل: صلاحيات غير مقيّدة على كل صفحات المساحة وإجراءاتها، بما فيها إدارة الموظفين والأدوار.'; return; }
    box.textContent = 'جارٍ تحميل الصلاحيات…';
    loadRoles(tr.dataset.rolesUrl).then(function (m) {
      if (role.value !== v) return; var r = m[v];
      if (!r) { box.textContent = 'تعذّر العثور على الدور.'; return; }
      box.textContent = !r.summary.length ? 'هذا الدور بلا أي صلاحيات؛ لن يستطيع الموظف فتح أي صفحة في هذه المساحة.' : 'يستطيع في هذه المساحة (' + r.pages_count + ' صفحة): ' + r.summary.map(function (g) { return g.group + ' (' + g.pages.length + ')'; }).join('، ');
    }).catch(function () { box.textContent = 'تعذّر تحميل معاينة الصلاحيات.'; });
  }
  $$('tr[data-ws]').forEach(function (tr) {
    var id = tr.dataset.ws, x = $('tr[data-wsx="' + id + '"]'), tg = tr.querySelector('[data-ws-toggle]'); if (!x || !tg) return;
    var role = tr.querySelector('[data-ws-role]');
    function sync() { x.hidden = !tg.checked; var a = x.querySelector('[data-ws-active-wrap]'); if (a) a.hidden = role.value === 'none'; if (tg.checked) preview(tr, x); rail(); }
    tg.addEventListener('change', sync); role.addEventListener('change', sync);
    $$('[data-ws-pay]', x).forEach(function (c) { c.addEventListener('change', function () { var t = x.querySelector('[data-ws-pf="' + c.dataset.wsPay + '"]'); if (t) t.hidden = !c.checked; }); });
    sync();
  });

  /* ---- الحفظ: تطبيع الأرقام ثم إرسال ---- */
  var form = $('#eform');
  form.addEventListener('submit', function () { $$('[data-num]', form).forEach(function (i) { i.value = i.value.replace(/,/g, '').trim(); }); });
  function save() { if (typeof form.requestSubmit === 'function') form.requestSubmit($('#bSave')); else form.submit(); }

  /* ---- المفاتيح: Ctrl+S حفظ · Esc إلغاء · Ctrl+Enter القسم التالي (قبل GkNav) ---- */
  var secKeys = function () { return SECS.filter(function (k) { return !!$('.usr-sec[data-s="' + k + '"]'); }); };
  window.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    if (e.ctrlKey && !e.shiftKey && !e.altKey && e.key === 'Enter') { e.preventDefault(); e.stopImmediatePropagation(); var ks = secKeys(), i = ks.indexOf(cur); show(ks[(i + 1) % ks.length]); var f = $('.usr-sec[data-s="' + cur + '"] input:not([type=hidden]):not([disabled])'); if (f) f.focus(); return; }
  }, true);
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    if ((e.ctrlKey || e.metaKey) && !e.shiftKey && e.code === 'KeyS') { e.preventDefault(); save(); return; }
    if (e.key === 'Escape' && !e.ctrlKey && !e.altKey) { if (e.target.closest && e.target.closest('.ui-date__pop')) return; e.preventDefault(); location.href = @json(route('employees.index')); }
  });
  var stop = $('#bStop');
  if (stop) stop.addEventListener('click', async function (e) {
    e.preventDefault();
    var ok = await GkUi.confirm(@json($edit && $employee->is_active ? 'سيُوقَف الموظف فلا يستطيع الدخول، ويبقى كشفه وسجله. يمكنك تفعيله لاحقًا. متابعة؟' : 'سيُفعَّل الموظف ويستطيع الدخول. متابعة؟'), { ok: @json($edit && $employee->is_active ? 'إيقاف' : 'تفعيل'), tone: 'warn' });
    if (ok) $('#stopForm').submit();
  });
  GkNav.init({ root: '#eform', modal: dlgOpen });

  commUi(); recalc(); show(START);
  if (START === 'data' && !EDIT) { var f = $('#f-name'); if (f && !f.value) f.focus(); }
});
</script>
@endpush
