<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\GeoService;
use App\Services\NameNormalizer;
use App\Services\QrTokenService;
use App\Services\SessionStateService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CpApiController extends Controller
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected QrTokenService $qrTokenService,
        protected GeoService $geoService,
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Contrôle GPS, présence cp_gate et génération du jeton QR dynamique (RM-05, RM-07, RM-18).
     */
    public function getQrToken(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
        ]);

        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            return response()->json([
                'success' => false,
                'code' => 'SESSION_CLOSED',
                'message' => 'Aucune séance n\'est actuellement ouverte pour les scans.',
            ], 400);
        }

        $user = $request->user();
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $accuracy = $request->filled('accuracy') ? (float) $request->input('accuracy') : null;

        // Contrôle GPS (RM-05)
        $geoCheck = $this->geoService->check($lat, $lng, $accuracy, $session->course->settings);

        // Journalisation obligatoire dans geo_checks
        $this->geoService->recordCheck(
            user: $user,
            session: $session,
            lat: $lat,
            lng: $lng,
            accuracy: $accuracy,
            distance: $geoCheck['distance_m'],
            allowed: $geoCheck['allowed'],
            reason: $geoCheck['code']
        );

        if (! $geoCheck['allowed']) {
            return response()->json([
                'success' => false,
                'code' => $geoCheck['code'],
                'message' => $geoCheck['message'],
            ], 422);
        }

        // Présence cp_gate créée automatiquement lors de la première obtention validée (RM-18)
        $cpAttendance = $this->attendanceService->recordCpGate(
            cpUser: $user,
            session: $session,
            lat: (float) $lat,
            lng: (float) $lng,
            accuracy: (float) $accuracy,
            distance: (float) $geoCheck['distance_m']
        );

        // Génération du jeton signé (RM-07)
        $qrData = $this->qrTokenService->generateToken($session);

        return response()->json([
            'success' => true,
            'token' => $qrData['token'],
            'expires_in' => $qrData['expires_in'],
            'session_id' => $session->id,
            'course_title' => $session->course->title,
            'cp_gate_recorded' => $cpAttendance !== null,
        ]);
    }

    /**
     * Liste des présences d'aujourd'hui en lecture seule pour le CP (RM-18).
     */
    public function todayAttendances(): JsonResponse
    {
        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            return response()->json([
                'session' => null,
                'attendances' => [],
            ]);
        }

        $attendances = Attendance::with('student', 'addedByUser')
            ->where('class_session_id', $session->id)
            ->orderByDesc('arrived_at')
            ->get()
            ->map(function ($att) {
                return [
                    'id' => $att->id,
                    'student_name' => $att->student->full_name,
                    'score' => $att->score,
                    'arrived_at' => $att->arrived_at->format('H:i:s'),
                    'source' => $att->source,
                    'status' => $att->status,
                ];
            });

        return response()->json([
            'session' => [
                'id' => $session->id,
                'starts_at' => $session->starts_at->format('H:i'),
                'ends_at' => $session->ends_at->format('H:i'),
            ],
            'attendances' => $attendances,
        ]);
    }

    /**
     * Ajout manuel d'un étudiant par le CP / CPA (RM-06, statut pending).
     */
    public function storeManualAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
        ]);

        $session = $this->sessionStateService->getActiveOpenSession();
        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune séance n\'est actuellement ouverte pour ajouter un étudiant.',
            ], 400);
        }

        $nameKey = NameNormalizer::normalize(
            trim($request->input('last_name').' '.$request->input('middle_name').' '.$request->input('first_name'))
        );

        // Recherche ou création de la fiche étudiante (RM-17)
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
            $attendance = $this->attendanceService->recordCpManual($session, $student, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Présence manuelle enregistrée avec succès (en attente de confirmation par le titulaire).',
                'attendance' => [
                    'id' => $attendance->id,
                    'student_name' => $student->full_name,
                    'score' => $attendance->score,
                    'status' => $attendance->status,
                ],
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->getMessage(),
                'message' => $e->getMessage() === 'ALREADY_SCANNED'
                    ? 'Cet étudiant a déjà une présence enregistrée pour cette séance.'
                    : 'Impossible d\'enregistrer la présence.',
            ], 422);
        }
    }
}
