<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\UnansweredFilterRequest;
use App\Services\Support\Reports\UnansweredQuestionService;
use App\Http\Requests\Support\UnansweredStatusRequest;
use Illuminate\Http\JsonResponse;

class UnansweredQuestionController extends Controller
{
    public function __construct(protected UnansweredQuestionService $service) {}

    public function index(UnansweredFilterRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->service->grouped($request->validated()),
        ]);
    }

    public function status(UnansweredStatusRequest $request): JsonResponse
    {
        $data = $request->validated();

        $updated = $this->service->setStatus(
            $data['normalized'],
            $data['status'],
            $data['guide_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => $updated > 0
                ? 'Pregunta actualizada.'
                : 'No había preguntas para actualizar con ese estado.',
            'data'    => ['updated' => $updated],
        ]);
    }
}
