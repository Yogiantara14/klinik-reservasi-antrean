<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    protected $table = 'layanan';

    protected $primaryKey = 'id_layanan';

    public $timestamps = false;

    protected $fillable = [
        'nama_layanan',
    ];

    public function jadwalPraktik(): HasMany
    {
        return $this->hasMany(JadwalPraktik::class, 'id_layanan', 'id_layanan');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_layanan', 'id_layanan');
    }
}
