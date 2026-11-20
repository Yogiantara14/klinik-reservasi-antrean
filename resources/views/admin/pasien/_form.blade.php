<form method="POST" action="{{ $action }}" class="max-w-xl space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <x-input name="nama_lengkap" label="Nama lengkap" :value="$pasien?->nama_lengkap" maxlength="100" required />
    <x-input name="nik" label="NIK" :value="$pasien?->nik" inputmode="numeric" maxlength="16" required />
    <x-input name="no_whatsapp" label="Nomor WhatsApp" :value="$pasien?->no_whatsapp" inputmode="tel" maxlength="20" placeholder="Contoh: +6281234567890" required />
    @if ($pasien)
        <div>
            <p class="text-[13px] font-semibold text-navy-900">Akun pasien</p>
            <p class="mt-1 text-sm text-slate-600">{{ $pasien->user?->username ?? 'Walk-in (tanpa akun)' }}</p>
        </div>
    @endif
    <div class="flex gap-2">
        <x-button type="submit">Simpan</x-button>
        <a href="{{ route('admin.pasien.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Batal</a>
    </div>
</form>
