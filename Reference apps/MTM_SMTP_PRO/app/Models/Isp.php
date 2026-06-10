<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Isp extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'domain',
        'country_code',
        'description',
        'is_active',
        'deliverability_score',
        'daily_limit',
        'monthly_limit',
        'bounce_rate',
        'spam_score',
        'notes'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'deliverability_score' => 'decimal:2',
        'bounce_rate' => 'decimal:2',
        'spam_score' => 'decimal:2',
        'daily_limit' => 'integer',
        'monthly_limit' => 'integer',
    ];

    protected $attributes = [
        'is_active' => true,
        'deliverability_score' => 0.00,
        'bounce_rate' => 0.00,
        'spam_score' => 0.00,
        'daily_limit' => 0,
        'monthly_limit' => 0,
    ];

    // Relationships
    public function emailLists()
    {
        return $this->hasMany(EmailList::class);
    }

    public function emails()
    {
        return $this->hasMany(Email::class);
    }

    public function sendHistory()
    {
        return $this->hasMany(SendHistory::class);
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

    public function scopeHighDeliverability($query)
    {
        return $query->where('deliverability_score', '>=', 0.8);
    }

    public function scopeLowBounceRate($query)
    {
        return $query->where('bounce_rate', '<=', 0.05);
    }

    public function scopeWithDomain($query)
    {
        return $query->whereNotNull('domain')->where('domain', '!=', '');
    }

    public function scopeWithoutDomain($query)
    {
        return $query->whereNull('domain')->orWhere('domain', '');
    }

    // Accessors
    public function getStatusBadgeAttribute()
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    public function getStatusColorAttribute()
    {
        return $this->is_active ? 'green' : 'red';
    }

    public function getDeliverabilityPercentageAttribute()
    {
        return round($this->deliverability_score * 100, 1);
    }

    public function getBounceRatePercentageAttribute()
    {
        return round($this->bounce_rate * 100, 2);
    }

    public function getSpamScorePercentageAttribute()
    {
        return round($this->spam_score * 100, 2);
    }

    public function getDomainTypeAttribute()
    {
        return $this->domain ? 'Specific Domain' : 'All Domains';
    }

    public function getDomainDisplayAttribute()
    {
        return $this->domain ?: 'All Domains';
    }

    // Mutators
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = ucwords(strtolower($value));
    }

    public function setDomainAttribute($value)
    {
        // If domain is empty or null, store as null (accepts all domains)
        $this->attributes['domain'] = !empty(trim($value)) ? strtolower(trim($value)) : null;
    }

    public function setCountryCodeAttribute($value)
    {
        $this->attributes['country_code'] = strtoupper($value);
    }

    // Methods
    public function isHealthy()
    {
        return $this->deliverability_score >= 0.7 && $this->bounce_rate <= 0.1;
    }

    public function isAtRisk()
    {
        return $this->deliverability_score < 0.5 || $this->bounce_rate > 0.2;
    }

    public function getHealthStatus()
    {
        if ($this->isHealthy()) {
            return 'healthy';
        } elseif ($this->isAtRisk()) {
            return 'at_risk';
        } else {
            return 'warning';
        }
    }

    public function getHealthColor()
    {
        switch ($this->getHealthStatus()) {
            case 'healthy':
                return 'green';
            case 'at_risk':
                return 'red';
            case 'warning':
                return 'yellow';
            default:
                return 'gray';
        }
    }

    /**
     * Check if this ISP accepts emails from a specific domain
     */
    public function acceptsDomain($emailDomain)
    {
        // If no domain is set, accept all domains
        if (empty($this->domain)) {
            return true;
        }

        // If domain is set, only accept emails from that specific domain
        return strtolower($emailDomain) === strtolower($this->domain);
    }

    /**
     * Get all domains this ISP accepts
     */
    public function getAcceptedDomains()
    {
        if (empty($this->domain)) {
            return ['All Domains'];
        }

        return [$this->domain];
    }

    /**
     * Check if this ISP has domain restrictions
     */
    public function hasDomainRestrictions()
    {
        return !empty($this->domain);
    }
} 