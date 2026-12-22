<?php

namespace App\Services\Support\Chat;

use App\Services\Support\Guides\GuideMatcherService;

/**
 * Interpreta la respuesta del usuario a "¿Esto resolvió tu consulta?".
 * Ante la duda entre "sí" y "no", gana "no": derivar al personal es lo seguro.
 */
class ConfirmationParser
{
    private const NEGATIVE = ['no', 'nunca', 'tampoco', 'sigue', 'todavia', 'aun', 'nada', 'personal'];

    private const POSITIVE = [
        'si',
        'resuelto',
        'solucionado',
        'gracias',
        'funciono',
        'funciona',
        'listo',
        'perfecto',
        'ok',
        'entendido',
        'claro',
        'sirvio',
        'excelente',
    ];

    public function __construct(
        protected GuideMatcherService $matcher
    ) {}

    /**
     * @return 'yes'|'no'|null  null = no se entiende
     */
    public function parse(string $message): ?string
    {
        $tokens = preg_split('/\s+/', $this->matcher->normalize($message), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (array_intersect($tokens, self::NEGATIVE)) {
            return 'no';
        }

        if (array_intersect($tokens, self::POSITIVE)) {
            return 'yes';
        }

        return null;
    }

    /**
     * ¿El usuario quiere abandonar el trámite en curso?
     */
    public function isCancel(string $message): bool
    {
        $tokens = preg_split('/\s+/', $this->matcher->normalize($message), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return (bool) array_intersect($tokens, ['cancelar', 'cancela', 'cancelo', 'salir']);
    }
}
