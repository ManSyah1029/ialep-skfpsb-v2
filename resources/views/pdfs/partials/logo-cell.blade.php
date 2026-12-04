@php
    $logoPath = public_path('images/skfpsb-logo.png.png');
    $cellWidth = $width ?? 74;
    $imgHeight = $height ?? 38;
@endphp
@if (file_exists($logoPath))
    <td style="width: {{ $cellWidth }}px; vertical-align: middle; padding: 0 12px 0 0; border: none;">
        <img src="{{ $logoPath }}" alt="SKFPSB" style="height: {{ $imgHeight }}px; width: auto; display: block;">
    </td>
@endif
