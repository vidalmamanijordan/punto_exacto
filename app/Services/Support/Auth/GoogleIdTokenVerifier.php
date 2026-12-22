<?php

namespace App\Services\Support\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Verifica un ID token de Google: firma, caducidad, emisor,
 * audiencia (nuestro client id) y correo verificado.
 */
class GoogleIdTokenVerifier
{
    private const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    private const JWKS_CACHE_KEY = 'google.jwks';
    private const JWKS_TTL_SECONDS = 3600;
    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /**
     * @return array{google_id:string,email:string,name:string,avatar_url:?string}
     */
    public function verify(string $idToken): array
    {
        $audiences = config('services.google.client_ids', []);

        if (empty($audiences)) {
            throw new GoogleAuthException('El inicio de sesión con Google no está configurado en el servidor.');
        }

        $claims = $this->decode($idToken);

        if (!in_array($claims['iss'] ?? '', self::ISSUERS, true)) {
            throw new GoogleAuthException('El token no fue emitido por Google.');
        }

        $aud = $claims['aud'] ?? null;
        $aud = is_array($aud) ? $aud : [$aud];

        if (empty(array_intersect($aud, $audiences))) {
            throw new GoogleAuthException('El token no es para esta aplicación.');
        }

        if (empty($claims['sub']) || empty($claims['email'])) {
            throw new GoogleAuthException('El token no trae los datos de la cuenta.');
        }

        if (($claims['email_verified'] ?? false) !== true) {
            throw new GoogleAuthException('El correo de la cuenta de Google no está verificado.');
        }

        return [
            'google_id'  => (string) $claims['sub'],
            'email'      => strtolower((string) $claims['email']),
            'name'       => (string) ($claims['name'] ?? $claims['email']),
            'avatar_url' => $claims['picture'] ?? null,
        ];
    }

    protected function decode(string $idToken): array
    {
        // Si Google rotó sus llaves, el primer intento puede fallar: se reintenta una vez
        // con llaves recién descargadas.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $keys = JWK::parseKeySet($this->keys($attempt > 0));

                JWT::$leeway = 60;

                return (array) JWT::decode($idToken, $keys);
            } catch (\Throwable $e) {
                $last = $e;
            }
        }

        throw new GoogleAuthException('El token de Google no es válido.', 0, $last);
    }

    protected function keys(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::JWKS_CACHE_KEY);
        }

        return Cache::remember(self::JWKS_CACHE_KEY, self::JWKS_TTL_SECONDS, function () {
            return Http::timeout(5)->get(self::JWKS_URL)->throw()->json();
        });
    }
}
