<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAnalytics extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'target_type',
        'target_id',
        'confidence_score',
        'predictions',
        'recommendations',
        'generated_content',
        'is_approved',
        'processed_at',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:2',
        'predictions' => 'array',
        'recommendations' => 'array',
        'generated_content' => 'array',
        'is_approved' => 'boolean',
        'processed_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function approve(): void
    {
        $this->update(['is_approved' => true]);
    }

    public function reject(): void
    {
        $this->update(['is_approved' => false]);
    }

    public function markAsProcessed(): void
    {
        $this->update(['processed_at' => now()]);
    }

    public function getTargetModel()
    {
        $modelClass = 'App\\Models\\' . ucfirst($this->target_type);
        return $modelClass::find($this->target_id);
    }

    public function isHighConfidence(): bool
    {
        return $this->confidence_score >= 0.8;
    }

    public function isMediumConfidence(): bool
    {
        return $this->confidence_score >= 0.6 && $this->confidence_score < 0.8;
    }

    public function isLowConfidence(): bool
    {
        return $this->confidence_score < 0.6;
    }
}
