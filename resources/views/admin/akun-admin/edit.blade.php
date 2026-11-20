<x-dashboard-layout title="Atur Ulang Kata Sandi Admin" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Atur ulang kata sandi</h2>
        @include('admin.akun-admin._form', ['action' => route('admin.akun-admin.update', $akunAdmin), 'method' => 'PUT'])
    </x-card>
</x-dashboard-layout>
