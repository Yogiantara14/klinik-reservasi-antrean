<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends Model
{
    protected $table = 'dokter';

    protected $primaryKey = 'id_dokter';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'nama_dokter',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jadwalPraktik(): HasMany
    {
        return $this->hasMany(JadwalPraktik::class, 'id_dokter', 'id_dokter');
    }
}
