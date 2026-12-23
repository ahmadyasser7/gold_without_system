{{-- تقرير ضريبة القيمة المضافة — V2 (يُقدَّم عبر V2ViewFinder باسم reports.vat). --}}
@php $rep = \App\Support\V2VatPages::overview($data, $filters); @endphp
@extends('v2.reports._frame')
