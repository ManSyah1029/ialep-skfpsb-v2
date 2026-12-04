@extends('errors.layout')

@section('code', '404')
@section('title', 'Page Not Found')
@section('heading', 'We could not find that page')
@section('message', 'The page or item you are looking for may have moved, sold out, or been removed from the catalog. Use the links below to keep browsing.')

@section('actions')
    <a href="{{ url('/') }}" class="min-h-[44px] px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-semibold inline-flex items-center transition-colors">
        Back to Catalog
    </a>
    <a href="{{ route('live-cattle.request') }}" class="min-h-[44px] px-5 rounded-lg border border-hairline hover:border-ink text-ink text-sm font-medium inline-flex items-center transition-colors">
        Browse Live Cattle
    </a>
@endsection
