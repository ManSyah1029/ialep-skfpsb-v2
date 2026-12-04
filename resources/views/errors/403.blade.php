@extends('errors.layout')

@php
    $customMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
@endphp

@section('code', '403')
@section('title', $customMessage !== '' ? 'Access Restricted' : 'Page Unavailable')
@section('heading', $customMessage !== '' ? 'This action or document is unavailable' : 'You cannot view this page with your current account')
@section('message', $customMessage !== '' ? $customMessage : 'This page is reserved for staff or another customer account. Sign in with the right account or head back to the commercial catalog.')
