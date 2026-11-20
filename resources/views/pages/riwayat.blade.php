<x-public-layout title="Riwayat Reservasi">
    <x-toast />

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Riwayat Reservasi</h1>
            <p class="mt-2 text-sm text-slate-600">Daftar seluruh reservasi yang pernah Anda buat.</p>
        </div>
        <a href="{{ route('reservasi.buat') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Buat Reservasi</a>
    </div>

    <x-card class="overflow-hidden p-0">
        @if ($reservasi->isEmpty())
            <div class="p-6 text-center">
                <h2 class="font-semibold text-navy-900">Belum ada riwayat reservasi</h2>
                <p class="mt-2 text-sm text-slate-600">Reservasi yang Anda buat akan tercatat di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Layanan</th>
                            <th scope="col" class="px-4 py-3">Dokter</th>
                            <th scope="col" class="px-4 py-3">Jam kunjungan</th>
                            <th scope="col" class="px-4 py-3">Nomor antrean</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($reservasi as $item)
                            @php $dialogId = 'konfirmasi-batal-'.$item->id_reservasi; @endphp
                            <tr class="hover:bg-primary-50">
                                <td class="whitespace-nowrap px-4 py-3">{{ \Illuminate\Support\Carbon::parse($item->tanggal_kunjungan)->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3">{{ $item->layanan->nama_layanan }}</td>
                                <td class="px-4 py-3">{{ $item->jadwalPraktik->dokter->nama_dokter }}</td>
                                <td class="whitespace-nowrap px-4 py-3">Datang pukul {{ \Illuminate\Support\Carbon::parse($item->jam_kunjungan)->format('H.i') }} WITA</td>
                                <td class="px-4 py-3 font-semibold">{{ $item->nomor_antrean }}</td>
                                <td class="px-4 py-3"><x-status-label :status="$item->status" /></td>
                                <td class="px-4 py-3">
                                    @if ($item->status === 'menunggu')
                                        <button type="button" data-dialog-open="{{ $dialogId }}" class="min-h-10 rounded-[10px] px-3 text-sm font-semibold text-danger-text hover:bg-danger-bg">Batalkan</button>
                                        <dialog id="{{ $dialogId }}" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0 text-navy-900 shadow-card backdrop:bg-navy-900/50" aria-labelledby="{{ $dialogId }}-judul">
                                            <div class="p-6">
                                                <h2 id="{{ $dialogId }}-judul" class="text-lg font-semibold">Batalkan reservasi?</h2>
                                                <p class="mt-2 text-sm leading-6 text-slate-600">Reservasi nomor {{ $item->nomor_antrean }} akan dibatalkan dan kuotanya tersedia kembali.</p>
                                                <form method="POST" action="{{ route('reservasi.batalkan', $item) }}" class="mt-6 flex justify-end gap-2">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="halaman" value="riwayat">
                                                    <x-button type="button" variant="secondary" data-dialog-close>Batal</x-button>
                                                    <x-button type="submit" variant="danger">Ya, Batalkan</x-button>
                                                </form>
                                            </div>
                                        </dialog>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $reservasi->links() }}</div>
        @endif
    </x-card>
</x-public-layout>
