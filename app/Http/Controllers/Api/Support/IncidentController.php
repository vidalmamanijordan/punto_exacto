<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\IncidentAssignRequest;
use App\Http\Requests\Support\IncidentReplyRequest;
use App\Http\Requests\Support\IncidentStatusRequest;
use App\Http\Resources\Support\IncidentResource;
use App\Models\Support\Incident;
use App\Services\Support\Incidents\IncidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IncidentController extends Controller
{
    public function __construct(
        protected IncidentService $incidentService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:open,awaiting_user,in_progress,resolved,closed,unconfirmed'],
            'resolved_by' => ['nullable', 'in:ai,staff'],
            'area_id' => ['nullable', 'integer'],
            'mine' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $page = $this->incidentService->paginate($request->user(), $filters);

        return response()->json([
            'success' => true,
            'data' => IncidentResource::collection($page->items()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(Request $request, Incident $incident): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new IncidentResource(
                $this->incidentService->detail($incident, $request->user())
            ),
        ]);
    }

    public function assignees(Request $request, Incident $incident): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->incidentService->assignees($incident, $request->user())
                ->map(fn($u) => ['id' => $u->id, 'name' => $u->name])
                ->values(),
        ]);
    }

    public function photo(Request $request, Incident $incident): Response
    {
        return $this->incidentService->photo($incident, $request->user());
    }

    public function reply(IncidentReplyRequest $request, Incident $incident): JsonResponse
    {
        $incident = $this->incidentService->reply(
            $incident,
            $request->validated('body'),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Respuesta registrada.',
            'data' => new IncidentResource($incident),
        ]);
    }

    public function assign(IncidentAssignRequest $request, Incident $incident): JsonResponse
    {
        $incident = $this->incidentService->assign(
            $incident,
            (int) $request->validated('assigned_to'),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Responsable asignado.',
            'data' => new IncidentResource($incident),
        ]);
    }

    public function status(IncidentStatusRequest $request, Incident $incident): JsonResponse
    {
        $incident = $this->incidentService->changeStatus(
            $incident,
            $request->validated('status'),
            $request->validated('note'),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado.',
            'data' => new IncidentResource($incident),
        ]);
    }
}
