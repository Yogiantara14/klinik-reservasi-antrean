@props(['used', 'quota'])

@php
    $penuh = $used >= $quota;
    $persentase = $quota > 0 ? min(100, ($used / $quota) * 100) : 0;
@endphp

<div>
    <div class="h-2 overflow-hidden rounded-full bg-primary-100" role="progressbar" aria-label="Kuota reservasi online" aria-valuemin="0" aria-valuemax="{{ $quota }}" aria-valuenow="{{ min($used, $quota) }}">
        <div class="h-full rounded-full {{ $penuh ? 'bg-danger' : 'bg-primary-600' }}" style="width: {{ $persentase }}%"></div>
    </div>
    <div class="mt-2 flex items-center justify-between gap-2 text-sm text-slate-600">
        <span>{{ $used }} / {{ $quota }} terpakai · sisa {{ max(0, $quota - $used) }}</span>
        @if ($penuh)
            <x-status-label status="error" label="Penuh" />
        @endif
    </div>
</div>
