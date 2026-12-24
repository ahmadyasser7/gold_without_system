@push('head')
<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0!important}
.gk-root .cmp-sub.rp-page,.gk-root #page{margin:0!important;border-radius:0!important;max-width:none!important;flex:1 1 0!important;min-height:0!important;background:#f0f0f0!important;display:flex!important;flex-direction:column;padding:8px 12px;gap:8px;overflow:auto}
.gk-root .rp-card{background:#fff;border:1px solid var(--c-line);border-radius:6px}
.gk-root .rp-flt{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px 12px;padding:8px 12px}
.gk-root .rp-flt label{display:block;font-size:12px;margin-bottom:3px;color:#444}
.gk-root .rp-in{box-sizing:border-box;height:26px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:13px;background:#fff;min-width:130px}
.gk-root .rp-in:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.15)}
.gk-root .rp-kpis{display:flex;flex-wrap:wrap;gap:8px}
.gk-root .rp-kpi{background:#fff;border:1px solid var(--c-line);border-radius:6px;padding:5px 14px;min-width:150px}
.gk-root .rp-kpi small{display:block;font-size:11.5px;color:#666}.gk-root .rp-kpi b{font-size:15px}
.gk-root .rp-kpi.ok b{color:#16856b}.gk-root .rp-kpi.bad b{color:#c4293a}
.gk-root .rp-alert{padding:7px 12px;border-radius:5px;font-size:13px;border:1px solid;background:#fdecee;border-color:#f0b4bb;color:#8a1a28}
.gk-root .rp-alert.ok{background:#e9f7f1;border-color:#a9dcc8;color:#0f6a50}
.gk-root .rp-alert.blu{background:#eaf1ff;border-color:#b6ccf5;color:#1d3f8a}
.gk-root .rp-t{width:100%;border-collapse:collapse}
.gk-root .rp-t th{height:24px;font-size:13px;font-weight:600;text-align:right;padding:0 10px;background:#e9ecf1;color:#000;border-bottom:1px solid var(--c-line);white-space:nowrap}
.gk-root .rp-t td{height:23px;padding:0 10px;border-bottom:1px solid #eef1f5;font-size:13px;white-space:nowrap}
.gk-root .rp-t .e{text-align:left}
.gk-root .rp-t tbody tr:hover{background:#f6f9ff}
.gk-root .rp-t tfoot td{font-weight:700;background:#f6f8fa;height:26px;border-top:1px solid var(--c-line)}
.gk-root .rp-t tr.g td{font-weight:700;background:#fafbfc}
.gk-root .rp-t tr.sec td{background:#eef3f4;font-weight:700}
.gk-root .rp-t .tg{border:0;background:none;cursor:pointer;width:18px;color:#777;padding:0}
.gk-root .rp-scroll{overflow:auto;flex:1;min-height:0}
.gk-root .rp-cols{display:grid;grid-template-columns:1fr 1fr;gap:8px;align-items:start}
.gk-root .rp-h{margin:0;padding:6px 12px;font-size:13.5px;border-bottom:1px solid var(--c-line);background:#fafbfc;border-radius:6px 6px 0 0}
.gk-root .dim{color:#888}
.gk-root .rp-flt .ui-btn{height:29px;font-size:12.5px;padding:0 10px}
</style>
@endpush
