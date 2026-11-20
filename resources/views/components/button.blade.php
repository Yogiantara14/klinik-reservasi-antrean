@props(['type' => 'button', 'variant' => 'primary'])

@php
    $styles = [
        'primary' => 'bg-primary-600 text-white hover:bg-primary-700',
        'secondary' => 'border border-primary-600 bg-surface text-primary-600 hover:bg-primary-50',
        'danger' => 'bg-danger text-white hover:opacity-90',
    ][$variant];
@endphp

<button {{ $attributes->merge(['type' => $type])->class("inline-flex min-h-10 items-center justify-center rounded-[10px] px-4 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 {$styles}") }}>
    {{ $slot }}
</button>
