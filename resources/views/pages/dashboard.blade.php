<x-dashboard-layout :title="$title" :role="$role">
    <x-card>
        <h2 class="text-lg font-semibold">Selamat datang, {{ auth()->user()->nama_tampil }}</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Fitur ini akan tersedia pada tahap berikutnya.</p>
    </x-card>
</x-dashboard-layout>
