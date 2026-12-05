<?php

namespace App\Policies;

use App\Models\Predio;
use App\Models\User;

class PredioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, Predio $predio): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Predio $predio): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Predio $predio): bool
    {
        return false;
    }

    public function restore(User $user, Predio $predio): bool
    {
        return false;
    }

    public function forceDelete(User $user, Predio $predio): bool
    {
        return false;
    }
}
