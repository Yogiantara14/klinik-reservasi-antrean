<?php

namespace App\Support;

use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Reservasi;
use Illuminate\Database\QueryException;

class NomorAntrean
{
    public function buat(JadwalPraktik $jadwal, string $tanggal): int
    {
        Layanan::query()
            ->whereKey($jadwal->id_layanan)
            ->lockForUpdate()
            ->firstOrFail();

        $nomorTerakhir = (int) Reservasi::query()
            ->where('id_layanan', $jadwal->id_layanan)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->max('nomor_antrean');

        return $nomorTerakhir + 1;
    }

    public function isKonflikNomor(QueryException $exception): bool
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
