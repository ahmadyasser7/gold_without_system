{{--
  الإطار الموحّد لتقارير V2 — منقول من docs/design-proposals/reports/p-report.cjs (مطابقة غيارك /sales-profit /purchases-report /quotes-report).
  يمتد من v2.layouts.gk ويرسم: شريط الصفحة (القالب/طباعة/Excel/CSV/للمفضلة) ← ملخص KPI ← «كيف حُسب الرقم» ← تبويبات التجميع + زر تصفية + الفترة
  ← لوحة الفلاتر ← الجدول (بصف إجمالي) ← تذييل العدّاد ← ملاحظة ← شريط الحالة بالاختصارات + درج الحفر + قائمة الطباعة.

  الاستعمال في صفحة تقرير (تُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم، مثل v2/reports/sales-profit.blade.php):
      @php $rep = [ ... ]; @endphp          (يُبنى بأي كود PHP — انظر App\Support\V2ReportPages للأمثلة)
      @extends('v2.reports._frame')
  (المتغيّر $rep يُمرَّر تلقائيًا من الصفحة الابن إلى هذا الأب.)

  ─────────────────────────  واجهة $rep  ─────────────────────────
  key        string   مفتاح التقرير (يُستخدم لتخزين حالة اللوحة/المفضلة محليًا)                              [مطلوب]
  title      string   عنوان الصفحة (نافذة + h1 للقارئ)                                                       [مطلوب]
  crumb      string   اسم الصفحة بالمسار «التقارير › …» (الافتراضي = title)
  sub        string   وصف مخفي بصريًا (sr-only)
  period     string   نص الفترة بجانب زر التصفية (مثلاً V2Report::period($from,$to))
  accent     string   صنف لون التمييز: rep-sales (أزرق) | rep-purchases | rep-admin                         (الافتراضي rep-sales)
  kpis       array    [[l, v, s, tone?('pos'|'neg'), stone?], …]  أول عنصر = الخلية الرئيسية؛ v نص جاهز التنسيق
  how        array    {cols, rows[[...نصوص, 'neg'=>bool]], foot[], share{t, parts[[اسم,نسبة]]}, note} — اختياري (يظهر زر «كيف حُسب الرقم»)
  groups     array[]  تبويبات التجميع (واحدة على الأقل). كل مجموعة:
               k      مفتاح (يُكتب في #g-<k> بالعنوان)            l  عنوان التبويب       n  عدّاد بالتبويب (اختياري)
               unit   وحدة العدّ (عميل/فاتورة…)                     total  إجمالي الأسطر الحقيقي إن كان المعروض مقتطعًا
               cols   [{l, t, cls?, net?, link?, dim0?, tt?, w?}]  الأنواع: who|txt|date|doc|chip|n|m|g|pct|share|act (انظر V2Report::cell)
               rows   [[...قيم موضعية]]   foot  صف الإجمالي (قيمة نصية = تسمية)        note/fnote  ملاحظة أسفل الجدول / ملاحظة يسار التذييل
               drill  [فهرس الصف => {t, k[[تسمية,قيمة]], cols, rows, foot?, btns?[[نص, صنف?, رابط?]]}]  — Enter/نقر مزدوج يفتح درج التفاصيل
               panels [{t, cols, rows, foot?}] لوحات جنبًا لجنب (تبويب «ملخص») ؛ rt عنوان جدول إضافي تحتها
               kpis   (اختياري) شريط KPI خاص بالتبويب بدل العام      print  رابط طباعة هذا التبويب (الافتراضي rep.print.default)
  filters    array[]  حقول لوحة التصفية (تُرسَل GET إلى action):
               {t:'date', name, l, v}  ·  {t:'select', name, l, v, empty:'كل …', options:[قيمة=>تسمية]}  ·  {t:'q', name, l, v, ph}
  action     string   رابط الصفحة (GET + إعادة التعيين)                                                      [مطلوب]
  hidden     array    حقول مخفية تُحفَظ مع الفلاتر (مثل ['tab'=>…])
  print      array    {default: url, all: url?, extra: [[نص, رابط, ملاحظة?]]}   — قائمة الطباعة (Ctrl+P). null = بلا طباعة
  xlsx       string   رابط تصدير Excel (null = بلا زر)          csv  bool  زر CSV (يصدّر التبويب الظاهر من الجدول في المتصفح)
  template   string   رابط تعديل قالب الطباعة (null = بلا زر القالب)
  note       string   ملاحظة عامة أسفل الصفحة (rep-note)       empty  نص حالة «لا بيانات»
  keys       array    [['kbd','نص'], …] اختصارات إضافية بشريط الحالة
  --- إضافات اختيارية (كلها افتراضيًا معطّلة) ---
  groups[].pager  {page, last, prev?, next?}  أو LengthAwarePaginator → أزرار سابق/تالي داخل .lst-foot لهذا التبويب فقط (روابط تُلحق #g-<k>)
  groups[].info   HTML  يستبدل نص العدّاد بالتذييل بالكامل (افتراضيًا «س من ص وحدة · الصفحة 1»)
  groups[].xlsx   string  رابط Excel لهذا التبويب (يبدّل href زر Excel عند تغيير التبويب؛ يظهر الزر ولو لم يوجد rep.xlsx)
  عمود t:'tree'   قيمة الخلية [اسم, مستوى=0, له_أبناء=false, مفتوح=true, فرعي?] — صفوف المستوى 0 مظلّلة وتُطوى/تُفتح بالنقر على السهم
  sum        {btn?, cols:[{t, rows:[[تسمية, قيمة, نسبة%|null, «سطر وحدة»=false, نص صغير?]], empty?}]}  كتلة «ملخص» قابلة للطي فوق التبويبات (groups[].sum تستبدلها لتبويب)
  accent     يقبل أيضًا: rep-inv (بنفسجي) | rep-dyx (أحمر مع بقاء زر التصفية) | rep-day (أحمر بلا زر تصفية)

  الاختصارات: ↑↓ تنقّل الصفوف · Enter تفاصيل الصف · Ctrl+F بحث · Alt+F تصفية · F5 تحديث · Ctrl+P طباعة · Alt+1..9 تبويب · Esc إغلاق.
--}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2Report as R;
    $rep = $rep ?? [];
    $groups = array_values($rep['groups']);
    $filters = $rep['filters'] ?? [];
    $kpiAll = $rep['kpis'] ?? [];
    $nf = collect($filters)->filter(fn ($f) => ($f['v'] ?? '') !== '' && ($f['v'] ?? null) !== null)->count();
    $firstGroup = $groups[0]['k'];
    $pr = $rep['print'] ?? null;
    $groupMeta = collect($groups)->mapWithKeys(function ($g) use ($pr, $rep) {
        $rows = $g['rows'] ?? [];
        $cnt = $g['panels'] ?? false ? ($g['count'] ?? count($rows)) : count($rows);
        $info = ! empty($g['panels']) && empty($rows)
            ? ($g['finfo'] ?? '')
            : count($rows).' من '.($g['total'] ?? count($rows)).' '.($g['unit'] ?? '').' · الصفحة <span class="mono">1</span>';

        if (isset($g['info'])) { $info = $g['info']; }
        elseif (! empty($g['pager']) && is_object($g['pager']) && method_exists($g['pager'], 'currentPage')) { $info = str_replace('>1<', '>'.$g['pager']->currentPage().'<', $info); }
        elseif (! empty($g['pager']['page'])) { $info = str_replace('>1<', '>'.(int) $g['pager']['page'].'<', $info); }

        return [$g['k'] => [
            'cnt' => ! empty($g['panels']) && empty($rows) ? '' : (string) $cnt,
            'unit' => ! empty($g['panels']) && empty($rows) ? '' : ($g['unit'] ?? ''),
            'info' => $info, 'fnote' => $g['fnote'] ?? '', 'note' => $g['note'] ?? ($rep['note'] ?? ''),
            'label' => $g['l'], 'xlsx' => $g['xlsx'] ?? null, 'print' => $g['print'] ?? ($pr['default'] ?? null),
        ]];
    });
    $star = ['title' => $rep['title']];
@endphp

@section('title', $rep['title'])

@push('head')
<style>
.gk-root{--tt:#b3391f}
.gk-root [hidden]{display:none!important}
/* غلاف V2 لا يحسب شريط المضيف (36px) ولا شريط الحالة (20px): نملأ الارتفاع الفعلي */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root #scroll:focus,.gk-root #scroll:focus-visible{outline:none!important;box-shadow:none!important}
.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .ui-btn--primary .dv-k{color:#16233b;background:#fff}
.gk-root a.ui-btn{text-decoration:none}
/* ===== مكوّنات الإطار (من p-report.cjs) ===== */
.gk-root .rp-pop{position:fixed;z-index:60;top:calc(33px / var(--cmp-scale,.92));inset-inline-start:calc(96px / var(--cmp-scale,.92));width:288px;background:#fff;border:1px solid #8f9aab;box-shadow:0 6px 18px rgba(22,35,59,.18);font-size:12.5px}
.gk-root .rp-pop h4{margin:0;padding:4px 10px;font-size:12px;background:#e9ecf1;border-bottom:1px solid #c7cdd8}
.gk-root .rp-pop a,.gk-root .rp-pop button{display:flex;gap:8px;align-items:center;width:100%;border:0;background:#fff;padding:6px 10px;font:inherit;text-align:start;cursor:pointer;border-bottom:1px solid #eef0f4;color:inherit;text-decoration:none}
.gk-root .rp-pop a:hover,.gk-root .rp-pop button:hover,.gk-root .rp-pop .is-on{background:#eaf1ff}.gk-root .rp-pop small{margin-inline-start:auto;color:#5b6b86;font-size:11px}
.gk-root .rp-dr{position:fixed;z-index:50;top:calc(65px / var(--cmp-scale,.92));bottom:calc(20px / var(--cmp-scale,.92));inset-inline-end:0;width:min(560px,46vw);background:#fff;border-inline-start:1px solid #8f9aab;box-shadow:-8px 0 18px rgba(22,35,59,.12);display:flex;flex-direction:column}
.gk-root .rp-dr__h{display:flex;align-items:center;gap:8px;padding:0 10px;height:30px;background:#e9ecf1;border-bottom:1px solid #c7cdd8;font-weight:700;font-size:13px}.gk-root .rp-dr__h .sp{flex:1}
.gk-root .rp-dr__k{display:flex;border-bottom:1px solid #d0d4da}.gk-root .rp-dr__k>div{flex:1;padding:4px 10px;border-inline-end:1px solid #e0e3e8;display:flex;flex-direction:column;font-size:11.5px;color:#5b6b86}.gk-root .rp-dr__k b{font-size:14px;color:#16233b}
.gk-root .rp-dr__b{flex:1;overflow:auto}.gk-root .rp-dr__h .ui-btn{min-height:22px;height:22px;padding:0 8px}.gk-root .rp-dr__f{display:flex;gap:6px;padding:6px 10px;border-top:1px solid #c7cdd8;background:#f6f7f9}
.gk-root .rp-sk{height:21px;margin:2px 8px}
.gk-root .rep-kp__s.neg{color:#c4293a}.gk-root .rep-kp b.neg{color:#c4293a}.gk-root .rep-kp b.pos{color:#1b7a43}
.gk-root .lst-row td .ui-chip{padding:0 8px;font-size:11px;line-height:17px}
.gk-root .rp-sub{display:block;font-size:11px;color:#5b6b86;font-weight:400}
.gk-root .rp-split{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 8px 6px}.gk-root .rp-split>section{background:#fff;border:1px solid #b9c0cb;min-width:0}
.gk-root .rp-split h3{margin:0;padding:0 10px;height:23.9px;line-height:23.9px;font-size:12px;font-weight:700;background:#e9ecf1;border-bottom:1px solid #c7cdd8}
.gk-root .rp-split table{width:100%}
.gk-root .rp-scrim{position:fixed;inset:0;z-index:40;background:transparent}
.gk-root .lst-row td a.erp-link{color:inherit}
.gk-root .rp-tg{display:inline-flex;width:16px;height:16px;align-items:center;justify-content:center;border:0;background:none;padding:0;margin-inline-end:4px;color:#5b6b86;cursor:pointer;vertical-align:middle}.gk-root .rp-tg svg{transition:transform .12s;transform:rotate(180deg)}.gk-root .rp-tg[aria-expanded=true] svg{transform:rotate(90deg)}.gk-root .rp-tg--e{cursor:default}.gk-root .rp-l0 td{background:#f6f8fb}
.gk-root .rep-inv{--rep-accent:#6d3fd6;--rep-tint:#efe9fb;--rep-ink:#4a2a9c;--rep-line:#d9cdf3}.gk-root .rep-inv .rep-kp__main b{color:#6d3fd6}
.gk-root .rep-dyx{--rep-accent:#b3391f;--rep-tint:#fbeae6;--rep-tint2:#f7dcd5;--rep-line:#eccdc4;--rep-ink:#8c2c18}.gk-root .rep-dyx .lst-seg,.gk-root .rep-dyx .lst-tab{border-color:var(--rep-line)}.gk-root .rep-dyx .lst-tab.is-on{border-color:var(--rep-accent)}.gk-root .rep-dyx .lst-count b{color:var(--rep-ink)}.gk-root .rep-dyx .lst-row:hover td{background:var(--rep-tint)}.gk-root .rep-dyx .ui-state--empty .ui-state__icon{background:var(--rep-tint);color:var(--rep-accent)}
@media(max-width:640px){.gk-root .rp-split{grid-template-columns:minmax(0,1fr)}.gk-root .cmp-sub.lst-page.rep-page .lst-scroll .lst-grid.ui-table{display:table!important}.gk-root .cmp-sub.lst-page.rep-page .lst-scroll{overflow:auto}}
.gk-root .rp-pager{display:inline-flex;gap:4px;align-items:center;margin-inline-start:8px;height:18px;font-size:12px}.gk-root .rp-pager .tt-pg{height:18px;min-width:20px;padding:0;display:inline-flex;align-items:center;justify-content:center}
</style>
@endpush

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#b3391f" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('dashboard') }}" class="cmp-bar__sec" aria-label="التقارير">{!! R::ic('chart', 16) !!}<span>التقارير</span></a>
    {!! R::ic('chev-left', 14, 2) !!}<a href="{{ $rep['action'] }}" class="cmp-bar__page" aria-current="page">{{ $rep['crumb'] ?? $rep['title'] }}</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">{{ $rep['title'] }}</span> <span class="lst-count"><b class="mono" id="cnt">{{ $groupMeta[$firstGroup]['cnt'] }}</b><span id="cntu">{{ $groupMeta[$firstGroup]['unit'] }}</span></span></h1>@if (! empty($rep['sub']))<span class="ui-page-header__sub sr-only">{{ $rep['sub'] }}</span>@endif</div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts" id="bar">
          @if (! empty($rep['template']))<a href="{{ $rep['template'] }}" class="ui-btn ui-btn--plain" id="bTpl">{!! R::ic('doc', 18, 2) !!}القالب</a>@endif
          @if ($pr)<a href="{{ $pr['default'] }}" class="ui-btn ui-btn--primary rpt-print" id="bPrint" target="_blank" rel="noopener">{!! R::ic('print', 18, 2) !!}طباعة <kbd class="dv-k" dir="ltr">Ctrl+P</kbd></a>@endif
          @if (! empty($rep['xlsx']) || collect($groups)->contains(fn ($g) => ! empty($g['xlsx'])))<a href="{{ $rep['xlsx'] ?? (collect($groups)->firstWhere('k', $firstGroup)['xlsx'] ?? '#') }}" class="ui-btn ui-btn--soft" id="bX">{!! R::ic('download', 18, 2) !!}Excel (XLSX)</a>@endif
          @if (! empty($rep['csv']))<button type="button" class="ui-btn ui-btn--soft" id="bC">{!! R::ic('download', 18, 2) !!}CSV</button>@endif
        </div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="أضف هذه الصفحة إلى المفضلة">{!! R::ic('star', 16) !!}<span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_main')
<div class="cmp-sub lst-page rep-page {{ $rep['accent'] ?? 'rep-sales' }}" id="page" data-no-table-tools>
  <section class="rep-kp {{ $rep['kpClass'] ?? '' }}" id="kp" data-for="*" aria-label="{{ $rep['title'] }}">{!! R::kpis($kpiAll) !!}</section>
  @foreach ($groups as $g)
    @if (! empty($g['kpis']))<section class="rep-kp {{ $rep['kpClass'] ?? '' }}" data-for="{{ $g['k'] }}" aria-label="{{ $rep['title'] }}" hidden>{!! R::kpis($g['kpis']) !!}</section>@endif
  @endforeach
  @php $sumFor = fn ($sm) => collect($sm['cols'] ?? [])->map(fn ($c) => '<div class="dr-sum__c"><h3 class="dr-sum__t">'.e($c['t']).'</h3>'.(count($c['rows'] ?? []) ? collect($c['rows'])->map(fn ($r) => '<div class="dr-sum__r'.(! empty($r[3]) ? ' dr-sum__r--u' : '').'"><span>'.e($r[0]).(! empty($r[4]) ? ' <small>'.e($r[4]).'</small>' : '').'</span>'.(isset($r[2]) ? '<span class="dr-bar" aria-hidden="true"><i style="width:'.min(100, max(0, (float) $r[2])).'%"></i></span>' : '<span></span>').'<span class="mono" dir="ltr">'.e($r[1]).'</span></div>')->implode('') : '<p class="dr-sum__n">'.e($c['empty'] ?? 'لا حركة في هذه الفترة.').'</p>').'</div>')->implode(''); @endphp
  @if (! empty($rep['sum']) || collect($groups)->contains(fn ($g) => ! empty($g['sum'])))
  <div class="dr-sumw"><button type="button" class="rep-how__b dr-sumb" id="sumb" aria-expanded="true">{!! R::ic('chart', 13) !!}{{ $rep['sum']['btn'] ?? 'ملخص الفترة' }}</button>
    @if (! empty($rep['sum']))<div class="dr-sum" data-for="*">{!! $sumFor($rep['sum']) !!}</div>@endif
    @foreach ($groups as $g)@if (! empty($g['sum']))<div class="dr-sum" data-for="{{ $g['k'] }}" hidden>{!! $sumFor($g['sum']) !!}</div>@endif @endforeach
  </div>
  @endif
  @if (! empty($rep['how']))
  <div class="rep-how" id="howw"><button type="button" class="rep-how__b" id="howb" aria-expanded="false" aria-controls="how">{!! R::ic('chart', 13) !!}كيف حُسب الرقم</button><div id="how" class="rep-how__p" hidden>{!! R::how($rep['how']) !!}</div></div>
  @endif
  <div class="lst-tabs" role="group" aria-label="تجميع التقرير"><div class="lst-seg" id="tabs" role="tablist">
    @foreach ($groups as $g)
      <button type="button" role="tab" class="lst-tab{{ $g['k'] === $firstGroup ? ' is-on' : '' }}" data-g="{{ $g['k'] }}" aria-selected="{{ $g['k'] === $firstGroup ? 'true' : 'false' }}" aria-pressed="{{ $g['k'] === $firstGroup ? 'true' : 'false' }}">{{ $g['l'] }}@if (isset($g['n'])) <b class="mono">{{ $g['n'] }}</b>@endif</button>
    @endforeach
  </div>
   @if ($filters)<button type="button" class="lst-fbtn" id="fbtn" aria-controls="lst-fpanel" aria-expanded="false" title="إظهار البحث والفلاتر أو إخفاؤها (Alt+F)">{!! R::ic('filter', 14) !!}<span>تصفية</span><b class="mono" id="fn"{{ $nf ? '' : ' hidden' }}>{{ $nf }}</b></button>@endif
   <span class="rep-per mono" id="per">{{ $rep['period'] ?? '' }}</span></div>

  @if ($filters)
  <div id="lst-fpanel" class="lst-fpanel" data-active="{{ $nf ? 1 : 0 }}" hidden>
    <form class="lst-flt rep-flt" id="flt" method="GET" action="{{ $rep['action'] }}" role="search" aria-label="بحث وتصفية">
      @foreach (($rep['hidden'] ?? []) as $hk => $hv)<input type="hidden" name="{{ $hk }}" value="{{ $hv }}">@endforeach
      @foreach ($filters as $f)
        @if ($f['t'] === 'date')
          <div class="ui-field ui-field--date"><label class="ui-field__label" for="f-{{ $f['name'] }}">{{ $f['l'] }}</label><input id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" value="{{ R::showDate($f['v'] ?? '') }}" class="ui-input ui-input--soft mono" type="text" dir="ltr" data-date data-rdate maxlength="10"></div>
        @elseif ($f['t'] === 'q')
          <div class="ui-field ui-field--grow"><label class="ui-field__label" for="f-{{ $f['name'] }}">{{ $f['l'] }}</label><div class="ui-field__control"><span class="ui-field__icon" aria-hidden="true">{!! R::ic('search', 18) !!}</span><input id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" value="{{ $f['v'] ?? '' }}" class="ui-input ui-input--soft ui-input--icon" type="search" placeholder="{{ $f['ph'] ?? '' }}" autocomplete="off" data-rq></div></div>
        @else
          <div class="ui-field ui-field--src"><label for="f-{{ $f['name'] }}" class="ui-field__label">{{ $f['l'] }}</label><div class="ui-field__control"><select id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" class="ui-input ui-input--soft"><option value="">{{ $f['empty'] ?? 'الكل' }}</option>@foreach ($f['options'] as $ov => $ol)<option value="{{ $ov }}"@selected((string) ($f['v'] ?? '') === (string) $ov)>{{ $ol }}</option>@endforeach</select></div></div>
        @endif
      @endforeach
      <div class="rep-per-btns"><a class="ui-btn ui-btn--plain ui-btn--sm" id="rst" href="{{ $rep['action'] }}">{!! R::ic('refresh', 14, 2) !!}مسح الفلاتر</a><button type="submit" class="ui-btn ui-btn--soft ui-btn--sm" id="apply">تطبيق <kbd class="dv-k" dir="ltr">Enter</kbd></button></div>
    </form>
  </div>
  @endif

  <div class="lst-body"><section class="lst-card" aria-label="{{ $rep['title'] }}">
    <div class="lst-scroll" id="scroll" tabindex="0" data-nav-stop>
      @foreach ($groups as $g)
        @php $empty = empty($g['panels']) && empty($g['rows']); @endphp
        <div class="rp-pane" data-g="{{ $g['k'] }}"{!! $g['k'] === $firstGroup ? '' : ' hidden' !!}>
          @if (! empty($g['panels']))
            {!! R::panels($g) !!}
          @elseif ($empty)
            <div class="lst-state"><div class="ui-state ui-state--empty"><span class="ui-state__icon" aria-hidden="true">{!! R::ic('stmt', 22) !!}</span><p>{{ $rep['empty'] ?? 'لا توجد بيانات ضمن الفلاتر الحالية.' }}</p>@if ($nf)<a class="ui-btn ui-btn--soft" href="{{ $rep['action'] }}">مسح الفلاتر</a>@endif</div></div>
          @else
            {!! R::table($g) !!}
          @endif
        </div>
      @endforeach
    </div>
    <div class="lst-foot"><span class="lst-foot__info" id="finfo">{!! $groupMeta[$firstGroup]['info'] !!}</span>@foreach ($groups as $g)@if (! empty($g['pager']))@php $pgr = $g['pager']; $pgp = is_object($pgr) ? ['page' => $pgr->currentPage(), 'last' => $pgr->lastPage(), 'prev' => $pgr->previousPageUrl(), 'next' => $pgr->nextPageUrl()] : $pgr; @endphp @if (($pgp['last'] ?? 1) > 1)<span class="rp-pager" data-g="{{ $g['k'] }}" hidden>
      @if (! empty($pgp['next']))<a class="tt-pg tt-pg--ico" href="{{ $pgp['next'] }}#g-{{ $g['k'] }}" aria-label="الصفحة التالية">{!! R::ic('chev-left', 14, 2) !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة التالية">{!! R::ic('chev-left', 14, 2) !!}</button>@endif
      <span>صفحة {{ $pgp['page'] }} من {{ $pgp['last'] }}</span>
      @if (! empty($pgp['prev']))<a class="tt-pg tt-pg--ico" href="{{ $pgp['prev'] }}#g-{{ $g['k'] }}" aria-label="الصفحة السابقة">{!! R::ic('chev-right', 14, 2) !!}</a>@else<button type="button" class="tt-pg tt-pg--ico" disabled aria-label="الصفحة السابقة">{!! R::ic('chev-right', 14, 2) !!}</button>@endif
    </span>@endif @endif @endforeach<span class="lst-foot__sp"></span><span class="lst-foot__note" id="fnote">{!! e($groupMeta[$firstGroup]['fnote']) !!}</span></div>
  </section></div>
  <p class="rep-note" id="note">{{ $groupMeta[$firstGroup]['note'] }}</p>

  @if ($pr)
  <div class="rp-pop" id="pop" hidden>
    <h4>طباعة التقرير</h4>
    <a href="{{ $pr['default'] }}" class="is-on" id="pCur" target="_blank" rel="noopener">{!! R::ic('print', 14) !!}<span>التبويب الحالي <b id="prn"></b></span><small>Ctrl+P</small></a>
    @if (! empty($pr['all']))<a href="{{ $pr['all'] }}" id="pAll" target="_blank" rel="noopener">{!! R::ic('list', 14) !!}<span>تفصيلي: كل التبويبات</span><small>صفحات متتابعة</small></a>@endif
    @foreach (($pr['extra'] ?? []) as $ex)<a href="{{ $ex[1] }}" target="_blank" rel="noopener">{!! R::ic('list', 14) !!}<span>{{ $ex[0] }}</span>@if (! empty($ex[2]))<small>{{ $ex[2] }}</small>@endif</a>@endforeach
    @if (! empty($rep['template']))<a href="{{ $rep['template'] }}" id="pTpl">{!! R::ic('doc', 14) !!}<span>القالب: «{{ $rep['templateName'] ?? 'تقرير تحليلي' }}»</span><small>تغيير</small></a>@endif
  </div>
  @endif

  <aside class="rp-dr" id="dr" hidden aria-label="تفاصيل الصف"><div class="rp-dr__h"><span id="drt"></span><span class="sp"></span><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" id="drx" aria-label="إغلاق">{!! R::ic('x', 14, 2) !!}<kbd class="dv-k" dir="ltr">Esc</kbd></button></div>
    <div id="drc" style="display:flex;flex-direction:column;flex:1;min-height:0"></div></aside>
  @foreach ($groups as $g)
    @foreach (($g['drill'] ?? []) as $di => $d)
      <template data-drill data-g="{{ $g['k'] }}" data-i="{{ $di }}" data-t="{{ $d['t'] }}">{!! R::drill($d) !!}</template>
    @endforeach
  @endforeach
</div>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">↑</kbd><kbd dir="ltr">↓</kbd> تنقّل بين الصفوف</span>
  <span><kbd dir="ltr">Enter</kbd> تفاصيل الصف</span>
  <span><kbd dir="ltr">Ctrl+F</kbd> بحث</span>
  <span><kbd dir="ltr">Alt+F</kbd> تصفية</span>
  <span><kbd dir="ltr">F5</kbd> تحديث</span>
  @if ($pr)<span><kbd dir="ltr">Ctrl+P</kbd> طباعة</span>@endif
  @foreach (($rep['keys'] ?? []) as $k)<span><kbd dir="ltr">{{ $k[0] }}</kbd> {{ $k[1] }}</span>@endforeach
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var META = @json($groupMeta), KEY = @json($rep['key']), TITLE = @json($rep['title']), HAS_FILTERS = @json((bool) $filters), ACTION = @json($rep['action']);
  var DEF_X = @json($rep['xlsx'] ?? null), gk = @json($firstGroup), tabsOrder = @json(array_column($groups, 'k'));
  var dlgOpen = function () { return window.GkUi && GkUi.dialogOpen(); };
  var typing = function (t) { return t && t.matches && t.matches('input:not([type=checkbox]),textarea,select'); };
  var list;

  /* ---- التبويبات ---- */
  function show(k, fromHash) {
    if (!META[k]) k = tabsOrder[0];
    gk = k;
    $$('#tabs .lst-tab').forEach(function (b) { var on = b.dataset.g === k; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', String(on)); b.setAttribute('aria-pressed', String(on)); });
    $$('#scroll .rp-pane').forEach(function (p) { p.hidden = p.dataset.g !== k; });
    var m = META[k];
    $('#cnt').textContent = m.cnt; $('#cntu').textContent = m.unit;
    $('#finfo').innerHTML = m.info; $('#fnote').textContent = m.fnote; $('#note').textContent = m.note;
    var prn = $('#prn'); if (prn) prn.textContent = '(' + m.label + ')';
    var pc = $('#pCur'); if (pc && m.print) pc.href = m.print;
    var bp = $('#bPrint'); if (bp && m.print) bp.href = m.print;
    $$('.lst-foot .rp-pager').forEach(function (e) { e.hidden = e.dataset.g !== k; });
    var bx = $('#bX'); if (bx && (m.xlsx || DEF_X)) { bx.href = m.xlsx || DEF_X; }
    var sany = $$('#page .dr-sum[data-for="' + k + '"]').length > 0;
    $$('#page .dr-sum').forEach(function (s) { s.hidden = sany ? s.dataset.for !== k : s.dataset.for !== '*'; });
    var any = $$('#page .rep-kp[data-for="' + k + '"]').length > 0;
    $$('#page .rep-kp').forEach(function (s) { s.hidden = any ? s.dataset.for !== k : s.dataset.for !== '*'; });
    closeDr();
    if (list) list.set(0, false);
    if (!fromHash) { try { history.replaceState(null, '', location.pathname + location.search + '#g-' + k); } catch (e) {} }
  }
  $('#tabs').addEventListener('click', function (e) { var b = e.target.closest('.lst-tab'); if (b) { show(b.dataset.g); b.blur(); var sc = $('#scroll'); sc.focus({ preventScroll: true }); } });
  var h = (location.hash || '').match(/^#g-(.+)$/); if (h) show(decodeURIComponent(h[1]), true); else show(gk, true);

  /* ---- كيف حُسب الرقم ---- */
  var howb = $('#howb');
  if (howb) howb.addEventListener('click', function () { var p = $('#how'); p.hidden = !p.hidden; howb.setAttribute('aria-expanded', String(!p.hidden)); });

  /* ---- لوحة التصفية (حالتها محفوظة) ---- */
  function openF(open, remember) {
    if (!HAS_FILTERS) return;
    $('#lst-fpanel').hidden = !open; $('#fbtn').setAttribute('aria-expanded', String(open));
    if (remember !== false) { try { localStorage.setItem('rep.f.' + KEY, open ? '1' : '0'); } catch (e) {} }
  }
  if (HAS_FILTERS) {
    $('#fbtn').addEventListener('click', function () { openF($('#lst-fpanel').hidden); });
    var sv = null; try { sv = localStorage.getItem('rep.f.' + KEY); } catch (e) {}
    if (sv === '1' || $('#lst-fpanel').dataset.active === '1') openF(true, false);
    /* التواريخ: قناع yyyy/mm/dd ثم تُرسَل بصيغة yyyy-mm-dd التي تقرؤها الراوتات الحالية */
    $$('#flt [data-rdate]').forEach(function (el) {
      el.addEventListener('input', function () { var d = el.value.replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; });
    });
    $('#flt').addEventListener('submit', function () {
      $$('#flt [data-rdate]').forEach(function (el) { el.value = el.value.replace(/\//g, '-'); });
      $$('#flt input,#flt select').forEach(function (el) { if (el.value === '' && el.name) el.removeAttribute('name'); });
    });
  }

  /* ---- قائمة الطباعة ---- */
  var pop = $('#pop');
  function togglePop(on) {
    if (!pop) return;
    pop.hidden = on === undefined ? !pop.hidden : !on;
    var sc = $('.rp-scrim'); if (sc) sc.remove();
    if (!pop.hidden) { sc = document.createElement('div'); sc.className = 'rp-scrim'; sc.addEventListener('click', function () { togglePop(false); }); pop.parentNode.insertBefore(sc, pop); }
  }
  var bPrint = $('#bPrint');
  if (bPrint) bPrint.addEventListener('click', function (e) { e.preventDefault(); togglePop(); });
  if (pop) pop.addEventListener('click', function (e) { if (e.target.closest('a')) setTimeout(function () { togglePop(false); }, 0); });

  /* ---- CSV: التبويب الظاهر كما هو معروض (UTF-8 مع BOM ليفتح بالعربية في Excel) ---- */
  var bC = $('#bC');
  if (bC) bC.addEventListener('click', function () {
    var pane = $('#scroll .rp-pane:not([hidden])'); if (!pane) return;
    var out = [];
    $$('table', pane).forEach(function (t, ti) {
      if (ti) out.push('');
      $$('tr', t).forEach(function (tr) { out.push([].slice.call(tr.cells).map(function (c) { var s = c.textContent.replace(/\s+/g, ' ').trim().replace(/"/g, '""'); return '"' + s + '"'; }).join(',')); });
    });
    var blob = new Blob(['\ufeff' + out.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = KEY + '-' + gk + '.csv'; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    GkUi.toast('صُدِّر التبويب إلى CSV', 1800);
  });

  /* ---- المفضلة ---- */
  function paintFav() { if (!window.V2) return; var on = V2.favs().some(function (f) { return f.url === V2.currentUrl(); }); $('#favT').textContent = on ? 'في المفضلة' : 'للمفضلة'; $('#star').setAttribute('aria-pressed', String(on)); }
  $('#star').addEventListener('click', function () {
    if (!window.V2) return; var l = V2.favs(), i = l.findIndex(function (f) { return f.url === V2.currentUrl(); });
    if (i >= 0) { l.splice(i, 1); GkUi.toast('أُزيلت من المفضلة'); } else { l.push({ url: V2.currentUrl(), title: TITLE }); GkUi.toast('أُضيفت إلى المفضلة'); }
    V2.save('v2.fav.' + V2.ws, l); paintFav();
  });
  paintFav();

  /* ---- درج التفاصيل (الحفر) ---- */
  function curPane() { return $('#scroll .rp-pane:not([hidden])'); }
  function rows() { return $$('#scroll .rp-pane:not([hidden]) tr.lst-row:not([hidden])'); }
  function openDr(r) {
    if (!r) return false;
    var t = $('template[data-drill][data-g="' + gk + '"][data-i="' + r.dataset.i + '"]');
    if (!t) return false;
    $('#drt').textContent = t.dataset.t; var c = $('#drc'); c.innerHTML = ''; c.appendChild(t.content.cloneNode(true));
    $('#dr').hidden = false; return true;
  }
  function closeDr() { var d = $('#dr'); if (d && !d.hidden) { d.hidden = true; return true; } return false; }
  $('#drx').addEventListener('click', closeDr);
  $('#scroll').addEventListener('dblclick', function (e) { var tr = e.target.closest('tr.lst-row:not([hidden])'); if (tr) openDr(tr); });

  /* ---- شجرة قابلة للطي (عمود tree) + كتلة الملخص ---- */
  function applyTree(tb) {
    var hide = null;
    $$('tr.lst-row[data-lv]', tb).forEach(function (tr) {
      var lv = +tr.dataset.lv;
      if (hide !== null && lv > hide) { tr.hidden = true; return; }
      hide = null; tr.hidden = false;
      var b = $('.rp-tg[aria-expanded]', tr); if (b && b.getAttribute('aria-expanded') === 'false') hide = lv;
    });
  }
  $$('#scroll table').forEach(function (t) { if ($('tr[data-lv]', t)) applyTree(t); });
  $('#scroll').addEventListener('click', function (e) {
    var b = e.target.closest('.rp-tg[aria-expanded]'); if (!b) return; e.stopPropagation();
    b.setAttribute('aria-expanded', String(b.getAttribute('aria-expanded') !== 'true')); applyTree(b.closest('table')); if (list) list.set(list.cur(), false);
  });
  var sumb = $('#sumb'); if (sumb) sumb.addEventListener('click', function () { var on = sumb.getAttribute('aria-expanded') !== 'true'; sumb.setAttribute('aria-expanded', String(on)); $$('#page .dr-sum').forEach(function (s) { if (!on) s.hidden = true; }); if (on) show(gk, true); });

  /* ---- مؤشر الصفوف + Enter ---- */
  list = GkList.init({
    scroll: '#scroll', rows: '#scroll .rp-pane:not([hidden]) tr.lst-row:not([hidden])', modal: dlgOpen,
    onOpen: function (r) { openDr(r); }
  });
  GkNav.init({
    root: '#page', stops: '#bar a, #bar button', modal: dlgOpen,
    arrow: function (e, el) { return el.id === 'scroll'; },
    enter: function (e, el) { if (el.id === 'scroll') { var rs = rows(); return openDr(rs[list.cur()]) || true; } return false; }
  });

  /* ---- اختصارات الصفحة ---- */
  document.addEventListener('keydown', function (e) {
    if (e.isComposing || dlgOpen()) return;
    var mod = e.ctrlKey || e.metaKey, t = e.target;
    if (mod && e.shiftKey && e.code === 'KeyF') return;
    if (e.altKey && !mod && e.code === 'KeyF') { e.preventDefault(); openF($('#lst-fpanel') ? $('#lst-fpanel').hidden : false); return; }
    if (mod && !e.shiftKey && !e.altKey && e.code === 'KeyF') {
      e.preventDefault(); if (!HAS_FILTERS) return; openF(true); var q = $('#flt [data-rq]') || $('#flt input:not([type=hidden])'); if (q) { q.focus(); q.select && q.select(); } return;
    }
    if (mod && !e.shiftKey && !e.altKey && e.code === 'KeyP') { e.preventDefault(); if (pop) togglePop(); return; }
    if (e.altKey && !mod && /^Digit[1-9]$/.test(e.code)) { var k = tabsOrder[+e.code.slice(5) - 1]; if (k) { e.preventDefault(); show(k); } return; }
    if (e.key === 'Escape' && !mod) {
      if (pop && !pop.hidden) { e.preventDefault(); togglePop(false); return; }
      if (closeDr()) { e.preventDefault(); return; }
      if (HAS_FILTERS && !$('#lst-fpanel').hidden && typing(t)) { openF(false); $('#scroll').focus({ preventScroll: true }); return; }
    }
  });
  window.addEventListener('hashchange', function () { var m = (location.hash || '').match(/^#g-(.+)$/); if (m) show(decodeURIComponent(m[1]), true); });
  try { $('#scroll').focus({ preventScroll: true }); } catch (e) {}
});
</script>
@endpush
