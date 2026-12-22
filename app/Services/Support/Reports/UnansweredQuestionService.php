<?php

namespace App\Services\Support\Reports;

use App\Models\Support\UnansweredQuestion;
use Carbon\Carbon;

class UnansweredQuestionService
{
    private const TZ = 'America/Bogota';
    private const LIMIT = 50;

    /**
     * Preguntas sin respuesta agrupadas por texto normalizado.
     * $filters: from, to (Y-m-d), status (pending|handled|ignored)
     */
    public function grouped(array $filters = []): array
    {
        $status = $filters['status'] ?? UnansweredQuestion::STATUS_PENDING;

        $query = UnansweredQuestion::query()->where('status', $status);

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

        $rows = $query->toBase()
            ->selectRaw("
                normalized,
                COUNT(*) AS total,
                COUNT(DISTINCT COALESCE(device_id, member_id::text, id::text)) AS people,
                MAX(created_at) AS last_at,
                (ARRAY_AGG(message ORDER BY created_at DESC))[1] AS sample
            ")
            ->groupBy('normalized')
            ->orderByDesc('total')
            ->orderByDesc('last_at')
            ->limit(self::LIMIT)
            ->get();

        return $rows->map(fn($r) => [
            'normalized' => $r->normalized,
            'sample'     => $r->sample,
            'total'      => (int) $r->total,
            'people'     => (int) $r->people,
            'last_at'    => Carbon::parse($r->last_at, 'UTC')->toIso8601String(),
        ])->values()->all();
    }

    /**
     * Cambia el estado de todas las filas de una pregunta (texto normalizado).
     * Devuelve cuántas filas se actualizaron.
     */
    public function setStatus(string $normalized, string $status, ?int $guideId = null): int
    {
        $from = $status === UnansweredQuestion::STATUS_PENDING
            ? [UnansweredQuestion::STATUS_HANDLED, UnansweredQuestion::STATUS_IGNORED]
            : [UnansweredQuestion::STATUS_PENDING];

        return UnansweredQuestion::query()
            ->where('normalized', $normalized)
            ->whereIn('status', $from)
            ->update([
                'status'     => $status,
                'guide_id'   => $status === UnansweredQuestion::STATUS_HANDLED ? $guideId : null,
                'handled_at' => $status === UnansweredQuestion::STATUS_PENDING ? null : now(),
            ]);
    }
}
