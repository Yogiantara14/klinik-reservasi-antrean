<x-dashboard-layout title="Tambah Pasien" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Tambah pasien walk-in</h2>
        @if ($pasienDenganNik)
            <div class="mb-5 rounded-xl bg-danger-bg px-4 py-3 text-sm text-danger-text" role="alert">
                NIK tersebut sudah terdaftar untuk pasien
                <a class="font-semibold underline" href="{{ route('admin.pasien.edit', $pasienDenganNik) }}">{{ $pasienDenganNik->nama_lengkap }}</a>.
            </div>
        @endif
        @include('admin.pasien._form', ['pasien' => null, 'action' => route('admin.pasien.store'), 'method' => 'POST'])
    </x-card>
</x-dashboard-layout>
