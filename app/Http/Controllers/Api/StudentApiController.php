<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\StatsService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentApiController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected StatsService $statsService
    ) {}

    /**
     * Enregistre le scan d'un étudiant avec vérification du jeton et GPS (Section 6.2).
     */
    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'device_fingerprint' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $token = $request->input('token');
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $accuracy = $request->filled('accuracy') ? (float) $request->input('accuracy') : null;
        $deviceFingerprint = $request->input('device_fingerprint');

        // Si l'empreinte n'a pas été fournie par le client, on génère un fallback basé sur l'IP et le User-Agent
        if (empty($deviceFingerprint)) {
            $deviceFingerprint = hash('sha256', $request->ip().'|'.$request->userAgent());
        }

        try {
            $attendance = $this->attendanceService->recordStudentScan(
                studentUser: $user,
                token: $token,
                lat: $lat,
                lng: $lng,
                accuracy: $accuracy,
                deviceFingerprint: $deviceFingerprint
            );

            return response()->json([
                'success' => true,
                'message' => 'Présence enregistrée, en attente de confirmation par le titulaire.',
                'attendance' => [
                    'id' => $attendance->id,
                    'score' => $attendance->score,
                    'minutes_late' => $attendance->minutes_late,
                    'arrived_at' => $attendance->arrived_at->format('H:i:s'),
                    'status' => $attendance->status,
                ],
            ], 201);
        } catch (DomainException $e) {
            $code = $e->getMessage();
            $messages = [
                'FORBIDDEN_ROLE' => 'Seuls les comptes étudiants peuvent valider leur présence par scan.',
                'AUDITOIRE_MISMATCH' => 'Cette séance appartient à un autre auditoire / promotion. Vous ne pouvez scanner que les séances de votre promotion.',
                'SESSION_CLOSED' => 'Aucune séance n\'est actuellement ouverte pour les scans.',
                'QR_INVALID' => 'Code QR invalide ou falsifié. Veuillez scanner le QR officiel projeté en salle.',
                'QR_EXPIRED' => 'Ce code QR a expiré (durée de 15 secondes). Scannez le nouveau code à l\'écran.',
                'GEO_MISSING' => 'Données de localisation GPS absentes ou incomplètes.',
                'LOW_ACCURACY' => 'Signal GPS trop faible. Déplacez-vous près d\'une fenêtre et réessayez.',
                'OUT_OF_ZONE' => 'Vous semblez hors du campus de l\'ISIPA Shaumba. Rapprochez-vous et réessayez.',
                'ALREADY_SCANNED' => 'Vous avez déjà validé votre présence pour cette séance.',
                'DEVICE_ALREADY_USED' => 'Ce téléphone a déjà été utilisé pour valider la présence d\'un autre étudiant pour cette séance. Chaque étudiant doit scanner avec son propre appareil.',
                'LATE_THRESHOLD_EXCEEDED' => 'Le délai limite d\'arrivée pour cette séance est dépassé.',
            ];

            return response()->json([
                'success' => false,
                'code' => $code,
                'message' => $messages[$code] ?? 'Échec de validation de la présence.',
            ], 422);
        }
    }

    /**
     * Statistiques de l'étudiant pour les graphiques (Section 4.3).
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return response()->json([
                'counted_sessions' => 0,
                'on_time_count' => 0,
                'late_count' => 0,
                'justified_count' => 0,
                'unjustified_count' => 0,
                'average_score' => 0.0,
                'attendance_rate' => 0.0,
                'history' => [],
            ]);
        }

        $stats = $this->statsService->getStudentStats($student);

        return response()->json($stats);
    }

    public function alertAbsence(Request $request, ClassSession $session): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $student = Student::where('user_id', $request->user()->id)->firstOrFail();

        if ($session->isCancelled() || ! $session->ends_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous pouvez signaler une absence après la fin d’une séance non annulée.',
            ], 422);
        }

        if ($student->enrolled_at === null || $session->starts_at->lt($student->enrolled_at->copy()->subHours(4))) {
            return response()->json([
                'success' => false,
                'message' => 'Cette séance est antérieure à votre inscription.',
            ], 422);
        }

        if (Attendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Une présence est déjà enregistrée pour cette séance.',
            ], 422);
        }

        $alert = DB::transaction(function () use ($request, $session, $student, $validated): AbsenceJustification {
            $alert = AbsenceJustification::query()
                ->where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($alert !== null && $alert->status !== 'rejected') {
                abort(409, 'Une alerte pour cette absence a déjà été soumise ou décidée.');
            }

            if ($alert === null) {
                $alert = new AbsenceJustification([
                    'class_session_id' => $session->id,
                    'student_id' => $student->id,
                ]);
            }

            $alert->fill([
                'reason' => trim($validated['reason']),
                'created_by' => $request->user()->id,
                'status' => 'pending',
                'score' => null,
            ]);
            $alert->save();

            AttendanceAudit::create([
                'attendance_id' => null,
                'student_id' => $student->id,
                'class_session_id' => $session->id,
                'user_id' => $request->user()->id,
                'action' => 'absence_alert',
                'old_status' => null,
                'new_status' => 'pending',
                'created_at' => now(),
            ]);

            return $alert;
        });

        return response()->json([
            'success' => true,
            'message' => 'Votre alerte a été envoyée à l’enseignant.',
            'status' => $alert->status,
        ], 201);
    }
}
