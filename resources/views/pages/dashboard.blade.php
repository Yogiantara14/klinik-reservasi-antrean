<x-dashboard-layout :title="$title" :role="$role">
    <p class="mb-4 text-sm font-semibold">Selamat datang, {{ auth()->user()->nama_tampil }}</p>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-slate-600">Ringkasan hari ini</p>
            @php
                $namaHari = [
                    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
                    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu',
                ];
                $namaBulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
                $tanggalTampilan = \Illuminate\Support\Carbon::parse($tanggal);
            @endphp
            <p class="mt-1 text-sm text-slate-600">{{ $namaHari[$tanggalTampilan->format('l')] }}, {{ $tanggalTampilan->format('d') }} {{ $namaBulan[(int) $tanggalTampilan->format('n')] }} {{ $tanggalTampilan->format('Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.antrean.index') }}" class="inline-flex min-h-10 items-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Kelola Antrean</a>
            <a href="{{ route('admin.walk-in.index') }}" class="inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Pendaftaran Walk-in</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Total Pendaftaran', $statistik['total'], 'clipboard-list'],
            ['Menunggu', $statistik['menunggu'], 'clock'],
            ['Sedang Dilayani', $statistik['sedang_dilayani'], 'activity'],
            ['Selesai', $statistik['selesai'], 'circle-check'],
        ] as [$label, $jumlah, $icon])
            <x-card>
                <div class="flex items-center gap-4">
                    <div class="flex size-11 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                        <x-icon :name="$icon" />
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-primary-600">{{ $jumlah }}</p>
                        <p class="text-xs font-semibold text-slate-600">{{ $label }}</p>
                    </div>
                </div>
            </x-card>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
        <x-card>
            <h2 class="mb-4 text-lg font-semibold">Antrean Hari Ini</h2>
            @if($antreanHariIni->isEmpty())
                <x-empty-state message="Belum ada antrean hari ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Nomor</th>
                                <th class="px-4 py-3">Nama Pasien</th>
                                <th class="px-4 py-3">Jam Kunjungan</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($antreanHariIni as $reservasi)
                                <tr class="hover:bg-primary-50">
                                    <td class="px-4 py-3 font-bold text-primary-600">{{ $reservasi->nomor_antrean }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $reservasi->pasien->nama_lengkap }}</td>
                                    <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($reservasi->jam_kunjungan)->format('H.i') }} WITA</td>
                                    <td class="px-4 py-3"><x-status-label :status="$reservasi->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-4 text-lg font-semibold">Pemakaian Kuota</h2>
            @if($kuotaPerJadwal->isEmpty())
                <x-empty-state message="Tidak ada jadwal praktik hari ini." />
            @else
                <div class="space-y-5">
                    @foreach($kuotaPerJadwal as $item)
                        <div>
                            <p class="font-semibold">{{ $item['jadwal']->layanan->nama_layanan }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Carbon::parse($item['jadwal']->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($item['jadwal']->jam_selesai)->format('H.i') }} WITA</p>
                            <p class="mt-2 text-sm">{{ $item['terpakai'] }} / {{ $item['kapasitas'] }} terpakai</p>
                            <x-quota-bar :used="$item['terpakai']" :quota="$item['kapasitas']" />
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-dashboard-layout>
