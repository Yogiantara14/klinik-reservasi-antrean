<form method="POST" action="{{ $action }}" class="max-w-xl space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <x-input name="nama_dokter" label="Nama dokter" :value="$dokter?->nama_dokter" maxlength="100" required />
    <x-input name="spesialisasi" label="Spesialisasi" :value="$dokter?->spesialisasi" maxlength="50" required />
    <x-input name="username" label="Username" :value="$dokter?->user?->username" maxlength="50" autocomplete="username" required />
    <x-input name="password" label="{{ $dokter ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}" type="password" autocomplete="new-password" :required="! $dokter" />
    <x-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" :required="! $dokter" />
    <div class="flex gap-2">
        <x-button type="submit">Simpan</x-button>
        <a href="{{ route('admin.dokter.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Batal</a>
    </div>
</form>
