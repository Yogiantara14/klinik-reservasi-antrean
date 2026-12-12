<?php

namespace App\Support;

use App\Models\Reservasi;
use Illuminate\Support\Carbon;

class FormatJamKunjungan
{
    public static function format(Reservasi $reservasi): string
    {
        $jamMulai = Carbon::parse($reservasi->jam_kunjungan);

        if ($reservasi->sumber_pendaftaran === 'online') {
            $jamSelesai = $jamMulai->copy()->addMinutes(config('antrean.durasi_slot_menit'));

            return $jamMulai->format('H.i').'–'.$jamSelesai->format('H.i').' WITA';
        }

        return $jamMulai->format('H.i').' WITA';
    }
}
