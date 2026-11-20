<form method="POST" action="{{ $action }}" class="max-w-xl space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <x-input name="nama_layanan" label="Nama layanan" :value="$layanan?->nama_layanan" maxlength="50" required />
    <div class="flex gap-2">
        <x-button type="submit">Simpan</x-button>
        <a href="{{ route('admin.layanan.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Batal</a>
    </div>
</form>
