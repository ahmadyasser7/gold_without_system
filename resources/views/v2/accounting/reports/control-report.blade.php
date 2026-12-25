@extends('v2.layouts.gk')
{{-- V2 · تقرير الرقابة (التصميم المعتمد: شريط ملخص st-sum + كتل/جداول بنمط القوائم). المتغير: $data --}}
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $ub = $data['unbalanced_entry_rows']; $ex = $data['approved_imbalance_exceptions'];
    $score = $data['health_score'];
    $checks = [
        ['صناديق بلا حساب أستاذ', $data['unmapped_cash_accounts'], true],
        ['قيود غير متوازنة', $data['unbalanced_entries'], true],
        ['مستودعات ناقصة حسابات', $data['incomplete_warehouses']->count(), true],
        ['حسابات «مجموعة» عليها ترحيل', $data['posted_group_accounts']->count(), true],
        ['حسابات معطّلة مرتبطة', $data['inactive_linked_accounts']->count(), true],
        ['استثناءات عدم توازن معتمدة', $ex->count(), false],
        ['قيود يدوية مرحّلة', $data['manual_entries_count'], false],
    ];
    $issuesCount = $data['incomplete_warehouses']->count() + $data['posted_group_accounts']->count() + $data['inactive_linked_accounts']->count();
