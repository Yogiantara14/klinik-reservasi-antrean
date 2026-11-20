<x-dashboard-layout title="Detail Reservasi" role="admin">
    <div class="mb-5">
        <a href="{{ route('admin.informasi-reservasi.index', request()->query()) }}" class="font-semibold text-primary-600 hover:text-primary-700">← Kembali ke Informasi Reservasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="text-lg font-semibold text-navy-900">Data pasien</h2>
            <dl class="mt-4 space-y-4 text-sm">
                <div><dt class="text-slate-600">Nama pasien</dt><dd class="mt-1 font-semibold">{{ $reservasi->pasien->nama_lengkap }}</dd></div>
                <div><dt class="text-slate-600">NIK</dt><dd class="mt-1 font-semibold">{{ $reservasi->pasien->nik }}</dd></div>
                <div><dt class="text-slate-600">WhatsApp</dt><dd class="mt-1 font-semibold">{{ $reservasi->pasien->no_whatsapp }}</dd></div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="text-lg font-semibold text-navy-900">Jadwal praktik</h2>
            <dl class="mt-4 space-y-4 text-sm">
                <div><dt class="text-slate-600">Dokter</dt><dd class="mt-1 font-semibold">{{ $reservasi->jadwalPraktik->dokter->nama_dokter }}</dd></div>
                <div><dt class="text-slate-600">Layanan</dt><dd class="mt-1 font-semibold">{{ $reservasi->layanan->nama_layanan }}</dd></div>
                <div><dt class="text-slate-600">Hari praktik</dt><dd class="mt-1 font-semibold">{{ ucfirst($reservasi->jadwalPraktik->hari_praktik) }}</dd></div>
                <div><dt class="text-slate-600">Jam praktik</dt><dd class="mt-1 font-semibold">{{ \Illuminate\Support\Carbon::parse($reservasi->jadwalPraktik->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($reservasi->jadwalPraktik->jam_selesai)->format('H.i') }} WITA</dd></div>
            </dl>
        </x-card>

        <x-card class="lg:col-span-2">
            <h2 class="text-lg font-semibold text-navy-900">Informasi kunjungan</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div><dt class="text-slate-600">Tanggal kunjungan</dt><dd class="mt-1 font-semibold">{{ $reservasi->tanggal_kunjungan->format('d M Y') }}</dd></div>
                <div><dt class="text-slate-600">Jam kunjungan</dt><dd class="mt-1 font-semibold">{{ \Illuminate\Support\Carbon::parse($reservasi->jam_kunjungan)->format('H.i') }} WITA</dd></div>
                <div><dt class="text-slate-600">Nomor antrean</dt><dd class="mt-1 font-semibold">{{ $reservasi->nomor_antrean }}</dd></div>
                <div><dt class="text-slate-600">Sumber pendaftaran</dt><dd class="mt-1 font-semibold">{{ $reservasi->sumber_pendaftaran === 'online' ? 'Online' : 'Walk-in' }}</dd></div>
                <div><dt class="text-slate-600">Status</dt><dd class="mt-1"><x-status-label :status="$reservasi->status" /></dd></div>
                <div><dt class="text-slate-600">Jumlah dilewati</dt><dd class="mt-1 font-semibold">{{ $reservasi->jumlah_dilewati }}</dd></div>
            </dl>
        </x-card>
    </div>
</x-dashboard-layout>
