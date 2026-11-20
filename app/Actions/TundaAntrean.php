<?php

namespace App\Actions;

class TundaAntrean extends AntreanHariIniAction
{
    public function handle(int $idLayanan, string $tanggal, ?int $idReservasi): string
    {
        return $this->dalamTransaksi($idLayanan, $tanggal, function () use ($idLayanan, $tanggal, $idReservasi): string {
            $pasien = $this->pastikanPasienTeratas(
                $this->antreanAktif($idLayanan, $tanggal)->lockForUpdate()->first(),
                $idReservasi,
            );
            $this->pastikanTidakAdaPasienDilayani($idLayanan, $tanggal);

            $pasien->update([
                'status' => 'dilewati',
                'jumlah_dilewati' => $pasien->jumlah_dilewati + 1,
            ]);

            return 'Pasien nomor '.$pasien->nomor_antrean.' ditunda dan akan dipanggil kembali sesuai urutan antrean.';
        });
    }
}
