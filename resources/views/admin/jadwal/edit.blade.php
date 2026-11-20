<x-dashboard-layout title="Ubah Jadwal Praktik" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Ubah jadwal praktik</h2>
        @include('admin.jadwal._form', ['action' => route('admin.jadwal-praktik.update', $jadwal), 'method' => 'PUT'])
    </x-card>
</x-dashboard-layout>
