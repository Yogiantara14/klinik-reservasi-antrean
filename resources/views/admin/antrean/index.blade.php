<x-dashboard-layout title="Kelola Antrean" role="admin">
    <x-toast />

    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.antrean.index') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
            <div>
                <label for="id-layanan" class="mb-2 block text-[13px] font-semibold text-slate-600">Layanan</label>
                <select id="id-layanan" name="id_layanan" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500" @disabled($layanan->isEmpty())>
                    @forelse ($layanan as $item)
                        <option value="{{ $item->id_layanan }}" @selected($layananTerpilih?->id_layanan === $item->id_layanan)>{{ $item->nama_layanan }}</option>
                    @empty
                        <option value="">Belum ada layanan</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label for="tanggal-antrean" class="mb-2 block text-[13px] font-semibold text-slate-600">Tanggal kunjungan</label>
                <input id="tanggal-antrean" name="tanggal" type="date" value="{{ $tanggal }}" class="min-h-10 w-full rounded-[10px] border border-line bg-white px-3 text-sm text-navy-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700" @disabled($layanan->isEmpty())>Terapkan</button>
        </form>
    </x-card>

    @if (! $layananTerpilih)
        <x-empty-state message="Belum ada layanan untuk dikelola." />
    @else
        @php
            $tanggalHariIni = $tanggal === $hariIni;
            $dapatAksi = $tanggalHariIni && $antreanBerikutnya !== null;
            $pasienDikonfirmasi = $antreanBerikutnya?->id_reservasi;
        @endphp

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <x-card>
                <h2 class="text-lg font-semibold text-navy-900">Sedang Dilayani</h2>
                @if ($sedangDilayani)
                    <p class="mt-4 text-5xl font-extrabold text-primary-600">{{ $sedangDilayani->nomor_antrean }}</p>
                    <p class="mt-2 text-lg font-semibold text-navy-900">{{ $sedangDilayani->pasien->nama_lengkap }}</p>
                    <p class="mt-1 text-sm text-slate-600">Jam kunjungan {{ \Illuminate\Support\Carbon::parse($sedangDilayani->jam_kunjungan)->format('H.i') }} WITA</p>
                    @if ($tanggalHariIni)
                        <form method="POST" action="{{ route('admin.antrean.selesai-dilayani') }}" class="mt-5">
                            @csrf
                            <input type="hidden" name="id_layanan" value="{{ $layananTerpilih->id_layanan }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                            <input type="hidden" name="id_reservasi" value="{{ $sedangDilayani->id_reservasi }}">
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-white px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Selesai Dilayani</button>
                        </form>
                    @endif
                @else
                    <p class="mt-5 text-sm text-slate-600">Tidak ada pasien yang sedang dilayani.</p>
                @endif
            </x-card>

            <x-card>
                <h2 class="text-lg font-semibold text-navy-900">Dipanggil Berikutnya</h2>
                @if ($antreanBerikutnya)
                    <p class="mt-4 text-5xl font-extrabold text-primary-600">{{ $antreanBerikutnya->nomor_antrean }}</p>
                    <p class="mt-2 text-lg font-semibold text-navy-900">{{ $antreanBerikutnya->pasien->nama_lengkap }}</p>
                    <p class="mt-1 text-sm text-slate-600">Jam kunjungan {{ \Illuminate\Support\Carbon::parse($antreanBerikutnya->jam_kunjungan)->format('H.i') }} WITA</p>
                @else
                    <p class="mt-5 text-sm text-slate-600">Tidak ada antrean berikutnya.</p>
                @endif

                @if ($tanggalHariIni)
                    <div class="mt-5 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.antrean.panggil-berikutnya') }}">
                            @csrf
                            <input type="hidden" name="id_layanan" value="{{ $layananTerpilih->id_layanan }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                            @if ($pasienDikonfirmasi)
                                <input type="hidden" name="id_reservasi" value="{{ $pasienDikonfirmasi }}">
                            @endif
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $dapatAksi)>Panggil Berikutnya</button>
                        </form>
                        <form method="POST" action="{{ route('admin.antrean.hadir') }}">
                            @csrf
                            <input type="hidden" name="id_layanan" value="{{ $layananTerpilih->id_layanan }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                            @if ($pasienDikonfirmasi)
                                <input type="hidden" name="id_reservasi" value="{{ $pasienDikonfirmasi }}">
                            @endif
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-white px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $dapatAksi || $sedangDilayani)>Hadir</button>
                        </form>
                        <button type="button" data-dialog-open="konfirmasi-tunda" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-line bg-white px-4 text-sm font-semibold text-navy-900 hover:bg-primary-50 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $dapatAksi || $sedangDilayani)>Tunda</button>
                    </div>

                    @if ($antreanBerikutnya)
                        <dialog id="konfirmasi-tunda" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0 text-navy-900 shadow-card backdrop:bg-navy-900/50">
                            <div class="p-6">
                                <h2 class="text-lg font-semibold">Konfirmasi penundaan</h2>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Tunda giliran pasien nomor {{ $antreanBerikutnya->nomor_antrean }}? Pasien akan tetap berada dalam antrean dan dapat ditunda kembali bila belum hadir.</p>
                                <form method="POST" action="{{ route('admin.antrean.tunda') }}" class="mt-6 flex justify-end gap-2">
                                    @csrf
                                    <input type="hidden" name="id_layanan" value="{{ $layananTerpilih->id_layanan }}">
                                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                    <input type="hidden" name="id_reservasi" value="{{ $pasienDikonfirmasi }}">
                                    <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-white px-4 text-sm font-semibold text-primary-600">Batal</button>
                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Konfirmasi</button>
                                </form>
                            </div>
                        </dialog>
                    @endif
                @endif
            </x-card>
        </div>

        @if (! $tanggalHariIni)
            <p class="mb-4 rounded-[10px] bg-info-bg px-4 py-3 text-sm text-info-text">Tanggal yang dipilih bukan hari ini. Antrean hanya dapat dilihat dan tidak dapat diubah.</p>
        @endif

        <x-card class="mb-6 overflow-hidden p-0">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-lg font-semibold text-navy-900">Antrean Aktif</h2>
            </div>
            @if ($reservasi->isEmpty())
                <div class="p-5">
                    <x-empty-state message="Belum ada antrean aktif untuk layanan dan tanggal ini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Jam kunjungan</th>
                                <th scope="col" class="px-5 py-3">Nomor antrean</th>
                                <th scope="col" class="px-5 py-3">Nama pasien</th>
                                <th scope="col" class="px-5 py-3">Sumber</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3">Jumlah dilewati</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($reservasi as $item)
                                <tr class="bg-white hover:bg-primary-50">
                                    <td class="whitespace-nowrap px-5 py-4">{{ \Illuminate\Support\Carbon::parse($item->jam_kunjungan)->format('H.i') }} WITA</td>
                                    <td class="px-5 py-4 font-semibold">{{ $item->nomor_antrean }}</td>
                                    <td class="px-5 py-4">{{ $item->pasien->nama_lengkap }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $item->sumber_pendaftaran === 'online' ? 'bg-info-bg text-info-text' : 'bg-status-cancelled-bg text-status-cancelled-text' }}">
                                            {{ $item->sumber_pendaftaran === 'online' ? 'Online' : 'Walk-in' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4"><x-status-label :status="$item->status" /></td>
                                    <td class="px-5 py-4">{{ $item->jumlah_dilewati }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card class="overflow-hidden p-0">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-lg font-semibold text-navy-900">{{ $tanggalHariIni ? 'Riwayat hari ini' : 'Riwayat tanggal ini' }}</h2>
            </div>
            @if ($riwayat->isEmpty())
                <div class="p-5">
                    <x-empty-state message="Belum ada pasien selesai atau dibatalkan untuk layanan dan tanggal ini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Jam kunjungan</th>
                                <th scope="col" class="px-5 py-3">Nomor antrean</th>
                                <th scope="col" class="px-5 py-3">Nama pasien</th>
                                <th scope="col" class="px-5 py-3">Sumber</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3">Jumlah dilewati</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($riwayat as $item)
                                <tr class="bg-white hover:bg-primary-50">
                                    <td class="whitespace-nowrap px-5 py-4">{{ \Illuminate\Support\Carbon::parse($item->jam_kunjungan)->format('H.i') }} WITA</td>
                                    <td class="px-5 py-4 font-semibold">{{ $item->nomor_antrean }}</td>
                                    <td class="px-5 py-4">{{ $item->pasien->nama_lengkap }}</td>
                                    <td class="px-5 py-4">{{ $item->sumber_pendaftaran === 'online' ? 'Online' : 'Walk-in' }}</td>
                                    <td class="px-5 py-4"><x-status-label :status="$item->status" /></td>
                                    <td class="px-5 py-4">{{ $item->jumlah_dilewati }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endif
</x-dashboard-layout>
