<?php

namespace App\Services\Support\Guides;

use App\Models\Support\Guide;
use Illuminate\Support\Str;

class GuideMatcherService
{
    public const MIN_SCORE = 50;
    public const MAX_RESULTS = 5;

    private const STOPWORDS = [
        'a',
        'al',
        'con',
        'de',
        'del',
        'el',
        'en',
        'es',
        'la',
        'las',
        'lo',
        'los',
        'me',
        'mi',
        'mis',
        'no',
        'para',
        'por',
        'que',
        'se',
        'su',
        'un',
        'una',
        'y',
        'o',
        'u',
        'como',
        'cual',
        'donde',
        'puedo',
        'quiero',
        'necesito',
        'hola',
        'buenas',
        'buenos',
        'dias',
        'tardes',
        'noches',
        'favor',
        'porfavor',
        'ayuda',
        'ayudame',
        'pueden',
        'podria',
        'podrian',
        'tengo',
        'hay',
        'ya',
        'mas',
        'muy',
        'si',
        'le',
        'les',
        'te',
        'tu',
        'tus',
        'este',
        'esta',
        'eso',
        'estoy',
        'soy',
        'ser',
        'hacer',
        'hago',
        'cuando',
        'cuanto',
        'unos',
        'unas',
    ];

    private const SUFFIXES = [
        'iendo',
        'ando',
        'ados',
        'idos',
        'ado',
        'ido',
        'ar',
        'er',
        'ir',
        'as',
        'os',
        'es',
        'a',
        'o',
        's',
        'e',
    ];

    /**
     * @param  array<int>|null  $areaIds  null = todas las áreas
     */
    public function match(
        string $question,
        ?string $audience = null,
        ?array $areaIds = null,
        bool $includeDrafts = false
    ): array {
        $normalized = $this->normalize($question);
        $questionStems = $this->stems($question);

        if ($normalized === '' || empty($questionStems)) {
            return [
                'question' => $normalized,
                'keywords' => [],
                'matches' => [],
            ];
        }

        $guides = Guide::query()
            ->with('area:id,name')
            ->withCount('steps')
            ->when(! $includeDrafts, fn($q) => $q->where('status', 'published'))
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->when(
                $audience && $audience !== 'all',
                fn($q) => $q->whereIn('audience', ['all', $audience])
            )
            ->get();

        $matches = [];

        foreach ($guides as $guide) {
            $result = $this->scoreGuide($guide, $normalized, $questionStems);

            if ($result['score'] < self::MIN_SCORE) {
                continue;
            }

            $matches[] = [
                'id' => $guide->id,
                'title' => $guide->title,
                'area' => $guide->area?->name,
                'audience' => $guide->audience,
                'status' => $guide->status,
                'steps_count' => $guide->steps_count,
                'score' => (int) round($result['score']),
                'matched_by' => $result['by'],
                'matched_phrase' => $result['phrase'],
            ];
        }

        usort($matches, fn($a, $b) => $b['score'] <=> $a['score']);

        return [
            'question' => $normalized,
            'keywords' => $questionStems,
            'matches' => array_slice($matches, 0, self::MAX_RESULTS),
        ];
    }

    private function scoreGuide(Guide $guide, string $question, array $questionStems): array
    {
        // 1. Frases de activación
        $best = $this->scorePhrases($guide->trigger_phrases ?? [], $question, $questionStems);

        // 2. Título
        $normalizedTitle = $this->normalize($guide->title);

        if ($normalizedTitle !== '' && $this->containsWords($question, $normalizedTitle)) {
            $titleScore = 90.0;
        } else {
            $titleScore = $this->coverage($this->stems($guide->title), $questionStems) * 65;
        }

        if ($titleScore > $best['score']) {
            $best = ['score' => $titleScore, 'by' => 'title', 'phrase' => null];
        }

        return $best;
    }

    /**
     * Mejor puntaje de una lista de frases contra la pregunta ya normalizada.
     * Lo reutilizan otros motores (por ejemplo, el detector de tipos de incidencia).
     *
     * @param  array<int, string>  $phrases
     * @param  array<int, string>  $questionStems
     */
    public function scorePhrases(array $phrases, string $question, array $questionStems): array
    {
        $best = ['score' => 0.0, 'by' => null, 'phrase' => null];
        $questionCompact = str_replace(' ', '', $question);

        foreach ($phrases as $phrase) {
            $normalizedPhrase = $this->normalize((string) $phrase);

            if ($normalizedPhrase === '') {
                continue;
            }

            $phraseCompact = str_replace(' ', '', $normalizedPhrase);

            if ($this->containsWords($question, $normalizedPhrase)) {
                $score = 100.0;
                $by = 'phrase';
            } elseif (
                mb_strlen($phraseCompact) >= 6
                && str_contains($questionCompact, $phraseCompact)
            ) {
                $score = 95.0;
                $by = 'phrase';
            } else {
                $score = $this->coverage($this->stems((string) $phrase), $questionStems) * 85;
                $by = 'words';
            }

            if ($score > $best['score']) {
                $best = ['score' => $score, 'by' => $by, 'phrase' => $phrase];
            }
        }

        return $best;
    }

    public function normalize(string $text): string
    {
        $text = Str::ascii(mb_strtolower($text));
        $text = preg_replace('/[^a-z0-9\s]+/', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    /**
     * Raíces de las palabras con significado (sin palabras vacías).
     */
    public function stems(string $text): array
    {
        $tokens = preg_split('/\s+/', $this->normalize($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stems = [];

        foreach ($tokens as $token) {
            if (mb_strlen($token) < 3 || in_array($token, self::STOPWORDS, true)) {
                continue;
            }

            $stems[] = $this->stem($token);
        }

        return array_values(array_unique($stems));
    }

    private function stem(string $token): string
    {
        foreach (self::SUFFIXES as $suffix) {
            if (
                str_ends_with($token, $suffix)
                && mb_strlen($token) - mb_strlen($suffix) >= 4
            ) {
                return mb_substr($token, 0, mb_strlen($token) - mb_strlen($suffix));
            }
        }

        return $token;
    }

    /**
     * Qué proporción de las raíces de la frase aparece en la pregunta (0 a 1).
     */
    private function coverage(array $phraseStems, array $questionStems): float
    {
        if (empty($phraseStems)) {
            return 0.0;
        }

        $found = 0;

        foreach ($phraseStems as $phraseStem) {
            if ($this->stemMatches($phraseStem, $questionStems)) {
                $found++;
            }
        }

        return $found / count($phraseStems);
    }

    private function stemMatches(string $stem, array $questionStems): bool
    {
        foreach ($questionStems as $questionStem) {
            if ($stem === $questionStem) {
                return true;
            }

            // "blearning" vs "learning": solo con raíces largas para evitar falsos positivos
            if (
                mb_strlen($stem) >= 5
                && mb_strlen($questionStem) >= 5
                && (str_contains($questionStem, $stem) || str_contains($stem, $questionStem))
            ) {
                return true;
            }
        }

        return false;
    }

    private function containsWords(string $haystack, string $needle): bool
    {
        return str_contains(' ' . $haystack . ' ', ' ' . $needle . ' ');
    }
}
