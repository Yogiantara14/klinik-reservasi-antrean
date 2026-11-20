<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beranda · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="border-b border-line bg-surface">
        <nav class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6" aria-label="Navigasi publik">
            <a href="{{ route('home') }}" class="font-bold text-primary-800">Klinik Dr. Wayan Budiana</a>
            <div class="flex items-center gap-3 text-sm font-semibold">
                <a href="{{ route('login') }}" class="rounded-[10px] px-3 py-2 text-primary-600 hover:bg-primary-50">Masuk</a>
                <a href="{{ route('register') }}" class="rounded-[10px] bg-primary-600 px-4 py-2.5 text-white hover:bg-primary-700">Daftar</a>
            </div>
        </nav>
    </header>
    <main class="mx-auto flex min-h-[calc(100vh-4rem)] max-w-6xl items-center px-4 py-12 sm:px-6">
        <x-card class="w-full">
            <p class="mb-3 text-sm font-semibold text-primary-600">Ubud, Gianyar, Bali</p>
            <h1 class="max-w-3xl text-3xl font-bold leading-tight text-navy-900 sm:text-4xl">Selamat datang di Klinik Dr. Wayan Budiana</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Gunakan akun Anda untuk mengakses layanan reservasi dan informasi klinik.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Masuk</a>
                <a href="{{ route('register') }}" class="inline-flex min-h-10 items-center justify-center rounded-[10px] border border-primary-600 bg-surface px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Daftar sebagai Pasien</a>
            </div>
        </x-card>
    </main>
</body>
</html>
