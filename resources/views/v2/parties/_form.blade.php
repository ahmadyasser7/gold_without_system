{{-- V2 · نموذج إنشاء/تعديل عميل أو مورد (صفحة منفصلة) — من docs/design-proposals/customers-suppliers/party-form
     المتغيرات: $partyType ('customer'|'supplier') $party (موديل، exists=تعديل) [$countries $parents للعميل].
     الحفظ بـfetch JSON: أخطاء 422 تُعرض داخل الصفحة وشارة عددها على التبويب؛ النجاح يرجع {redirect}. --}}
@php
    $isC = $partyType === 'customer';
    $pfx = $isC ? 'customers' : 'suppliers';
    $N = $isC ? 'عميل' : 'مورد';
    $edit = $party->exists;
    $v = fn ($k, $d = '') => old($k, $party->{$k} ?? $d);
    $tabs = $isC
        ? ['id' => 'الهوية والعنوان', 'cr' => 'الائتمان والتبعية', 'bal' => 'الرصيد والملاحظات', 'kyc' => 'الهوية والامتثال (KYC)']
        : ['id' => 'الهوية والعنوان', 'cr' => 'شروط السداد', 'bal' => 'الرصيد والملاحظات'];
    // الحقول → التبويب (لشارة الأخطاء)
    $tabOf = ['name' => 'id', 'phone' => 'id', 'email' => 'id', 'tax_number' => 'id', 'commercial_register' => 'id', 'building_no' => 'id', 'street' => 'id', 'district' => 'id', 'city' => 'id', 'postal_code' => 'id', 'additional_no' => 'id', 'short_address' => 'id', 'country' => 'id', 'address' => 'id',
        'credit_limit' => 'cr', 'credit_days' => 'cr', 'parent_customer_id' => 'cr', 'payment_days' => 'cr', 'preferred_payment_method' => 'cr', 'iban' => 'cr',
        'opening_balance' => 'bal', 'opening_date' => 'bal', 'notes' => 'bal'];
    $accounts = $edit ? collect([$party->accountingAccount?->code, $isC ? $party->payableAccountingAccount?->code : null])->filter()->implode(' · ') : '';
    $f = function ($k, $label, $req = false, $ph = '', $hint = '', $opts = '') use ($v) {
        return '<div class="pf-f'.(str_contains($opts, 'full') ? ' full' : '').'" data-f="'.$k.'"><label for="f-'.$k.'">'.$label.($req ? ' <b>*</b>' : '').'</label><input id="f-'.$k.'" name="'.$k.'" value="'.e($v($k)).'" placeholder="'.e($ph).'" '.(str_contains($opts, 'ltr') ? 'dir="ltr" ' : '').'autocomplete="off"><div class="em" hidden></div>'.($hint ? '<small>'.$hint.'</small>' : '').'</div>';
    };
@endphp

@push('head')
@include('v2.parties._css')
@endpush

