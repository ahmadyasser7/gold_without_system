@extends('v2.layouts.gk')
@include('v2.partials._xf')
@section('title', 'إقفال معرض '.$exhibition->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $exhibition) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="closingForm" class="ui-btn ui-btn--primary fsa-act lst-b">تأكيد الإقفال النهائي <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['الإقفال']], 'note' => 'إجراء نهائي', 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any() || session('error'))<div class="xf-err">{{ session('error') ?: 'يوجد أخطاء بالنموذج.' }}@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  @if (($uncountedCount ?? 0) > 0)<div class="xf-err" style="background:#fffbeb;border-color:#fde68a;color:#92400e">تنبيه: فيه <b>{{ $uncountedCount }}</b> قطعة «من السعودية» ما انباعت وما دخلت أي سند جرد بعد المعرض — ستُعتبر «غير مجرودة» في تقرير الإقفال.</div>@endif
  <div class="xf-err" style="background:#fffbeb;border-color:#fde68a;color:#92400e">يجب تحديد وجهة لكل قطعة متبقية قبل السماح بالإقفال. بعد الإقفال يُنشأ تقرير تسوية نهائي مُجمّد ولا يمكن التراجع.</div>
  <form id="closingForm" method="POST" action="{{ route('exhibitions.closing.store', $exhibition) }}" data-confirm="هذا إجراء نهائي ولا يمكن التراجع عنه. متابعة الإقفال؟" style="display:contents">@csrf
    @if ($remainingProducts->isEmpty())
      <section class="xf-card"><p class="xf-h">لا توجد قطع متبقية بالمعرض — يمكن الإقفال مباشرة.</p></section>
    @else
      <section class="xf-card"><h2>القطع المتبقية ({{ $remainingProducts->count() }})</h2>
        <table class="xf-t"><thead><tr><th>القطعة</th><th>المصدر</th><th>المتبقي</th><th>الوجهة</th><th>تفاصيل إضافية</th></tr></thead><tbody>
        @foreach ($remainingProducts as $product)
          <tr data-row><td>{{ $product->name }}<div class="xf-h mono">{{ $product->item_code }}</div></td><td>{{ $product->source_type === 'inventory' ? 'من المخزون' : 'خارجية' }}</td><td>{{ $product->remaining_quantity }}</td>
            <td><select name="destinations[{{ $product->id }}][action]" required data-act><option value="">اختر...</option>
              @if ($product->source_type === 'inventory')<option value="return_to_stock">رجوع للمخزون الرئيسي</option>@else<option value="receive_as_stock">استلام كمخزون جديد</option><option value="return_to_supplier">رجوع للمورد</option>@endif
              <option value="transfer_to_exhibition">تحويل لمعرض آخر</option><option value="damaged">تالفة</option><option value="missing">مفقودة</option><option value="archive">أرشفة</option></select></td>
            <td><select name="destinations[{{ $product->id }}][target_warehouse_id]" data-wh hidden disabled><option value="">اختر مستودعًا...</option>@foreach ($warehouses as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach</select>
              <select name="destinations[{{ $product->id }}][target_exhibition_id]" data-ex hidden disabled><option value="">اختر معرضًا...</option>@foreach ($otherActiveExhibitions as $o)<option value="{{ $o->id }}">{{ $o->name }} ({{ $o->code }})</option>@endforeach</select></td></tr>
        @endforeach</tbody></table></section>
    @endif
    <section class="xf-card"><h2>الترحيل المحاسبي</h2>
      <p class="xf-h">كل مصاريف ومبيعات المعرض لم تُرحَّل محاسبيًا حتى الآن. اختر هل تُرحَّل الآن.</p>
      <label class="xf-ck"><input type="radio" name="post_accounting" value="1" {{ old('post_accounting', '1') === '1' ? 'checked' : '' }}><span><b>رحّل القيود المحاسبية الآن</b><br><span class="xf-h">يُنشأ قيد لكل مصروف وكل عملية بيع/مرتجع بتاريخها الأصلي.</span></span></label>
      <label class="xf-ck"><input type="radio" name="post_accounting" value="0" {{ old('post_accounting') === '0' ? 'checked' : '' }}><span><b>إبقاء المعرض سجلًا داخليًا فقط</b><br><span class="xf-h">بدون قيود — يبقى تقرير الإقفال والربحية متاحًا داخل المعرض فقط.</span></span></label></section>
    @if ($cashBox && $cashBox->is_active)
      <section class="xf-card"><h2>تسوية صندوق نقدية المعرض</h2>
        <p class="xf-h">رصيد «{{ $cashBox->name }}» التشغيلي الحالي: <b>{{ number_format($cashBoxOperationalBalance, 2) }}</b> ر.س.
          @if ($cashBoxOperationalBalance > 0.01) يجب تحويله لصندوق شركة قبل الإقفال — يُنفَّذ تحويل مُرحّل فورًا ويُعطَّل صندوق المعرض.@else لا رصيد يستحق التسوية — سيُعطَّل الصندوق تلقائيًا.@endif</p>
        @if ($cashBoxOperationalBalance > 0.01)
          <div class="xf-g"><div class="xf-f"><label>صندوق الشركة المستلم <b>*</b></label><select name="settle_cash_account_id" required><option value="">اختر صندوقًا...</option>@foreach ($settlementCashAccounts as $a)<option value="{{ $a->id }}" @selected(old('settle_cash_account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
          <div class="xf-f"><label>المبلغ المراد تسويته (ر.س) <b>*</b></label><input type="text" inputmode="decimal" class="xn" name="settle_amount" required value="{{ old('settle_amount', number_format($cashBoxOperationalBalance, 2, '.', '')) }}"><span class="xf-h">افتراضيًا الرصيد التشغيلي — عدّله لو فيه فرق فعلي بالعد.</span></div></div>
        @endif</section>
    @endif
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> تأكيد الإقفال</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var f = document.getElementById('closingForm'); f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  document.querySelectorAll('[data-row]').forEach(function (r) {
    var a = r.querySelector('[data-act]'), w = r.querySelector('[data-wh]'), x = r.querySelector('[data-ex]');
    function u() { var v = a.value; w.hidden = w.disabled = v !== 'receive_as_stock'; x.hidden = x.disabled = v !== 'transfer_to_exhibition'; }
    a.addEventListener('change', u); u();
  });
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); f.requestSubmit(); } else if (e.key === 'Escape') location.href = document.getElementById('bBack').href; });
});
</script>
@endpush
