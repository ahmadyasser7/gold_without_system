{{--
    صفحة مستقلة لسند الشراء: الطباعة الداخلية ($mode = 'print') ورابط المشاركة العام ($mode = 'shared').
    لا تحمّل app.js — لا data-lucide هنا.
--}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>سند شراء {{ $voucher->voucher_no }} — {{ $setting->company_name ?: config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif; }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: #fff !important; }
            .pv-no-print { display: none !important; }
            .pv-sheet { box-shadow: none !important; border: 0 !important; padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .pv-avoid-break { break-inside: avoid; }
            a[href]::after { content: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F7F8FA] text-slate-800">
    <div class="pv-no-print sticky top-0 z-10 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-[900px] items-center justify-between gap-3 px-4 py-3">
            <p class="truncate text-sm font-bold text-slate-700">سند شراء <span dir="ltr" class="font-mono">{{ $voucher->voucher_no }}</span></p>
            <button type="button" onclick="window.print()"
                class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#681825]">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                طباعة
            </button>
        </div>
    </div>

    <main class="pv-sheet mx-auto my-4 max-w-[900px] rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:my-6 sm:p-8">
        @include('purchase-vouchers._document')
    </main>
</body>
</html>
