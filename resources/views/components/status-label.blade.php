@props(['label' => null, 'status' => 'info'])

@php
    $styles = [
        'menunggu' => 'bg-status-waiting-bg text-status-waiting-text',
        'dilewati' => 'bg-status-skipped-bg text-status-skipped-text',
        'sedang_dilayani' => 'bg-status-serving-bg text-status-serving-text',
        'selesai' => 'bg-status-completed-bg text-status-completed-text',
        'dibatalkan' => 'bg-status-cancelled-bg text-status-cancelled-text',
        'success' => 'bg-success-bg text-success-text',
        'warning' => 'bg-warning-bg text-warning-text',
        'error' => 'bg-danger-bg text-danger-text',
        'info' => 'bg-info-bg text-info-text',
    ][$status] ?? 'bg-info-bg text-info-text';
    $labels = [
        'menunggu' => 'Menunggu',
        'dilewati' => 'Dilewati',
        'sedang_dilayani' => 'Sedang Dilayani',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp

<span {{ $attributes->class("inline-flex rounded-full px-3 py-1 text-xs font-semibold {$styles}") }}>{{ $labels[$status] ?? $label }}</span>
