{{-- نموذج صندوق/حساب بنكي (إنشاء/تعديل). $ledgerAccounts $cashAccount? --}}
@include('v2.partials._xf')
@php
    $edit = isset($cashAccount); $setting = \App\Models\Setting::current(); $aid = $edit ? (int) $cashAccount->id : 0; $type = old('type', $cashAccount->type ?? 'cash');
@endphp
@section('title', $edit ? 'تعديل صندوق' : 'إضافة صندوق')
@section('gk_bar')
@php ob_start(); @endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('accounting.cash-accounts.index') }}">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><button type="submit" form="fK" class="ui-btn ui-btn--primary fsa-act lst-b">حفظ <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>
@php $acts = ob_get_clean(); @endphp
@include('v2.partials._bar', ['sec' => 'الحسابات', 'secUrl' => route('accounting.cash-accounts.index'), 'crumbs' => [['الصناديق والبنوك', route('accounting.cash-accounts.index')], [$edit ? 'تعديل' : 'جديد']], 'acts' => $acts])
@endsection
@section('gk_main')
<div class="cmp-sub xf-page" id="page">
  @if ($errors->any())<div class="xf-err">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  <form id="fK" method="POST" action="{{ $edit ? route('accounting.cash-accounts.update', $cashAccount) : route('accounting.cash-accounts.store') }}" style="display:contents">@csrf @if ($edit) @method('PUT') @endif
    <section class="xf-card"><h2>بيانات الصندوق</h2><div class="xf-g">
      <div class="xf-f"><label>الاسم <b>*</b></label><input type="text" name="name" required value="{{ old('name', $cashAccount->name ?? '') }}"></div>
      <div class="xf-f"><label>النوع</label><select name="type" id="kt"><option value="cash" @selected($type === 'cash')>نقدي (صندوق)</option><option value="bank" @selected($type === 'bank')>بنكي</option></select></div>
      <div class="xf-f"><label>الحساب المحاسبي المرتبط</label><select name="ledger_account_id"><option value="">— بدون ربط —</option>@foreach ($ledgerAccounts as $la)<option value="{{ $la->id }}" @selected((string) old('ledger_account_id', $cashAccount->ledger_account_id ?? '') === (string) $la->id)>{{ $la->code }} — {{ $la->name_ar }}</option>@endforeach</select><span class="xf-h">يلزم أن يكون حساب أصول مدين، نشطًا، وقابلًا للترحيل.</span></div>
      <div class="xf-f"><label>الرصيد الافتتاحي</label><input type="text" class="xn" inputmode="decimal" name="opening_balance" value="{{ old('opening_balance', $cashAccount->opening_balance ?? 0) }}"></div>
      <div class="xf-f full" id="kflags"><label>الافتراضي عند الدفع (يُحدَّد تلقائيًا في الفواتير)</label>
        <label class="xf-ck" data-for="cash"><input type="checkbox" name="default_for_cash" value="1" @checked(old('default_for_cash', $aid && (int) $setting->default_cash_account_id === $aid))> افتراضي للدفع نقدًا</label>
        <label class="xf-ck" data-for="bank"><input type="checkbox" name="default_for_card" value="1" @checked(old('default_for_card', $aid && (int) $setting->default_card_account_id === $aid))> افتراضي للدفع بالشبكة</label>
        <label class="xf-ck" data-for="bank"><input type="checkbox" name="default_for_transfer" value="1" @checked(old('default_for_transfer', $aid && (int) $setting->default_transfer_account_id === $aid))> افتراضي للتحويل البنكي</label></div>
      @if ($edit)<label class="xf-ck full"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $cashAccount->is_active))> مفعّل</label>@endif</div></section>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span><span><kbd dir="ltr">Esc</kbd> إلغاء</span>@endsection
@push('v2_scripts')
<script>document.addEventListener('DOMContentLoaded', function () { var t = document.getElementById('kt'), b = document.getElementById('kflags');
  function s() { var c = t.value === 'cash'; b.querySelectorAll('[data-for]').forEach(function (l) { var show = (l.dataset.for === 'cash') === c; l.hidden = !show; if (!show) l.querySelector('input').checked = false; }); } t.addEventListener('change', s); s();
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); document.getElementById('fK').requestSubmit(); } else if (e.key === 'Escape' && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) location.href = document.getElementById('bBack').href; }); });</script>
@endpush
