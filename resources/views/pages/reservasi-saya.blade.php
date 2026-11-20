<x-public-layout title="Reservasi Saya">
    <x-toast />

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Reservasi Saya</h1>
            <p class="mt-2 text-sm text-slate-600">Pantau nomor antrean dan status kunjungan Anda.</p>
        </div>
        <a href="{{ route('reservasi.buat') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Buat Reservasi</a>
    </div>

    @forelse ($reservasiAktif as $reservasi)
        @php
            $tanggalTampil = \Illuminate\Support\Carbon::parse($reservasi->tanggal_kunjungan)->locale('id')->translatedFormat('l, d M Y');
            $dialogId = 'konfirmasi-batal-'.$reservasi->id_reservasi;
        @endphp
        <x-card class="mb-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Nomor antrean</p>
                    <p class="mt-1 text-5xl font-extrabold leading-none text-primary-600">{{ $reservasi->nomor_antrean }}</p>
                </div>
                <x-status-label :status="$reservasi->status" />
            </div>

            <div class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm font-semibold text-navy-900">{{ $reservasi->layanan->nama_layanan }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $reservasi->jadwalPraktik->dokter->nama_dokter }}</p>
                </div>
                <div class="text-sm text-slate-600">
                    <p>{{ $tanggalTampil }}</p>
                    <p class="mt-1">Datang pukul {{ \Illuminate\Support\Carbon::parse($reservasi->jam_kunjungan)->format('H.i') }} WITA</p>
                </div>
            </div>

            <div class="mt-4 grid gap-3 rounded-xl bg-primary-50 p-4 text-sm sm:grid-cols-2">
                <p><span class="font-semibold text-navy-900">Sedang dilayani:</span>
                    @if ($reservasi->nomor_sedang_dilayani)
                        nomor {{ $reservasi->nomor_sedang_dilayani }}
                    @else
                        Belum ada
                    @endif
                </p>
                <p><span class="font-semibold text-navy-900">Di depan Anda:</span> {{ $reservasi->jumlah_di_depan }} antrean</p>
            </div>

            @if ($reservasi->status === 'menunggu')
                <div class="mt-4 flex justify-end">
                    <x-button type="button" variant="danger" data-dialog-open="{{ $dialogId }}">Batalkan</x-button>
                </div>
                <dialog id="{{ $dialogId }}" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0 text-navy-900 shadow-card backdrop:bg-navy-900/50" aria-labelledby="{{ $dialogId }}-judul">
                    <div class="p-6">
                        <h2 id="{{ $dialogId }}-judul" class="text-lg font-semibold">Batalkan reservasi?</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Reservasi nomor {{ $reservasi->nomor_antrean }} akan dibatalkan dan kuotanya tersedia kembali.</p>
                        <form method="POST" action="{{ route('reservasi.batalkan', $reservasi) }}" class="mt-6 flex justify-end gap-2">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="halaman" value="reservasi.saya">
                            <x-button type="button" variant="secondary" data-dialog-close>Batal</x-button>
                            <x-button type="submit" variant="danger">Ya, Batalkan</x-button>
                        </form>
                    </div>
                </dialog>
            @endif
        </x-card>
    @empty
        <x-card class="text-center">
            <h2 class="text-lg font-semibold text-navy-900">Belum ada reservasi aktif</h2>
            <p class="mt-2 text-sm text-slate-600">Reservasi aktif Anda akan ditampilkan di halaman ini.</p>
            <a href="{{ route('reservasi.buat') }}" class="mt-5 inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Buat Reservasi</a>
        </x-card>
    @endforelse
</x-public-layout>
