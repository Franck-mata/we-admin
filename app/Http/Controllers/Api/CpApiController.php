<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\GeoService;
use App\Services\NameNormalizer;
use App\Services\QrTokenService;
use App\Services\SessionStateService;
use App\Services\StudentSearchService;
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
            'session_id' => ['nullable', 'exists:class_sessions,id'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
        ]);

        $user = $request->user();
        $session = null;
        if ($request->filled('session_id')) {
            $session = ClassSession::find($request->input('session_id'));
            if ($session && $user->auditoire_id && $session->auditoire_id && (int) $session->auditoire_id !== (int) $user->auditoire_id) {
                return response()->json([
                    'success' => false,
                    'code' => 'AUDITOIRE_MISMATCH',
                    'message' => 'Cette séance appartient à un autre auditoire.',
                ], 403);
            }
            if ($session && ! $session->isOpen()) {
                return response()->json([
                    'success' => false,
                    'code' => 'SESSION_CLOSED',
                    'message' => 'Cette séance est désormais clôturée.',
                ], 400);
            }
        }
        if (! $session) {
            $session = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $user->auditoire_id);
        }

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

        // Géolocalisation strictement obligatoire pour projeter tout QR Code (cours ou activité)
        if ($lat === null || $lng === null || $accuracy === null) {
            return response()->json([
                'success' => false,
                'code' => 'GEO_MISSING',
                'message' => 'Position GPS obligatoire : veuillez autoriser la localisation dans votre navigateur pour projeter le QR Code.',
            ], 422);
        }

        // Paramètres propres à la séance ou à son cours (totalement indépendants entre prof et activité CP)
        $defaultSettings = new CourseSetting([
            'geo_lat' => -4.3267,
            'geo_lng' => 15.3022,
            'geo_radius_m' => 150,
            'geo_max_accuracy_m' => 250,
            'qr_ttl_seconds' => 15,
            'qr_grace_slots' => 1,
        ]);
        $baseSettings = $session->course->settings ?? $defaultSettings;

        // Contrôle GPS (RM-05) : utiliser prioritairement les coordonnées propres à cette séance
        $hasSessionCoords = $session->lat !== null && $session->lng !== null && ((float) $session->lat !== 0.0 || (float) $session->lng !== 0.0);
        if ($hasSessionCoords) {
            $courseSettings = clone $baseSettings;
            $courseSettings->geo_lat = $session->lat;
            $courseSettings->geo_lng = $session->lng;
            if ($session->radius_m !== null) {
                $courseSettings->geo_radius_m = (int) $session->radius_m;
            }
            $courseSettings->geo_max_accuracy_m = max(250, (int) ($baseSettings->geo_max_accuracy_m ?? 250));
        } elseif ($session->session_type === 'activity' && ((float) $baseSettings->geo_lat === 0.0 && (float) $baseSettings->geo_lng === 0.0)) {
            // Activité nouvellement créée sans coordonnées préalables : ancrer sur la position réelle capturée par le CP
            $courseSettings = clone $baseSettings;
            $courseSettings->geo_lat = $lat;
            $courseSettings->geo_lng = $lng;
            $courseSettings->geo_radius_m = (int) ($session->radius_m ?? $baseSettings->geo_radius_m ?? 150);
            $courseSettings->geo_max_accuracy_m = max(250, (int) ($baseSettings->geo_max_accuracy_m ?? 250));
        } else {
            $courseSettings = clone $baseSettings;
            $courseSettings->geo_max_accuracy_m = max(250, (int) ($baseSettings->geo_max_accuracy_m ?? 250));
        }

        // Vérification stricte de la position du CP / CPA
        $geoCheck = $this->geoService->check($lat, $lng, $accuracy, $courseSettings);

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

        // Fixer les coordonnées de la séance (notamment activité) si elles n'étaient pas encore fixées
        if (! $hasSessionCoords) {
            $session->update([
                'lat' => $lat,
                'lng' => $lng,
                'radius_m' => $courseSettings->geo_radius_m,
            ]);

            if ($session->session_type === 'activity' && $session->course && $session->course->type === 'activity' && $session->course->settings) {
                $session->course->settings->update([
                    'geo_lat' => $lat,
                    'geo_lng' => $lng,
                ]);
            }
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
    public function todayAttendances(Request $request): JsonResponse
    {
        $session = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $request->user()->auditoire_id);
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
            'session_id' => ['nullable', 'exists:class_sessions,id'],
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'score' => ['nullable', 'numeric', 'between:0,10'],
            'arrived_at' => ['nullable', 'date_format:H:i'],
        ]);

        $user = $request->user();
        $session = null;

        if ($request->filled('session_id')) {
            $session = ClassSession::find($request->input('session_id'));
            if ($session && $session->session_type === 'activity' && (int) $session->owner_id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé à cette séance d\'activité.',
                ], 403);
            }
            if ($session && $user->auditoire_id && $session->auditoire_id && (int) $session->auditoire_id !== (int) $user->auditoire_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette séance appartient à un autre auditoire.',
                ], 403);
            }
        }

        if (! $session) {
            $session = $this->sessionStateService->getActiveOpenSession(null, null, 'main', $user->auditoire_id);
        }

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune séance n\'est actuellement ouverte pour ajouter un étudiant.',
            ], 400);
        }

        $lastName = trim((string) $request->input('last_name'));
        $middleName = $request->filled('middle_name') ? trim((string) $request->input('middle_name')) : null;
        $firstName = trim((string) $request->input('first_name'));
        $nameKey = NameNormalizer::generateKey($lastName, $middleName, $firstName);
        $sortedKey = NameNormalizer::generateSortedKey($lastName, $middleName, $firstName);
        $targetAuditoireId = $user->auditoire_id ?? $session->auditoire_id;

        // Recherche anti-doublon ou création de la fiche étudiante (RM-17)
        $student = Student::active()
            ->when($targetAuditoireId, fn ($q) => $q->where('auditoire_id', $targetAuditoireId))
            ->where(function ($q) use ($nameKey, $sortedKey): void {
                $q->where('name_key', $nameKey);
                if ($sortedKey !== '') {
                    $q->orWhere('sorted_name_key', $sortedKey);
                }
            })
            ->first();

        if (! $student) {
            $student = Student::create([
                'auditoire_id' => $targetAuditoireId,
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'name_key' => $nameKey,
                'sorted_name_key' => $sortedKey,
                'created_by_user_id' => $user->id,
            ]);
        }

        try {
            $customScore = $request->filled('score') ? (float) $request->input('score') : null;
            $arrivalTime = null;
            if ($request->filled('arrived_at')) {
                $timeParts = explode(':', (string) $request->input('arrived_at'));
                $arrivalTime = $session->starts_at->copy()->setTime((int) $timeParts[0], (int) $timeParts[1], 0);
            }

            $attendance = $this->attendanceService->recordCpManual($session, $student, $request->user(), $customScore, $arrivalTime);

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

    /**
     * Recherche rapide des étudiants actifs (ajout manuel CP/CPA, supports de cours).
     */
    public function searchStudents(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $auditoireId = $request->user()?->auditoire_id;

        $students = StudentSearchService::search($q, $auditoireId, 15)->map(fn (Student $st) => [
            'id' => $st->id,
            'user_id' => $st->user_id,
            'full_name' => $st->full_name,
            'last_name' => $st->last_name,
            'middle_name' => $st->middle_name,
            'first_name' => $st->first_name,
            'email' => $st->user?->email,
            'auditoire_code' => $st->auditoire?->code ?? 'AP2A',
        ]);

        return response()->json($students);
    }

    /**
     * Recherche rapide des utilisateurs WeAdmin (liaison comptes Teams).
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $auditoireId = $request->user()?->auditoire_id;

        $users = StudentSearchService::searchUsers($q, $auditoireId, 15)->map(fn ($u) => [
            'id' => $u->id,
            'full_name' => $u->full_name,
            'last_name' => $u->last_name,
            'middle_name' => $u->middle_name,
            'first_name' => $u->first_name,
            'email' => $u->email,
            'role' => strtoupper($u->role),
            'auditoire_code' => $u->auditoire?->code ?? 'AP2A',
        ]);

        return response()->json($users);
    }
}
