<?php

namespace App\Support;

use App\Models\JadwalPraktik;
use App\Models\Reservasi;
use Illuminate\Support\Carbon;

class SlotJadwal
{
    public function daftar(JadwalPraktik $jadwal): array
    {
        $durasiSlot = config('antrean.durasi_slot_menit');
        $mulaiMenit = $this->menitDalamHari($jadwal->jam_mulai);
        $selesaiMenit = $this->menitDalamHari($jadwal->jam_selesai);
        $slots = [];

        for ($menit = $mulaiMenit; $menit + $durasiSlot <= $selesaiMenit; $menit += $durasiSlot) {
            $slots[] = sprintf('%02d:%02d:00', intdiv($menit, 60), $menit % 60);
        }

        return $slots;
    }

    public function untukTanggal(JadwalPraktik $jadwal, string $tanggal): array
    {
        $terpakaiPerSlot = Reservasi::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->where('sumber_pendaftaran', 'online')
            ->where('status', '!=', 'dibatalkan')
            ->selectRaw('jam_kunjungan, COUNT(*) AS jumlah_terpakai')
            ->groupBy('jam_kunjungan')
            ->get()
            ->mapWithKeys(fn (Reservasi $reservasi): array => [
                $this->normalisasiJam($reservasi->jam_kunjungan) => (int) $reservasi->jumlah_terpakai,
            ]);

        return collect($this->daftar($jadwal))
            ->map(function (string $jam) use ($jadwal, $tanggal, $terpakaiPerSlot): array {
                $kuotaTersisa = max(0, $jadwal->kuota_per_slot - ($terpakaiPerSlot[$jam] ?? 0));
                $lewat = $this->sudahLewat($tanggal, $jam);

                return [
                    'jam_kunjungan' => $jam,
                    'label' => $this->labelJam($jam),
                    'kuota_tersisa' => $kuotaTersisa,
                    'penuh' => $kuotaTersisa === 0,
                    'lewat' => $lewat,
                    'tidak_tersedia' => $kuotaTersisa === 0 || $lewat,
                ];
            })
            ->all();
    }

    public function kuotaTersisa(JadwalPraktik $jadwal, string $tanggal, string $jam): int
    {
        $terpakai = Reservasi::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->where('jam_kunjungan', $this->normalisasiJam($jam))
            ->where('sumber_pendaftaran', 'online')
            ->where('status', '!=', 'dibatalkan')
            ->count();

        return max(0, $jadwal->kuota_per_slot - $terpakai);
    }

    public function jamValid(JadwalPraktik $jadwal, string $jam): bool
    {
        $jam = $this->normalisasiJam($jam);

        return $jam !== null && in_array($jam, $this->daftar($jadwal), true);
    }

    public function jamWalkIn(JadwalPraktik $jadwal): ?string
    {
        $timezone = 'Asia/Makassar';
        $sekarang = now()->setTimezone($timezone);
        $mulaiMenit = $this->menitDalamHari($jadwal->jam_mulai);
        $selesaiMenit = $this->menitDalamHari($jadwal->jam_selesai);
        $sekarangMenit = ($sekarang->hour * 60) + $sekarang->minute;

        if ($sekarangMenit >= $selesaiMenit) {
            return null;
        }

        if ($sekarangMenit < $mulaiMenit) {
            return $this->daftar($jadwal)[0] ?? null;
        }

        $durasiSlot = config('antrean.durasi_slot_menit');
        $slotMemuatWaktu = null;

        foreach ($this->daftar($jadwal) as $slot) {
            $slotMenit = $this->menitDalamHari($slot);
            if ($slotMenit <= $sekarangMenit && $sekarangMenit < $slotMenit + $durasiSlot) {
                $slotMemuatWaktu = $slot;
                break;
            }
        }

        return $slotMemuatWaktu;
    }

    public function sudahLewat(string $tanggal, string $jam): bool
    {
        $jam = $this->normalisasiJam($jam);

        if ($jam === null || ! Carbon::parse($tanggal, config('app.timezone'))->isToday()) {
            return false;
        }

        return Carbon::parse($tanggal.' '.$jam, config('app.timezone'))->lessThanOrEqualTo(now());
    }

    public function durasiJadwalValid(string $mulai, string $selesai): bool
    {
        return ($this->menitDalamHari($selesai) - $this->menitDalamHari($mulai))
            % config('antrean.durasi_slot_menit') === 0;
    }

    public function labelJam(string $jam): string
    {
        $jam = $this->normalisasiJam($jam);

        return $jam === null ? $jam : Carbon::parse($jam)->format('H.i');
    }

    private function menitDalamHari(string $jam): int
    {
        $waktu = Carbon::parse($jam);

        return ($waktu->hour * 60) + $waktu->minute;
    }

    public function normalisasiJam(string $jam): ?string
    {
        if (! preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $jam, $bagian)) {
            return null;
        }

        $jam = (int) $bagian[1];
        $menit = (int) $bagian[2];
        $detik = isset($bagian[3]) ? (int) $bagian[3] : 0;

        if ($jam > 23 || $menit > 59 || $detik !== 0) {
            return null;
        }

        return sprintf('%02d:%02d:00', $jam, $menit);
    }
}
