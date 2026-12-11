@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <header class="sticky top-0 z-20 border-b border-line bg-surface">
        <nav class="mx-auto flex h-16 max-w-[1100px] flex-nowrap items-center justify-between gap-3 px-4 sm:px-6 md:h-auto md:min-h-16 md:flex-wrap" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center font-bold text-primary-800 md:shrink">
                <span>Klinik Dr. Wayan Budiana</span>
            </a>
            <button type="button" data-public-menu-toggle aria-expanded="false" aria-controls="menu-publik" aria-label="Buka menu" class="flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-line text-primary-600 md:hidden">
                <svg data-menu-icon aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg data-close-icon aria-hidden="true" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
            <div class="hidden w-full flex-col gap-2 pb-4 text-sm font-semibold md:flex md:w-auto md:flex-row md:items-center md:gap-3 md:pb-0">
                <a href="{{ route('home') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Beranda</a>
                <a href="{{ route('jadwal') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Jadwal &amp; Dokter</a>
                @guest
                    <a href="{{ route('login') }}" class="rounded-[10px] border border-primary-600 px-4 py-2.5 text-center text-primary-600 hover:bg-primary-50">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-[10px] bg-primary-600 px-4 py-2.5 text-center text-white hover:bg-primary-700">Daftar</a>
                @elseif (auth()->user()->role === 'pasien')
                    <a href="{{ route('reservasi.saya') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Reservasi Saya</a>
                    <a href="{{ route('reservasi.riwayat') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Riwayat</a>
                    <a href="{{ route('reservasi.buat') }}" class="rounded-[10px] bg-primary-600 px-4 py-2.5 text-center text-white hover:bg-primary-700">Buat Reservasi</a>
                    <div data-patient-user-menu class="relative">
                        <button
                            type="button"
                            data-user-menu-toggle
                            aria-expanded="false"
                            aria-controls="menu-pengguna"
                            class="flex h-10 items-center gap-2 rounded-[10px] border border-line bg-surface px-3 text-navy-900 hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"
                        >
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary-100 text-xs font-semibold text-primary-600">
                                {{ mb_strtoupper(mb_substr(auth()->user()->nama_tampil, 0, 1)) }}
                            </span>
                            <span title="{{ auth()->user()->nama_tampil }}" class="max-w-[140px] truncate text-sm font-semibold text-navy-900">
                                {{ auth()->user()->nama_tampil }}
                            </span>
                            <x-icon name="chevron-down" :size="16" icon-class="size-4 shrink-0 transition-transform duration-150" />
                        </button>
                        <div id="menu-pengguna" data-user-menu-panel hidden class="absolute right-0 top-full z-30 mt-2 w-[200px] rounded-xl border border-line bg-surface p-2 shadow-card">
                            <p class="break-words border-b border-line px-3 py-2 text-xs text-slate-600">
                                {{ auth()->user()->nama_tampil }}
                            </p>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex min-h-10 w-full items-center gap-2 rounded-[8px] px-3 text-left text-sm text-slate-600 hover:bg-primary-50 hover:text-primary-600">
                                    <x-icon name="log-out" :size="16" icon-class="size-4 shrink-0" />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('dashboard') }}" class="rounded-[10px] border border-primary-600 px-4 py-2.5 text-center text-primary-600 hover:bg-primary-50">Kembali ke dasbor</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-10 rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Keluar</button>
                    </form>
                @endguest
            </div>
        </nav>
        <div id="menu-publik" data-public-menu class="hidden border-t border-line bg-surface px-4 pb-4 pt-3 text-sm font-semibold md:hidden sm:px-6">
            @guest
                <div class="flex flex-col gap-1">
                    <a href="{{ route('home') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Beranda</a>
                    <a href="{{ route('jadwal') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Jadwal &amp; Dokter</a>
                    <div role="separator" class="my-2 h-px bg-line"></div>
                    <a href="{{ route('login') }}" class="flex min-h-11 w-full items-center justify-center rounded-[10px] border border-primary-600 px-4 text-center text-primary-600 hover:bg-primary-50">Masuk</a>
                    <a href="{{ route('register') }}" class="flex min-h-11 w-full items-center justify-center rounded-[10px] bg-primary-600 px-4 text-center text-white hover:bg-primary-700">Daftar</a>
                </div>
            @elseif (auth()->user()->role === 'pasien')
                <div class="flex flex-col gap-1">
                    <a href="{{ route('home') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Beranda</a>
                    <a href="{{ route('jadwal') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Jadwal &amp; Dokter</a>
                    <a href="{{ route('reservasi.saya') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Reservasi Saya</a>
                    <a href="{{ route('reservasi.riwayat') }}" class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Riwayat</a>
                    <a href="{{ route('reservasi.buat') }}" class="mt-1 flex min-h-11 w-full items-center justify-center rounded-[10px] bg-primary-600 px-4 text-center text-white hover:bg-primary-700">Buat Reservasi</a>
                    <div role="separator" class="my-2 h-px bg-line"></div>
                    <p class="flex min-h-11 items-center break-words px-3 text-navy-900">{{ auth()->user()->nama_tampil }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-11 w-full rounded-[10px] px-3 text-left text-slate-600 hover:bg-primary-50 hover:text-primary-600">Keluar</button>
                    </form>
                </div>
            @else
                <div class="flex flex-col gap-1">
                    <a href="{{ route('dashboard') }}" class="flex min-h-11 w-full items-center justify-center rounded-[10px] border border-primary-600 px-4 text-center text-primary-600 hover:bg-primary-50">Kembali ke dasbor</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-11 w-full rounded-[10px] px-3 text-left text-slate-600 hover:bg-primary-50 hover:text-primary-600">Keluar</button>
                    </form>
                </div>
            @endguest
        </div>
    </header>

    <main class="mx-auto min-h-[calc(100vh-9rem)] w-full max-w-[1100px] px-4 py-8 sm:px-6 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto flex max-w-[1160px] flex-col gap-4 px-4 py-8 sm:px-6">
            <div class="flex flex-col justify-between gap-6 sm:flex-row">
                <div>
                    <p class="font-semibold text-navy-900">Klinik Dr. Wayan Budiana, M.Kes</p>
                    <p class="mt-1 text-sm text-slate-600">Ubud, Gianyar, Bali</p>
                </div>
                <div class="flex flex-col gap-4 sm:flex-row sm:gap-8">
                    @if (filled(config('klinik.alamat')))
                        <div>
                            <p class="text-sm font-semibold text-navy-900">Alamat</p>
                            <p class="mt-1 text-sm text-slate-600">{{ config('klinik.alamat') }}</p>
                        </div>
                    @endif
                    @if (filled(config('klinik.jam_buka')))
                        <div>
                            <p class="text-sm font-semibold text-navy-900">Jam Praktik</p>
                            <p class="mt-1 text-sm text-slate-600">{{ config('klinik.jam_buka') }}</p>
                        </div>
                    @endif
                </div>
            </div>
            <div class="border-t border-line pt-4">
                <p class="text-xs text-slate-600">© {{ date('Y') }} Klinik Dr. Wayan Budiana, M.Kes. Hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>
</body>
</html>
