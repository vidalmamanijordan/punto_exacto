<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\GuideRequest;
use App\Http\Resources\Support\GuideResource;
use App\Models\Support\Guide;
use App\Services\Support\Guides\GuideService;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;

class GuideController extends Controller
{
    public function __construct(
        protected GuideService $guideService
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => GuideResource::collection(
                $this->guideService->list($request->user())
            ),
        ]);
    }

    public function areas(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->guideService->areaOptions($request->user()),
        ]);
    }

    public function store(GuideRequest $request): JsonResponse
    {
        $guide = $this->guideService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Guía creada correctamente.',
            'data' => new GuideResource($guide),
        ], 201);
    }

    public function show(Request $request, Guide $guide): JsonResponse
    {
        $this->guideService->authorizeArea($request->user(), $guide->area_id);

        return response()->json([
            'success' => true,
            'data' => new GuideResource($this->guideService->find($guide)),
        ]);
    }

    public function update(GuideRequest $request, Guide $guide): JsonResponse
    {
        $this->guideService->authorizeArea($request->user(), $guide->area_id);

        $guide = $this->guideService->update(
            $guide,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Guía actualizada correctamente.',
            'data' => new GuideResource($guide),
        ]);
    }

    public function destroy(Request $request, Guide $guide): JsonResponse
    {
        $this->guideService->authorizeArea($request->user(), $guide->area_id);

        $this->guideService->delete($guide);

        return response()->json([
            'success' => true,
            'message' => 'Guía eliminada correctamente.',
        ]);
    }
}
