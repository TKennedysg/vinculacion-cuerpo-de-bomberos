<?php

namespace App\Policies;

use App\Models\Comprobante;
use App\Models\User;

class ComprobantePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esRecaudador();
    }

    public function view(User $user, Comprobante $comprobante): bool
    {
        return $this->viewAny($user);
    }

    public function anular(User $user, Comprobante $comprobante): bool
    {
        return $comprobante->estado === 'A' && $this->puedeAnular($user);
    }

    private function puedeAnular(User $user): bool
    {
        // TODO(regla-pendiente): confirmar qué perfiles pueden anular comprobantes.
        return $user->esAdministrador();
    }
}
