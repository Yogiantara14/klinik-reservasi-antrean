<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveJadwalPraktikRequest;
use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPraktikController extends Controller
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'id_layanan' => ['nullable', 'integer', 'exists:layanan,id_layanan'],
            'id_dokter' => ['nullable', 'integer', 'exists:dokter,id_dokter'],
            'hari_praktik' => ['nullable', 'in:'.implode(',', self::HARI)],
        ], [
            'id_layanan.integer' => 'Pilihan layanan tidak valid.',
            'id_layanan.exists' => 'Layanan yang dipilih tidak ditemukan.',
            'id_dokter.integer' => 'Pilihan dokter tidak valid.',
            'id_dokter.exists' => 'Dokter yang dipilih tidak ditemukan.',
            'hari_praktik.in' => 'Hari praktik yang dipilih tidak valid.',
        ]);

        $jadwal = JadwalPraktik::query()
            ->with(['dokter', 'layanan'])
            ->when($filters['id_layanan'] ?? null, fn ($query, $id) => $query->where('id_layanan', $id))
            ->when($filters['id_dokter'] ?? null, fn ($query, $id) => $query->where('id_dokter', $id))
            ->when($filters['hari_praktik'] ?? null, fn ($query, $hari) => $query->where('hari_praktik', $hari))
            ->orderBy('hari_praktik')
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        $layananList = Layanan::query()->orderBy('nama_layanan')->get();
        $dokterList = Dokter::query()->orderBy('nama_dokter')->get();

        return view('admin.jadwal.index', compact('jadwal', 'layananList', 'dokterList', 'filters'));
    }

    public function create(): View
    {
        return view('admin.jadwal.create', $this->formOptions());
    }

    public function store(SaveJadwalPraktikRequest $request): RedirectResponse
    {
        JadwalPraktik::create($request->validated());

        return redirect()->route('admin.jadwal-praktik.index')->with('success', 'Jadwal praktik berhasil ditambahkan.');
    }

    public function edit(JadwalPraktik $jadwal): View
    {
        return view('admin.jadwal.edit', [
            ...$this->formOptions(),
            'jadwal' => $jadwal,
        ]);
    }

    public function update(SaveJadwalPraktikRequest $request, JadwalPraktik $jadwal): RedirectResponse
    {
        $jadwal->update($request->validated());

        return redirect()->route('admin.jadwal-praktik.index')->with('success', 'Jadwal praktik berhasil diperbarui.');
    }

    public function destroy(JadwalPraktik $jadwal): RedirectResponse
    {
        if ($jadwal->reservasi()->exists()) {
            return redirect()->route('admin.jadwal-praktik.index')
                ->with('error', 'Jadwal praktik tidak dapat dihapus karena sudah digunakan pada reservasi.');
        }

        $jadwal->delete();

        return redirect()->route('admin.jadwal-praktik.index')->with('success', 'Jadwal praktik berhasil dihapus.');
    }

    private function formOptions(): array
    {
        return [
            'dokterList' => Dokter::query()->orderBy('nama_dokter')->get(),
            'layananList' => Layanan::query()->orderBy('nama_layanan')->get(),
        ];
    }
}
