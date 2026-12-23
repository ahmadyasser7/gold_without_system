{{-- كشف ضريبة المبيعات التفصيلي — V2. --}}
@php $rep = \App\Support\V2VatPages::detail('sales', $data, $filters, $customers, $types); @endphp
@extends('v2.reports._frame')
