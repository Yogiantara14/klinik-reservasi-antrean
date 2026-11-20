<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\JadwalPraktik;
use App\Models\Reservasi;
use App\Support\SlotJadwal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function jadwalSaya(Request $request, SlotJadwal $slotJadwal): View
    {
        $jadwal = JadwalPraktik::query()
            ->with('layanan')
            ->whereHas('dokter', fn ($query) => $query->where('id_user', $request->user()->id_user))
            ->orderBy('hari_praktik')
            ->orderBy('jam_mulai')
            ->get()
            ->each(fn (JadwalPraktik $item) => $item->setAttribute('jumlah_slot', count($slotJadwal->daftar($item))));

        return view('dokter.jadwal-saya', compact('jadwal'));
    }

    public function daftarPasien(Request $request): View
    {
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'id_jadwal' => ['nullable', 'integer', 'min:1'],
        ], [
            'tanggal.date_format' => 'Tanggal kunjungan tidak valid.',
            'id_jadwal.integer' => 'Jadwal yang dipilih tidak valid.',
            'id_jadwal.min' => 'Jadwal yang dipilih tidak valid.',
        ]);

        $jadwalSaya = JadwalPraktik::query()
            ->with('layanan')
            ->whereHas('dokter', fn ($query) => $query->where('id_user', $request->user()->id_user))
            ->orderBy('hari_praktik')
            ->orderBy('jam_mulai')
            ->get();
        $jadwalTerpilih = null;

        if (isset($filters['id_jadwal'])) {
            $jadwalTerpilih = $jadwalSaya->firstWhere('id_jadwal', (int) $filters['id_jadwal']);

            abort_if($jadwalTerpilih === null, 404);
        }

        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $reservasi = collect();

        if ($jadwalTerpilih !== null) {
            $reservasi = Reservasi::query()
                ->with('pasien')
                ->where('id_jadwal', $jadwalTerpilih->id_jadwal)
                ->whereDate('tanggal_kunjungan', $tanggal)
                ->orderBy('jam_kunjungan')
                ->orderBy('nomor_antrean')
                ->get();
        }

        return view('dokter.daftar-pasien', compact('jadwalSaya', 'jadwalTerpilih', 'tanggal', 'reservasi'));
    }
}
