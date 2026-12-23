{{-- تقرير المشتريات — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.purchases). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::purchases($data, $filters, $suppliers); @endphp
@extends('v2.reports._frame')
