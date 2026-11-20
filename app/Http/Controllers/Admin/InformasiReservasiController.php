<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Reservasi;
use App\Support\SlotJadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class InformasiReservasiController extends Controller
{
    private const STATUS = ['menunggu', 'dilewati', 'sedang_dilayani', 'selesai', 'dibatalkan'];

    public function index(Request $request, SlotJadwal $slotJadwal): View
    {
        $filters = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'id_layanan' => ['nullable', 'integer', 'exists:layanan,id_layanan'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUS)],
            'sumber' => ['nullable', 'in:online,walk_in'],
            'cari' => ['nullable', 'string', 'max:100'],
            'tanggal_kuota' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal_mulai.date_format' => 'Tanggal awal kunjungan tidak valid.',
            'tanggal_selesai.date_format' => 'Tanggal akhir kunjungan tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            'id_layanan.integer' => 'Layanan yang dipilih tidak valid.',
            'id_layanan.exists' => 'Layanan yang dipilih tidak tersedia.',
            'status.in' => 'Status reservasi yang dipilih tidak valid.',
            'sumber.in' => 'Sumber pendaftaran yang dipilih tidak valid.',
            'cari.string' => 'Pencarian nama atau NIK tidak valid.',
            'cari.max' => 'Pencarian nama atau NIK maksimal 100 karakter.',
            'tanggal_kuota.date_format' => 'Tanggal pemantauan kuota tidak valid.',
        ]);

        $reservasi = Reservasi::query()
            ->with(['pasien', 'jadwalPraktik.dokter', 'layanan'])
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal_kunjungan', '>=', $tanggal))
            ->when($filters['tanggal_selesai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal_kunjungan', '<=', $tanggal))
            ->when($filters['id_layanan'] ?? null, fn ($query, $idLayanan) => $query->where('id_layanan', $idLayanan))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['sumber'] ?? null, fn ($query, $sumber) => $query->where('sumber_pendaftaran', $sumber))
            ->when($filters['cari'] ?? null, function ($query, $cari): void {
                $query->whereHas('pasien', fn ($query) => $query
                    ->where('nama_lengkap', 'like', '%'.$cari.'%')
                    ->orWhere('nik', 'like', '%'.$cari.'%'));
            })
            ->orderByDesc('tanggal_kunjungan')
            ->orderBy('jam_kunjungan')
            ->orderBy('nomor_antrean')
            ->paginate(15)
            ->withQueryString();

        $tanggalKuota = $filters['tanggal_kuota'] ?? Carbon::now('Asia/Makassar')->toDateString();
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::parse($tanggalKuota)->dayOfWeekIso - 1];
        $pemantauanKuota = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->where('hari_praktik', $hariPraktik)
            ->orderBy('id_layanan')
            ->orderBy('jam_mulai')
            ->get()
            ->each(function (JadwalPraktik $jadwal) use ($slotJadwal, $tanggalKuota): void {
                $jadwal->setAttribute('slot_jam', collect($slotJadwal->untukTanggal($jadwal, $tanggalKuota))
                    ->map(fn (array $slot): array => [
                        ...$slot,
                        'terpakai' => $jadwal->kuota_per_slot - $slot['kuota_tersisa'],
                    ])
                    ->all());
            });

        return view('admin.informasi-reservasi.index', [
            'reservasi' => $reservasi,
            'layananList' => Layanan::query()->orderBy('nama_layanan')->get(),
            'filters' => $filters,
            'tanggalKuota' => $tanggalKuota,
            'pemantauanKuota' => $pemantauanKuota,
        ]);
    }

    public function show(Reservasi $reservasi): View
    {
        $reservasi->load(['pasien', 'jadwalPraktik.dokter', 'layanan']);

        return view('admin.informasi-reservasi.show', compact('reservasi'));
    }
}
