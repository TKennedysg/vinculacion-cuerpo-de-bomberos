<?php

namespace App\Policies;

use App\Models\Establecimiento;
use App\Models\User;

class EstablecimientoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, Establecimiento $establecimiento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Establecimiento $establecimiento): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Establecimiento $establecimiento): bool
    {
        return false;
    }

    public function restore(User $user, Establecimiento $establecimiento): bool
    {
        return false;
    }

    public function forceDelete(User $user, Establecimiento $establecimiento): bool
    {
        return false;
    }
}
