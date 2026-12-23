{{-- V2 · edit customer — الصفحة المنفصلة المعتمدة (party-form). المنطق كله في v2/parties/_form --}}
@extends('v2.layouts.gk')
@php $partyType = 'customer'; $party = $customer; @endphp
@include('v2.parties._form')
