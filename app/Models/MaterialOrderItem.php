<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_order_id',
        'course_material_id',
        'unit_price',
        'status',
        'expires_at',
        'validated_by',
        'validated_at',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'expires_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaterialOrder::class, 'material_order_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(CourseMaterial::class, 'course_material_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
