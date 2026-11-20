<x-dashboard-layout title="Jadwal & Kuota" role="admin">
    <x-toast />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Jadwal praktik</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola waktu praktik dan kuota reservasi online.</p>
        </div>
        <a href="{{ route('admin.jadwal-praktik.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tambah jadwal</a>
    </div>
    <x-search-filter :action="route('admin.jadwal-praktik.index')" :show-search="false">
        <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <label for="id_layanan" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Layanan</label>
                <select id="id_layanan" name="id_layanan" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua layanan</option>
                    @foreach ($layananList as $layanan)
                        <option value="{{ $layanan->id_layanan }}" @selected(($filters['id_layanan'] ?? '') == $layanan->id_layanan)>{{ $layanan->nama_layanan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="id_dokter" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Dokter</label>
                <select id="id_dokter" name="id_dokter" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua dokter</option>
                    @foreach ($dokterList as $dokter)
                        <option value="{{ $dokter->id_dokter }}" @selected(($filters['id_dokter'] ?? '') == $dokter->id_dokter)>{{ $dokter->nama_dokter }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="hari_praktik_filter" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Hari</label>
                <select id="hari_praktik_filter" name="hari_praktik" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua hari</option>
                    @foreach (['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['hari_praktik'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-search-filter>
    <x-card class="!p-4 sm:!p-6">
        @if ($jadwal->isEmpty())
            <x-empty-state message="Belum ada jadwal praktik yang sesuai." :action="route('admin.jadwal-praktik.create')" action-label="Tambah jadwal" />
        @else
            <x-data-table :items="$jadwal">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Dokter</th>
                        <th scope="col" class="px-4 py-3">Layanan</th>
                        <th scope="col" class="px-4 py-3">Hari</th>
                        <th scope="col" class="px-4 py-3">Jam</th>
                        <th scope="col" class="px-4 py-3">Kuota per slot</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($jadwal as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="px-4 py-3 font-medium">{{ $item->dokter->nama_dokter }}</td>
                        <td class="px-4 py-3">{{ $item->layanan->nama_layanan }}</td>
                        <td class="px-4 py-3">{{ ucfirst($item->hari_praktik) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ \Illuminate\Support\Carbon::parse($item->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($item->jam_selesai)->format('H.i') }} WITA</td>
                        <td class="px-4 py-3">{{ $item->kuota_per_slot }} per slot <span class="text-slate-600">· {{ $item->jumlah_slot }} slot</span></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.jadwal-praktik.edit', $item) }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-3 text-sm font-semibold text-primary-600 hover:bg-primary-50">Ubah</a>
                                <x-confirm-delete
                                    id="hapus-jadwal-{{ $item->id_jadwal }}"
                                    :action="route('admin.jadwal-praktik.destroy', $item)"
                                    :name="'jadwal praktik '.$item->dokter->nama_dokter"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>
</x-dashboard-layout>
