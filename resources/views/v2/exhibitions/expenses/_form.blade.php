{{-- نموذج مصروف معرض (إنشاء/تعديل). $exhibition $cashAccounts $expense? --}}
@php
    $ex = $exhibition; $x = $expense ?? null; $edit = (bool) $x;
    $v = fn ($k, $d = '') => old($k, $edit ? ($x->{$k} ?? $d) : $d);
    $date = str_replace('-', '/', old('expense_date', $edit ? $x->expense_date->format('Y-m-d') : now()->format('Y-m-d')));
@endphp
@include('v2.partials._xf')
@section('title', $edit ? 'تعديل مصروف — '.$ex->name : 'مصروف معرض جديد — '.$ex->name)
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ $edit ? route('exhibitions.expenses.show', [$ex, $x]) : route('exhibitions.expenses.index', $ex) }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fX" class="ui-btn ui-btn--primary fsa-act lst-b">{{ $edit ? 'حفظ التعديلات' : 'حفظ كمسودة' }} <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['المصاريف', route('exhibitions.expenses.index', $ex)], [$edit ? 'تعديل' : 'مصروف جديد']], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fX" method="POST" action="{{ $edit ? route('exhibitions.expenses.update', [$ex, $x]) : route('exhibitions.expenses.store', $ex) }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><div class="xf-g">
      <div class="xf-f"><label>التصنيف <b>*</b></label><select name="category" required><option value="">اختر…</option>@foreach (\App\Models\ExhibitionExpense::CATEGORY_LABELS as $k => $l)<option value="{{ $k }}" @selected((string) $v('category') === (string) $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf-f"><label>تاريخ المصروف <b>*</b></label><input type="text" class="xd" name="expense_date" value="{{ $date }}" required inputmode="numeric"></div>
      <div class="xf-f"><label>المبلغ <b>*</b></label><input type="text" class="xn" name="amount" value="{{ $v('amount') }}" required inputmode="decimal"></div>
      <div class="xf-f"><label>الضريبة (اختياري)</label><input type="text" class="xn" name="tax_amount" value="{{ $v('tax_amount', 0) }}" inputmode="decimal"></div>
      <div class="xf-f"><label>المبلغ المدفوع الآن (اختياري)</label><input type="text" class="xn" name="paid_now" id="pn" value="{{ $v('paid_now', 0) }}" inputmode="decimal"></div>
      <div class="xf-f" id="cw"><label>الصندوق (إلزامي عند الدفع الآن)</label><select name="cash_account_id"><option value="">—</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected((string) $v('cash_account_id') === (string) $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
      <div class="xf-f full"><label>ملاحظات</label><textarea name="notes" maxlength="2000">{{ $v('notes') }}</textarea></div>
    </div><p class="xf-h" style="margin-top:8px">يُحفظ المصروف كمسودة ويترحّل محاسبيًا عند إقفال المعرض.</p></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('DOMContentLoaded',function(){var f=document.getElementById('fX');document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();f.requestSubmit();}else if(e.key==='Escape')location.href=document.getElementById('bBack').href;});});</script>
@endpush
