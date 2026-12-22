<?php

namespace App\Services\Support\Incidents;

use App\Models\Member;
use App\Models\Support\Guide;
use App\Models\Support\Incident;
use App\Models\Support\IncidentEvent;
use App\Models\Support\IncidentType;
use Illuminate\Support\Facades\DB;

/**
 * Crea y avanza incidencias iniciadas desde el chat.
 * Cada paso deja un evento en la bitácora de auditoría.
 */
class IncidentRegistrar
{
    // Horas que se espera la confirmación del usuario antes de cerrar la incidencia
    public const AUTO_CLOSE_HOURS = 24;

    public function register(
        IncidentType $type,
        string $message,
        ?string $deviceId,
        ?Member $member,
        ?int $personId = null,
        ?string $photoPath = null
    ): Incident {
        return DB::transaction(function () use ($type, $message, $deviceId, $member, $personId, $photoPath) {
            $incident = Incident::create([
                'incident_type_id' => $type->id,
                'area_id' => $type->area_id,
                'guide_id' => $type->guide_id,
                'member_id' => $member?->id,
                'directory_person_id' => $personId,
                'device_id' => $deviceId,
                'subject' => $type->name,
                'message' => $message,
                'dni_photo_path' => $photoPath,
                'status' => Incident::STATUS_OPEN,
            ]);

            $incident->update(['code' => Incident::codeFor($incident->id)]);

            $this->log($incident, IncidentEvent::TYPE_CREATED, 'member', $member?->id, $message);

            if ($photoPath) {
                // La ruta del archivo nunca se guarda en la bitácora
                $this->log($incident, IncidentEvent::TYPE_PHOTO_UPLOADED, 'member', $member?->id, 'Foto del DNI recibida');
            }

            return $incident;
        });
    }

    /**
     * El asistente respondió con una guía: queda esperando la confirmación del usuario.
     */
    public function aiAnswered(Incident $incident, Guide $guide): void
    {
        DB::transaction(function () use ($incident, $guide) {
            $incident->update([
                'status' => Incident::STATUS_AWAITING_USER,
                'ai_answered_at' => now(),
                'auto_close_at' => now()->addHours(self::AUTO_CLOSE_HOURS),
            ]);

            $this->log($incident, IncidentEvent::TYPE_AI_ANSWERED, 'ai', null, $guide->title, [
                'guide_id' => $guide->id,
                'steps' => $guide->steps->count(),
            ]);
        });
    }

    /**
     * El usuario confirmó que la guía resolvió su consulta.
     */
    public function confirm(Incident $incident, ?Member $member): void
    {
        DB::transaction(function () use ($incident, $member) {
            $incident->update([
                'status' => Incident::STATUS_RESOLVED,
                'resolved_by' => Incident::RESOLVED_BY_AI,
                'user_confirmed' => true,
                'resolved_at' => now(),
                'auto_close_at' => null,
            ]);

            $this->log($incident, IncidentEvent::TYPE_USER_CONFIRMED, 'member', $member?->id, null, [
                'from' => Incident::STATUS_AWAITING_USER,
                'to' => Incident::STATUS_RESOLVED,
            ]);
        });
    }

    /**
     * El usuario no quedó conforme: pasa a la bandeja del personal.
     */
    public function reject(Incident $incident, ?Member $member): void
    {
        DB::transaction(function () use ($incident, $member) {
            $incident->update([
                'status' => Incident::STATUS_OPEN,
                'user_confirmed' => false,
                'escalated_at' => now(),
                'auto_close_at' => null,
            ]);

            $this->log($incident, IncidentEvent::TYPE_USER_REJECTED, 'member', $member?->id);

            $this->log($incident, IncidentEvent::TYPE_ESCALATED, 'system', null, 'Derivada al personal del área', [
                'from' => Incident::STATUS_AWAITING_USER,
                'to' => Incident::STATUS_OPEN,
            ]);
        });
    }

    /**
     * Pasaron las 24 horas sin que el usuario confirmara la respuesta del asistente.
     * No cuenta como resuelta por el asistente: queda como "sin confirmar".
     */
    public function autoClose(Incident $incident): void
    {
        DB::transaction(function () use ($incident) {
            $incident->update([
                'status' => Incident::STATUS_UNCONFIRMED,
                'closed_at' => now(),
                'auto_close_at' => null,
            ]);

            $this->log(
                $incident,
                IncidentEvent::TYPE_AUTO_CLOSED,
                'system',
                null,
                'Cierre automático: el usuario no confirmó la respuesta del asistente',
                [
                    'from' => Incident::STATUS_AWAITING_USER,
                    'to' => Incident::STATUS_UNCONFIRMED,
                    'hours' => self::AUTO_CLOSE_HOURS,
                ]
            );
        });
    }

    private function log(
        Incident $incident,
        string $type,
        string $actorType,
        ?int $actorId,
        ?string $body = null,
        array $meta = []
    ): void {
        $incident->events()->create([
            'type' => $type,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }
}
