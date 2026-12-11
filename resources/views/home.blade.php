<x-public-layout title="Beranda">
    @php
        $reservasiUrl = auth()->guest() || auth()->user()->role === 'pasien'
            ? route('reservasi.buat')
            : route('dashboard');
    @endphp

    <section id="beranda" class="-mt-8 -mb-8 relative left-1/2 flex w-screen -ml-[50vw] flex-col overflow-hidden bg-surface sm:-mt-10 sm:-mb-10 md:block" aria-labelledby="hero-title">
        @if (is_file(public_path('images/hero_background_21_9.png')))
            <img
                src="{{ asset('images/hero_background_21_9.png') }}"
                alt="Dokter sedang berkonsultasi dengan pasien di Klinik Dr. Wayan Budiana"
                width="1280"
                height="548"
                class="relative order-2 mb-8 aspect-video w-[calc(100%-2rem)] self-center rounded-2xl object-cover object-[55%_center] md:absolute md:inset-y-0 md:right-0 md:left-auto md:order-none md:mb-0 md:aspect-auto md:h-full md:w-[60%] md:self-auto md:rounded-none md:object-[72%_center]"
            >
        @else
            <div class="hidden md:absolute md:inset-x-0 md:inset-y-0 md:left-auto md:block md:h-full md:w-[60%] md:bg-surface" aria-hidden="true"></div>
        @endif
        <div class="absolute inset-0 hidden bg-gradient-to-r from-surface from-0% via-surface via-35% to-transparent to-60% md:block" aria-hidden="true"></div>

        <div class="relative order-1 mx-auto flex min-h-0 w-full max-w-[1100px] flex-col items-stretch px-4 pt-8 sm:px-6 md:min-h-[560px] md:flex-row md:items-center md:py-12">
            <div class="w-full pb-6 md:mt-0 md:w-[38%] md:max-w-[480px] md:pb-0">
                <span class="inline-flex rounded-full bg-primary-100 px-4 py-1 text-xs font-semibold text-primary-600">
                    Reservasi online, tanpa antre lama
                </span>
                <h1 id="hero-title" class="mt-5 text-4xl font-extrabold leading-tight text-navy-900 sm:text-5xl">
                    Reservasi Klinik
                    <span class="block text-primary-600">Jadi Lebih Mudah</span>
                </h1>
                <p class="mt-4 max-w-xl text-base leading-7 text-slate-600">
                    Pilih dokter, tanggal, dan jam kunjungan Anda. Nomor antrean langsung terbit.
                </p>
                <div class="mt-7 flex flex-col gap-3 md:flex-row md:flex-wrap">
                    <a href="{{ $reservasiUrl }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-[10px] bg-primary-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 md:w-auto">
                        Reservasi Sekarang
                        <x-icon name="arrow-right" class="size-5 shrink-0" />
                    </a>
                    <a href="{{ route('jadwal') }}" class="inline-flex min-h-12 w-full items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-5 text-sm font-semibold text-primary-600 transition-colors hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 md:w-auto">
                        Lihat Jadwal
                    </a>
                </div>
                <ul class="mt-8 grid grid-cols-1 gap-4 text-sm leading-6 text-slate-600">
                    <li class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="clock" />
                        </span>
                        <span>Pilih jam kunjungan per 30 menit</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="ticket" />
                        </span>
                        <span>Nomor antrean langsung terbit</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="stethoscope" />
                        </span>
                        <span>Pilihan layanan umum dan spesialis</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section id="layanan" class="py-14 sm:py-16" aria-labelledby="layanan-title">
        <div class="mb-7 max-w-2xl">
            <h2 id="layanan-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Layanan Kami</h2>
            <p class="mt-2 text-base leading-7 text-slate-600">Layanan klinik yang dapat dipilih sesuai jadwal praktik tersedia.</p>
        </div>
        <div class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($daftarLayanan as $layanan)
                @php
                    $ikonLayanan = match ($layanan->nama_layanan) {
                        'Umum' => 'stethoscope',
                        'Spesialis Gigi' => 'smile',
                        'Spesialis Mata' => 'eye',
                        'Spesialis Kulit' => 'sparkles',
                        default => 'plus',
                    };
                @endphp
                <article class="flex h-full flex-col justify-between gap-5 rounded-2xl border border-line bg-surface p-5 shadow-card">
                    <div>
                        <span class="flex size-12 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon :name="$ikonLayanan" class="size-6 shrink-0" />
                        </span>
                        <h3 class="mt-4 text-lg font-semibold text-navy-900">{{ $layanan->nama_layanan }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Informasi layanan dan jadwal praktik untuk perencanaan kunjungan.</p>
                    </div>
                    <a href="{{ route('jadwal') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-primary-600 hover:text-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        Lihat jadwal
                        <x-icon name="arrow-right" class="size-4 shrink-0" />
                    </a>
                </article>
            @empty
                <div class="rounded-2xl border border-line bg-surface p-5 text-sm text-slate-600 sm:col-span-2 lg:col-span-4">
                    Informasi layanan belum tersedia.
                </div>
            @endforelse
        </div>
    </section>

    <section class="-mx-4 border-y border-line bg-surface px-4 py-14 sm:-mx-6 sm:px-6 sm:py-16" aria-labelledby="cara-reservasi-title">
        <div class="mx-auto max-w-[1100px]">
            <div class="mb-8 max-w-2xl">
                <h2 id="cara-reservasi-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Cara Reservasi</h2>
                <p class="mt-2 text-base leading-7 text-slate-600">Pilih layanan, jadwal, dan jam kunjungan untuk memperoleh nomor antrean.</p>
            </div>
            <ol class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['judul' => 'Daftar atau masuk akun', 'deskripsi' => 'Gunakan akun pasien untuk membuat dan melihat reservasi.'],
                    ['judul' => 'Pilih layanan dan dokter', 'deskripsi' => 'Lihat pilihan layanan dan jadwal praktik yang tersedia.'],
                    ['judul' => 'Pilih tanggal dan jam', 'deskripsi' => 'Pilih slot jam kunjungan yang tersedia, dengan interval 30 menit.'],
                    ['judul' => 'Datang sesuai jam', 'deskripsi' => 'Tunjukkan nomor antrean saat tiba di klinik.'],
                ] as $langkah)
                    <li class="flex flex-col gap-4">
                        <span class="flex size-12 items-center justify-center rounded-full bg-primary-600 text-lg font-semibold text-white">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="text-base font-semibold leading-6 text-navy-900">{{ $langkah['judul'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $langkah['deskripsi'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="grid grid-cols-1 items-center gap-8 py-14 sm:py-16 lg:grid-cols-2" aria-labelledby="tentang-title">
        <div class="overflow-hidden rounded-2xl border border-line bg-primary-100 shadow-card">
            @if (is_file(public_path('images/tentang-klinik-interior.jpg')))
                <img
                    src="{{ asset('images/tentang-klinik-interior.jpg') }}"
                    alt="Interior Klinik Dr. Wayan Budiana di Ubud"
                    width="822"
                    height="603"
                    loading="lazy"
                    class="aspect-[4/3] w-full object-cover object-[center_50%]"
                >
            @else
                <div class="flex aspect-[4/3] items-center justify-center text-primary-600" aria-hidden="true">
                    <x-icon name="stethoscope" class="size-12 shrink-0" />
                </div>
            @endif
        </div>
        <div>
            <p class="text-sm font-semibold text-primary-600">Klinik Dr. Wayan Budiana</p>
            <h2 id="tentang-title" class="mt-2 text-2xl font-bold text-navy-900 sm:text-3xl">Tentang Klinik</h2>
            <p class="mt-4 text-base leading-7 text-slate-600">
                Klinik Dr. Wayan Budiana menyediakan informasi layanan dan jadwal praktik untuk membantu pasien merencanakan kunjungan.
            </p>
            <ul class="mt-5 space-y-3 text-sm leading-6 text-slate-600">
                <li class="flex items-start gap-3">
                    <x-icon name="check-circle-2" class="mt-0.5 size-5 shrink-0 text-primary-600" />
                    <span>Pilihan layanan umum dan spesialis tersedia dalam satu tempat.</span>
                </li>
                <li class="flex items-start gap-3">
                    <x-icon name="check-circle-2" class="mt-0.5 size-5 shrink-0 text-primary-600" />
                    <span>Jadwal praktik dapat dilihat sebelum merencanakan kunjungan.</span>
                </li>
            </ul>
        </div>
    </section>

    <section class="-mx-4 border-y border-line bg-surface px-4 py-14 sm:-mx-6 sm:px-6 sm:py-16" aria-labelledby="dokter-title">
        <div class="mx-auto max-w-[1100px]">
            <div class="mb-7 max-w-2xl">
                <h2 id="dokter-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Dokter Kami</h2>
                <p class="mt-2 text-base leading-7 text-slate-600">Kenali dokter dan spesialisasi yang tercatat di klinik.</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($daftarDokter as $dokter)
                    @php
                        $avatar = $loop->index % 2 === 0 ? 'avatar-dokter-pria.png' : 'avatar-dokter-wanita.png';
                        $inisial = collect(explode(' ', trim($dokter->nama_dokter)))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $bagian): string => mb_strtoupper(mb_substr($bagian, 0, 1)))
                            ->implode('');
                    @endphp
                    <article class="overflow-hidden rounded-2xl border border-line bg-surface shadow-card">
                        <div class="flex h-40 items-center justify-center bg-primary-100">
                            @if (is_file(public_path('images/'.$avatar)))
                                <img
                                    src="{{ asset('images/'.$avatar) }}"
                                    alt="Foto {{ $dokter->nama_dokter }}"
                                    width="996"
                                    height="798"
                                    loading="lazy"
                                    class="h-full w-full object-cover object-[center_32%]"
                                >
                            @else
                                <span role="img" aria-label="Inisial {{ $dokter->nama_dokter }}" class="flex size-24 items-center justify-center rounded-full bg-primary-600 text-2xl font-bold text-white">
                                    {{ $inisial }}
                                </span>
                            @endif
                        </div>
                        <div class="p-5">
                            <h3 class="text-base font-semibold text-navy-900">{{ $dokter->nama_dokter }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $dokter->spesialisasi }}</p>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-line bg-surface p-5 text-sm text-slate-600 sm:col-span-2 lg:col-span-4">
                        Informasi dokter belum tersedia.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section id="jadwal-ringkas" class="py-14 sm:py-16" aria-labelledby="jadwal-title">
        <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <h2 id="jadwal-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Jadwal Praktik Ringkas</h2>
                <p class="mt-2 text-base leading-7 text-slate-600">Ringkasan hari dan jam praktik berdasarkan jadwal klinik.</p>
            </div>
            <a href="{{ route('jadwal') }}" class="inline-flex min-h-11 w-fit items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 transition-colors hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                Lihat Jadwal Lengkap
            </a>
        </div>
        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-card">
            <table class="w-full table-fixed border-collapse text-left text-sm">
                <thead class="bg-primary-100 text-navy-900">
                    <tr>
                        <th scope="col" class="w-[30%] px-3 py-3 font-semibold sm:px-5">Layanan</th>
                        <th scope="col" class="w-[30%] px-3 py-3 font-semibold sm:px-5">Hari</th>
                        <th scope="col" class="w-[40%] px-3 py-3 font-semibold sm:px-5">Jam Praktik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($ringkasanJadwal as $ringkasan)
                        <tr class="align-top">
                            <td class="break-words px-3 py-4 font-semibold text-navy-900 sm:px-5">{{ $ringkasan['layanan'] }}</td>
                            <td class="break-words px-3 py-4 leading-6 text-slate-600 sm:px-5">{{ $ringkasan['hari'] }}</td>
                            <td class="break-words px-3 py-4 leading-6 text-navy-900 sm:px-5">{{ $ringkasan['jam'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-5 text-slate-600 sm:px-5">Jadwal praktik belum tersedia.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="-mx-4 border-y border-line bg-surface px-4 py-14 sm:-mx-6 sm:px-6 sm:py-16" aria-labelledby="faq-title">
        <div class="mx-auto grid max-w-[1100px] grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 id="faq-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Pertanyaan Umum</h2>
                <p class="mt-2 text-base leading-7 text-slate-600">Informasi pendaftaran dan kunjungan ke klinik.</p>
            </div>
            <div class="space-y-3 lg:col-span-8">
                <details open class="group rounded-2xl border border-line bg-surface">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 p-4 font-semibold text-navy-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <span>Bagaimana cara melakukan reservasi?</span>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-primary-600 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="border-t border-line px-4 py-4 text-sm leading-6 text-slate-600">
                        Pilih layanan, dokter, tanggal, dan jam kunjungan per slot 30 menit. Setelah reservasi berhasil, nomor antrean langsung terbit.
                    </p>
                </details>
                <details class="group rounded-2xl border border-line bg-surface">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 p-4 font-semibold text-navy-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <span>Apakah bisa mendaftar langsung di klinik?</span>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-primary-600 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="border-t border-line px-4 py-4 text-sm leading-6 text-slate-600">
                        Bisa. Pendaftaran langsung di klinik tetap dilayani; tidak menggunakan kuota reservasi online, dan nomor antrean berlanjut dari urutan yang sama.
                    </p>
                </details>
                <details class="group rounded-2xl border border-line bg-surface">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 p-4 font-semibold text-navy-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <span>Apakah reservasi bisa dibatalkan?</span>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-primary-600 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="border-t border-line px-4 py-4 text-sm leading-6 text-slate-600">
                        Ya. Reservasi dapat dibatalkan dari menu Reservasi Saya selama statusnya masih Menunggu. Setelah dipanggil, reservasi tidak dapat dibatalkan.
                    </p>
                </details>
                <details class="group rounded-2xl border border-line bg-surface">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 p-4 font-semibold text-navy-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <span>Apa yang perlu dibawa saat datang?</span>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-primary-600 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="border-t border-line px-4 py-4 text-sm leading-6 text-slate-600">
                        Bawa kartu identitas yang berlaku dan tunjukkan nomor antrean kepada petugas pendaftaran saat tiba di klinik.
                    </p>
                </details>
            </div>
        </div>
    </section>

    <section class="py-14 sm:py-16" aria-labelledby="lokasi-title">
        <div class="mb-7 max-w-2xl">
            <h2 id="lokasi-title" class="text-2xl font-bold text-navy-900 sm:text-3xl">Lokasi &amp; Kontak</h2>
            <p class="mt-2 text-base leading-7 text-slate-600">Informasi lokasi dan kontak Klinik Dr. Wayan Budiana.</p>
        </div>
        <div @class([
            'grid grid-cols-1 items-stretch gap-5',
            'lg:grid-cols-2' => $mapsEmbedUrl,
        ])>
            <div class="flex flex-col gap-6 rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                @if (filled($klinik['alamat'] ?? null))
                    <div class="flex items-start gap-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="map-pin" />
                        </span>
                        <div>
                            <h3 class="font-semibold text-navy-900">Alamat Klinik</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ $klinik['alamat'] }}</p>
                        </div>
                    </div>
                @endif
                @if (filled($klinik['telepon'] ?? null))
                    <div class="flex items-start gap-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="phone" />
                        </span>
                        <div>
                            <h3 class="font-semibold text-navy-900">Telepon / WhatsApp</h3>
                            <a href="tel:{{ $klinik['telepon'] }}" class="mt-1 inline-block text-sm leading-6 text-slate-600 hover:text-primary-600">{{ $klinik['telepon'] }}</a>
                        </div>
                    </div>
                @endif
                @if (filled($klinik['jam_buka'] ?? null))
                    <div class="flex items-start gap-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                            <x-icon name="clock" />
                        </span>
                        <div>
                            <h3 class="font-semibold text-navy-900">Jam Operasional</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ $klinik['jam_buka'] }}</p>
                        </div>
                    </div>
                @endif
                @if (filled($klinik['maps_url'] ?? null))
                    <a href="{{ $klinik['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 w-fit items-center justify-center gap-2 rounded-[10px] border border-primary-600 px-4 text-sm font-semibold text-primary-600 transition-colors hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <x-icon name="map-pin" />
                        Petunjuk Arah
                    </a>
                @endif
            </div>
            @if ($mapsEmbedUrl)
                <iframe
                    src="{{ $mapsEmbedUrl }}"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                    title="Lokasi Klinik Dr. Wayan Budiana, M.Kes"
                    class="w-full h-full min-h-[320px] rounded-lg border border-outline"
                ></iframe>
            @endif
        </div>
    </section>

    <section class="relative left-1/2 -mb-8 -ml-[50vw] w-screen bg-primary-800 py-16 text-white sm:-mb-10" aria-labelledby="reservasi-cta-title">
        <div class="mx-auto flex max-w-[1160px] flex-col gap-6 px-4 sm:px-6 md:flex-row md:items-center md:justify-between">
            <h2 id="reservasi-cta-title" class="max-w-[640px] text-[32px] font-bold leading-tight text-white">
                Siap berkunjung? Reservasi jam Anda sekarang.
            </h2>
            <a href="{{ $reservasiUrl }}" class="inline-flex min-h-12 w-full shrink-0 items-center justify-center rounded-[10px] bg-surface px-6 text-sm font-semibold text-primary-600 transition-colors hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-surface focus-visible:ring-offset-2 focus-visible:ring-offset-primary-800 md:w-auto">
                Reservasi Sekarang
            </a>
        </div>
    </section>
</x-public-layout>
