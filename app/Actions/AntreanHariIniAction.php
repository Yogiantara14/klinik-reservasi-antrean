<?php

namespace App\Actions;

use App\Models\Layanan;
use App\Models\Reservasi;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class AntreanHariIniAction
{
    protected function dalamTransaksi(int $idLayanan, string $tanggal, Closure $aksi): mixed
    {
        return DB::transaction(function () use ($idLayanan, $tanggal, $aksi): mixed {
            $layanan = Layanan::query()->whereKey($idLayanan)->lockForUpdate()->first();

            if ($layanan === null) {
                throw ValidationException::withMessages([
                    'id_layanan' => 'Layanan yang dipilih tidak tersedia.',
                ]);
            }

            if ($tanggal !== now('Asia/Makassar')->toDateString()) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Aksi antrean hanya dapat dilakukan untuk tanggal hari ini.',
                ]);
            }

            return $aksi($layanan);
        });
    }

    protected function antreanAktif(int $idLayanan, string $tanggal): Builder
    {
        return Reservasi::query()
            ->where('id_layanan', $idLayanan)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->antreanAktif()
            ->urutanPanggil();
    }

    protected function pasienSedangDilayani(int $idLayanan, string $tanggal): ?Reservasi
    {
        return Reservasi::query()
            ->where('id_layanan', $idLayanan)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->where('status', 'sedang_dilayani')
            ->orderBy('nomor_antrean')
            ->lockForUpdate()
            ->first();
    }

    protected function pastikanPasienTeratas(?Reservasi $teratas, ?int $idReservasi): Reservasi
    {
        if ($teratas === null || $idReservasi === null || $teratas->id_reservasi !== $idReservasi) {
            throw ValidationException::withMessages([
                'id_reservasi' => 'Antrean telah berubah. Muat ulang halaman dan pilih pasien teratas yang terbaru.',
            ]);
        }

        return $teratas;
    }

    protected function pastikanTidakAdaPasienDilayani(int $idLayanan, string $tanggal): void
    {
        if ($this->pasienSedangDilayani($idLayanan, $tanggal) !== null) {
            throw ValidationException::withMessages([
                'antrean' => 'Masih ada pasien yang sedang dilayani. Tekan Panggil Berikutnya atau Selesai Dilayani lebih dahulu.',
            ]);
        }
    }
}
