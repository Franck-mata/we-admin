<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Services\SessionStateService;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected StatsService $statsService
    ) {}

    /**
     * Tableau de bord de l'étudiant (Section 4.3).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();
        $auditoireId = $user->auditoire_id ?? $student?->auditoire_id;
        $openMainSession = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $auditoireId);
        $openActivitySession = $this->sessionStateService->getActiveOpenSession(null, null, 'activity', $auditoireId);
        $activeSession = $openMainSession ?? $openActivitySession;

        // Vérifie si l'étudiant a déjà scanné ou a une présence dans la séance active (cours ou activité)
        $activeAttendance = null;
        if ($activeSession && $student) {
            $activeAttendance = Attendance::where('class_session_id', $activeSession->id)
                ->where('student_id', $student->id)
                ->first();
        }
        $activeActivityAttendance = null;
        if ($openActivitySession && $student) {
            $activeActivityAttendance = Attendance::where('class_session_id', $openActivitySession->id)
                ->where('student_id', $student->id)
                ->first();
        }
        $hasScannedActiveSession = ($activeAttendance !== null);

        $stats = $student ? $this->statsService->getStudentStats($student) : [
            'counted_sessions' => 0,
            'on_time_count' => 0,
            'late_count' => 0,
            'confirmed_count' => 0,
            'justified_count' => 0,
            'unjustified_count' => 0,
            'average_score' => 0.0,
            'attendance_rate' => 0.0,
            'history' => [],
        ];

        // Récentes séances avec statuts en temps réel pour l'étudiant
        $recentSessions = collect();
        $recentActivitySessions = collect();
        if ($student) {
            $recentSessionsQuery = ClassSession::query()
                ->with([
                    'course',
                    'attendances' => fn ($q) => $q->where('student_id', $student->id),
                    'absenceJustifications' => fn ($q) => $q->where('student_id', $student->id),
                ])
                ->where('status', '!=', 'cancelled')
                ->where('session_type', 'main');

            if ($auditoireId) {
                $recentSessionsQuery->where('auditoire_id', $auditoireId);
            }

            $recentSessions = $recentSessionsQuery->orderByDesc('starts_at')
                ->take(6)
                ->get();

            $recentActivitySessionsQuery = ClassSession::query()
                ->with([
                    'course',
                    'attendances' => fn ($q) => $q->where('student_id', $student->id),
                ])
                ->where('status', '!=', 'cancelled')
                ->where('session_type', 'activity');

            if ($auditoireId) {
                $recentActivitySessionsQuery->where('auditoire_id', $auditoireId);
            }

            $recentActivitySessions = $recentActivitySessionsQuery->orderByDesc('starts_at')
                ->take(6)
                ->get();
        }

        return view('student.dashboard', [
            'student' => $student,
            'activeSession' => $activeSession,
            'openMainSession' => $openMainSession,
            'openActivitySession' => $openActivitySession,
            'activeAttendance' => $activeAttendance,
            'activeActivityAttendance' => $activeActivityAttendance,
            'hasScannedActiveSession' => $hasScannedActiveSession,
            'stats' => $stats,
            'recentSessions' => $recentSessions,
            'recentActivitySessions' => $recentActivitySessions,
        ]);
    }

    /**
     * Écran de scan de la caméra (Section 11.2).
     */
    public function scan(Request $request): View
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();
        $auditoireId = $user->auditoire_id ?? $student?->auditoire_id;
        $openMainSession = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $auditoireId);
        $openActivitySession = $this->sessionStateService->getActiveOpenSession(null, null, 'activity', $auditoireId);
        $activeSession = $openMainSession ?? $openActivitySession;

        return view('student.scan', [
            'activeSession' => $activeSession,
            'openMainSession' => $openMainSession,
            'openActivitySession' => $openActivitySession,
        ]);
    }

    /**
     * Historique complet des présences.
     */
    public function history(Request $request): View
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();
        $auditoireId = $user->auditoire_id ?? $student?->auditoire_id;

        $sessions = collect();
        if ($student) {
            $sessionsQuery = ClassSession::query()
                ->with([
                    'course',
                    'attendances' => fn ($query) => $query->where('student_id', $student->id),
                    'absenceJustifications' => fn ($query) => $query->where('student_id', $student->id),
                ])
                ->where('status', '!=', 'cancelled');

            if ($auditoireId) {
                $sessionsQuery->where('auditoire_id', $auditoireId);
            }

            $sessions = $sessionsQuery->where(function ($query): void {
                $query->whereNotNull('closed_at')
                    ->orWhere('ends_at', '<=', now());
            })
                ->where(function ($query) use ($student): void {
                    // La séance est visible si l'étudiant y a une présence enregistrée, une justification,
                    // ou si elle s'est déroulée après son inscription
                    $query->whereHas('attendances', fn ($q) => $q->where('student_id', $student->id))
                        ->orWhereHas('absenceJustifications', fn ($q) => $q->where('student_id', $student->id));

                    if ($student->enrolled_at) {
                        $query->orWhere('starts_at', '>=', $student->enrolled_at->copy()->subHours(4));
                    }
                })
                ->orderByDesc('starts_at')
                ->paginate(15);
        }

        return view('student.history', [
            'student' => $student,
            'sessions' => $sessions,
        ]);
    }
}