@section('title', ($edit ? 'تعديل ' : '').$N.($edit ? '' : ' جديد'))

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العملاء والموردين"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6"></path></svg><span>العملاء والموردين</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($pfx.'.index') }}" class="cmp-bar__sec" style="font-weight:500">{{ $isC ? 'العملاء' : 'الموردون' }}</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="#" class="cmp-bar__page" aria-current="page">{{ $edit ? $party->name : $N.' جديد' }}</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $edit ? 'تعديل ' : '' }}{{ $N }}{{ $edit ? '' : ' جديد' }}</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        @if ($edit && current_employee_can_route($pfx.'.destroy'))<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bArch">أرشفة</button>@endif
        <button type="submit" form="pform" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave" data-after="">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
        @unless ($edit)<button type="submit" form="pform" class="ui-btn ui-btn--soft fsa-act lst-b" id="bNew" data-after="new">حفظ وإنشاء {{ $N }} جديد <kbd class="dv-k" dir="ltr">Ctrl+Enter</kbd></button>@endunless
        <a href="{{ $edit ? route($pfx.'.show', $party->id) : route($pfx.'.index') }}" class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack">رجوع <kbd class="dv-k" dir="ltr">Esc</kbd></a>
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#f0f0f0">
 <form class="pf" id="pform" method="POST" action="{{ $edit ? route($pfx.'.update', $party->id) : route($pfx.'.store') }}" novalidate autocomplete="off">
  @csrf
  @if ($edit)@method('PUT')@endif
  <input type="hidden" name="_v2_form" value="1">
  <div class="pf-tabs" id="tabs" role="tablist" aria-label="أقسام النموذج">
    @foreach ($tabs as $k => $l)<button type="button" role="tab" id="tb-{{ $k }}" aria-controls="tp-{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}" data-t="{{ $k }}" class="{{ $loop->first ? 'on' : '' }}">{{ $l }}<i hidden></i></button>@endforeach
  </div>
  <div class="pf-card" id="card">
    <div class="pf-errs" id="errs" hidden></div>

    <section data-p="id" id="tp-id" role="tabpanel" aria-labelledby="tb-id">
      <div class="pf-g">
        {!! $f('name', 'اسم '.$N, true) !!}
        {!! $f('phone', 'رقم الجوال'.($isC ? '' : ' (اختياري)'), $isC, '05XXXXXXXX', '', 'ltr') !!}
        {!! $f('email', 'البريد الإلكتروني (اختياري)', false, '', '', 'ltr') !!}
        {!! $f('tax_number', 'الرقم الضريبي', false, '3XXXXXXXXXXXXX3', '15 رقمًا يبدأ وينتهي بالرقم 3.', 'ltr') !!}
        {!! $f('commercial_register', 'السجل التجاري', false, 'أرقام فقط', '', 'ltr') !!}
      </div>
      <fieldset class="pf-fs"><legend>العنوان الوطني (اختياري)</legend><div class="pf-g">
        {!! $f('building_no', 'رقم المبنى', false, '1234') !!}{!! $f('street', 'اسم الشارع') !!}{!! $f('district', 'الحي') !!}{!! $f('city', 'المدينة') !!}
        {!! $f('postal_code', 'الرمز البريدي', false, '12345') !!}{!! $f('additional_no', 'الرقم الإضافي', false, '6789') !!}{!! $f('short_address', 'العنوان المختصر', false, 'RRRD2929') !!}{!! $f('country', 'الدولة') !!}
        {!! $f('address', 'العنوان (نص حر — اختياري)', false, '', '', 'full') !!}
      </div></fieldset>
    </section>

    <section data-p="cr" id="tp-cr" role="tabpanel" aria-labelledby="tb-cr" hidden>
      @if ($isC)
      <div class="pf-g">
        <div class="pf-f" data-f="parent_customer_id"><label for="f-parent_customer_id">العميل الرئيسي</label>
          <select id="f-parent_customer_id" name="parent_customer_id"><option value="">بلا عميل رئيسي</option>@foreach ($parents as $p)<option value="{{ $p->id }}"@selected((string) $v('parent_customer_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select><div class="em" hidden></div>
          <small>يبقى لكل فرع حسابه وكشفه، ويظهر ارتباطه في ملف العميل الرئيسي.</small></div>
        {!! $f('credit_limit', 'حد الائتمان (ر.س)', false, 'بلا حد', 'اختياري. اتركه فارغًا لعميل بلا حد؛ يظهر <b>تنبيه</b> عند تجاوز الرصيد له في القائمة وفي ملف العميل ولا يُمنع به شيء.', 'ltr') !!}
        {!! $f('credit_days', 'أيام الائتمان', false, '0', 'يُحسب منها تاريخ استحقاق كل فاتورة آجلة. اتركها 0 لفاتورة تُستحق في يومها.', 'ltr') !!}
      </div>
      <div class="pf-info"><span>ⓘ</span><div>مثال: فاتورة بتاريخ {{ now()->format('Y/m/d') }} تُستحق في <b id="exDue">{{ now()->addDays((int) $v('credit_days', 0))->format('Y/m/d') }}</b> عند <span id="exDays">{{ (int) $v('credit_days', 0) }}</span> يومًا.</div></div>
      @else
      <div class="pf-g">
        {!! $f('payment_days', 'أيام السداد المعتادة', false, '0', 'تُستخدم في تقرير أعمار الذمم الدائنة.', 'ltr') !!}
        <div class="pf-f" data-f="preferred_payment_method"><label for="f-preferred_payment_method">طريقة الدفع المفضلة</label>
          <select id="f-preferred_payment_method" name="preferred_payment_method"><option value="">—</option>@foreach (['transfer' => 'تحويل بنكي', 'cash' => 'نقدًا', 'cheque' => 'شيك'] as $mk => $ml)<option value="{{ $mk }}"@selected($v('preferred_payment_method') === $mk)>{{ $ml }}</option>@endforeach</select><div class="em" hidden></div></div>
        {!! $f('iban', 'الآيبان (اختياري)', false, 'SA..', '', 'full ltr') !!}
      </div>
      @endif
    </section>

    <section data-p="bal" id="tp-bal" role="tabpanel" aria-labelledby="tb-bal" hidden>
      <div class="pf-g">
        @unless ($edit)
          {!! $f('opening_balance', 'الرصيد الافتتاحي (ر.س)', false, '0.00', $isC ? 'ما يدين به العميل للشركة في البداية (السالب = رصيد له). يُنشأ كمسودة في «الأرصدة الافتتاحية» ولا يُرحَّل تلقائيًا.' : 'ما تدين به الشركة للمورد في البداية (السالب = رصيد عليه). يُنشأ كمسودة في «الأرصدة الافتتاحية» ولا يُرحَّل تلقائيًا.', 'ltr') !!}
          {!! $f('opening_date', 'تاريخ الرصيد', false, 'YYYY/MM/DD', '', 'ltr') !!}
        @else
          <div class="pf-f full"><small>الرصيد الافتتاحي يُدار من صفحة «الأرصدة الافتتاحية» بعد الإنشاء.</small></div>
        @endunless
        <div class="pf-f full" data-f="notes"><label for="f-notes">ملاحظات (اختياري)</label><textarea id="f-notes" name="notes" maxlength="1000">{{ $v('notes') }}</textarea><div class="em" hidden></div><small><span id="ncnt">0</span>/1000</small></div>
      </div>
    </section>

    @if ($isC)
    <section data-p="kyc" id="tp-kyc" role="tabpanel" aria-labelledby="tb-kyc" hidden>
      <div class="pf-g">
        <div class="pf-f" data-f="identity_type"><label for="f-identity_type">نوع الهوية</label><select id="f-identity_type" name="identity_type"><option value="">—</option>@foreach (\App\Support\IdentityTypes::labels() as $k => $l)<option value="{{ $k }}"@selected($v('identity_type') === $k)>{{ $l }}</option>@endforeach</select><div class="em" hidden></div></div>
        {!! $f('identity_number', 'رقم الهوية', false, '', '', 'ltr') !!}
        <div class="pf-f" data-f="nationality_country_id"><label for="f-nationality_country_id">الجنسية</label><select id="f-nationality_country_id" name="nationality_country_id"><option value="">—</option>@foreach ($countries as $c)<option value="{{ $c->id }}"@selected((string) $v('nationality_country_id') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select><div class="em" hidden></div></div>
        <div class="pf-f" data-f="residence_country_id"><label for="f-residence_country_id">بلد الإقامة</label><select id="f-residence_country_id" name="residence_country_id"><option value="">—</option>@foreach ($countries as $c)<option value="{{ $c->id }}"@selected((string) $v('residence_country_id') === (string) $c->id)>{{ $c->country_name_ar }}</option>@endforeach</select><div class="em" hidden></div></div>
        {!! $f('profession', 'النشاط / المهنة') !!}
        <div class="pf-f" data-f="identity_expiry_date"><label for="f-identity_expiry_date">انتهاء الوثيقة</label><input id="f-identity_expiry_date" name="identity_expiry_date" type="text" data-date value="{{ $party->identity_expiry_date?->format('Y/m/d') ?? old('identity_expiry_date') }}" placeholder="YYYY/MM/DD" dir="ltr"><div class="em" hidden></div></div>
        <div class="pf-f full"><label class="pf-chk"><input type="hidden" name="is_pep" value="0"><input type="checkbox" name="is_pep" value="1" @checked($v('is_pep'))> شخص سياسي مكشوف (PEP)</label></div>
        <div class="pf-f full" data-f="risk_note"><label for="f-risk_note">ملاحظة المخاطر</label><textarea id="f-risk_note" name="risk_note" maxlength="1000">{{ $v('risk_note') }}</textarea><div class="em" hidden></div></div>
      </div>
      <div class="pf-info"><span>ⓘ</span><div>تُحسب مؤشرات المخاطر وفحص العقوبات في ملف العميل بعد الحفظ.</div></div>
    </section>
    @endif
  </div>
  <div class="pf-bot">
    <div class="acct">الحساب الآلي في الشجرة<b class="mono">{{ $edit ? ($accounts ?: '—') : ($isC ? 'يُنشأ عند الحفظ تحت 1203 و2203' : 'يُنشأ عند الحفظ تحت 2201') }}</b></div>
  </div>
 </form>
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  @unless ($edit)<span><kbd dir="ltr">Ctrl+Enter</kbd> حفظ وإنشاء جديد</span>@endunless
  <span><kbd dir="ltr">Alt+1…</kbd> التبويبات</span>
  <span><kbd dir="ltr">Alt+←/→</kbd> التبويب السابق/التالي</span>
  <span><kbd dir="ltr">↑</kbd> من أول صف: صف التبويبات</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var form = $('#pform'), TAB_OF = @json($tabOf), CSRF = @json(csrf_token()), BACK = @json($edit ? route($pfx.'.show', $party->id) : route($pfx.'.index'));
  var busy = false, after = '';
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @endif

  function tab(k) {
    $$('#tabs button').forEach(function (b) { var on = b.dataset.t === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); b.tabIndex = on ? 0 : -1; });
    $$('#card section').forEach(function (s) { s.hidden = s.dataset.p !== k; });
  }
  $('#tabs').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) tab(b.dataset.t); });
  var keys = $$('#tabs button').map(function (b) { return b.dataset.t; });
  function clearErr() { $$('.pf-f.err').forEach(function (f) { f.classList.remove('err'); $('.em', f).hidden = true; }); $('#errs').hidden = true; $$('#tabs i').forEach(function (i) { i.hidden = true; }); }
  function showErr(errors) {
    clearErr(); var counts = {}, total = 0, first = null;
    Object.keys(errors).forEach(function (k) {
      var wrap = $('[data-f="' + k + '"]'); total++;
      var t = TAB_OF[k] || (wrap && wrap.closest('section') ? wrap.closest('section').dataset.p : (k === 'identity_type' || /identity|nationality|residence|profession|is_pep|risk/.test(k) ? 'kyc' : 'id'));
      counts[t] = (counts[t] || 0) + 1; if (!first) first = t;
      if (wrap) { wrap.classList.add('err'); var em = $('.em', wrap); em.textContent = errors[k][0]; em.hidden = false; }
    });
    Object.keys(counts).forEach(function (t) { var i = $('#tabs [data-t="' + t + '"] i'); if (i) { i.textContent = counts[t]; i.hidden = false; } });
    var box = $('#errs'); box.textContent = 'تعذّر الحفظ: راجع الحقول المظلّلة بالأحمر (' + total + ').'; box.hidden = false;
    if (first) tab(first);
    var f = $('.pf-f.err input, .pf-f.err select, .pf-f.err textarea'); if (f) f.focus();
  }
  async function save(a) {
    if (busy) return; busy = true; after = a || '';
    var fd = new FormData(form); if (after) fd.set('after', after);
    $$('#bar button').forEach(function (b) { b.disabled = true; });
    try {
      var res = await fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF }, credentials: 'same-origin' });
      var data = await res.json().catch(function () { return {}; });
      if (res.status === 422) { showErr(data.errors || {}); }
      else if (res.ok && data.redirect) { location.href = data.redirect; return; }
      else { GkUi.toast(data.message || 'تعذّر الحفظ', 3200); }
    } catch (e) { GkUi.toast('تعذّر الاتصال بالخادم', 3200); }
    busy = false; $$('#bar button').forEach(function (b) { b.disabled = false; });
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); save(e.submitter && e.submitter.dataset.after || ''); });
  @if ($edit && current_employee_can_route($pfx.'.destroy'))
  $('#bArch').addEventListener('click', async function () {
    var ok = await GkUi.confirm('سيُؤرشف {{ $N }} «{{ addslashes($party->name) }}» ويختفي من القوائم، وتبقى مستنداته وأرصدته ويمكن استرجاعه. متابعة؟', 'أرشفة'); if (!ok) return;
    var r = await fetch(@json(route($pfx.'.destroy', $party->id)), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: new URLSearchParams({ _method: 'DELETE', _token: CSRF }), credentials: 'same-origin' });
    if (r.ok) { try { sessionStorage.setItem('lst.toast', 'أُرشف {{ $N }}'); } catch (e) {} location.href = @json(route($pfx.'.index')); } else { GkUi.toast('تعذّرت الأرشفة'); }
  });
  @endif

  /* مثال الاستحقاق + عدّاد الملاحظات */
  var cd = $('#f-credit_days');
  if (cd) cd.addEventListener('input', function () { var n = parseInt(cd.value, 10) || 0, d = new Date(); d.setDate(d.getDate() + n); $('#exDays').textContent = n; $('#exDue').textContent = d.getFullYear() + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + String(d.getDate()).padStart(2, '0'); });
  var nt = $('#f-notes'); function nc() { $('#ncnt').textContent = nt.value.length; } nt.addEventListener('input', nc); nc();
  var idt = $('#f-identity_expiry_date');
  if (idt) idt.addEventListener('input', function () { var d = idt.value.replace(/\D/g, '').slice(0, 8); idt.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });

  /* المفضلة */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: document.title.split(' — ')[0] }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();

  document.addEventListener('keydown', function (e) {
    if (e.isComposing || (window.GkUi && GkUi.dialogOpen())) return;
    var mod = e.ctrlKey || e.metaKey;
    if (mod && e.code === 'KeyS') { e.preventDefault(); save(''); return; }
    if (mod && e.key === 'Enter' && $('#bNew')) { e.preventDefault(); save('new'); return; }
    var tb = $('#tabs button.on'), ti = keys.indexOf(tb.dataset.t), tn = keys.length, tgo = function (j) { e.preventDefault(); tab(keys[j]); $('#tabs [data-t="' + keys[j] + '"]').focus(); };
    if ((e.altKey && !mod && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) || (mod && !e.altKey && (e.key === 'PageUp' || e.key === 'PageDown'))) { tgo(e.key === 'ArrowLeft' || e.key === 'PageDown' ? (ti + 1) % tn : (ti - 1 + tn) % tn); return; }
    if (e.target && e.target.matches && e.target.matches('#tabs button') && (e.key === 'Home' || e.key === 'End')) { tgo(e.key === 'Home' ? 0 : tn - 1); return; }
    if (e.altKey && !mod && /^Digit[1-4]$/.test(e.code) && keys[+e.code.slice(5) - 1]) { e.preventDefault(); tab(keys[+e.code.slice(5) - 1]); return; }
    if (e.key === 'Escape') { var t = e.target; if (t && t.matches && t.matches('select')) return; location.href = BACK; }
  });
  /* تنقّل الكيبورد المشترك (GkNav كغيارك): Enter = Tab، الأسهم بالموضع. آخر حقل بالتبويب ← التبويب التالي، وآخر حقل بآخر تبويب ← زر الحفظ */
  function secFields() { var s = $$('#card section').filter(function (x) { return !x.hidden; })[0]; return s ? $$('input:not([type=hidden]):not([type=checkbox]):not(:disabled), select:not(:disabled), textarea:not(:disabled)', s) : []; }
  /* تشخيص اختياري: ?kdebug=1 (يُحفظ بالمتصفح؛ ?kdebug=0 يُلغيه) يعرض آخر keydown بالشريط السفلي */
  try { var kq = /[?&]kdebug=(\d)/.exec(location.search) || /[?&]kdebug=(\d)/.exec(document.referrer); if (kq) localStorage.setItem('v2.kdebug', kq[1]); } catch (er) {}
  var KDBG = false; try { KDBG = localStorage.getItem('v2.kdebug') === '1'; } catch (er) {}
  if (KDBG) {
    var kd = document.createElement('span'); kd.id = 'kdbg'; kd.dir = 'ltr'; kd.style.cssText = 'font:11px/1.4 monospace;background:#fff8d6;border:1px solid #e0c55a;padding:1px 6px;margin-inline-end:8px'; kd.textContent = 'kdebug: اضغط مفتاحًا'; $('.pf-bot').insertBefore(kd, $('.pf-bot').firstChild);
    window.addEventListener('keydown', function (e) { var t = e.target; kd.textContent = 'key=' + e.key + ' code=' + e.code + ' kc=' + e.keyCode + ' target=' + (t && (t.id || t.tagName)) + (t && t.getAttribute ? ' role=' + t.getAttribute('role') : ''); }, true);
  }
  /* مفاتيح التبويبات مضمونة: مستمع window بمرحلة capture يُسجَّل قبل GkNav وغيره، ويتحقق من key وcode وkeyCode معًا */
  window.addEventListener('keydown', function (e) {
    var el = document.activeElement;
    if (e.isComposing || e.altKey || e.metaKey || e.ctrlKey || !el || !el.matches || !el.matches('#tabs button')) return;
    var k = e.key, c = e.code, n = e.keyCode || e.which, is = function (names, code) { return names.indexOf(k) > -1 || names.indexOf(c) > -1 || n === code; };
    var L = is(['ArrowLeft', 'Left'], 37), R = is(['ArrowRight', 'Right'], 39), D = is(['ArrowDown', 'Down'], 40), U = is(['ArrowUp', 'Up'], 38), H = is(['Home'], 36), E = is(['End'], 35), N = is(['Enter', 'NumpadEnter'], 13);
    if (!(L || R || D || U || H || E || N)) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var i = keys.indexOf(el.dataset.t), len = keys.length, go = function (j) { tab(keys[j]); $('#tabs [data-t="' + keys[j] + '"]').focus(); };
    if (L) go((i + 1) % len); else if (R) go((i - 1 + len) % len); else if (H) go(0); else if (E) go(len - 1);
    else if ((N || D) && !e.shiftKey) { tab(el.dataset.t); var f1 = secFields()[0]; if (f1) GkNav.focusField(f1); }
  }, true);
  if (window.GkNav) GkNav.init({
    arrow: function (e, el, dir) {
      if (dir === 'up' && el.matches('input:not([type=checkbox]), [data-f] input') && !el.matches('#tabs button')) { var r = el.getBoundingClientRect(); if (!secFields().some(function (x) { return x !== el && x.getBoundingClientRect().bottom <= r.top + 4; })) { e.preventDefault(); $('#tabs button.on').focus(); return true; } return false; }
      if (!el.matches('#tabs button')) return false;
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return true;
      e.preventDefault(); var i = keys.indexOf(el.dataset.t), n = keys.length, j = (e.key === 'ArrowLeft') ? (i + 1) % n : (i - 1 + n) % n;
      tab(keys[j]); $('#tabs [data-t="' + keys[j] + '"]').focus(); return true;
    },
    root: '#pform', stops: '#bar a, #bar button', modal: function () { return !!(window.GkUi && GkUi.dialogOpen()); },
    enter: function (e, el) {
      if (el.matches('#tabs button')) { tab(el.dataset.t); el.focus(); return true; }
      if (e.shiftKey) return false;
      var fl = secFields(); if (!fl.length || fl[fl.length - 1] !== el) return false;
      var i = keys.indexOf($('#tabs button.on').dataset.t);
      if (i < keys.length - 1) { tab(keys[i + 1]); var nf = secFields()[0]; if (nf) GkNav.focusField(nf); } else { var sv = $('#bSave'); if (sv) sv.focus(); }
      return true;
    }
  });
  var first = $('#f-name');
  function focusFirst() { if (first && (document.activeElement === document.body || !document.activeElement) && !(window.GkUi && GkUi.dialogOpen())) first.focus(); }
  if (first && !first.value) first.focus();
  window.addEventListener('focus', focusFirst);
});
</script>
<script>
(function(){var e=document.querySelector("#f-short_address");if(!e)return;e.setAttribute("dir","ltr");e.style.textTransform="uppercase";
e.addEventListener("input",function(){var p=e.selectionStart;var v=e.value.replace(/[٠-٩]/g,function(d){return d.charCodeAt(0)-1632}).replace(/[۰-۹]/g,function(d){return d.charCodeAt(0)-1776}).toUpperCase().replace(/[^A-Z0-9]/g,"");if(v!==e.value){e.value=v;try{e.setSelectionRange(p,p)}catch(x){}}});})();
</script>
@endpush
