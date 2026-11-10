<?php

namespace App\Services;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Service de calcul des statistiques et du classement (RM-13, RM-14, RM-15, RM-19).
 */
class StatsService
{
    /**
     * Récupère les séances terminées éligibles pour les statistiques (RM-13).
     *
     * @return Collection<int, ClassSession>
     */
    public function getTerminatedSessions(?Course $course = null): Collection
    {
        $now = Carbon::now(config('app.timezone'));

        $query = ClassSession::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($now) {
                $q->whereNotNull('closed_at')
                    ->orWhere('ends_at', '<=', $now);
            })
            ->orderBy('starts_at');

        if ($course) {
            $query->where('course_id', $course->id);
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
    public function getStudentStats(Student $student, ?Collection $terminatedSessions = null): array
    {
        $sessions = $terminatedSessions ?? $this->getTerminatedSessions();

        // Une absence n'est comptée que pour les séances postérieures à l'inscription (RM-19 / D5)
        $enrolledAt = $student->enrolled_at;

        // Présences confirmées de l'étudiant
        $confirmedAttendances = Attendance::where('student_id', $student->id)
            ->where('status', 'confirmed')
            ->get()
            ->keyBy('class_session_id');

        // Absences justifiées
        $justifications = AbsenceJustification::where('student_id', $student->id)
            ->get()
            ->keyBy('class_session_id');

        $onTime = 0;
        $late = 0;
        $justified = 0;
        $unjustified = 0;
        $totalScore = 0.0;
        $history = [];

        foreach ($sessions as $session) {
            // Si l'étudiant n'était pas encore inscrit à cette séance, elle ne lui est pas comptabilisée
            if ($enrolledAt !== null && $session->starts_at->lessThan($enrolledAt->copy()->subHours(4))) {
                continue;
            }

            if ($confirmedAttendances->has($session->id)) {
                $att = $confirmedAttendances->get($session->id);
                $score = (float) $att->score;
                $totalScore += $score;

                if ($score >= 10.0) {
                    $onTime++;
                } else {
                    $late++;
                }

                $history[] = [
                    'session_id' => $session->id,
                    'date' => $session->starts_at->translatedFormat('d M Y'),
                    'status' => 'present',
                    'score' => $score,
                    'is_on_time' => ($score >= 10.0),
                ];
            } elseif ($justifications->has($session->id)) {
                $justified++;
                $history[] = [
                    'session_id' => $session->id,
                    'date' => $session->starts_at->translatedFormat('d M Y'),
                    'status' => 'justified',
                    'score' => null,
                    'is_on_time' => false,
                ];
            } else {
                $unjustified++;
                $history[] = [
                    'session_id' => $session->id,
                    'date' => $session->starts_at->translatedFormat('d M Y'),
                    'status' => 'unjustified',
                    'score' => 0.0,
                    'is_on_time' => false,
                ];
            }
        }

        $confirmedCount = $onTime + $late;
        // RM-13 : Séances comptabilisées = total des séances éligibles − absences justifiées
        $countedSessions = $confirmedCount + $unjustified;

        $averageScore = $countedSessions > 0
            ? round($totalScore / $countedSessions, 1)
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
    public function getLeaderboard(): Collection
    {
        $students = Student::whereNotNull('enrolled_at')->get();
        $terminatedSessions = $this->getTerminatedSessions();

        $rows = $students->map(function (Student $student) use ($terminatedSessions) {
            $stats = $this->getStudentStats($student, $terminatedSessions);

            return [
                'student' => $student,
                'stats' => $stats,
            ];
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
