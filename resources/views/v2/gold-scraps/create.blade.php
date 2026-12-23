{{-- V2 · إتلاف ذهب جديد: نفس حقول وقواعد القديم (الحساب بالخادم دائمًا؛ الشاشة تعرض المعاينة فقط). المتغيرات: $balances $targets $cashAccounts $suppliers --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .gs{padding:10px;display:flex;flex-direction:column;gap:10px;max-width:900px}
.gk-root .gs-sec{background:#fff;border:1px solid #d5d9e0;border-radius:4px;overflow:hidden}
.gk-root .gs-sec>h2{margin:0;padding:4px 12px;font-size:12px;font-weight:600;color:#5b3fc4;background:#f3f0fc;border-bottom:1px solid #e1dbf5}
.gk-root .gs-g{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;padding:10px 12px}.gk-root .gs-g .full{grid-column:1/-1}
.gk-root .gs-g label{display:block;font-size:12px;font-weight:600;margin-bottom:2px}
.gk-root .gs-g input,.gk-root .gs-g select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .gs-g small{display:block;color:var(--c-muted);font-size:11.5px;margin-top:2px;min-height:14px}
.gk-root .gs-pay{background:#fffaf0;border-top:1px dashed #f1d9a8}
.gk-root .gs-calc{display:flex;padding:0}.gk-root .gs-calc div{flex:1;padding:8px 14px;border-inline-start:1px solid #e6e9ee}.gk-root .gs-calc div:first-child{border-inline-start:0}.gk-root .gs-calc small{display:block;color:var(--c-muted);font-size:12px}.gk-root .gs-calc b{font-size:16px}
.gk-root .gs-foot{display:flex;align-items:center;gap:14px;padding:8px 12px;background:#f7f8fa;border:1px solid #d5d9e0;border-radius:4px;font-size:12px;color:#64748b}.gk-root .gs-foot .hint{margin-inline-start:auto}
.gk-root .gs-msg{background:#fff;border:1px solid var(--c-line);padding:14px;text-align:center}.gk-root .gs-err{background:#fdecee;border:1px solid #f4c3c9;color:#a4202f;padding:8px 12px;border-radius:4px;font-size:12.5px}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'إتلاف ذهب جديد')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('gold-scraps.index') }}" class="cmp-bar__page">إتلاف الذهب</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><span class="cmp-bar__page" aria-current="page">إتلاف جديد</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">إتلاف ذهب جديد</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">
          <a class="ui-btn ui-btn--plain fsa-act" href="{{ route('gold-scraps.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
          @if ($targets->isNotEmpty() && $balances->isNotEmpty())<button type="button" class="ui-btn ui-btn--primary fsa-act" id="bSave" form="gsForm">حفظ وتحويل إلى عيار 24 <kbd class="p3-kbd" dir="ltr">Ctrl+S</kbd></button>@endif
        </div>
      </div>
    </div>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub gs">
  @if ($errors->any())<div class="gs-err">@foreach ($errors->all() as $er)<p style="margin:0">{{ $er }}</p>@endforeach</div>@endif
  @if ($targets->isEmpty())
    <div class="gs-msg">لا يوجد تصنيف ذهب بالوزن بعيار 24. أنشئ تصنيفًا من «التصنيفات» (نوع التتبّع: بالوزن، العيار 24) ثم عُد هنا.</div>
  @elseif ($balances->isEmpty())
    <div class="gs-msg lst-dim">لا يوجد رصيد وزن بعيار أقل من 24 لتحويله.</div>
  @else
  <form method="POST" action="{{ route('gold-scraps.store') }}" id="gsForm" data-scrap-form novalidate>@csrf
    <section class="gs-sec" style="margin-bottom:10px"><h2>بيانات التحويل — الوزن الناتج وفرق العيار يُحسبان تلقائيًا</h2>
      <div class="gs-g">
        <div><label for="g-date">التاريخ</label><input id="g-date" type="date" name="scrap_date" value="{{ old('scrap_date', now()->format('Y-m-d')) }}" required></div>
        <div><label for="g-tgt">التحويل إلى (عيار 24)</label><select id="g-tgt" name="target_category_id" required>@foreach ($targets as $target)<option value="{{ $target->id }}" @selected((int) old('target_category_id') === $target->id)>{{ $target->name }}</option>@endforeach</select></div>
        <div class="full"><label for="g-bal">التحويل من (التصنيف — المستودع)</label><select id="g-bal" name="balance_id" required data-balance><option value="">اختر العيار المراد إتلافه…</option>@foreach ($balances as $balance)<option value="{{ $balance->id }}" data-karat="{{ $balance->category->karat }}" data-available="{{ (float) $balance->weight_grams }}" @selected((int) old('balance_id') === $balance->id)>{{ $balance->category->name }} (عيار {{ $balance->category->karat }}) — {{ $balance->warehouse->name ?? '—' }} — المتاح {{ number_format((float) $balance->weight_grams, 3) }} جم</option>@endforeach</select></div>
        <div><label for="g-w">الوزن المراد إتلافه (جم)</label><input id="g-w" type="number" name="weight_g" step="0.001" min="0.001" lang="en" dir="ltr" inputmode="decimal" required data-weight value="{{ old('weight_g') }}"><small data-available-hint></small></div>
        <div><label for="g-fee">المصنعية (ر.س) — تُضاف لتكلفة عيار 24</label><input id="g-fee" type="number" name="manufacturing_fee" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" data-fee value="{{ old('manufacturing_fee') }}" placeholder="0.00"><small data-fee-hint></small></div>
        <div class="full"><label for="g-notes">ملاحظات (اختياري)</label><input id="g-notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="1000"></div>
      </div>
      <div class="gs-g gs-pay" data-fee-pay hidden>
        <div><label for="g-pt">تُدفع المصنعية من</label><select id="g-pt" name="fee_payment_type" data-fee-type><option value="cash" @selected(old('fee_payment_type', 'cash') === 'cash')>صندوق / بنك (سند صرف مُرحّل)</option><option value="supplier" @selected(old('fee_payment_type') === 'supplier')>مورد — آجل (ذمة عليه)</option></select></div>
        <div data-fee-cash><label for="g-ca">الحساب المالي</label><select id="g-ca" name="fee_cash_account_id">@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected((int) old('fee_cash_account_id') === $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
        <div data-fee-supplier hidden><label for="g-su">المورد</label><select id="g-su" name="fee_supplier_id"><option value="">اختر المورد…</option>@foreach ($suppliers as $su)<option value="{{ $su->id }}" @selected((int) old('fee_supplier_id') === $su->id)>{{ $su->name }}</option>@endforeach</select></div>
        <div class="full lst-dim" style="font-size:12px">يُرحَّل قيد: مدين حساب مخزون المستودع، ودائن الصندوق/البنك أو المورد.</div>
      </div>
    </section>
    <section class="gs-sec"><h2>المعاينة (الحساب النهائي بالخادم)</h2>
      <div class="gs-calc"><div><small>المعامل (العيار ÷ 24)</small><b class="mono" data-factor>—</b></div><div><small>الناتج عيار 24 (جم)</small><b class="mono" style="color:#1b7a43" data-pure>—</b></div><div><small>فرق العيار (جم)</small><b class="mono" style="color:#c4293a" data-diff>—</b></div></div>
    </section>
    <div class="gs-foot" style="margin-top:10px"><span>العملية تنفَّذ فورًا عند الحفظ ولا يمكن تعديلها أو إلغاؤها.</span><span class="hint"><kbd class="p3-kbd" dir="ltr">Ctrl</kbd>+<kbd class="p3-kbd" dir="ltr">S</kbd> حفظ · <kbd class="p3-kbd" dir="ltr">Esc</kbd> إلغاء</span></div>
  </form>
  @endif
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>
  <span><kbd dir="ltr">Esc</kbd> إلغاء</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.querySelector('[data-scrap-form]');
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !GkUi.dialogOpen() && !/select/i.test(e.target.tagName)) location.href = @json(route('gold-scraps.index')); });
  if (!form) return;
  var q = function (s) { return form.querySelector(s); };
  var select = q('[data-balance]'), weight = q('[data-weight]'), hint = q('[data-available-hint]'), factor = q('[data-factor]'), pure = q('[data-pure]'), diff = q('[data-diff]'),
      fee = q('[data-fee]'), feeHint = q('[data-fee-hint]'), feePay = q('[data-fee-pay]'), feeType = q('[data-fee-type]'), feeCash = q('[data-fee-cash]'), feeSupplier = q('[data-fee-supplier]');
  function fmt(n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); }
  function update() {
    var opt = select.options[select.selectedIndex], karat = opt ? parseFloat(opt.getAttribute('data-karat')) : NaN, available = opt ? parseFloat(opt.getAttribute('data-available')) : NaN, w = parseFloat(weight.value);
    hint.textContent = isNaN(available) ? '' : 'المتاح: ' + fmt(available) + ' جم';
    factor.textContent = isNaN(karat) ? '—' : (karat / 24).toFixed(4); feeHint.textContent = '';
    feePay.hidden = !(parseFloat(fee.value) > 0); feeCash.hidden = feeType.value !== 'cash'; feeSupplier.hidden = feeType.value !== 'supplier';
    if (isNaN(karat) || isNaN(w) || w <= 0) { pure.textContent = '—'; diff.textContent = '—'; return; }
    var p = Math.round(w * karat / 24 * 1000) / 1000; pure.textContent = fmt(p); diff.textContent = fmt(Math.round((w - p) * 1000) / 1000);
    var f = parseFloat(fee.value); if (!isNaN(f) && f > 0 && p > 0) feeHint.textContent = 'مصنعية الجرام (عيار 24): ' + (f / p).toFixed(2) + ' ر.س';
  }
  var busy = false;
  function save() { if (busy) return; busy = true; var b = document.getElementById('bSave'); if (b) b.disabled = true; form.submit(); }
  document.getElementById('bSave').addEventListener('click', save);
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
  select.addEventListener('change', update); weight.addEventListener('input', update); fee.addEventListener('input', update); feeType.addEventListener('change', update); update();
});
</script>
@endpush
