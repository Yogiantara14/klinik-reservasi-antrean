<?php

namespace App\Http\Controllers;

use App\Models\JadwalPraktik;
use App\Models\Reservasi;
use App\Support\SlotJadwal;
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

    public function jadwal(Request $request, SlotJadwal $slotJadwal): View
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
            ->where('hari_praktik', $hariPraktik)
            ->orderBy('id_layanan')
            ->orderBy('jam_mulai')
            ->get()
            ->each(fn (JadwalPraktik $jadwal) => $jadwal->setAttribute('slot_jam', $slotJadwal->untukTanggal($jadwal, $tanggal)))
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
        $tanggal = Carbon::now('Asia/Makassar')->toDateString();
        $daftarReservasi = Reservasi::query()
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->get();

        $totalPendaftaran = $daftarReservasi->where('status', '!=', 'dibatalkan')->count();
        $statistik = [
            'total' => $totalPendaftaran,
            'menunggu' => $daftarReservasi->where('status', 'menunggu')->count(),
            'sedang_dilayani' => $daftarReservasi->where('status', 'sedang_dilayani')->count(),
            'selesai' => $daftarReservasi->where('status', 'selesai')->count(),
        ];

        $antreanHariIni = Reservasi::query()
            ->with(['pasien', 'layanan'])
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->antreanAktif()
            ->urutanPanggil()
            ->limit(10)
            ->get();

        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::now('Asia/Makassar')->dayOfWeekIso - 1];
        $jadwalHariIni = app(SlotJadwal::class);
        $kuotaPerJadwal = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->where('hari_praktik', $hariPraktik)
            ->orderBy('id_layanan')
            ->orderBy('jam_mulai')
            ->get()
            ->map(function (JadwalPraktik $jadwal) use ($tanggal, $jadwalHariIni): array {
                $slot = $jadwalHariIni->untukTanggal($jadwal, $tanggal);
                $terpakai = collect($slot)->sum(fn (array $item): int => $jadwal->kuota_per_slot - $item['kuota_tersisa']);

                return [
                    'jadwal' => $jadwal,
                    'slot' => $slot,
                    'terpakai' => $terpakai,
                    'kapasitas' => $jadwal->kuota_per_slot * count($slot),
                ];
            });

        return view('pages.dashboard', compact('statistik', 'antreanHariIni', 'kuotaPerJadwal', 'tanggal') + [
            'role' => 'admin',
            'title' => 'Dashboard',
        ]);
    }

    public function jadwalSaya(): View
    {
        return view('pages.dashboard', ['role' => 'dokter', 'title' => 'Jadwal Saya']);
    }
}
