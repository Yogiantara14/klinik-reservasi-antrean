<x-public-layout title="Beranda">
    <section class="rounded-2xl border border-line bg-surface px-6 py-10 shadow-card sm:px-10 sm:py-12">
        <p class="mb-3 text-sm font-semibold text-primary-600">Layanan kesehatan keluarga di Ubud</p>
        <h1 class="max-w-3xl text-3xl font-bold leading-tight text-navy-900 sm:text-4xl">Selamat datang di Klinik Dr. Wayan Budiana</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Temukan layanan dan jadwal praktik dokter, lalu rencanakan kunjungan Anda dengan mudah.</p>
        <div class="mt-7 flex flex-wrap gap-3">
            <a href="{{ route('reservasi.buat') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Reservasi Sekarang</a>
            <a href="{{ route('jadwal') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Lihat Jadwal</a>
        </div>
    </section>

    <section class="mt-10" aria-labelledby="layanan-title">
        <div class="mb-4">
            <h2 id="layanan-title" class="text-2xl font-bold text-navy-900">Layanan Kami</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih layanan yang sesuai dengan kebutuhan kesehatan Anda.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['nama' => 'Umum', 'deskripsi' => 'Konsultasi kesehatan dan pemeriksaan umum.'],
                ['nama' => 'Spesialis Gigi', 'deskripsi' => 'Pemeriksaan dan perawatan kesehatan gigi.'],
                ['nama' => 'Spesialis Mata', 'deskripsi' => 'Konsultasi dan pemeriksaan kesehatan mata.'],
                ['nama' => 'Spesialis Kulit', 'deskripsi' => 'Konsultasi kesehatan kulit.'],
            ] as $layanan)
                <x-card>
                    <h3 class="text-lg font-semibold text-navy-900">{{ $layanan['nama'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $layanan['deskripsi'] }}</p>
                </x-card>
            @endforeach
        </div>
    </section>

    <section class="mt-10" aria-labelledby="ringkasan-jadwal-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="ringkasan-jadwal-title" class="text-2xl font-bold text-navy-900">Ringkasan Jadwal Praktik</h2>
                <p class="mt-1 text-sm text-slate-600">Hari dan jam praktik dapat dilihat lebih lengkap pada halaman jadwal.</p>
            </div>
            <a href="{{ route('jadwal') }}" class="text-sm font-semibold text-primary-600 hover:underline">Lihat Jadwal &amp; Dokter</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            @forelse ($ringkasanJadwal as $ringkasan)
                <x-card>
                    <h3 class="font-semibold text-navy-900">{{ $ringkasan['layanan'] }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ $ringkasan['hari'] }}</p>
                    <p class="mt-1 text-sm font-semibold text-primary-600">{{ $ringkasan['jam'] }}</p>
                </x-card>
            @empty
                <x-card class="sm:col-span-2">
                    <p class="text-sm text-slate-600">Jadwal praktik belum tersedia.</p>
                </x-card>
            @endforelse
        </div>
    </section>
</x-public-layout>
