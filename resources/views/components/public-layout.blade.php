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
        <nav class="mx-auto flex min-h-16 max-w-[1100px] flex-wrap items-center justify-between gap-3 px-4 sm:px-6" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-primary-800">
                <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-full bg-primary-100 text-xl font-bold leading-none text-primary-600">+</span>
                <span>Klinik Dr. Wayan Budiana</span>
            </a>
            <button type="button" data-public-menu-toggle aria-expanded="false" aria-controls="menu-publik" aria-label="Buka menu" class="flex size-10 items-center justify-center rounded-[10px] border border-line text-primary-600 md:hidden">
                <span aria-hidden="true" class="text-xl leading-none">☰</span>
            </button>
            <div id="menu-publik" data-public-menu class="hidden w-full flex-col gap-2 pb-4 text-sm font-semibold md:flex md:w-auto md:flex-row md:items-center md:gap-3 md:pb-0">
                <a href="{{ route('home') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Beranda</a>
                <a href="{{ route('jadwal') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Jadwal &amp; Dokter</a>
                @guest
                    <a href="{{ route('login') }}" class="rounded-[10px] border border-primary-600 px-4 py-2.5 text-center text-primary-600 hover:bg-primary-50">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-[10px] bg-primary-600 px-4 py-2.5 text-center text-white hover:bg-primary-700">Daftar</a>
                @elseif (auth()->user()->role === 'pasien')
                    <a href="{{ route('reservasi.saya') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Reservasi Saya</a>
                    <a href="{{ route('reservasi.riwayat') }}" class="rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Riwayat</a>
                    <a href="{{ route('reservasi.buat') }}" class="rounded-[10px] bg-primary-600 px-4 py-2.5 text-center text-white hover:bg-primary-700">Buat Reservasi</a>
                    <details class="relative">
                        <summary class="min-h-10 cursor-pointer list-none rounded-[10px] border border-line px-3 py-2 text-navy-900">
                            {{ auth()->user()->nama_tampil }} <span aria-hidden="true">⌄</span>
                        </summary>
                        <form method="POST" action="{{ route('logout') }}" class="mt-1 md:absolute md:right-0 md:top-full md:min-w-36 md:rounded-[10px] md:border md:border-line md:bg-surface md:p-1 md:shadow-card">
                            @csrf
                            <button type="submit" class="min-h-10 w-full rounded-[8px] px-3 text-left text-slate-600 hover:bg-primary-50 hover:text-primary-600">Keluar</button>
                        </form>
                    </details>
                @else
                    <a href="{{ route('dashboard') }}" class="rounded-[10px] border border-primary-600 px-4 py-2.5 text-center text-primary-600 hover:bg-primary-50">Kembali ke dasbor</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-10 rounded-[10px] px-3 py-2 text-slate-600 hover:bg-primary-50 hover:text-primary-600">Keluar</button>
                    </form>
                @endguest
            </div>
        </nav>
    </header>

    <main class="mx-auto min-h-[calc(100vh-9rem)] w-full max-w-[1100px] px-4 py-8 sm:px-6 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto flex max-w-[1100px] flex-col gap-1 px-4 py-5 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <span class="font-semibold text-navy-900">Klinik Dr. Wayan Budiana</span>
            <span>Ubud, Gianyar, Bali · Senin–Minggu, sesuai jadwal dokter</span>
        </div>
    </footer>
</body>
</html>
