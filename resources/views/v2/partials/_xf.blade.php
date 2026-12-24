{{-- نمط ومساعد نماذج V2 العامة (صفحات بلا إطار القيود): .xf-card .xf-g .xf-f ، حقول التاريخ input.xd (yyyy/mm/dd → yyyy-mm-dd عند الإرسال) والأرقام input.xn --}}
@push('head')<style>
.gk-root [hidden]{display:none!important}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0!important}
.gk-root #page.xf-page{margin:0!important;flex:1 1 0!important;min-height:0;overflow:auto;background:#f0f0f0!important;display:flex!important;flex-direction:column;gap:10px;padding:12px 16px}
.gk-root .xf-card{background:#fff;border:1px solid var(--c-line);border-radius:4px;padding:12px 16px;max-width:980px;width:100%;margin-inline:auto;box-sizing:border-box}
.gk-root .xf-card h2{margin:0 0 8px;font-size:13.5px;font-weight:600}.gk-root .xf-card p.xf-h{margin:0 0 8px;color:#667;font-size:12px}
.gk-root .xf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:8px 14px}.gk-root .xf-g .full{grid-column:1/-1}
.gk-root .xf-f label{display:block;font-size:12px;margin-bottom:3px}.gk-root .xf-f label b{color:#c4293a}
.gk-root .xf-f input[type=text],.gk-root .xf-f input[type=number],.gk-root .xf-f input[type=search],.gk-root .xf-f select,.gk-root .xf-f textarea{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:13px;background:#fff}
.gk-root .xf-f textarea{height:60px;padding:6px 8px}.gk-root .xf-ck{display:flex;gap:6px;align-items:flex-start;font-size:13px}.gk-root .xf-ck small{display:block;color:#667;font-size:12px}
.gk-root .xf-act{display:flex;gap:8px;margin-top:10px}.gk-root .xf-err{background:#fdf3f4;border:1px solid #f0c4ca;color:#9b1c2c;border-radius:3px;padding:6px 10px;font-size:12.5px;max-width:980px;width:100%;margin-inline:auto;box-sizing:border-box}
.gk-root .xf-t{width:100%;border-collapse:collapse;font-size:13px}.gk-root .xf-t th{height:24px;background:#e7f3f2;font-weight:600;font-size:12px;text-align:start;padding:0 8px}.gk-root .xf-t td{height:23px;padding:0 8px;border-top:1px solid #eef0f4}.gk-root .xf-t .e{text-align:end}
</style>@endpush
@push('v2_scripts')<script>
(function () {
  function fmt(el) { var d = el.value.replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).replace(/\D/g, '').slice(0, 8); el.value = d.length > 6 ? d.slice(0, 4) + '/' + d.slice(4, 6) + '/' + d.slice(6) : d.length > 4 ? d.slice(0, 4) + '/' + d.slice(4) : d; }
  document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('input.xd')) fmt(e.target); if (e.target.matches && e.target.matches('input.xn')) e.target.value = e.target.value.replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).replace(/[٫,]/g, '.'); });
  document.addEventListener('submit', function (e) { e.target.querySelectorAll && e.target.querySelectorAll('input.xd').forEach(function (i) { i.value = i.value.replace(/\//g, '-'); }); }, true);
  document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('input.xd').forEach(function (i) { i.value = i.value.replace(/-/g, '/'); }); });
})();
</script>@endpush
