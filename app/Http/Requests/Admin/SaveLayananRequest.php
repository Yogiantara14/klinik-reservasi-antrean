<?php

namespace App\Http\Requests\Admin;

use App\Models\Layanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLayananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $layanan = $this->route('layanan');
        $uniqueName = Rule::unique('layanan', 'nama_layanan');

        if ($layanan instanceof Layanan) {
            $uniqueName->ignore($layanan->id_layanan, 'id_layanan');
        }

        return ['nama_layanan' => ['required', 'string', 'max:50', $uniqueName]];
    }

    public function messages(): array
    {
        return [
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.string' => 'Nama layanan harus berupa teks.',
            'nama_layanan.max' => 'Nama layanan paling banyak 50 karakter.',
            'nama_layanan.unique' => 'Nama layanan tersebut sudah digunakan.',
        ];
    }

    public function attributes(): array
    {
        return ['nama_layanan' => 'nama layanan'];
    }
}
