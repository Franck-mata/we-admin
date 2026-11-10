<?php

namespace App\Models;

use Database\Factories\CourseSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseSetting extends Model
{
    /** @use HasFactory<CourseSettingFactory> */
    use HasFactory;

    /**
     * Attributs assignables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'geo_lat',
        'geo_lng',
        'geo_radius_m',
        'geo_max_accuracy_m',
        'grading_tolerance_minutes',
        'grading_step_minutes',
        'grading_penalty_half_points',
        'grading_max',
        'absence_threshold_minutes',
        'qr_ttl_seconds',
        'qr_grace_slots',
    ];

    /**
     * Casts d'attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'geo_lat' => 'float',
            'geo_lng' => 'float',
            'geo_radius_m' => 'integer',
            'geo_max_accuracy_m' => 'integer',
            'grading_tolerance_minutes' => 'integer',
            'grading_step_minutes' => 'integer',
            'grading_penalty_half_points' => 'integer',
            'grading_max' => 'integer',
            'absence_threshold_minutes' => 'integer',
            'qr_ttl_seconds' => 'integer',
            'qr_grace_slots' => 'integer',
        ];
    }

    /**
     * Cours associé aux réglages.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }
}
