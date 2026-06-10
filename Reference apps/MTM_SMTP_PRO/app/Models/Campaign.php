<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'subject',
        'subject_encoding',
        'from_name_encoding',
        'body',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
        'total_emails',
        'sent_emails',
        'failed_emails',
        'delivery_rate',
        'settings',
        'notes',
        'smtp_accounts',
        'email_list_ids',
        'network_id',
        'offer_id',
        'use_reply_to',
        'from_name',
        'from_email',
        'reply_to',
        'description',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'total_emails' => 'integer',
        'sent_emails' => 'integer',
        'failed_emails' => 'integer',
        'delivery_rate' => 'decimal:2',
        'settings' => 'array',
        'smtp_accounts' => 'array',
        'email_list_ids' => 'array',
        'use_reply_to' => 'boolean',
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

    public function aiAnalytics(): HasMany
    {
        return $this->hasMany(AiAnalytics::class, 'target_id')->where('target_type', 'campaign');
    }

    public function emailLists()
    {
        return $this->belongsToMany(\App\Models\EmailList::class, 'email_lists', 'id', 'id')
            ->whereIn('id', $this->email_list_ids ?? []);
    }

    public function network()
    {
        return $this->belongsTo(\App\Models\Network::class);
    }

    public function offer()
    {
        return $this->belongsTo(\App\Models\Offer::class);
    }

    // Methods
    public function isReadyToSend(): bool
    {
        return $this->status === 'scheduled' && 
               $this->scheduled_at && 
               $this->scheduled_at->isPast();
    }

    public function start(): void
    {
        $this->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    public function pause(): void
    {
        $this->update(['status' => 'paused']);
    }

    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function fail(): void
    {
        $this->update([
            'status' => 'failed',
            'completed_at' => now(),
        ]);
    }

    public function updateProgress(): void
    {
        $total = $this->sendHistory()->count();
        $sent = $this->sendHistory()->where('status', 'sent')->count();
        $failed = $this->sendHistory()->where('status', 'failed')->count();
        
        $deliveryRate = $total > 0 ? ($sent / $total) * 100 : 0;
        
        $this->update([
            'total_emails' => $total,
            'sent_emails' => $sent,
            'failed_emails' => $failed,
            'delivery_rate' => $deliveryRate,
        ]);
    }

    // Campaign name fallback
    public function getDisplayNameAttribute()
    {
        return $this->name ?: 'Campaign #' . $this->id;
    }
}
