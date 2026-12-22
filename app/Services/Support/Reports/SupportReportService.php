<?php

namespace App\Services\Support\Reports;

use Illuminate\Support\Facades\DB;
use App\Models\Support\Area;
use App\Models\Support\IncidentType;
use App\Models\Support\Incident;
use App\Models\User;
use App\Services\Support\Areas\AreaAccessService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class SupportReportService
{
    // Las fechas del filtro se interpretan en hora de Bogotá,
    // porque la base guarda en UTC.
    private const TZ = 'America/Bogota';

    public function __construct(protected AreaAccessService $areas) {}

    /**
     * Resumen de incidencias del periodo.
     * $filters: from (Y-m-d), to (Y-m-d), area_id
     */
    public function summary(User $user, array $filters = []): array
    {
        $row = $this->base($user, $filters)
            ->toBase()
            ->selectRaw("
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE status = 'open') AS open,
                COUNT(*) FILTER (WHERE status = 'awaiting_user') AS awaiting_user,
                COUNT(*) FILTER (WHERE status = 'in_progress') AS in_progress,
                COUNT(*) FILTER (WHERE status = 'resolved') AS resolved,
                COUNT(*) FILTER (WHERE status = 'closed') AS closed,
                COUNT(*) FILTER (WHERE status = 'unconfirmed') AS unconfirmed,
                COUNT(*) FILTER (WHERE resolved_by = 'ai') AS resolved_by_ai,
                COUNT(*) FILTER (WHERE resolved_by = 'staff') AS resolved_by_staff,
                COUNT(*) FILTER (WHERE escalated_at IS NOT NULL) AS escalated
            ")
            ->first();

        $total = (int) $row->total;
        $ai = (int) $row->resolved_by_ai;
        $staff = (int) $row->resolved_by_staff;
        $unconfirmed = (int) $row->unconfirmed;

        return [
            'total' => $total,
            'by_status' => [
                'open' => (int) $row->open,
                'awaiting_user' => (int) $row->awaiting_user,
                'in_progress' => (int) $row->in_progress,
                'resolved' => (int) $row->resolved,
                'closed' => (int) $row->closed,
                'unconfirmed' => $unconfirmed,
            ],
            'resolution' => [
                'by_ai' => $ai,
                'by_staff' => $staff,
                'unconfirmed' => $unconfirmed,
                'pending' => (int) $row->open + (int) $row->awaiting_user + (int) $row->in_progress,
                'escalated' => (int) $row->escalated,
            ],
            'rates' => [
                // % sobre el total de incidencias del periodo
                'ai' => $this->pct($ai, $total),
                'staff' => $this->pct($staff, $total),
                'unconfirmed' => $this->pct($unconfirmed, $total),
            ],
            'times' => $this->times($user, $filters),
        ];
    }

    /**
     * Desglose por área y por tipo de incidencia.
     */
    public function breakdown(User $user, array $filters = []): array
    {
        return [
            'by_area' => $this->grouped($user, $filters, 'area_id', Area::class),
            'by_type' => $this->grouped($user, $filters, 'incident_type_id', IncidentType::class),
        ];
    }

    protected function grouped(User $user, array $filters, string $column, string $model): array
    {
        $rows = $this->base($user, $filters)
            ->toBase()
            ->selectRaw("
                {$column} AS group_id,
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE resolved_by = 'ai') AS by_ai,
                COUNT(*) FILTER (WHERE resolved_by = 'staff') AS by_staff,
                COUNT(*) FILTER (WHERE status = 'unconfirmed') AS unconfirmed,
                COUNT(*) FILTER (WHERE status IN ('open','awaiting_user','in_progress')) AS pending
            ")
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();

        $names = $model::whereIn('id', $rows->pluck('group_id'))->pluck('name', 'id');

        return $rows->map(function ($r) use ($names) {
            $total = (int) $r->total;
            $ai = (int) $r->by_ai;

            return [
                'id'          => (int) $r->group_id,
                'name'        => $names[$r->group_id] ?? 'Eliminado',
                'total'       => $total,
                'by_ai'       => $ai,
                'by_staff'    => (int) $r->by_staff,
                'unconfirmed' => (int) $r->unconfirmed,
                'pending'     => (int) $r->pending,
                'ai_rate'     => $this->pct($ai, $total),
            ];
        })->values()->all();
    }

    /**
     * Tiempos promedio en minutos.
     * - first_response: creación → primera respuesta del personal
     * - resolution: creación → cierre, separado por quién resolvió
     */
    protected function times(User $user, array $filters): array
    {
        // Primera respuesta del personal por incidencia
        $firstReplies = DB::table('incident_events as e')
            ->joinSub(
                $this->base($user, $filters)->select('id', 'created_at'),
                'i',
                'i.id',
                '=',
                'e.incident_id'
            )
            ->where('e.type', 'staff_reply')
            ->groupBy('i.id', 'i.created_at')
            ->selectRaw('EXTRACT(EPOCH FROM (MIN(e.created_at) - i.created_at)) AS secs');

        $first = DB::query()
            ->fromSub($firstReplies, 't')
            ->selectRaw('AVG(secs) AS avg_secs, COUNT(*) AS n')
            ->first();

        // Tiempo hasta la resolución
        $res = $this->base($user, $filters)
            ->toBase()
            ->whereNotNull('resolved_by')
            ->selectRaw("
                AVG(EXTRACT(EPOCH FROM (COALESCE(closed_at, resolved_at) - created_at)))
                    FILTER (WHERE resolved_by = 'ai') AS ai_secs,
                AVG(EXTRACT(EPOCH FROM (COALESCE(closed_at, resolved_at) - created_at)))
                    FILTER (WHERE resolved_by = 'staff') AS staff_secs
            ")
            ->first();

        return [
            'first_response_minutes' => $this->minutes($first->avg_secs),
            'first_response_count'   => (int) $first->n,
            'resolution_ai_minutes'    => $this->minutes($res->ai_secs),
            'resolution_staff_minutes' => $this->minutes($res->staff_secs),
        ];
    }

    protected function minutes($seconds): ?float
    {
        return $seconds === null ? null : round(((float) $seconds) / 60, 1);
    }

    /**
     * Consulta base: periodo + área + alcance por áreas del usuario.
     */
    protected function base(User $user, array $filters): Builder
    {
        $query = Incident::query();

        $areaIds = $this->areas->areaIdsFor($user); // null = sin restricción
        if ($areaIds !== null) {
            $query->whereIn('area_id', $areaIds);
        }

        if (!empty($filters['area_id'])) {
            $query->where('area_id', (int) $filters['area_id']);
        }

        if (!empty($filters['from'])) {
            $query->where(
                'created_at',
                '>=',
                Carbon::parse($filters['from'], self::TZ)->startOfDay()->utc()
            );
        }

        if (!empty($filters['to'])) {
            $query->where(
                'created_at',
                '<=',
                Carbon::parse($filters['to'], self::TZ)->endOfDay()->utc()
            );
        }

        return $query;
    }

    protected function pct(int $part, int $total): float
    {
        return $total > 0 ? round($part * 100 / $total, 1) : 0.0;
    }
}
