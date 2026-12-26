@extends('layouts.app')

@section('title', 'كشف ضريبة المبيعات التفصيلي')

@section('content')
@include('reports._vat-detail', [
    'title' => 'كشف ضريبة المبيعات التفصيلي',
    'subtitle' => 'فواتير البيع المرحّلة فاتورة بفاتورة: العميل ورقمه الضريبي ونوعية المبيعات والكمية وقيمة المبيعات والربح وضريبة القيمة المضافة المحصّلة، مع أعمدة المرتجع والصافي.',
    'routeName' => 'reports.vat-sales-detail',
    'columns' => \App\Services\VatSalesDetailReportService::COLUMNS,
    'parties' => $customers,
    'partyParam' => 'customer_id',
    'partyLabel' => 'العميل',
    'typeParam' => 'sale_type',
    'types' => $types,
    'cards' => [
        'عدد الفواتير' => [number_format($data['summary']['invoices_count']), 'slate'],
        'قيمة المبيعات' => [number_format($data['summary']['sales_value'], 2), 'blue'],
        'قيمة الربح' => [number_format($data['summary']['profit'], 2), 'green'],
        'ضريبة القيمة المضافة' => [number_format($data['summary']['vat'], 2), 'brand'],
        'ضريبة المرتجع' => [number_format($data['summary']['returned_vat'], 2), 'red'],
        'صافي الضريبة' => [number_format($data['summary']['net_vat'], 2), 'brand'],
    ],
])
@endsection
