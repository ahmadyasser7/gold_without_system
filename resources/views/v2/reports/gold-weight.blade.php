{{-- V2 · حركة الوزن: نفس صفحة تقارير الأوزان مفتوحة على تبويب «حركة الوزن». المتغيرات من ReportController@goldWeightReport: $data $filters --}}
@php
    $rep = \App\Support\V2OpsReports::weight('mv', $filters, app(\App\Services\WeightReportsService::class), $data);
@endphp
@extends('v2.reports._frame')


@push('v2_scripts')
{{-- يفتح التبويب الذي يطابق راوت التقرير (لكل تقرير وزن راوته) إن لم يُحدَّد # في العنوان --}}
<script>(function(){var i=@json($rep['_initial']);if(!location.hash&&i){try{history.replaceState(null,'',location.pathname+location.search+'#g-'+i)}catch(e){}}})();</script>
@endpush
