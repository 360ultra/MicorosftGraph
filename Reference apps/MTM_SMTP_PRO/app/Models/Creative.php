<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Creative extends Model
{
    use HasFactory;

    protected $fillable = [
        'offer_id',
        'content',
        'type',
        'filename',
        'metadata',
        'is_active',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    // Methods
    public function isHtml(): bool
    {
        return $this->type === 'html';
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function activate(): void
    {
        $this->update(['is_active' => true]);
    }

    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }
}
