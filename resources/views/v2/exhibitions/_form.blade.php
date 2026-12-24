{{-- نموذج معرض (إنشاء/تعديل). المتغيرات: $exhibition? وللتعديل: $revenueAccounts $costOfSalesAccounts $liabilityAccounts $assetAccounts $saleTemplates $returnTemplates $cashBox --}}
@php
    $ex = $exhibition ?? null; $edit = (bool) $ex;
    $title = $edit ? 'تعديل '.$ex->name : 'معرض جديد';
    $val = fn ($k, $d = '') => old($k, $edit ? ($ex->{$k} ?? $d) : $d);
    $dt = fn ($k) => str_replace('-', '/', old($k, $edit ? $ex->{$k}?->format('Y-m-d') : ''));
    $acctSel = function ($name, $list) use ($ex, $edit) { return [$name, $list]; };
@endphp
@include('v2.partials._xf')
@section('title', $title)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $edit ? route('exhibitions.show', $ex) : route('exhibitions.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fEx" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ المعرض <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); $cr = [['المعارض', route('exhibitions.index')]]; if ($edit) { $cr[] = [$ex->name, route('exhibitions.show', $ex)]; } $cr[] = [$edit ? 'تعديل' : 'معرض جديد']; @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => $cr, 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fEx" method="POST" action="{{ $edit ? route('exhibitions.update', $ex) : route('exhibitions.store') }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>بيانات المعرض</h2><p class="xf-h">{{ $edit ? 'كود المعرض '.$ex->code.' لا يتغير بعد الإنشاء' : 'يُنشأ كود المعرض تلقائيًا من المدينة والسنة' }}</p>
      <div class="xf-g">
        <div class="xf-f full"><label>اسم المعرض <b>*</b></label><input type="text" name="name" value="{{ $val('name') }}" required placeholder="مثال: معرض الرياض للمجوهرات"></div>
        <div class="xf-f"><label>المدينة</label><input type="text" name="city" value="{{ $val('city') }}"></div>
        <div class="xf-f"><label>الموقع / القاعة</label><input type="text" name="location" value="{{ $val('location') }}"></div>
        <div class="xf-f"><label>جهة التنظيم</label><input type="text" name="organizer_name" value="{{ $val('organizer_name') }}"></div>
        <div class="xf-f"><label>تاريخ البداية <b>*</b></label><input type="text" class="xd" name="start_date" value="{{ $dt('start_date') }}" required placeholder="yyyy/mm/dd" inputmode="numeric"></div>
        <div class="xf-f"><label>تاريخ النهاية <b>*</b></label><input type="text" class="xd" name="end_date" value="{{ $dt('end_date') }}" required placeholder="yyyy/mm/dd" inputmode="numeric"></div>
      </div>
    </section>
    <section class="xf-card"><h2>صندوق المعرض</h2>
      @if ($edit && $cashBox)<p class="xf-h">الصندوق المفعَّل: <b>{{ $cashBox->name }}</b>@if (! $cashBox->is_active) — غير نشط@endif</p>
      @else
        <label class="xf-ck"><input type="checkbox" id="enCb" name="enable_cash_box" value="1" @checked(old('enable_cash_box'))><span>تفعيل صندوق نقدية مستقل لهذا المعرض<small>رصيده تشغيلي أثناء نشاط المعرض ويُسوَّى لصندوق الشركة عند الإقفال@if ($edit). يُفعَّل مرة واحدة فقط@endif.</small></span></label>
        <div class="xf-f" id="cbWrap" style="max-width:240px;margin-top:8px" hidden><label>الرصيد الافتتاحي (اختياري)</label><input type="text" class="xn" inputmode="decimal" name="cash_box_opening_balance" value="{{ old('cash_box_opening_balance', 0) }}"></div>
      @endif
    </section>
    @if ($edit)
    <section class="xf-card"><h2>حسابات الترحيل المحاسبي</h2><p class="xf-h">تُستخدم فقط عند ترحيل قيود المعرض عند إقفاله — حدّدها قبل الإقفال.</p>
      <div class="xf-g">
        @foreach ([['revenue_account_id', 'حساب إيراد مبيعات المعرض', $revenueAccounts], ['cost_of_sales_account_id', 'حساب تكلفة مبيعات المعرض', $costOfSalesAccounts], ['external_supplier_payable_account_id', 'حساب أمانات موردي القطع الخارجية', $liabilityAccounts], ['customer_receivable_account_id', 'حساب ذمم عملاء المعارض', $assetAccounts]] as [$n, $l, $list])
          <div class="xf-f"><label>{{ $l }}</label><select name="{{ $n }}"><option value="">—</option>@foreach ($list as $a)<option value="{{ $a->id }}" @selected((string) old($n, $ex->{$n}) === (string) $a->id)>{{ $a->code }} — {{ $a->name_ar }}</option>@endforeach</select></div>
        @endforeach
      </div>
    </section>
    <section class="xf-card"><h2>قوالب الطباعة</h2><p class="xf-h">اختياري — بدونها تُستخدم القوالب الافتراضية العامة.</p>
      <div class="xf-g">
        @foreach ([['sale_template_id', 'قالب فاتورة البيع', $saleTemplates], ['return_template_id', 'قالب المرتجع', $returnTemplates]] as [$n, $l, $list])
          <div class="xf-f"><label>{{ $l }}</label><select name="{{ $n }}"><option value="">القالب الافتراضي العام</option>@foreach ($list as $t)<option value="{{ $t->id }}" @selected((string) old($n, $ex->{$n}) === (string) $t->id)>{{ $t->name }}{{ $t->is_default ? ' (افتراضي عام)' : '' }}</option>@endforeach</select></div>
        @endforeach
      </div>
    </section>
    @endif
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var f = document.getElementById('fEx'), cb = document.getElementById('enCb'), w = document.getElementById('cbWrap');
  if (cb) { var t = function () { w.hidden = !cb.checked; }; cb.addEventListener('change', t); t(); }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); }
    else if (e.key === 'Escape') location.href = document.getElementById('bBack').href;
  });
});
</script>
@endpush
