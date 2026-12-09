<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'code',
        'auditoire_id',
        'description',
        'price',
        'created_by',
        'is_active',
        'orders_open',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'orders_open' => 'boolean',
    ];

    public function auditoire(): BelongsTo
    {
        return $this->belongsTo(Auditoire::class, 'auditoire_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(MaterialOrderItem::class);
    }
}
