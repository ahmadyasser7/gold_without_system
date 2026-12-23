{{-- V2 · ملف العميل / المورد (قالب واحد بمعامل $partyType) — من docs/design-proposals/customers-suppliers/customer-show و supplier-show
     بيانات PartyProfileService. التبويبات روابط ?tab= (خادمية) لكل منها جدول وعدّاد. لا زر دمج (قرار المالك). --}}
@php
    $isC = $partyType === 'customer';
    $pfx = $isC ? 'customers' : 'suppliers';
    $p = $isC ? $customer : $supplier;
    $N = $isC ? 'العميل' : 'المورد';
    $fmt = fn ($n) => number_format((float) $n, 2);
    $dir = $isC ? ['عليه', 'له'] : ['له', 'عليه'];
    $balTxt = abs($balance) < 0.005 ? 'صفر' : ($balance > 0 ? $dir[0] : $dir[1]);
    $code = ($isC ? 'CU-' : 'SU-').str_pad((string) $p->number, 4, '0', STR_PAD_LEFT);
    $canEdit = current_employee_can_route($pfx.'.edit');
    $canArchive = current_employee_can_route($pfx.'.destroy');
    $stRoute = $isC ? 'customer-statement' : 'supplier-statement';
    $stParam = $isC ? 'customer_id' : 'supplier_id';
    $tabUrl = fn ($t, $extra = []) => route($pfx.'.show', [$isC ? 'customer' : 'supplier' => $p->id, 'tab' => $t === 'sum' ? null : $t] + $extra);
    $levels = ['none' => ['سليم', 'ok'], 'low' => ['منخفض', 'ok'], 'medium' => ['متوسط', 'w'], 'high' => ['مرتفع', 'b']];
    $buckets = $aging['buckets'];
    $ageTotal = max(array_sum($buckets), 0.0001);
@endphp

@push('head')
@include('v2.parties._css')
@endpush

