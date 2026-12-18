{{-- $errorPage comes from ErrorPageComposer; the built-in text is the safety net. --}}
@php $errorPage ??= \App\Services\Content\ErrorPageService::fallback(401); @endphp
@extends($errorPage['layout'])

@include('errors.partials.sections')
