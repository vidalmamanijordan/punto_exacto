<?php

namespace App\Services\Support\Areas;

use App\Models\Support\Area;
use App\Models\User;

class AreaAccessService
{
    public const GLOBAL_ROLE = 'Administrador General';
    /**
     * El Administrador General ve todas las áreas.
     */
    public function isGlobal(User $user): bool
    {
        return $user->hasRole(self::GLOBAL_ROLE);
    }

    /**
     * null  = sin restricción (ve todo)
     * array = IDs de las áreas a las que pertenece el usuario
     */
    public function areaIdsFor(User $user): ?array
    {
        if ($this->isGlobal($user)) {
            return null;
        }

        return Area::query()
            ->whereHas('users', fn($q) => $q->where('users.id', $user->id))
            ->pluck('id')
            ->all();
    }

    public function canAccess(User $user, int $areaId): bool
    {
        $ids = $this->areaIdsFor($user);

        return $ids === null || in_array($areaId, $ids, true);
    }
}
