{{-- أنماط صفحات الموظفين V2: ملء الارتفاع للقائمة + إضافات التصاميم المعتمدة (docs/design-proposals/employees/p-*.cjs) محصورة بـ .gk-root.
     باقي المظهر من CSS غيارك المُصرَّف (usr-*, lst-*, emp-*, ua-*, ui-*). --}}
<style>
.gk-root [hidden]{display:none!important}
@media(min-width:641px){.gk-root .tt-bar--one .tt-fold{display:none}}
.gk-root{--tt:#475569}
.gk-root .tt-bar{--tt:#475569}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
/* قائمة الموظفين */
.gk-root .lst-count b{font-weight:700}
html .gk-root .emp-page .lst-fbtn{display:inline-flex!important}html .gk-root .emp-page .lst-fpanel[hidden]{display:none!important}
.gk-root .em-ws{display:inline-flex;gap:4px;flex-wrap:nowrap;white-space:nowrap}
.gk-root .em-ws i.em-more{background:#e6f4f7;border-color:#b9dde4;color:#0b7285}
.gk-root .em-ws i{max-width:150px;overflow:hidden;text-overflow:ellipsis}
.gk-root .em-ws i{font-style:normal;font-size:10.5px;color:#4b5565;background:#eef1f5;border:1px solid #d0d7e2;padding:0 5px;line-height:15px}
/* ملف الموظف */
.gk-root .emp-pane__b .kv{display:grid;grid-template-columns:1fr 1fr;gap:0 24px;padding:6px 4px;margin:0}
.gk-root .emp-pane__b .kv>div{display:flex;justify-content:space-between;gap:12px;padding:6px 8px;border-bottom:1px solid #e3e7ee;font-size:12.5px}
.gk-root .emp-pane__b .kv dt{color:#566070}
.gk-root .emp-pane__b .kv dd{margin:0;font-weight:600}
.gk-root .emp-pane__b h3.sub{font-size:13px;margin:10px 4px 4px;color:#16233b}
.gk-root .em-g3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding:6px 4px}
.gk-root .em-gc{border:1px solid #d0d4da;padding:8px 10px;background:#fff}
.gk-root .em-gc b{display:block;font-size:12.5px}
.gk-root .em-gc span{font-size:11.5px;color:#566070}
.gk-root .em-gc .n{font-size:18px;font-weight:700;color:#16233b;display:block;margin-top:2px}
.gk-root .ui-table__head{display:flex;align-items:center}
/* نموذج الموظف */
.gk-root .usr-it[disabled]{opacity:.55;cursor:default}
.gk-root .em-tot{display:flex;align-items:center;gap:10px;padding:8px 12px;border-top:1px solid #d0d4da;background:#f4f6f9}
.gk-root .em-tot small{color:#566070;font-size:11.5px}
.gk-root .em-tot b{font-size:19px}
.gk-root .em-tot i{font-style:normal;font-size:11px;color:#566070}
.gk-root .em-tot .sp{flex:1}
.gk-root .em-ws-t td,.gk-root .em-ws-t th{padding:4px 8px}
.gk-root .em-wsx td{background:#f7f9fc;padding:6px 12px 10px}
.gk-root .em-wsx .usr-fg{padding:0}
.gk-root .em-err{color:#b91c1c;font-size:11.5px;margin:3px 0 0}
.gk-root .ui-input.is-bad{border-color:#c4293a;background:#fff8f8}
/* مصفوفة الصلاحيات */
.gk-root .usr-lay[data-mode=none] .perm-wrap,.gk-root .usr-lay[data-mode=admin] .perm-wrap{opacity:.45;pointer-events:none;filter:grayscale(.4)}
.gk-root .perm-lock{display:none;padding:6px 12px;font-size:12px;border-bottom:1px solid #d0d4da;background:#fff7e6;color:#8a5a00}
.gk-root .usr-lay[data-mode=none] .perm-lock,.gk-root .usr-lay[data-mode=admin] .perm-lock{display:block}
.gk-root .perm-wrap .usr-br__nm small{display:block;font-size:10.5px;color:#6b7686;font-weight:400}
.gk-root .em-who{display:flex;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid #d0d4da;background:#f7f9fc}
.gk-root .em-who b{font-size:13px}
.gk-root .em-who small{color:#566070}
/* سجل النشاط */
.gk-root .ua-split{min-height:0}
</style>
<style>
.gk-root .rep-row .ui-chip{white-space:nowrap}
.gk-root .rep-row td:nth-child(2){width:1%}
</style>
<style>
.gk-root #grid.ua-tbl{table-layout:fixed;width:100%}
.gk-root #grid.ua-tbl th:nth-child(1){width:64px}
.gk-root #grid.ua-tbl th:nth-child(2){width:84px}
.gk-root #grid.ua-tbl th:nth-child(3){width:310px}
.gk-root #grid.ua-tbl th:nth-child(4){width:130px}
.gk-root #grid.ua-tbl th:nth-child(6){width:110px}
.gk-root #grid.ua-tbl td{overflow-wrap:anywhere;white-space:normal}
</style>
<style>
.gk-root .lst-foot__note{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;display:inline-flex;align-items:center;gap:4px}
</style>
