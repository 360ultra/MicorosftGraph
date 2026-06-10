<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Email extends Model
{
    use HasFactory;

    protected $fillable = [
        'email_list_id',
        'email',
        'first_name',
        'last_name',
        'isp',
        'geo',
        'tags',
        'is_valid',
        'unsubscribed',
        'is_vip',
        'open_rate',
        'validated_at',
        'metadata',
        'is_blacklisted',
        'blacklist_reason',
        'blacklisted_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_valid' => 'boolean',
        'unsubscribed' => 'boolean',
        'is_vip' => 'boolean',
        'is_blacklisted' => 'boolean',
        'validated_at' => 'datetime',
        'blacklisted_at' => 'datetime',
        'metadata' => 'array',
    ];

    // Relationships
    public function emailList(): BelongsTo
    {
        return $this->belongsTo(EmailList::class);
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
    public function markAsValid(): void
    {
        $this->update([
            'is_valid' => true,
            'validated_at' => now(),
        ]);
    }

    public function markAsInvalid(): void
    {
        $this->update([
            'is_valid' => false,
            'validated_at' => now(),
        ]);
    }

    public function addTag(string $tag): void
    {
        $tags = $this->tags ?? [];
        if (!in_array($tag, $tags)) {
            $tags[] = $tag;
            $this->update(['tags' => $tags]);
        }
    }

    public function removeTag(string $tag): void
    {
        $tags = $this->tags ?? [];
        $tags = array_filter($tags, fn($t) => $t !== $tag);
        $this->update(['tags' => array_values($tags)]);
    }

    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags ?? []);
    }

    public function getDomain(): string
    {
        return substr(strrchr($this->email, "@"), 1);
    }

    public function getUsername(): string
    {
        return strstr($this->email, '@', true);
    }
}
