<?php

namespace App\Policies;

use App\Models\ArqueoCaja;
use App\Models\User;

/**
 * Módulo 5 · Santiago. RF-39: el recaudador registra y ve sus arqueos; el administrador ve todos.
 * Un arqueo registrado no se edita ni se borra.
 */
class ArqueoCajaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, ArqueoCaja $arqueo): bool
    {
        return $user->esAdministrador() || (int) $arqueo->usuario_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function update(User $user, ArqueoCaja $arqueo): bool
    {
        return false;
    }

    public function delete(User $user, ArqueoCaja $arqueo): bool
    {
        return false;
    }

    public function restore(User $user, ArqueoCaja $arqueo): bool
    {
        return false;
    }

    public function forceDelete(User $user, ArqueoCaja $arqueo): bool
    {
        return false;
    }
}
