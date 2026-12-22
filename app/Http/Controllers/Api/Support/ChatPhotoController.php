<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\ChatPhotoRequest;
use App\Models\Member;
use App\Models\Support\ChatSession;
use App\Services\Support\Chat\ChatSessionService;
use App\Services\Support\Chat\SupportChatHandler;
use Illuminate\Http\JsonResponse;

class ChatPhotoController extends Controller
{
    public function __construct(
        protected ChatSessionService $sessions,
        protected SupportChatHandler $handler
    ) {}

    public function __invoke(ChatPhotoRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $session = $this->sessions->resolve(
            $request->validated('session_id'),
            null,
            $member
        );

        if (! $session || $session->state !== ChatSession::STATE_AWAITING_PHOTO) {
            return response()->json([
                'success' => false,
                'message' => 'No hay una solicitud esperando la foto del DNI. Inicia la solicitud de nuevo desde el chat.',
            ], 422);
        }

        return response()->json(
            $this->handler->registerWithPhoto($session, $member, $request->file('photo'))
        );
    }
}
