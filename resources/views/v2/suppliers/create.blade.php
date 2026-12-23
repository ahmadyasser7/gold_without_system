{{-- V2 · create supplier — الصفحة المنفصلة المعتمدة (party-form). المنطق كله في v2/parties/_form --}}
@extends('v2.layouts.gk')
@php $partyType = 'supplier'; $party = $supplier; @endphp
@include('v2.parties._form')
