<?php

namespace App\Actions;

class PanggilBerikutnya extends AntreanHariIniAction
{
    public function handle(int $idLayanan, string $tanggal, ?int $idReservasi): string
    {
        return $this->dalamTransaksi($idLayanan, $tanggal, function () use ($idLayanan, $tanggal, $idReservasi): string {
            $berikutnya = $this->antreanAktif($idLayanan, $tanggal)
                ->lockForUpdate()
                ->first();

            if ($berikutnya !== null && $berikutnya->id_reservasi !== $idReservasi) {
                $this->pastikanPasienTeratas($berikutnya, $idReservasi);
            }

            if ($berikutnya === null && $idReservasi !== null) {
                $this->pastikanPasienTeratas(null, $idReservasi);
            }

            $sedangDilayani = $this->pasienSedangDilayani($idLayanan, $tanggal);
            if ($sedangDilayani !== null) {
                $sedangDilayani->update(['status' => 'selesai']);
            }

            if ($berikutnya === null) {
                return 'Tidak ada antrean berikutnya.';
            }

            return 'Pasien nomor '.$berikutnya->nomor_antrean.' dipanggil berikutnya.';
        });
    }
}
