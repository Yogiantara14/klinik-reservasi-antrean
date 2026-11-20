<?php

namespace App\Http\Controllers\Patient;

use App\Actions\CreateReservasi;
use App\Http\Controllers\Controller;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Reservasi;
use App\Support\SlotJadwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservasiController extends Controller
{
    public function create(Request $request, SlotJadwal $slotJadwal): View
    {
        Gate::authorize('create', Reservasi::class);

        $tanggalMaksimal = today()->addDays(config('antrean.jendela_hari'))->toDateString();
        $filters = $request->validate([
            'layanan' => ['nullable', 'integer', 'exists:layanan,id_layanan'],
            'jadwal' => ['nullable', 'integer', 'exists:jadwal_praktik,id_jadwal'],
            'tanggal' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$tanggalMaksimal],
        ], [
            'jadwal.exists' => 'Jadwal praktik yang dipilih tidak tersedia.',
            'tanggal.after_or_equal' => 'Tanggal reservasi tidak boleh sebelum hari ini.',
            'tanggal.before_or_equal' => 'Tanggal reservasi hanya dapat dipilih sampai '.$tanggalMaksimal.'.',
        ]);
        $tanggal = $filters['tanggal'] ?? today()->toDateString();
        $jadwalAwal = isset($filters['jadwal'])
            ? JadwalPraktik::query()->findOrFail($filters['jadwal'])
            : null;
        $idLayanan = $filters['layanan'] ?? $jadwalAwal?->id_layanan;
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::parse($tanggal)->dayOfWeekIso - 1];

        $jadwalTersedia = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->where('hari_praktik', $hariPraktik)
            ->when($idLayanan, fn ($query) => $query->where('id_layanan', $idLayanan))
            ->orderBy('jam_mulai')
            ->get()
            ->each(fn (JadwalPraktik $jadwal) => $jadwal->setAttribute('slot_jam', $slotJadwal->untukTanggal($jadwal, $tanggal)));

        return view('pages.reservasi-buat', [
            'layananList' => Layanan::query()->orderBy('nama_layanan')->get(),
            'jadwalTersedia' => $jadwalTersedia,
            'tanggal' => $tanggal,
            'tanggalMinimal' => today()->toDateString(),
            'tanggalMaksimal' => $tanggalMaksimal,
            'idLayanan' => $idLayanan,
            'jadwalTerpilih' => $jadwalAwal?->id_jadwal,
        ]);
    }

    public function store(Request $request, CreateReservasi $createReservasi): RedirectResponse
    {
        Gate::authorize('create', Reservasi::class);

        $data = $request->validate([
            'id_jadwal' => ['required', 'integer'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_kunjungan' => ['required', 'string'],
        ], [
            'id_jadwal.required' => 'Pilih jadwal praktik.',
            'tanggal.required' => 'Pilih tanggal kunjungan.',
            'jam_kunjungan.required' => 'Pilih satu slot jam kunjungan.',
        ]);

        $reservasi = $createReservasi->handle(
            $request->user()->pasien,
            (int) $data['id_jadwal'],
            $data['tanggal'],
            $data['jam_kunjungan'],
        );

        return redirect()
            ->route('reservasi.saya')
            ->with('success', 'Reservasi berhasil dibuat.')
            ->with('reservasi_baru', $reservasi->id_reservasi);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservasi::class);
        $pasienId = $request->user()->pasien->id_pasien;

        $reservasiAktif = Reservasi::query()
            ->with(['layanan', 'jadwalPraktik.dokter'])
            ->where('id_pasien', $pasienId)
            ->aktif()
            ->whereDate('tanggal_kunjungan', '>=', today()->toDateString())
            ->orderBy('tanggal_kunjungan')
            ->orderBy('nomor_antrean')
            ->get();

        foreach ($reservasiAktif as $reservasi) {
            $jumlahDiDepan = Reservasi::query()
                ->where('id_layanan', $reservasi->id_layanan)
                ->whereDate('tanggal_kunjungan', $reservasi->tanggal_kunjungan)
                ->antreanAktif()
                ->sebelumDalamAntrean($reservasi)
                ->count();

            $reservasi->setAttribute('jumlah_di_depan', $jumlahDiDepan);
            $reservasi->setAttribute(
                'nomor_sedang_dilayani',
                Reservasi::query()
                    ->where('id_layanan', $reservasi->id_layanan)
                    ->whereDate('tanggal_kunjungan', $reservasi->tanggal_kunjungan)
                    ->where('status', 'sedang_dilayani')
                    ->value('nomor_antrean'),
            );
        }

        return view('pages.reservasi-saya', compact('reservasiAktif'));
    }

    public function history(Request $request): View
    {
        Gate::authorize('viewAny', Reservasi::class);

        $reservasi = Reservasi::query()
            ->with(['layanan', 'jadwalPraktik.dokter'])
            ->where('id_pasien', $request->user()->pasien->id_pasien)
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('id_reservasi')
            ->paginate(10);

        return view('pages.riwayat', compact('reservasi'));
    }

    public function cancel(Request $request, Reservasi $reservasi): RedirectResponse
    {
        Gate::authorize('cancel', $reservasi);

        $data = $request->validate([
            'halaman' => ['nullable', 'in:riwayat,reservasi.saya'],
        ]);
        $updated = DB::transaction(fn (): int => (int) Reservasi::query()
            ->whereKey($reservasi->getKey())
            ->where('status', 'menunggu')
            ->lockForUpdate()
            ->update(['status' => 'dibatalkan']));

        abort_unless($updated === 1, 403);

        return redirect()
            ->route($data['halaman'] ?? 'reservasi.saya')
            ->with('success', 'Reservasi berhasil dibatalkan.');
    }
}
