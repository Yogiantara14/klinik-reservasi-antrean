<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPraktik extends Model
{
    protected $table = 'jadwal_praktik';

    protected $primaryKey = 'id_jadwal';

    public $timestamps = false;

    protected $fillable = [
        'id_dokter',
        'id_layanan',
        'hari_praktik',
        'jam_mulai',
        'jam_selesai',
        'kuota_harian',
    ];

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'id_dokter', 'id_dokter');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_jadwal', 'id_jadwal');
    }
}
