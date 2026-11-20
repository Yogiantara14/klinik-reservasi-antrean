<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pasien extends Model
{
    protected $table = 'pasien';

    protected $primaryKey = 'id_pasien';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'nama_lengkap',
        'nik',
        'no_whatsapp',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_pasien', 'id_pasien');
    }
}
