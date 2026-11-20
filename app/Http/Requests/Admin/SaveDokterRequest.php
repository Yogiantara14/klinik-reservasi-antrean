<?php

namespace App\Http\Requests\Admin;

use App\Models\Dokter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDokterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dokter = $this->route('dokter');
        $uniqueUsername = Rule::unique('users', 'username');

        if ($dokter instanceof Dokter) {
            $uniqueUsername->ignore($dokter->id_user, 'id_user');
        }

        return [
            'nama_dokter' => ['required', 'string', 'max:100'],
            'spesialisasi' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_]+$/', $uniqueUsername],
            'password' => [$dokter instanceof Dokter ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_dokter.required' => 'Nama dokter wajib diisi.',
            'nama_dokter.string' => 'Nama dokter harus berupa teks.',
            'nama_dokter.max' => 'Nama dokter paling banyak 100 karakter.',
            'spesialisasi.required' => 'Spesialisasi wajib diisi.',
            'spesialisasi.string' => 'Spesialisasi harus berupa teks.',
            'spesialisasi.max' => 'Spesialisasi paling banyak 50 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username paling banyak 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, dan garis bawah.',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi paling sedikit 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
