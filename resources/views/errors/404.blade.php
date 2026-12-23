@extends('errors.layout')

@section('title', 'الصفحة غير موجودة')
@section('code', '404')
@section('heading', 'الصفحة غير موجودة')
@section('message', 'الرابط الي فتحته مو موجود أو تم نقله. تأكد من الرابط أو ارجع للصفحة الرئيسية.')

@section('icon')
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/>
        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        <line x1="8" y1="8" x2="14" y2="14"/>
        <line x1="14" y1="8" x2="8" y2="14"/>
    </svg>
@endsection
