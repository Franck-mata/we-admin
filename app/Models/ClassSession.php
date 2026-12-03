<?php

namespace App\Models;

use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /**
     * Attributs assignables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'auditoire_id',
        'owner_id',
        'owner_role',
        'session_type',
        'opens_at',
        'starts_at',
        'ends_at',
        'status',
        'closed_at',
        'qr_secret',
        'lat',
        'lng',
        'radius_m',
        'created_by',
    ];

    /**
     * Attributs masqués lors de la sérialisation (le secret QR ne fuite jamais côté client, Section 9).
     *
     * @var list<string>
     */
    protected $hidden = [
        'qr_secret',
    ];

    /**
     * Casts de dates et attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ClassSession $session) {
            if (empty($session->session_type)) {
                $session->session_type = 'main';
            }

            if (empty($session->owner_id)) {
                $courseTeacherId = null;
                if ($session->course_id) {
                    $courseTeacherId = Course::where('id', $session->course_id)->value('teacher_id');
                }

                if ($session->session_type === 'main' && $courseTeacherId) {
                    $session->owner_id = $courseTeacherId;
                } else {
                    $session->owner_id = $session->created_by ?? $courseTeacherId;
                }
            }

            if (empty($session->created_by) && ! empty($session->owner_id)) {
                $session->created_by = $session->owner_id;
            }

            if (empty($session->owner_role) && ! empty($session->owner_id)) {
                $owner = User::find($session->owner_id);
                $session->owner_role = $owner?->role ?? 'teacher';
            }

            if (empty($session->auditoire_id)) {
                $auditoireId = null;
                if ($session->course_id) {
                    $auditoireId = Course::where('id', $session->course_id)->value('auditoire_id');
                }
                if (! $auditoireId && ! empty($session->owner_id)) {
                    $auditoireId = User::where('id', $session->owner_id)->value('auditoire_id');
                }
                $session->auditoire_id = $auditoireId ?? Auditoire::where('code', 'AP2A')->value('id');
            }
        });
    }

    /**
     * Cours associé.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Auditoire associé à cette séance.
     */
    public function auditoire(): BelongsTo
    {
        return $this->belongsTo(Auditoire::class, 'auditoire_id');
    }

    /**
     * Propriétaire direct de la séance (RM Séparation des rôles).
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Utilisateur ayant créé la séance.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Vérifie si un utilisateur est propriétaire de la séance.
     */
    public function isOwnedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // Pour les activités CP/CPA : seul le CP/CPA créateur est propriétaire
        if ($this->session_type === 'activity') {
            return (int) ($this->owner_id ?? $this->created_by) === (int) $user->id;
        }

        // Pour les cours principaux : le titulaire du cours ou le créateur prof
        $teacherId = $this->course?->teacher_id ?? Course::where('id', $this->course_id)->value('teacher_id');

        return (int) ($this->owner_id ?? $this->created_by) === (int) $user->id
            || ($teacherId !== null && (int) $teacherId === (int) $user->id);
    }

    /**
     * Présences enregistrées pour cette séance.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Absences justifiées pour cette séance.
     */
    public function absenceJustifications(): HasMany
    {
        return $this->hasMany(AbsenceJustification::class);
    }

    /**
     * Statut effectif calculé à la demande selon l'heure du serveur (RM-10).
     * Aucun cron / scheduler n'est requis en production.
     */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        if ($this->closed_at !== null) {
            return 'closed';
        }

        $now = Carbon::now(config('app.timezone'));

        // Tolérance de 10 minutes avant l'ouverture officielle pour les séances du jour
        if ($now->lt($this->opens_at->copy()->subMinutes(10))) {
            return 'scheduled';
        }

        if ($now->gte($this->ends_at)) {
            return 'awaiting_close';
        }

        return 'open';
    }

    /**
     * Vérifie si la séance est actuellement ouverte aux scans.
     */
    public function isOpen(): bool
    {
        return $this->effective_status === 'open';
    }

    /**
     * Vérifie si la séance est clôturée.
     */
    public function isClosed(): bool
    {
        return $this->effective_status === 'closed';
    }

    /**
     * Vérifie si la séance est programmée pour plus tard.
     */
    public function isScheduled(): bool
    {
        return $this->effective_status === 'scheduled';
    }

    /**
     * Vérifie si la séance a été annulée.
     */
    public function isCancelled(): bool
    {
        return $this->effective_status === 'cancelled';
    }
}
