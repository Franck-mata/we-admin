<?php

namespace App\Http\Controllers\Cp;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Services\AttendanceService;
use App\Services\SessionStateService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ActivitySessionController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Liste et création des activités & séances CP / CPA.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $activities = Course::where('type', 'activity')
            ->when($user->auditoire_id, fn ($q) => $q->where('auditoire_id', $user->auditoire_id))
            ->orderBy('title')
            ->get();

        $activeActivitySession = ClassSession::with('course')
            ->where('session_type', 'activity')
            ->where('owner_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereNull('closed_at')
            ->orderByDesc('starts_at')
            ->first();

        $pastSessions = ClassSession::with('course')
            ->where('session_type', 'activity')
            ->where('owner_id', $user->id)
            ->withCount([
                'attendances as confirmed_count' => fn ($q) => $q->where('status', 'confirmed'),
                'attendances as pending_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('cp.activities.index', [
            'activities' => $activities,
            'activeActivitySession' => $activeActivitySession,
            'pastSessions' => $pastSessions,
        ]);
    }

    /**
     * Ouvre une nouvelle séance d'activité avec capture de la position GPS.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'activity_mode' => ['required', 'in:existing,new'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'new_title' => ['nullable', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'radius_m' => ['nullable', 'numeric', 'min:10', 'max:1000'],
            'max_accuracy_m' => ['nullable', 'numeric', 'min:20', 'max:500'],
        ]);

        $mode = $request->input('activity_mode');
        $course = null;

        if ($mode === 'existing') {
            $course = Course::with('settings')->findOrFail($request->input('course_id'));
            if ($request->user()->auditoire_id && $course->auditoire_id && (int) $course->auditoire_id !== (int) $request->user()->auditoire_id) {
                abort(403, 'Cette activité appartient à un autre auditoire.');
            }
        } else {
            $title = trim((string) $request->input('new_title'));
            if (empty($title)) {
                return back()->with('error', 'Veuillez saisir le nom de l\'activité ou de l\'autre cours.');
            }

            // Vérifier si cette activité existe déjà pour cet auditoire
            $existing = Course::where('type', 'activity')
                ->where('title', 'like', $title)
                ->when($request->user()->auditoire_id, fn ($q) => $q->where('auditoire_id', $request->user()->auditoire_id))
                ->first();

            if ($existing) {
                return back()->with('error', "L'activité \"{$existing->title}\" existe déjà. Veuillez la sélectionner dans la liste.");
            }

            $mainCourse = Course::where('type', 'main')->first() ?? Course::first();

            $course = Course::create([
                'title' => $title,
                'code' => Str::slug($title.'-'.($request->user()->auditoire_id ?? 'main')),
                'type' => 'activity',
                'teacher_id' => $mainCourse?->teacher_id ?? 1,
                'auditoire_id' => $request->user()->auditoire_id ?? $mainCourse?->auditoire_id,
                'created_by_user_id' => $request->user()->id,
                'institution_name' => $mainCourse?->institution_name ?? 'ISIPA Shaumba',
                'academic_year' => $mainCourse?->academic_year ?? '2026-2027',
                'promotion' => $request->user()->auditoire?->code ?? $mainCourse?->promotion ?? 'AP2A',
            ]);

            // Réglages GPS strictement indépendants pour cette activité (sans copier les coordonnées du cours du prof)
            CourseSetting::create([
                'course_id' => $course->id,
                'geo_lat' => $request->filled('lat') ? (float) $request->input('lat') : 0.0,
                'geo_lng' => $request->filled('lng') ? (float) $request->input('lng') : 0.0,
                'geo_radius_m' => (int) ($request->input('radius_m') ?? 150),
                'geo_max_accuracy_m' => (int) ($request->input('max_accuracy_m') ?? 250),
                'grading_tolerance_minutes' => 30,
                'grading_step_minutes' => 30,
                'grading_penalty_half_points' => 2,
                'grading_max' => 10,
                'absence_threshold_minutes' => 120,
                'qr_ttl_seconds' => 15,
                'qr_grace_slots' => 1,
            ]);
            $course->load('settings');
        }

        $today = Carbon::today(config('app.timezone'));
        $timeStart = explode(':', (string) $request->input('starts_at'));
        $timeEnd = explode(':', (string) $request->input('ends_at'));

        $startsAt = $today->copy()->setTime((int) $timeStart[0], (int) $timeStart[1], 0);
        $endsAt = $today->copy()->setTime((int) $timeEnd[0], (int) $timeEnd[1], 0);

        if ($endsAt->lte($startsAt)) {
            $endsAt->addHours(4);
        }

        $hasCustomCoords = $request->filled('lat') && $request->filled('lng');
        $actSettings = $course->settings;
        $hasStoredActCoords = $actSettings && ((float) $actSettings->geo_lat !== 0.0 || (float) $actSettings->geo_lng !== 0.0);

        $lat = $hasCustomCoords
            ? (float) $request->input('lat')
            : ($hasStoredActCoords ? (float) $actSettings->geo_lat : null);
        $lng = $hasCustomCoords
            ? (float) $request->input('lng')
            : ($hasStoredActCoords ? (float) $actSettings->geo_lng : null);
        $radius = $request->filled('radius_m')
            ? (float) $request->input('radius_m')
            : (float) ($actSettings?->geo_radius_m ?? 150);

        if ($hasCustomCoords && $actSettings) {
            $actSettings->update([
                'geo_lat' => $lat,
                'geo_lng' => $lng,
                'geo_radius_m' => (int) $radius,
                'geo_max_accuracy_m' => (int) ($request->input('max_accuracy_m') ?? $actSettings->geo_max_accuracy_m ?? 250),
            ]);
        }

        $session = ClassSession::create([
            'course_id' => $course->id,
            'auditoire_id' => $request->user()->auditoire_id ?? $course->auditoire_id,
            'owner_id' => $request->user()->id,
            'owner_role' => $request->user()->role ?? 'cp',
            'session_type' => 'activity',
            'opens_at' => Carbon::now(config('app.timezone')),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'open',
            'closed_at' => null,
            'qr_secret' => Str::random(64),
            'lat' => $lat,
            'lng' => $lng,
            'radius_m' => $radius,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('cp.activities.today')
            ->with('success', "Séance pour \"{$course->title}\" ouverte avec succès.");
    }

    /**
     * Écran d'appel et scans en direct de l'activité en cours.
     */
    public function today(Request $request): View
    {
        $user = $request->user();
        $activeSession = ClassSession::with('course')
            ->where('session_type', 'activity')
            ->where('owner_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereNull('closed_at')
            ->orderByDesc('starts_at')
            ->first();

        $attendances = collect();
        if ($activeSession) {
            $attendances = Attendance::with('student', 'addedByUser')
                ->where('class_session_id', $activeSession->id)
                ->orderByDesc('arrived_at')
                ->get();
        }

        return view('cp.activities.today', [
            'activeSession' => $activeSession,
            'attendances' => $attendances,
        ]);
    }

    /**
     * Écran de projection du QR Code pour la séance d'activité.
     */
    public function qr(Request $request): View
    {
        $user = $request->user();
        $activeSession = ClassSession::with('course.settings')
            ->where('session_type', 'activity')
            ->where('owner_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereNull('closed_at')
            ->orderByDesc('starts_at')
            ->first();

        return view('cp.activities.qr', [
            'activeSession' => $activeSession,
        ]);
    }

    /**
     * Clôture de l'appel de l'activité par le CP/CPA.
     */
    public function close(ClassSession $session, Request $request): RedirectResponse
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        if ($request->boolean('bulk_confirm_first')) {
            $pending = Attendance::where('class_session_id', $session->id)
                ->where('status', 'pending')
                ->get();

            foreach ($pending as $att) {
                $this->attendanceService->confirm($att, $request->user());
            }
        }

        $session->update([
            'status' => 'closed',
            'closed_at' => Carbon::now(config('app.timezone')),
        ]);

        return redirect()->route('cp.activities.index')
            ->with('success', "La séance d'activité a été clôturée avec succès.");
    }

    /**
     * Confirmation groupée par le CP/CPA pour l'activité.
     */
    public function bulkConfirm(ClassSession $session, Request $request): JsonResponse
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 403);
        }

        $pending = Attendance::where('class_session_id', $session->id)
            ->where('status', 'pending')
            ->get();

        $count = 0;
        foreach ($pending as $att) {
            $this->attendanceService->confirm($att, $request->user());
            $count++;
        }

        return response()->json([
            'success' => true,
            'count' => $count,
            'message' => "{$count} présence(s) confirmée(s).",
        ]);
    }

    /**
     * Consultation d'une séance d'activité passée.
     */
    public function show(ClassSession $session, Request $request): View
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $attendances = Attendance::with('student', 'addedByUser')
            ->where('class_session_id', $session->id)
            ->orderByDesc('arrived_at')
            ->get();

        return view('cp.activities.show', [
            'session' => $session,
            'attendances' => $attendances,
        ]);
    }

    /**
     * Export PDF imprimable d'une séance d'activité du CP/CPA.
     */
    public function exportPdf(ClassSession $session, Request $request): View
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $session->loadMissing(['course', 'auditoire', 'owner']);

        $attendances = Attendance::with('student')
            ->where('class_session_id', $session->id)
            ->orderBy('arrived_at')
            ->get();

        return view('cp.activities.export-pdf', [
            'session' => $session,
            'attendances' => $attendances,
            'printedAt' => Carbon::now(config('app.timezone')),
        ]);
    }

    /**
     * Export Word (.doc) d'une séance d'activité du CP/CPA.
     */
    public function exportWord(ClassSession $session, Request $request): Response
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $session->loadMissing(['course', 'auditoire', 'owner']);

        $attendances = Attendance::with('student')
            ->where('class_session_id', $session->id)
            ->orderBy('arrived_at')
            ->get();

        $content = view('cp.activities.export-word', [
            'session' => $session,
            'attendances' => $attendances,
            'printedAt' => Carbon::now(config('app.timezone')),
        ])->render();

        $filename = 'Activite_'.Str::slug($session->course->title).'_'.$session->starts_at->format('Y-m-d').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Met à jour une séance d'activité (titre ou horaires) créée par le CP/CPA.
     */
    public function update(Request $request, ClassSession $session): RedirectResponse
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'radius_m' => ['nullable', 'numeric', 'min:10', 'max:1000'],
        ]);

        $baseDate = $session->starts_at->copy();
        $timeStart = explode(':', (string) $validated['starts_at']);
        $timeEnd = explode(':', (string) $validated['ends_at']);

        $startsAt = $baseDate->copy()->setTime((int) $timeStart[0], (int) $timeStart[1], 0);
        $endsAt = $baseDate->copy()->setTime((int) $timeEnd[0], (int) $timeEnd[1], 0);
        if ($endsAt->lte($startsAt)) {
            $endsAt->addHours(4);
        }

        if (! empty($validated['title']) && $session->course && $session->course->type === 'activity') {
            $session->course->update([
                'title' => trim((string) $validated['title']),
            ]);
        }

        $newLat = $request->filled('lat') ? (float) $validated['lat'] : $session->lat;
        $newLng = $request->filled('lng') ? (float) $validated['lng'] : $session->lng;
        $newRadius = $validated['radius_m'] ?? $session->radius_m;

        $session->update([
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'lat' => $newLat,
            'lng' => $newLng,
            'radius_m' => $newRadius,
        ]);

        if ($session->course && $session->course->type === 'activity' && $session->course->settings) {
            $session->course->settings->update([
                'geo_lat' => $newLat ?? $session->course->settings->geo_lat,
                'geo_lng' => $newLng ?? $session->course->settings->geo_lng,
                'geo_radius_m' => (int) ($newRadius ?? $session->course->settings->geo_radius_m),
            ]);
        }

        return back()->with('success', 'Séance d\'activité mise à jour avec succès.');
    }

    /**
     * Supprime une séance d'activité appartenant au CP/CPA.
     */
    public function destroy(ClassSession $session, Request $request): RedirectResponse
    {
        if ((int) $session->owner_id !== (int) $request->user()->id || $session->session_type !== 'activity') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $session->delete();

        return redirect()->route('cp.activities.index')
            ->with('success', 'Séance d\'activité supprimée avec succès.');
    }
}
