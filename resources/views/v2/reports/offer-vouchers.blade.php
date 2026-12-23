{{-- تقرير سندات العرض — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.offer-vouchers). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::offers($data, $filters); @endphp
@extends('v2.reports._frame')
