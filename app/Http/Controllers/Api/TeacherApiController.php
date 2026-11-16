<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\NameNormalizer;
use App\Services\SessionStateService;
use App\Services\StatsService;
use App\Services\StudentSearchService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherApiController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected AttendanceService $attendanceService,
        protected StatsService $statsService
    ) {}

    /**
     * Polling de la liste d'aujourd'hui (toutes les 10 secondes avec ?since=) - Section 6.6.
     */
    public function todayAttendances(Request $request): JsonResponse
    {
        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            // Recherche la dernière séance du jour si aucune n'est open
            $session = ClassSession::whereDate('starts_at', Carbon::today(config('app.timezone')))
                ->orderByDesc('starts_at')
                ->first();
        }

        if (! $session) {
            return response()->json([
                'session' => null,
                'attendances' => [],
                'server_time' => now()->toISOString(),
            ]);
        }

        $query = Attendance::with(['student.user', 'addedByUser'])
            ->where('class_session_id', $session->id);

        if ($request->filled('since')) {
            $since = Carbon::parse($request->input('since'));
            $query->where('updated_at', '>', $since);
        }

        $attendances = $query->orderByDesc('arrived_at')->get()->map(function (Attendance $att) {
            $student = $att->student;
            $userRole = $student->user?->role;
            $isNew = $student->enrolled_at === null;

            return [
                'id' => $att->id,
                'student_id' => $student->id,
                'last_name' => $student->last_name,
                'middle_name' => $student->middle_name,
                'first_name' => $student->first_name,
                'full_name' => $student->full_name,
                'score' => $att->score,
                'arrived_at' => $att->arrived_at->format('H:i:s'),
                'arrived_at_full' => $att->arrived_at->format('d/m/Y H:i:s'),
                'source' => $att->source,
                'status' => $att->status,
                'added_by_name' => $att->addedByUser?->full_name,
                'is_new' => $isNew,
                'role_badge' => in_array($userRole, ['cp', 'cpa']) ? strtoupper($userRole) : null,
                'updated_at' => $att->updated_at->toISOString(),
            ];
        });

        return response()->json([
            'session' => [
                'id' => $session->id,
                'title' => $session->course->title,
                'status' => $session->effective_status,
                'starts_at' => $session->starts_at->format('H:i'),
                'ends_at' => $session->ends_at->format('H:i'),
            ],
            'attendances' => $attendances,
            'server_time' => now()->toISOString(),
        ]);
    }

    /**
     * Modification du statut d'une présence (cochée = confirmed, décochée = cancelled) - Section 6.3.
     */
    public function updateAttendanceStatus(Request $request, Attendance $attendance): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,pending'],
        ]);

        $teacher = $request->user();
        $targetStatus = $request->input('status');

        if ($targetStatus === 'confirmed') {
            $this->attendanceService->confirm($attendance, $teacher);
        } else {
            $this->attendanceService->cancel($attendance, $teacher);
        }

        return response()->json([
            'success' => true,
            'attendance' => [
                'id' => $attendance->id,
                'status' => $attendance->status,
                'score' => $attendance->score,
            ],
        ]);
    }

    /**
     * Confirmation groupée de toutes les présences en attente (Section 4.1).
     */
    public function bulkConfirm(Request $request): JsonResponse
    {
        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            return response()->json(['success' => false, 'message' => 'Aucune séance active.'], 400);
        }

        $pendingAttendances = Attendance::where('class_session_id', $session->id)
            ->where('status', 'pending')
            ->get();

        $count = 0;
        foreach ($pendingAttendances as $att) {
            $this->attendanceService->confirm($att, $request->user());
            $count++;
        }

        return response()->json([
            'success' => true,
            'confirmed_count' => $count,
            'message' => "{$count} présence(s) confirmée(s) avec succès.",
        ]);
    }

    /**
     * Ajout manuel d'un étudiant par le titulaire (RM-06 : statut confirmed).
     */
    public function manualAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            return response()->json(['success' => false, 'message' => 'Aucune séance n\'est active pour un ajout manuel.'], 400);
        }

        $nameKey = NameNormalizer::normalize(
            trim($request->input('last_name').' '.$request->input('middle_name').' '.$request->input('first_name'))
        );

        $student = Student::firstOrCreate(
            ['name_key' => $nameKey],
            [
                'last_name' => trim($request->input('last_name')),
                'middle_name' => $request->filled('middle_name') ? trim($request->input('middle_name')) : null,
                'first_name' => trim($request->input('first_name')),
                'created_by_user_id' => $request->user()->id,
            ]
        );

        try {
            $attendance = $this->attendanceService->recordTeacherManual(
                session: $session,
                student: $student,
                teacher: $request->user(),
                note: $request->input('note')
            );

            return response()->json([
                'success' => true,
                'message' => 'Présence manuelle confirmée avec succès.',
                'attendance' => [
                    'id' => $attendance->id,
                    'full_name' => $student->full_name,
                    'score' => $attendance->score,
                    'status' => $attendance->status,
                ],
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->getMessage(),
                'message' => 'Cet étudiant a déjà une présence enregistrée pour cette séance.',
            ], 422);
        }
    }

    /**
     * Liste des absents d'une séance (Section 4.1 & RM-19).
     */
    public function sessionAbsents(ClassSession $session): JsonResponse
    {
        $confirmedStudentIds = Attendance::where('class_session_id', $session->id)
            ->where('status', 'confirmed')
            ->pluck('student_id');

        $justified = AbsenceJustification::where('class_session_id', $session->id)
            ->get()
            ->keyBy('student_id');

        // Étudiants inscrits avant la fin de la séance
        $absents = Student::whereNotNull('enrolled_at')
            ->whereNotIn('id', $confirmedStudentIds)
            ->orderBy('last_name')
            ->get()
            ->map(function (Student $st) use ($justified) {
                $justif = $justified->get($st->id);

                return [
                    'id' => $st->id,
                    'full_name' => $st->full_name,
                    'is_justified' => $justif?->status === 'justified',
                    'absence_status' => $justif?->status,
                    'absence_score' => $justif?->score,
                    'justification_reason' => $justif?->reason,
                ];
            });

        return response()->json(['absents' => $absents]);
    }

    /**
     * Justifier une absence (RM-19).
     */
    public function justifyAbsence(Request $request, ClassSession $session, Student $student): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'score' => ['nullable', 'numeric', 'between:0,10'],
        ]);

        // Impossible si présence confirmée
        $hasConfirmed = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->where('status', 'confirmed')
            ->exists();

        if ($hasConfirmed) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de justifier une absence pour un étudiant ayant une présence confirmée.',
            ], 422);
        }

        $justification = AbsenceJustification::updateOrCreate(
            ['class_session_id' => $session->id, 'student_id' => $student->id],
            [
                'reason' => trim($request->input('reason')),
                'created_by' => $request->user()->id,
                'status' => 'justified',
                'score' => $request->input('score'),
            ]
        );

        AttendanceAudit::create([
            'attendance_id' => null,
            'student_id' => $student->id,
            'class_session_id' => $session->id,
            'user_id' => $request->user()->id,
            'action' => 'justify_absence',
            'old_status' => null,
            'new_status' => 'justified',
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Absence justifiée avec succès.',
            'justification' => $justification,
        ]);
    }

    public function reviewAbsenceAlert(Request $request, ClassSession $session, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:justified,rejected'],
            'score' => ['nullable', 'numeric', 'between:0,10', 'exclude_unless:decision,justified'],
        ]);

        $alert = AbsenceJustification::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->where('status', 'pending')
            ->first();

        if ($alert === null) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune alerte en attente pour cet étudiant et cette séance.',
            ], 404);
        }

        $hasConfirmed = Attendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->where('status', 'confirmed')
            ->exists();

        if ($hasConfirmed) {
            return response()->json([
                'success' => false,
                'message' => 'Une présence confirmée empêche de décider cette alerte comme une absence.',
            ], 422);
        }

        $decision = $validated['decision'];
        $alert->update([
            'status' => $decision,
            'score' => $decision === 'justified' ? ($validated['score'] ?? null) : null,
        ]);

        AttendanceAudit::create([
            'attendance_id' => null,
            'student_id' => $student->id,
            'class_session_id' => $session->id,
            'user_id' => $request->user()->id,
            'action' => $decision === 'justified' ? 'approve_absence_alert' : 'reject_absence_alert',
            'old_status' => 'pending',
            'new_status' => $decision,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $decision === 'justified' ? 'Absence justifiée.' : 'Alerte refusée.',
            'status' => $alert->status,
            'score' => $alert->score,
        ]);
    }

    /**
     * Retirer la justification d'une absence (RM-19).
     */
    public function removeJustification(Request $request, ClassSession $session, Student $student): JsonResponse
    {
        AbsenceJustification::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->delete();

        AttendanceAudit::create([
            'attendance_id' => null,
            'student_id' => $student->id,
            'class_session_id' => $session->id,
            'user_id' => $request->user()->id,
            'action' => 'remove_justification',
            'old_status' => 'justified',
            'new_status' => 'unjustified',
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Justification retirée. L\'étudiant est désormais comptabilisé absent non justifié.',
        ]);
    }

    /**
     * Recherche anti-doublon d'étudiants (RM-17).
     */
    public function searchStudents(Request $request): JsonResponse
    {
        $q = $request->input('q', '');
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = StudentSearchService::search($q)->map(function (Student $st) {
            return [
                'id' => $st->id,
                'full_name' => $st->full_name,
                'last_name' => $st->last_name,
                'middle_name' => $st->middle_name,
                'first_name' => $st->first_name,
                'is_enrolled' => $st->enrolled_at !== null,
            ];
        });

        return response()->json($results);
    }
}
