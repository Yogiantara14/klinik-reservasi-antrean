@php
    $notice = session('success') ? ['Berhasil', session('success'), 'bg-success-bg text-success-text'] : (session('error') ? ['Gagal', session('error'), 'bg-danger-bg text-danger-text'] : null);
@endphp

@if ($notice)
    <div data-toast role="status" aria-live="polite" class="mb-5 rounded-xl px-4 py-3 text-sm {{ $notice[2] }}">
        <span class="font-semibold">{{ $notice[0] }}.</span> {{ $notice[1] }}
    </div>
@endif
