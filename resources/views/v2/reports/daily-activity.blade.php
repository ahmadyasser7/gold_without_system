{{-- V2 · تقرير اليوم — على الإطار الموحّد. المتغير من DailyActivityReportController@index: $report --}}
@php $rep = \App\Support\V2OpsReports::dayReport($report); @endphp
@extends('v2.reports._frame')
