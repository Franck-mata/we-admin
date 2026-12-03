<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SessionStateService
{
    /**
     * Calcule le statut effectif d'une séance à la demande (RM-10).
     */
    public function getEffectiveStatus(ClassSession $session): string
    {
        return $session->effective_status;
    }

    /**
     * Recherche la séance actuellement active (open) pour un cours donné (RM-11).
     */
    public function getActiveSession(?Course $course = null, ?User $owner = null, ?string $sessionType = null, ?int $auditoireId = null): ?ClassSession
    {
        return $this->getActiveOpenSession($course, $owner, $sessionType, $auditoireId);
    }

    /**
     * Alias de recherche de la séance active ouverte.
     * Permet le filtrage strict par propriétaire (owner_id), par type de séance et par auditoire.
     */
    public function getActiveOpenSession(?Course $course = null, ?User $owner = null, ?string $sessionType = null, ?int $auditoireId = null): ?ClassSession
    {
        $now = Carbon::now(config('app.timezone'));

        $query = ClassSession::query();

        if ($course) {
            $query->where('course_id', $course->id);
        }

        if ($owner) {
            $query->where('owner_id', $owner->id);
        }

        if ($sessionType !== null) {
            $query->where('session_type', $sessionType);
        }

        if ($auditoireId !== null) {
            $query->where('auditoire_id', $auditoireId);
        }

        // Seules les séances non annulées et non clôturées manuellement.
        // Tolérance de dérive temporelle de 10 minutes sur opens_at pour éviter tout blocage lié au décalage d'horloge.
        $candidates = $query->where('status', '!=', 'cancelled')
            ->whereNull('closed_at')
            ->where('opens_at', '<=', $now->copy()->addMinutes(10))
            ->where('ends_at', '>', $now)
            ->get();

        foreach ($candidates as $session) {
            if ($session->effective_status === 'open') {
                return $session;
            }
        }

        return null;
    }

    /**
     * Ouvre une séance immédiatement (« Ouvrir maintenant » - RM-09, RM-11).
     *
     * @throws ValidationException
     */
    public function openNow(
        Course $course,
        User $teacher,
        Carbon|\DateTimeInterface|null $startsAt = null,
        Carbon|\DateTimeInterface|null $endsAt = null,
        string $sessionType = 'main',
        ?float $lat = null,
        ?float $lng = null,
        ?float $radiusM = null,
        ?int $auditoireId = null
    ): ClassSession {
        $now = Carbon::now();
        $opensAt = $now->copy();

        // Si starts_at n'est pas spécifié, on prend l'heure courante
        $startsAt = $startsAt ? Carbon::instance($startsAt) : $now->copy();

        // Par défaut, durée officielle du cours de 4 heures (ex: 8h-12h)
        $endsAt = $endsAt ? Carbon::instance($endsAt) : $startsAt->copy()->addHours(4);

        $this->ensureNoOverlappingOpenSession($course, $opensAt, $endsAt, $teacher, $sessionType);

        return ClassSession::create([
            'course_id' => $course->id,
            'auditoire_id' => $auditoireId ?? $course->auditoire_id,
            'owner_id' => $teacher->id,
            'owner_role' => $teacher->role ?? 'teacher',
            'session_type' => $sessionType,
            'opens_at' => $opensAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'open',
            'closed_at' => null,
            'qr_secret' => Str::random(64),
            'lat' => $lat,
            'lng' => $lng,
            'radius_m' => $radiusM,
            'created_by' => $teacher->id,
        ]);
    }

    /**
     * Programme une séance pour une date/heure ultérieure (RM-09, RM-11).
     *
     * @throws ValidationException
     */
    public function schedule(
        Course $course,
        User $teacher,
        Carbon|\DateTimeInterface $opensAt,
        Carbon|\DateTimeInterface $startsAt,
        Carbon|\DateTimeInterface $endsAt,
        ?int $auditoireId = null
    ): ClassSession {
        $opensAt = Carbon::instance($opensAt);
        $startsAt = Carbon::instance($startsAt);
        $endsAt = Carbon::instance($endsAt);

        if ($opensAt->gt($startsAt)) {
            throw ValidationException::withMessages([
                'opens_at' => "L'heure d'ouverture des scans doit être antérieure ou égale au début officiel du cours.",
            ]);
        }

        if ($startsAt->gte($endsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => "L'heure de fin doit être postérieure à l'heure de début du cours.",
            ]);
        }

        $this->ensureNoOverlappingOpenSession($course, $opensAt, $endsAt, $teacher, 'main');

        return ClassSession::create([
            'course_id' => $course->id,
            'auditoire_id' => $auditoireId ?? $course->auditoire_id,
            'owner_id' => $teacher->id,
            'owner_role' => $teacher->role ?? 'teacher',
            'session_type' => 'main',
            'opens_at' => $opensAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'scheduled',
            'closed_at' => null,
            'qr_secret' => Str::random(64),
            'created_by' => $teacher->id,
        ]);
    }

    /**
     * Clôture manuellement une séance (RM-10).
     */
    public function close(ClassSession $session): void
    {
        $session->update([
            'status' => 'closed',
            'closed_at' => Carbon::now(),
        ]);

        app(WeAdminCacheService::class)->invalidateLeaderboard();
    }

    /**
     * Annule une séance.
     */
    public function cancel(ClassSession $session): void
    {
        $session->update([
            'status' => 'cancelled',
            'closed_at' => Carbon::now(),
        ]);

        app(WeAdminCacheService::class)->invalidateLeaderboard();
    }

    /**
     * Vérifie l'absence de chevauchement avec une autre séance ouverte du même type et propriétaire (RM-11).
     *
     * @throws ValidationException
     */
    protected function ensureNoOverlappingOpenSession(
        Course $course,
        Carbon|\DateTimeInterface $opensAt,
        Carbon|\DateTimeInterface $endsAt,
        ?User $owner = null,
        string $sessionType = 'main'
    ): void {
        $query = ClassSession::where('course_id', $course->id)
            ->where('session_type', $sessionType)
            ->where('status', '!=', 'cancelled')
            ->whereNull('closed_at');

        if ($owner) {
            $query->where('owner_id', $owner->id);
        }

        $overlapping = $query->where(function ($query) use ($opensAt, $endsAt): void {
            $query->whereBetween('opens_at', [$opensAt, $endsAt])
                ->orWhereBetween('ends_at', [$opensAt, $endsAt])
                ->orWhere(function ($q) use ($opensAt, $endsAt): void {
                    $q->where('opens_at', '<=', $opensAt)
                        ->where('ends_at', '>=', $endsAt);
                });
        })
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'session' => 'Une autre séance est déjà active ou programmée sur cette plage horaire (RM-11).',
            ]);
        }
    }
}