@section('title', 'ملف '.$N)

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#0b7285" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="العملاء والموردين"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 4h18v11H3z M8 20h8 M12 15v5 M7 9h6"></path></svg><span>العملاء والموردين</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route($pfx.'.index') }}" class="cmp-bar__sec" style="font-weight:500">{{ $isC ? 'العملاء' : 'الموردون' }}</a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="#" class="cmp-bar__page" aria-current="page">{{ $p->name }}</a><span class="ui-chip ui-chip--done" style="margin-inline-start:8px"><span class="ui-chip__dot"></span>نشط</span>
    <div class="cmp-bar__tools" id="cmp-bar-tools"><div class="cbt cbt--page"><div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">ملف {{ $N }}</span></h1></div><span class="cbt__sp"></span>
      <div class="ui-page-header__actions cbt__acts" id="bar">
        @if ($isC && current_employee_can_route('accounting.receipt-vouchers.index'))<a href="{{ route('accounting.receipt-vouchers.index') }}" class="ui-btn ui-btn--primary fsa-act lst-b">سند قبض جديد</a>@endif
        @if (! $isC && current_employee_can_route('accounting.payment-vouchers.index'))<a href="{{ route('accounting.payment-vouchers.index') }}" class="ui-btn ui-btn--primary fsa-act lst-b">سند صرف جديد</a>@endif
        @if (current_employee_can_route($stRoute))<a href="{{ route($stRoute, [$stParam => [$p->id]]) }}" class="ui-btn ui-btn--soft fsa-act lst-b">كشف الحساب</a>@endif
        @if (current_employee_can_route($stRoute.'.print'))<a href="{{ route($stRoute.'.print', [$stParam => [$p->id]]) }}" target="_blank" class="ui-btn ui-btn--soft fsa-act lst-b">طباعة الكشف</a>@endif
        @if ($canEdit)<a href="{{ route($pfx.'.edit', $p->id) }}" class="ui-btn ui-btn--soft fsa-act lst-b" id="bEdit">تعديل <kbd class="dv-k" dir="ltr">F3</kbd></a>@endif
        @if ($canArchive)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bArch">أرشفة</button>@endif
      </div></div></div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page" style="background:#f0f0f0">
 <div class="cp">
  <aside class="cp-side">
   <div class="cp-card"><div class="cp-id"><div class="cp-av">{{ mb_substr($p->name, 0, 1) }}</div><div><b>{{ $p->name }}</b><span class="mono">{{ $code }}@if ($p->accountingAccount) · {{ $p->accountingAccount->code }}@endif</span></div></div></div>
   <div class="cp-card"><h3>رصيد {{ $N }}</h3>
     <div class="cp-bal"><div style="display:flex;justify-content:space-between;font-size:12px"><span>{{ $isC ? 'العميل مدين' : 'الشركة مدينة للمورد' }}</span><span class="mono">{{ $p->accountingAccount?->code }}</span></div>
       <div class="n mono">{{ $fmt(abs($balance)) }}</div><p>ر.س {{ $balTxt }}</p></div></div>
   <div class="cp-card"><h3>بيانات {{ $N }}</h3>
     <div class="cp-kv"><span>الجوال</span><b class="mono" dir="ltr">{{ $p->phone ?: '—' }}</b></div>
     <div class="cp-kv"><span>الرقم الضريبي</span><b class="mono">{{ $p->tax_number ?: '—' }}</b></div>
     <div class="cp-kv"><span>السجل التجاري</span><b class="mono">{{ $p->commercial_register ?: '—' }}</b></div>
     <div class="cp-kv"><span>العنوان</span><b>{{ collect([$p->city, $p->district, $p->street])->filter()->implode(' — ') ?: ($p->address ?: '—') }}</b></div>
     <div class="cp-kv"><span>البريد</span><b class="mono">{{ $p->email ?: '—' }}</b></div>
     @if ($isC && $parent)<div class="cp-kv"><span>العميل الرئيسي</span><a class="lst-no" href="{{ route('customers.show', $parent->id) }}">{{ $parent->name }}</a></div>@endif
     @if ($isC && $children->count())<div class="cp-kv"><span>الفروع</span><b>{{ $children->count() }}</b></div>@endif
     @unless ($isC)<div class="cp-kv"><span>أيام السداد</span><b class="mono">{{ $p->payment_days ?? '—' }}</b></div>@endunless
   </div>
   <div class="cp-card"><h3>الحساب في الشجرة</h3><div class="cp-pad" style="font-size:12.5px">
     @if ($p->accountingAccount)<div><b class="mono">{{ $p->accountingAccount->code }}</b> <span class="lst-dim">({{ $isC ? 'مدين: تحت 1203' : 'دائن: تحت 2201' }})</span></div>@endif
     @if ($isC && $p->payableAccountingAccount)<div><b class="mono">{{ $p->payableAccountingAccount->code }}</b> <span class="lst-dim">(دائن: تحت 2203)</span></div>@endif
     @if (! $p->accountingAccount && ! ($isC && $p->payableAccountingAccount))<span class="lst-dim">لا يوجد حساب بعد</span>@endif
     <p class="lst-dim" style="margin:6px 0 0">حسابات فرعية آلية يُحدَّث رصيدها من السندات المرحَّلة ولا يُقيَّد عليها يدويًا.</p></div></div>
   @if ($isC)
   <div class="cp-card"><h3>حد الائتمان</h3><div class="cp-pad">
     @if ($limit)
       <div class="cp-bar" style="margin:4px 0"><span style="width:{{ min(100, max(0, $balance / $limit * 100)) }}%;background:{{ $overLimit ? '#c4293a' : '#0b7285' }}"></span></div>
       <div class="cp-kv"><span>المستخدم</span><b class="mono">{{ $fmt(max($balance, 0)) }}</b></div><div class="cp-kv"><span>الحد</span><b class="mono">{{ $fmt($limit) }}</b></div>
       @if ($overLimit)<span class="cp-over">متجاوز</span>@endif
     @else<span class="lst-dim">بلا حد ائتمان</span>@endif
     @if ($p->credit_days)<div class="cp-kv"><span>أيام الائتمان</span><b class="mono">{{ $p->credit_days }}</b></div>@endif
   </div></div>
   @endif
  </aside>

  <div class="cp-main">
   @if ($isC && $overLimit)<div class="cp-warn">⚠ تجاوز العميل حد الائتمان: الرصيد {{ $fmt($balance) }} ر.س مقابل حد {{ $fmt($limit) }}. تنبيه فقط ولا يمنع إنشاء الفواتير.</div>@endif
   <div class="cp-card cp-kpi">
     <div><small>الرصيد الحالي</small><b class="mono">{{ $fmt(abs($balance)) }} <span class="lst-dim" style="font-size:12px">{{ $balTxt }}</span></b><em>ر.س · بعد آخر قيد مرحَّل</em></div>
     @if ($isC)
       <div><small>إجمالي المدين</small><b class="mono">{{ $fmt($st['debit']) }}</b><em>ر.س · خلال الفترة</em></div>
       <div><small>إجمالي الدائن</small><b class="mono">{{ $fmt($st['credit']) }}</b><em>ر.س · خلال الفترة</em></div>
       <div><small>فواتير بيع مرحَّلة</small><b class="mono">{{ $invoiceCount }}</b><em>إجمالي المبيعات {{ $fmt($totalSales) }}</em></div>
       <div><small>آخر نشاط</small><b class="mono">{{ $lastActivity ? str_replace('-', '/', $lastActivity) : '—' }}</b><em>آخر قيد مرحَّل</em></div>
     @else
       <div><small>إجمالي المدين</small><b class="mono">{{ $fmt($totalDebit) }}</b><em>ر.س · كل الفترات</em></div>
       <div><small>إجمالي الدائن</small><b class="mono">{{ $fmt($totalCredit) }}</b><em>ر.س · كل الفترات</em></div>
       <div><small>آخر سند صرف</small><b class="mono">{{ $lastPayment ? $fmt($lastPayment['debit']) : '—' }}</b><em>{{ $lastPayment ? str_replace('-', '/', (string) $lastPayment['date']).' · '.$lastPayment['ref_no'] : 'لا يوجد' }}</em></div>
     @endif
   </div>
   <div class="cp-card"><h3>أعمار الذمة{{ $isC ? '' : ' الدائنة' }} (أيام منذ الحركة) <span class="lst-dim" style="font-weight:400">· الإجمالي {{ $fmt(max($balance, 0)) }} ر.س</span></h3>
     <div class="cp-bar">@foreach (['#0b7285', '#d9a400', '#f08c00', '#c4293a'] as $i => $col)<span style="width:{{ array_values($buckets)[$i] / $ageTotal * 100 }}%;background:{{ $col }}"></span>@endforeach</div>
     <div class="cp-age">@foreach ($buckets as $lbl => $amt)<div><span class="lst-dim">{{ $lbl }}</span><b class="mono">{{ $fmt($amt) }}</b><span class="p">{{ $balance > 0 ? round($amt / $ageTotal * 100) : 0 }}%</span></div>@endforeach<div></div></div></div>

   <div class="cp-card">
    <div class="cp-tabs" role="tablist">@foreach ($tabs as $k => $l)<a href="{{ $tabUrl($k) }}" role="tab" class="cp-tab{{ $tab === $k ? ' on' : '' }}" style="padding:7px 14px;font-size:12.5px;border-inline-end:1px solid var(--c-line);color:{{ $tab === $k ? '#0b7285' : 'var(--c-muted)' }};{{ $tab === $k ? 'background:#fff;font-weight:600;box-shadow:inset 0 -2px #0b7285;' : '' }}">{{ $l }}@if (isset($counts[$k]))<b>{{ $counts[$k] }}</b>@endif</a>@endforeach</div>
    <div class="cp-t">
    @if ($tab === 'sum' || $tab === 'st')
      @if ($tab === 'st')
      <form method="GET" class="st-flt" style="border-bottom:1px solid var(--c-line)">
        <input type="hidden" name="tab" value="st"><label class="st-per">من <input class="ui-input ui-input--soft mono" name="from" value="{{ str_replace('-', '/', (string) $from) }}" placeholder="YYYY/MM/DD" dir="ltr"></label>
        <label class="st-per">إلى <input class="ui-input ui-input--soft mono" name="to" value="{{ str_replace('-', '/', (string) $to) }}" placeholder="YYYY/MM/DD" dir="ltr"></label>
        <button class="ui-btn ui-btn--soft" type="submit">عرض</button>@if ($from || $to)<a class="ui-btn ui-btn--plain" href="{{ $tabUrl('st') }}">إعادة التعيين</a>@endif
      </form>
      @endif
      @php $rows = $tab === 'sum' ? $st['rows']->slice(-5)->values() : $st['rows']; @endphp
      <table class="ui-table lst-grid"><thead><tr><th>التاريخ</th><th>المستند</th><th>النوع</th><th class="w">البيان</th><th class="is-end">مدين</th><th class="is-end">دائن</th><th class="is-end">الرصيد (ر.س)</th></tr></thead><tbody>
        @if ($tab === 'st' && $from)<tr class="st-op"><td colspan="6">رصيد مُرحَّل من فترة سابقة</td><td class="is-end mono">{{ $fmt(abs($st['opening'])) }} <span class="lst-dim">{{ abs($st['opening']) < 0.005 ? '' : ($st['opening'] > 0 ? $dir[0] : $dir[1]) }}</span></td></tr>@endif
        @forelse ($rows as $r)
          <tr><td class="mono">{{ str_replace('-', '/', (string) $r['date']) }}</td><td class="mono">{{ $r['ref_no'] }}</td><td>{{ $r['type'] }}</td><td class="w">{{ $r['note'] }}</td>
            <td class="is-end mono">{{ $r['debit'] > 0 ? $fmt($r['debit']) : '—' }}</td><td class="is-end mono">{{ $r['credit'] > 0 ? $fmt($r['credit']) : '—' }}</td>
            <td class="is-end mono">{{ $fmt(abs($r['running'])) }} <span class="lst-dim">{{ abs($r['running']) < 0.005 ? '' : ($r['running'] > 0 ? $dir[0] : $dir[1]) }}</span></td></tr>
        @empty<tr><td colspan="7" class="st-empty">لا توجد حركات{{ $from || $to ? ' في هذه الفترة' : '' }}.</td></tr>@endforelse
        @if ($rows->count())<tr class="lst-foot-row"><td colspan="4"><b>إجمالي الحركات المعروضة ({{ $rows->count() }})</b></td><td class="is-end mono">{{ $fmt($rows->sum('debit')) }}</td><td class="is-end mono">{{ $fmt($rows->sum('credit')) }}</td><td class="is-end mono">{{ $fmt(abs($st['closing'])) }}</td></tr>@endif
      </tbody></table>
      <div class="cp-note">ⓘ الكشف من القيود المرحَّلة فقط. السند الملغى يظهر هو وقيد عكسه معًا للشفافية، والمسودات لا تظهر.</div>

    @elseif ($tab === 'inv')
      <table class="ui-table lst-grid"><thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>التسديد</th><th>الحالة</th><th class="is-end">الإجمالي (ر.س)</th></tr></thead><tbody>
      @forelse ($invoices as $inv)<tr><td><a class="lst-no mono" href="{{ route('purchase-invoices.show', $inv) }}">{{ $inv->invoice_no }}</a></td><td class="mono">{{ $inv->invoice_date?->format('Y/m/d') }}</td><td>{{ $inv->payment_timing === 'immediate' ? 'فوري' : 'آجل' }}</td><td>{{ ['draft' => 'مسودة', 'posted' => 'مرحَّلة', 'canceled' => 'ملغاة'][$inv->status] ?? $inv->status }}</td><td class="is-end mono">{{ $fmt($inv->total) }}</td></tr>
      @empty<tr><td colspan="5" class="st-empty">لا توجد فواتير شراء لهذا المورد.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'dep')
      <table class="ui-table lst-grid"><thead><tr><th>رقم الحجز</th><th>القطعة</th><th>الحالة</th><th>ينتهي</th><th class="is-end">السعر المتفق</th><th class="is-end">العربون</th></tr></thead><tbody>
      @forelse ($reservations as $r)<tr><td><a class="lst-no mono" href="{{ route('customer-reservations.show', $r) }}">{{ $r->reservation_no }}</a></td><td>{{ $r->jewelryItem?->item_code }} {{ $r->jewelryItem?->name }}</td><td>{{ ['active' => 'نشط', 'partially_refunded' => 'مسترد جزئيًا', 'purchased' => 'تم الشراء', 'refunded' => 'مسترد'][$r->status] ?? $r->status }}</td><td class="mono">{{ $r->expires_at?->format('Y/m/d') ?? '—' }}</td><td class="is-end mono">{{ $fmt($r->agreed_price) }}</td><td class="is-end mono">{{ $fmt($r->deposit_amount) }}</td></tr>
      @empty<tr><td colspan="6" class="st-empty">لا توجد حجوزات عربون.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'pv')
      <table class="ui-table lst-grid"><thead><tr><th>رقم السند</th><th>التاريخ</th><th>الحالة</th><th class="is-end">المبلغ (ر.س)</th></tr></thead><tbody>
      @forelse ($payouts as $o)<tr><td><a class="lst-no mono" href="{{ route('customer-payouts.show', $o) }}">{{ $o->payout_no }}</a></td><td class="mono">{{ $o->payout_date?->format('Y/m/d') }}</td><td>{{ ['draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى'][$o->status] ?? $o->status }}</td><td class="is-end mono">{{ $fmt($o->total_amount) }}</td></tr>
      @empty<tr><td colspan="4" class="st-empty">لا توجد سندات صرف.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'due')
      <table class="ui-table lst-grid"><thead><tr><th>القطعة</th><th>السند</th><th>حالة الصرف</th><th class="is-end">المستحق (ر.س)</th></tr></thead><tbody>
      @forelse ($dues as $d)<tr><td class="mono">{{ $d['item']->item_code }} <span class="lst-dim">{{ $d['item']->name }}</span></td><td class="mono">{{ $d['voucher_no'] ?? ($d['voucher']->voucher_no ?? '—') }}</td><td>{{ ($d['payout_status'] ?? '') === 'partial' ? 'جزئي' : 'غير مصروف' }}</td><td class="is-end mono">{{ $fmt($d['due']) }}</td></tr>
      @empty<tr><td colspan="4" class="st-empty">لا توجد قطع مستحقة الدفع.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'items')
      <table class="ui-table lst-grid"><thead><tr><th>التاريخ</th><th>المستند</th><th>الكود</th><th class="w">الاسم</th><th>العيار</th><th class="is-end">الوزن (جم)</th><th class="is-end">التكلفة</th><th>الحالة</th></tr></thead><tbody>
      @forelse ($itemRows as $r)<tr><td class="mono">{{ $r['date'] ? str_replace('-', '/', substr((string) $r['date'], 0, 10)) : '—' }}</td><td>{{ $r['doc_type'] }} <span class="mono">{{ $r['doc_no'] }}</span></td><td class="mono">{{ $r['item_code'] }}</td><td class="w">{{ $r['item_name'] }}</td><td class="mono">{{ $r['karat'] }}</td><td class="is-end mono">{{ number_format((float) $r['weight_g'], 3) }}</td><td class="is-end mono">{{ $fmt($r['cost']) }}</td><td>{{ \App\Services\CustomerItemsStatementService::STATUS_LABELS[$r['current_status']] ?? '—' }}</td></tr>
      @empty<tr><td colspan="8" class="st-empty">لا توجد قطع مسجلة باسم العميل.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'kyc')
      <div class="cp-form">@php $kv = [['نوع الوثيقة', \App\Support\IdentityTypes::LABELS[$p->identity_type] ?? '—'], ['رقم الوثيقة', $p->identity_number ?: '—'], ['انتهاء الوثيقة', $p->identity_expiry_date?->format('Y/m/d') ?? '—'], ['الجنسية', $p->nationalityCountry?->country_name_ar ?? '—'], ['بلد الإقامة', $p->residenceCountry?->country_name_ar ?? '—'], ['المهنة', $p->profession ?: '—'], ['شخص سياسي مكشوف', $p->is_pep ? 'نعم' : 'لا']]; @endphp
        @foreach ($kv as [$l, $val])<div><label>{{ $l }}</label><div>{{ $val }}</div></div>@endforeach</div>
      <div class="cp-pad"><span class="lst-dim">المستوى العام:</span> <span class="cp-lvl">{{ $levels[$overallRisk][0] ?? $overallRisk }}</span>@if ($p->risk_note)<p style="font-size:12.5px">{{ $p->risk_note }}</p>@endif</div>
      <div class="cp-rk">@foreach ($indicators as $ind)<div><span class="d {{ $levels[$ind['level']][1] ?? 'ok' }}"></span><b>{{ $ind['label'] }}</b> <span class="lst-dim">{{ $ind['detail'] ?? '' }}</span></div>@endforeach</div>
      @if ($canEdit)<div class="cp-pad"><a class="ui-btn ui-btn--soft" href="{{ route('customers.edit', $p->id) }}">تعديل بيانات الهوية</a></div>@endif

    @elseif ($tab === 'sanc')
      <table class="ui-table lst-grid"><thead><tr><th class="w">الاسم المطابق</th><th>القائمة</th><th class="is-end">التشابه</th><th>الحالة</th><th></th></tr></thead><tbody>
      @forelse ($sanctions as $s)<tr><td class="w">{{ $s->matched_name }}</td><td>{{ $s->sanctionsListEntry?->source ?? '—' }}</td><td class="is-end mono">{{ round((float) $s->similarity_score * ((float) $s->similarity_score <= 1 ? 100 : 1)) }}%</td>
        <td>{{ ['needs_review' => 'بحاجة لمراجعة', 'confirmed' => 'تطابق مؤكَّد', 'dismissed' => 'ليس تطابقًا'][$s->status] ?? $s->status }}</td>
        <td>@if ($s->status === 'needs_review' && current_employee_can_route('customers.sanctions-results.review'))<form method="POST" action="{{ route('customers.sanctions-results.review', [$p->id, $s->id]) }}" style="display:flex;gap:4px">@csrf<button class="ui-btn ui-btn--soft" name="status" value="confirmed">تأكيد</button><button class="ui-btn ui-btn--plain" name="status" value="dismissed">استبعاد</button></form>@endif</td></tr>
      @empty<tr><td colspan="5" class="st-empty">لا توجد نتائج فحص عقوبات.</td></tr>@endforelse</tbody></table>

    @elseif ($tab === 'nt')
      @if (current_employee_can_route($pfx.'.comment'))
      <form method="POST" action="{{ route($pfx.'.comment', $p->id) }}" class="cp-pad" style="display:flex;gap:8px">@csrf<textarea name="body" required maxlength="2000" class="ui-input ui-input--soft" style="flex:1;height:54px" placeholder="أضف ملاحظة…"></textarea><button class="ui-btn ui-btn--primary" type="submit">إضافة</button></form>@endif
      @if ($p->notes)<div class="cp-nt"><b>ملاحظات عامة</b><br>{{ $p->notes }}</div>@endif
      @forelse ($comments as $c)<div class="cp-nt">{{ $c->body }}<small>{{ $c->employee?->name ?? '—' }} · {{ $c->created_at?->format('Y/m/d H:i') }}</small></div>
      @empty<div class="st-empty">لا توجد ملاحظات.</div>@endforelse
    @endif
    </div>
   </div>
  </div>
 </div>
