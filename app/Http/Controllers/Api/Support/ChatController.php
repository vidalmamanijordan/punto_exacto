<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\ChatRequest;
use App\Models\Member;
use App\Services\Support\Chat\ChatOrchestrator;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    public function __construct(
        protected ChatOrchestrator $orchestrator
    ) {}

    public function chat(ChatRequest $request): JsonResponse
    {
        // La ruta es pública: si la app envía un token, lo reconocemos; si no, es anónimo
        $user = $request->user('sanctum');

        return response()->json(
            $this->orchestrator->handle(
                message: $request->validated('message'),
                campusId: $request->validated('campus_id'),
                sessionId: $request->validated('session_id'),
                deviceId: $request->validated('device_id'),
                member: $user instanceof Member ? $user : null,
            )
        );
    }
}
