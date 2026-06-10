<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships
    public function smtpAccounts(): HasMany
    {
        return $this->hasMany(SmtpAccount::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function emailLists(): HasMany
    {
        return $this->hasMany(EmailList::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function networks(): HasMany
    {
        return $this->hasMany(Network::class);
    }

    public function geos(): HasMany
    {
        return $this->hasMany(Geo::class);
    }

    public function isps(): HasMany
    {
        return $this->hasMany(Isp::class);
    }

    public function aiAnalytics(): HasMany
    {
        return $this->hasMany(AiAnalytics::class);
    }

    public function blacklist(): HasMany
    {
        return $this->hasMany(Blacklist::class);
    }

    public function hardBounces(): HasMany
    {
        return $this->hasMany(HardBounce::class);
    }

    // Methods
    public function getActiveSmtpAccounts()
    {
        return $this->smtpAccounts()->where('is_active', true);
    }

    public function getActiveCampaigns()
    {
        return $this->campaigns()->whereIn('status', ['draft', 'scheduled', 'running']);
    }

    public function getActiveEmailLists()
    {
        return $this->emailLists()->where('is_active', true);
    }

    public function getActiveOffers()
    {
        return $this->offers()->where('status', 'active');
    }
}
