<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreSessionRequest;
use App\Models\ClassSession;
use App\Models\Course;
use App\Services\SessionStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService
    ) {}

    public function index(): View
    {
        $course = Course::first();
        $sessions = ClassSession::with('creator')
            ->orderByDesc('starts_at')
            ->paginate(15);

        $activeSession = $this->sessionStateService->getActiveOpenSession();

        return view('teacher.sessions.index', [
            'course' => $course,
            'sessions' => $sessions,
            'activeSession' => $activeSession,
        ]);
    }

    public function store(StoreSessionRequest $request): RedirectResponse
    {
        $course = Course::findOrFail($request->validated('course_id'));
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
                    endsAt: $endsAt
                );

                return redirect()->route('teacher.today')
                    ->with('success', 'Séance ouverte avec succès en direct.');
            }

            $session = $this->sessionStateService->schedule(
                course: $course,
                teacher: $request->user(),
                opensAt: $opensAt ?? $startsAt,
                startsAt: $startsAt,
                endsAt: $endsAt
            );

            return redirect()->route('teacher.sessions.index')
                ->with('success', 'Séance programmée avec succès.');
        } catch (\DomainException $e) {
            throw ValidationException::withMessages([
                'starts_at' => $e->getMessage(),
            ]);
        }
    }

    public function close(ClassSession $session): RedirectResponse
    {
        $this->sessionStateService->close($session);

        return back()->with('success', 'Séance clôturée avec succès.');
    }

    public function cancel(ClassSession $session): RedirectResponse
    {
        $this->sessionStateService->cancel($session);

        return back()->with('success', 'Séance annulée.');
    }

    public function destroy(ClassSession $session): RedirectResponse
    {
        if (in_array($session->effective_status, ['open', 'awaiting_close'], true)) {
            return back()->with('error', 'Clôturez la séance avant de la supprimer.');
        }

        $session->delete();

        return redirect()->route('teacher.sessions.index')
            ->with('success', 'Séance supprimée définitivement avec ses présences et alertes associées.');
    }
}
