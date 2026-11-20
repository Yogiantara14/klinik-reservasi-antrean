<?php

namespace App\Actions;

use Illuminate\Validation\ValidationException;

class SelesaikanAntrean extends AntreanHariIniAction
{
    public function handle(int $idLayanan, string $tanggal, ?int $idReservasi): string
    {
        return $this->dalamTransaksi($idLayanan, $tanggal, function () use ($idLayanan, $tanggal, $idReservasi): string {
            $sedangDilayani = $this->pasienSedangDilayani($idLayanan, $tanggal);

            if ($sedangDilayani === null || $idReservasi === null || $sedangDilayani->id_reservasi !== $idReservasi) {
                throw ValidationException::withMessages([
                    'id_reservasi' => 'Pasien yang sedang dilayani telah berubah. Muat ulang halaman sebelum menyelesaikan layanan.',
                ]);
            }

            $sedangDilayani->update(['status' => 'selesai']);

            return 'Pasien nomor '.$sedangDilayani->nomor_antrean.' selesai dilayani.';
        });
    }
}
