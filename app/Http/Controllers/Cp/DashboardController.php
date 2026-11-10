<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Services\SessionStateService;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected StatsService $statsService
    ) {}

    /**
     * Tableau de bord CP / CPA.
     */
    public function index(): View
    {
        $activeSession = $this->sessionStateService->getActiveOpenSession();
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

        return view('cp.dashboard', [
            'activeSession' => $activeSession,
            'todayAttendances' => $todayAttendances,
            'stats' => $stats,
        ]);
    }

    /**
     * Écran de projection du QR Code dynamique (avec verrou GPS).
     */
    public function qr(): View
    {
        $activeSession = $this->sessionStateService->getActiveOpenSession();

        return view('cp.qr', [
            'activeSession' => $activeSession,
        ]);
    }

    /**
     * Liste d'aujourd'hui en lecture seule.
     */
    public function today(): View
    {
        $activeSession = $this->sessionStateService->getActiveOpenSession();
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
    public function archive(): View
    {
        $sessions = ClassSession::orderByDesc('starts_at')->paginate(15);

        return view('cp.archive', [
            'sessions' => $sessions,
        ]);
    }
}
