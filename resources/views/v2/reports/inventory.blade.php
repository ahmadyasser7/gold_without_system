{{-- V2 · تقرير المخزون — على الإطار الموحّد v2.reports._frame. المتغيرات من ReportController@inventory: $data $filters $categories $warehouses --}}
@php $rep = \App\Support\V2OpsReports::inventory($data, $filters, $categories, $warehouses); @endphp
@extends('v2.reports._frame')
