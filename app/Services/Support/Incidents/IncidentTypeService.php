<?php

namespace App\Services\Support\Incidents;

use App\Models\Support\Area;
use App\Models\Support\Guide;
use App\Models\Support\IncidentType;
use App\Models\User;
use App\Services\Support\Areas\AreaAccessService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IncidentTypeService
{
    public function __construct(
        protected AreaAccessService $access
    ) {}

    public function list(User $user): Collection
    {
        $areaIds = $this->access->areaIdsFor($user);

        return IncidentType::query()
            ->with(['area:id,name,code', 'guide:id,title'])
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * Áreas y guías que el usuario puede elegir en el formulario.
     */
    public function options(User $user): array
    {
        $areaIds = $this->access->areaIdsFor($user);

        $areas = Area::query()
            ->where('is_active', true)
            ->when($areaIds !== null, fn($q) => $q->whereIn('id', $areaIds))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $guides = Guide::query()
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->orderBy('title')
            ->get(['id', 'area_id', 'title', 'status']);

        return [
            'areas' => $areas,
            'guides' => $guides,
        ];
    }

    public function authorizeArea(User $user, int $areaId): void
    {
        abort_unless(
            $this->access->canAccess($user, $areaId),
            403,
            'No tienes acceso a esta área.'
        );
    }

    public function create(array $data, User $user): IncidentType
    {
        $this->authorizeArea($user, (int) $data['area_id']);

        $data = $this->prepare($data);
        $data['code'] = $this->uniqueCode($data['name']);

        return $this->load(IncidentType::create($data));
    }

    public function update(IncidentType $type, array $data, User $user): IncidentType
    {
        // Debe tener acceso al área actual y a la nueva (si la cambia)
        $this->authorizeArea($user, $type->area_id);
        $this->authorizeArea($user, (int) $data['area_id']);

        $type->update($this->prepare($data));

        return $this->load($type->fresh());
    }

    public function delete(IncidentType $type): void
    {
        // Un tipo con incidencias es parte del historial de auditoría: se desactiva, no se borra
        if ($type->incidents()->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Este tipo ya tiene incidencias registradas. Desactívalo en lugar de eliminarlo.',
            ]);
        }

        $type->delete();
    }

    private function load(IncidentType $type): IncidentType
    {
        return $type->load(['area:id,name,code', 'guide:id,title']);
    }

    private function prepare(array $data): array
    {
        $data['trigger_phrases'] = $this->cleanPhrases($data['trigger_phrases'] ?? []);

        if ($data['handling_mode'] === 'staff_only') {
            $data['guide_id'] = null;
        } else {
            $guide = isset($data['guide_id']) ? Guide::find($data['guide_id']) : null;

            if (! $guide || (int) $guide->area_id !== (int) $data['area_id']) {
                throw ValidationException::withMessages([
                    'guide_id' => 'La guía debe existir y pertenecer a la misma área.',
                ]);
            }
        }

        // Pedir la foto del DNI implica pedir identidad
        if (! empty($data['requires_photo'])) {
            $data['requires_identity'] = true;
        }

        return $data;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'tipo', 80, '');
        $code = $base;
        $suffix = 2;

        while (IncidentType::where('code', $code)->exists()) {
            $code = $base . '-' . $suffix++;
        }

        return $code;
    }

    private function cleanPhrases(array $phrases): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn($p) => trim((string) $p), $phrases),
            fn($p) => $p !== ''
        )));
    }
}
