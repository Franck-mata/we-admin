<?php

namespace App\Services;

use App\Models\Auditoire;
use App\Models\Course;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class WeAdminCacheService
{
    private const KEY_AUDITOIRES_ACTIVE = 'weadmin.auditoires.active';

    private const KEY_MAIN_COURSES = 'weadmin.courses.main';

    private const KEY_LEADERBOARD_INDEX = 'weadmin.leaderboard.keys';

    /**
     * Récupère la liste des auditoires actifs depuis le cache (TTL 10 min).
     *
     * @return Collection<int, Auditoire>
     */
    public function activeAuditoires(): Collection
    {
        try {
            $cached = Cache::get(self::KEY_AUDITOIRES_ACTIVE);
            if ($cached instanceof Collection && ($cached->isEmpty() || $cached->first() instanceof Auditoire)) {
                return $cached;
            }
            Cache::forget(self::KEY_AUDITOIRES_ACTIVE);
        } catch (\Throwable) {
            // Repli direct en base si le cache est corrompu ou indisponible
        }

        $fresh = Auditoire::where('is_active', true)->orderBy('code')->get();

        try {
            Cache::put(self::KEY_AUDITOIRES_ACTIVE, $fresh, now()->addMinutes(10));
        } catch (\Throwable) {
        }

        return $fresh;
    }

    /**
     * Récupère le cours principal d'un auditoire depuis le cache (TTL 10 min).
     */
    public function mainCourseForAuditoire(?int $auditoireId, bool $fallbackToFirst = false): ?Course
    {
        $courses = null;

        try {
            $cached = Cache::get(self::KEY_MAIN_COURSES);
            if ($cached instanceof Collection && ($cached->isEmpty() || $cached->first() instanceof Course)) {
                $courses = $cached;
            } else {
                Cache::forget(self::KEY_MAIN_COURSES);
            }
        } catch (\Throwable) {
        }

        if (! $courses instanceof Collection) {
            $courses = Course::where('type', 'main')->get();
            try {
                Cache::put(self::KEY_MAIN_COURSES, $courses, now()->addMinutes(10));
            } catch (\Throwable) {
            }
        }

        if ($auditoireId !== null) {
            $match = $courses->firstWhere('auditoire_id', $auditoireId);

            return $match ?? ($fallbackToFirst ? $courses->first() : null);
        }

        return $courses->first();
    }

    /**
     * Met en cache le classement calculé par StatsService (TTL 5 min).
     * Protégé contre __PHP_Incomplete_Class sur hébergement mutualisé.
     *
     * @param  Closure(): Collection<int, mixed>  $callback
     * @return Collection<int, mixed>
     */
    public function rememberLeaderboard(?int $courseId, ?int $auditoireId, Closure $callback): Collection
    {
        $key = sprintf('weadmin.leaderboard.c%s.a%s', $courseId ?? 'all', $auditoireId ?? 'all');

        try {
            $cached = Cache::get($key);
            if ($cached instanceof Collection) {
                $first = $cached->first();
                if ($first === null || (is_array($first) && ($first['student'] ?? null) instanceof \App\Models\Student)) {
                    return $cached;
                }
            }
            Cache::forget($key);
        } catch (\Throwable) {
        }

        $fresh = $callback();

        try {
            $keys = Cache::get(self::KEY_LEADERBOARD_INDEX, []);
            if (! is_array($keys)) {
                $keys = [];
            }
            if (! in_array($key, $keys, true)) {
                $keys[] = $key;
                Cache::put(self::KEY_LEADERBOARD_INDEX, $keys, now()->addHours(2));
            }
            Cache::put($key, $fresh, now()->addMinutes(5));
        } catch (\Throwable) {
        }

        return $fresh;
    }

    /**
     * Invalide le cache des auditoires.
     */
    public function invalidateAuditoires(): void
    {
        Cache::forget(self::KEY_AUDITOIRES_ACTIVE);
    }

    /**
     * Invalide le cache des cours principaux.
     */
    public function invalidateCourses(): void
    {
        Cache::forget(self::KEY_MAIN_COURSES);
    }

    /**
     * Invalide toutes les entrées en cache du classement.
     */
    public function invalidateLeaderboard(): void
    {
        $keys = Cache::get(self::KEY_LEADERBOARD_INDEX, []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        Cache::forget(self::KEY_LEADERBOARD_INDEX);
    }

    /**
     * Invalide l'ensemble des caches métier.
     */
    public function invalidateAll(): void
    {
        $this->invalidateAuditoires();
        $this->invalidateCourses();
        $this->invalidateLeaderboard();
    }
}
