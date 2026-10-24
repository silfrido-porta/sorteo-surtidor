<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'details', 'ip_address'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    public const LABELS = [
        'login' => 'Inicio de sesión',
        'login_failed' => 'Intento de acceso fallido',
        'logout' => 'Cierre de sesión',
        'entry_approved' => 'Participación aprobada',
        'entry_rejected' => 'Participación rechazada',
        'entry_reset' => 'Participación vuelta a pendiente',
        'receipt_viewed' => 'Comprobante visto',
        'export' => 'Exportación de datos',
        'draw_performed' => 'Sorteo realizado',
        'draw_published' => 'Ganadores publicados',
        'draw_unpublished' => 'Ganadores ocultados',
        'draw_voided' => 'Sorteo anulado',
        'station_saved' => 'Estación guardada',
        'user_saved' => 'Usuario guardado',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    public static function record(string $action, ?Model $subject = null, array $details = []): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'details' => $details ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
