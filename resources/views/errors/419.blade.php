@extends('errors.layout')

@section('code', '419')
@section('title', 'Session Expired')
@section('heading', 'Your session has expired')
@section('message', 'For security, your form token timed out while the page stayed open. Refresh the page and submit your action again.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center transition-colors">
        Refresh Page
    </button>
    <a href="{{ url('/') }}" class="h-10 px-5 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center transition-colors">
        Return to Storefront
    </a>
@endsection
