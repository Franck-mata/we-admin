<?php

namespace App\Http\Controllers\Cp;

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
     * Tableau de bord CP / CPA.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();
        $auditoireId = $user->auditoire_id ?? $student?->auditoire_id;
        $activeSession = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $auditoireId);
        $todayAttendances = collect();
        $stats = [
            'total_scans' => 0,
            'pending_scans' => 0,
            'confirmed_scans' => 0,
        ];

        if ($activeSession) {
            $todayAttendances = Attendance::with('student')
                ->where('class_session_id', $activeSession->id)
                ->orderByDesc('arrived_at')
                ->take(10)
                ->get();

            $sessionStats = $this->statsService->getSessionStats($activeSession);
            $stats['total_scans'] = $sessionStats['confirmed_count'] + $sessionStats['pending_count'];
            $stats['pending_scans'] = $sessionStats['pending_count'];
            $stats['confirmed_scans'] = $sessionStats['confirmed_count'];
        }

        // Statistiques personnelles et séances de l'étudiant CP/CPA
        $personalStats = $student ? $this->statsService->getStudentStats($student) : [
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

        $recentSessions = collect();
        if ($student) {
            $recentSessions = ClassSession::query()
                ->with([
                    'course',
                    'attendances' => fn ($q) => $q->where('student_id', $student->id),
                    'absenceJustifications' => fn ($q) => $q->where('student_id', $student->id),
                ])
                ->where('status', '!=', 'cancelled')
                ->where('session_type', 'main')
                ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
                ->orderByDesc('starts_at')
                ->take(6)
                ->get();
        }

        $activeActivitySession = ClassSession::with('course')
            ->where('session_type', 'activity')
            ->where('owner_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereNull('closed_at')
            ->orderByDesc('starts_at')
            ->first();

        return view('cp.dashboard', [
            'activeSession' => $activeSession,
            'activeActivitySession' => $activeActivitySession,
            'todayAttendances' => $todayAttendances,
            'stats' => $stats,
            'student' => $student,
            'personalStats' => $personalStats,
            'recentSessions' => $recentSessions,
        ]);
    }

    /**
     * Écran de projection du QR Code dynamique (avec verrou GPS).
     */
    public function qr(Request $request): View
    {
        $auditoireId = $request->user()->auditoire_id;
        $activeSession = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $auditoireId);

        return view('cp.qr', [
            'activeSession' => $activeSession,
        ]);
    }

    /**
     * Liste d'aujourd'hui en lecture seule.
     */
    public function today(Request $request): View
    {
        $auditoireId = $request->user()->auditoire_id;
        $activeSession = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $auditoireId);
        $attendances = collect();

        if ($activeSession) {
            $attendances = Attendance::with('student', 'addedByUser')
                ->where('class_session_id', $activeSession->id)
                ->orderByDesc('arrived_at')
                ->get();
        }

        return view('cp.today', [
            'activeSession' => $activeSession,
            'attendances' => $attendances,
        ]);
    }

    /**
     * Archive des séances passées en lecture seule.
     */
    public function archive(Request $request): View
    {
        $auditoireId = $request->user()->auditoire_id;
        $sessions = ClassSession::where('session_type', 'main')
            ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('cp.archive', [
            'sessions' => $sessions,
        ]);
    }
}
