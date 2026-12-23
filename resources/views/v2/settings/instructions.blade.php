{{-- V2 · التعليمات (تجهيز طباعة كروت القطع) — من docs/design-proposals/settings/instructions (A-1-instructions).
     صفحة ثابتة بمحتوى الصفحة الحالية (خطوات + روابط تنزيل التعريف وZebra Browser Print) بتخطيط التصميم. --}}
@extends('v2.layouts.gk')
@php
    use App\Support\V2SysIcons as I;
    $favTitle = 'التعليمات';
    $dl = fn ($f, $t, $d, $ic) => '<div style="display:flex;align-items:center;gap:10px;border:1px solid #b9c0cb;background:#f7f8fa;padding:6px 10px;margin:4px 0"><span style="color:#3a4a66">'.I::ic($ic, 18).'</span><div style="flex:1"><b style="display:block">'.$t.'</b><span class="x-h">'.$d.'</span></div><a class="ui-btn ui-btn--soft" href="'.asset('downloads/'.$f).'" download>'.I::ic('download').' تنزيل</a></div>';
@endphp
@section('title', 'التعليمات')
@push('head') @include('v2.settings._sys-css')
<style>
.gk-root .in-s{display:flex;gap:10px;padding:8px 10px;border-bottom:1px solid #e4e7ec}.gk-root .in-s:last-child{border:0}
.gk-root .in-n{flex:none;width:22px;height:22px;display:grid;place-items:center;background:#3a4a66;color:#fff;font-weight:700;font-size:12px}
.gk-root .in-s>div{min-width:0;flex:1}.gk-root .in-s>div>b:first-child{display:block;margin-bottom:2px}.gk-root .in-s ol{list-style:decimal}.gk-root .in-s ul,.gk-root .in-o ul{list-style:disc}.gk-root .in-s p,.gk-root .in-s li{margin:0;color:#46556f;line-height:1.8}.gk-root .in-s ol,.gk-root .in-s ul{margin:2px 0 4px;padding-inline-start:20px}.gk-root .in-s h4{margin:8px 0 2px;font-size:12.5px;color:#16233b}
.gk-root .in-c{display:grid;grid-template-columns:1fr 1fr;gap:8px}.gk-root .in-o{background:#fff;border:1px solid #b9c0cb;padding:8px 10px;display:flex;flex-direction:column;gap:4px}.gk-root .in-o h4{margin:0;display:flex;gap:6px;align-items:center;font-size:12.5px}.gk-root .in-o li{line-height:1.8;color:#46556f}.gk-root .in-o ul{margin:0;padding-inline-start:18px}
.gk-root .in-s a:not(.ui-btn){color:#1d4ed8;text-decoration:underline}
@media print{.gk-root .cmp-top,.gk-root .x-rail,.gk-root .cmp-status,.gk-root .cmp-host,.gk-root .cmp-bar{display:none!important}.gk-root .pv2 .cmp-shell{height:auto!important;display:block!important}.gk-root .cmp-shell__main,.gk-root #page.lst-page,.gk-root .ac,.gk-root .x-wrap{display:block!important;overflow:visible!important;height:auto!important;background:#fff!important}.gk-root .x-wrap{padding:0}.gk-root .x-card,.gk-root .in-o{break-inside:avoid}.gk-root .ui-btn{display:none!important}}
</style>
@endpush

@section('gk_bar')
@include('v2.settings._sys-nav', ['crumb' => 'التعليمات', 'titleHtml' => '<span class="sr-only">التعليمات — تجهيز طباعة كروت القطع</span>', 'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPr">'.I::ic('printer').' طباعة التعليمات</button>'])
@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac"><div class="x-wrap"><div class="x-main">
<section class="x-card"><h3>{!! I::ic('book') !!}تجهيز طباعة كروت القطع — ثلاث خطوات</h3>
  <div class="in-s"><span class="in-n">1</span><div><b>اضبط مقاس الكرت بالنظام</b>
    <p>مرة وحدة لكل تصميم، أو كل ما تغيّرت اللاصقة الفعلية.</p>
    <ol><li>اذهب إلى <a href="{{ route('settings.card-designs.index') }}">الإعدادات ← تصميم كروت القطع</a>.</li><li>اضغط «إعدادات» بجانب التصميم اللي تبي تعدّله.</li><li>غيّر حقلي <b>العرض (مم)</b> و<b>الطول (مم)</b> ليطابقا مقاس اللاصقة الحقيقي المُحمَّل بالطابعة بالضبط (مثال: لاصقة 14×75 مم تحتاج تدخل نفس الرقمين هنا).</li><li>احفظ. لو التصميم ما فيه عناصر بعد، افتح «المصمم» وأضف الحقول اللي تبي تظهر بالكرت (كود القطعة، السعر، باركود...).</li></ol>
    <p>هذا المقاس يُستخدم تلقائيًا بمسارَي الطباعة الاثنين (HTML والطباعة المباشرة Zebra) — تعدّله مرة وحدة بس هنا.</p></div></div>
  <div class="in-s"><span class="in-n">2</span><div><b>إعدادات الكمبيوتر (ويندوز)</b><p>مرة وحدة لكل طابعة/جهاز.</p>
    <h4>أ) تثبيت تعريف الطابعة (Driver) — أول خطوة، لازمة لكل الطابعات</h4>
    {!! $dl('ZebraPrinterDriver-Setup.exe', 'تعريف طابعة ZDesigner (GK420T)', 'من زيبرا الرسمية — يسجّل الطابعة عند ويندوز عشان تقدر تطبع منها أصلًا', 'printer') !!}
    <p>شغّل الملف وثبّته عادي (Next ← Next ← Finish) — وصّل الطابعة بالـUSB بعد التثبيت (لا قبله) لتفادي مشاكل التعرّف عليها.</p>
    <h4>ب) مقاس ورق مخصص — يلزم فقط لو راح تستخدم زر «طباعة الكروت» العادي (Ctrl+P)</h4>
    <ol><li>Windows Settings ← Bluetooth &amp; devices ← Printers &amp; scanners ← اختر طابعتك ← Printer properties ← Printing preferences.</li><li>اضبط «Custom paper size» بنفس مقاس الخطوة 1 بالضبط.</li><li>فعّل «Print background graphics/colors» (يختلف مكانها حسب التعريف).</li><li>عند الطباعة الفعلية من نافذة المتصفح: More settings ← عطّل Headers and footers.</li></ol>
    <p>لو راح تستخدم «طباعة مباشرة (Zebra)» بالخطوة 3، تقدر تتجاوز هذي النقطة كليًا — المقاس يُرسل تلقائيًا مع كل طباعة.</p>
    <h4>ج) معايرة اللاصقات (Calibration) — كل ما تغيّر رول اللاصقات</h4>
    <p>الطابعة لازم «تتعرّف» على حجم فجوة القص بين اللاصقات الفعلية المحمّلة بيها:</p>
    <ul><li>الطريقة اليدوية: أطفي الطابعة، اضغط زر التغذية (Feed) واستمر ضاغط وشغّلها، خليها تسحب كم لاصقة تلقائيًا لين تتعرف عليها.</li><li>أو ببرنامج Zebra المجاني <b>Zebra Setup Utilities</b> — فيه زر «Calibrate» مباشر وأسهل.</li></ul>
    <h4>د) تسمية الطابعة باسم واضح وحيد</h4>
    <p>لو ظهرت أكثر من نسخة بنفس الاسم تقريبًا (مثل «GK420T» و«GK420T (Copy 1)») بقائمة طابعات ويندوز، فهذا تسجيل مكرّر بالخطأ. تأكد أيهما المتصلة فعليًا (Printer properties ← Ports، أو جرّب «Print a test page»)، واحذف المكرّرة، وغيّر اسم الصحيحة لاسم واضح.</p></div></div>
  <div class="in-s"><span class="in-n">3</span><div><b>تفعيل الطباعة المباشرة (Zebra) — اختياري لكن أدق وأسرع</b><p>مرة وحدة لكل جهاز يطبع منه.</p>
    <div class="x-ban warn" style="margin:6px 0">{!! I::ic('warn', 14) !!}<span><b>انتبه لا تلخبط بين البرامج:</b> «Zebra Setup Utilities» و«Zebra Font Downloader» برامج مختلفة ولا تكفي وحدها. الأداة المطلوبة لهذي الميزة اسمها <b>Zebra Browser Print</b>.</span></div>
    {!! $dl('ZebraBrowserPrint-Setup.exe', 'برنامج Zebra Browser Print (لويندوز)', 'نزّله وثبّته على جهاز الويندوز المتصل بالطابعة — هو اللي يفعّل زر «طباعة مباشرة»', 'download') !!}
    <ol><li>شغّل الملف بعد التنزيل وثبّته عادي (Next ← Next ← Finish) على جهاز الويندوز المتصل بالطابعة فعليًا.</li><li>اذهب إلى <a href="{{ route('settings.printers.index') }}">الإعدادات ← الطابعات</a> وأضف طابعتك بالنظام (اسم + دقة DPI — القيمة الافتراضية 203 تناسب أغلب طابعات زيبرا المكتبية زي GK420T).</li><li>روح لصفحة <a href="{{ route('print-cards.index') }}">طباعة باركود</a>، ابحث عن قطعة أو أكثر وأضفها، واضغط زر <b>«طباعة مباشرة (Zebra)»</b>.</li></ol>
    <p><b>ملاحظتان مهمتان:</b> طابعات الليبل الحرارية (زي GK420T) تطبع أبيض/أسود فقط — أي ألوان بالتصميم تُتجاهل. والخط المدمج بالطابعة لاتيني فقط، فحقول عربية (اسم القطعة، الوصف) قد لا تظهر بشكل صحيح بهذا المسار — الحقول الرقمية (الكود، الوزن، السعر) تطبع سليمة دائمًا.</p></div></div>
</section>
<div class="in-c"><div class="in-o"><h4>{!! I::ic('printer', 15) !!} طباعة الكروت (HTML / Ctrl+P) <span class="x-chip c-ok">الافتراضي</span></h4><ul><li>لا تحتاج أي تثبيت — تعمل من المتصفح.</li><li>مناسبة لأي طابعة ولفة ليبل بمقاس محدد.</li><li>تحتاج ضبط المقاس والهوامش بنافذة الطباعة أول مرة.</li></ul></div>
  <div class="in-o"><h4>{!! I::ic('printer', 15) !!} طباعة مباشرة (Zebra) <span class="x-chip c-i">اختياري</span></h4><ul><li>أدق وأسرع: أوامر ZPL تذهب للطابعة مباشرة، ولا تحتاج ضبط مقاس بويندوز.</li><li>تحتاج تثبيت Zebra Browser Print على كل جهاز يطبع.</li><li>لطابعات زيبرا (ZPL) فقط، وتُضاف كبديل ولا تلغي مسار HTML.</li></ul></div></div>
<div class="x-ban warn">{!! I::ic('warn', 14) !!}<span>إن خرج الكرت مقصوصًا أو بحجم مصغّر فالسبب غالبًا هامش الطابعة أو التحجيم؛ جرّب «التحجيم الفعلي 100%» وهامش «بلا».</span></div>
</div>@include('v2.settings._rail')</div></div></div>
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+P</kbd> طباعة التعليمات</span>@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._sys-js')
  $('#bPr').addEventListener('click', function () { window.print(); });
});
</script>
@endpush
