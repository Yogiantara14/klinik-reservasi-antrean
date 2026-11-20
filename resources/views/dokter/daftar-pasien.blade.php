<x-dashboard-layout title="Daftar Pasien" role="dokter">
    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-danger-bg bg-danger-bg px-4 py-3 text-sm text-danger-text">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-card class="mb-6">
        <form method="GET" action="{{ route('dokter.daftar-pasien') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
            <div>
                <label for="tanggal-kunjungan" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Tanggal kunjungan</label>
                <input id="tanggal-kunjungan" name="tanggal" type="date" value="{{ $tanggal }}" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <div>
                <label for="jadwal" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Jadwal praktik</label>
                <select id="jadwal" name="id_jadwal" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20" @disabled($jadwalSaya->isEmpty())>
                    <option value="">Pilih jadwal</option>
                    @foreach ($jadwalSaya as $item)
                        <option value="{{ $item->id_jadwal }}" @selected($jadwalTerpilih?->id_jadwal === $item->id_jadwal)>{{ ucfirst($item->hari_praktik) }} · {{ \Illuminate\Support\Carbon::parse($item->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($item->jam_selesai)->format('H.i') }} · {{ $item->layanan->nama_layanan }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700" @disabled($jadwalSaya->isEmpty())>Terapkan</button>
        </form>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="border-b border-line px-5 py-4">
            <h2 class="text-lg font-semibold text-navy-900">Daftar pasien</h2>
            @if ($jadwalTerpilih)
                <p class="mt-1 text-sm text-slate-600">{{ $jadwalTerpilih->layanan->nama_layanan }} · {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d M Y') }}</p>
            @endif
        </div>
        @if ($jadwalSaya->isEmpty())
            <div class="p-5">
                <x-empty-state message="Belum ada jadwal praktik yang ditetapkan untuk Anda." />
            </div>
        @elseif (! $jadwalTerpilih)
            <div class="p-5">
                <x-empty-state message="Pilih tanggal dan jadwal praktik Anda untuk melihat daftar pasien." />
            </div>
        @elseif ($reservasi->isEmpty())
            <div class="p-5">
                <x-empty-state message="Belum ada pasien pada jadwal dan tanggal yang dipilih." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Jam kunjungan</th>
                            <th scope="col" class="px-5 py-3">Nomor antrean</th>
                            <th scope="col" class="px-5 py-3">Nama pasien</th>
                            <th scope="col" class="px-5 py-3">Sumber</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($reservasi as $item)
                            <tr class="hover:bg-primary-50">
                                <td class="whitespace-nowrap px-5 py-4">{{ \Illuminate\Support\Carbon::parse($item->jam_kunjungan)->format('H.i') }} WITA</td>
                                <td class="px-5 py-4 font-semibold">{{ $item->nomor_antrean }}</td>
                                <td class="px-5 py-4">{{ $item->pasien->nama_lengkap }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $item->sumber_pendaftaran === 'online' ? 'bg-source-online-bg text-source-online-text' : 'bg-source-walk-in-bg text-source-walk-in-text' }}">
                                        {{ $item->sumber_pendaftaran === 'online' ? 'Online' : 'Walk-in' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4"><x-status-label :status="$item->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-dashboard-layout>