</div>
@endsection

@section('gk_keys')
  @if ($canEdit)<span><kbd dir="ltr">F3</kbd> تعديل</span>@endif
  <span><kbd dir="ltr">Alt+←/→</kbd> التبويبات</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع للقائمة</span>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s) { return document.querySelector(s); }, CSRF = @json(csrf_token());
  @if (session('status')) GkUi.toast(@json(session('status')), 2600); @endif
  @if (session('error')) GkUi.toast(@json(session('error')), 3200); @endif
  try { var pt = sessionStorage.getItem('lst.toast'); if (pt) { sessionStorage.removeItem('lst.toast'); GkUi.toast(pt, 2600); } } catch (e) {}
  var arch = $('#bArch');
  if (arch) arch.addEventListener('click', async function () {
    var ok = await GkUi.confirm('سيُؤرشف {{ $N }} «{{ addslashes($p->name) }}» ويختفي من القوائم ويمكن استرجاعه. متابعة؟', 'أرشفة'); if (!ok) return;
    var r = await fetch(@json(route($pfx.'.destroy', $p->id)), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: new URLSearchParams({ _method: 'DELETE', _token: CSRF }), credentials: 'same-origin' });
    if (r.ok) { try { sessionStorage.setItem('lst.toast', 'أُرشف {{ $N }}'); } catch (e) {} location.href = @json(route($pfx.'.index')); } else GkUi.toast('تعذّرت الأرشفة');
  });
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () { if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); }); if (i >= 0) l.splice(i, 1); else l.push({ url: V2.currentUrl(), title: @json($p->name) }); V2.save('v2.fav.' + V2.ws, l); paintFav(); });
  paintFav();
  var tabs = [].slice.call(document.querySelectorAll('.cp-tab')), cur = tabs.findIndex(function (t) { return t.classList.contains('on'); });
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || (window.GkUi && GkUi.dialogOpen())) return;
    var t = e.target; if (t && t.matches && t.matches('input,textarea,select')) return;
    if (e.code === 'F3' && $('#bEdit')) { e.preventDefault(); location.href = $('#bEdit').href; }
    else if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) { e.preventDefault(); var n = cur + (e.key === 'ArrowLeft' ? 1 : -1); if (tabs[n]) location.href = tabs[n].href; }
    else if (e.key === 'Escape') location.href = @json(route($pfx.'.index'));
  });
});
</script>
@endpush
