<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmtpAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'email',
        'password',
        'smtp_host',
        'smtp_port',
        'is_active',
        'daily_limit',
        'hourly_limit',
        'monthly_limit',
        'weekly_limit',
        'daily_sent',
        'hourly_sent',
        'monthly_sent',
        'weekly_sent',
        'health_score',
        'last_sent_at',
        'last_checked_at',
        'settings',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'daily_sent' => 'integer',
        'hourly_sent' => 'integer',
        'monthly_sent' => 'integer',
        'weekly_sent' => 'integer',
        'health_score' => 'decimal:2',
        'last_sent_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'settings' => 'array',
    ];

    protected $hidden = [
        'password',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sendHistory(): HasMany
    {
        return $this->hasMany(SendHistory::class);
    }

    public function sendQueue(): HasMany
    {
        return $this->hasMany(SendQueue::class);
    }

    // Methods
    public function canSend(): bool
    {
        return $this->is_active && 
               $this->daily_sent < $this->daily_limit &&
               $this->hourly_sent < $this->hourly_limit &&
               $this->monthly_sent < $this->monthly_limit &&
               $this->weekly_sent < $this->weekly_limit &&
               $this->health_score > 0.5;
    }

    public function incrementSentCounts(): void
    {
        $this->increment('daily_sent');
        $this->increment('hourly_sent');
        $this->increment('monthly_sent');
        $this->increment('weekly_sent');
        $this->update(['last_sent_at' => now()]);
    }

    public function resetDailyCounts(): void
    {
        $this->update(['daily_sent' => 0]);
    }

    public function resetHourlyCounts(): void
    {
        $this->update(['hourly_sent' => 0]);
    }

    public function resetWeeklyCounts(): void
    {
        $this->update(['weekly_sent' => 0]);
    }

    public function resetMonthlyCounts(): void
    {
        $this->update(['monthly_sent' => 0]);
    }
}
