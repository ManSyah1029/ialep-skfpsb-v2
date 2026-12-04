@extends('errors.layout')

@section('code', '500')
@section('title', 'Temporary Problem')
@section('heading', 'We ran into a temporary problem')
@section('message', 'We could not finish loading this page right now. Please try again in a moment or return to the commercial catalog.')

@section('actions')
    <a href="{{ url('/') }}" class="min-h-[44px] px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center transition-colors">
        Back to Catalog
    </a>
    <a href="{{ url()->current() }}" class="min-h-[44px] px-5 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center transition-colors">
        Try Again
    </a>
@endsection
