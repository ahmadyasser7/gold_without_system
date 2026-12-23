{{-- تقرير المبيعات والأرباح — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.sales-profit). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::sales($data, $filters, $customers, $warehouses); @endphp
@extends('v2.reports._frame')
