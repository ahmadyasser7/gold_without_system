{{-- تقرير عمولات المبيعات — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.commissions). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::commissions($data, $filters, $employees); @endphp
@extends('v2.reports._frame')
