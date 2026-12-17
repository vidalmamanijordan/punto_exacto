<?php

namespace App\Services\Support\Chat;

use App\Services\Ai\AiChatService;

/**
 * Envuelve el chat del módulo 1 sin modificarlo.
 * Lo que devuelve es exactamente lo que ya devolvía.
 */
class SearchChatHandler
{
    public function __construct(
        protected AiChatService $chat
    ) {}

    public function handle(string $message, ?int $campusId): array
    {
        return $this->chat->chat(
            message: $message,
            campusId: $campusId
        );
    }
}
