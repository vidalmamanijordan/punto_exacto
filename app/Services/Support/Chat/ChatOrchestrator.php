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
        protected SupportChatHandler $support,
        protected SearchChatHandler $search
    ) {}

    public function handle(
        string $message,
        ?int $campusId,
        ?string $sessionId,
        ?string $deviceId,
        ?Member $member
    ): array {
        $supportResponse = $this->support->handle($message, $deviceId, $member);

        if ($supportResponse !== null) {
            return $supportResponse;
        }

        return $this->search->handle($message, $campusId);
    }
}
