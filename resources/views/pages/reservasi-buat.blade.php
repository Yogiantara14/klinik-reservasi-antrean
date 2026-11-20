<x-public-layout title="Buat Reservasi">
    <x-toast />

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-navy-900">Buat Reservasi</h1>
        <p class="mt-2 text-sm text-slate-600">Pilih layanan, tanggal, jadwal praktik, dan satu slot jam kunjungan.</p>
    </div>

    <x-card>
        <form method="GET" action="{{ route('reservasi.buat') }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label for="layanan" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Layanan</label>
                <select id="layanan" name="layanan" required class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Pilih layanan</option>
                    @foreach ($layananList as $layanan)
                        <option value="{{ $layanan->id_layanan }}" @selected((string) $idLayanan === (string) $layanan->id_layanan)>{{ $layanan->nama_layanan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Tanggal kunjungan</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}" min="{{ $tanggalMinimal }}" max="{{ $tanggalMaksimal }}" required class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <x-button type="submit">Tampilkan Jadwal</x-button>
        </form>

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-xl bg-danger-bg px-4 py-3 text-sm text-danger-text">
                <p class="font-semibold">Reservasi belum dapat diproses.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>

    @if ($idLayanan)
        <section class="mt-6" aria-labelledby="judul-jadwal">
            <h2 id="judul-jadwal" class="mb-3 text-lg font-semibold text-navy-900">Jadwal praktik</h2>
            @if ($jadwalTersedia->isEmpty())
                <x-card>
                    <p class="text-sm text-slate-600">Tidak ada jadwal praktik untuk layanan dan tanggal yang dipilih.</p>
                </x-card>
            @else
                <div class="space-y-4">
                    @foreach ($jadwalTersedia as $jadwal)
                        @php
                            $tersedia = collect($jadwal->slot_jam)->contains(fn (array $slot): bool => ! $slot['tidak_tersedia']);
                            $dipilihDariJadwal = $jadwalTerpilih === $jadwal->id_jadwal;
                        @endphp
                        <x-card @class(['ring-2 ring-primary-500' => $dipilihDariJadwal])>
                            <div>
                                <h3 class="font-semibold text-navy-900">{{ $jadwal->dokter->nama_dokter }}</h3>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ \Illuminate\Support\Carbon::parse($jadwal->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($jadwal->jam_selesai)->format('H.i') }} WITA
                                    · {{ count($jadwal->slot_jam) }} slot
                                </p>
                            </div>
                            <form method="POST" action="{{ route('reservasi.simpan') }}" class="mt-4">
                                @csrf
                                <input type="hidden" name="id_jadwal" value="{{ $jadwal->id_jadwal }}">
                                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                <p class="mb-2 text-xs font-semibold text-slate-600">Pilih satu slot jam</p>
                                <x-slot-pilihan
                                    :slots="$jadwal->slot_jam"
                                    name="jam_kunjungan"
                                    :selected="old('jam_kunjungan')"
                                />
                                <div class="mt-4 flex justify-end">
                                    <x-button type="submit" :disabled="! $tersedia">Reservasi</x-button>
                                </div>
                            </form>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</x-public-layout>
