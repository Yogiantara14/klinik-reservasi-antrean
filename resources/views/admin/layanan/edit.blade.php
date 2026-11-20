<x-dashboard-layout title="Ubah Layanan" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Ubah layanan</h2>
        @include('admin.layanan._form', ['action' => route('admin.layanan.update', $layanan), 'method' => 'PUT'])
    </x-card>
</x-dashboard-layout>
