<?php

namespace App\Services\Support\Chat;

use App\Models\Member;
use App\Models\Support\ChatSession;
use App\Models\Support\DirectoryPerson;
use App\Models\Support\Guide;
use App\Models\Support\Incident;
use App\Models\Support\IncidentType;
use App\Services\Support\Directory\DirectoryLookupService;
use App\Services\Support\Incidents\IncidentRegistrar;
use App\Services\Support\Incidents\IncidentTypeMatcher;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SupportChatHandler
{
    private const CONFIRM_OPTIONS = [
        'Sí, me sirvió',
        'No, necesito ayuda del personal',
    ];

    private const CANCEL_OPTIONS = ['Cancelar'];

    // Intentos de código por conversación
    private const MAX_CODE_ATTEMPTS = 3;

    // Intentos fallidos por cuenta en la ventana, entre todas sus conversaciones
    private const LIMIT_PER_WINDOW = 8;
    private const LIMIT_WINDOW_SECONDS = 900;

    public function __construct(
        protected IncidentTypeMatcher $matcher,
        protected IncidentRegistrar $registrar,
        protected ChatSessionService $sessions,
        protected ConfirmationParser $confirmation,
        protected DirectoryLookupService $directory
    ) {}

    /**
     * Devuelve la respuesta de soporte, o null si el mensaje no corresponde
     * a soporte (entonces sigue por la búsqueda de lugares).
     */
    public function handle(
        string $message,
        ?ChatSession $session,
        ?string $deviceId,
        ?Member $member
    ): ?array {
        if ($session) {
            $response = match ($session->state) {
                ChatSession::STATE_AWAITING_CONFIRMATION => $this->continueConfirmation($message, $session, $member),
                ChatSession::STATE_AWAITING_CODE => $this->continueCode($message, $session, $deviceId, $member),
                ChatSession::STATE_AWAITING_PHOTO => $this->continuePhoto($message, $session),
                default => null,
            };

            if ($response !== null) {
                return $response;
            }
            // Sin respuesta de soporte: la conversación sigue su curso normal
        }

        return $this->detect($message, $deviceId, $member);
    }

    /**
     * Paso final del flujo con foto: guarda la imagen en el disco privado
     * y registra la incidencia con la persona ya identificada.
     */
    public function registerWithPhoto(ChatSession $session, Member $member, UploadedFile $photo): array
    {
        $type = IncidentType::with('area:id,name')->find($session->incident_type_id);
        $person = $session->directory_person_id ? DirectoryPerson::find($session->directory_person_id) : null;

        if (! $type || ! $person) {
            $this->sessions->release($session);

            return $this->envelope($session, 'No pude continuar con tu solicitud. Vuelve a empezar desde el chat.', [
                'step' => 'cancelled',
            ]);
        }

        // Disco privado: no es accesible por URL pública
        $path = $photo->store('support/dni/' . now()->format('Y/m'), 'local');
        $context = $session->context ?? [];

        try {
            return $this->finish(
                $type,
                (string) ($context['message'] ?? $type->name),
                (int) ($context['score'] ?? 0),
                $session->device_id,
                $member,
                $person,
                $session,
                'Gracias, ' . $this->directory->firstName($person) . '.',
                $path
            );
        } catch (\Throwable $e) {
            // Si el registro falla, no se deja la imagen huérfana en el disco
            Storage::disk('local')->delete($path);

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Mensaje nuevo: ¿es una incidencia?
    |--------------------------------------------------------------------------
    */

    private function detect(string $message, ?string $deviceId, ?Member $member): ?array
    {
        $match = $this->matcher->match($message);

        if ($match === null) {
            return null;
        }

        /** @var IncidentType $type */
        $type = $match['type'];
        $type->loadMissing('area:id,name');

        if ($type->requires_identity) {
            // Las solicitudes con identidad exigen una cuenta
            if (! $member) {
                return $this->envelope(null, 'Para esta solicitud necesito que inicies sesión con tu cuenta de Google.', [
                    'step' => 'login_required',
                    'incident_type' => $this->typePayload($type),
                    'requires_identity' => true,
                    'requires_photo' => $type->requires_photo,
                ]);
            }

            $session = $this->sessions->start(
                $type,
                $message,
                $match['score'],
                $deviceId,
                $member,
                ChatSession::STATE_AWAITING_CODE
            );

            return $this->envelope(
                $session,
                'Para continuar, escríbeme tu código. Si ya no lo necesitas, escribe "cancelar".',
                [
                    'step' => 'awaiting_code',
                    'incident_type' => $this->typePayload($type),
                    'options' => self::CANCEL_OPTIONS,
                ]
            );
        }

        return $this->finish($type, $message, $match['score'], $deviceId, $member, null, null);
    }

    /*
    |--------------------------------------------------------------------------
    | Esperando el código
    |--------------------------------------------------------------------------
    */

    private function continueCode(string $message, ChatSession $session, ?string $deviceId, ?Member $member): ?array
    {
        $type = IncidentType::with('area:id,name')->find($session->incident_type_id);

        if (! $type) {
            $this->sessions->release($session);

            return null;
        }

        if ($this->confirmation->isCancel($message)) {
            $this->sessions->release($session);

            return $this->envelope($session, 'Listo, cancelé la solicitud. Cuando quieras, vuelve a escribirme.', [
                'step' => 'cancelled',
            ]);
        }

        $key = 'support-code:' . ($member?->id ?? 'guest');

        if (RateLimiter::tooManyAttempts($key, self::LIMIT_PER_WINDOW)) {
            $this->sessions->release($session);

            return $this->envelope(
                $session,
                'Hiciste demasiados intentos. Prueba de nuevo en unos minutos o acércate a ' . ($type->area?->name ?? 'la oficina') . '.',
                ['step' => 'too_many_attempts']
            );
        }

        $code = $this->directory->extractCode($message);
        $person = $code ? $this->directory->findForAudience($code, $type->audience) : null;

        if (! $person) {
            RateLimiter::hit($key, self::LIMIT_WINDOW_SECONDS);

            return $this->codeFailed($session, $type);
        }

        RateLimiter::clear($key);

        $context = $session->context ?? [];
        $greeting = 'Hola, ' . $this->directory->firstName($person) . '.';

        // Con foto: se espera la imagen antes de registrar nada (se sube por un endpoint aparte)
        if ($type->requires_photo) {
            $session = $this->sessions->advance(
                $session,
                ChatSession::STATE_AWAITING_PHOTO,
                null,
                $person->id
            );

            return $this->envelope(
                $session,
                $greeting . ' Para verificar tu identidad necesito una foto de tu DNI. Envíala desde el botón de la cámara.',
                [
                    'step' => 'awaiting_photo',
                    'incident_type' => $this->typePayload($type),
                    'requires_photo' => true,
                    'options' => self::CANCEL_OPTIONS,
                ]
            );
        }

        return $this->finish(
            $type,
            (string) ($context['message'] ?? $type->name),
            (int) ($context['score'] ?? 0),
            $deviceId,
            $member,
            $person,
            $session,
            $greeting
        );
    }

    private function codeFailed(ChatSession $session, IncidentType $type): array
    {
        $context = $session->context ?? [];
        $attempts = ($context['code_attempts'] ?? 0) + 1;

        if ($attempts >= self::MAX_CODE_ATTEMPTS) {
            $this->sessions->release($session);

            return $this->envelope(
                $session,
                'No pude verificar tu código. Si necesitas ayuda, acércate a ' . ($type->area?->name ?? 'la oficina') . '.',
                ['step' => 'code_failed']
            );
        }

        $context['code_attempts'] = $attempts;
        $session->context = $context;
        $session->extend();
        $session->save();

        $left = self::MAX_CODE_ATTEMPTS - $attempts;

        return $this->envelope(
            $session,
            'No encontré ese código. Revísalo y escríbelo de nuevo (te quedan ' . $left
                . ($left === 1 ? ' intento' : ' intentos') . '), o escribe "cancelar".',
            [
                'step' => 'awaiting_code',
                'attempts_left' => $left,
                'options' => self::CANCEL_OPTIONS,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Esperando la foto del DNI
    |--------------------------------------------------------------------------
    */

    private function continuePhoto(string $message, ChatSession $session): array
    {
        if ($this->confirmation->isCancel($message)) {
            $this->sessions->release($session);

            return $this->envelope($session, 'Listo, cancelé la solicitud. Cuando quieras, vuelve a escribirme.', [
                'step' => 'cancelled',
            ]);
        }

        $session->extend();
        $session->save();

        return $this->envelope(
            $session,
            'Estoy esperando la foto de tu DNI para continuar. Si ya no la necesitas, escribe "cancelar".',
            [
                'step' => 'awaiting_photo',
                'requires_photo' => true,
                'options' => self::CANCEL_OPTIONS,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Registro de la incidencia (con o sin identidad)
    |--------------------------------------------------------------------------
    */

    private function finish(
        IncidentType $type,
        string $message,
        int $score,
        ?string $deviceId,
        ?Member $member,
        ?DirectoryPerson $person,
        ?ChatSession $session,
        string $greeting = '',
        ?string $photoPath = null
    ): array {
        $type->loadMissing('area:id,name');

        $incident = $this->registrar->register($type, $message, $deviceId, $member, $person?->id, $photoPath);
        $guide = $type->handling_mode === 'ai_first' ? $this->publishedGuide($type) : null;
        $prefix = $greeting !== '' ? $greeting . "\n\n" : '';

        // Respuesta del asistente con la guía
        if ($guide) {
            $this->registrar->aiAnswered($incident, $guide);
            $incident->refresh();

            $session = $this->bind(
                $session,
                $type,
                $message,
                $score,
                $deviceId,
                $member,
                ChatSession::STATE_AWAITING_CONFIRMATION,
                $incident,
                $person
            );

            return $this->envelope($session, $prefix . $this->guideMessage($guide), [
                'step' => 'guide',
                'incident' => $this->incidentPayload($incident),
                'incident_type' => $this->typePayload($type),
                'guide' => $this->guidePayload($guide),
                'options' => self::CONFIRM_OPTIONS,
            ]);
        }

        // Atiende el personal (o es una guía que aún no está publicada)
        $session = $this->bind(
            $session,
            $type,
            $message,
            $score,
            $deviceId,
            $member,
            ChatSession::STATE_IDLE,
            $incident,
            $person
        );

        $text = $type->confirmation_message
            ?: 'Tu solicitud fue registrada. El personal de ' . ($type->area?->name ?? 'la oficina') . ' la atenderá pronto.';

        $text = rtrim($text);

        if (! preg_match('/[.!?]$/u', $text)) {
            $text .= '.';
        }

        return $this->envelope($session, $prefix . $text . ' Tu código de seguimiento es ' . $incident->code . '.', [
            'step' => 'registered',
            'incident' => $this->incidentPayload($incident),
            'incident_type' => $this->typePayload($type),
        ]);
    }

    private function bind(
        ?ChatSession $session,
        IncidentType $type,
        string $message,
        int $score,
        ?string $deviceId,
        ?Member $member,
        string $state,
        Incident $incident,
        ?DirectoryPerson $person
    ): ChatSession {
        if ($session) {
            return $this->sessions->advance($session, $state, $incident, $person?->id);
        }

        return $this->sessions->start($type, $message, $score, $deviceId, $member, $state, $incident, $person?->id);
    }

    /*
    |--------------------------------------------------------------------------
    | Esperando "¿te sirvió?"
    |--------------------------------------------------------------------------
    */

    private function continueConfirmation(string $message, ChatSession $session, ?Member $member): ?array
    {
        $incident = $session->incident_id ? Incident::with('area:id,name')->find($session->incident_id) : null;

        if (! $incident || $incident->status !== Incident::STATUS_AWAITING_USER) {
            $this->sessions->release($session);

            return null;
        }

        $answer = $this->confirmation->parse($message);

        if ($answer === 'yes') {
            $this->registrar->confirm($incident, $member);
            $this->sessions->release($session);

            return $this->envelope(
                $session,
                'Me alegra que se haya resuelto. Quedó registrado como ' . $incident->code . '.',
                [
                    'step' => 'resolved',
                    'incident' => $this->incidentPayload($incident->fresh()),
                ]
            );
        }

        if ($answer === 'no') {
            $this->registrar->reject($incident, $member);
            $this->sessions->release($session);

            return $this->envelope(
                $session,
                'Entendido. Derivé tu caso al personal de ' . ($incident->area?->name ?? 'la oficina')
                    . '. Tu código de seguimiento es ' . $incident->code . '.',
                [
                    'step' => 'escalated',
                    'incident' => $this->incidentPayload($incident->fresh()),
                ]
            );
        }

        // No se entendió: se pregunta una vez más; si sigue sin entenderse,
        // se suelta la conversación y el mensaje sigue su camino normal.
        $context = $session->context ?? [];
        $retries = $context['confirm_retries'] ?? 0;

        if ($retries >= 1) {
            $this->sessions->release($session);

            return null;
        }

        $context['confirm_retries'] = $retries + 1;
        $session->context = $context;
        $session->extend();
        $session->save();

        return $this->envelope(
            $session,
            'No te entendí. ¿Esto resolvió tu consulta?',
            [
                'step' => 'confirm_again',
                'incident' => $this->incidentPayload($incident),
                'options' => self::CONFIRM_OPTIONS,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Auxiliares
    |--------------------------------------------------------------------------
    */

    private function publishedGuide(IncidentType $type): ?Guide
    {
        if (! $type->guide_id) {
            return null;
        }

        return Guide::with('steps')
            ->where('id', $type->guide_id)
            ->where('status', 'published')
            ->first();
    }

    private function guideMessage(Guide $guide): string
    {
        $lines = ['Esto puede ayudarte: ' . $guide->title];

        foreach ($guide->steps->sortBy('position')->values() as $index => $step) {
            $lines[] = ($index + 1) . '. ' . $step->title
                . ($step->content ? ': ' . $step->content : '');
        }

        $lines[] = '';
        $lines[] = '¿Esto resolvió tu consulta?';

        return implode("\n", $lines);
    }

    private function guidePayload(Guide $guide): array
    {
        return [
            'id' => $guide->id,
            'title' => $guide->title,
            'summary' => $guide->summary,
            'steps' => $guide->steps->sortBy('position')->values()->map(fn($step) => [
                'position' => $step->position,
                'title' => $step->title,
                'content' => $step->content,
            ])->all(),
        ];
    }

    private function typePayload(IncidentType $type): array
    {
        return [
            'id' => $type->id,
            'name' => $type->name,
            'handling_mode' => $type->handling_mode,
        ];
    }

    private function incidentPayload(Incident $incident): array
    {
        return [
            'code' => $incident->code,
            'status' => $incident->status,
        ];
    }

    /**
     * Mismas claves que la respuesta del chat de lugares,
     * para que la app actual no falle al leerla.
     */
    private function envelope(?ChatSession $session, string $message, array $support): array
    {
        return [
            'success' => true,
            'message' => $message,
            'session_id' => $session?->id,
            'data' => [
                'place' => null,
                'faqs' => [],
                'knowledge_base' => [],
                'intent' => 'support',
                'support' => $support,
            ],
        ];
    }
}
