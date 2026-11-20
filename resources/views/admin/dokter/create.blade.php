<x-dashboard-layout title="Tambah Dokter" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Tambah dokter dan akun</h2>
        @include('admin.dokter._form', ['dokter' => null, 'action' => route('admin.dokter.store'), 'method' => 'POST'])
    </x-card>
</x-dashboard-layout>
