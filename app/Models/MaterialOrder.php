<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'student_id',
        'external_student_name',
        'external_student_matricule',
        'is_manual_entry',
        'total_amount',
        'paid_amount',
        'status',
        'expires_at',
        'validated_by',
        'validated_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'is_manual_entry' => 'boolean',
        'expires_at' => 'datetime',
        'validated_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialOrderItem::class);
    }

    /**
     * Nom complet affichable de l'étudiant (Nom Postnom Prénom, qu'il soit inscrit ou externe).
     */
    public function getStudentDisplayNameAttribute(): string
    {
        if ($this->student) {
            return $this->student->full_name;
        }

        return $this->external_student_name ?? 'Étudiant externe';
    }

    public function getStudentLastNameAttribute(): string
    {
        if ($this->student) {
            return (string) $this->student->last_name;
        }

        $parts = preg_split('/\s+/', trim((string) $this->external_student_name)) ?: [];

        return $parts[0] ?? 'Étudiant';
    }

    public function getStudentMiddleNameAttribute(): string
    {
        if ($this->student) {
            return (string) ($this->student->middle_name ?? '-');
        }

        $parts = preg_split('/\s+/', trim((string) $this->external_student_name)) ?: [];

        return count($parts) >= 3 ? $parts[1] : '-';
    }

    public function getStudentFirstNameAttribute(): string
    {
        if ($this->student) {
            return (string) $this->student->first_name;
        }

        $parts = preg_split('/\s+/', trim((string) $this->external_student_name)) ?: [];
        if (count($parts) >= 3) {
            return implode(' ', array_slice($parts, 2));
        }

        return $parts[1] ?? '-';
    }

    /**
     * Matricule affichable de l'étudiant.
     */
    public function getStudentDisplayMatriculeAttribute(): ?string
    {
        if ($this->student) {
            return $this->student->matricule;
        }

        return $this->external_student_matricule;
    }

    /**
     * Vérifie et applique l'expiration dynamique de la commande si dépassée.
     */
    public function checkAndApplyExpiration(): void
    {
        if (in_array($this->status, ['validated', 'cancelled', 'expired'], true)) {
            return;
        }

        if ($this->expires_at && now()->greaterThan($this->expires_at)) {
            $hasValidatedItems = $this->items()->where('status', 'validated')->exists();
            $this->update([
                'status' => $hasValidatedItems ? 'partially_validated' : 'expired',
            ]);

            $this->items()
                ->where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);
        }
    }
}
