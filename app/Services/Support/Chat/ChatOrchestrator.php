<?php

namespace App\Services\Support\Chat;

use App\Models\Member;

/**
 * Único punto de unión con el módulo 1:
 * primero prueba soporte; si no aplica, usa la búsqueda de siempre.
 */
class ChatOrchestrator
{
    public function __construct(
        protected ChatSessionService $sessions,
        protected SupportChatHandler $support,
        protected SearchChatHandler $search,
        protected UnansweredQuestionRecorder $unanswered
    ) {}

    public function handle(
        string $message,
        ?int $campusId,
        ?string $sessionId,
        ?string $deviceId,
        ?Member $member
    ): array {
        $session = $this->sessions->resolve($sessionId, $deviceId, $member);

        $supportResponse = $this->support->handle($message, $session, $deviceId, $member);

        if ($supportResponse !== null) {
            return $supportResponse;
        }

        $response = $this->search->handle($message, $campusId);

        // Si la búsqueda no encontró nada, se guarda para que las oficinas lo vean.
        $this->unanswered->record($message, $campusId, $deviceId, $member, $response);

        return $response;
    }
}
