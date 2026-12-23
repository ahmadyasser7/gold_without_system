{{-- كشف ضريبة المشتريات التفصيلي — V2. --}}
@php $rep = \App\Support\V2VatPages::detail('purchases', $data, $filters, $suppliers, $types); @endphp
@extends('v2.reports._frame')
