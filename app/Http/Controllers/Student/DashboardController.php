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
        $activeSession = $this->sessionStateService->getActiveOpenSession();

        // Vérifie si l'étudiant a déjà scanné dans la séance active
        $hasScannedActiveSession = false;
        if ($activeSession && $student) {
            $hasScannedActiveSession = Attendance::where('class_session_id', $activeSession->id)
                ->where('student_id', $student->id)
                ->exists();
        }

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

        return view('student.dashboard', [
            'student' => $student,
            'activeSession' => $activeSession,
            'hasScannedActiveSession' => $hasScannedActiveSession,
            'stats' => $stats,
        ]);
    }

    /**
     * Écran de scan de la caméra (Section 11.2).
     */
    public function scan(): View
    {
        $activeSession = $this->sessionStateService->getActiveOpenSession();

        return view('student.scan', [
            'activeSession' => $activeSession,
        ]);
    }

    /**
     * Historique complet des présences.
     */
    public function history(Request $request): View
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();

        $sessions = collect();
        if ($student) {
            $sessions = ClassSession::query()
                ->with([
                    'course',
                    'attendances' => fn ($query) => $query->where('student_id', $student->id),
                    'absenceJustifications' => fn ($query) => $query->where('student_id', $student->id),
                ])
                ->where('status', '!=', 'cancelled')
                ->where(function ($query): void {
                    $query->whereNotNull('closed_at')
                        ->orWhere('ends_at', '<=', now());
                })
                ->when($student->enrolled_at, fn ($query, $enrolledAt) => $query
                    ->where('starts_at', '>=', $enrolledAt->copy()->subHours(4)))
                ->orderByDesc('starts_at')
                ->paginate(15);
        }

        return view('student.history', [
            'student' => $student,
            'sessions' => $sessions,
        ]);
    }
}
