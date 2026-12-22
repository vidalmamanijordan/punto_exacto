<?php

namespace App\Services\Support\Chat;

use App\Models\Member;
use App\Models\Support\UnansweredQuestion;
use App\Services\Support\Guides\GuideMatcherService;
use Illuminate\Support\Facades\Log;

/**
 * Registra los mensajes que ni el soporte ni la búsqueda lograron resolver,
 * para que las oficinas sepan qué guías les faltan.
 */
class UnansweredQuestionRecorder
{
    // Si el mismo dispositivo repite la misma pregunta dentro de esta ventana, no se duplica.
    private const DEDUPE_MINUTES = 10;

    public function __construct(protected GuideMatcherService $matcher) {}

    public function record(
        string $message,
        ?int $campusId,
        ?string $deviceId,
        ?Member $member,
        array $response
    ): void {
        try {
            if (!$this->isUnanswered($response)) {
                return;
            }

            $normalized = $this->matcher->normalize($message);
            if (is_array($normalized)) {
                $normalized = implode(' ', $normalized);
            }
            $normalized = trim((string) $normalized);

            // Mensajes vacíos o demasiado cortos (saludos sueltos, etc.) no aportan.
            if (mb_strlen($normalized) < 4) {
                return;
            }

            $recent = UnansweredQuestion::query()
                ->where('normalized', $normalized)
                ->where('created_at', '>=', now()->subMinutes(self::DEDUPE_MINUTES))
                ->when(
                    $deviceId,
                    fn($q) => $q->where('device_id', $deviceId),
                    fn($q) => $q->whereNull('device_id')
                )
                ->exists();

            if ($recent) {
                return;
            }

            UnansweredQuestion::create([
                'member_id'  => $member?->id,
                'campus_id'  => $campusId,
                'device_id'  => $deviceId ? mb_substr($deviceId, 0, 100) : null,
                'message'    => mb_substr(trim($message), 0, 500),
                'normalized' => mb_substr($normalized, 0, 500),
            ]);
        } catch (\Throwable $e) {
            // Nunca debe romper el chat.
            Log::warning('unanswered.record_failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * La búsqueda "no encontró nada": respuesta sin éxito, sin lugar,
     * sin FAQs y sin base de conocimiento (el intent puede ser general o faq).
     */
    protected function isUnanswered(array $response): bool
    {
        $data = $response['data'] ?? [];

        return ($response['success'] ?? true) === false
            && ($data['intent'] ?? null) !== 'support'
            && empty($data['place'])
            && empty($data['faqs'])
            && empty($data['knowledge_base']);
    }
}
