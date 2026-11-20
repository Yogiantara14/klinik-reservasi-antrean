<x-dashboard-layout title="Tambah Jadwal Praktik" role="admin">
    <x-card>
        <h2 class="mb-5 text-lg font-semibold">Tambah jadwal praktik</h2>
        @include('admin.jadwal._form', ['jadwal' => null, 'action' => route('admin.jadwal-praktik.store'), 'method' => 'POST'])
    </x-card>
</x-dashboard-layout>
