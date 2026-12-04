<?php

namespace App\Policies;

use App\Models\PermisoFuncionamiento;
use App\Models\User;

/**
 * Módulo 5 · Santiago. Los permisos son documentos de tesorería: se emiten y se anulan, nunca se editan ni se borran.
 */
class PermisoFuncionamientoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, PermisoFuncionamiento $permiso): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function update(User $user, PermisoFuncionamiento $permiso): bool
    {
        return false;
    }

    /**
     * RF-28. TODO(regla-pendiente): confirmar con el Cuerpo de Bomberos quién puede anular; por ahora solo el administrador.
     */
    public function anular(User $user, PermisoFuncionamiento $permiso): bool
    {
        return $user->esAdministrador() && $permiso->comprobante?->estado === 'A';
    }

    public function delete(User $user, PermisoFuncionamiento $permiso): bool
    {
        return false;
    }

    public function restore(User $user, PermisoFuncionamiento $permiso): bool
    {
        return false;
    }

    public function forceDelete(User $user, PermisoFuncionamiento $permiso): bool
    {
        return false;
    }
}
