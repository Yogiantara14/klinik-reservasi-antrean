<?php

namespace App\Actions;

class KonfirmasiKehadiranAntrean extends AntreanHariIniAction
{
    public function handle(int $idLayanan, string $tanggal, ?int $idReservasi): string
    {
        return $this->dalamTransaksi($idLayanan, $tanggal, function () use ($idLayanan, $tanggal, $idReservasi): string {
            $pasien = $this->pastikanPasienTeratas(
                $this->antreanAktif($idLayanan, $tanggal)->lockForUpdate()->first(),
                $idReservasi,
            );
            $this->pastikanTidakAdaPasienDilayani($idLayanan, $tanggal);

            $pasien->update(['status' => 'sedang_dilayani']);

            return 'Pasien nomor '.$pasien->nomor_antrean.' hadir dan sedang dilayani.';
        });
    }
}
