<x-dashboard-layout title="Ubah Dokter" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Ubah data dokter</h2>
        @include('admin.dokter._form', ['action' => route('admin.dokter.update', $dokter), 'method' => 'PUT'])
    </x-card>
</x-dashboard-layout>
