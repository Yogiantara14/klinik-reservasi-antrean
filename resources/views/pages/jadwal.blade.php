<x-public-layout title="Jadwal & Dokter">
    @php
        $hariLabel = [
            'senin' => 'Senin',
            'selasa' => 'Selasa',
            'rabu' => 'Rabu',
            'kamis' => 'Kamis',
            'jumat' => 'Jumat',
            'sabtu' => 'Sabtu',
            'minggu' => 'Minggu',
        ];
        $hariTanggal = $hariLabel[
            ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']
                [\Illuminate\Support\Carbon::parse($tanggal)->dayOfWeekIso - 1]
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Jadwal &amp; Dokter</h1>
            <p class="mt-2 text-sm text-slate-600">Jadwal praktik pada {{ $hariTanggal }}, {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') }}.</p>
        </div>
        <form method="GET" action="{{ route('jadwal') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="tanggal" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Pilih tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}" required class="min-h-10 rounded-[10px] border border-line bg-surface px-3 text-sm text-navy-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <button type="submit" class="min-h-10 rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Tampilkan</button>
        </form>
    </div>

    <div class="mt-7 space-y-8">
        @forelse ($jadwalPerLayanan as $namaLayanan => $jadwalLayanan)
            <section aria-labelledby="layanan-{{ $loop->index }}">
                <h2 id="layanan-{{ $loop->index }}" class="mb-3 text-xl font-semibold text-navy-900">{{ $namaLayanan }}</h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($jadwalLayanan as $jadwal)
                        @php
                            $kuotaTerpakai = (int) $jadwal->kuota_terpakai;
                            $kuotaTersedia = max(0, $jadwal->kuota_harian - $kuotaTerpakai);
                            $persentaseTerpakai = $jadwal->kuota_harian > 0
                                ? min(100, (int) round($kuotaTerpakai / $jadwal->kuota_harian * 100))
                                : 100;
                        @endphp
                        <x-card>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold text-navy-900">{{ $jadwal->dokter->nama_dokter }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ \Illuminate\Support\Carbon::parse($jadwal->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($jadwal->jam_selesai)->format('H.i') }} WITA
                                    </p>
                                </div>
                                <span class="rounded-full bg-primary-100 px-3 py-1 text-xs font-semibold text-primary-600">{{ $kuotaTersedia }} tersedia</span>
                            </div>
                            <div class="mt-5">
                                <div class="mb-2 flex items-center justify-between gap-2 text-xs font-semibold">
                                    <span class="{{ $kuotaTersedia === 0 ? 'text-danger-text' : 'text-slate-600' }}">
                                        {{ $kuotaTersedia === 0 ? 'Penuh' : $kuotaTersedia.' dari '.$jadwal->kuota_harian.' kuota tersedia' }}
                                    </span>
                                    <span class="text-slate-600">{{ $kuotaTerpakai }} / {{ $jadwal->kuota_harian }} terpakai</span>
                                </div>
                                <div
                                    role="progressbar"
                                    aria-label="Kuota reservasi online"
                                    aria-valuemin="0"
                                    aria-valuemax="{{ $jadwal->kuota_harian }}"
                                    aria-valuenow="{{ min($kuotaTerpakai, $jadwal->kuota_harian) }}"
                                    class="h-2 overflow-hidden rounded-full bg-primary-100"
                                >
                                    <div class="{{ $kuotaTersedia === 0 ? 'bg-danger' : 'bg-primary-600' }} h-full rounded-full" style="width: {{ $persentaseTerpakai }}%"></div>
                                </div>
                            </div>
                            <div class="mt-5 flex justify-end">
                                <a href="{{ route('reservasi.buat', ['jadwal' => $jadwal->id_jadwal, 'tanggal' => $tanggal]) }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Reservasi</a>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            </section>
        @empty
            <x-card>
                <p class="text-sm text-slate-600">Tidak ada jadwal praktik pada tanggal ini.</p>
            </x-card>
        @endforelse
    </div>
</x-public-layout>
