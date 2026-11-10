<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use App\Services\SessionStateService;
use App\Services\StatsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected StatsService $statsService
    ) {}

    /**
     * Tableau de bord principal du titulaire (Section 4.1 & 10.4).
     */
    public function index(): View
    {
        $course = Course::first();
        $activeSession = $this->sessionStateService->getActiveOpenSession();
        $terminatedSessions = $this->statsService->getTerminatedSessions($course);

        // Statistiques de la séance du jour (ou active)
        $todayStats = [
            'confirmed_count' => 0,
            'pending_count' => 0,
            'average_score' => 0.0,
            'on_time_count' => 0,
            'late_count' => 0,
            'score_distribution' => array_fill(0, 11, 0),
        ];

        if ($activeSession) {
            $todayStats = $this->statsService->getSessionStats($activeSession);
        } else {
            $latestToday = ClassSession::whereDate('starts_at', Carbon::today(config('app.timezone')))
                ->orderByDesc('starts_at')
                ->first();
            if ($latestToday) {
                $todayStats = $this->statsService->getSessionStats($latestToday);
            }
        }

        // Taux de présence moyen global sur le cours
        $leaderboard = $this->statsService->getLeaderboard();
        $averageAttendanceRate = $leaderboard->count() > 0
            ? round($leaderboard->avg(fn ($row) => $row['stats']['attendance_rate']), 1)
            : 0.0;

        // Évolution de la présence par séance (courbe)
        $sessionTrend = $terminatedSessions->map(function (ClassSession $s) {
            $confirmed = Attendance::where('class_session_id', $s->id)->where('status', 'confirmed')->count();

            return [
                'date' => $s->starts_at->translatedFormat('d M'),
                'count' => $confirmed,
            ];
        });

        return view('teacher.dashboard', [
            'course' => $course,
            'activeSession' => $activeSession,
            'todayStats' => $todayStats,
            'averageAttendanceRate' => $averageAttendanceRate,
            'sessionTrend' => $sessionTrend,
            'topStudents' => $leaderboard->take(5),
            'totalStudentsCount' => Student::whereNotNull('enrolled_at')->count(),
        ]);
    }

    /**
     * Écran central d'appel nominal en temps réel (Section 4.1 & 6.3).
     */
    public function today(): View
    {
        $activeSession = $this->sessionStateService->getActiveOpenSession();
        if (! $activeSession) {
            $activeSession = ClassSession::whereDate('starts_at', Carbon::today(config('app.timezone')))
                ->orderByDesc('starts_at')
                ->first();
        }

        $attendances = collect();
        $absents = collect();

        if ($activeSession) {
            $attendances = Attendance::with(['student.user', 'addedByUser'])
                ->where('class_session_id', $activeSession->id)
                ->orderByDesc('arrived_at')
                ->get();

            $confirmedStudentIds = $attendances->where('status', 'confirmed')->pluck('student_id');
            $justified = AbsenceJustification::where('class_session_id', $activeSession->id)
                ->get()
                ->keyBy('student_id');

            $absents = Student::whereNotNull('enrolled_at')
                ->whereNotIn('id', $confirmedStudentIds)
                ->orderBy('last_name')
                ->get()
                ->map(function ($st) use ($justified) {
                    $justif = $justified->get($st->id);
                    $st->is_justified = $justif !== null;
                    $st->justification_reason = $justif?->reason;

                    return $st;
                });
        }

        return view('teacher.today', [
            'activeSession' => $activeSession,
            'attendances' => $attendances,
            'absents' => $absents,
        ]);
    }

    /**
     * Archive des séances passées (Section 4.1).
     */
    public function archive(): View
    {
        $sessions = ClassSession::withCount([
            'attendances as confirmed_count' => fn ($q) => $q->where('status', 'confirmed'),
            'attendances as pending_count' => fn ($q) => $q->where('status', 'pending'),
        ])
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('teacher.archive.index', [
            'sessions' => $sessions,
        ]);
    }

    /**
     * Fiche d'appel d'une séance archivée avec modifications possibles (Section 4.1).
     */
    public function archiveShow(ClassSession $session): View
    {
        $attendances = Attendance::with(['student.user', 'addedByUser'])
            ->where('class_session_id', $session->id)
            ->orderByDesc('arrived_at')
            ->get();

        $confirmedStudentIds = $attendances->where('status', 'confirmed')->pluck('student_id');
        $justified = AbsenceJustification::where('class_session_id', $session->id)->get()->keyBy('student_id');

        $absents = Student::whereNotNull('enrolled_at')
            ->whereNotIn('id', $confirmedStudentIds)
            ->orderBy('last_name')
            ->get()
            ->map(function ($st) use ($justified) {
                $justif = $justified->get($st->id);
                $st->is_justified = $justif !== null;
                $st->justification_reason = $justif?->reason;

                return $st;
            });

        return view('teacher.archive.show', [
            'session' => $session,
            'attendances' => $attendances,
            'absents' => $absents,
        ]);
    }

    /**
     * Liste des étudiants inscrits et classement officiel (Section 4.1 & RM-14).
     */
    public function students(Request $request): View
    {
        $leaderboard = $this->statsService->getLeaderboard();

        return view('teacher.students.index', [
            'leaderboard' => $leaderboard,
        ]);
    }
}
