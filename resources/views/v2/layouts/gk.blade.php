{{-- مخطّط «صفحة غيارك»: يمتد من v2.layouts.app ويلفّ المحتوى بجذر .gk-root.cmp-framed (CSS غيارك المُصرَّف بنطاق .gk-root).
     الصفحة تمتد منه وتملأ:
       @section('title')            عنوان النافذة/التبويب
       @section('gk_bar')           شريط القسم العلوي  <nav class="cmp-top cmp-nav"><div class="cmp-bar">…</div></nav>
       @section('gk_main')          محتوى الصفحة داخل <main class="cmp-shell__main" id="main">
       @section('gk_keys')          (اختياري) اختصارات شريط الحالة السفلي — <span><kbd>F2</kbd> …</span>
       @push('v2_scripts')          جافاسكربت الصفحة (لا تضف app.js ولا gk-*.js: محمّلة هنا)
     رأس الصفحة العام (.ph) يُخفى (v2_bare) لأن شريط القسم يحل محله. --}}
@extends('v2.layouts.app')

@section('v2_bare', '1')

@push('head')
    @vite(['resources/css/v2/ghyarak.css', 'resources/js/v2/gk.js'])
    @include('v2.partials._list-fit')
@endpush

@section('content')
    <div class="gk-root cmp-framed pv2 cmp-d" style="--sc:#0b7285;--ssc:#3f4f6b">
        {{-- cmp-d على الجذر .gk-root.cmp-d يعطي zoom/font-size فقط؛ قواعد غيارك التابعة `.gk-root .cmp-d X` (tt-*, sm-win, date-field…) تحتاج سلفًا .cmp-d داخل الجذر، لذا يحمله div.pv2 الداخلي. --}}
        {{-- div.pv2 الداخلي مطلوب: قواعد غيارك المُصرَّفة تأتي بنمطين `.gk-root.pv2 x` (من body.pv2) و`.gk-root .pv2 x` (من .pv2 x) --}}
        <div class="pv2 cmp-d"><div class="cmp-shell">
            @yield('gk_bar')
            <main class="cmp-shell__main" id="main">
                @yield('gk_main')
            </main>
        </div></div>
        <footer class="cmp-status erp-noprint" aria-label="اختصارات لوحة المفاتيح">
            <span class="cmp-status__keys">
                @yield('gk_keys')
                <span class="cmp-status__fixed"><kbd dir="ltr">Ctrl+Shift+F</kbd> بحث عام</span>
            </span>
            <span class="cmp-status__sp"></span>
            <span class="cmp-status__user">المستخدم: {{ current_employee()?->name ?? auth()->user()->name }}</span>
        </footer>
    </div>
    {{-- رابط القسم في الشريط العلوي (المبيعات/المشتريات/…) يفتح صفحة القسم لا لوحة التحكم: خريطة اسم القسم ← رابط صفحته (مركزيًا لكل الصفحات) --}}
    @php
        $secKeys = ['المبيعات' => 'sales', 'المشتريات' => 'purchases', 'العروض' => 'purchases', 'المخزون' => 'inventory', 'العملاء والموردين' => 'parties', 'العملاء والموردون' => 'parties',
            'المحاسبة' => 'accounting_tree', 'الحسابات' => 'cash', 'المعارض' => 'exhibitions', 'التقارير' => 'reports', 'الموظفون' => 'employees', 'المتجر الإلكتروني' => 'ecommerce',
            'الإعدادات' => 'settings', 'النظام' => 'settings', 'الإدارة العامة' => 'settings'];
        // «المحاسبة» بصفحات الصناديق والسندات والتحويلات تفتح قسم «الحسابات» (cash) لا شجرة المحاسبة
        if (request()->routeIs('accounting.cash-accounts.*', 'accounting.receipt-vouchers.*', 'accounting.payment-vouchers.*', 'accounting.cash-transfers.*')) { $secKeys['المحاسبة'] = 'cash'; }
        $secMap = collect($secKeys)->map(fn ($k) => route('sections.show', $k))->all();
    @endphp
    <script>(function () { var M = @json($secMap); function fix() { [].forEach.call(document.querySelectorAll('.cmp-bar__sec'), function (a) { var t = (a.textContent || '').trim() || a.getAttribute('aria-label') || ''; if (M[t]) a.setAttribute('href', M[t]); }); } if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fix); else fix(); })();</script>
@endsection
