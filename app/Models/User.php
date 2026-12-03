<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Les attributs assignables en masse.
     * Note de sécurité : 'role' n'est jamais assigné depuis un formulaire public (RM-16).
     *
     * @var list<string>
     */
    protected $fillable = [
        'role',
        'auditoire_id',
        'email',
        'email_verified_at',
        'password',
        'last_name',
        'middle_name',
        'first_name',
        'avatar_path',
        'must_change_password',
        'profile_confirmed_at',
        'is_active',
        'last_login_at',
    ];

    /**
     * Les attributs masqués pour la sérialisation.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Obtenir les conversions de types pour les attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Fiche d'étudiant associée (pour CP, CPA et étudiants confirmés).
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /**
     * Auditoire rattaché (étudiants, CP, CPA).
     */
    public function auditoire(): BelongsTo
    {
        return $this->belongsTo(Auditoire::class, 'auditoire_id');
    }

    /**
     * Nom complet formaté (Nom Postnom Prénom).
     */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->last_name} {$this->middle_name} {$this->first_name}");
    }

    /**
     * Envoie la notification de vérification d'e-mail en français.
     */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->hasVerifiedEmail()) {
            return;
        }

        try {
            $this->notify(new VerifyEmailNotification);
        } catch (\Throwable $e) {
            Log::warning('Email verification skipped: '.$e->getMessage());
        }
    }

    /**
     * Envoie la notification de réinitialisation de mot de passe en français.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Vérifie si l'utilisateur est le titulaire du cours.
     */
    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    /**
     * Vérifie si l'utilisateur est chef de promotion (CP).
     */
    public function isCp(): bool
    {
        return $this->role === 'cp';
    }

    /**
     * Vérifie si l'utilisateur est chef de promotion adjoint (CPA).
     */
    public function isCpa(): bool
    {
        return $this->role === 'cpa';
    }

    /**
     * Vérifie si l'utilisateur est CP ou CPA.
     */
    public function isCpOrCpa(): bool
    {
        return in_array($this->role, ['cp', 'cpa'], true);
    }

    /**
     * Vérifie si l'utilisateur est un étudiant classique.
     */
    public function isStudent(): bool
    {
        return $this->role === 'student';
    }
}
