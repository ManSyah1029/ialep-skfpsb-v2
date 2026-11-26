@extends('errors.layout')

@section('code', '500')
@section('title', 'Server Error')
@section('heading', 'Something went wrong on our end')
@section('message', 'An unexpected server error interrupted this request. Please return to the storefront or retry in a few moments.')

@section('actions')
    <a href="{{ url('/') }}" class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center transition-colors">
        Return to Storefront
    </a>
    <a href="{{ url('/dashboard') }}" class="h-10 px-5 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center transition-colors">
        Operations Dashboard
    </a>
@endsection
