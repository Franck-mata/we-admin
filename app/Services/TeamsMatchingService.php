<?php

namespace App\Services;

use App\Models\TeamsAccount;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeamsMatchingService
{
    /**
     * Normalise un nom pour la comparaison :
     * - suppression des tirets, apostrophes et ponctuations
     * - minuscules + suppression des accents
     * - tri alphabétique des mots (bag of words)
     */
    public static function normalizeForMatching(string $name): string
    {
        $cleaned = preg_replace('/[\-\'’`.,_;:\/\\\\()]+/u', ' ', $name) ?? $name;
        $normalized = NameNormalizer::normalize($cleaned);
        $words = preg_split('/\s+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        sort($words, SORT_STRING);

        return implode(' ', array_unique($words));
    }

    /**
     * Extrait les mots normalisés (dans l'ordre) d'un nom complet.
     *
     * @return list<string>
     */
    public static function extractOrderedTokens(string $name): array
    {
        $cleaned = preg_replace('/[\-\'’`.,_;:\/\\\\()]+/u', ' ', $name) ?? $name;
        $normalized = NameNormalizer::normalize($cleaned);

        return preg_split('/\s+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Recherche l'utilisateur WeAdmin (étudiant, CP ou CPA) correspondant le mieux à un compte Teams.
     *
     * @param  Collection<int, User>|null  $preloadedUsers
     * @param  array<int, int>  $alreadyAssignedUserIds
     */
    public function findMatchingUser(
        string $fullName,
        ?string $teamsEmail = null,
        ?Collection $preloadedUsers = null,
        array $alreadyAssignedUserIds = []
    ): ?User {
        $targetOrdered = self::extractOrderedTokens($fullName);
        if (empty($targetOrdered)) {
            return null;
        }

        $targetWords = array_values(array_unique($targetOrdered));
        sort($targetWords, SORT_STRING);
        $targetBag = implode(' ', $targetWords);
        $targetSequential = implode(' ', $targetOrdered);

        $users = $preloadedUsers ?? User::with('student')
            ->whereIn('role', ['student', 'cp', 'cpa'])
            ->get();

        // Exclure en priorité les utilisateurs déjà liés à un compte Teams si un meilleur ou autre libre existe
        $bestUser = null;
        $bestScore = 0;

        $emailLocal = '';
        if (! empty($teamsEmail) && str_contains($teamsEmail, '@')) {
            $emailLocal = NameNormalizer::normalize(
                preg_replace('/[^a-zA-Z]/', ' ', strstr($teamsEmail, '@', true) ?: '') ?? ''
            );
            $emailLocal = str_replace(' ', '', $emailLocal);
        }

        foreach ($users as $user) {
            if (in_array($user->id, $alreadyAssignedUserIds, true)) {
                continue;
            }

            $score = $this->scoreCandidate($user, $targetSequential, $targetBag, $targetWords, $emailLocal);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestUser = $user;
            }
        }

        return $bestScore >= 65 ? $bestUser : null;
    }

    /**
     * Calcule un score de correspondance entre un utilisateur WeAdmin et un nom Teams.
     *
     * @param  list<string>  $targetWords
     */
    private function scoreCandidate(
        User $user,
        string $targetSequential,
        string $targetBag,
        array $targetWords,
        string $emailLocal
    ): int {
        $userName = trim("{$user->last_name} {$user->middle_name} {$user->first_name}");
        $userOrdered = self::extractOrderedTokens($userName);

        // Vérifier aussi la fiche étudiante liée si elle contient un nom plus complet
        $variants = [$userOrdered];
        if ($user->relationLoaded('student') && $user->student) {
            $studentOrdered = self::extractOrderedTokens(
                trim("{$user->student->last_name} {$user->student->middle_name} {$user->student->first_name}")
            );
            if (! empty($studentOrdered)) {
                $variants[] = $studentOrdered;
            }
        }

        $maxScore = 0;

        foreach ($variants as $candidateOrdered) {
            if (empty($candidateOrdered)) {
                continue;
            }

            $candidateSequential = implode(' ', $candidateOrdered);
            $candidateWords = array_values(array_unique($candidateOrdered));
            sort($candidateWords, SORT_STRING);
            $candidateBag = implode(' ', $candidateWords);

            // 1. Correspondance exacte mot à mot dans l'ordre
            if ($candidateSequential === $targetSequential) {
                return 100;
            }

            // 2. Correspondance exacte par sac de mots (ordre inversé autorisé)
            if ($candidateBag === $targetBag) {
                $maxScore = max($maxScore, 95);

                continue;
            }

            // 3. Tous les mots d'un côté sont présents dans l'autre (ex: sans postnom ou postnom omis)
            $intersect = array_values(array_intersect($targetWords, $candidateWords));
            $minCount = min(count($targetWords), count($candidateWords));

            if (count($intersect) >= 2 && count($intersect) === $minCount) {
                $score = 75 + (count($intersect) * 4);
                $maxScore = max($maxScore, $score);

                continue;
            }

            // 4. Correspondance tolérante (faute de frappe <= 1 caractère sur un mot quand >= 2 mots matchent)
            $matchedCount = 0;
            foreach ($targetWords as $tw) {
                foreach ($candidateWords as $cw) {
                    if ($tw === $cw || (strlen($tw) >= 4 && strlen($cw) >= 4 && levenshtein($tw, $cw) <= 1)) {
                        $matchedCount++;
                        break;
                    }
                }
            }

            if ($matchedCount >= 2 && $matchedCount >= $minCount) {
                $maxScore = max($maxScore, 70 + $matchedCount * 2);
            }

            // 5. Fallback via préfixe de l'adresse e-mail Teams (ex: aganze.muderhwadavid@... contient nom+prénom)
            if ($emailLocal !== '' && count($candidateWords) >= 2) {
                $containedInEmail = 0;
                foreach ($candidateWords as $cw) {
                    if (strlen($cw) >= 3 && str_contains($emailLocal, $cw)) {
                        $containedInEmail++;
                    }
                }
                if ($containedInEmail >= 2 && $containedInEmail >= min(2, count($candidateWords))) {
                    $maxScore = max($maxScore, 68 + $containedInEmail * 3);
                }
            }
        }

        return $maxScore;
    }

    /**
     * Tente de lier automatiquement tous les comptes Teams non attribués aux utilisateurs existants.
     */
    public function syncAllUnlinked(): int
    {
        $unlinked = TeamsAccount::whereNull('user_id')->get();
        if ($unlinked->isEmpty()) {
            return 0;
        }

        $users = User::with('student')
            ->whereIn('role', ['student', 'cp', 'cpa'])
            ->get();

        $assignedUserIds = TeamsAccount::whereNotNull('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $linkedCount = 0;

        foreach ($unlinked as $account) {
            $matchedUser = $this->findMatchingUser(
                fullName: $account->full_name,
                teamsEmail: $account->teams_email,
                preloadedUsers: $users,
                alreadyAssignedUserIds: $assignedUserIds
            );

            if ($matchedUser) {
                $account->update(['user_id' => $matchedUser->id]);
                $assignedUserIds[] = (int) $matchedUser->id;
                $linkedCount++;
            }
        }

        return $linkedCount;
    }

    /**
     * Lie automatiquement un compte Teams en attente à un utilisateur venant de s'inscrire ou mettre à jour son nom.
     */
    public function syncForUser(User $user): ?TeamsAccount
    {
        if (! in_array($user->role, ['student', 'cp', 'cpa'], true)) {
            return null;
        }

        $alreadyLinked = TeamsAccount::where('user_id', $user->id)->first();
        if ($alreadyLinked) {
            return $alreadyLinked;
        }

        $user->loadMissing('student');
        $singleCollection = new Collection([$user]);

        $unlinkedAccounts = TeamsAccount::whereNull('user_id')->get();
        $bestAccount = null;
        $bestScore = 0;

        foreach ($unlinkedAccounts as $account) {
            $targetOrdered = self::extractOrderedTokens($account->full_name);
            if (empty($targetOrdered)) {
                continue;
            }
            $targetWords = array_values(array_unique($targetOrdered));
            sort($targetWords, SORT_STRING);
            $targetBag = implode(' ', $targetWords);
            $targetSequential = implode(' ', $targetOrdered);

            $emailLocal = '';
            if (! empty($account->teams_email) && str_contains($account->teams_email, '@')) {
                $emailLocal = NameNormalizer::normalize(
                    preg_replace('/[^a-zA-Z]/', ' ', strstr($account->teams_email, '@', true) ?: '') ?? ''
                );
                $emailLocal = str_replace(' ', '', $emailLocal);
            }

            $score = $this->scoreCandidate($user, $targetSequential, $targetBag, $targetWords, $emailLocal);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestAccount = $account;
            }
        }

        if ($bestAccount && $bestScore >= 65) {
            $bestAccount->update(['user_id' => $user->id]);

            return $bestAccount;
        }

        return null;
    }

    /**
     * Importe des données brutes (liste de [full_name, email, password]) et effectue le matching automatique.
     *
     * @return array{created: int, updated: int, linked: int}
     */
    public function importAccounts(array $rows, ?User $importer = null): array
    {
        $created = 0;
        $updated = 0;
        $linked = 0;

        $users = User::with('student')
            ->whereIn('role', ['student', 'cp', 'cpa'])
            ->get();

        $assignedUserIds = TeamsAccount::whereNotNull('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($rows, $importer, $users, &$assignedUserIds, &$created, &$updated, &$linked): void {
            foreach ($rows as $row) {
                $fullName = trim((string) ($row['full_name'] ?? ''));
                $email = trim(mb_strtolower((string) ($row['email'] ?? ''), 'UTF-8'));
                $password = trim((string) ($row['password'] ?? ''));

                if ($fullName === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                if ($password === '') {
                    $password = 'Isipa2026';
                }

                $normalized = self::normalizeForMatching($fullName);
                $account = TeamsAccount::where('teams_email', $email)->first();

                $matchedUser = null;
                if (! $account || $account->user_id === null) {
                    $matchedUser = $this->findMatchingUser(
                        fullName: $fullName,
                        teamsEmail: $email,
                        preloadedUsers: $users,
                        alreadyAssignedUserIds: $assignedUserIds
                    );
                }

                if ($account) {
                    $newUserId = $account->user_id ?? $matchedUser?->id;
                    $account->update([
                        'full_name' => $fullName,
                        'normalized_name' => $normalized,
                        'initial_password' => $password,
                        'user_id' => $newUserId,
                    ]);
                    if ($matchedUser && ! in_array((int) $matchedUser->id, $assignedUserIds, true)) {
                        $assignedUserIds[] = (int) $matchedUser->id;
                        $linked++;
                    }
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
                    if ($matchedUser) {
                        $assignedUserIds[] = (int) $matchedUser->id;
                        $linked++;
                    }
                    $created++;
                }
            }
        });

        return ['created' => $created, 'updated' => $updated, 'linked' => $linked];
    }
}
