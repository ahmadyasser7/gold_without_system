{{-- تقرير سندات الأمانة — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.consignment). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::consignment($data, $filters, $customers); @endphp
@extends('v2.reports._frame')
