<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'no_whatsapp' => ['required', 'string', 'max:20', 'regex:/\A\+?[0-9]+\z/'],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[A-Za-z0-9_]+\z/',
                Rule::unique('users', 'username'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 20 karakter.',
            'no_whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan boleh diawali tanda +.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'no_whatsapp' => 'nomor WhatsApp',
            'password_confirmation' => 'konfirmasi kata sandi',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $pasien = Pasien::query()
                ->where('nik', $validated['nik'])
                ->lockForUpdate()
                ->first();

            if ($pasien !== null && $pasien->id_user !== null) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK sudah terdaftar',
                ]);
            }

            $user = User::create([
                'username' => $validated['username'],
                'password_hash' => $validated['password'],
                'role' => 'pasien',
            ]);

            if ($pasien === null) {
                Pasien::create([
                    'id_user' => $user->id_user,
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'nik' => $validated['nik'],
                    'no_whatsapp' => $validated['no_whatsapp'],
                ]);
            } else {
                $pasien->id_user = $user->id_user;
                $pasien->nama_lengkap = $validated['nama_lengkap'];
                $pasien->no_whatsapp = $validated['no_whatsapp'];
                $pasien->save();
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
