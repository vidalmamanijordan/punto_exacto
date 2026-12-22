<?php

namespace App\Services\Support\Incidents;

use App\Models\Support\Incident;
use App\Models\Support\IncidentEvent;
use App\Models\User;
use App\Services\Support\Areas\AreaAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class IncidentService
{
    private const FINAL_STATUSES = [
        Incident::STATUS_RESOLVED,
        Incident::STATUS_CLOSED,
        Incident::STATUS_UNCONFIRMED,
    ];

    public function __construct(
        protected AreaAccessService $access
    ) {}

    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $areaIds = $this->access->areaIdsFor($user);
        $search = trim((string) ($filters['q'] ?? ''));

        return Incident::query()
            ->with(['type:id,name,handling_mode', 'area:id,name', 'assignee:id,name', 'person'])
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->when(! empty($filters['status']), fn($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['resolved_by']), fn($q) => $q->where('resolved_by', $filters['resolved_by']))
            ->when(! empty($filters['area_id']), fn($q) => $q->where('area_id', $filters['area_id']))
            ->when(! empty($filters['mine']), fn($q) => $q->where('assigned_to', $user->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('code', 'ILIKE', "%{$search}%")
                        ->orWhere('subject', 'ILIKE', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15);
    }

    public function authorizeArea(User $user, int $areaId): void
    {
        abort_unless(
            $this->access->canAccess($user, $areaId),
            403,
            'No tienes acceso a esta área.'
        );
    }

    /**
     * Incidencia con su historial completo y el nombre de quien hizo cada acción.
     */
    public function detail(Incident $incident, User $user): Incident
    {
        $this->authorizeArea($user, $incident->area_id);

        $incident->load([
            'type:id,name,handling_mode',
            'area:id,name',
            'assignee:id,name',
            'person',
            'events',
        ]);

        $userIds = $incident->events
            ->where('actor_type', 'user')
            ->pluck('actor_id')
            ->filter()
            ->unique();

        $names = User::whereIn('id', $userIds)->pluck('name', 'id');

        foreach ($incident->events as $event) {
            $event->actor_name = match ($event->actor_type) {
                'user' => $names[$event->actor_id] ?? 'Personal',
                'ai' => 'Asistente',
                'member' => 'Solicitante',
                default => 'Sistema',
            };
        }

        return $incident;
    }

    /**
     * Foto del DNI de la incidencia. Cada consulta queda registrada en la bitácora.
     */
    public function photo(Incident $incident, User $user): Response
    {
        $this->authorizeArea($user, $incident->area_id);

        $path = $incident->dni_photo_path;

        abort_if(
            ! $path || ! Storage::disk('local')->exists($path),
            404,
            'Esta incidencia no tiene foto de DNI.'
        );

        // Auditoría: quién la vio y cuándo
        $this->log($incident, IncidentEvent::TYPE_PHOTO_VIEWED, $user, 'Foto del DNI consultada');

        return Storage::disk('local')->response($path, 'dni', [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Personal del área de la incidencia, para el selector de responsable.
     */
    public function assignees(Incident $incident, User $user)
    {
        $this->authorizeArea($user, $incident->area_id);

        return $incident->area
            ->users()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name']);
    }

    public function reply(Incident $incident, string $body, User $user): Incident
    {
        $this->authorizeArea($user, $incident->area_id);
        $this->ensureActive($incident);

        DB::transaction(function () use ($incident, $body, $user) {
            if ($incident->assigned_to === null) {
                $incident->assigned_to = $user->id;

                $this->log($incident, IncidentEvent::TYPE_ASSIGNED, $user, null, [
                    'assigned_to' => $user->id,
                    'auto' => true,
                ]);
            }

            $this->log($incident, IncidentEvent::TYPE_STAFF_REPLY, $user, $body);

            if (in_array($incident->status, [Incident::STATUS_OPEN, Incident::STATUS_AWAITING_USER], true)) {
                $this->changeTo($incident, Incident::STATUS_IN_PROGRESS, $user);
            }

            $incident->save();
        });

        return $this->detail($incident->fresh(), $user);
    }

    public function assign(Incident $incident, int $assigneeId, User $user): Incident
    {
        $this->authorizeArea($user, $incident->area_id);
        $this->ensureActive($incident);

        $assignee = User::findOrFail($assigneeId);

        // El responsable también debe tener acceso al área de la incidencia
        if (! $this->access->canAccess($assignee, $incident->area_id)) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Esa persona no pertenece al área de la incidencia.',
            ]);
        }

        DB::transaction(function () use ($incident, $assignee, $user) {
            $incident->assigned_to = $assignee->id;
            $incident->save();

            $this->log($incident, IncidentEvent::TYPE_ASSIGNED, $user, null, [
                'assigned_to' => $assignee->id,
                'assigned_name' => $assignee->name,
            ]);
        });

        return $this->detail($incident->fresh(), $user);
    }

    public function changeStatus(Incident $incident, string $status, ?string $note, User $user): Incident
    {
        $this->authorizeArea($user, $incident->area_id);
        $this->ensureActive($incident);

        if (
            $status === Incident::STATUS_IN_PROGRESS
            && ! in_array($incident->status, [Incident::STATUS_OPEN, Incident::STATUS_AWAITING_USER], true)
        ) {
            throw ValidationException::withMessages([
                'status' => 'La incidencia ya está en curso.',
            ]);
        }

        DB::transaction(function () use ($incident, $status, $note, $user) {
            if ($status === Incident::STATUS_CLOSED) {
                $from = $incident->status;

                $incident->status = Incident::STATUS_CLOSED;
                $incident->resolved_by = Incident::RESOLVED_BY_STAFF;
                $incident->resolved_at = now();
                $incident->closed_at = now();

                $this->log($incident, IncidentEvent::TYPE_CLOSED, $user, $note, [
                    'from' => $from,
                    'to' => Incident::STATUS_CLOSED,
                ]);
            } else {
                $this->changeTo($incident, $status, $user);
            }

            $incident->save();
        });

        return $this->detail($incident->fresh(), $user);
    }

    private function changeTo(Incident $incident, string $status, User $user): void
    {
        $from = $incident->status;
        $incident->status = $status;

        $this->log($incident, IncidentEvent::TYPE_STATUS_CHANGED, $user, null, [
            'from' => $from,
            'to' => $status,
        ]);
    }

    private function ensureActive(Incident $incident): void
    {
        if (in_array($incident->status, self::FINAL_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Esta incidencia ya está finalizada.',
            ]);
        }
    }

    private function log(Incident $incident, string $type, User $user, ?string $body = null, array $meta = []): void
    {
        $incident->events()->create([
            'type' => $type,
            'actor_type' => 'user',
            'actor_id' => $user->id,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }
}
