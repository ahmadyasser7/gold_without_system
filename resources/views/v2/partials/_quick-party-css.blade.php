{{-- V2 · أنماط حوار «تسجيل عميل/مورد سريع» المشترك (نفس تصميم نموذج العميل الجديد: حقول 28px بخط 12.5px، لمسة #0b7285، الأزرار أعلى اليسار).
     يُضمَّن مرة واحدة داخل @push('head') بالصفحة. الغلاف .sv-dlg تعرّفه الصفحة نفسها. --}}
<style>
.gk-root .sv-dlg .qp{background:#fff;border:1px solid #8f9aab;border-radius:3px;width:min(94vw,var(--dw,420px));max-height:90vh;overflow:auto;box-shadow:0 12px 32px rgba(15,23,42,.28);font-size:12.5px;color:#16233b;padding:0;display:block}
.gk-root .sv-dlg .qp *{box-sizing:border-box}
.gk-root .sv-dlg .qp__h{display:flex;align-items:center;gap:6px;min-height:36px;padding:4px 10px;background:#e9ecf1;border-bottom:1px solid #d0d4da}
.gk-root .sv-dlg .qp__h h2{margin:0;white-space:nowrap;font-size:13px;font-weight:700;color:#16233b;line-height:1.3}
.gk-root .sv-dlg .qp__h .sp{flex:1}
.gk-root .sv-dlg .qp__h .ui-btn{height:26px;min-height:0;padding:0 12px;font-size:12.5px;font-weight:500;border-radius:3px!important;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;line-height:1;flex:none;width:auto}
.gk-root .sv-dlg .qp__h .ui-btn--primary{background:#0b7285!important;border-color:#095c6b!important;color:#fff!important}
.gk-root .sv-dlg .qp__h .ui-btn--primary:hover{background:#095c6b!important}
.gk-root .sv-dlg .qp__h .ui-btn--primary:disabled{opacity:.6}
.gk-root .sv-dlg .qp__h .ui-btn--plain{background:#fff;border:1px solid #c9d2e0;color:#16233b}
.gk-root .sv-dlg .qp kbd{font:inherit;font-size:10.5px;line-height:1;padding:2px 5px;border-radius:3px;background:#fff;color:#16233b;border:1px solid #d0d4da}
.gk-root .sv-dlg .qp__h .ui-btn--plain kbd{background:#f1f3f6}
.gk-root .sv-dlg .qp__b{padding:10px 12px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}
.gk-root .sv-dlg .qp__b .full{grid-column:1/-1}
.gk-root .sv-dlg .qp__f label{display:block;font-size:12.5px;font-weight:500;margin-bottom:3px}
.gk-root .sv-dlg .qp__f label b,.sv-dlg .qp__f label span{color:#c4293a;font-weight:500}
.gk-root .sv-dlg .qp__f input,.sv-dlg .qp__f textarea{width:100%;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff;color:#16233b}
.gk-root .sv-dlg .qp__f textarea{height:56px;padding:6px 8px;resize:vertical}
.gk-root .sv-dlg .qp__f input:focus,.sv-dlg .qp__f textarea:focus{outline:2px solid #cfe6ea;border-color:#0b7285}
.gk-root .sv-dlg .qp__f input.mono{font-family:'IBM Plex Mono',ui-monospace,monospace}
.gk-root .sv-dlg .qp__f input[dir=ltr]{text-align:left}
.gk-root .sv-dlg .qp__f input[dir=ltr]::placeholder{text-align:left}
.gk-root .sv-dlg .qp__s{margin:0;padding:6px 12px 0;font-size:11.5px;color:#5b6b86}
.gk-root .sv-dlg .qp__err{margin:0 12px 10px;background:#fdecee;border:1px solid #f3c1c8;color:#9b1c2c;border-radius:3px;padding:7px 12px;font-size:12.5px}
.gk-root .sv-dlg .qp__err p{margin:0}
.gk-root .sv-dlg .qp__err[hidden]{display:none}
</style>