@endphp
@push('head')
@include('v2.parties._css')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#fff!important}
.gk-root .cmp-sub.cr-page,.gk-root #page{margin:0!important;border-radius:0!important;max-width:none!important;flex:1 1 0!important;min-height:0!important;background:#fff!important;display:flex!important;flex-direction:column;padding:0}
.gk-root .cr-body{flex:1 1 0;min-height:0;overflow:auto;background:#fff;padding:8px 10px;display:flex;flex-direction:column;gap:8px}
.gk-root .cr-body .st-blk{flex:none;border-width:1px;border-radius:4px}
.gk-root .st-sum b.bad,.gk-root .st-sum .big.bad b{color:#c4293a}.gk-root .st-sum b.ok,.gk-root .st-sum .big.ok b{color:#16856b}
.gk-root .cr-ok{padding:10px 12px;font-size:13px;color:#16856b}
.gk-root .cr-d{color:#c4293a}
.gk-root .cr-body .lst-grid{width:100%;table-layout:auto!important}.gk-root .cr-body .lst-grid td,.gk-root .cr-body .lst-grid th{white-space:nowrap}.gk-root .cr-body .lst-grid td.w{white-space:normal;width:100%}.gk-root .cr-body .lst-grid td:last-child,.gk-root .cr-body .lst-grid th:last-child{width:1%}
.gk-root .cr-acts{display:flex;gap:4px;justify-content:flex-end}.gk-root .cr-body .cr-acts .ui-btn{height:19px!important;min-height:0!important;padding:0 8px!important;font-size:12px!important;line-height:17px!important;text-decoration:none!important;border-radius:3px!important;display:inline-flex;align-items:center;box-shadow:none;background:#f3f5f8!important;border:1px solid #d5dbe5!important;color:#0b4f6c!important}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,480px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px}.gk-root .vd textarea{width:100%;box-sizing:border-box;height:80px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush
@section('title', 'تقرير الرقابة')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'تقرير الرقابة', 'rnote' => 'سلامة الحسابات '.$score.'٪'])
@endsection
@section('gk_main')
<div class="cmp-sub lst-page cr-page" id="page">
  <div class="st-sum">
    <div class="big {{ $score >= 90 ? 'ok' : 'bad' }}">مؤشر سلامة الحسابات <b class="mono">{{ $score }}٪</b></div>
    @foreach ($checks as [$lbl, $n, $isBad])<div>{{ $lbl }} <b class="mono {{ $isBad ? ($n > 0 ? 'bad' : 'ok') : '' }}">{{ $n }}</b></div>@endforeach
  </div>

  <div class="cr-body">
  <section class="st-blk">
    <div class="st-blk__h"><span>قيود مرحّلة غير متوازنة</span><span class="sp"></span><span class="m">العدد <b class="mono">{{ $ub->count() }}</b></span></div>
    @if ($ub->isEmpty())<div class="cr-ok">لا توجد قيود غير متوازنة ✓</div>
    @else
    <table class="ui-table lst-grid"><thead><tr><th>رقم القيد</th><th>التاريخ</th><th class="w">الوصف</th><th>المصدر</th><th class="is-end">مدين</th><th class="is-end">دائن</th><th class="is-end">الفرق</th><th></th></tr></thead><tbody>
      @foreach ($ub as $e)<tr><td class="mono"><a href="{{ route('accounting.journal-entries.show', $e['id']) }}">{{ $e['entry_no'] }}</a></td><td class="mono">{{ $e['entry_date']->format('Y/m/d') }}</td><td class="w">{{ $e['description'] ?: '—' }}</td><td>{{ $e['source_label'] }}</td><td class="is-end mono">{{ $fmt($e['total_debit']) }}</td><td class="is-end mono">{{ $fmt($e['total_credit']) }}</td><td class="is-end mono cr-d">{{ $fmt($e['difference']) }}</td>
        <td><span class="cr-acts"><a class="ui-btn ui-btn--soft lst-b" href="{{ route('accounting.journal-entries.show', $e['id']) }}">عرض</a>@if ($e['is_manual_entry'])<a class="ui-btn ui-btn--soft lst-b" href="{{ route('accounting.journal-entries.edit', $e['id']) }}">تعديل</a>@endif<button type="button" class="ui-btn ui-btn--soft lst-b js-ex" data-action="{{ route('accounting.journal-entries.imbalance-exception.post', $e['id']) }}" data-no="{{ $e['entry_no'] }}">اعتماد استثناء</button></span></td></tr>@endforeach
    </tbody></table>@endif
  </section>

  @if ($ex->isNotEmpty())
  <section class="st-blk"><div class="st-blk__h"><span>استثناءات عدم التوازن المعتمدة</span><span class="sp"></span><span class="m">العدد <b class="mono">{{ $ex->count() }}</b></span></div>
    <table class="ui-table lst-grid"><thead><tr><th>رقم القيد</th><th>التاريخ</th><th class="w">السبب</th><th class="is-end">الفرق</th><th>اعتمده</th></tr></thead><tbody>
      @foreach ($ex as $e)<tr><td class="mono"><a href="{{ route('accounting.journal-entries.show', $e['id']) }}">{{ $e['entry_no'] }}</a></td><td class="mono">{{ $e['entry_date']->format('Y/m/d') }}</td><td class="w">{{ $e['reason'] }}</td><td class="is-end mono">{{ $fmt($e['difference']) }}</td><td>{{ $e['approved_by'] ?: '—' }} <span class="lst-dim mono">{{ $e['approved_at']?->format('Y/m/d H:i') }}</span></td></tr>@endforeach
    </tbody></table></section>
  @endif

  @if ($issuesCount > 0)
  <section class="st-blk"><div class="st-blk__h"><span>مشاكل إعداد تحتاج معالجة</span><span class="sp"></span><span class="m">العدد <b class="mono">{{ $issuesCount }}</b></span></div>
    <table class="ui-table lst-grid"><thead><tr><th class="w">المشكلة</th><th></th></tr></thead><tbody>
      @foreach ($data['incomplete_warehouses'] as $w)<tr><td class="w">مستودع «{{ $w['name'] }}» ({{ $w['type'] === 'offer' ? 'عرض/أمانة' : 'عادي' }}) ناقص أحد حساباته المطلوبة</td><td><span class="cr-acts"><a class="ui-btn ui-btn--soft lst-b" href="{{ route('warehouses.index', ['edit' => $w['id']]) }}">فتح المستودع</a></span></td></tr>@endforeach
      @foreach ($data['posted_group_accounts'] as $a)<tr><td class="w"><b class="mono">{{ $a['code'] }}</b> {{ $a['name_ar'] }} — حساب مجموعة عليه ترحيل مباشر</td><td><span class="cr-acts"><a class="ui-btn ui-btn--soft lst-b" href="{{ route('accounting.accounts.index') }}">شجرة الحسابات</a></span></td></tr>@endforeach
      @foreach ($data['inactive_linked_accounts'] as $a)<tr><td class="w"><b class="mono">{{ $a['code'] }}</b> {{ $a['name_ar'] }} — حساب معطّل مرتبط بمستودع/صندوق نشط</td><td><span class="cr-acts"><a class="ui-btn ui-btn--soft lst-b" href="{{ route('accounting.accounts.index') }}">شجرة الحسابات</a></span></td></tr>@endforeach
    </tbody></table></section>
  @endif
  </div>
  <div class="st-bar"><span>القيود المرحَّلة فقط · الاستثناء المعتمد يُسجَّل بسببه واسم المعتمد دون إنشاء قيد جديد.</span><span class="sp"></span></div>
</div>

<div class="vd" id="dlgEx" hidden>
  <form method="POST" id="fEx" action="#">@csrf @method('PATCH')
    <h3>اعتماد استثناء عدم توازن — <span class="mono" id="exNo"></span></h3>
    <div class="b"><label style="font-size:12.5px;display:block;margin-bottom:3px">سبب الاعتماد <b style="color:#c4293a">*</b> (10 أحرف على الأقل)</label><textarea name="exception_reason" required minlength="10" maxlength="2000"></textarea><p class="dim" style="margin:6px 0 0">يبقى القيد كما هو ويُسجَّل السبب واسم المعتمد والتاريخ دون إنشاء قيد جديد.</p></div>
    <div class="a"><button class="ui-btn ui-btn--primary" type="submit">تأكيد الاعتماد</button><button class="ui-btn ui-btn--plain" type="button" id="exX">إلغاء <kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
  </form>
</div>
@endsection
@section('gk_keys')<span><kbd dir="ltr">Esc</kbd> إغلاق النافذة</span>@endsection
@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var d = document.getElementById('dlgEx');
  document.querySelectorAll('.js-ex').forEach(function (b) { b.addEventListener('click', function () { document.getElementById('fEx').action = b.dataset.action; document.getElementById('exNo').textContent = b.dataset.no; d.hidden = false; d.querySelector('textarea').focus(); }); });
  document.getElementById('exX').addEventListener('click', function () { d.hidden = true; });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') d.hidden = true; });
});
</script>
@endpush
