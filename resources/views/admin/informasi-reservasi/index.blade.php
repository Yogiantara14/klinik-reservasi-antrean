<x-dashboard-layout title="Informasi Reservasi" role="admin">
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
        <form method="GET" action="{{ route('admin.informasi-reservasi.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="tanggal-mulai" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Dari tanggal kunjungan</label>
                <input id="tanggal-mulai" name="tanggal_mulai" type="date" value="{{ $filters['tanggal_mulai'] ?? '' }}" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <div>
                <label for="tanggal-selesai" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Sampai tanggal kunjungan</label>
                <input id="tanggal-selesai" name="tanggal_selesai" type="date" value="{{ $filters['tanggal_selesai'] ?? '' }}" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <div>
                <label for="id-layanan" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Layanan</label>
                <select id="id-layanan" name="id_layanan" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua layanan</option>
                    @foreach ($layananList as $layanan)
                        <option value="{{ $layanan->id_layanan }}" @selected(($filters['id_layanan'] ?? '') == $layanan->id_layanan)>{{ $layanan->nama_layanan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Status</label>
                <select id="status" name="status" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua status</option>
                    @foreach (['menunggu' => 'Menunggu', 'dilewati' => 'Dilewati', 'sedang_dilayani' => 'Sedang Dilayani', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sumber" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Sumber pendaftaran</label>
                <select id="sumber" name="sumber" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua sumber</option>
                    <option value="online" @selected(($filters['sumber'] ?? '') === 'online')>Online</option>
                    <option value="walk_in" @selected(($filters['sumber'] ?? '') === 'walk_in')>Walk-in</option>
                </select>
            </div>
            <div>
                <label for="cari" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Nama atau NIK pasien</label>
                <input id="cari" name="cari" type="search" value="{{ $filters['cari'] ?? '' }}" placeholder="Cari nama atau NIK" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <div>
                <label for="tanggal-kuota" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Tanggal pemantauan kuota</label>
                <input id="tanggal-kuota" name="tanggal_kuota" type="date" value="{{ $tanggalKuota }}" class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Terapkan</button>
                <a href="{{ route('admin.informasi-reservasi.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Atur ulang</a>
            </div>
        </form>
    </x-card>

    <x-card class="mb-6 overflow-hidden p-0">
        <div class="border-b border-line px-5 py-4">
            <h2 class="text-lg font-semibold text-navy-900">Daftar reservasi</h2>
        </div>
        @if ($reservasi->isEmpty())
            <div class="p-5">
                <x-empty-state message="Belum ada reservasi yang sesuai dengan filter." />
            </div>
        @else
            <x-data-table :items="$reservasi">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Tanggal kunjungan</th>
                        <th scope="col" class="px-4 py-3">Jam kunjungan</th>
                        <th scope="col" class="px-4 py-3">Nomor antrean</th>
                        <th scope="col" class="px-4 py-3">Nama pasien</th>
                        <th scope="col" class="px-4 py-3">Layanan</th>
                        <th scope="col" class="px-4 py-3">Dokter</th>
                        <th scope="col" class="px-4 py-3">Sumber</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Jumlah dilewati</th>
                        <th scope="col" class="px-4 py-3">Informasi</th>
                    </tr>
                </x-slot:head>
                @foreach ($reservasi as $item)
                    <tr class="hover:bg-primary-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->tanggal_kunjungan->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ \Illuminate\Support\Carbon::parse($item->jam_kunjungan)->format('H.i') }} WITA</td>
                        <td class="px-4 py-3 font-semibold">{{ $item->nomor_antrean }}</td>
                        <td class="px-4 py-3">{{ $item->pasien->nama_lengkap }}</td>
                        <td class="px-4 py-3">{{ $item->layanan->nama_layanan }}</td>
                        <td class="px-4 py-3">{{ $item->jadwalPraktik->dokter->nama_dokter }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $item->sumber_pendaftaran === 'online' ? 'bg-source-online-bg text-source-online-text' : 'bg-source-walk-in-bg text-source-walk-in-text' }}">
                                {{ $item->sumber_pendaftaran === 'online' ? 'Online' : 'Walk-in' }}
                            </span>
                        </td>
                        <td class="px-4 py-3"><x-status-label :status="$item->status" /></td>
                        <td class="px-4 py-3">{{ $item->jumlah_dilewati }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.informasi-reservasi.show', ['reservasi' => $item] + request()->query()) }}" class="font-semibold text-primary-600 hover:text-primary-700">Lihat detail</a>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </x-card>

    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-navy-900">Pemantauan Kuota</h2>
                <p class="mt-1 text-sm text-slate-600">Tanggal {{ \Illuminate\Support\Carbon::parse($tanggalKuota)->format('d M Y') }}</p>
            </div>
        </div>
        @if ($pemantauanKuota->isEmpty())
            <div class="mt-4">
                <x-empty-state message="Tidak ada jadwal praktik pada hari yang dipilih." />
            </div>
        @else
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                @foreach ($pemantauanKuota as $jadwal)
                    <section class="rounded-xl border border-line p-4">
                        <h3 class="font-semibold text-navy-900">{{ $jadwal->layanan->nama_layanan }} · {{ $jadwal->dokter->nama_dokter }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ ucfirst($jadwal->hari_praktik) }}, {{ \Illuminate\Support\Carbon::parse($jadwal->jam_mulai)->format('H.i') }}–{{ \Illuminate\Support\Carbon::parse($jadwal->jam_selesai)->format('H.i') }} WITA · {{ $jadwal->kuota_per_slot }} per slot</p>
                        <div class="mt-4 space-y-4">
                            @foreach ($jadwal->slot_jam as $slot)
                                <div>
                                    <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                                        <span class="font-medium">{{ $slot['label'] }} WITA</span>
                                        <span class="text-slate-600">Sisa {{ $slot['kuota_tersisa'] }}</span>
                                    </div>
                                    <x-quota-bar :used="$slot['terpakai']" :quota="$jadwal->kuota_per_slot" />
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </x-card>
</x-dashboard-layout>
