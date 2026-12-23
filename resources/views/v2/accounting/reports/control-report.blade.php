@extends('v2.layouts.gk')
{{-- V2 · تقرير الرقابة. المتغير: $data --}}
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
@endphp
@include('v2.accounting.reports._rcss')
@push('head')
<style>.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,480px);box-shadow:0 12px 40px rgba(0,0,0,.2)}.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}.gk-root .vd .b{padding:12px 16px}.gk-root .vd textarea{width:100%;box-sizing:border-box;height:80px;border:1px solid #c9d2e0;border-radius:3px;padding:6px 8px;font:inherit;font-size:13px}.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}</style>
@endpush
@section('title', 'تقرير الرقابة')
@section('gk_bar')
@include('v2.accounting.reports._rbar', ['rtitle' => 'تقرير الرقابة', 'rnote' => 'سلامة الحسابات '.$score.'٪'])
@endsection
@section('gk_main')
<div class="cmp-sub rp-page" id="page">
  <div class="rp-kpis">
    <div class="rp-kpi {{ $score >= 90 ? 'ok' : 'bad' }}"><small>مؤشر سلامة الحسابات</small><b class="mono">{{ $score }}٪</b></div>
    @foreach ($checks as [$lbl, $n, $isBad])<div class="rp-kpi {{ $isBad ? ($n > 0 ? 'bad' : 'ok') : '' }}"><small>{{ $lbl }}</small><b class="mono">{{ $n }}</b></div>@endforeach
  </div>

  <section class="rp-card">
    <h3 class="rp-h">قيود مرحّلة غير متوازنة <span class="dim">· {{ $ub->count() }}</span></h3>
    @if ($ub->isEmpty())<p class="dim" style="margin:0;padding:12px">لا توجد قيود غير متوازنة ✓</p>
    @else
    <table class="rp-t"><thead><tr><th>رقم القيد</th><th>التاريخ</th><th>الوصف</th><th>المصدر</th><th class="e">مدين</th><th class="e">دائن</th><th class="e">الفرق</th><th></th></tr></thead><tbody>
      @foreach ($ub as $e)<tr><td class="mono"><a href="{{ route('accounting.journal-entries.show', $e['id']) }}">{{ $e['entry_no'] }}</a></td><td class="mono">{{ $e['entry_date']->format('Y/m/d') }}</td><td>{{ $e['description'] ?: '—' }}</td><td>{{ $e['source_label'] }}</td><td class="e mono">{{ $fmt($e['total_debit']) }}</td><td class="e mono">{{ $fmt($e['total_credit']) }}</td><td class="e mono" style="color:#c4293a">{{ $fmt($e['difference']) }}</td>
        <td><a class="ui-btn ui-btn--soft" href="{{ route('accounting.journal-entries.show', $e['id']) }}">عرض</a> @if ($e['is_manual_entry'])<a class="ui-btn ui-btn--soft" href="{{ route('accounting.journal-entries.edit', $e['id']) }}">تعديل</a>@endif <button type="button" class="ui-btn ui-btn--soft js-ex" data-action="{{ route('accounting.journal-entries.imbalance-exception.post', $e['id']) }}" data-no="{{ $e['entry_no'] }}">اعتماد استثناء</button></td></tr>@endforeach
    </tbody></table>@endif
  </section>

  @if ($ex->isNotEmpty())
  <section class="rp-card"><h3 class="rp-h">استثناءات عدم التوازن المعتمدة <span class="dim">· {{ $ex->count() }}</span></h3>
    <table class="rp-t"><thead><tr><th>رقم القيد</th><th>التاريخ</th><th>السبب</th><th class="e">الفرق</th><th>اعتمده</th></tr></thead><tbody>
      @foreach ($ex as $e)<tr><td class="mono"><a href="{{ route('accounting.journal-entries.show', $e['id']) }}">{{ $e['entry_no'] }}</a></td><td class="mono">{{ $e['entry_date']->format('Y/m/d') }}</td><td style="white-space:normal">{{ $e['reason'] }}</td><td class="e mono">{{ $fmt($e['difference']) }}</td><td>{{ $e['approved_by'] ?: '—' }} <span class="dim mono">{{ $e['approved_at']?->format('Y/m/d H:i') }}</span></td></tr>@endforeach
    </tbody></table></section>
  @endif

  @if ($data['incomplete_warehouses']->isNotEmpty() || $data['posted_group_accounts']->isNotEmpty() || $data['inactive_linked_accounts']->isNotEmpty())
  <section class="rp-card"><h3 class="rp-h">مشاكل إعداد تحتاج معالجة</h3>
    <table class="rp-t"><tbody>
      @foreach ($data['incomplete_warehouses'] as $w)<tr><td>مستودع «{{ $w['name'] }}» ({{ $w['type'] === 'offer' ? 'عرض/أمانة' : 'عادي' }}) ناقص أحد حساباته المطلوبة</td><td class="e"><a class="ui-btn ui-btn--soft" href="{{ route('warehouses.index', ['edit' => $w['id']]) }}">فتح المستودع</a></td></tr>@endforeach
      @foreach ($data['posted_group_accounts'] as $a)<tr><td><b class="mono">{{ $a['code'] }}</b> {{ $a['name_ar'] }} — حساب مجموعة عليه ترحيل مباشر</td><td class="e"><a class="ui-btn ui-btn--soft" href="{{ route('accounting.accounts.index') }}">شجرة الحسابات</a></td></tr>@endforeach
      @foreach ($data['inactive_linked_accounts'] as $a)<tr><td><b class="mono">{{ $a['code'] }}</b> {{ $a['name_ar'] }} — حساب معطّل مرتبط بمستودع/صندوق نشط</td><td class="e"><a class="ui-btn ui-btn--soft" href="{{ route('accounting.accounts.index') }}">شجرة الحسابات</a></td></tr>@endforeach
    </tbody></table></section>
  @endif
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
  @if (session('status')) GkUi.toast(@json(session('status')), 3200); @endif
});
</script>
@endpush
