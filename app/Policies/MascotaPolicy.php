<?php

namespace App\Policies;

use App\Models\Mascota;
use App\Models\User;

class MascotaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Mascota $mascota): bool
    {
        return $user->esAdmin() || $mascota->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Mascota $mascota): bool
    {
        return $this->view($user, $mascota);
    }

    public function delete(User $user, Mascota $mascota): bool
    {
        return $this->view($user, $mascota);
    }
}
