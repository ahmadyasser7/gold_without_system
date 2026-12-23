{{-- V2 · الموقف اليومي (مدينون/دائنون) — على الإطار الموحّد. المتغيرات من ReportController@dailyPosition --}}
@php $rep = \App\Support\V2OpsReports::dailyPosition(compact('debtorAccounts', 'creditorAccounts', 'missing', 'childrenByParent', 'balances', 'hasBalance', 'totalDebtors', 'totalCreditors', 'asOf')); @endphp
@extends('v2.reports._frame')
