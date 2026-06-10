<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageBucket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'bucket_name',
        'region',
        'status',
        'monthly_cost',
        'total_size',
        'file_count',
        'settings',
        'notes',
    ];

    protected $casts = [
        'monthly_cost' => 'decimal:2',
        'total_size' => 'integer',
        'file_count' => 'integer',
        'settings' => 'array',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getFormattedSize(): string
    {
        $bytes = $this->total_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getFullPath(): string
    {
        return $this->provider . '://' . $this->bucket_name;
    }

    public function updateStats(int $size, int $count): void
    {
        $this->update([
            'total_size' => $size,
            'file_count' => $count,
        ]);
    }
}
