@extends('errors.layout')

@section('title', 'انتهت صلاحية الجلسة')
@section('code', '419')
@section('heading', 'انتهت صلاحية الصفحة')
@section('message', 'الجلسة انتهت أو الصفحة قديمة (غالبًا بسبب بقاء النموذج مفتوح لفترة طويلة). حدّث الصفحة وأعد المحاولة.')
@section('retry', true)

@section('icon')
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="9"/>
        <polyline points="12 7 12 12 15.5 14"/>
    </svg>
@endsection
