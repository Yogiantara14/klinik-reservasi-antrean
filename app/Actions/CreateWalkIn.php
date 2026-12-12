<?php

namespace App\Actions;

use App\Models\JadwalPraktik;
use App\Models\Pasien;
use App\Models\Reservasi;
use App\Support\NomorAntrean;
use App\Support\SlotJadwal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class CreateWalkIn
{
    public function __construct(
        private SlotJadwal $slotJadwal,
        private NomorAntrean $nomorAntrean,
    ) {}

    public function handle(Pasien $pasien, int $idJadwal): Reservasi
    {
        if (! $pasien->exists) {
            throw ValidationException::withMessages([
                'nik' => 'Data pasien untuk pendaftaran walk-in tidak tersedia.',
            ]);
        }

        $sekarang = Carbon::now('Asia/Makassar');
        $hariIni = $sekarang->toDateString();
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][$sekarang->dayOfWeekIso - 1];

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                return DB::transaction(function () use ($pasien, $idJadwal, $hariIni, $hariPraktik, $sekarang): Reservasi {
                    $jadwal = JadwalPraktik::query()
                        ->whereKey($idJadwal)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($jadwal->hari_praktik !== $hariPraktik) {
                        throw ValidationException::withMessages([
                            'id_jadwal' => 'Jadwal yang dipilih bukan jadwal praktik hari ini.',
                        ]);
                    }

                    $jamWalkIn = $this->slotJadwal->jamWalkIn($jadwal, $sekarang);
                    if ($jamWalkIn === null) {
                        throw ValidationException::withMessages([
                            'id_jadwal' => 'Pendaftaran ditolak karena waktu praktik jadwal ini sudah selesai.',
                        ]);
                    }

                    $sudahTerdaftar = Reservasi::query()
                        ->where('id_pasien', $pasien->id_pasien)
                        ->where('id_jadwal', $jadwal->id_jadwal)
                        ->whereDate('tanggal_kunjungan', $hariIni)
                        ->where('status', '!=', 'dibatalkan')
                        ->exists();

                    if ($sudahTerdaftar) {
                        throw ValidationException::withMessages([
                            'id_jadwal' => 'Pasien sudah memiliki reservasi aktif pada jadwal dan tanggal ini.',
                        ]);
                    }

                    $nomorAntrean = $this->nomorAntrean->buat($jadwal, $hariIni);

                    return Reservasi::query()->create([
                        'id_pasien' => $pasien->id_pasien,
                        'id_jadwal' => $jadwal->id_jadwal,
                        'id_layanan' => $jadwal->id_layanan,
                        'tanggal_kunjungan' => $hariIni,
                        'jam_kunjungan' => $jamWalkIn,
                        'nomor_antrean' => $nomorAntrean,
                        'sumber_pendaftaran' => 'walk_in',
                        'status' => 'menunggu',
                        'jumlah_dilewati' => 0,
                    ]);
                });
            } catch (QueryException $exception) {
                if ($attempt === 0 && $this->nomorAntrean->isKonflikNomor($exception)) {
                    continue;
                }

                throw $exception;
            }
        }

        throw new LogicException('Pendaftaran walk-in tidak dapat dibuat setelah percobaan ulang.');
    }
}
