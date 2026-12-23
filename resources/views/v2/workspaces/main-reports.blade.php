{{-- V2 · مقارنة الفروع (تقارير الفروع) — على الإطار الموحّد. المتغيرات من MainReportsController@index: $filters + بيانات MainWorkspaceReportsService --}}
@php
    $rep = \App\Support\V2OpsReports::branches($filters, compact('rows', 'summary', 'selectedBranches', 'selectedBranchIds', 'selectedBranchQuery', 'financialStatements', 'branches'));
    $initialTab = match ($filters['report_type'] ?? 'branch_comparison') { 'trial_balance' => 'tb', 'balance_sheet' => 'bs', 'income_statement' => 'is', default => null };
@endphp
@extends('v2.reports._frame')

@if ($initialTab)
@push('v2_scripts')
<script>if (!location.hash) { try { history.replaceState(null, '', location.pathname + location.search + '#g-{{ $initialTab }}'); } catch (e) {} }</script>
@endpush
@endif
