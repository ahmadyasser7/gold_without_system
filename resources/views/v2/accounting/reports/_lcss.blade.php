@push('head')
<style>
.gk-root .lst-body{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body>.lst-card{flex:1;min-height:0;max-height:none;display:flex;flex-direction:column}
.gk-root .lst-body .lst-scroll{flex:1;min-height:0}
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column}
.gk-root .cmp-sub.lst-page,.gk-root #page{flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column}
.gk-root .lst-scroll{user-select:none;-webkit-user-select:none}.gk-root .lst-scroll input,.gk-root .lst-flt input{user-select:text;-webkit-user-select:text}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
.gk-root .vd{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center}
.gk-root .vd>form{background:#fff;border-radius:6px;width:min(94%,560px);max-height:92vh;display:flex;flex-direction:column;box-shadow:0 12px 40px rgba(0,0,0,.2)}
.gk-root .vd h3{margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px}
.gk-root .vd .b{padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px;overflow:auto}
.gk-root .vd .b label{display:block;font-size:12.5px;margin-bottom:3px}
.gk-root .vd .b input[type=text],.gk-root .vd .b input[type=number],.gk-root .vd .b select,.gk-root .vd .b textarea{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .vd .b textarea{height:54px;padding:6px 8px}.gk-root .vd .b .full{grid-column:1/-1}
.gk-root .vd .b .ck{display:flex;align-items:center;gap:6px;margin:0}.gk-root .vd .b .ck input{width:auto;height:auto}
.gk-root .vd .a{display:flex;gap:8px;padding:10px 16px;border-top:1px solid var(--c-line)}
</style>
@endpush
