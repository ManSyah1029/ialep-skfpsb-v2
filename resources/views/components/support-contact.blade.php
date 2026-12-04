@props(['lead' => 'Need help?'])

{{-- Renders nothing until an admin saves a phone number or email in General Settings. --}}
@php
    $phone = \App\Models\GeneralSetting::supportPhone();
    $email = \App\Models\GeneralSetting::supportEmail();
@endphp

@if ($phone !== '' || $email !== '')
    <p {{ $attributes }}>
        {{ $lead }}
        @if ($phone !== '')
            Call <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="font-semibold text-ink underline underline-offset-4 tabular-nums whitespace-nowrap">{{ $phone }}</a>{{ $email !== '' ? ' or' : '.' }}
        @endif
        @if ($email !== '')
            {{ $phone !== '' ? 'email' : 'Email' }} <a href="mailto:{{ $email }}" class="font-semibold text-ink underline underline-offset-4 whitespace-nowrap">{{ $email }}</a>.
        @endif
    </p>
@endif
