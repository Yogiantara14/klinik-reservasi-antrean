<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password_hash',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function passwordHash(): Attribute
    {
        return Attribute::make(
            set: fn (string $password): string => Hash::isHashed($password) ? $password : Hash::make($password),
        );
    }

    protected function namaTampil(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->role) {
            'admin' => $this->username,
            'pasien' => $this->pasien?->nama_lengkap ?? $this->username,
            'dokter' => $this->dokter?->nama_dokter ?? $this->username,
            default => $this->username,
        });
    }

    public function pasien(): HasOne
    {
        return $this->hasOne(Pasien::class, 'id_user', 'id_user');
    }

    public function dokter(): HasOne
    {
        return $this->hasOne(Dokter::class, 'id_user', 'id_user');
    }
}
