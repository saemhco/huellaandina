<?php

namespace App\Policies;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\User;

class CitaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Cita $cita): bool
    {
        return $user->esAdmin() || $cita->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Cita $cita): bool
    {
        return $this->view($user, $cita);
    }

    public function delete(User $user, Cita $cita): bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return $cita->user_id === $user->id && $cita->estado === EstadoCita::Pendiente;
    }
}
