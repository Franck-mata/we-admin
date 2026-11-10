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
        'opens_at',
        'starts_at',
        'ends_at',
        'status',
        'closed_at',
        'qr_secret',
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

    /**
     * Cours associé.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Utilisateur (titulaire) ayant créé la séance.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

        $now = Carbon::now();

        if ($now->lt($this->opens_at)) {
            return 'scheduled';
        }

        if ($now->gte($this->opens_at) && $now->lt($this->ends_at)) {
            return 'open';
        }

        return 'closed';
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
