<?php

namespace App\Services\Support\Chat;

use App\Models\Member;
use App\Models\Support\ChatSession;
use App\Services\Support\Incidents\IncidentTypeMatcher;

class SupportChatHandler
{
    public function __construct(
        protected IncidentTypeMatcher $matcher
    ) {}

    /**
     * Devuelve la respuesta de soporte, o null si el mensaje
     * no es una incidencia (entonces sigue por la búsqueda de lugares).
     */
    public function handle(string $message, ?string $deviceId, ?Member $member): ?array
    {
        $match = $this->matcher->match($message);

        if ($match === null) {
            return null;
        }

        $type = $match['type'];

        $session = ChatSession::create([
            'member_id' => $member?->id,
            'device_id' => $deviceId,
            'state' => ChatSession::STATE_IDLE,
            'incident_type_id' => $type->id,
            'context' => [
                'message' => $message,
                'score' => $match['score'],
            ],
            'expires_at' => now()->addMinutes(ChatSession::TTL_MINUTES),
        ]);

        // Mismas claves que la respuesta del chat de lugares,
        // para que la app actual no falle al leerla.
        return [
            'success' => true,
            'message' => 'Entendí que necesitas ayuda con: "' . $type->name . '". '
                . 'Pronto podré registrar tu solicitud desde aquí.',
            'session_id' => $session->id,
            'data' => [
                'place' => null,
                'faqs' => [],
                'knowledge_base' => [],
                'intent' => 'support',
                'support' => [
                    'step' => 'detected',
                    'incident_type' => [
                        'id' => $type->id,
                        'name' => $type->name,
                        'handling_mode' => $type->handling_mode,
                    ],
                    'requires_identity' => $type->requires_identity,
                    'requires_photo' => $type->requires_photo,
                    'score' => $match['score'],
                ],
            ],
        ];
    }
}
