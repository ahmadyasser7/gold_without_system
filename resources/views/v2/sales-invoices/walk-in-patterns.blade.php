{{-- V2 · أنماط الزبائن النقديين المتكررة — على الإطار الموحّد. المتغيرات من SalesInvoiceController@walkInPatterns: $patterns $windowDays $threshold --}}
@php $rep = \App\Support\V2OpsReports::walkIn($patterns, $windowDays, $threshold); @endphp
@extends('v2.reports._frame')
