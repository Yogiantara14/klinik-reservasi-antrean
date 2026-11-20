<x-dashboard-layout title="Tambah Akun Admin" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Tambah akun Admin</h2>
        @include('admin.akun-admin._form', ['action' => route('admin.akun-admin.store'), 'method' => 'POST'])
    </x-card>
</x-dashboard-layout>
