<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Entry extends Model
{
    use HasFactory;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const STATUSES = [
        self::PENDING => 'Pendiente',
        self::APPROVED => 'Aprobada',
        self::REJECTED => 'Rechazada',
    ];

    protected $fillable = [
        'code', 'full_name', 'document_number', 'birth_date', 'phone', 'email',
        'station_id', 'invoice_number', 'invoice_date', 'amount',
        'receipt_path', 'receipt_hash', 'ip_address', 'user_agent', 'terms_accepted_at',
    ];

    protected $hidden = ['receipt_path', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'invoice_date' => 'date',
            'amount' => 'integer',
            'reviewed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public static function newCode(): string
    {
        // Sin letras que se confunden (0/O, 1/I/L).
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $code = 'SRT-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /** Deja solo dígitos y arma el formato 001-001-0000123. Devuelve null si no tiene 13 dígitos. */
    public static function normalizeInvoiceNumber(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (strlen($digits) !== 13) {
            return null;
        }

        return substr($digits, 0, 3).'-'.substr($digits, 3, 3).'-'.substr($digits, 6);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::APPROVED);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function formattedAmount(): string
    {
        return 'Gs. '.number_format($this->amount, 0, ',', '.');
    }

    /** Nombre corto para publicar: "Juan P." */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/', trim($this->full_name));
        $first = Str::title(mb_strtolower($parts[0] ?? ''));
        $initial = isset($parts[1]) ? mb_strtoupper(mb_substr($parts[1], 0, 1)).'.' : '';

        return trim($first.' '.$initial);
    }

    /** Cédula enmascarada para publicar: "***.456" */
    public function maskedDocument(): string
    {
        return '***.'.substr($this->document_number, -3);
    }

    /** Otras participaciones con la misma foto (posible reutilización). */
    public function samePhotoEntries()
    {
        return static::where('receipt_hash', $this->receipt_hash)->whereKeyNot($this->id)->with('station')->get();
    }

    /** El mismo número de factura cargado en otras estaciones. */
    public function sameInvoiceOtherStations()
    {
        return static::where('invoice_number', $this->invoice_number)->whereKeyNot($this->id)->with('station')->get();
    }
}
