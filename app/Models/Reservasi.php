<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservasi extends Model
{
    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    public $timestamps = false;

    protected $fillable = [
        'id_pasien',
        'id_jadwal',
        'id_layanan',
        'tanggal_kunjungan',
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
}
