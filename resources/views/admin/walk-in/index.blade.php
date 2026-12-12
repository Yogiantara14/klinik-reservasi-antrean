<x-dashboard-layout title="Pendaftaran Walk-in" role="admin">
    <x-toast />

    @if ($reservasiWalkIn)
        <x-card class="mb-6">
            <h2 class="mb-4 text-lg font-semibold text-navy-900">Pendaftaran berhasil</h2>
            <div class="rounded-[16px] border border-line bg-surface p-6 text-center">
                <p class="text-sm font-semibold text-slate-600">Nomor antrean</p>
                <p class="my-2 text-5xl font-extrabold text-primary-600">{{ $reservasiWalkIn->nomor_antrean }}</p>
                <p class="font-semibold text-navy-900">{{ $reservasiWalkIn->layanan->nama_layanan }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $reservasiWalkIn->jadwalPraktik->dokter->nama_dokter }}</p>
                <p class="mt-2 text-sm text-navy-900">{{ \Illuminate\Support\Carbon::parse($reservasiWalkIn->tanggal_kunjungan)->locale('id')->translatedFormat('l, d M Y') }}</p>
                <p class="mt-1 text-sm text-navy-900">Datang pukul {{ str_replace(':', '.', substr($reservasiWalkIn->jam_kunjungan, 0, 5)) }} WITA</p>
                <span class="mt-3 inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu</span>
            </div>
        </x-card>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="mb-1 text-lg font-semibold text-navy-900">Langkah 1: Cari pasien</h2>
            <p class="mb-5 text-sm text-slate-600">Cari identitas pasien berdasarkan Nomor Induk Kependudukan.</p>

            <form method="GET" action="{{ route('admin.walk-in.index') }}" class="space-y-4">
                <div>
                    <label for="nik-cari" class="mb-2 block text-[13px] font-semibold text-slate-600">NIK</label>
                    <input id="nik-cari" name="nik" type="text" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" value="{{ $nik }}" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900" placeholder="16 digit angka">
                    @error('nik')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Cari pasien</button>
            </form>

            @if ($nik !== '' && $pasien)
                <div class="mt-5 rounded-[10px] border border-line bg-primary-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-600">Pasien ditemukan</p>
                    <p class="mt-1 font-semibold text-navy-900">{{ $pasien->nama_lengkap }}</p>
                    <p class="mt-1 text-sm text-slate-600">WhatsApp/telepon: {{ $pasien->no_whatsapp }}</p>
                </div>
            @elseif ($nik !== '')
                <div class="mt-5">
                    <p class="mb-4 text-sm text-slate-600">Pasien tidak ditemukan. Lengkapi identitas baru.</p>
                </div>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-1 text-lg font-semibold text-navy-900">Langkah 2: Pilih layanan dan jadwal</h2>
            <p class="mb-5 text-sm text-slate-600">Tanggal kunjungan: {{ \Illuminate\Support\Carbon::parse($tanggalHariIni, 'Asia/Makassar')->locale('id')->translatedFormat('l, d F Y') }}</p>

            @if ($nik !== '')
                <form method="POST" action="{{ route('admin.walk-in.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="nik" value="{{ $nik }}">

                    @if (! $pasien)
                        <div>
                            <label for="nama-lengkap" class="mb-2 block text-[13px] font-semibold text-slate-600">Nama lengkap</label>
                            <input id="nama-lengkap" name="nama_lengkap" type="text" maxlength="100" value="{{ old('nama_lengkap') }}" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900">
                            @error('nama_lengkap')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="no-whatsapp" class="mb-2 block text-[13px] font-semibold text-slate-600">Nomor WhatsApp/telepon</label>
                            <input id="no-whatsapp" name="no_whatsapp" type="tel" maxlength="20" value="{{ old('no_whatsapp') }}" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900" placeholder="+628...">
                            @error('no_whatsapp')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="id-jadwal" class="mb-2 block text-[13px] font-semibold text-slate-600">Layanan dan jadwal</label>
                        @if ($jadwalHariIni->isEmpty())
                            <p role="status" class="rounded-[10px] bg-primary-50 p-4 text-sm text-slate-600">Tidak ada jadwal praktik yang masih berlangsung hari ini.</p>
                        @else
                            <select id="id-jadwal" name="id_jadwal" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900">
                                <option value="">Pilih jadwal praktik hari ini</option>
                                @foreach ($jadwalHariIni as $jadwal)
                                    <option value="{{ $jadwal->id_jadwal }}" @selected((string) old('id_jadwal') === (string) $jadwal->id_jadwal)>
                                        {{ $jadwal->layanan->nama_layanan }} — {{ $jadwal->dokter->nama_dokter }} — {{ str_replace(':', '.', substr($jadwal->jam_mulai, 0, 5)) }}–{{ str_replace(':', '.', substr($jadwal->jam_selesai, 0, 5)) }} WITA
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('id_jadwal')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700" @disabled($jadwalHariIni->isEmpty())>
                        Daftarkan walk-in
                    </button>
                </form>
            @else
                <p class="rounded-[10px] bg-primary-50 p-4 text-sm text-slate-600">Cari NIK terlebih dahulu untuk melanjutkan.</p>
            @endif
        </x-card>
    </div>
</x-dashboard-layout>
