<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SendQueue extends Model
{
    use HasFactory;

    protected $table = 'send_queue';

    protected $fillable = [
        'smtp_account_id',
        'campaign_id',
        'email_id',
        'priority',
        'status',
        'scheduled_at',
        'processed_at',
        'attempts',
        'max_attempts',
        'error_message',
        'metadata',
    ];

    protected $casts = [
        'priority' => 'integer',
        'scheduled_at' => 'datetime',
        'processed_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'metadata' => 'array',
    ];

    // Relationships
    public function smtpAccount(): BelongsTo
    {
        return $this->belongsTo(SmtpAccount::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function email(): BelongsTo
    {
        return $this->belongsTo(Email::class);
    }

    // Methods
    public function isReadyToProcess(): bool
    {
        return $this->status === 'pending' && 
               (!$this->scheduled_at || $this->scheduled_at->isPast());
    }

    public function markAsProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'processed_at' => now(),
        ]);
    }

    public function markAsFailed(string $errorMessage = null): void
    {
        $this->increment('attempts');
        
        if ($this->attempts >= $this->max_attempts) {
            $this->update([
                'status' => 'failed',
                'error_message' => $errorMessage,
                'processed_at' => now(),
            ]);
        } else {
            $this->update([
                'status' => 'pending',
                'error_message' => $errorMessage,
            ]);
        }
    }

    public function canRetry(): bool
    {
        return $this->attempts < $this->max_attempts;
    }

    public function setHighPriority(): void
    {
        $this->update(['priority' => 10]);
    }

    public function setLowPriority(): void
    {
        $this->update(['priority' => 0]);
    }
}
