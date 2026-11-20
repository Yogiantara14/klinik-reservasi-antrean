<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Reservasi extends Model
{
    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    public $timestamps = false;

    protected $casts = [
        'tanggal_kunjungan' => 'date:Y-m-d',
        'jam_kunjungan' => 'string',
        'nomor_antrean' => 'integer',
        'jumlah_dilewati' => 'integer',
    ];

    protected $fillable = [
        'id_pasien',
        'id_jadwal',
        'id_layanan',
        'tanggal_kunjungan',
        'jam_kunjungan',
        'nomor_antrean',
        'sumber_pendaftaran',
        'status',
        'jumlah_dilewati',
    ];

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien');
    }

    public function jadwalPraktik(): BelongsTo
    {
        return $this->belongsTo(JadwalPraktik::class, 'id_jadwal', 'id_jadwal');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['menunggu', 'dilewati', 'sedang_dilayani']);
    }

    public function scopeAntreanAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['menunggu', 'dilewati']);
    }

    public function scopeUrutanPanggil(Builder $query): Builder
    {
        return $query
            ->orderByRaw($this->urutanEfektifSql($query), [config('antrean.durasi_slot_menit')])
            ->orderBy('jumlah_dilewati')
            ->orderBy('nomor_antrean');
    }

    public function scopeSebelumDalamAntrean(Builder $query, Reservasi $target): Builder
    {
        $urutanEfektifSql = $this->urutanEfektifSql($query);
        $durasiSlot = config('antrean.durasi_slot_menit');

        return $query->where(function (Builder $query) use ($urutanEfektifSql, $durasiSlot, $target): void {
            $query->whereRaw(
                $urutanEfektifSql.' < ?',
                [$durasiSlot, $target->urutan_efektif],
            )->orWhere(function (Builder $query) use ($urutanEfektifSql, $durasiSlot, $target): void {
                $query->whereRaw(
                    $urutanEfektifSql.' = ?',
                    [$durasiSlot, $target->urutan_efektif],
                )->where(function (Builder $query) use ($target): void {
                    $query->where('jumlah_dilewati', '<', $target->jumlah_dilewati)
                        ->orWhere(function (Builder $query) use ($target): void {
                            $query->where('jumlah_dilewati', $target->jumlah_dilewati)
                                ->where('nomor_antrean', '<', $target->nomor_antrean);
                        });
                });
            });
        });
    }

    public function getUrutanEfektifAttribute(): int
    {
        $waktu = Carbon::parse($this->jam_kunjungan);

        return ($waktu->hour * 60) + $waktu->minute
            + ($this->jumlah_dilewati * config('antrean.durasi_slot_menit'));
    }

    private function urutanEfektifSql(Builder $query): string
    {
        $waktuDalamMenit = $query->getConnection()->getDriverName() === 'sqlite'
            ? '(CAST(substr(jam_kunjungan, 1, 2) AS INTEGER) * 60 + CAST(substr(jam_kunjungan, 4, 2) AS INTEGER))'
            : '(HOUR(jam_kunjungan) * 60 + MINUTE(jam_kunjungan))';

        return $waktuDalamMenit.' + (jumlah_dilewati * ?)';
    }
}
