{{-- V2 · تقارير الأوزان (5 تبويبات) على الإطار الموحّد. كل راوت وزن يفتح نفس الصفحة على تبويبه. المتغيرات من WeightReportController@show: $report $filters $service --}}
@php
    $rep = \App\Support\V2OpsReports::weight($report, $filters, $service, app(\App\Services\GoldWeightReportService::class)->build($filters));
@endphp
@extends('v2.reports._frame')


@push('v2_scripts')
{{-- يفتح التبويب الذي يطابق راوت التقرير (لكل تقرير وزن راوته) إن لم يُحدَّد # في العنوان --}}
<script>(function(){var i=@json($rep['_initial']);if(!location.hash&&i){try{history.replaceState(null,'',location.pathname+location.search+'#g-'+i)}catch(e){}}})();</script>
@endpush
