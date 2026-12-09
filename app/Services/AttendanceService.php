<?php

namespace App\Services;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Service de gestion des présences (Section 6.2, RM-06, RM-08, RM-18, RM-19).
 */
class AttendanceService
{
    public function __construct(
        protected SessionStateService $sessionStateService,
        protected QrTokenService $qrTokenService,
        protected GeoService $geoService,
        protected GradingService $gradingService
    ) {}

    /**
     * Enregistre le scan d'un étudiant avec les 7 contrôles stricts de la section 6.2.
     *
     * @throws DomainException
     */
    public function recordStudentScan(
        User $studentUser,
        string $token,
        ?float $lat,
        ?float $lng,
        ?float $accuracy,
        ?string $deviceFingerprint = null
    ): Attendance {
        // 1. Contrôle du rôle étudiant / CP / CPA
        if (! in_array($studentUser->role, ['student', 'cp', 'cpa'], true)) {
            throw new DomainException('FORBIDDEN_ROLE');
        }

        // 2. Recherche de la séance : décodage du sessionId dans le jeton signé
        $session = null;
        $decoded = $this->qrTokenService->decodePayload($token);
        if ($decoded && ! empty($decoded['session_id'])) {
            $session = ClassSession::find($decoded['session_id']);
            if ($session && ! $session->isOpen()) {
                throw new DomainException('SESSION_CLOSED');
            }
        }
        if (! $session) {
            $session = $this->sessionStateService->getActiveOpenSession(null, null, null, $studentUser->auditoire_id);
        }

        if (! $session) {
            throw new DomainException('SESSION_CLOSED');
        }

        // 2b. Contrôle strict de l'auditoire (Point 5 : multi-auditoires)
        $studentAuditoireId = $studentUser->auditoire_id;
        $sessionAuditoireId = $session->auditoire_id ?? $session->course?->auditoire_id;

        if ($studentAuditoireId && $sessionAuditoireId && (int) $studentAuditoireId !== (int) $sessionAuditoireId) {
            throw new DomainException('AUDITOIRE_MISMATCH');
        }

        // 3. Contrôle du jeton signé et validité dans le temps
        $tokenValidation = $this->qrTokenService->validateToken($token, $session);
        if (! $tokenValidation['valid']) {
            throw new DomainException($tokenValidation['code'] ?? 'QR_INVALID');
        }

        // 4. Contrôle GPS (Haversine, précision, rayon)
        // Chaque séance (cours du prof ou activité CP) possède ses propres coordonnées et rayon indépendants
        $defaultSettings = new CourseSetting([
            'geo_lat' => -4.3267,
            'geo_lng' => 15.3022,
            'geo_radius_m' => 350,
            'geo_max_accuracy_m' => 250,
            'qr_ttl_seconds' => 15,
            'qr_grace_slots' => 1,
        ]);
        $baseSettings = $session->course->settings ?? $defaultSettings;

        $hasSessionCoords = $session->lat !== null && $session->lng !== null && ((float) $session->lat !== 0.0 || (float) $session->lng !== 0.0);
        if ($hasSessionCoords) {
            $courseSettings = clone $baseSettings;
            $courseSettings->geo_lat = $session->lat;
            $courseSettings->geo_lng = $session->lng;
            $courseSettings->geo_radius_m = max(150, (int) ($session->radius_m ?? $baseSettings->geo_radius_m ?? 150));
            $courseSettings->geo_max_accuracy_m = max(250, (int) ($baseSettings->geo_max_accuracy_m ?? 250));
            $geoCheck = $this->geoService->check($lat, $lng, $accuracy, $courseSettings);
        } else {
            $courseSettings = clone $baseSettings;
            $courseSettings->geo_max_accuracy_m = max(250, (int) ($baseSettings->geo_max_accuracy_m ?? 250));
            $geoCheck = $this->geoService->check($lat, $lng, $accuracy, $courseSettings);
        }

        if (! $geoCheck['allowed']) {
            throw new DomainException($geoCheck['code'] ?? 'OUT_OF_ZONE');
        }

        // 5. Recherche ou création de la fiche Student liée au User
        $student = Student::firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'auditoire_id' => $studentUser->auditoire_id ?? $session->auditoire_id,
                'last_name' => $studentUser->last_name,
                'middle_name' => $studentUser->middle_name,
                'first_name' => $studentUser->first_name,
                'name_key' => NameNormalizer::normalize(
                    trim("{$studentUser->last_name} {$studentUser->middle_name} {$studentUser->first_name}")
                ),
                'enrolled_at' => null, // Sera renseigné à la 1re confirmation
            ]
        );

        if ($studentUser->auditoire_id && ! $student->auditoire_id) {
            $student->update(['auditoire_id' => $studentUser->auditoire_id]);
        }

        // 6. Contrôle anti-doublon d'étudiant (RM-08)
        $alreadyScanned = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->exists();

        if ($alreadyScanned) {
            throw new DomainException('ALREADY_SCANNED');
        }

        // 6b. Contrôle anti-fraude par appareil : empêche qu'un même téléphone scanne pour un autre étudiant
        if (! empty($deviceFingerprint)) {
            $deviceAlreadyUsed = Attendance::where('class_session_id', $session->id)
                ->where('device_fingerprint', $deviceFingerprint)
                ->where('student_id', '!=', $student->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->exists();

            if ($deviceAlreadyUsed) {
                throw new DomainException('DEVICE_ALREADY_USED');
            }
        }

        // 7. Calcul de la cote selon l'heure du serveur
        $now = Carbon::now(config('app.timezone'));
        $grading = $this->gradingService->calculate($session, $now);

        return DB::transaction(function () use ($session, $student, $studentUser, $now, $grading, $lat, $lng, $accuracy, $geoCheck, $deviceFingerprint) {
            $attendance = Attendance::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'arrived_at' => $now,
                'source' => 'qr',
                'added_by_user_id' => $studentUser->id,
                'status' => 'pending',
                'score' => $grading['score'],
                'minutes_late' => $grading['minutes_late'],
                'lat' => $lat,
                'lng' => $lng,
                'accuracy_m' => $accuracy,
                'distance_m' => $geoCheck['distance_m'],
                'device_fingerprint' => $deviceFingerprint,
            ]);

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $student->id,
                'class_session_id' => $session->id,
                'user_id' => $studentUser->id,
                'action' => 'student_scan',
                'old_status' => null,
                'new_status' => 'pending',
                'created_at' => $now,
            ]);

            return $attendance;
        });
    }

    /**
     * Présence automatique du CP/CPA lors de sa 1re obtention d'un QR dans la séance (RM-18).
     */
    public function recordCpGate(
        User $cpUser,
        ClassSession $session,
        float $lat,
        float $lng,
        float $accuracy,
        float $distance
    ): ?Attendance {
        $student = Student::where('user_id', $cpUser->id)->first();
        if (! $student) {
            return null;
        }

        // Ne crée rien si une présence existe déjà pour cette séance (index unique)
        $existing = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return null;
        }

        $now = Carbon::now(config('app.timezone'));
        $grading = $this->gradingService->calculate($session, $now);

        return DB::transaction(function () use ($session, $student, $cpUser, $now, $grading, $lat, $lng, $accuracy, $distance) {
            $attendance = Attendance::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'arrived_at' => $now,
                'source' => 'cp_gate',
                'added_by_user_id' => $cpUser->id,
                'status' => 'pending',
                'score' => $grading['score'],
                'minutes_late' => $grading['minutes_late'],
                'lat' => $lat,
                'lng' => $lng,
                'accuracy_m' => $accuracy,
                'distance_m' => $distance,
            ]);

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $student->id,
                'class_session_id' => $session->id,
                'user_id' => $cpUser->id,
                'action' => 'cp_gate',
                'old_status' => null,
                'new_status' => 'pending',
                'created_at' => $now,
            ]);

            return $attendance;
        });
    }

    /**
     * Ajout manuel par le titulaire (RM-06 : statut confirmed, calcul à l'heure du serveur).
     */
    public function recordTeacherManual(
        ClassSession $session,
        Student $student,
        User $teacher,
        ?string $note = null,
        ?float $customScore = null,
        ?Carbon $arrivalTime = null
    ): Attendance {
        $existing = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            throw new DomainException('ALREADY_SCANNED');
        }

        $now = Carbon::now(config('app.timezone'));
        $effectiveTime = $arrivalTime ?? $now;
        // Si l'ajout intervient avant le début officiel, on borne à starts_at (10/10)
        if ($effectiveTime->lessThan($session->starts_at)) {
            $effectiveTime = $session->starts_at;
        }
        if ($effectiveTime->greaterThanOrEqualTo($session->ends_at)) {
            $effectiveTime = $session->ends_at->copy()->subMinute();
        }

        $grading = $this->gradingService->calculate($session, $effectiveTime);
        $finalScore = $customScore !== null ? round(max(0.0, min(10.0, $customScore)), 1) : $grading['score'];

        return DB::transaction(function () use ($session, $student, $teacher, $now, $effectiveTime, $grading, $finalScore, $note) {
            $attendance = Attendance::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'arrived_at' => $effectiveTime,
                'source' => 'teacher_manual',
                'added_by_user_id' => $teacher->id,
                'status' => 'confirmed',
                'score' => $finalScore,
                'minutes_late' => $grading['minutes_late'],
                'validated_by' => $teacher->id,
                'validated_at' => $now,
                'note' => $note,
            ]);

            // Si 1re confirmation de l'étudiant, il entre dans la liste officielle du cours
            if ($student->enrolled_at === null) {
                $student->update(['enrolled_at' => $now]);
            }

            // Supprime toute justification d'absence antérieure
            AbsenceJustification::where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->delete();

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $student->id,
                'class_session_id' => $session->id,
                'user_id' => $teacher->id,
                'action' => 'teacher_manual_create',
                'old_status' => null,
                'new_status' => 'confirmed',
                'created_at' => $now,
            ]);

            app(WeAdminCacheService::class)->invalidateLeaderboard();

            return $attendance;
        });
    }

    /**
     * Ajout manuel par un CP / CPA (statut pending).
     */
    public function recordCpManual(
        ClassSession $session,
        Student $student,
        User $cp,
        ?float $customScore = null,
        ?Carbon $arrivalTime = null
    ): Attendance {
        $existing = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            throw new DomainException('ALREADY_SCANNED');
        }

        $now = Carbon::now(config('app.timezone'));
        $effectiveTime = $arrivalTime ?? $now;
        $grading = $this->gradingService->calculate($session, $effectiveTime);
        $finalScore = $customScore !== null ? round(max(0.0, min(10.0, $customScore)), 1) : $grading['score'];

        return DB::transaction(function () use ($session, $student, $cp, $now, $effectiveTime, $grading, $finalScore) {
            $attendance = Attendance::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'arrived_at' => $effectiveTime,
                'source' => 'cp_manual',
                'added_by_user_id' => $cp->id,
                'status' => 'pending',
                'score' => $finalScore,
                'minutes_late' => $grading['minutes_late'],
            ]);

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $student->id,
                'class_session_id' => $session->id,
                'user_id' => $cp->id,
                'action' => 'cp_manual_create',
                'old_status' => null,
                'new_status' => 'pending',
                'created_at' => $now,
            ]);

            return $attendance;
        });
    }

    /**
     * Confirmation d'une présence par le titulaire.
     */
    public function confirm(Attendance $attendance, User $teacher): Attendance
    {
        return DB::transaction(function () use ($attendance, $teacher) {
            $oldStatus = $attendance->status;
            $now = Carbon::now(config('app.timezone'));

            $attendance->update([
                'status' => 'confirmed',
                'validated_by' => $teacher->id,
                'validated_at' => $now,
            ]);

            // Première confirmation : entrée dans la liste officielle du cours (D5)
            $student = $attendance->student;
            if ($student && $student->enrolled_at === null) {
                $student->update(['enrolled_at' => $now]);
            }

            // RM-19 : Supprime une éventuelle justification d'absence
            AbsenceJustification::where('class_session_id', $attendance->class_session_id)
                ->where('student_id', $attendance->student_id)
                ->delete();

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $attendance->student_id,
                'class_session_id' => $attendance->class_session_id,
                'user_id' => $teacher->id,
                'action' => 'confirm',
                'old_status' => $oldStatus,
                'new_status' => 'confirmed',
                'created_at' => $now,
            ]);

            app(WeAdminCacheService::class)->invalidateLeaderboard();

            return $attendance;
        });
    }

    /**
     * Annulation d'une présence par le titulaire (réversible).
     */
    public function cancel(Attendance $attendance, User $teacher): Attendance
    {
        return DB::transaction(function () use ($attendance, $teacher) {
            $oldStatus = $attendance->status;
            $now = Carbon::now(config('app.timezone'));

            $attendance->update([
                'status' => 'cancelled',
                'validated_by' => $teacher->id,
                'validated_at' => $now,
            ]);

            AttendanceAudit::create([
                'attendance_id' => $attendance->id,
                'student_id' => $attendance->student_id,
                'class_session_id' => $attendance->class_session_id,
                'user_id' => $teacher->id,
                'action' => 'cancel',
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'created_at' => $now,
            ]);

            app(WeAdminCacheService::class)->invalidateLeaderboard();

            return $attendance;
        });
    }
}
