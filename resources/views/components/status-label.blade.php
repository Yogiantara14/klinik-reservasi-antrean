@props(['label', 'status' => 'info'])

@php
    $styles = [
        'success' => 'bg-success-bg text-success-text',
        'warning' => 'bg-warning-bg text-warning-text',
        'error' => 'bg-danger-bg text-danger-text',
        'info' => 'bg-info-bg text-info-text',
    ][$status] ?? 'bg-info-bg text-info-text';
@endphp

<span {{ $attributes->class("inline-flex rounded-full px-3 py-1 text-xs font-semibold {$styles}") }}>{{ $label }}</span>
