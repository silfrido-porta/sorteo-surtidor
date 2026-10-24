<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    public const VALID = 'valid';
    public const VOIDED = 'voided';

    protected $fillable = [
        'code', 'prizes', 'alternates', 'pool_size', 'pool_ids', 'pool_hash',
        'seed', 'status', 'void_reason', 'published', 'performed_by', 'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'pool_ids' => 'array',
            'published' => 'boolean',
            'performed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function results(): HasMany
    {
        return $this->hasMany(DrawResult::class)->orderBy('type', 'desc')->orderBy('position');
    }

    public function winners(): HasMany
    {
        return $this->hasMany(DrawResult::class)->where('type', DrawResult::WINNER)->orderBy('position');
    }

    public function substitutes(): HasMany
    {
        return $this->hasMany(DrawResult::class)->where('type', DrawResult::ALTERNATE)->orderBy('position');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function isValid(): bool
    {
        return $this->status === self::VALID;
    }

    /** Sorteo vigente con los ganadores ya confirmados (publicados) desde el panel. */
    public static function published(): ?self
    {
        return static::where('status', self::VALID)
            ->where('published', true)
            ->with(['winners.entry.station', 'substitutes.entry.station'])
            ->first();
    }
}
