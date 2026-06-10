<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Blacklist extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'email',
        'domain',
        'reason',
        'source',
        'bounce_type',
        'bounce_message',
        'is_active',
        'metadata',
        'blacklisted_at',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'blacklisted_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $attributes = [
        'is_active' => true,
        'blacklisted_at' => null,
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeByDomain($query, $domain)
    {
        return $query->where('domain', $domain);
    }

    public function scopeByReason($query, $reason)
    {
        return $query->where('reason', $reason);
    }

    public function scopeBySource($query, $source)
    {
        return $query->where('source', $source);
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    // Accessors
    public function getStatusBadgeAttribute()
    {
        if (!$this->is_active) {
            return 'Inactive';
        }
        
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'Expired';
        }
        
        return 'Active';
    }

    public function getStatusColorAttribute()
    {
        if (!$this->is_active) {
            return 'gray';
        }
        
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'yellow';
        }
        
        return 'red';
    }

    public function getIsExpiredAttribute()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getDaysUntilExpiryAttribute()
    {
        if (!$this->expires_at) {
            return null;
        }
        
        return now()->diffInDays($this->expires_at, false);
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

    // Methods
    public function activate()
    {
        $this->update(['is_active' => true]);
    }

    public function deactivate()
    {
        $this->update(['is_active' => false]);
    }

    public function extendExpiry($days = 30)
    {
        $newExpiry = $this->expires_at ? $this->expires_at->addDays($days) : now()->addDays($days);
        $this->update(['expires_at' => $newExpiry]);
    }

    public function setExpiry($days = 30)
    {
        $this->update(['expires_at' => now()->addDays($days)]);
    }

    public function removeExpiry()
    {
        $this->update(['expires_at' => null]);
    }

    public function isPermanent()
    {
        return is_null($this->expires_at);
    }

    public function isTemporary()
    {
        return !is_null($this->expires_at);
    }

    public function matchesEmail($email)
    {
        return strtolower($email) === $this->email;
    }

    public function matchesDomain($domain)
    {
        return strtolower($domain) === $this->domain;
    }
} 