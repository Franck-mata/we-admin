<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_session_id',
        'student_id',
        'arrived_at',
        'source',
        'added_by_user_id',
        'status',
        'score',
        'minutes_late',
        'lat',
        'lng',
        'accuracy_m',
        'distance_m',
        'device_fingerprint',
        'validated_by',
        'validated_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'arrived_at' => 'datetime',
            'validated_at' => 'datetime',
            'score' => 'float',
            'minutes_late' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
            'accuracy_m' => 'float',
            'distance_m' => 'float',
        ];
    }

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function addedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(AttendanceAudit::class);
    }
}
