<x-dashboard-layout title="Tambah Layanan" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Tambah layanan</h2>
        @include('admin.layanan._form', ['layanan' => null, 'action' => route('admin.layanan.store'), 'method' => 'POST'])
    </x-card>
</x-dashboard-layout>
