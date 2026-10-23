<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Estado de la promoción según las fechas del .env */
class Promotion
{
    public static function starts(): Carbon
    {
        return Carbon::parse(config('sorteo.inicio'), config('app.timezone'));
    }

    public static function ends(): Carbon
    {
        return Carbon::parse(config('sorteo.fin'), config('app.timezone'));
    }

    public static function drawDate(): Carbon
    {
        return Carbon::parse(config('sorteo.fecha_sorteo'), config('app.timezone'));
    }

    public static function status(): string
    {
        $now = now();
        if ($now->lt(self::starts())) {
            return 'upcoming';
        }
        if ($now->gt(self::ends())) {
            return 'closed';
        }

        return 'open';
    }

    public static function isOpen(): bool
    {
        return self::status() === 'open';
    }

    public static function minAmount(): int
    {
        return (int) config('sorteo.monto_minimo');
    }

    public static function gs(int $amount): string
    {
        return 'Gs. '.number_format($amount, 0, ',', '.');
    }

    /** Fecha legible en español: "5 de febrero de 2027" */
    public static function longDate(Carbon $date, bool $withTime = false): string
    {
        $months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $text = $date->day.' de '.$months[$date->month - 1].' de '.$date->year;

        return $withTime ? $text.', '.$date->format('H:i').' h' : $text;
    }
}
