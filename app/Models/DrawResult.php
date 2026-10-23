<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrawResult extends Model
{
    public const WINNER = 'winner';
    public const ALTERNATE = 'alternate';

    protected $fillable = ['draw_id', 'entry_id', 'position', 'type'];

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    public function typeLabel(): string
    {
        return $this->type === self::WINNER ? 'Ganador' : 'Suplente';
    }
}
