@props(['label', 'href' => null, 'active' => false, 'disabled' => false])

@if ($disabled)
    <span aria-disabled="true" class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-[10px] px-3 text-sm text-white/65">
        <span aria-hidden="true" class="size-2 rounded-full border border-current"></span>
        {{ $label }}
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-[10px] px-3 text-sm {{ $active ? 'bg-white/15 font-semibold text-white' : 'text-white hover:bg-white/10' }}">
        <span aria-hidden="true" class="size-2 rounded-full border border-current"></span>
        {{ $label }}
    </a>
@endif
