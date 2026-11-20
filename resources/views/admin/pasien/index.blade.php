<x-dashboard-layout title="Data Pasien" role="admin">
    <x-toast />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Daftar pasien</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola identitas pasien yang terdaftar di klinik.</p>
        </div>
        <a href="{{ route('admin.pasien.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tambah pasien</a>
    </div>
    <x-search-filter :action="route('admin.pasien.index')" placeholder="Cari nama atau NIK" />
    <x-card class="!p-4 sm:!p-6">
        @if ($pasien->isEmpty())
            <x-empty-state message="Belum ada data pasien yang sesuai." :action="route('admin.pasien.create')" action-label="Tambah pasien" />
        @else
            <x-data-table :items="$pasien">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama lengkap</th>
                        <th scope="col" class="px-4 py-3">NIK</th>
                        <th scope="col" class="px-4 py-3">Nomor WhatsApp</th>
                        <th scope="col" class="px-4 py-3">Keterangan</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($pasien as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="px-4 py-3 font-medium">{{ $item->nama_lengkap }}</td>
                        <td class="px-4 py-3">{{ $item->nik }}</td>
                        <td class="px-4 py-3">{{ $item->no_whatsapp }}</td>
                        <td class="px-4 py-3">
                            @if ($item->user)
                                <span>Punya akun</span>
                                <span class="block text-xs text-slate-600">{{ $item->user->username }}</span>
                            @else
                                Walk-in (tanpa akun)
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <a href="{{ route('admin.pasien.edit', $item) }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-3 text-sm font-semibold text-primary-600 hover:bg-primary-50">Ubah</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>
</x-dashboard-layout>
