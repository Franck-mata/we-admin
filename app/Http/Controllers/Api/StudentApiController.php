<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\StatsService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        ]);

        $user = $request->user();
        $token = $request->input('token');
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $accuracy = $request->filled('accuracy') ? (float) $request->input('accuracy') : null;

        try {
            $attendance = $this->attendanceService->recordStudentScan(
                studentUser: $user,
                token: $token,
                lat: $lat,
                lng: $lng,
                accuracy: $accuracy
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
                'SESSION_CLOSED' => 'Aucune séance n\'est actuellement ouverte pour les scans.',
                'QR_INVALID' => 'Code QR invalide ou falsifié. Veuillez scanner le QR officiel projeté en salle.',
                'QR_EXPIRED' => 'Ce code QR a expiré (durée de 15 secondes). Scannez le nouveau code à l\'écran.',
                'GEO_MISSING' => 'Données de localisation GPS absentes ou incomplètes.',
                'LOW_ACCURACY' => 'Signal GPS trop faible. Déplacez-vous près d\'une fenêtre et réessayez.',
                'OUT_OF_ZONE' => 'Vous semblez hors du campus de l\'ISIPA Shaumba. Rapprochez-vous et réessayez.',
                'ALREADY_SCANNED' => 'Vous avez déjà validé votre présence pour cette séance.',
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
}
