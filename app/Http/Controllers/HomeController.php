<?php

namespace App\Http\Controllers;

use App\Models\JadwalPraktik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $hariUrutan = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
        $hariLabel = [
            'senin' => 'Senin',
            'selasa' => 'Selasa',
            'rabu' => 'Rabu',
            'kamis' => 'Kamis',
            'jumat' => 'Jumat',
            'sabtu' => 'Sabtu',
            'minggu' => 'Minggu',
        ];
        $ringkasanJadwal = JadwalPraktik::query()
            ->with('layanan')
            ->orderBy('id_layanan')
            ->orderBy('hari_praktik')
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy('id_layanan')
            ->map(function ($jadwal) use ($hariUrutan, $hariLabel): array {
                $hari = $jadwal->pluck('hari_praktik')
                    ->unique()
                    ->sortBy(fn (string $hari): int => array_search($hari, $hariUrutan, true))
                    ->map(fn (string $hari): string => $hariLabel[$hari])
                    ->implode(', ');
                $jam = $jadwal->map(fn (JadwalPraktik $item): string => Carbon::parse($item->jam_mulai)->format('H.i').'–'.Carbon::parse($item->jam_selesai)->format('H.i').' WITA')
                    ->unique()
                    ->implode(', ');

                return [
                    'layanan' => $jadwal->first()->layanan->nama_layanan,
                    'hari' => $hari,
                    'jam' => $jam,
                ];
            })
            ->values();

        return view('home', compact('ringkasanJadwal'));
    }

    public function jadwal(Request $request): View
    {
        $tanggal = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ])['tanggal'] ?? now()->toDateString();
        $hariPraktik = [
            'senin',
            'selasa',
            'rabu',
            'kamis',
            'jumat',
            'sabtu',
            'minggu',
        ][Carbon::parse($tanggal)->dayOfWeekIso - 1];
        $jadwalPerLayanan = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->withCount(['reservasi as kuota_terpakai' => fn ($query) => $query
                ->whereDate('tanggal_kunjungan', $tanggal)
                ->where('sumber_pendaftaran', 'online')
                ->where('status', '!=', 'dibatalkan')])
            ->where('hari_praktik', $hariPraktik)
            ->orderBy('id_layanan')
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy(fn (JadwalPraktik $item): string => $item->layanan->nama_layanan);

        return view('pages.jadwal', compact('tanggal', 'jadwalPerLayanan'));
    }

    public function dashboard(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'pasien' => redirect()->route('home'),
            'dokter' => redirect()->route('dokter.jadwal-saya'),
        };
    }

    public function adminDashboard(): View
    {
        return view('pages.dashboard', ['role' => 'admin', 'title' => 'Dashboard']);
    }

    public function reservasiBuat(): View
    {
        return view('pages.patient-placeholder', ['title' => 'Buat Reservasi']);
    }

    public function reservasiSaya(): View
    {
        return view('pages.patient-placeholder', ['title' => 'Reservasi Saya']);
    }

    public function riwayat(): View
    {
        return view('pages.patient-placeholder', ['title' => 'Riwayat Reservasi']);
    }

    public function jadwalSaya(): View
    {
        return view('pages.dashboard', ['role' => 'dokter', 'title' => 'Jadwal Saya']);
    }
}
