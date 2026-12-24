<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    {{-- نافذة V2 (iframe) انتهت جلستها فرجعت لصفحة دخول/اختيار شركة: تُفتح بالصفحة الكاملة لا داخل الإطار --}}
    <script>try{if(window.top!==window)window.top.location.replace(location.href)}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#F7F8FA] font-sans text-[#1F2937] antialiased">
    <x-toast />

    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        @yield('content')
    </div>
</body>
</html>
