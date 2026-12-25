{{-- تثبيت تذييل/إجماليات صفحات القوائم أسفل الشاشة دائمًا (فارغة/قليلة الصفوف/كثيرة) — يُضمَّن مرة واحدة من v2.layouts.gk فيشمل كل صفحة فيها .cmp-sub.lst-page.
     السبب: غلاف الصفحة (.cmp-shell) يُعطى ارتفاعًا ثابتًا = ارتفاع الشاشة − شريط الحالة، ثم .lst-body/.lst-card/.lst-scroll تتمدد بـ flex:1 فيبقى التذييل بالقاع.
     القاعدة القديمة بالصفحات كانت (100vh − 56px) وتفترض شريط المضيف 36px داخل الإطار (غير صحيح داخل نافذة iframe) ولا تحسب تكبير/تصغير الواجهة (html{zoom}):
     النتيجة فراغ 36px تحت البطاقة عند 100%، وتذييل «عائم» بمنتصف الشاشة عند <100%، وتجاوز للشاشة عند >100%.
     --v2-zoom يُحدَّث بالسكربت أدناه (ومراقَب لتغيّر الزوم لحظيًا). --v2-scale = تصغير .v2-main (0.92). 22px = شريط الحالة السفلي (--tb-status-h) ويتكبّر مع الزوم. --}}
<style>
/* داخل نافذة iframe: الغلاف (ومعه شريط الحالة) يملأ ارتفاع الإطار بالـ flex بدل حساب ثابت (−22px) كان يترك فراغًا أسفل الصفحة */
html{--v2-zoom:1}
body.v2b.min-h-screen{min-height:calc(100dvh / var(--v2-zoom,1))!important}
/* داخل النافذة: الصفحة بارتفاع الإطار بالضبط (لا تتمدد مع كثرة الصفوف) — التمرير داخل الجدول فقط، فيبقى الذيل وشريط الحالة ظاهرين */
html.v2-framed body.v2b.min-h-screen{height:calc(100dvh / var(--v2-zoom,1));overflow:hidden}
/* صفحات غير القوائم (نماذج/مستندات طويلة): الجسم بارتفاع الإطار فلازم يتمرر داخليًا وإلا انقطع المحتوى */
html.v2-framed body.v2b.min-h-screen:not(:has(.lst-page)){overflow-y:auto}
html.v2-framed body.v2b.min-h-screen:has(.lst-page){position:fixed;inset:0;height:auto;min-height:0!important}
html.v2-framed .v2-main:has(.gk-root .lst-page){min-height:0}
html.v2-framed .v2-main:has(.gk-root .lst-page)>.gk-root.cmp-framed{min-height:0!important}
html:not(.v2-framed) .v2-main:has(.gk-root .lst-page)>.gk-root.cmp-framed{min-height:calc((100dvh / var(--v2-zoom,1) - 36px - 22px) / var(--v2-scale,1))!important}
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell:has(.lst-page){display:flex!important;flex-direction:column;min-height:0!important;flex:1 1 auto;height:auto!important}
html:not(.v2-framed) .gk-root.cmp-framed .pv2 .cmp-shell:has(.lst-page){display:flex!important;flex-direction:column;min-height:0!important;height:calc((100dvh / var(--v2-zoom,1) - 36px - 22px) / var(--v2-scale,1))!important}
.gk-root .pv2 .cmp-shell:has(.lst-page)>.cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-page>.lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-page>.lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-page .lst-card>.lst-scroll{flex:1;min-height:0}
/* صف الإجماليات يتبع آخر صف ويلتصق (sticky) بأسفل منطقة التمرير عند كثرة الصفوف فقط — مثل غيارك (بدون صف مالئ) */
.gk-root .lst-page .lst-scroll>table.lst-grid>tfoot td{position:sticky;bottom:0;z-index:3}
</style>
<script>(function(){var d=document.documentElement;function s(){var z=String(parseFloat(d.style.zoom)||1);if(d.style.getPropertyValue('--v2-zoom')!==z)d.style.setProperty('--v2-zoom',z)}s();new MutationObserver(s).observe(d,{attributes:true,attributeFilter:['style']})})();</script>
