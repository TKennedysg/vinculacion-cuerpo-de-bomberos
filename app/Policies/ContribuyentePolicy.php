<?php

namespace App\Policies;

use App\Models\Contribuyente;
use App\Models\User;

class ContribuyentePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, Contribuyente $contribuyente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Contribuyente $contribuyente): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Contribuyente $contribuyente): bool
    {
        return false;
    }

    public function restore(User $user, Contribuyente $contribuyente): bool
    {
        return false;
    }

    public function forceDelete(User $user, Contribuyente $contribuyente): bool
    {
        return false;
    }
}
