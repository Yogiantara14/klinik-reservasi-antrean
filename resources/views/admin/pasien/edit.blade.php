<x-dashboard-layout title="Ubah Pasien" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Ubah data pasien</h2>
        @include('admin.pasien._form', ['action' => route('admin.pasien.update', $pasien), 'method' => 'PUT'])
    </x-card>
</x-dashboard-layout>
