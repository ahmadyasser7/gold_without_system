{{-- أنماط صفحات العملاء والموردين (مأخوذة حرفيًا من التصاميم المعتمدة docs/design-proposals/customers-suppliers/*) محصورة بـ .gk-root --}}
<style>
/* تعويض تكبير/تصغير المتصفح الداخلي (html{zoom}): ارتفاع الغلاف 100dvh بدون قسمته على الزوم فيترك فراغًا تحت الصفحة عند <100% ويفيض عند >100%.
   --v2-zoom يُحدَّث من السكربت أدناه (ومراقب لتغيّر الزوم لحظيًا). التصحيح محصور بصفحات الأطراف حتى يُعمَّم في الغلاف المشترك. */
html{--v2-zoom:1}
/* نافذة داخل iframe المضيف: لا شريط علوي داخلها فلا يُطرح 36px من الارتفاع (يبقى فقط شريط الحالة ~20px) وإلا ظهر فراغ ~56px أسفل الصفحة */
html.v2-framed .gk-root .pv2 .cmp-shell{height:calc((100dvh / var(--v2-zoom,1) - 20.5px) / var(--cmp-scale,.92))}
body.v2b.min-h-screen{min-height:calc(100dvh / var(--v2-zoom,1))!important}
.v2-main:has(.gk-root)>.gk-root.cmp-framed{min-height:calc((100dvh / var(--v2-zoom,1) - 36px - 22px) / var(--v2-scale,1))!important}
</style>
<script>(function(){var d=document.documentElement;function s(){var z=String(parseFloat(d.style.zoom)||1);if(d.style.getPropertyValue('--v2-zoom')!==z)d.style.setProperty('--v2-zoom',z)}s();new MutationObserver(s).observe(d,{attributes:true,attributeFilter:['style']})})();</script>
<style>
.gk-root{--tt:#0b7285}
.gk-root .tt-bar{--tt:#0b7285}.gk-root .tt-pg.is-on{border-color:#0b7285;background:#0b7285;color:#fff}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100dvh / var(--v2-zoom,1) - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page{flex:1;display:flex;flex-direction:column;min-height:0}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}
.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root .lst-flt .ui-date__chev{display:none}
.gk-root .lst-scroll:focus,.gk-root .lst-scroll:focus-visible{outline:none}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .lst-over{background:#fdecee;color:#c4293a;border-radius:3px;padding:0 6px;font-size:11px}

.gk-root .st-sum{display:flex;gap:0;border:1px solid var(--c-line);background:#fff;margin:8px 10px 0;border-radius:4px;flex-wrap:wrap}
.gk-root .st-sum>div{padding:7px 16px;border-inline-start:1px solid var(--c-line);display:flex;gap:8px;align-items:baseline;font-size:12px;color:var(--c-muted)}
.gk-root .st-sum>div:first-child{border-inline-start:0}
.gk-root .st-sum b{font-size:15px;color:var(--c-ink)}
.gk-root .st-sum .big b{font-size:17px;color:#0b7285}
.gk-root .st-sum .big.cr b{color:#b4540a}
.gk-root .st-flt{display:flex;gap:8px;align-items:center;margin:8px 10px 0;flex-wrap:wrap}
.gk-root .st-pick{position:relative;flex:1;min-width:260px}
.gk-root .st-pick__box{display:flex;flex-wrap:wrap;gap:4px;align-items:center;border:1px solid var(--c-line);background:#fff;border-radius:4px;padding:3px 6px;min-height:28px;cursor:text}
.gk-root .st-pick__box input{border:0;outline:0;flex:1;min-width:90px;font:inherit;font-size:12px;background:transparent}
.gk-root .st-chip{display:inline-flex;gap:5px;align-items:center;background:#e6f4f7;color:#0b7285;border-radius:3px;padding:1px 6px;font-size:12px}
.gk-root .st-chip button{border:0;background:none;color:inherit;cursor:pointer;font-size:13px;line-height:1;padding:0}
.gk-root .st-dd{position:absolute;top:100%;inset-inline:0;z-index:30;background:#fff;border:1px solid var(--c-line);box-shadow:0 6px 18px rgba(11,42,134,.14);max-height:210px;overflow:auto;border-radius:4px;margin-top:2px}
.gk-root .st-dd div{padding:5px 10px;font-size:12px;cursor:pointer;display:flex;gap:8px}
.gk-root .st-dd div:hover,.gk-root .st-dd div.on{background:#eef7f9}
.gk-root .st-dd .mono{color:#0b7285}
.gk-root .st-all{display:flex;gap:5px;align-items:center;font-size:12px;white-space:nowrap}
.gk-root .st-per{display:flex;gap:5px;align-items:center;font-size:12px;color:var(--c-muted)}
.gk-root .st-per input{width:118px}
.gk-root .st-body{flex:1;min-height:0;overflow:auto;margin:8px 10px 0;display:flex;flex-direction:column;gap:10px}
.gk-root .st-blk{border:1px solid var(--c-line);background:#fff;border-radius:4px}
.gk-root .st-blk__h{display:flex;gap:10px;align-items:baseline;padding:6px 10px;background:#f1f6f8;border-bottom:1px solid var(--c-line);font-size:13px;font-weight:600}
.gk-root .st-blk__h .mono{color:#0b7285}
.gk-root .st-blk__h .sp{flex:1}
.gk-root .st-blk__h span.m{font-weight:400;color:var(--c-muted);font-size:12px}
.gk-root .st-blk table{width:100%}
.gk-root .st-op td{background:#fffbe9;color:#6b5a1a}
.gk-root .st-note{padding:5px 12px;font-size:11px;color:var(--c-muted)}
.gk-root .st-kind{display:inline-block;border-radius:3px;padding:0 6px;font-size:11px;line-height:17px}
.gk-root .k-inv{background:#e8efff;color:#1d4ed8}
.gk-root .k-pay{background:#e7f6ee;color:#1b7a43}
.gk-root .k-ret{background:#fff3e0;color:#b54708}
.gk-root .k-op{background:#eee;color:#555}
.gk-root .st-grand{border:1px solid #0b7285;background:#f1f9fb;border-radius:4px;padding:7px 12px;font-size:13px;display:flex;gap:18px;flex-wrap:wrap}
.gk-root .st-empty{padding:40px;text-align:center;color:var(--c-muted);font-size:13px}
.gk-root .st-tabs{margin:8px 10px 0;display:flex;gap:0}
.gk-root .st-flt .ui-input,.gk-root .st-flt .ui-btn{height:28px;min-height:28px;padding-block:0;font-size:12px;box-sizing:border-box}
.gk-root .st-flt .ui-input{width:128px}
.gk-root .st-sum{margin:0;border:0;border-radius:0;border-bottom:1px solid var(--c-line);padding:0 8px}
.gk-root .st-sum>div{padding:6px 14px;border:0;gap:6px}
.gk-root .st-flt{margin:0;padding:6px 10px;border-bottom:1px solid var(--c-line);background:#fff;flex-wrap:nowrap;position:relative}
.gk-root .st-pick{flex:none;width:422px;min-width:0}
.gk-root .st-pick__box{min-height:22px;padding:2px 6px}
.gk-root .st-rng{color:var(--c-muted);font-size:12px}
.gk-root .st-fp{position:absolute;top:100%;inset-inline-end:10px;z-index:40;background:#fff;border:1px solid var(--c-line);box-shadow:0 8px 22px rgba(11,42,134,.16);padding:10px 12px;border-radius:4px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;width:520px}
.gk-root .st-body{margin:0;padding:0;gap:0;flex:1;overflow:auto;background:#fff}
.gk-root .st-blk{border-radius:0;border-width:0 0 1px}
.gk-root .st-single{flex:1;border:0}
.gk-root .st-body.st-multi{padding:8px 10px;gap:10px;background:transparent}
.gk-root .st-multi .st-blk{border-width:1px;border-radius:4px}
.gk-root .st-blk table{table-layout:auto}
.gk-root .st-blk th,.gk-root .st-blk td{white-space:nowrap}
.gk-root .st-blk th:nth-child(n){width:1%}
.gk-root .st-blk th:nth-child(4),.gk-root .st-blk td:nth-child(4){width:auto;white-space:normal}
.gk-root .st-op td{background:#fffdf0}
.gk-root .st-op td:last-child{font-weight:600}
.gk-root .st-bar{display:flex;gap:12px;padding:5px 12px;font-size:11px;color:var(--c-muted);border-top:1px solid var(--c-line);background:#fff;flex:none}
.gk-root .st-bar .sp{flex:1}
.gk-root .st-tabs{margin:0;padding:0}
.gk-root #page{background:#fff!important}
.gk-root .st-body{flex:1 1 0!important;display:block!important}
.gk-root .st-body.st-multi{display:flex!important}
.gk-root .st-single{min-height:100%}
.gk-root .st-sum>div{padding:4px 14px}
.gk-root .cp{display:flex;gap:10px;padding:10px;flex:1;min-height:0;overflow:auto;align-items:flex-start;background:#f0f0f0}
.gk-root .cp-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:10px}
.gk-root .cp-side{width:305px;flex:none;display:flex;flex-direction:column;gap:10px}
.gk-root .cp-card{background:#fff;border:1px solid var(--c-line);border-radius:4px}
.gk-root .cp-card>h3{margin:0;padding:6px 10px;font-size:13px;display:flex;gap:6px;align-items:center;border-bottom:1px solid var(--c-line);background:#fafcfd}
.gk-root .cp-pad{padding:8px 10px}
.gk-root .cp-id{display:flex;gap:10px;align-items:center;padding:10px}
.gk-root .cp-av{width:34px;height:34px;border-radius:6px;background:#e1eef2;color:#0b7285;display:grid;place-items:center;font-weight:700}
.gk-root .cp-id b{font-size:14px;display:block}
.gk-root .cp-id span{font-size:12px;color:var(--c-muted)}
.gk-root .cp-bal{margin:8px;border-radius:6px;padding:8px 10px;background:#fff4e5;border:1px solid #f5d3ae}
.gk-root .cp-bal .n{font-size:20px;font-weight:700;color:#b4540a}
.gk-root .cp-bal p{font-size:11.5px;color:var(--c-muted);margin:4px 0 8px}
.gk-root .cp-bal .r{display:flex;gap:6px}
.gk-root .cp-bal .r button{flex:1}
.gk-root .cp-kv{display:flex;justify-content:space-between;gap:8px;padding:5px 10px;font-size:12.5px;border-bottom:1px solid #f1f4f8}
.gk-root .cp-kv:last-child{border:0}
.gk-root .cp-kv span{color:var(--c-muted)}
.gk-root .cp-kpi{display:grid;grid-template-columns:repeat(7,1fr)}
.gk-root .cp-kpi>div{padding:14px 14px;border-inline-start:1px solid var(--c-line)}
.gk-root .cp-kpi>div:first-child{border:0}
.gk-root .cp-kpi small{display:block;color:var(--c-muted);font-size:12px}
.gk-root .cp-kpi b{font-size:18px;display:block;margin:2px 0}
.gk-root .cp-kpi em{white-space:nowrap;font-style:normal;font-size:11px;color:var(--c-muted)}
.gk-root .cp-age{display:grid;grid-template-columns:repeat(5,1fr)}
.gk-root .cp-age>div{padding:5px 12px;border-inline-start:1px solid var(--c-line);font-size:12px}
.gk-root .cp-age>div:first-child{border:0}
.gk-root .cp-age b{display:block;font-size:13px}
.gk-root .cp-age .p{color:var(--c-muted);font-size:11px}
.gk-root .cp-bar{height:10px;margin:6px 10px;display:flex;border-radius:2px;overflow:hidden;background:#e7ecf3}
.gk-root .cp-tabs{display:flex;gap:0;border-bottom:1px solid var(--c-line);background:#fafcfd}
.gk-root .cp-tabs button{border:0;background:none;padding:7px 14px;font:inherit;font-size:12.5px;cursor:pointer;border-inline-end:1px solid var(--c-line);color:var(--c-muted)}
.gk-root .cp-tabs button.on{background:#fff;color:#0b7285;font-weight:600;box-shadow:inset 0 -2px #0b7285}
.gk-root .cp-tabs b{font-weight:600;margin-inline-start:4px;color:var(--c-subtle)}
.gk-root .cp-t table{width:100%}
.gk-root .cp-t th,.gk-root .cp-t td{white-space:nowrap}
.gk-root .cp-t td.w,.gk-root .cp-t th.w{width:auto;white-space:normal}
.gk-root .cp-t th:not(.w){width:1%}
.gk-root .cp-note{display:flex;gap:8px;padding:8px 12px;font-size:12px;color:var(--c-muted);background:#fff;border:1px solid var(--c-line);border-radius:4px}
.gk-root .cp-rk{display:grid;grid-template-columns:1fr 1fr;gap:0}
.gk-root .cp-rk>div{padding:7px 12px;border-bottom:1px solid #f1f4f8;font-size:12.5px;display:flex;gap:8px;align-items:center}
.gk-root .cp-rk .d{width:8px;height:8px;border-radius:50%;flex:none}
.gk-root .d.ok{background:#1b7a43}
.gk-root .d.w{background:#d97706}
.gk-root .d.b{background:#c4293a}
.gk-root .cp-lvl{display:inline-block;padding:1px 8px;border-radius:3px;background:#e7f6ee;color:#1b7a43;font-size:12px}
.gk-root .cp-form{display:grid;grid-template-columns:repeat(3,1fr);gap:6px 14px;padding:10px}
.gk-root .cp-form label{font-size:11.5px;color:var(--c-muted);display:block}
.gk-root .cp-form div div{font-size:12.5px;color:var(--c-ink);padding:2px 0;border-bottom:1px dashed var(--c-line)}
.gk-root .st-kind{display:inline-block;border-radius:3px;padding:0 6px;font-size:11px;line-height:17px}
.gk-root .k-inv{background:#e8efff;color:#1d4ed8}
.gk-root .k-pay{background:#e7f6ee;color:#1b7a43}
.gk-root .k-ret{background:#fff3e0;color:#b54708}
.gk-root .k-qt{background:#efe9fb;color:#6b3fc4}
.gk-root .cp-pill{display:inline-flex;gap:4px;align-items:center;background:#e7f6ee;color:#1b7a43;border-radius:10px;padding:1px 9px;font-size:12px}
.gk-root .cp-nt{padding:8px 12px;border-bottom:1px solid #f1f4f8;font-size:12.5px}
.gk-root .cp-nt small{color:var(--c-muted);display:block;margin-top:2px}
.gk-root .cp-dlg{position:fixed;inset:0;z-index:70;background:var(--c-scrim);display:grid;place-items:center}
.gk-root .cp-dlg>div{background:#fff;border-radius:6px;padding:14px 16px;width:min(92%,460px);box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .cp-dlg h3{margin:0 0 8px;font-size:15px}
.gk-root .cp-dlg p{font-size:12.5px;color:var(--c-muted)}
.gk-root .cp-dlg .a{display:flex;gap:8px;margin-top:12px}
.gk-root .cp-warn{background:#fdecee;border:1px solid #f3c1c8;color:#9b1c2c;border-radius:4px;padding:7px 12px;font-size:12.5px}
.gk-root .cp-over{background:#fdecee;color:#c4293a;border-radius:3px;padding:0 6px;font-size:11px;margin-inline-start:6px}
.gk-root .pf{flex:1 1 0!important;height:100%;min-height:0;display:flex;flex-direction:column;background:#f0f0f0;padding:0 10px}
.gk-root .pf-tabs{display:flex;gap:2px;padding-top:8px}
.gk-root .pf-tabs{align-items:flex-end;border-bottom:1px solid #0b7285}
.gk-root .pf-tabs button{display:inline-flex;align-items:center;height:30px;margin-bottom:-1px;border:1px solid var(--c-line);border-bottom:1px solid #0b7285;background:#f6f8fb;padding:0 16px;font:inherit;font-size:12.5px;color:var(--c-muted);cursor:pointer;border-radius:3px 3px 0 0;position:relative}
.gk-root .pf-tabs button:hover:not(.on){background:#e6f4f7;color:#095c6b;border-color:#9fcdd6}
.gk-root .pf-tabs button.on{height:32px;background:#0b7285;color:#fff;font-weight:700;border-color:#0b7285}
.gk-root .pf-tabs button:focus{outline:none}
.gk-root .pf-tabs button:focus-visible{outline:2px solid #16233b;outline-offset:2px;z-index:2}
.gk-root .pf-tabs i{display:inline-block;background:#c4293a;color:#fff;border-radius:8px;font-style:normal;font-size:10px;padding:0 5px;margin-inline-start:6px}
.gk-root .pf-card{flex:1;min-height:0;overflow:auto;background:#fff;border:1px solid #0b7285;border-top:0;padding:10px 12px}
.gk-root .pf-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 12px;align-items:start}
@media(max-width:900px){.gk-root .pf-g{grid-template-columns:1fr 1fr}.gk-root .pf-fs .pf-g{grid-template-columns:repeat(2,minmax(0,1fr))}}
.gk-root .pf-g .full{grid-column:1/-1}
.gk-root .pf-f label{display:block;font-size:12.5px;margin-bottom:3px;font-weight:500}
.gk-root .pf-f label b{color:#c4293a}
.gk-root .pf-f input,.gk-root .pf-f select,.gk-root .pf-f textarea{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .pf-f textarea{height:56px;padding:6px 8px;line-height:1.6;resize:none}
.gk-root .pf-f input:disabled{background:#f3f5f9;color:#7a8699}
.gk-root .pf-f small{display:block;color:var(--c-muted);font-size:11.5px;margin-top:3px}
.gk-root .pf-f.err input,.gk-root .pf-f.err select{border-color:#c4293a;background:#fff8f8}
.gk-root .pf-f .em{color:#c4293a;font-size:11.5px;margin-top:3px}
.gk-root .pf-fs{border:1px solid var(--c-line);border-radius:3px;padding:4px 10px 8px;margin:8px 0 0;min-width:0}
.gk-root .pf-fs legend{font-size:12px;padding:0 6px}
.gk-root .pf-fs .pf-g{grid-template-columns:repeat(4,minmax(0,1fr))}
.gk-root .pf-info{display:flex;gap:8px;background:#f4f7fa;border:1px solid var(--c-line);padding:8px 12px;font-size:12px;border-radius:3px;margin-top:10px}
.gk-root .pf-info b{display:block;font-size:13px}
.gk-root .pf-bot{display:flex;gap:8px;align-items:center;padding:4px 10px;min-height:26px;background:#eef1f5;border:1px solid var(--c-line);border-top:0;flex:none}
.gk-root .pf-bot .acct{margin-inline-start:auto;font-size:11.5px;color:var(--c-muted);text-align:end}
.gk-root .pf-bot .acct b{display:inline-block;margin-inline-start:10px;font-size:12px;color:var(--c-ink)}
.gk-root .pf-errs{background:#fdecee;border:1px solid #f3c1c8;color:#9b1c2c;border-radius:3px;padding:7px 12px;font-size:12.5px;margin-bottom:10px}
.gk-root .pf-chk{display:flex;gap:6px;align-items:center;font-size:12.5px}
.gk-root .pf-chk input{width:auto;height:auto}
</style>
