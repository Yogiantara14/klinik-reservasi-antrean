<?php

namespace App\Http\Requests\Admin;

use App\Models\Pasien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePasienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pasien = $this->route('pasien');
        $uniqueNik = Rule::unique('pasien', 'nik');

        if ($pasien instanceof Pasien) {
            $uniqueNik->ignore($pasien->id_pasien, 'id_pasien');
        }

        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'string', 'regex:/^[0-9]{16}$/', $uniqueNik],
            'no_whatsapp' => ['required', 'string', 'regex:/^\+?[0-9]+$/', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.string' => 'Nama lengkap harus berupa teks.',
            'nama_lengkap.max' => 'Nama lengkap paling banyak 100 karakter.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.string' => 'NIK harus berupa teks.',
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada data pasien.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.string' => 'Nomor WhatsApp harus berupa teks.',
            'no_whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan boleh diawali tanda +.',
            'no_whatsapp.max' => 'Nomor WhatsApp paling banyak 20 karakter.',
        ];
    }
}
