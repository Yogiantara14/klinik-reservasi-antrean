<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center p-4">
    <x-card class="w-full max-w-lg text-center">
        <p class="text-sm font-semibold text-primary-600">403 · Akses ditolak</p>
        <h1 class="mt-2 text-2xl font-bold">Anda tidak memiliki izin untuk membuka halaman ini.</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Silakan kembali ke halaman utama atau hubungi administrator jika
            Anda merasa ini sebuah kekeliruan.</p>
        <a href="{{ route('home') }}"
            class="mt-6 inline-flex min-h-10 items-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">Kembali
            ke Beranda</a>
    </x-card>
</body>

</html>
