<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Service de calcul des statistiques et du classement (RM-13, RM-14, RM-15, RM-19).
 */
class StatsService
{
    public function __construct(
        protected ?WeAdminCacheService $cacheService = null
    ) {
        $this->cacheService ??= app(WeAdminCacheService::class);
    }

    /**
     * Récupère les séances terminées éligibles pour les statistiques (RM-13).
     *
     * @return Collection<int, ClassSession>
     */
    public function getTerminatedSessions(?Course $course = null, ?int $auditoireId = null): Collection
    {
        $query = ClassSession::query()
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('closed_at')
            ->where(function ($q) {
                $q->whereNull('session_type')
                    ->orWhere('session_type', 'main');
            })
            ->orderBy('starts_at');

        if ($course) {
            $query->where('course_id', $course->id);
        }

        if ($auditoireId !== null) {
            $query->where('auditoire_id', $auditoireId);
        }

        return $query->get();
    }

    /**
     * Calcule le profil complet de présence d'un étudiant (RM-13).
     *
     * @return array{
     *     counted_sessions: int,
     *     on_time_count: int,
     *     late_count: int,
     *     confirmed_count: int,
     *     justified_count: int,
     *     unjustified_count: int,
     *     total_score: float,
     *     average_score: float,
     *     attendance_rate: float,
     *     history: array<int, array{session_id: int, date: string, status: string, score: ?float, is_on_time: bool}>
     * }
     */
    public function getStudentStats(
        Student $student,
        ?Collection $terminatedSessions = null,
        bool $includeHistory = true
    ): array {
        $sessions = $terminatedSessions ?? $this->getTerminatedSessions(auditoireId: $student->auditoire_id);

        // Une absence n'est comptée que pour les séances postérieures à l'inscription (RM-19 / D5)
        $enrolledAt = $student->enrolled_at;

        // Présences confirmées de l'étudiant
        $confirmedAttendances = $student->relationLoaded('attendances')
            ? $student->attendances->keyBy('class_session_id')
            : $student->attendances()->where('status', 'confirmed')->get()->keyBy('class_session_id');

        $justifications = $student->relationLoaded('absenceJustifications')
            ? $student->absenceJustifications->keyBy('class_session_id')
            : $student->absenceJustifications()
                ->where('status', 'justified')
                ->get()
                ->keyBy('class_session_id');

        $onTime = 0;
        $late = 0;
        $justified = 0;
        $gradedJustified = 0;
        $unjustified = 0;
        $totalScore = 0.0;
        $history = [];

        foreach ($sessions as $session) {
            if ($session->auditoire_id && $student->auditoire_id && (int) $session->auditoire_id !== (int) $student->auditoire_id) {
                continue;
            }

            $hasConfirmedAttendance = $confirmedAttendances->has($session->id);
            $hasJustification = $justifications->has($session->id);

            // Si l'étudiant a une présence confirmée ou une justification enregistrée pour cette séance,
            // elle lui est TOUJOURS comptabilisée même si la date d'inscription enrolled_at est postérieure.
            if (! $hasConfirmedAttendance && ! $hasJustification) {
                if ($enrolledAt !== null && $session->starts_at->lessThan($enrolledAt->copy()->subHours(4))) {
                    continue;
                }
                if ($enrolledAt === null) {
                    continue;
                }
            }

            if ($hasConfirmedAttendance) {
                $att = $confirmedAttendances->get($session->id);
                $score = (float) $att->score;
                $totalScore += $score;

                if ($score >= 10.0) {
                    $onTime++;
                } else {
                    $late++;
                }

                if ($includeHistory) {
                    $history[] = [
                        'session_id' => $session->id,
                        'date' => $session->starts_at->translatedFormat('d M Y'),
                        'status' => 'present',
                        'score' => $score,
                        'is_on_time' => ($score >= 10.0),
                    ];
                }
            } elseif ($justifications->has($session->id)) {
                $justification = $justifications->get($session->id);
                $score = $justification->score === null ? null : (float) $justification->score;
                $justified++;
                if ($score !== null) {
                    $totalScore += $score;
                    $gradedJustified++;
                }
                if ($includeHistory) {
                    $history[] = [
                        'session_id' => $session->id,
                        'date' => $session->starts_at->translatedFormat('d M Y'),
                        'status' => 'justified',
                        'score' => $score,
                        'is_on_time' => false,
                    ];
                }
            } else {
                $unjustified++;
                if ($includeHistory) {
                    $history[] = [
                        'session_id' => $session->id,
                        'date' => $session->starts_at->translatedFormat('d M Y'),
                        'status' => 'unjustified',
                        'score' => 0.0,
                        'is_on_time' => false,
                    ];
                }
            }
        }

        $confirmedCount = $onTime + $late;
        // RM-13 : Séances comptabilisées = total des séances éligibles − absences justifiées
        $countedSessions = $confirmedCount + $unjustified;

        $scoredSessions = $countedSessions + $gradedJustified;
        $averageScore = $scoredSessions > 0
            ? round($totalScore / $scoredSessions, 1)
            : 0.0;

        $attendanceRate = $countedSessions > 0
            ? round(($confirmedCount / $countedSessions) * 100, 1)
            : 0.0;

        return [
            'counted_sessions' => $countedSessions,
            'on_time_count' => $onTime,
            'late_count' => $late,
            'confirmed_count' => $confirmedCount,
            'justified_count' => $justified,
            'unjustified_count' => $unjustified,
            'total_score' => round($totalScore, 1),
            'average_score' => $averageScore,
            'attendance_rate' => $attendanceRate,
            'history' => $history,
        ];
    }

