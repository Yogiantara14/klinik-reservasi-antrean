<form method="POST" action="{{ $action }}" class="max-w-xl space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    @if ($method === 'POST')
        <x-input name="username" label="Username" maxlength="50" autocomplete="username" required />
    @else
        <div>
            <p class="text-[13px] font-semibold text-navy-900">Username</p>
            <p class="mt-1 text-sm text-slate-600">{{ $akunAdmin->username }}</p>
        </div>
    @endif
    <x-input name="password" label="{{ $method === 'POST' ? 'Kata sandi' : 'Kata sandi baru' }}" type="password" autocomplete="new-password" required />
    <x-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" required />
    <div class="flex gap-2">
        <x-button type="submit">{{ $method === 'POST' ? 'Tambah akun' : 'Simpan kata sandi' }}</x-button>
        <a href="{{ route('admin.akun-admin.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Batal</a>
    </div>
</form>
