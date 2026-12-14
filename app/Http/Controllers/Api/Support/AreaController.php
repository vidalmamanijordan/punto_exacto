<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\StoreAreaRequest;
use App\Http\Requests\Support\SyncAreaUsersRequest;
use App\Http\Requests\Support\UpdateAreaRequest;
use App\Http\Resources\Support\AreaResource;
use App\Models\Support\Area;
use App\Services\Support\Areas\AreaService;
use Illuminate\Http\JsonResponse;

class AreaController extends Controller
{
    public function __construct(
        protected AreaService $areaService
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => AreaResource::collection($this->areaService->getAll()),
        ]);
    }

    public function store(StoreAreaRequest $request): JsonResponse
    {
        $area = $this->areaService->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Área creada correctamente.',
            'data' => new AreaResource($area),
        ], 201);
    }
    public function show(Area $area): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new AreaResource($this->areaService->getWithUsers($area)),
        ]);
    }

    public function update(UpdateAreaRequest $request, Area $area): JsonResponse
    {
        $area = $this->areaService->update($area, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Área actualizada correctamente.',
            'data' => new AreaResource($area),
        ]);
    }

    public function destroy(Area $area): JsonResponse
    {
        $this->areaService->delete($area);

        return response()->json([
            'success' => true,
            'message' => 'Área eliminada correctamente.',
        ]);
    }

    public function syncUsers(SyncAreaUsersRequest $request, Area $area): JsonResponse
    {
        $area = $this->areaService->syncUsers($area, $request->validated()['user_ids']);

        return response()->json([
            'success' => true,
            'message' => 'Personal del área actualizado.',
            'data' => new AreaResource($area),
        ]);
    }

    public function staff(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->areaService->staffOptions(),
        ]);
    }
}
