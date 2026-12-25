{{-- نسخة V2 من <x-toast>: رسائل السيرفر (status/success/warning/info/error + أخطاء التحقق) تُعرض بمكوّن ui-toast الجديد عبر window.appToast
     (resources/js/app.js). تُحمَّل تلقائيًا لمستخدمي V2 عبر V2ViewFinder بدل resources/views/components/toast.blade.php. --}}
@php
    $flash = [];
    if (session('status') || session('success')) { $flash[] = ['success', session('status') ?? session('success')]; }
    if (session('warning')) { $flash[] = ['warning', session('warning')]; }
    if (session('info')) { $flash[] = ['info', session('info')]; }
    if (session('error')) { $flash[] = ['error', session('error')]; }
    if (isset($errors) && $errors->any()) {
        $flash[] = ['error', $errors->first().($errors->count() > 1 ? ' (+'.($errors->count() - 1).' أخرى)' : '')];
    }
@endphp
@if (count($flash))
<script>
document.addEventListener('DOMContentLoaded', function () {
  var f = @json($flash);
  f.forEach(function (x) { if (window.appToast) window.appToast(x[1], x[0]); });
});
</script>
@endif
