<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service de recherche rapide et validation anti-doublon des étudiants & comptes.
 */
class StudentSearchService
{
    /**
     * Recherche multi-mots rapide des étudiants actifs par nom complet (Nom, Postnom, Prénom),
     * tolérante à l'ordre des mots et aux accents.
     *
     * @return Collection<int, Student>
     */
    public static function search(string $query, ?int $auditoireId = null, int $limit = 15): Collection
    {
        $tokens = TeamsMatchingService::extractOrderedTokens($query);
        if (empty($tokens)) {
            return new Collection;
        }

        $builder = Student::active()
            ->with(['user', 'auditoire']);

        if ($auditoireId !== null) {
            $builder->where('auditoire_id', $auditoireId);
        }

        $builder->where(function ($outer) use ($tokens, $query): void {
            // Chaque mot tapé doit correspondre à l'une des colonnes ou à name_key
            $outer->where(function ($andQuery) use ($tokens): void {
                foreach ($tokens as $token) {
                    $andQuery->where(function ($part) use ($token): void {
                        $part->where('name_key', 'LIKE', "%{$token}%")
                            ->orWhere('sorted_name_key', 'LIKE', "%{$token}%")
                            ->orWhere('last_name', 'LIKE', "%{$token}%")
                            ->orWhere('middle_name', 'LIKE', "%{$token}%")
                            ->orWhere('first_name', 'LIKE', "%{$token}%");
                    });
                }
            });

            $raw = trim($query);
            if ($raw !== '') {
                $andOrEmail = fn ($q) => $q->where('email', 'LIKE', "%{$raw}%");
                $outer->orWhereHas('user', $andOrEmail);
            }
        });

        return $builder->orderBy('last_name')
            ->orderBy('first_name')
            ->limit($limit)
            ->get();
    }

    /**
     * Recherche multi-mots rapide des utilisateurs (étudiant, CP, CPA) pour liaison Teams, etc.
     *
     * @return Collection<int, User>
     */
    public static function searchUsers(string $query, ?int $preferredAuditoireId = null, int $limit = 15): Collection
    {
        $tokens = TeamsMatchingService::extractOrderedTokens($query);
        $raw = trim($query);
        if (empty($tokens) && $raw === '') {
            return new Collection;
        }

        $builder = User::with('auditoire')
            ->whereIn('role', ['student', 'cp', 'cpa'])
            ->where(function ($outer) use ($tokens, $raw): void {
                if (! empty($tokens)) {
                    $outer->where(function ($andQuery) use ($tokens): void {
                        foreach ($tokens as $token) {
                            $andQuery->where(function ($part) use ($token): void {
                                $part->where('last_name', 'LIKE', "%{$token}%")
                                    ->orWhere('middle_name', 'LIKE', "%{$token}%")
                                    ->orWhere('first_name', 'LIKE', "%{$token}%");
                            });
                        }
                    });
                }

                if ($raw !== '') {
                    $outer->orWhere('email', 'LIKE', "%{$raw}%");
                }
            });

        if ($preferredAuditoireId !== null) {
            $builder->orderByRaw('CASE WHEN auditoire_id = ? THEN 0 ELSE 1 END', [$preferredAuditoireId]);
        }

        return $builder->orderBy('last_name')
            ->orderBy('first_name')
            ->limit($limit)
            ->get();
    }
}
