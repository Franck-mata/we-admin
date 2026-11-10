<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service de recherche et validation anti-doublon des étudiants.
 */
class StudentSearchService
{
    /**
     * Recherche des étudiants par nom normalisé pour éviter les doublons (RM-17).
     */
    public static function search(string $query): Collection
    {
        $normalized = NameNormalizer::normalize($query);

        return Student::where('name_key', 'LIKE', "%{$normalized}%")
            ->orWhere('last_name', 'LIKE', "%{$query}%")
            ->orWhere('first_name', 'LIKE', "%{$query}%")
            ->limit(10)
            ->get();
    }
}
