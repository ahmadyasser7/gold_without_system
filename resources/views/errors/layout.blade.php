<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'حدث خطأ') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Cairo', 'Segoe UI', sans-serif;
            background: #F7F8FA;
            color: #1F2937;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }
        .bg-glow {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }
        .bg-glow--one {
            width: 480px;
            height: 480px;
            top: -160px;
            right: -160px;
            background: radial-gradient(circle, rgba(127,29,45,.06) 0%, rgba(127,29,45,0) 70%);
        }
        .bg-glow--two {
            width: 380px;
            height: 380px;
            bottom: -140px;
            left: -140px;
            background: radial-gradient(circle, rgba(168,176,187,.08) 0%, rgba(168,176,187,0) 70%);
        }
        .card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid rgba(226,232,240,.9);
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(15,23,42,.08);
            padding: 40px 36px 32px;
            text-align: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 28px;
        }
        .brand-mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: linear-gradient(135deg, #7F1D2D, #5B1520);
            flex-shrink: 0;
        }
        .brand-name {
            font-size: 15px;
            font-weight: 800;
            color: #7F1D2D;
        }
        .icon-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 84px;
            height: 84px;
            margin: 0 auto 22px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(127,29,45,.08), rgba(168,176,187,.1));
            color: #7F1D2D;
        }
        .code {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .08em;
            color: #A8B0BB;
            text-transform: uppercase;
            margin: 0 0 8px;
        }
        .title {
            font-size: 22px;
            font-weight: 800;
            color: #1e293b;
            margin: 0 0 10px;
        }
        .message {
            font-size: 14px;
            line-height: 1.9;
            color: #64748b;
            margin: 0 0 30px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 800;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
            font-family: inherit;
        }
        .btn-primary {
            background: #A8B0BB;
            color: #5B1520;
            box-shadow: 0 10px 24px rgba(168,176,187,.28);
        }
        .btn-primary:hover { background: #C3C9D1; transform: translateY(-1px); }
        .btn-secondary {
            background: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .btn-secondary:hover { background: #f1f5f9; }
        .footnote {
            margin-top: 26px;
            font-size: 11.5px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <span class="bg-glow bg-glow--one"></span>
    <span class="bg-glow bg-glow--two"></span>

    <main class="card">
        <div class="brand">
            <span class="brand-mark">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#A8B0BB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l4 6-10 12L2 9Z"/><path d="M11 3 8 9l4 12 4-12-3-6"/><path d="M2 9h20"/></svg>
            </span>
            <span class="brand-name">{{ config('app.name') }}</span>
        </div>

        <div class="icon-wrap">
            @yield('icon')
        </div>

        <p class="code">خطأ @yield('code')</p>
        <h1 class="title">@yield('heading')</h1>
        <p class="message">@yield('message')</p>

        <div class="actions">
            @hasSection('retry')
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v6h-6"/></svg>
                    إعادة المحاولة
                </button>
                <a href="{{ url('/') }}" class="btn btn-secondary">الرجوع للرئيسية</a>
            @else
                <a href="{{ url('/') }}" class="btn btn-primary">الرجوع للرئيسية</a>
            @endif
        </div>

        <p class="footnote">{{ config('app.name') }} — إذا استمرت المشكلة تواصل مع الدعم الفني.</p>
    </main>
</body>
</html>
