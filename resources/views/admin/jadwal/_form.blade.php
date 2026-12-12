<form method="POST" action="{{ $action }}" class="max-w-2xl space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-danger-bg px-4 py-3 text-sm text-danger-text">
            <p class="font-semibold">Jadwal praktik belum dapat disimpan. Periksa kesalahan berikut:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div
        data-slot-preview
        data-durasi="{{ $durasiSlotMenit }}"
        class="rounded-xl bg-info-bg px-4 py-3 text-sm text-info-text"
    >
        <p data-slot-preview-text>
            @if ($jumlahSlot)
                Jadwal ini memiliki {{ $jumlahSlot }} slot.
            @else
                Jumlah slot akan dihitung dari jam praktik.
            @endif
        </p>
        <p class="mt-1">Durasi setiap slot {{ $durasiSlotMenit }} menit.</p>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="id_dokter" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Dokter</label>
            <select id="id_dokter" name="id_dokter" required class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <option value="">Pilih dokter</option>
                @foreach ($dokterList as $dokterItem)
                    <option value="{{ $dokterItem->id_dokter }}" @selected(old('id_dokter', $jadwal?->id_dokter) == $dokterItem->id_dokter)>{{ $dokterItem->nama_dokter }}</option>
                @endforeach
            </select>
            @error('id_dokter')<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="id_layanan" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Layanan</label>
            <select id="id_layanan" name="id_layanan" required class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <option value="">Pilih layanan</option>
                @foreach ($layananList as $layanan)
                    <option value="{{ $layanan->id_layanan }}" @selected(old('id_layanan', $jadwal?->id_layanan) == $layanan->id_layanan)>{{ $layanan->nama_layanan }}</option>
                @endforeach
            </select>
            @error('id_layanan')<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="hari_praktik" class="mb-1.5 block text-[13px] font-semibold text-navy-900">Hari praktik</label>
            <select id="hari_praktik" name="hari_praktik" required class="min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <option value="">Pilih hari</option>
                @foreach (['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('hari_praktik', $jadwal?->hari_praktik) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('hari_praktik')<p class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
        </div>
        <x-input name="jam_mulai" label="Jam mulai" type="time" :value="$jadwal ? substr($jadwal->jam_mulai, 0, 5) : null" data-slot-mulai required />
        <x-input name="jam_selesai" label="Jam selesai" type="time" :value="$jadwal ? substr($jadwal->jam_selesai, 0, 5) : null" data-slot-selesai required />
        <x-input name="kuota_per_slot" label="Kuota per slot" type="number" min="0" step="1" :value="$jadwal?->kuota_per_slot ?? 1" required />
    </div>
    <p class="text-sm text-slate-600">Kuota berlaku untuk setiap slot reservasi online. Walk-in tidak dibatasi kuota.</p>
    <div class="flex gap-2">
        <x-button type="submit">Simpan</x-button>
        <a href="{{ route('admin.jadwal-praktik.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Batal</a>
    </div>
</form>
