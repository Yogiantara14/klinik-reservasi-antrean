<x-auth-layout title="Masuk">
    <x-card>
        <h2 class="text-2xl font-bold">Masuk</h2>
        <p class="mt-2 text-sm text-slate-600">Masuk menggunakan username dan kata sandi Anda.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="username" label="Username" autocomplete="username" maxlength="50" required autofocus />
            <x-input name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
            <x-button type="submit" class="w-full">Masuk</x-button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Belum memiliki akun?
            <a href="{{ route('register') }}" class="font-semibold text-primary-600 hover:underline">Daftar sebagai Pasien</a>
        </p>
    </x-card>
</x-auth-layout>
