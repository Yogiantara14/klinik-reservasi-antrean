<x-dashboard-layout title="Data Layanan" role="admin">
    <x-toast />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Daftar layanan</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola jenis layanan yang tersedia di klinik.</p>
        </div>
        <a href="{{ route('admin.layanan.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tambah layanan</a>
    </div>
    <x-search-filter :action="route('admin.layanan.index')" placeholder="Cari nama layanan" />
    <x-card class="!p-4 sm:!p-6">
        @if ($layanan->isEmpty())
            <x-empty-state message="Belum ada data layanan." :action="route('admin.layanan.create')" action-label="Tambah layanan" />
        @else
            <x-data-table :items="$layanan">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama layanan</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($layanan as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="px-4 py-3 font-medium">{{ $item->nama_layanan }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.layanan.edit', $item) }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-3 text-sm font-semibold text-primary-600 hover:bg-primary-50">Ubah</a>
                                <x-confirm-delete
                                    id="hapus-layanan-{{ $item->id_layanan }}"
                                    :action="route('admin.layanan.destroy', $item)"
                                    :name="'layanan '.$item->nama_layanan"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>
</x-dashboard-layout>
