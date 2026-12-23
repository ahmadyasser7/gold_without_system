{{-- أنماط صفحات «النظام» من الإعدادات V2 (10–18) — منقولة من docs/design-proposals/settings/_lib.cjs (قيم مقيسة من غيارك: بطاقة حد #b9c0cb، رأس بطاقة 24px #e9ecf1،
     تسمية 12/700 #46556f، حقل 24px حد #8f9aab radius 2، رأس جدول 22px، زر رئيسي سليت #3a4a66، تفعيل #155eef). محصورة بـ .gk-root. --}}
<style>
.gk-root{--acc:#3a4a66;--acc-d:#26334b;--acc-t:#eef1f6;--on:#155eef}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root #page.lst-page{flex:1 1 0;min-height:0;background:#f0f0f0;display:flex;flex-direction:column}
.gk-root .ac{flex:1 1 0;min-height:0;display:flex;flex-direction:column;background:#f0f0f0;padding:0;font-size:12.5px;color:#16233b}
.gk-root .x-ic{flex:none;vertical-align:-2px;display:inline-block}
.gk-root .ui-btn--primary{background:var(--acc)!important;border-color:var(--acc-d)!important;color:#fff!important}
.gk-root .ui-btn--primary .dv-k{color:#16233b;background:#fff}
.gk-root .x-wrap{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1fr) 190px;gap:8px;padding:8px 10px 6px;align-items:start;overflow:auto}
.gk-root .x-wrap.nr{grid-template-columns:minmax(0,1fr)}
.gk-root .x-main{display:flex;flex-direction:column;gap:8px;min-width:0}
.gk-root .x-card{background:#fff;border:1px solid #b9c0cb;min-width:0;overflow-x:auto}
.gk-root .x-card>h3{margin:0;min-height:24px;display:flex;align-items:center;gap:6px;padding:2px 10px;background:#e9ecf1;font-size:12.5px;font-weight:700;color:#16233b}
.gk-root .x-card>h3 .sp{flex:1}.gk-root .x-card>h3 .x-n{font-weight:600;color:#46556f}
.gk-root .x-pad{padding:8px 10px;display:flex;flex-direction:column;gap:8px}
.gk-root .x-g{display:grid;grid-template-columns:repeat(var(--c,2),minmax(0,1fr));gap:8px 12px}.gk-root .x-g .full{grid-column:1/-1}
.gk-root .x-f{display:flex;flex-direction:column;gap:2px;min-width:0}
.gk-root .x-l{font-size:12px;font-weight:700;color:#46556f}.gk-root .x-l i{color:#c4293a;font-style:normal;margin-inline-start:3px}
.gk-root .x-i{height:24px;box-sizing:border-box;width:100%;border:1px solid #8f9aab;border-radius:2px;background:#fff;padding:0 8px;font:inherit;font-size:12.5px;color:#16233b}
.gk-root .x-i:focus{outline:2px solid #c9d6ee;border-color:var(--acc)}
.gk-root textarea.x-i{height:auto;padding:4px 8px;line-height:1.6}.gk-root select.x-i{padding-inline-end:4px}
.gk-root .x-i.ltr{direction:ltr;text-align:left}.gk-root .x-i.mono,.gk-root .mono{font-family:'IBM Plex Mono',ui-monospace,monospace}
.gk-root .x-h{margin:0;color:#6b7893;font-size:12px;line-height:1.6}
.gk-root .x-err{margin:0;color:#c4293a;font-size:12px;font-weight:600}
.gk-root .x-ban{display:flex;align-items:center;gap:8px;padding:5px 10px;border:1px solid #c9d1de;background:#f3f5f9;color:#33415c;line-height:1.6}
.gk-root .x-ban.ok{background:#eaf7ef;border-color:#bfe3cc;color:#14663a}.gk-root .x-ban.warn{background:#fff6e5;border-color:#f1d9a6;color:#8a5a00}.gk-root .x-ban.bad{background:#fdecee;border-color:#f3c1c7;color:#a3202f}
.gk-root .x-tg{position:relative;flex:none;width:34px;height:18px;border-radius:9px;background:#b9c0cb;border:0;padding:0;cursor:pointer;transition:background .15s}
.gk-root .x-tg::after{content:"";position:absolute;top:2px;inset-inline-start:2px;width:14px;height:14px;border-radius:50%;background:#fff;transition:inset-inline-start .15s}
.gk-root .x-tg.on{background:var(--on)}.gk-root .x-tg.on::after{inset-inline-start:18px}.gk-root .x-tg:disabled{opacity:.55;cursor:not-allowed}
.gk-root .x-row{display:flex;align-items:center;gap:12px;padding:7px 10px;border-bottom:1px solid #e4e7ec}.gk-root .x-row:last-child{border-bottom:0}.gk-root .x-row>div{flex:1;min-width:0}.gk-root .x-row b{display:block;font-size:12.5px;color:#16233b}.gk-root .x-row span.d{display:block;color:#6b7893;font-size:12px;line-height:1.5}
.gk-root .x-seg{display:inline-flex}.gk-root .x-seg button{border:1px solid #8f9aab;margin-inline-start:-1px;background:#fff;height:22px;padding:0 10px;font:inherit;font-size:12px;cursor:pointer;color:#46556f}.gk-root .x-seg button.on{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:700}.gk-root .x-seg button:first-child{border-start-start-radius:2px;border-end-start-radius:2px}.gk-root .x-seg button:last-child{border-start-end-radius:2px;border-end-end-radius:2px}
.gk-root .x-chip{display:inline-block;border-radius:2px;padding:0 6px;font-size:11px;line-height:16px;font-weight:600}.gk-root .c-ok{background:#e7f6ee;color:#1b7a43}.gk-root .c-w{background:#fff3e0;color:#b54708}.gk-root .c-b{background:#fdecee;color:#c4293a}.gk-root .c-n{background:#eef1f5;color:#556}.gk-root .c-i{background:#e8efff;color:#1d4ed8}
.gk-root .x-card table{width:100%;border-collapse:collapse}.gk-root .x-card th,.gk-root .x-card td{white-space:nowrap}.gk-root .x-card td.w,.gk-root .x-card th.w{width:100%;white-space:normal}.gk-root .x-card td .x-i{height:22px}
.gk-root .x-lnk{color:#1d4ed8;text-decoration:underline;cursor:pointer;background:none;border:0;font:inherit;padding:0}
.gk-root .x-lnk.dng{color:#c4293a}
.gk-root .x-foot{display:flex;align-items:center;gap:12px;padding:0 10px;min-height:24px;background:#f0f0f0;border:1px solid #c3c9d3;font-size:12px;color:#46556f}.gk-root .x-foot .sp{flex:1}
.gk-root .x-dirty{display:none}.gk-root .dirty .x-dirty{display:inline-block}
.gk-root .x-form{display:contents}
.gk-root .ac-dlg{position:fixed;inset:0;z-index:70;background:rgba(20,28,45,.45);display:grid;place-items:center}.gk-root .ac-dlg[hidden]{display:none!important}
.gk-root .ac-dlg>form,.gk-root .ac-dlg>div{background:#fff;border:1px solid #8f9aab;width:min(92%,var(--dw,460px));max-height:90vh;overflow:auto}
.gk-root .ac-dlg h3{margin:0;min-height:26px;display:flex;align-items:center;padding:2px 10px;background:#e9ecf1;font-size:12.5px;font-weight:700}
.gk-root .ac-dlg .b{padding:8px 10px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .ac-dlg .b .full{grid-column:1/-1}
.gk-root .ac-dlg .a{display:flex;gap:6px;padding:8px 10px;border-top:1px solid #d0d4da;background:#f7f8fa}
.gk-root .x-ck{display:flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer}.gk-root .x-ck input{width:13px;height:13px}
@media(max-width:760px){.gk-root .x-2c,.gk-root .nv,.gk-root .cb,.gk-root .in-c{grid-template-columns:minmax(0,1fr)!important}.gk-root .cb{overflow:auto}.gk-root .cb-p.pal{order:0}.gk-root .cb-stage{order:1;min-height:0}.gk-root .cb-p{order:2}.gk-root .cb-pv{position:static}.gk-root .ac-dlg .b{grid-template-columns:1fr}}
</style>
