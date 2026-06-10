<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailList extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'category',
        'isp_id',
        'geo_id',
        'total_emails',
        'valid_emails',
        'invalid_emails',
        'metadata',
        'is_active',
    ];

    protected $casts = [
        'total_emails' => 'integer',
        'valid_emails' => 'integer',
        'invalid_emails' => 'integer',
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isp(): BelongsTo
    {
        return $this->belongsTo(Isp::class);
    }

    public function geo(): BelongsTo
    {
        return $this->belongsTo(Geo::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class);
    }

    public function aiAnalytics(): HasMany
    {
        return $this->hasMany(AiAnalytics::class, 'target_id')->where('target_type', 'email_list');
    }

    // Methods
    public function updateCounts(): void
    {
        $total = $this->emails()->count();
        $valid = $this->emails()->where('is_valid', true)->count();
        $invalid = $this->emails()->where('is_valid', false)->count();
        
        $this->update([
            'total_emails' => $total,
            'valid_emails' => $valid,
            'invalid_emails' => $invalid,
        ]);
    }

    public function getValidEmails()
    {
        return $this->emails()->where('is_valid', true);
    }

    public function getEmailsByIsp(string $isp)
    {
        return $this->emails()->where('isp', $isp);
    }

    public function getEmailsByGeo(string $geo)
    {
        return $this->emails()->where('geo', $geo);
    }

    public function getEmailsByTags(array $tags)
    {
        return $this->emails()->whereJsonContains('tags', $tags);
    }
}
