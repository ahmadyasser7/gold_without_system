@extends('v2.layouts.gk')
{{-- V2 · مصروف معرض. $exhibition $expense $cashAccounts --}}
@php
    $ex = $exhibition; $x = $expense; $f = fn ($n) => number_format((float) $n, 2);
    $st = ['draft' => ['مسودة', 'wait'], 'posted' => ['مُرحّل', 'done'], 'canceled' => ['ملغى', 'alert']][$x->status];
    $pst = ['unpaid' => ['غير مسدد', 'alert'], 'partial' => ['مسدد جزئيًا', 'wait'], 'paid' => ['مسدد بالكامل', 'done']][$x->payment_status];
    $chip = fn ($t, $c) => '<span class="ui-chip ui-chip--'.$c.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.$t.'</span>';
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.expenses.index', $ex) }}">المصاريف <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($x->status === 'draft')
  @if (current_employee_can_route('exhibitions.expenses.edit'))<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.expenses.edit', [$ex, $x]) }}">تعديل</a>@endif
  @if (current_employee_can_route('exhibitions.expenses.cancel'))<form method="POST" action="{{ route('exhibitions.expenses.cancel', [$ex, $x]) }}" data-confirm="إلغاء هذا المصروف؟" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--soft fsa-act lst-b">إلغاء المصروف</button></form>@endif
@endif
@php
    $acts = ob_get_clean();
    $info = $chip($st[0], $st[1]).$chip($pst[0], $pst[1]).'<span class="mono">'.$x->expense_date->format('Y/m/d').'</span><span>الحساب: <b>'.e($x->account->code.' — '.$x->account->name_ar).'</b></span><span>الصندوق: '.e($x->cashAccount->name ?? '—').'</span><span>أنشأه: '.e($x->createdBy->name ?? '—').'</span>'.($x->status === 'draft' ? '<span style="color:#667">يترحّل محاسبيًا تلقائيًا عند إقفال المعرض</span>' : '').($x->notes ? '<span>'.e($x->notes).'</span>' : '');
    $tables = [];
    if ($x->payments->isNotEmpty()) { $tables[] = ['t' => 'سجل الدفعات', 'cols' => [['l' => 'التاريخ'], ['l' => 'الصندوق'], ['l' => 'المبلغ', 'e' => 1]], 'rows' => $x->payments->map(fn ($p) => [$p->payment_date->format('Y/m/d'), e($p->cashAccount->name), $f($p->amount)])->all()]; }
    if ($x->journalEntry) { $tables[] = ['t' => 'القيد المحاسبي '.$x->journalEntry->entry_no, 'cols' => [['l' => 'الحساب'], ['l' => 'مدين', 'e' => 1], ['l' => 'دائن', 'e' => 1]], 'rows' => $x->journalEntry->lines->map(fn ($j) => [e($j->account->code.' — '.$j->account->name_ar), $j->debit > 0 ? $f($j->debit) : '—', $j->credit > 0 ? $f($j->credit) : '—'])->all()]; }
    ob_start();
@endphp
@if ($x->status === 'posted' && $x->remaining() > 0)
<form method="POST" action="{{ route('exhibitions.expenses.add-payment', [$ex, $x]) }}" class="xf-card">@csrf<h2>تسديد دفعة إضافية</h2>
  <div class="xf-g">
    <div class="xf-f"><label>تاريخ الدفعة <b>*</b></label><input type="text" class="xd" name="payment_date" value="{{ now()->format('Y/m/d') }}" required inputmode="numeric"></div>
    <div class="xf-f"><label>المبلغ (المتبقي {{ $f($x->remaining()) }}) <b>*</b></label><input type="text" class="xn" name="amount" required inputmode="decimal"></div>
    <div class="xf-f"><label>الصندوق <b>*</b></label><select name="cash_account_id" required><option value="">اختر صندوقًا…</option>@foreach ($cashAccounts as $ca)<option value="{{ $ca->id }}" @selected((string) old('cash_account_id') === (string) $ca->id)>{{ $ca->name }}</option>@endforeach</select></div>
  </div><div class="xf-act"><button class="ui-btn ui-btn--primary" type="submit">تسجيل الدفعة</button></div></form>
@endif
@php $extra = ob_get_clean(); @endphp
@include('v2.partials._doc', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'مصروف '.$x->categoryLabel(),
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['المصاريف', route('exhibitions.expenses.index', $ex)], [$x->categoryLabel()]],
    'acts' => $acts, 'info' => $info, 'kpis' => [['المبلغ', $f($x->amount)], ['الضريبة', $f($x->tax_amount)], ['الإجمالي', $f($x->total())], ['المتبقي', $f($x->remaining()), $x->remaining() > 0 ? '' : 'ok']], 'tables' => $tables, 'extra' => $extra,
])
