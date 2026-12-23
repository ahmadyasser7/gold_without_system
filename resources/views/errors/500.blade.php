@extends('errors.layout')

@section('title', 'خطأ بالخادم')
@section('code', '500')
@section('heading', 'حدث خطأ غير متوقع')
@section('message', 'نعتذر، حصل خلل بالخادم أثناء تنفيذ طلبك. تم إشعار الفريق التقني تلقائيًا، جرّب تحديث الصفحة أو ارجع بعد قليل.')
@section('retry', true)

@section('icon')
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
        <line x1="12" y1="9" x2="12" y2="13"/>
        <line x1="12" y1="17" x2="12.01" y2="17"/>
    </svg>
@endsection
