<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Berakhir · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center p-4">
    <x-card class="w-full max-w-lg text-center">
        <p class="text-sm font-semibold text-primary-600">419 · Sesi berakhir</p>
        <h1 class="mt-2 text-2xl font-bold">Permintaan Anda sudah tidak berlaku.</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Silakan muat ulang halaman lalu coba kembali agar keamanan formulir tetap terjaga.</p>
        <a href="{{ url()->previous() }}" class="mt-6 inline-flex min-h-10 items-center rounded-[10px] border border-primary-600 px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Muat Ulang</a>
    </x-card>
</body>
</html>
