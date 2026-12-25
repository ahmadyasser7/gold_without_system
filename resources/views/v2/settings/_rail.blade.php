{{-- V2 · رف الإعدادات الموحّد (ثلاث مجموعات: الشركة · الطباعة والتصاميم · النظام) + أنماط الإعدادات المشتركة x-* (docs/design-proposals/settings/_lib.cjs).
     الاستخدام داخل شبكة الصفحة:  <div class="x-wrap"><div class="x-main">…</div> @include('v2.settings._rail') </div>
     المتغير $railNone=true يُخرج الأنماط فقط بلا الرف (صفحات ملء العرض مثل محرر القوالب). المتغير الاختياري $railActive يفرض العنصر النشط (مثلاً 'printing' لصفحتي النوع والمحرر)، وإلا يُستنتج من الراوت الحالي.
     الأنماط تُدفع مرة واحدة إلى @stack('head') وتشمل أيضًا كلاسات البطاقات/الحقول/المفاتيح التي تستعملها صفحات الإعدادات كلها. --}}
@php
    use App\Support\V2SettingsData as S;
    $railActive = S::activeKey($railActive ?? null);
    $isAdminEmp = (bool) current_employee()?->is_admin;
    $railAdminOnly = ['features', 'modules', 'backups'];
@endphp
@once
@push('head')
<style>
.gk-root [hidden]{display:none!important}
/* ملء الارتفاع: الغلاف يطرح شريط المضيف (36) وشريط الحالة (20) */
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0!important}
.gk-root .cmp-sub.lst-page#page{flex:1 1 0;min-height:0;display:flex;flex-direction:column;background:#f0f0f0!important}
.gk-root{--acc:#3a4a66;--acc-d:#26334b;--acc-t:#eef1f6;--on:#155eef}
.gk-root #page>.ac,.gk-root .ac{flex:1 1 0!important;min-height:0;display:flex;flex-direction:column;background:#f0f0f0;padding:0;font-size:12.5px;color:#16233b}
.gk-root .x-ic{flex:none;vertical-align:-2px;display:inline-block}
.gk-root .ac .ui-btn--primary,.gk-root .cbt__acts .ui-btn--primary{background:var(--acc)!important;border-color:var(--acc-d)!important;color:#fff!important}
.gk-root .ac .ui-btn--primary:hover,.gk-root .cbt__acts .ui-btn--primary:hover{background:var(--acc-d)!important}
.gk-root .ac .ui-btn--primary .dv-k,.gk-root .cbt__acts .ui-btn--primary .dv-k{color:#16233b;background:#fff}
.gk-root .x-wrap{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1fr);gap:8px;padding:8px 10px 6px;align-items:start;overflow:auto}
.gk-root .x-wrap.nr{grid-template-columns:minmax(0,1fr)}
.gk-root .x-main{display:flex;flex-direction:column;gap:8px;min-width:0}
.gk-root .x-rail{background:#fff;border:1px solid #b9c0cb;position:sticky;top:0;font-size:12px}
.gk-root .x-rg{background:#e9ecf1;font-weight:700;font-size:12px;padding:3px 10px;border-bottom:1px solid #d0d4da;border-top:1px solid #d0d4da;color:#46556f}.gk-root .x-rg:first-child{border-top:0}
.gk-root .x-ri{display:flex;align-items:center;gap:7px;min-height:29px;line-height:1.3;padding:0 12px;color:#16233b;text-decoration:none;border-bottom:1px solid #eef0f4;border-inline-start:3px solid transparent}.gk-root .x-ri:hover{background:#f6f8fb}
.gk-root .x-ri.on{background:var(--acc-t);font-weight:700;color:#26334b;border-inline-start-color:var(--acc)}.gk-root .x-ri .x-ic{color:#7a879c}.gk-root .x-ri.on .x-ic{color:var(--acc)}
.gk-root .x-card{background:#fff;border:1px solid #b9c0cb;min-width:0}
.gk-root .cmp-bar .cbt__acts .ui-btn.fsa-act.lst-b{display:inline-flex!important}
.gk-root .x-card>h3{margin:0;min-height:24px;display:flex;align-items:center;gap:6px;padding:2px 10px;background:#e9ecf1;font-size:12.5px;font-weight:700;color:#16233b}
.gk-root .x-card>h3 .sp{flex:1}.gk-root .x-card>h3 .x-n{font-weight:600;color:#46556f}
.gk-root .x-pad{padding:8px 10px;display:flex;flex-direction:column;gap:8px}
.gk-root .x-g{display:grid;grid-template-columns:repeat(var(--c,2),minmax(0,1fr));gap:8px 12px}.gk-root .x-g .full{grid-column:1/-1}
.gk-root .x-f{display:flex;flex-direction:column;gap:2px;min-width:0}
.gk-root .x-l{font-size:12px;font-weight:700;color:#46556f}.gk-root .x-l i{color:#c4293a;font-style:normal;margin-inline-start:3px}
.gk-root .x-i{height:24px;box-sizing:border-box;width:100%;border:1px solid #8f9aab;border-radius:2px;background:#fff;padding:0 8px;font:inherit;font-size:12.5px;color:#16233b}
.gk-root .x-i:focus{outline:2px solid #c9d6ee;border-color:var(--acc)}.gk-root textarea.x-i{height:auto;padding:4px 8px;line-height:1.6}.gk-root select.x-i{padding-inline-end:4px}
.gk-root .x-i.ltr{direction:ltr;text-align:left}.gk-root .x-i.mono,.gk-root .mono{font-family:'IBM Plex Mono',ui-monospace,monospace}
.gk-root .x-i.is-bad{border-color:#c4293a;background:#fff8f8}
.gk-root .x-h{margin:0;color:#6b7893;font-size:12px;line-height:1.6}
.gk-root .x-err{margin:0;color:#c4293a;font-size:11.5px;line-height:1.5}
.gk-root .x-ban{display:flex;align-items:center;gap:8px;padding:5px 10px;border:1px solid #c9d1de;background:#f3f5f9;color:#33415c;line-height:1.6}
.gk-root .x-ban.ok{background:#eaf7ef;border-color:#bfe3cc;color:#14663a}.gk-root .x-ban.warn{background:#fff6e5;border-color:#f1d9a6;color:#8a5a00}.gk-root .x-ban.bad{background:#fdecee;border-color:#f3c1c7;color:#a3202f}
.gk-root .x-tg{position:relative;flex:none;width:34px;height:18px;border-radius:9px;background:#b9c0cb;border:0;padding:0;cursor:pointer;transition:background .15s;-webkit-appearance:none;appearance:none;display:inline-block}
.gk-root .x-tg::after{content:"";position:absolute;top:2px;inset-inline-start:2px;width:14px;height:14px;border-radius:50%;background:#fff;transition:inset-inline-start .15s}
.gk-root .x-tg.on,.gk-root input.x-tg:checked{background:var(--on)}.gk-root .x-tg.on::after,.gk-root input.x-tg:checked::after{inset-inline-start:18px}.gk-root .x-tg:disabled{opacity:.55;cursor:not-allowed}
.gk-root .x-tg:focus-visible{outline:2px solid #c9d6ee;outline-offset:1px}
.gk-root .x-row{display:flex;align-items:center;gap:12px;padding:7px 10px;border-bottom:1px solid #e4e7ec}.gk-root .x-row:last-child{border-bottom:0}.gk-root .x-row>div{flex:1;min-width:0}.gk-root .x-row b{display:block;font-size:12.5px;color:#16233b}.gk-root .x-row span.d{display:block;color:#6b7893;font-size:12px;line-height:1.5}
.gk-root .x-seg{display:inline-flex}.gk-root .x-seg button{border:1px solid #8f9aab;margin-inline-start:-1px;background:#fff;height:22px;padding:0 10px;font:inherit;font-size:12px;cursor:pointer;color:#46556f}.gk-root .x-seg button.on{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:700}.gk-root .x-seg button:first-child{border-start-start-radius:2px;border-end-start-radius:2px}.gk-root .x-seg button:last-child{border-start-end-radius:2px;border-end-end-radius:2px}
.gk-root .x-tabs{display:flex;gap:0;border-bottom:1px solid #b9c0cb;padding:0 10px;flex-wrap:wrap}.gk-root .x-tabs button{border:1px solid transparent;border-bottom:0;background:none;height:26px;padding:0 14px;font:inherit;font-size:12.5px;cursor:pointer;color:#46556f;margin-bottom:-1px}.gk-root .x-tabs button.on{background:#fff;border-color:#b9c0cb;font-weight:700;color:#16233b}
.gk-root .x-chip{display:inline-block;white-space:nowrap;border-radius:2px;padding:0 6px;font-size:11px;line-height:16px;font-weight:600}.gk-root .c-ok{background:#e7f6ee;color:#1b7a43}.gk-root .c-w{background:#fff3e0;color:#b54708}.gk-root .c-b{background:#fdecee;color:#c4293a}.gk-root .c-n{background:#eef1f5;color:#556}.gk-root .c-i{background:#e8efff;color:#1d4ed8}
.gk-root .x-card table{width:100%;border-collapse:collapse}.gk-root .x-card th,.gk-root .x-card td{white-space:nowrap}.gk-root .x-card td.w,.gk-root .x-card th.w{width:100%;white-space:normal}.gk-root .x-card td .x-i{height:22px}
.gk-root .x-card tr.g td{background:#f1f4f8;font-weight:700;color:#26334b}
.gk-root .x-lnk{color:#1d4ed8;text-decoration:underline;cursor:pointer;background:none;border:0;font:inherit;padding:0}
.gk-root .x-lnk.dng{color:#c4293a}
.gk-root .x-foot{display:flex;align-items:center;gap:12px;padding:0 10px;min-height:24px;background:#f0f0f0;border:1px solid #c3c9d3;font-size:12px;color:#46556f}.gk-root .x-foot .sp{flex:1}
.gk-root .x-acts{display:flex;gap:6px;align-items:center}
.gk-root .x-dirty{display:none}.gk-root .dirty .x-dirty{display:inline-block}
.gk-root .ac-dlg{position:fixed;inset:0;z-index:70;background:rgba(20,28,45,.45);display:grid;place-items:center}.gk-root .ac-dlg>form,.gk-root .ac-dlg>div{background:#fff;border:1px solid #8f9aab;width:min(92%,var(--dw,460px))}.gk-root .ac-dlg h3{margin:0;min-height:26px;display:flex;align-items:center;padding:2px 10px;background:#e9ecf1;font-size:12.5px;font-weight:700}.gk-root .ac-dlg .b{padding:8px 10px;display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}.gk-root .ac-dlg .b .full{grid-column:1/-1}.gk-root .ac-dlg .a{display:flex;gap:6px;padding:8px 10px;border-top:1px solid #d0d4da;background:#f7f8fa}
.gk-root .ac-dlg .ui-btn{height:24px;min-height:0;padding:0 12px;font-size:12.5px;border-radius:2px}.gk-root .ac-dlg .ui-btn--primary{background:var(--acc)!important;border-color:var(--acc-d)!important;color:#fff!important}
@media(max-width:1500px){.gk-root .x-wrap{grid-template-columns:minmax(0,1fr) 176px}}
@media(max-width:760px){.gk-root .x-wrap{grid-template-columns:minmax(0,1fr);grid-auto-rows:max-content;align-content:start}.gk-root .x-g{--c:1!important}.gk-root .x-rail{position:static;order:-1;display:flex;overflow-x:auto;max-width:100%}.gk-root .x-rail .x-rg{display:none}.gk-root .x-rail .x-ri{flex:none;white-space:nowrap;border-bottom:0;border-inline-start:0;border-bottom:3px solid transparent;min-height:36px}.gk-root .x-rail .x-ri.on{border-bottom-color:var(--acc)}}
</style>
@endpush
@endonce
@if (false && empty($railNone)) {{-- الرف الجانبي أُلغي نهائيًا بقرار المالك: الإعدادات من قسم «الإعدادات» فقط --}}
<nav class="x-rail" aria-label="صفحات الإعدادات">
@foreach (S::RAIL as [$groupTitle, $items])
    @php
        $visible = collect($items)->filter(fn ($it) => ! (in_array($it[0], $railAdminOnly, true) && ! $isAdminEmp) && \Illuminate\Support\Facades\Route::has($it[3]) && ! \App\Support\NoStockWorkspace::blocks($it[3]) && current_employee_can_route($it[3]));
    @endphp
    @if ($visible->isNotEmpty())
    <div class="x-rg">{{ $groupTitle }}</div>
    @foreach ($visible as [$key, $label, $icon, $routeName])
    <a class="x-ri{{ $railActive === $key ? ' on' : '' }}" href="{{ route($routeName) }}"@if ($railActive === $key) aria-current="page"@endif>{!! S::ic($icon, 13) !!}<span>{{ $label }}</span></a>
    @endforeach
    @endif
@endforeach
</nav>
<script>(function(){var a=document.querySelector(".x-rail .x-ri.on");if(a&&a.scrollIntoView&&innerWidth<=760)a.scrollIntoView({inline:"center",block:"nearest"})})();</script>
@endif
