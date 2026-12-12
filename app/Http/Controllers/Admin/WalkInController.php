<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateWalkIn;
use App\Http\Controllers\Controller;
use App\Models\JadwalPraktik;
use App\Models\Pasien;
use App\Models\Reservasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WalkInController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'nik' => ['sometimes', 'required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'reservasi' => ['sometimes', 'integer'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
        ]);
        $nik = $data['nik'] ?? '';
        $pasien = $nik !== '' ? Pasien::query()->where('nik', $nik)->first() : null;
        $hariIni = Carbon::now('Asia/Makassar');
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][$hariIni->dayOfWeekIso - 1];
        $jamSekarang = $hariIni->format('H:i:s');
        $jadwalHariIni = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->where('hari_praktik', $hariPraktik)
            ->where('jam_selesai', '>', $jamSekarang)
            ->orderBy('jam_mulai')
            ->get();
        $reservasiWalkIn = $nik !== '' && isset($data['reservasi'])
            ? Reservasi::query()
                ->with(['layanan', 'jadwalPraktik.dokter'])
                ->whereKey($data['reservasi'])
                ->whereHas('pasien', fn ($query) => $query->where('nik', $nik))
                ->where('sumber_pendaftaran', 'walk_in')
                ->first()
            : null;

        return view('admin.walk-in.index', [
            'nik' => $nik,
            'pasien' => $pasien,
            'jadwalHariIni' => $jadwalHariIni,
            'tanggalHariIni' => $hariIni->toDateString(),
            'reservasiWalkIn' => $reservasiWalkIn,
        ]);
    }

    public function store(Request $request, CreateWalkIn $createWalkIn): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'nama_lengkap' => ['nullable', 'string', 'max:100'],
            'no_whatsapp' => ['nullable', 'string', 'max:20', 'regex:/\A\+?[0-9]+\z/'],
            'id_jadwal' => ['required', 'integer', 'exists:jadwal_praktik,id_jadwal'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan boleh diawali tanda +.',
            'id_jadwal.required' => 'Pilih jadwal praktik.',
            'id_jadwal.exists' => 'Jadwal praktik yang dipilih tidak tersedia.',
        ]);

        $pasien = Pasien::query()->where('nik', $data['nik'])->first();

        if ($pasien === null) {
            $identitas = $request->validate([
                'nama_lengkap' => ['required', 'string', 'max:100'],
                'no_whatsapp' => ['required', 'string', 'max:20', 'regex:/\A\+?[0-9]+\z/'],
            ], [
                'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
                'no_whatsapp.required' => 'Nomor WhatsApp atau telepon wajib diisi.',
            ]);

            $pasien = Pasien::query()->create([
                'id_user' => null,
                'nama_lengkap' => $identitas['nama_lengkap'],
                'nik' => $data['nik'],
                'no_whatsapp' => $identitas['no_whatsapp'],
            ]);
        }

        $reservasi = $createWalkIn->handle($pasien, (int) $data['id_jadwal']);

        return redirect()
            ->route('admin.walk-in.index', [
                'nik' => $data['nik'],
                'reservasi' => $reservasi->id_reservasi,
            ])
            ->with('success', 'Pendaftaran walk-in berhasil dibuat.');
    }
}
