<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'network_id',
        'network_offer_id',
        'name',
        'description',
        'restriction',
        'category',
        'vertical',
        'payout',
        'payout_type',
        'currency',
        'unit_of_measure',
        'geo_targeting',
        'daily_cap',
        'total_cap',
        'daily_clicks',
        'total_clicks',
        'daily_conversions',
        'total_conversions',
        'conversion_rate',
        'status',
        'approval_status',
        'approval_notes',
        'approved_at',
        'approved_by',
        'is_active',
        'lead_link',
        'unsub_link',
        'supression_link',
        'preview_url',
        'subject_lines',
        'from_lines',
        'network_data',
        'last_synced_at',
        'settings',
    ];

    protected $casts = [
        'payout' => 'decimal:2',
        'geo_targeting' => 'array',
        'daily_clicks' => 'integer',
        'total_clicks' => 'integer',
        'daily_conversions' => 'integer',
        'total_conversions' => 'integer',
        'conversion_rate' => 'decimal:2',
        'network_data' => 'array',
        'last_synced_at' => 'datetime',
        'approved_at' => 'datetime',
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(Creative::class);
    }

    // Helper method to get send history through campaigns
    public function getSendHistory()
    {
        return SendHistory::whereHas('campaign', function($query) {
            $query->where('offer_id', $this->id);
        });
    }

    // Methods
    public function isActive(): bool
    {
        return $this->status === 'active' && $this->is_active;
    }

    public function isFromNetwork(): bool
    {
        return !is_null($this->network_id);
    }

    public function canAcceptTraffic(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->daily_cap && $this->daily_clicks >= $this->daily_cap) {
            return false;
        }

        if ($this->total_cap && $this->total_clicks >= $this->total_cap) {
            return false;
        }

        return true;
    }

    public function incrementClicks(): void
    {
        $this->increment('daily_clicks');
        $this->increment('total_clicks');
        $this->updateConversionRate();
    }

    public function incrementConversions(): void
    {
        $this->increment('daily_conversions');
        $this->increment('total_conversions');
        $this->updateConversionRate();
    }

    public function updateConversionRate(): void
    {
        $rate = $this->total_clicks > 0 ? ($this->total_conversions / $this->total_clicks) * 100 : 0;
        $this->update(['conversion_rate' => $rate]);
    }

    public function resetDailyCounts(): void
    {
        $this->update([
            'daily_clicks' => 0,
            'daily_conversions' => 0,
        ]);
    }

    public function getTrackingLink(): ?string
    {
        return $this->lead_link ?? $this->network_data['tracking_link'] ?? $this->settings['tracking_link'] ?? null;
    }

    public function getCreatives(): array
    {
        return $this->creatives()->where('is_active', true)->get()->toArray();
    }

    public function markAsSynced(): void
    {
        $this->update(['last_synced_at' => now()]);
    }

    // Network-specific methods
    public function getNetworkOfferId(): ?string
    {
        return $this->network_offer_id;
    }

    public function getSubjectLines(): array
    {
        if (empty($this->subject_lines)) {
            return ['Use Approved Subject'];
        }
        return array_map('trim', explode(',', $this->subject_lines));
    }

    public function getFromLines(): array
    {
        if (empty($this->from_lines)) {
            return ['Use Approved From'];
        }
        return array_map('trim', explode(',', $this->from_lines));
    }

    public function getSuppressionLink(): ?string
    {
        return $this->supression_link;
    }

    public function getUnsubLink(): ?string
    {
        return $this->unsub_link;
    }

    public function getPreviewUrl(): ?string
    {
        return $this->preview_url;
    }

    // Approval status methods
    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function approve(User $user, string $notes = null): void
    {
        $this->update([
            'approval_status' => 'approved',
            'approval_notes' => $notes,
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);
    }

    public function reject(User $user, string $notes = null): void
    {
        $this->update([
            'approval_status' => 'rejected',
            'approval_notes' => $notes,
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);
    }

    public function requestApproval(): void
    {
        $this->update([
            'approval_status' => 'pending',
            'approval_notes' => null,
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    public function getApprover(): ?User
    {
        return $this->approved_by ? User::find($this->approved_by) : null;
    }
}
 