<?php

namespace App\Actions;

use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Pasien;
use App\Models\Reservasi;
use App\Support\SlotJadwal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class CreateReservasi
{
    public function __construct(private SlotJadwal $slotJadwal) {}

    public function handle(Pasien $pasien, int $idJadwal, string $tanggal, string $jamKunjungan): Reservasi
    {
        Validator::make([
            'id_jadwal' => $idJadwal,
            'tanggal' => $tanggal,
            'jam_kunjungan' => $jamKunjungan,
        ], [
            'id_jadwal' => ['required', 'integer', 'exists:jadwal_praktik,id_jadwal'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_kunjungan' => ['required', 'string'],
        ], [
            'id_jadwal.exists' => 'Jadwal praktik yang dipilih tidak tersedia.',
            'tanggal.date_format' => 'Tanggal kunjungan tidak valid.',
            'jam_kunjungan.required' => 'Pilih satu slot jam kunjungan.',
        ])->validate();

        if (! $pasien->exists) {
            throw ValidationException::withMessages([
                'id_jadwal' => 'Data pasien untuk akun ini tidak tersedia.',
            ]);
        }

        $jadwal = JadwalPraktik::query()->findOrFail($idJadwal);
        $tanggalKunjungan = Carbon::createFromFormat('!Y-m-d', $tanggal, config('app.timezone'));
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][$tanggalKunjungan->dayOfWeekIso - 1];
        $hariIni = today();

        if ($tanggalKunjungan->lt($hariIni) || $tanggalKunjungan->gt($hariIni->copy()->addDays(config('antrean.jendela_hari')))) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal reservasi harus berada antara hari ini dan '.config('antrean.jendela_hari').' hari ke depan.',
            ]);
        }

        if ($hariPraktik !== $jadwal->hari_praktik) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal yang dipilih bukan hari praktik jadwal tersebut.',
            ]);
        }

        if ($tanggalKunjungan->isSameDay($hariIni)) {
            $jamSelesai = Carbon::parse($tanggal.' '.$jadwal->jam_selesai, config('app.timezone'));

            if (now()->greaterThanOrEqualTo($jamSelesai)) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Reservasi untuk jadwal hari ini hanya dapat dilakukan sebelum jam praktik berakhir.',
                ]);
            }
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                return DB::transaction(function () use ($pasien, $jadwal, $tanggal, $jamKunjungan): Reservasi {
                    Layanan::query()
                        ->whereKey($jadwal->id_layanan)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $jamNormal = $this->slotJadwal->normalisasiJam($jamKunjungan);

                    if ($jamNormal === null || ! $this->slotJadwal->jamValid($jadwal, $jamNormal)) {
                        throw ValidationException::withMessages([
                            'jam_kunjungan' => 'Jam kunjungan yang dipilih bukan slot yang valid untuk jadwal tersebut.',
                        ]);
                    }

                    if ($this->slotJadwal->sudahLewat($tanggal, $jamNormal)) {
                        throw ValidationException::withMessages([
                            'jam_kunjungan' => 'Slot '.$this->slotJadwal->labelJam($jamNormal).' sudah dimulai, silakan pilih slot lain.',
                        ]);
                    }

                    if ($this->slotJadwal->kuotaTersisa($jadwal, $tanggal, $jamNormal) <= 0) {
                        throw ValidationException::withMessages([
                            'jam_kunjungan' => 'Slot '.$this->slotJadwal->labelJam($jamNormal).' sudah penuh, silakan pilih slot lain.',
                        ]);
                    }

                    $sudahTerdaftar = Reservasi::query()
                        ->where('id_pasien', $pasien->id_pasien)
                        ->where('id_jadwal', $jadwal->id_jadwal)
                        ->whereDate('tanggal_kunjungan', $tanggal)
                        ->where('status', '!=', 'dibatalkan')
                        ->exists();

                    if ($sudahTerdaftar) {
                        throw ValidationException::withMessages([
                            'id_jadwal' => 'Anda sudah memiliki reservasi aktif pada jadwal dan tanggal tersebut.',
                        ]);
                    }

                    $nomorAntrean = (int) (Reservasi::query()
                        ->where('id_layanan', $jadwal->id_layanan)
                        ->whereDate('tanggal_kunjungan', $tanggal)
                        ->max('nomor_antrean') ?? 0) + 1;

                    return Reservasi::query()->create([
                        'id_pasien' => $pasien->id_pasien,
                        'id_jadwal' => $jadwal->id_jadwal,
                        'id_layanan' => $jadwal->id_layanan,
                        'tanggal_kunjungan' => $tanggal,
                        'jam_kunjungan' => $jamNormal,
                        'nomor_antrean' => $nomorAntrean,
                        'sumber_pendaftaran' => 'online',
                        'status' => 'menunggu',
                        'jumlah_dilewati' => 0,
                    ]);
                });
            } catch (QueryException $exception) {
                if ($attempt === 0 && $this->isQueueNumberConflict($exception)) {
                    continue;
                }

                throw $exception;
            }
        }

        throw new LogicException('Reservasi tidak dapat dibuat setelah percobaan ulang.');
    }

    private function isQueueNumberConflict(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            && (
                str_contains($message, 'reservasi_layanan_tanggal_nomor_unique')
                || str_contains($message, 'reservasi.id_layanan, reservasi.tanggal_kunjungan, reservasi.nomor_antrean')
            );
    }
}
