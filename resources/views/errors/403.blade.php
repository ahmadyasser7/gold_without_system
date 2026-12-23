@extends('errors.layout')

@section('title', 'غير مصرح بالوصول')
@section('code', '403')
@section('heading', 'ما عندك صلاحية للوصول')
@section('message', 'هذي الصفحة أو العملية غير متاحة لحسابك الحالي. لو تعتقد إن هذا خطأ، تواصل مع مدير النظام.')

@section('icon')
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="11" width="18" height="11" rx="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
@endsection
