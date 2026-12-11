@props(['label', 'icon', 'href' => null, 'active' => false, 'disabled' => false])

@if ($disabled)
    <span aria-disabled="true" class="flex min-h-11 cursor-not-allowed items-center gap-3 rounded-[10px] px-3 text-sm text-white/65">
        <x-icon :name="$icon" />
        <span class="min-w-0">{{ $label }}</span>
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-[10px] px-3 text-sm {{ $active ? 'bg-white/15 font-semibold text-white' : 'text-white hover:bg-white/10' }}">
        <x-icon :name="$icon" />
        <span class="min-w-0">{{ $label }}</span>
    </a>
@endif
