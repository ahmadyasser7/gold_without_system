@extends('layouts.app')

@section('title', 'كشف ضريبة المشتريات التفصيلي')

@section('content')
@include('reports._vat-detail', [
    'title' => 'كشف ضريبة المشتريات التفصيلي',
    'subtitle' => 'فواتير الشراء المرحّلة فاتورة بفاتورة: المورد ورقمه الضريبي ونوعية المشتريات والكمية وقيمة المشتريات وضريبة المدخلات، مع أعمدة المرتجع والصافي.',
    'routeName' => 'reports.vat-purchases-detail',
    'columns' => \App\Services\VatPurchasesDetailReportService::COLUMNS,
    'parties' => $suppliers,
    'partyParam' => 'supplier_id',
    'partyLabel' => 'المورد',
    'typeParam' => 'purchase_type',
    'types' => $types,
    'cards' => [
        'عدد الفواتير' => [number_format($data['summary']['invoices_count']), 'slate'],
        'قيمة المشتريات' => [number_format($data['summary']['purchase_value'], 2), 'blue'],
        'ضريبة القيمة المضافة' => [number_format($data['summary']['vat'], 2), 'brand'],
        'ضريبة المرتجع' => [number_format($data['summary']['returned_vat'], 2), 'red'],
        'صافي المشتريات' => [number_format($data['summary']['net_purchases'], 2), 'green'],
        'صافي الضريبة' => [number_format($data['summary']['net_vat'], 2), 'brand'],
    ],
])
@endsection