    /**
     * Calcule le classement officiel de tous les étudiants inscrits (RM-14).
     *
     * Tri :
     * 1. Taux de présence décroissant
     * 2. Moyenne /10 décroissante
     * 3. Nom croissant
     *
     * @return Collection<int, array{student: Student, stats: array}>
     */
    public function getLeaderboard(?Course $course = null, ?int $auditoireId = null): Collection
    {
        return $this->cacheService->rememberLeaderboard($course?->id, $auditoireId, function () use ($course, $auditoireId): Collection {
            $terminatedSessions = $this->getTerminatedSessions($course, $auditoireId);
            $sessionIds = $terminatedSessions->modelKeys();

            $rows = collect();

            $studentQuery = Student::query()
                ->active()
                ->select(['id', 'user_id', 'auditoire_id', 'last_name', 'middle_name', 'first_name', 'name_key', 'enrolled_at'])
                ->with([
                    'auditoire',
                    'attendances' => fn ($query) => $query
                        ->select(['id', 'student_id', 'class_session_id', 'score'])
                        ->where('status', 'confirmed')
                        ->whereIn('class_session_id', $sessionIds),
                    'absenceJustifications' => fn ($query) => $query
                        ->select(['id', 'student_id', 'class_session_id', 'score'])
                        ->where('status', 'justified')
                        ->whereIn('class_session_id', $sessionIds),
                ]);

            if ($auditoireId !== null) {
                $studentQuery->where('auditoire_id', $auditoireId);
            }

            $studentQuery->chunkById(100, function ($students) use ($terminatedSessions, $rows): void {
                foreach ($students as $student) {
                    $stats = $this->getStudentStats($student, $terminatedSessions, includeHistory: false);
                    $student->unsetRelation('attendances');
                    $student->unsetRelation('absenceJustifications');

                    $rows->push([
                        'student' => $student,
                        'stats' => $stats,
                    ]);
                }
            });

            // RM-14 : Tri rigoureux
            return $rows->sort(function ($a, $b) {
                // 1. Taux décroissant
                if ($a['stats']['attendance_rate'] !== $b['stats']['attendance_rate']) {
                    return $b['stats']['attendance_rate'] <=> $a['stats']['attendance_rate'];
                }
                // 2. Moyenne décroissante
                if ($a['stats']['average_score'] !== $b['stats']['average_score']) {
                    return $b['stats']['average_score'] <=> $a['stats']['average_score'];
                }

                // 3. Nom croissant
                return strcasecmp($a['student']->name_key, $b['student']->name_key);
            })->values();
        });
    }

    /**
     * Statistiques d'une séance spécifique pour le tableau de bord du titulaire.
     *
     * @return array{
     *     confirmed_count: int,
     *     pending_count: int,
     *     average_score: float,
     *     on_time_count: int,
     *     late_count: int,
     *     score_distribution: array<int, int>
     * }
     */
    public function getSessionStats(ClassSession $session): array
    {
        $attendances = Attendance::where('class_session_id', $session->id)->get();

        $confirmed = $attendances->where('status', 'confirmed');
        $pending = $attendances->where('status', 'pending');

        $confirmedCount = $confirmed->count();
        $pendingCount = $pending->count();

        $onTime = $confirmed->where('score', '>=', 10.0)->count();
        $late = $confirmed->where('score', '<', 10.0)->count();

        $averageScore = $confirmedCount > 0
            ? round($confirmed->avg('score'), 1)
            : 0.0;

        // Répartition des cotes de 0 à 10
        $scoreDistribution = array_fill(0, 11, 0);
        foreach ($confirmed as $att) {
            $bracket = (int) round($att->score);
            if (isset($scoreDistribution[$bracket])) {
                $scoreDistribution[$bracket]++;
            }
        }

        return [
            'confirmed_count' => $confirmedCount,
            'pending_count' => $pendingCount,
            'average_score' => $averageScore,
            'on_time_count' => $onTime,
            'late_count' => $late,
            'score_distribution' => $scoreDistribution,
        ];
    }
}
