@props(['slots', 'name' => null, 'selected' => null])

<div @if ($name) role="radiogroup" aria-label="Pilih slot jam" @else role="list" aria-label="Ketersediaan slot jam" @endif class="flex flex-wrap gap-2">
    @foreach ($slots as $slot)
        @php
            $disabled = $slot['tidak_tersedia'];
            $statusClass = $disabled ? 'border-line bg-status-cancelled-bg text-status-cancelled-text' : 'border-line bg-surface text-navy-900 hover:border-primary-500';
        @endphp
        @if ($name)
            <label class="relative inline-flex min-h-10 items-center rounded-[10px] border px-3 py-1 text-sm focus-within:ring-2 focus-within:ring-primary-500 {{ $statusClass }} {{ $disabled ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                <input
                    class="peer sr-only"
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $slot['jam_kunjungan'] }}"
                    @checked($selected === $slot['jam_kunjungan'])
                    @disabled($disabled)
                    required
                >
                <span class="pointer-events-none absolute inset-0 rounded-[9px] peer-checked:bg-primary-600"></span>
                <span class="relative z-10 flex flex-col leading-tight peer-checked:text-white">
                    <span class="font-semibold">{{ $slot['label'] }}</span>
                    <span class="text-[11px]">
                        @if ($slot['penuh'])
                            Penuh
                        @elseif ($slot['lewat'])
                            Lewat
                        @else
                            sisa {{ $slot['kuota_tersisa'] }}
                        @endif
                    </span>
                </span>
            </label>
        @else
            <span role="listitem" class="inline-flex min-h-10 items-center rounded-[10px] border px-3 py-1 text-sm {{ $statusClass }}">
                <span class="flex flex-col leading-tight">
                    <span class="font-semibold">{{ $slot['label'] }}</span>
                    <span class="text-[11px]">
                        @if ($slot['penuh'])
                            Penuh
                        @elseif ($slot['lewat'])
                            Lewat
                        @else
                            sisa {{ $slot['kuota_tersisa'] }}
                        @endif
                    </span>
                </span>
            </span>
        @endif
    @endforeach
</div>
