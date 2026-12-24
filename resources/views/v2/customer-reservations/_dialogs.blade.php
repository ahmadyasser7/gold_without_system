{{-- حوارات إجراءات الحجز: تمديد/دفعة/استرداد. $r $canAct $remPrice $remDep $cashAccounts --}}
@if ($canAct)
<style>.gk-root .rd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:none;place-items:center}.gk-root .rd>form{background:#fff;border-radius:6px;width:min(94%,480px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .rd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .rd .xf-g{padding:12px 16px;grid-template-columns:1fr 1fr}.gk-root .rd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>
<div class="rd" id="rd-extend"><form method="POST" action="{{ route('customer-reservations.extend', $r) }}">@csrf @method('PATCH')<h3>تمديد الحجز</h3>
  <div class="xf-g"><div class="xf-f full"><label>التاريخ والوقت الجديدان <b>*</b></label><input type="datetime-local" name="expires_at" required value="{{ old('expires_at', $r->expires_at->format('Y-m-d\TH:i')) }}"></div></div>
  <div class="a"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">حفظ التمديد</button><button class="ui-btn ui-btn--plain fsa-act lst-b" type="button" data-x>إلغاء</button></div></form></div>
@if ($remPrice > 0)
<div class="rd" id="rd-payment"><form method="POST" action="{{ route('customer-reservations.payments.store', $r) }}" data-confirm="سيتم إنشاء سند قبض مستقل مُرحّل لهذه الدفعة. هل تريد المتابعة؟">@csrf<input type="hidden" name="_panel" value="payment"><h3>إضافة دفعة — المتبقي {{ number_format($remPrice, 2) }} ر.س</h3>
  <div class="xf-g"><div class="xf-f"><label>مبلغ الدفعة <b>*</b></label><input type="text" class="xn" inputmode="decimal" name="amount" required placeholder="حتى {{ number_format($remPrice, 2) }}" value="{{ old('_panel') === 'payment' ? old('amount') : '' }}"></div>
    <div class="xf-f"><label>الحساب المستلم <b>*</b></label><select name="cash_account_id" required>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}" @selected((string) old('cash_account_id') === (string) $a->id)>{{ $a->name }}</option>@endforeach</select></div>
    <div class="xf-f"><label>طريقة الدفع</label><select name="method"><option value="cash">نقدًا</option><option value="transfer">تحويل بنكي</option><option value="card">شبكة</option></select></div>
    <div class="xf-f"><label>ملاحظة</label><input type="text" name="notes" value="{{ old('_panel') === 'payment' ? old('notes') : '' }}"></div></div>
  <div class="a"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">حفظ الدفعة وإنشاء سند قبض</button><button class="ui-btn ui-btn--plain fsa-act lst-b" type="button" data-x>إلغاء</button></div></form></div>
@endif
@if ($r->refundable && $remDep > 0)
<div class="rd" id="rd-refund"><form method="POST" action="{{ route('customer-reservations.refund', $r) }}" data-confirm="سيتم إنشاء سند صرف مُرحّل. هل تريد المتابعة؟">@csrf @method('PATCH')<h3>استرداد العربون — المتاح {{ number_format($remDep, 2) }} ر.س</h3>
  <div class="xf-g"><div class="xf-f"><label>مبلغ الاسترداد <b>*</b></label><input type="text" class="xn" inputmode="decimal" name="amount" required value="{{ old('amount', $remDep) }}"></div>
    <div class="xf-f"><label>الحساب المالي <b>*</b></label><select name="cash_account_id" required>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}" @selected((string) old('cash_account_id') === (string) $a->id)>{{ $a->name }}</option>@endforeach</select></div>
    <div class="xf-f"><label>طريقة الاسترداد</label><select name="method"><option value="cash">نقدًا</option><option value="transfer">تحويل بنكي</option><option value="card">شبكة</option></select></div>
    <div class="xf-f"><label>السبب</label><input type="text" name="reason" value="{{ old('reason') }}" placeholder="مثال: طلب العميل"></div></div>
  <div class="a"><button class="ui-btn ui-btn--primary fsa-act lst-b" type="submit">استرداد وإنشاء سند صرف</button><button class="ui-btn ui-btn--plain fsa-act lst-b" type="button" data-x>إلغاء</button></div></form></div>
@endif
<script>document.addEventListener('DOMContentLoaded',function(){var ds=[].slice.call(document.querySelectorAll('.rd'));function c(){ds.forEach(function(d){d.style.display='none'})}
document.querySelectorAll('[data-dlg]').forEach(function(b){b.addEventListener('click',function(){c();var d=document.getElementById('rd-'+b.dataset.dlg);if(d)d.style.display='grid'})});
ds.forEach(function(d){d.addEventListener('click',function(e){if(e.target===d)c()});d.querySelectorAll('[data-x]').forEach(function(x){x.addEventListener('click',c)});var f=d.querySelector('form[data-confirm]');if(f)f.addEventListener('submit',function(e){if(!confirm(f.dataset.confirm))e.preventDefault()})});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&ds.some(function(d){return d.style.display==='grid'})){e.stopImmediatePropagation();c()}},true);
@if (old('_panel') === 'payment' && $errors->any()) var p=document.getElementById('rd-payment'); if(p)p.style.display='grid'; @endif});</script>
@endif
