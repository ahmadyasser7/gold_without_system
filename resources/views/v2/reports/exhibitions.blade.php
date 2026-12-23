{{-- تقرير المعارض — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.exhibitions). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::exhibitions($data, $filters); @endphp
@extends('v2.reports._frame')
