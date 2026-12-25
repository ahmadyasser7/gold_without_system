{{-- إصلاحات مشتركة لصفحات عرض المستند (dv-sheet): ملء ارتفاع الإطار، عدم تداخل شريط التفاصيل مع شريط الدفع، نافذة التعليقات/المرفقات بعمودين، إلغاء الحشوة السفلية. مصدرها فاتورة البيع؛ تُضمَّن بصفحات العرض الأخرى حتى لا تتكرر الإصلاحات. --}}
<style>
/* ملء ارتفاع الشاشة داخل غلاف V2 (الغلاف لا يحسب شريط المضيف 36px ولا شريط الحالة 20px). تُنقل للمخطط العام إن اعتمدها الأفق 1. */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .pv2 .cmp-shell__main .dv-sheet{flex:1;min-height:0;display:flex;flex-direction:column}
/* شاشة قصيرة: جدول البنود كان يحتفظ بحدّ أدنى 170px فيُدفع شريط التفاصيل (المستندات المرتبطة…) خلف شريط الدفع والإجماليات. نخفض الحد الأدنى ليتقلص الجدول ويبقى الشريطان ظاهرين تحت دون تداخل. */
.gk-root .dv-body:has(>.dv-dock)>.dv-lines{min-height:56px}
.gk-root .dv-sheet>.dv-bot{position:static}
/* نافذة التعليقات والمرفقات: عمودان متساويان ببطاقتين مرتبتين، حقل التعليق بعرض كامل وزر الإضافة تحته، وحالات فارغة واضحة */
#pop-notes.dv-pop{width:min(760px,100%)}
#pop-notes .p56t-panels{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px;padding:10px;margin-top:0;align-items:stretch}
#pop-notes .p56t-panels__main,#pop-notes .p56t-panels__side{display:flex;flex-direction:column;gap:8px;padding:10px 12px;background:#f8fafc;border:1px solid #dbe2ec;border-radius:4px}
#pop-notes h4{margin:0 0 2px;padding-bottom:6px;border-bottom:1px solid #dbe2ec;font-size:13px;display:flex;align-items:center;gap:6px}
#pop-notes h4 .dv-n,#pop-notes>h3 .dv-n{margin-inline-start:0}
#pop-notes .dv-none{margin:0;padding:14px 0;text-align:center;color:#8a98b0;font-size:12.5px}
#pop-notes .dv-cm{max-height:150px;overflow:auto;margin:0}
#pop-notes .dv-cmf{flex-direction:column;align-items:stretch;gap:6px;margin-top:auto}
#pop-notes .dv-cmf textarea{width:100%;min-height:62px;resize:vertical;padding:6px 8px;border:1px solid #b9c0cb;border-radius:3px;background:#fff}
#pop-notes .dv-cmf textarea:focus{outline:2px solid var(--c-brand,#155eef);outline-offset:-1px}
#pop-notes .dv-cmf .ui-btn,#pop-notes #flForm .ui-btn{align-self:flex-start}
#pop-notes #flForm{margin-top:auto;display:flex}
@media(max-width:700px){#pop-notes .p56t-panels{grid-template-columns:minmax(0,1fr)}}
/* الشريط الفارغ تحت شريط الدفع = حشوة سفلية في main#main (cmp-shell__main): قاعدة الشاشات اللمسية (pointer:coarse) تضع padding-bottom:16vh!important (~81px). صفحة المستند لا تحتاجها فنصفّرها */
html .gk-root .pv2 .cmp-shell__main:has(>.dv-sheet){padding-bottom:0!important}
/* داخل نافذة (iframe): الغلاف يملأ ارتفاع الإطار بالـ flex (كحساب القوائم) — كان الارتفاع الثابت يترك شريطًا فارغًا ملوّنًا تحت شريط الدفع وشريط الحالة غير ملاصق للأسفل */
html.v2-framed .gk-root.cmp-framed .pv2 .cmp-shell{height:auto!important;flex:1 1 auto}
.gk-root .pv2 .dv-sheet .dv-bot{position:static}
</style>
