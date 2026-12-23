{{-- V2 · شريط «معاينة الطباعة» للتقرير الموحّد (A-2-report-print). يُضمَّن من print/report.blade.php لمستخدمي V2 فقط (@includeWhen(ui_v2(), …)).
     لا يطبع (no-print). المتغيرات من القالب الأب: $title $pageWidth $pageHeight. زر «أبيض وأسود» يبدّل صنف strict-monochrome الموجود أصلًا بالقالب. --}}
@php
    $paper = ($pageWidth ?? 210) == 210 && ($pageHeight ?? 297) == 297 ? 'A4 عمودي' : (($pageWidth ?? 210) == 297 && ($pageHeight ?? 297) == 210 ? 'A4 أفقي' : rtrim(rtrim(number_format($pageWidth ?? 210, 1), '0'), '.').'×'.rtrim(rtrim(number_format($pageHeight ?? 297, 1), '0'), '.').' مم');
@endphp
<style>
@media screen{
 .print-fab{display:none!important}
 body{background:#8d949f!important;padding-top:0!important}
 .rp-bar{position:sticky;top:0;z-index:50;background:#16233b;color:#fff;display:flex;flex-wrap:wrap;gap:6px 10px;align-items:center;padding:6px 14px;font:12px/1.4 "IBM Plex Sans Arabic",Tajawal,sans-serif}
 .rp-bar b{font-size:13px}.rp-bar .sp{flex:1}
 .rp-bar a,.rp-bar button{display:inline-flex;align-items:center;gap:6px;height:24px;padding:0 12px;border:1px solid #6b7a96;background:#26354f;color:#fff;font:inherit;border-radius:3px;cursor:pointer;text-decoration:none}
 .rp-bar .p{background:#0b57d0;border-color:#0b57d0}.rp-bar [aria-pressed=true]{background:#fff;color:#16233b;border-color:#fff}
 .rp-bar kbd{font:inherit;direction:ltr;opacity:.85}
 body{padding-top:0!important}.print-page{margin-top:14px!important;margin-bottom:14px!important}
}
</style>
<div class="rp-bar no-print" role="toolbar" aria-label="معاينة الطباعة">
    <b>معاينة الطباعة</b>
    <span>{{ $title }} · {{ $paper }}</span>
    <span class="sp"></span>
    <button type="button" id="rpMono" aria-pressed="false">أبيض وأسود</button>
    <a href="{{ route('settings.printing') }}" id="rpTpl">تغيير القالب</a>
    <button type="button" class="p" id="rpPrint">طباعة <kbd dir="ltr">Ctrl+P</kbd></button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var page = document.querySelector('.print-page');
    var mono = document.getElementById('rpMono');
    mono.addEventListener('click', function () {
        var on = page.classList.toggle('strict-monochrome');
        mono.setAttribute('aria-pressed', String(on));
    });
    if (location.hash.indexOf('mono') !== -1) mono.click();
    // على الشاشات الضيقة تُصغَّر الورقة لتناسب العرض (المعاينة فقط؛ الطباعة الفعلية لا تتأثر)
    function fit() {
        page.style.zoom = '';
        var w = page.getBoundingClientRect().width, vw = document.documentElement.clientWidth;
        if (w > vw - 8) page.style.zoom = String(Math.max(0.25, (vw - 8) / w));
    }
    fit(); window.addEventListener('resize', fit);
    window.addEventListener('beforeprint', function () { page.style.zoom = ''; });
    window.addEventListener('afterprint', fit);
    document.getElementById('rpPrint').addEventListener('click', function () { window.print(); });
});
</script>
