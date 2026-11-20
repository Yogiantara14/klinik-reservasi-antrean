<?php

namespace App\Policies;

use App\Models\Reservasi;
use App\Models\User;

class ReservasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'pasien' && $user->pasien()->exists();
    }

    public function view(User $user, Reservasi $reservasi): bool
    {
        $idPasien = $user->pasien?->id_pasien;

        return $user->role === 'pasien'
            && $idPasien !== null
            && (int) $idPasien === (int) $reservasi->id_pasien;
    }

    public function create(User $user): bool
    {
        return $user->role === 'pasien' && $user->pasien()->exists();
    }

    public function cancel(User $user, Reservasi $reservasi): bool
    {
        return $this->view($user, $reservasi) && $reservasi->status === 'menunggu';
    }
}
