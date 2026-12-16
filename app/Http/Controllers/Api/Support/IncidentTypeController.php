<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\IncidentTypeRequest;
use App\Http\Resources\Support\IncidentTypeResource;
use App\Models\Support\IncidentType;
use App\Services\Support\Incidents\IncidentTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidentTypeController extends Controller
{
    public function __construct(
        protected IncidentTypeService $typeService
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => IncidentTypeResource::collection(
                $this->typeService->list($request->user())
            ),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->typeService->options($request->user()),
        ]);
    }

    public function store(IncidentTypeRequest $request): JsonResponse
    {
        $type = $this->typeService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipo de incidencia creado correctamente.',
            'data' => new IncidentTypeResource($type),
        ], 201);
    }

    public function update(IncidentTypeRequest $request, IncidentType $incidentType): JsonResponse
    {
        $type = $this->typeService->update(
            $incidentType,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Tipo de incidencia actualizado correctamente.',
            'data' => new IncidentTypeResource($type),
        ]);
    }

    public function destroy(Request $request, IncidentType $incidentType): JsonResponse
    {
        $this->typeService->authorizeArea($request->user(), $incidentType->area_id);

        $this->typeService->delete($incidentType);

        return response()->json([
            'success' => true,
            'message' => 'Tipo de incidencia eliminado correctamente.',
        ]);
    }
}
