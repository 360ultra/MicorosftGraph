<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Geo extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'country_code',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the email lists for this geo location.
     */
    public function emailLists()
    {
        return $this->hasMany(EmailList::class);
    }

    /**
     * Get the emails for this geo location.
     */
    public function emails()
    {
        return $this->hasManyThrough(Email::class, EmailList::class);
    }

    /**
     * Scope a query to only include active geo locations.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the total email count for this geo location.
     */
    public function getTotalEmailsAttribute()
    {
        return $this->emails()->count();
    }

    /**
     * Get the total email lists count for this geo location.
     */
    public function getTotalEmailListsAttribute()
    {
        return $this->emailLists()->count();
    }
} 