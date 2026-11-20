<?php

namespace App\Http\Controllers\Admin;

use App\Actions\KonfirmasiKehadiranAntrean;
use App\Actions\PanggilBerikutnya;
use App\Actions\SelesaikanAntrean;
use App\Actions\TundaAntrean;
use App\Http\Controllers\Controller;
use App\Models\Layanan;
use App\Models\Reservasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'id_layanan' => ['sometimes', 'required', 'integer', 'exists:layanan,id_layanan'],
            'tanggal' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ], [
            'id_layanan.required' => 'Pilih layanan yang akan ditampilkan.',
            'id_layanan.exists' => 'Layanan yang dipilih tidak tersedia.',
            'tanggal.required' => 'Pilih tanggal kunjungan.',
            'tanggal.date_format' => 'Tanggal kunjungan tidak valid.',
        ]);
        $layanan = Layanan::query()->orderBy('id_layanan')->get();
        $layananTerpilih = isset($data['id_layanan'])
            ? $layanan->firstWhere('id_layanan', (int) $data['id_layanan'])
            : $layanan->first();
        $tanggal = $data['tanggal'] ?? Carbon::now('Asia/Makassar')->toDateString();
        $reservasi = collect();
        $sedangDilayani = null;
        $antreanBerikutnya = null;
        $riwayat = collect();

        if ($layananTerpilih !== null) {
            $dasarAntrean = Reservasi::query()
                ->where('id_layanan', $layananTerpilih->id_layanan)
                ->whereDate('tanggal_kunjungan', $tanggal);

            $reservasi = (clone $dasarAntrean)
                ->with('pasien')
                ->antreanAktif()
                ->urutanPanggil()
                ->get();
            $antreanBerikutnya = $reservasi->first();
            $sedangDilayani = (clone $dasarAntrean)
                ->with('pasien')
                ->where('status', 'sedang_dilayani')
                ->orderBy('nomor_antrean')
                ->first();
            $riwayat = (clone $dasarAntrean)
                ->with('pasien')
                ->whereIn('status', ['selesai', 'dibatalkan'])
                ->orderBy('jam_kunjungan')
                ->orderBy('nomor_antrean')
                ->get();
        }

        return view('admin.antrean.index', [
            'layanan' => $layanan,
            'layananTerpilih' => $layananTerpilih,
            'tanggal' => $tanggal,
            'hariIni' => Carbon::now('Asia/Makassar')->toDateString(),
            'reservasi' => $reservasi,
            'sedangDilayani' => $sedangDilayani,
            'antreanBerikutnya' => $antreanBerikutnya,
            'riwayat' => $riwayat,
        ]);
    }

    public function panggilBerikutnya(Request $request, PanggilBerikutnya $aksi): RedirectResponse
    {
        return $this->jalankanAksi(
            $request,
            fn (array $data): string => $aksi->handle($data['id_layanan'], $data['tanggal'], $data['id_reservasi'] ?? null),
        );
    }

    public function hadir(Request $request, KonfirmasiKehadiranAntrean $aksi): RedirectResponse
    {
        return $this->jalankanAksi(
            $request,
            fn (array $data): string => $aksi->handle($data['id_layanan'], $data['tanggal'], $data['id_reservasi'] ?? null),
        );
    }

    public function tunda(Request $request, TundaAntrean $aksi): RedirectResponse
    {
        return $this->jalankanAksi(
            $request,
            fn (array $data): string => $aksi->handle($data['id_layanan'], $data['tanggal'], $data['id_reservasi'] ?? null),
        );
    }

    public function selesaiDilayani(Request $request, SelesaikanAntrean $aksi): RedirectResponse
    {
        return $this->jalankanAksi(
            $request,
            fn (array $data): string => $aksi->handle($data['id_layanan'], $data['tanggal'], $data['id_reservasi'] ?? null),
        );
    }

    private function jalankanAksi(Request $request, callable $aksi): RedirectResponse
    {
        try {
            $data = $request->validate([
                'id_layanan' => ['required', 'integer', 'exists:layanan,id_layanan'],
                'tanggal' => ['required', 'date_format:Y-m-d'],
                'id_reservasi' => ['nullable', 'integer', 'min:1'],
            ], [
                'id_layanan.required' => 'Pilih layanan terlebih dahulu.',
                'id_layanan.exists' => 'Layanan yang dipilih tidak tersedia.',
                'tanggal.required' => 'Pilih tanggal kunjungan.',
                'tanggal.date_format' => 'Tanggal kunjungan tidak valid.',
                'id_reservasi.integer' => 'Konfirmasi pasien tidak valid. Muat ulang halaman.',
            ]);

            $pesan = $aksi($data);
        } catch (ValidationException $exception) {
            $pesan = collect($exception->errors())->flatten()->first()
                ?? 'Aksi tidak dapat dilakukan. Muat ulang halaman dan coba kembali.';

            return redirect()
                ->back()
                ->withErrors($exception->errors())
                ->withInput()
                ->with('error', $pesan);
        }

        return redirect()
            ->route('admin.antrean.index', [
                'id_layanan' => $data['id_layanan'],
                'tanggal' => $data['tanggal'],
            ])
            ->with('success', $pesan);
    }
}
