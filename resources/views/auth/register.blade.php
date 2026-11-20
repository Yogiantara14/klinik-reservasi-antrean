<x-auth-layout title="Daftar">
    <x-card>
        <h2 class="text-2xl font-bold">Daftar sebagai Pasien</h2>
        <p class="mt-2 text-sm text-slate-600">Lengkapi data berikut untuk membuat akun.</p>

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="nama_lengkap" label="Nama lengkap" maxlength="100" autocomplete="name" required />
            <x-input name="nik" label="NIK" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" autocomplete="off" required />
            <x-input name="no_whatsapp" label="Nomor WhatsApp" inputmode="tel" pattern="\+?[0-9]+" maxlength="20" autocomplete="tel" required />
            <x-input name="username" label="Username" pattern="[A-Za-z0-9_]+" maxlength="50" autocomplete="username" required />
            <x-input name="password" label="Kata sandi" type="password" minlength="8" autocomplete="new-password" required />
            <x-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" minlength="8" autocomplete="new-password" required />
            <x-button type="submit" class="w-full">Daftar</x-button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline">Masuk</a>
        </p>
    </x-card>
</x-auth-layout>
