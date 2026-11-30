<?php

namespace App\Policies;

use App\Models\RegistroIncidente;
use App\Models\User;

/**
 * Política de la bitácora de incidentes (RF-08 · RN-21).
 *
 * La tabla es append-only: la aplicación solo inserta y consulta; se prohíbe
 * explícitamente crear entradas por esta vía, modificarlas o eliminarlas.
 */
class RegistroIncidentePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdmin();
    }

    public function view(User $user, RegistroIncidente $incidente): bool
    {
        return $user->esAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RegistroIncidente $incidente): bool
    {
        return false;
    }

    public function delete(User $user, RegistroIncidente $incidente): bool
    {
        return false;
    }
}
