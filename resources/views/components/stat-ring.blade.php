{{-- Despite the file name this no longer draws a progress ring: the percentage inside it was unlabelled and
     confusing. It now shows a plain coloured icon next to the number. `percent` is accepted but ignored. --}}
@props([
    'percent' => 0,
    'tone' => 'blue',
    'icon' => null,
])
@php
    $icon ??= match ($tone) {
        'orange' => 'clock',
        'teal' => 'loader',
        'green' => 'circle-check',
        'red' => 'triangle-alert',
        'purple' => 'star',
        default => 'layers',
    };
@endphp
<span {{ $attributes->class(['pd-stat-chip', 'is-' . $tone]) }} aria-hidden="true">
    <i data-lucide="{{ $icon }}"></i>
</span>
