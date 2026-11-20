<x-dashboard-layout title="Akun Admin" role="admin">
    <x-toast />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Daftar akun Admin</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola akun yang memiliki akses Admin.</p>
        </div>
        <a href="{{ route('admin.akun-admin.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tambah akun Admin</a>
    </div>
    <x-card class="!p-4 sm:!p-6">
        @if ($akunAdmin->isEmpty())
            <x-empty-state message="Belum ada akun Admin." :action="route('admin.akun-admin.create')" action-label="Tambah akun Admin" />
        @else
            <x-data-table :items="$akunAdmin">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Username</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($akunAdmin as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="px-4 py-3 font-medium">{{ $item->username }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.akun-admin.edit', $item) }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-3 text-sm font-semibold text-primary-600 hover:bg-primary-50">Atur ulang kata sandi</a>
                                <x-confirm-delete
                                    id="hapus-akun-admin-{{ $item->id_user }}"
                                    :action="route('admin.akun-admin.destroy', $item)"
                                    :name="'akun Admin '.$item->username"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>
</x-dashboard-layout>
