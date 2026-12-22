<?php

namespace App\Services\Support\Chat;

use App\Models\Member;
use App\Models\Support\ChatSession;
use App\Models\Support\Incident;
use App\Models\Support\IncidentType;

class ChatSessionService
{
    /**
     * Sesión vigente que pertenece a quien escribe, o null.
     */
    public function resolve(?string $id, ?string $deviceId, ?Member $member): ?ChatSession
    {
        if (! $id) {
            return null;
        }

        $session = ChatSession::find($id);

        if (! $session || $session->isExpired()) {
            return null;
        }

        // Una sesión con cuenta solo la continúa esa misma cuenta
        if ($session->member_id !== null && $session->member_id !== $member?->id) {
            return null;
        }

        // Una sesión anónima con dispositivo solo la continúa ese dispositivo
        if (
            $session->member_id === null
            && $session->device_id !== null
            && $session->device_id !== $deviceId
        ) {
            return null;
        }

        return $session;
    }

    public function start(
        IncidentType $type,
        string $message,
        int $score,
        ?string $deviceId,
        ?Member $member,
        string $state = ChatSession::STATE_IDLE,
        ?Incident $incident = null,
        ?int $personId = null
    ): ChatSession {
        return ChatSession::create([
            'member_id' => $member?->id,
            'device_id' => $deviceId,
            'state' => $state,
            'incident_type_id' => $type->id,
            'incident_id' => $incident?->id,
            'directory_person_id' => $personId,
            'context' => [
                'message' => $message,
                'score' => $score,
            ],
            'expires_at' => now()->addMinutes(ChatSession::TTL_MINUTES),
        ]);
    }

    /**
     * Mueve una sesión existente al siguiente paso de su flujo.
     */
    public function advance(
        ChatSession $session,
        string $state,
        ?Incident $incident = null,
        ?int $personId = null
    ): ChatSession {
        $session->state = $state;

        if ($incident) {
            $session->incident_id = $incident->id;
        }

        if ($personId) {
            $session->directory_person_id = $personId;
        }

        $session->extend();
        $session->save();

        return $session;
    }

    public function release(ChatSession $session): void
    {
        $session->state = ChatSession::STATE_IDLE;
        $session->extend();
        $session->save();
    }
}
