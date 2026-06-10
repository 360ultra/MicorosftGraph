<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Network extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'api_driver',
        'api_key',
        'api_secret',
        'api_url',
        'username',
        'password',
        'affiliate_id',
        'api_settings',
        'is_active',
        'last_sync_at',
        'sync_settings',
        'notes',
    ];

    protected $hidden = [
        'api_key',
        'api_secret',
        'password',
    ];

    protected $casts = [
        'api_settings' => 'array',
        'is_active' => 'boolean',
        'last_sync_at' => 'datetime',
        'sync_settings' => 'array',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    // Methods
    public function isEverflow(): bool
    {
        return strtolower($this->api_driver) === 'everflow';
    }

    public function isHitPath(): bool
    {
        return strtolower($this->api_driver) === 'hitpath';
    }

    public function isHasOffers(): bool
    {
        return strtolower($this->api_driver) === 'hasoffers';
    }

    public function isCake(): bool
    {
        return strtolower($this->api_driver) === 'cake';
    }

    public function isCustomOffers(): bool
    {
        return strtolower($this->api_driver) === 'customoffers';
    }

    public function getApiCredentials(): array
    {
        return [
            'api_key' => $this->api_key,
            'api_secret' => $this->api_secret,
            'api_url' => $this->api_url,
            'username' => $this->username,
            'password' => $this->password,
        ];
    }

    public function markAsSynced(): void
    {
        $this->update(['last_sync_at' => now()]);
    }

    public function canSync(): bool
    {
        return $this->is_active && 
               $this->api_url && 
               ($this->api_key || $this->username);
    }

    public function getRequiredFields(): array
    {
        switch (strtolower($this->api_driver)) {
            case 'everflow':
                return ['api_key'];
            case 'hitpath':
                return ['api_key', 'api_url'];
            case 'cake':
                return ['api_key', 'api_url', 'affiliate_id'];
            case 'hasoffers':
                return ['api_key', 'api_url'];
            case 'customoffers':
                return ['api_key'];
            default:
                return [];
        }
    }

    public function getApiEndpoint(): string
    {
        switch (strtolower($this->api_driver)) {
            case 'everflow':
                return $this->api_url . '/api/v1/affiliate/offers';
            case 'hitpath':
                return $this->api_url . '/api/v1/offers';
            case 'cake':
                return $this->api_url . '/affiliates/api/Offers/Campaign';
            case 'hasoffers':
                return $this->api_url . '/Apiv3';
            default:
                return $this->api_url;
        }
    }

    // Method to safely expose API key for editing forms
    public function getApiKeyForEdit(): ?string
    {
        return $this->api_key;
    }

    // Method to safely expose API secret for editing forms
    public function getApiSecretForEdit(): ?string
    {
        return $this->api_secret;
    }

    // Method to safely expose password for editing forms
    public function getPasswordForEdit(): ?string
    {
        return $this->password;
    }

    // Method to get network data for editing (includes sensitive fields)
    public function toArrayForEdit(): array
    {
        $data = $this->toArray();
        $data['api_key'] = $this->api_key;
        $data['api_secret'] = $this->api_secret;
        $data['password'] = $this->password;
        return $data;
    }
} 