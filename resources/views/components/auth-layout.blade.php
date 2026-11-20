<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        <aside class="hidden flex-col justify-between bg-primary-800 p-12 text-white lg:flex">
            <a href="{{ route('home') }}" class="text-xl font-bold">Klinik Dr. Wayan Budiana</a>
            <div class="max-w-md">
                <p class="mb-3 text-sm font-semibold uppercase tracking-widest text-primary-100">Layanan kesehatan keluarga</p>
                <h1 class="text-4xl font-bold leading-tight">Selamat datang di Klinik Dr. Wayan Budiana</h1>
                <p class="mt-4 leading-7 text-primary-100">Masuk atau daftarkan akun untuk menggunakan layanan klinik dengan mudah.</p>
            </div>
            <p class="text-sm text-primary-100">Ubud, Gianyar, Bali</p>
        </aside>
        <main class="flex min-h-screen items-center justify-center bg-primary-50 px-4 py-10 sm:px-8">
            <section class="w-full max-w-[420px]">
                <a href="{{ route('home') }}" class="mb-6 block text-center text-lg font-bold text-primary-800 lg:hidden">Klinik Dr. Wayan Budiana</a>
                {{ $slot }}
            </section>
        </main>
    </div>
</body>
</html>
