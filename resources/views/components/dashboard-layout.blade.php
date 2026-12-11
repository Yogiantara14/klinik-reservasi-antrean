@props(['title', 'role'])

@php
    $roleName = ['admin' => 'Admin', 'pasien' => 'Pasien', 'dokter' => 'Dokter'][$role];
    $menus = match ($role) {
        'admin' => [
            ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
            ['label' => 'Kelola Antrean', 'icon' => 'list-ordered', 'route' => 'admin.antrean.index', 'active' => 'admin.antrean.*'],
            ['label' => 'Pendaftaran Walk-in', 'icon' => 'user-plus', 'route' => 'admin.walk-in.index', 'active' => 'admin.walk-in.*'],
            ['label' => 'Informasi Reservasi', 'icon' => 'calendar-check', 'route' => 'admin.informasi-reservasi.index', 'active' => 'admin.informasi-reservasi.*'],
            ['label' => 'Data Pasien', 'icon' => 'users', 'route' => 'admin.pasien.index', 'active' => 'admin.pasien.*'],
            ['label' => 'Data Dokter', 'icon' => 'stethoscope', 'route' => 'admin.dokter.index', 'active' => 'admin.dokter.*'],
            ['label' => 'Data Layanan', 'icon' => 'heart-pulse', 'route' => 'admin.layanan.index', 'active' => 'admin.layanan.*'],
            ['label' => 'Jadwal & Kuota', 'icon' => 'calendar-clock', 'route' => 'admin.jadwal-praktik.index', 'active' => 'admin.jadwal-praktik.*'],
            ['label' => 'Akun Admin', 'icon' => 'user-round', 'route' => 'admin.akun-admin.index', 'active' => 'admin.akun-admin.*'],
        ],
        'dokter' => [
            ['label' => 'Jadwal Saya', 'icon' => 'calendar-days', 'route' => 'dokter.jadwal-saya', 'active' => 'dokter.jadwal-saya'],
            ['label' => 'Daftar Pasien', 'icon' => 'users', 'route' => 'dokter.daftar-pasien', 'active' => 'dokter.daftar-pasien'],
        ],
    };
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Klinik Dr. Wayan Budiana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div data-sidebar-backdrop class="fixed inset-0 z-30 hidden bg-navy-900/50 lg:hidden"></div>
    <aside id="navigasi-samping" data-sidebar class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col bg-primary-600 text-white transition-transform duration-200 lg:translate-x-0">
        <a href="{{ route('home') }}" class="border-b border-white/15 px-6 py-6 text-lg font-bold leading-6">Klinik Dr. Wayan Budiana</a>
        <nav class="flex-1 space-y-1 px-3 py-5" aria-label="Navigasi utama">
            @foreach ($menus as $item)
                <x-sidebar-item
                    :label="$item['label']"
                    :icon="$item['icon']"
                    :href="isset($item['route']) ? route($item['route']) : null"
                    :active="isset($item['active']) && request()->routeIs($item['active'])"
                    :disabled="! isset($item['route'])"
                />
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="border-t border-white/15 p-3">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-[10px] px-3 text-left font-semibold text-white hover:bg-white/15">
                <x-icon name="log-out" />
                Keluar
            </button>
        </form>
    </aside>

    <div class="min-h-screen lg:pl-60">
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-line bg-surface px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" data-sidebar-toggle aria-label="Buka menu" aria-controls="navigasi-samping" class="flex size-10 shrink-0 items-center justify-center rounded-[10px] border border-line text-primary-600 lg:hidden">
                    <span aria-hidden="true" class="text-xl leading-none">☰</span>
                </button>
                <h1 class="truncate text-xl font-bold text-navy-900">{{ $title }}</h1>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <div class="text-right">
                    <p class="text-sm font-semibold">{{ auth()->user()->nama_tampil }}</p>
                    <p class="text-xs text-slate-600">{{ $roleName }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                    @csrf
                    <button type="submit" class="min-h-10 rounded-[10px] border border-primary-600 px-4 text-sm font-semibold text-primary-600 hover:bg-primary-50">Keluar</button>
                </form>
            </div>
        </header>
        <main class="mx-auto w-full max-w-[1200px] p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
