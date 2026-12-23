{{-- زر طباعة عائم مشترك لصفحات الطباعة المستقلة (لا يظهر بالورق، ولا يحتاج app.js).
     مقاس الورق لا يُختار من هنا: كل صفحة طباعة تكتب @page size لنوع مستندها (A4 أو A5 أفقي)،
     والمتصفح هو من يضبط إعدادات نافذة الطباعة. --}}
<style>
    .print-fab { position: fixed; top: 14px; left: 14px; z-index: 9999; display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: 0; border-radius: 12px; background: #7F1D2D; color: #fff; font: 700 14px/1 inherit; font-family: inherit; cursor: pointer; box-shadow: 0 6px 18px rgba(15, 23, 42, .25); }
    .print-fab:hover { background: #0f4023; }
    @media print { .print-fab { display: none !important; } }
</style>
<button type="button" class="print-fab no-print" onclick="window.print()" title="طباعة (Ctrl+P)">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    طباعة
</button>
