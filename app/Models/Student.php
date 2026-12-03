<?php

namespace App\Models;

use App\Services\NameNormalizer;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * Attributs assignables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'auditoire_id',
        'last_name',
        'middle_name',
        'first_name',
        'name_key',
        'sorted_name_key',
        'is_quarantined',
        'enrolled_at',
        'created_by_user_id',
    ];

    /**
     * Conversions de types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'is_quarantined' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            if (empty($student->name_key) || $student->isDirty(['last_name', 'middle_name', 'first_name'])) {
                $student->name_key = NameNormalizer::generateKey(
                    $student->last_name,
                    $student->middle_name,
                    $student->first_name
                );
            }

            if (empty($student->sorted_name_key) || $student->isDirty(['last_name', 'middle_name', 'first_name'])) {
                $student->sorted_name_key = NameNormalizer::generateSortedKey(
                    $student->last_name,
                    $student->middle_name,
                    $student->first_name
                );
            }
        });
    }

    /**
     * Scope pour exclure les étudiants mis en quarantaine (fantômes / doublons).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_quarantined', false);
    }

    /**
     * Compte utilisateur lié (si l'étudiant s'est inscrit).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Auditoire auquel appartient l'étudiant.
     */
    public function auditoire(): BelongsTo
    {
        return $this->belongsTo(Auditoire::class, 'auditoire_id');
    }

    /**
     * Titulaire ou CP ayant créé la fiche manuellement.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function absenceJustifications(): HasMany
    {
        return $this->hasMany(AbsenceJustification::class);
    }

    /**
     * Nom complet (Nom Postnom Prénom).
     */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->last_name} {$this->middle_name} {$this->first_name}");
    }

    /**
     * Indique si l'étudiant est officiellement inscrit sur la liste du cours.
     */
    public function isEnrolled(): bool
    {
        return $this->enrolled_at !== null;
    }
}
