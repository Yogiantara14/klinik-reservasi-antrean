<x-dashboard-layout title="Jadwal Saya" role="dokter">
    <x-card class="overflow-hidden p-0">
        <div class="border-b border-line px-5 py-4">
            <h2 class="text-lg font-semibold text-navy-900">Jadwal praktik saya</h2>
        </div>
        @if ($jadwal->isEmpty())
            <div class="p-5">
                <x-empty-state message="Belum ada jadwal praktik yang ditetapkan untuk Anda." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Hari</th>
                            <th scope="col" class="px-5 py-3">Jam praktik</th>
                            <th scope="col" class="px-5 py-3">Jumlah slot</th>
                            <th scope="col" class="px-5 py-3">Layanan</th>
                            <th scope="col" class="px-5 py-3">Kuota per slot</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($jadwal as $item)
                            <tr class="hover:bg-primary-50">
                                <td class="px-5 py-4">{{ ucfirst($item->hari_praktik) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">{{ \Illuminate\Support\Carbon::parse($item->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($item->jam_selesai)->format('H.i') }} WITA</td>
                                <td class="px-5 py-4">{{ $item->jumlah_slot }}</td>
                                <td class="px-5 py-4">{{ $item->layanan->nama_layanan }}</td>
                                <td class="px-5 py-4">{{ $item->kuota_per_slot }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-dashboard-layout>
