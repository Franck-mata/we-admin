<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreSessionRequest;
use App\Models\Attendance;
use App\Models\Auditoire;
use App\Models\ClassSession;
use App\Models\Course;
use App\Services\AttendanceService;
use App\Services\SessionStateService;
use App\Services\WeAdminCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService
    ) {}

    public function index(Request $request): View
    {
        $teacher = $request->user();
        $course = Course::where('teacher_id', $teacher->id)->first() ?? Course::first();
        $sessions = ClassSession::where('owner_id', $teacher->id)
            ->where('session_type', 'main')
            ->with(['creator', 'auditoire'])
            ->orderByDesc('starts_at')
            ->paginate(15);

        $activeSession = $this->sessionStateService->getActiveOpenSession($course, $teacher, 'main');
        $auditoires = Auditoire::where('is_active', true)->orderBy('code')->get();

        return view('teacher.sessions.index', [
            'course' => $course,
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'auditoires' => $auditoires,
        ]);
    }

    public function store(StoreSessionRequest $request): RedirectResponse
    {
        $course = Course::findOrFail($request->validated('course_id'));
        $auditoireId = $request->filled('auditoire_id') ? (int) $request->input('auditoire_id') : $course->auditoire_id;
        $startsAt = Carbon::parse($request->validated('starts_at'), config('app.timezone'));
        $endsAt = Carbon::parse($request->validated('ends_at'), config('app.timezone'));
        $opensAt = $request->filled('opens_at')
            ? Carbon::parse($request->validated('opens_at'), config('app.timezone'))
            : null;

        try {
            if ($request->validated('action') === 'open_now') {
                $session = $this->sessionStateService->openNow(
                    course: $course,
                    teacher: $request->user(),
                    startsAt: $startsAt,
                    endsAt: $endsAt,
                    sessionType: 'main',
                    lat: $request->filled('lat') ? (float) $request->input('lat') : null,
                    lng: $request->filled('lng') ? (float) $request->input('lng') : null,
                    radiusM: $request->filled('radius_m') ? (float) $request->input('radius_m') : null,
                    auditoireId: $auditoireId,
                );

                return redirect()->route('teacher.today')
                    ->with('success', 'Séance ouverte avec succès en direct.');
            }

            $session = $this->sessionStateService->schedule(
                course: $course,
                teacher: $request->user(),
                opensAt: $opensAt ?? $startsAt,
                startsAt: $startsAt,
                endsAt: $endsAt,
                auditoireId: $auditoireId,
            );

            return redirect()->route('teacher.sessions.index')
                ->with('success', 'Séance programmée avec succès.');
        } catch (\DomainException $e) {
            throw ValidationException::withMessages([
                'starts_at' => $e->getMessage(),
            ]);
        }
    }

    public function close(ClassSession $session, Request $request, AttendanceService $attendanceService): RedirectResponse
    {
        if (! $session->isOwnedBy($request->user()) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        if ($request->boolean('bulk_confirm_first')) {
            $pendingAttendances = Attendance::where('class_session_id', $session->id)
                ->where('status', 'pending')
                ->get();

            foreach ($pendingAttendances as $att) {
                $attendanceService->confirm($att, $request->user());
            }
        }

        $this->sessionStateService->close($session);

        return back()->with('success', 'Séance clôturée avec succès.');
    }

    public function cancel(ClassSession $session, Request $request): RedirectResponse
    {
        if (! $session->isOwnedBy($request->user()) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $this->sessionStateService->cancel($session);

        return back()->with('success', 'Séance annulée.');
    }

    /**
     * Met à jour les horaires ou l'auditoire d'une séance du titulaire.
     */
    public function update(Request $request, ClassSession $session): RedirectResponse
    {
        if (! $session->isOwnedBy($request->user()) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $validated = $request->validate([
            'auditoire_id' => ['nullable', 'exists:auditoires,id'],
            'opens_at' => ['nullable', 'date'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $startsAt = Carbon::parse($validated['starts_at'], config('app.timezone'));
        $endsAt = Carbon::parse($validated['ends_at'], config('app.timezone'));
        $opensAt = ! empty($validated['opens_at'])
            ? Carbon::parse($validated['opens_at'], config('app.timezone'))
            : $session->opens_at;

        if ($opensAt->gt($startsAt)) {
            $opensAt = $startsAt->copy();
        }

        $session->update([
            'auditoire_id' => $validated['auditoire_id'] ?? $session->auditoire_id,
            'opens_at' => $opensAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        app(WeAdminCacheService::class)->invalidateLeaderboard();

        return back()->with('success', 'Les informations de la séance ont été mises à jour.');
    }

    public function destroy(ClassSession $session, Request $request): RedirectResponse
    {
        if (! $session->isOwnedBy($request->user()) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        if (in_array($session->effective_status, ['open', 'awaiting_close'], true)) {
            return back()->with('error', 'Clôturez la séance avant de la supprimer.');
        }

        $session->delete();

        return redirect()->route('teacher.sessions.index')
            ->with('success', 'Séance supprimée définitivement avec ses présences et alertes associées.');
    }
}
