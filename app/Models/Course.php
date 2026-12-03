<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * Attributs assignables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'code',
        'type',
        'auditoire_id',
        'teacher_id',
        'created_by_user_id',
        'institution_name',
        'academic_year',
        'promotion',
    ];

    /**
     * Auditoire auquel ce cours est rattaché.
     */
    public function auditoire(): BelongsTo
    {
        return $this->belongsTo(Auditoire::class, 'auditoire_id');
    }

    /**
     * Titulaire du cours.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Paramètres configurables du cours (barème, géolocalisation, QR).
     */
    public function settings(): HasOne
    {
        return $this->hasOne(CourseSetting::class, 'course_id');
    }

    /**
     * Séances d'apprentissage liées à ce cours.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class, 'course_id');
    }
}
