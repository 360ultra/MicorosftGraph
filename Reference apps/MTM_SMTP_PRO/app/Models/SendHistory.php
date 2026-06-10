<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SendHistory extends Model
{
    use HasFactory;

    protected $table = 'send_history';

    protected $fillable = [
        'smtp_account_id',
        'campaign_id',
        'email_id',
        'status',
        'error_message',
        'opened',
        'opened_at',
        'clicked',
        'clicked_at',
        'unsubscribed',
        'unsubscribed_at',
        'sent_at',
        'delivered_at',
        'metadata',
    ];

    protected $casts = [
        'opened' => 'boolean',
        'opened_at' => 'datetime',
        'clicked' => 'boolean',
        'clicked_at' => 'datetime',
        'unsubscribed' => 'boolean',
        'unsubscribed_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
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
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function markAsDelivered(): void
    {
        $this->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);
    }

    public function markAsFailed(string $errorMessage = null): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]);
    }

    public function markAsBounced(): void
    {
        $this->update(['status' => 'bounced']);
    }

    public function markAsOpened(): void
    {
        $this->update([
            'opened' => true,
            'opened_at' => now(),
        ]);
    }

    public function markAsClicked(): void
    {
        $this->update([
            'clicked' => true,
            'clicked_at' => now(),
        ]);
    }

    public function markAsUnsubscribed(): void
    {
        $this->update([
            'unsubscribed' => true,
            'unsubscribed_at' => now(),
        ]);
    }

    public function isSuccessful(): bool
    {
        return in_array($this->status, ['sent', 'delivered']);
    }

    public function isFailed(): bool
    {
        return in_array($this->status, ['failed', 'bounced']);
    }
}
