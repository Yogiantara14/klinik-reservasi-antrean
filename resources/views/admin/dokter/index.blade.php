<x-dashboard-layout title="Data Dokter" role="admin">
    <x-toast />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Daftar dokter</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola data dokter, akun, dan jadwal praktiknya.</p>
        </div>
        <a href="{{ route('admin.dokter.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tambah dokter</a>
    </div>
    <x-card class="!p-4 sm:!p-6">
        @if ($dokter->isEmpty())
            <x-empty-state message="Belum ada data dokter." :action="route('admin.dokter.create')" action-label="Tambah dokter" />
        @else
            <x-data-table :items="$dokter">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama Dokter</th>
                        <th scope="col" class="px-4 py-3">Spesialisasi</th>
                        <th scope="col" class="px-4 py-3">Username Akun</th>
                        <th scope="col" class="px-4 py-3">Jadwal Praktik</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($dokter as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="px-4 py-3 font-medium">{{ $item->nama_dokter }}</td>
                        <td class="px-4 py-3">{{ $item->spesialisasi }}</td>
                        <td class="px-4 py-3">{{ $item->user->username }}</td>
                        <td class="px-4 py-3">
                            @forelse ($item->ringkasanJadwalPraktik() as $ringkasan)
                                <p class="text-xs">{{ $ringkasan }}</p>
                            @empty
                                <span class="text-sm text-slate-600">Belum ada jadwal</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.dokter.edit', $item) }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-3 text-sm font-semibold text-primary-600 hover:bg-primary-50">Ubah</a>
                                <x-confirm-delete
                                    id="hapus-dokter-{{ $item->id_dokter }}"
                                    :action="route('admin.dokter.destroy', $item)"
                                    :name="'dokter '.$item->nama_dokter"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>
</x-dashboard-layout>
