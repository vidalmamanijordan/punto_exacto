<?php

namespace App\Services\Support\Directory;

use App\Models\Support\DirectoryPerson;
use Illuminate\Support\Str;

class DirectoryLookupService
{
    /**
     * Saca el código del mensaje: "mi código es 20201234" o solo "20201234".
     */
    public function extractCode(string $message): ?string
    {
        $message = trim($message);

        if (preg_match('/\d{5,}/', $message, $matches)) {
            return $matches[0];
        }

        // Códigos alfanuméricos escritos solos (deben llevar al menos un número)
        if (preg_match('/^(?=.*\d)[A-Za-z0-9\-]{4,20}$/', $message)) {
            return $message;
        }

        return null;
    }

    /**
     * Persona con ese código cuyo tipo coincide con el público de la solicitud.
     * Si el código existe pero es de otro público, se trata como "no encontrado"
     * para no revelar que existe.
     */
    public function findForAudience(string $code, ?string $audience): ?DirectoryPerson
    {
        $person = DirectoryPerson::where('code', $code)->first();

        if (! $person) {
            return null;
        }

        if ($audience && $audience !== 'all' && $person->type !== $audience) {
            return null;
        }

        return $person;
    }

    /**
     * Primer nombre de pila. El directorio guarda "Apellidos Nombres":
     * con coma, los nombres van después de ella; sin coma, se asume
     * dos apellidos y los nombres desde la tercera palabra.
     */
    public function firstName(DirectoryPerson $person): string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', (string) $person->full_name));

        if ($name === '') {
            return 'estudiante';
        }

        if (str_contains($name, ',')) {
            $given = trim(Str::after($name, ','));
        } else {
            $words = explode(' ', $name);
            $given = count($words) >= 3
                ? implode(' ', array_slice($words, 2))
                : end($words);
        }

        $first = Str::of($given)->before(' ')->toString();

        return $first !== '' ? $first : 'estudiante';
    }
}
