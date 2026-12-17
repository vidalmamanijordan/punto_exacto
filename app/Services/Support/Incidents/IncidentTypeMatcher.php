<?php

namespace App\Services\Support\Incidents;

use App\Models\Support\IncidentType;
use App\Services\Support\Guides\GuideMatcherService;

class IncidentTypeMatcher
{
    /**
     * Confianza mínima para tratar un mensaje como incidencia.
     * Alta a propósito: ante la duda, el mensaje sigue por la búsqueda de lugares.
     */
    public const MIN_SCORE = 85;

    public function __construct(
        protected GuideMatcherService $matcher
    ) {}

    /**
     * Devuelve el tipo de incidencia que mejor coincide con el mensaje,
     * o null si ninguno alcanza la confianza mínima.
     *
     * @return array{type: IncidentType, score: int, phrase: ?string}|null
     */
    public function match(string $message, ?string $audience = null): ?array
    {
        $question = $this->matcher->normalize($message);
        $stems = $this->matcher->stems($message);

        if ($question === '' || empty($stems)) {
            return null;
        }

        $types = IncidentType::query()
            ->where('is_active', true)
            ->when(
                $audience && $audience !== 'all',
                fn($q) => $q->whereIn('audience', ['all', $audience])
            )
            ->get();

        $best = null;

        foreach ($types as $type) {
            // El nombre del tipo también cuenta como frase de activación
            $phrases = array_merge($type->trigger_phrases ?? [], [$type->name]);

            $result = $this->matcher->scorePhrases($phrases, $question, $stems);

            if ($result['score'] < self::MIN_SCORE) {
                continue;
            }

            if ($best === null || $result['score'] > $best['score']) {
                $best = [
                    'type' => $type,
                    'score' => (int) round($result['score']),
                    'phrase' => $result['phrase'],
                ];
            }
        }

        return $best;
    }
}
