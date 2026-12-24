<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>خطاب {{ $letter->letter_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Tajawal', Tahoma, sans-serif; color: #1F2937; }
        .print-page { width: 210mm; min-height: 297mm; padding: 18mm 16mm; box-sizing: border-box; margin: 0 auto; }
        @media screen { body { background: #e2e8f0; padding: 16px 0; } .print-page { background: #fff; box-shadow: 0 4px 18px rgba(15,23,42,.12); } }
        @media print { body { margin: 0; background: #fff; } .no-print { display: none !important; } .print-page { box-shadow: none; padding: 0; width: auto; min-height: 0; } @page { size: 210mm 297mm; margin: 18mm 16mm; } }
    </style>
</head>
<body class="antialiased">
    <div class="no-print flex justify-center py-3">
        <button onclick="window.print()" class="rounded-xl bg-[#14532D] px-5 py-2.5 text-sm font-bold text-white">طباعة</button>
    </div>
    <div class="print-page text-sm leading-8">
        <div class="mb-6 flex items-center justify-between border-b-2 border-[#14532D] pb-4">
            <div>
                <p class="text-lg font-extrabold text-[#14532D]">{{ current_workspace()?->name }}</p>
            </div>
            <div class="text-left">
                <p class="font-mono text-sm text-slate-600">{{ $letter->letter_no }}</p>
                <p class="text-xs text-slate-400">{{ $letter->created_at->format('Y-m-d') }}</p>
            </div>
        </div>

        <div class="whitespace-pre-line">{{ $letter->content }}</div>

        <div class="mt-8">
            @include('exhibitions.letters.partials.snapshot-table', ['letter' => $letter])
        </div>
    </div>
</body>
</html>
