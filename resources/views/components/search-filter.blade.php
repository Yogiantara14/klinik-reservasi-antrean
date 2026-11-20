@props(['action', 'placeholder' => 'Cari data', 'showSearch' => true])

<form method="GET" action="{{ $action }}" class="mb-5 flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 sm:flex-row sm:items-end">
    @if ($showSearch)
        <div class="min-w-0 flex-1">
            <label for="filter-search" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Pencarian</label>
            <input id="filter-search" name="search" type="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-navy-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
        </div>
    @endif
    {{ $slot }}
    <div class="flex gap-2">
        <x-button type="submit">Terapkan</x-button>
        <a href="{{ $action }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Atur Ulang</a>
    </div>
</form>
