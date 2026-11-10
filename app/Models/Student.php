<?php

namespace App\Models;

use Database\Factories\StudentFactory;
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
        'last_name',
        'middle_name',
        'first_name',
        'name_key',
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
        ];
    }

    /**
     * Compte utilisateur lié (si l'étudiant s'est inscrit).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
