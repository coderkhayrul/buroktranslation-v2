{{-- Standalone layout on purpose: the site header and footer read settings and the session, which may be what is failing. --}}
@php $errorPage ??= \App\Services\Content\ErrorPageService::fallback(503); @endphp
@extends('errors.layout')

@include('errors.partials.sections')
