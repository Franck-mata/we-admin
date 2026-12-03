<?php

namespace App\Services;

use App\Models\TeamsAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeamsMatchingService
{
    /**
     * Normalise un nom pour la comparaison :
     * - minuscules
     * - suppression des accents
     * - tri alphabétique des mots (bag of words)
     */
    public static function normalizeForMatching(string $name): string
    {
        $normalized = NameNormalizer::normalize($name);
        $words = preg_split('/\s+/', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        sort($words);

        return implode(' ', $words);
    }

    /**
     * Recherche un utilisateur WeAdmin (étudiant, CP ou CPA) correspondant à un compte Teams.
     */
    public function findMatchingUser(string $fullName): ?User
    {
        $targetBag = self::normalizeForMatching($fullName);
        if (empty($targetBag)) {
            return null;
        }

        $targetWords = explode(' ', $targetBag);

        // Récupérer les utilisateurs (étudiants, CP, CPA)
        $users = User::whereIn('role', ['student', 'cp', 'cpa'])
            ->get();

        foreach ($users as $user) {
            $userFullName = trim("{$user->last_name} {$user->middle_name} {$user->first_name}");
            $userBag = self::normalizeForMatching($userFullName);

            // 1. Correspondance exacte par sac de mots
            if ($userBag === $targetBag) {
                return $user;
            }

            // 2. Si au moins 2 mots correspondent et couvrent les composants clés
            $userWords = explode(' ', $userBag);
            $intersect = array_intersect($targetWords, $userWords);

            if (count($intersect) >= 2 && (count($intersect) === count($targetWords) || count($intersect) === count($userWords))) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Tente de lier automatiquement tous les comptes Teams non attribués aux utilisateurs existants.
     */
    public function syncAllUnlinked(): int
    {
        $unlinked = TeamsAccount::whereNull('user_id')->get();
        $linkedCount = 0;

        foreach ($unlinked as $account) {
            $matchedUser = $this->findMatchingUser($account->full_name);
            if ($matchedUser) {
                $account->update(['user_id' => $matchedUser->id]);
                $linkedCount++;
            }
        }

        return $linkedCount;
    }

    /**
     * Importe des données brutes (liste de [full_name, email, password]).
     */
    public function importAccounts(array $rows, ?User $importer = null): array
    {
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, $importer, &$created, &$updated) {
            foreach ($rows as $row) {
                $fullName = trim($row['full_name'] ?? '');
                $email = trim(mb_strtolower($row['email'] ?? ''));
                $password = trim($row['password'] ?? '');

                if (empty($fullName) || empty($email) || empty($password)) {
                    continue;
                }

                $normalized = self::normalizeForMatching($fullName);
                $matchedUser = $this->findMatchingUser($fullName);

                $account = TeamsAccount::where('teams_email', $email)->first();

                if ($account) {
                    $account->update([
                        'full_name' => $fullName,
                        'normalized_name' => $normalized,
                        'initial_password' => $password,
                        'user_id' => $matchedUser ? $matchedUser->id : $account->user_id,
                    ]);
                    $updated++;
                } else {
                    TeamsAccount::create([
                        'full_name' => $fullName,
                        'normalized_name' => $normalized,
                        'teams_email' => $email,
                        'initial_password' => $password,
                        'user_id' => $matchedUser?->id,
                        'imported_by' => $importer?->id,
                    ]);
                    $created++;
                }
            }
        });

        return ['created' => $created, 'updated' => $updated];
    }
}
