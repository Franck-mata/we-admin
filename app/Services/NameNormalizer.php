<?php

namespace App\Services;

use Illuminate\Support\Str;

class NameNormalizer
{
    /**
     * Normalise une chaîne quelconque :
     * - conversion en minuscules
     * - suppression des accents / diacritiques
     * - réduction des espaces multiples à un espace unique
     * - suppression des espaces en début et fin
     */
    public static function normalize(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        // Suppression des accents et conversion en ASCII
        $transliterated = Str::ascii($text);

        // Conversion en minuscules
        $lowered = mb_strtolower($transliterated, 'UTF-8');

        // Réduction des espaces blancs consécutifs
        $cleaned = preg_replace('/\s+/', ' ', $lowered);

        return trim((string) $cleaned);
    }

    /**
     * Génère la clé normalisée unique (name_key) pour un étudiant
     * à partir de son nom, postnom et prénom (RM-17).
     */
    public static function generateKey(?string $lastName, ?string $middleName, ?string $firstName): string
    {
        $parts = array_filter([
            self::normalize($lastName),
            self::normalize($middleName),
            self::normalize($firstName),
        ], fn (string $part): bool => $part !== '');

        return implode(' ', $parts);
    }

    /**
     * Génère une clé de tokens triés alphabétiquement et dédoublonnés
     * afin de détecter les doublons avec inversion d'ordre (ex: "KABILA JEAN" vs "JEAN KABILA").
     */
    public static function generateSortedKey(?string $lastName, ?string $middleName, ?string $firstName): string
    {
        $full = self::generateKey($lastName, $middleName, $firstName);
        if ($full === '') {
            return '';
        }

        $tokens = array_values(array_unique(array_filter(explode(' ', $full), fn (string $t): bool => $t !== '')));
        sort($tokens, SORT_STRING);

        return implode(' ', $tokens);
    }
}
