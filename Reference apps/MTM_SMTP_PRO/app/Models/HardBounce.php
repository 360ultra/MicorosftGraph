<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HardBounce extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'email',
        'domain',
        'bounce_type',
        'bounce_code',
        'bounce_message',
        'bounce_category',
        'smtp_response',
        'campaign_id',
        'email_list_id',
        'is_processed',
        'processed_at',
        'metadata',
        'bounced_at',
    ];

    protected $casts = [
        'is_processed' => 'boolean',
        'bounced_at' => 'datetime',
        'processed_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $attributes = [
        'is_processed' => false,
        'bounced_at' => null,
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function emailList(): BelongsTo
    {
        return $this->belongsTo(EmailList::class);
    }

    // Scopes
    public function scopeProcessed($query)
    {
        return $query->where('is_processed', true);
    }

    public function scopeUnprocessed($query)
    {
        return $query->where('is_processed', false);
    }

    public function scopeByDomain($query, $domain)
    {
        return $query->where('domain', $domain);
    }

    public function scopeByBounceType($query, $bounceType)
    {
        return $query->where('bounce_type', $bounceType);
    }

    public function scopeByBounceCategory($query, $category)
    {
        return $query->where('bounce_category', $category);
    }

    public function scopeByCampaign($query, $campaignId)
    {
        return $query->where('campaign_id', $campaignId);
    }

    public function scopeByEmailList($query, $emailListId)
    {
        return $query->where('email_list_id', $emailListId);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('bounced_at', '>=', now()->subDays($days));
    }

    // Accessors
    public function getStatusBadgeAttribute()
    {
        return $this->is_processed ? 'Processed' : 'Pending';
    }

    public function getStatusColorAttribute()
    {
        return $this->is_processed ? 'green' : 'yellow';
    }

    public function getBounceTypeLabelAttribute()
    {
        return match($this->bounce_type) {
            'hard' => 'Hard Bounce',
            'soft' => 'Soft Bounce',
            'blocked' => 'Blocked',
            'spam' => 'Spam',
            'unsubscribed' => 'Unsubscribed',
            'complaint' => 'Complaint',
            default => ucfirst($this->bounce_type ?? 'Unknown'),
        };
    }

    public function getBounceCategoryLabelAttribute()
    {
        return match($this->bounce_category) {
            'invalid_email' => 'Invalid Email',
            'mailbox_full' => 'Mailbox Full',
            'domain_not_found' => 'Domain Not Found',
            'user_not_found' => 'User Not Found',
            'quota_exceeded' => 'Quota Exceeded',
            'spam_detected' => 'Spam Detected',
            'policy_violation' => 'Policy Violation',
            'temporary_failure' => 'Temporary Failure',
            default => ucfirst(str_replace('_', ' ', $this->bounce_category ?? 'Unknown')),
        };
    }

    public function getDaysSinceBounceAttribute()
    {
        return $this->bounced_at ? now()->diffInDays($this->bounced_at) : 0;
    }

    // Mutators
    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower(trim($value));
        $this->attributes['domain'] = substr(strrchr($value, "@"), 1);
    }

    public function setDomainAttribute($value)
    {
        $this->attributes['domain'] = strtolower(trim($value));
    }

    public function setBounceTypeAttribute($value)
    {
        $this->attributes['bounce_type'] = strtolower($value);
    }

    public function setBounceCategoryAttribute($value)
    {
        $this->attributes['bounce_category'] = strtolower($value);
    }

    // Methods
    public function markAsProcessed()
    {
        $this->update([
            'is_processed' => true,
            'processed_at' => now(),
        ]);
    }

    public function markAsUnprocessed()
    {
        $this->update([
            'is_processed' => false,
            'processed_at' => null,
        ]);
    }

    public function shouldBlacklist()
    {
        return in_array($this->bounce_type, ['hard', 'blocked', 'spam', 'complaint']) ||
               in_array($this->bounce_category, ['invalid_email', 'domain_not_found', 'user_not_found', 'policy_violation']);
    }

    public function shouldRemoveFromList()
    {
        return $this->shouldBlacklist() || $this->bounce_type === 'unsubscribed';
    }

    public function getRecommendedAction()
    {
        if ($this->shouldBlacklist()) {
            return 'blacklist';
        }
        
        if ($this->bounce_type === 'unsubscribed') {
            return 'unsubscribe';
        }
        
        if ($this->bounce_type === 'soft') {
            return 'retry_later';
        }
        
        return 'none';
    }

    public function matchesEmail($email)
    {
        return strtolower($email) === $this->email;
    }

    public function matchesDomain($domain)
    {
        return strtolower($domain) === $this->domain;
    }

    public function getBounceSeverity()
    {
        return match($this->bounce_type) {
            'hard', 'blocked', 'spam', 'complaint' => 'high',
            'soft' => 'medium',
            'unsubscribed' => 'low',
            default => 'unknown',
        };
    }
} 