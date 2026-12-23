{{-- تقرير الموظفين — V2: يُقدَّم تلقائيًا عبر V2ViewFinder باسم العرض القديم (reports.employees). يبني $rep ثم يمرّره للإطار الموحّد _frame. --}}
@php $rep = \App\Support\V2ReportPages::employees(compact('summary','employees','roles','branches','selectedBranchIds','selectedBranches'), $filters, (bool) $isMainEmployeeReport); @endphp
@extends('v2.reports._frame')
