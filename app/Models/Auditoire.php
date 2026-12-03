<?php

namespace App\Models;

use Database\Factories\AuditoireFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Auditoire extends Model
{
    /** @use HasFactory<AuditoireFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Utilisateur créateur (généralement le professeur monteur).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Utilisateurs associés à cet auditoire (étudiants, CP, CPA).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'auditoire_id');
    }

    /**
     * Fiches étudiantes officielles de cet auditoire.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'auditoire_id');
    }

    /**
     * Cours et activités rattachés à cet auditoire.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'auditoire_id');
    }

    /**
     * Séances de présence tenues dans cet auditoire.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class, 'auditoire_id');
    }

    /**
     * Cours principal dispensé dans cet auditoire.
     */
    public function mainCourse(): HasOne
    {
        return $this->hasOne(Course::class, 'auditoire_id')->where('type', 'main');
    }

    /**
     * Compte du Chef de Promotion (CP) titulaire pour cet auditoire.
     */
    public function cpUser(): HasOne
    {
        return $this->hasOne(User::class, 'auditoire_id')->where('role', 'cp');
    }

    /**
     * Compte du Chef de Promotion Adjoint (CPA) pour cet auditoire.
     */
    public function cpaUser(): HasOne
    {
        return $this->hasOne(User::class, 'auditoire_id')->where('role', 'cpa');
    }
}
